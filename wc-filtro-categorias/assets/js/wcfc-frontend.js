/**
 * WC Filtro de Categorías - frontend.
 *
 * Sin dependencias: usa fetch y la API del DOM.
 */
( function () {
	'use strict';

	var settings = window.wcfcData || {};
	var useAjax  = parseInt( settings.ajax, 10 ) === 1;

	/**
	 * Devuelve el selector de ordenación de WooCommerce, si existe.
	 */
	function getOrderingSelect() {
		return document.querySelector( '.woocommerce-ordering select[name="orderby"], form.woocommerce-ordering select.orderby' );
	}

	/**
	 * Construye la URL de la tienda con la categoría elegida.
	 */
	function buildUrl( form, category ) {
		var url = new URL( form.getAttribute( 'action' ), window.location.origin );

		// Conserva el resto de parámetros presentes en el formulario.
		Array.prototype.forEach.call( form.querySelectorAll( 'input[type="hidden"]' ), function ( input ) {
			if ( input.name && input.value ) {
				url.searchParams.set( input.name, input.value );
			}
		} );

		var ordering = getOrderingSelect();
		if ( ordering && ordering.value ) {
			url.searchParams.set( 'orderby', ordering.value );
		}

		url.searchParams.delete( 'paged' );
		url.searchParams.delete( 'page' );

		if ( category ) {
			url.searchParams.set( 'product_cat', category );
		} else {
			url.searchParams.delete( 'product_cat' );
		}

		return url.toString();
	}

	/**
	 * Localiza (o crea) el contenedor que envuelve al listado de productos.
	 */
	function getProductsWrapper() {
		var existing = document.querySelector( '.wcfc-products-wrapper' );
		if ( existing ) {
			return existing;
		}

		var list = document.querySelector( 'ul.products' ) ||
			document.querySelector( '.wc-block-grid__products' ) ||
			document.querySelector( '.products' );

		if ( ! list ) {
			return null;
		}

		var wrapper = document.createElement( 'div' );
		wrapper.className = 'wcfc-products-wrapper';
		list.parentNode.insertBefore( wrapper, list );
		wrapper.appendChild( list );

		return wrapper;
	}

	/**
	 * Localiza (o crea) el contenedor de la paginación.
	 */
	function getPaginationWrapper( productsWrapper ) {
		var existing = document.querySelector( '.wcfc-pagination-wrapper' );
		if ( existing ) {
			return existing;
		}

		var wrapper = document.createElement( 'div' );
		wrapper.className = 'wcfc-pagination-wrapper';

		var pagination = document.querySelector( '.woocommerce-pagination' );

		if ( pagination ) {
			pagination.parentNode.insertBefore( wrapper, pagination );
			wrapper.appendChild( pagination );
		} else if ( productsWrapper ) {
			productsWrapper.parentNode.insertBefore( wrapper, productsWrapper.nextSibling );
		} else {
			return null;
		}

		return wrapper;
	}

	/**
	 * Petición AJAX y refresco del listado.
	 */
	function fetchProducts( form, category, paged, url ) {
		var productsWrapper = getProductsWrapper();

		if ( ! productsWrapper ) {
			// Sin contenedor reconocible, se recarga la página.
			window.location.href = url;
			return;
		}

		var paginationWrapper = getPaginationWrapper( productsWrapper );
		var ordering          = getOrderingSelect();

		productsWrapper.classList.add( 'wcfc-loading' );

		var body = new URLSearchParams();
		body.append( 'action', 'wcfc_filter_products' );
		body.append( 'nonce', settings.nonce );
		body.append( 'category', category );
		body.append( 'paged', paged );
		body.append( 'orderby', ordering ? ordering.value : '' );
		body.append( 'baseUrl', url );

		fetch( settings.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				if ( ! json || ! json.success ) {
					window.location.href = url;
					return;
				}

				productsWrapper.innerHTML = json.data.products;

				var count = document.querySelector( '.woocommerce-result-count' );
				if ( count ) {
					count.outerHTML = json.data.resultText || '';
				}

				if ( paginationWrapper ) {
					paginationWrapper.innerHTML = json.data.pagination || '';
				}

				if ( window.history && window.history.pushState ) {
					window.history.pushState( { wcfc: true }, '', url );
				}

				document.body.dispatchEvent( new CustomEvent( 'wcfc_products_updated', {
					detail: { category: category, paged: paged }
				} ) );

				// Reinicia scripts habituales de WooCommerce sobre el nuevo HTML.
				if ( window.jQuery ) {
					window.jQuery( document.body ).trigger( 'wc_fragments_loaded' );
					window.jQuery( document.body ).trigger( 'init_price_slider' );
				}
			} )
			.catch( function () {
				window.location.href = url;
			} )
			.then( function () {
				productsWrapper.classList.remove( 'wcfc-loading' );
			} );
	}

	/**
	 * Aplica el filtro elegido.
	 */
	function applyFilter( form, paged ) {
		var select   = form.querySelector( '.wcfc-category-select' );
		var category = select ? select.value : '';
		var url      = buildUrl( form, category );

		if ( paged && paged > 1 ) {
			url = url + ( url.indexOf( '?' ) === -1 ? '?' : '&' ) + 'paged=' + paged;
		}

		if ( useAjax ) {
			fetchProducts( form, category, paged || 1, url );
			return;
		}

		window.location.href = url;
	}

	/**
	 * Enlaza los eventos de un formulario de filtro.
	 */
	function bindForm( form ) {
		if ( form.dataset.wcfcBound === '1' ) {
			return;
		}
		form.dataset.wcfcBound = '1';

		var select = form.querySelector( '.wcfc-category-select' );

		if ( select && select.classList.contains( 'wcfc-auto-submit' ) ) {
			select.addEventListener( 'change', function () {
				applyFilter( form, 1 );
			} );
		}

		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			applyFilter( form, 1 );
		} );
	}

	/**
	 * Paginación por AJAX.
	 */
	function bindPagination() {
		if ( ! useAjax ) {
			return;
		}

		document.addEventListener( 'click', function ( event ) {
			var link = event.target.closest( '.woocommerce-pagination a.page-numbers' );

			if ( ! link ) {
				return;
			}

			var form = document.querySelector( '.wcfc-filter-form' );

			if ( ! form ) {
				return;
			}

			event.preventDefault();

			var href  = link.getAttribute( 'href' );
			var match = href.match( /\/page\/(\d+)/ ) || href.match( /[?&]paged=(\d+)/ );
			var paged = match ? parseInt( match[ 1 ], 10 ) : 1;

			var select   = form.querySelector( '.wcfc-category-select' );
			var category = select ? select.value : '';

			fetchProducts( form, category, paged, href );

			var wrapper = document.querySelector( '.wcfc-products-wrapper' );
			if ( wrapper ) {
				window.scrollTo( { top: wrapper.getBoundingClientRect().top + window.pageYOffset - 80, behavior: 'smooth' } );
			}
		} );
	}

	/**
	 * Navegación con los botones atrás/adelante del navegador.
	 */
	function bindPopState() {
		if ( ! useAjax ) {
			return;
		}

		window.addEventListener( 'popstate', function ( event ) {
			if ( ! event.state || ! event.state.wcfc ) {
				return;
			}
			window.location.reload();
		} );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '.wcfc-filter-form' ), bindForm );
		bindPagination();
		bindPopState();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
