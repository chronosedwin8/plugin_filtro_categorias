/**
 * WC Filtro de Categorías - ajustes del administrador.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		var $list = $( '#wcfc-category-list' );

		/**
		 * Muestra el panel que corresponde al modo elegido.
		 */
		function togglePanels() {
			var mode = $( '.wcfc-mode:checked' ).val() || 'all';

			$( '.wcfc-panel' ).each( function () {
				$( this ).toggle( $( this ).data( 'mode' ) === mode );
			} );
		}

		$( document ).on( 'change', '.wcfc-mode', togglePanels );
		togglePanels();

		if ( ! $list.length ) {
			return;
		}

		$list.sortable( {
			handle: '.wcfc-handle',
			axis: 'y',
			cursor: 'move',
			placeholder: 'wcfc-category-placeholder',
			forcePlaceholderSize: true
		} );

		$( '#wcfc-check-all' ).on( 'click', function () {
			$list.find( '.wcfc-include-check' ).prop( 'checked', true );
		} );

		$( '#wcfc-uncheck-all' ).on( 'click', function () {
			$list.find( '.wcfc-include-check' ).prop( 'checked', false );
		} );

		$( '#wcfc-sort-alpha' ).on( 'click', function () {
			var items = $list.children( '.wcfc-category-item' ).get();

			items.sort( function ( a, b ) {
				return String( $( a ).data( 'name' ) ).localeCompare( String( $( b ).data( 'name' ) ), undefined, { sensitivity: 'base' } );
			} );

			$list.append( items );
		} );

		$( '#wcfc-checked-first' ).on( 'click', function () {
			var items = $list.children( '.wcfc-category-item' ).get();

			items.sort( function ( a, b ) {
				var checkedA = $( a ).find( '.wcfc-include-check' ).is( ':checked' ) ? 0 : 1;
				var checkedB = $( b ).find( '.wcfc-include-check' ).is( ':checked' ) ? 0 : 1;

				return checkedA - checkedB;
			} );

			$list.append( items );
		} );
	} );
} )( jQuery );
