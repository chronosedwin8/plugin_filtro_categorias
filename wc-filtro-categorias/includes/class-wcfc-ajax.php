<?php
/**
 * Filtrado por AJAX del listado de productos.
 *
 * @package WC_Filtro_Categorias
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCFC_Ajax
 */
class WCFC_Ajax {

	/**
	 * Instancia única.
	 *
	 * @var WCFC_Ajax|null
	 */
	protected static $instance = null;

	/**
	 * Devuelve la instancia única.
	 *
	 * @return WCFC_Ajax
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	protected function __construct() {
		add_action( 'wp_ajax_wcfc_filter_products', array( $this, 'handle' ) );
		add_action( 'wp_ajax_nopriv_wcfc_filter_products', array( $this, 'handle' ) );
	}

	/**
	 * Atiende la petición AJAX y devuelve el listado renderizado.
	 */
	public function handle() {
		check_ajax_referer( 'wcfc_filter', 'nonce' );

		$category = isset( $_POST['category'] ) ? sanitize_title( wp_unslash( $_POST['category'] ) ) : '';
		$orderby  = isset( $_POST['orderby'] ) ? wc_clean( wp_unslash( $_POST['orderby'] ) ) : '';
		$paged    = isset( $_POST['paged'] ) ? max( 1, absint( $_POST['paged'] ) ) : 1;
		$base_url = isset( $_POST['baseUrl'] ) ? esc_url_raw( wp_unslash( $_POST['baseUrl'] ) ) : '';

		$query = $this->build_query( $category, $orderby, $paged );

		wp_send_json_success(
			array(
				'products'   => $this->render_products( $query ),
				'resultText' => $this->render_result_count(),
				'pagination' => $this->render_pagination( $base_url, $paged, (int) $query->max_num_pages, $category, $orderby ),
				'found'      => (int) $query->found_posts,
			)
		);
	}

	/**
	 * Construye la consulta de productos y prepara las props del loop.
	 *
	 * @param string $category Slug de categoría (vacío = todas).
	 * @param string $orderby  Criterio de ordenación.
	 * @param int    $paged    Página actual.
	 * @return WP_Query
	 */
	protected function build_query( $category, $orderby, $paged ) {
		$per_page = apply_filters(
			'loop_shop_per_page',
			wc_get_default_products_per_row() * wc_get_default_product_rows_per_page()
		);

		if ( '' === $orderby ) {
			$orderby = get_option( 'woocommerce_default_catalog_orderby', 'menu_order' );
		}

		$ordering  = $this->get_ordering_args( $orderby );
		$tax_query = $this->get_tax_query();

		if ( '' !== $category ) {
			$tax_query[] = array(
				'taxonomy'         => 'product_cat',
				'field'            => 'slug',
				'terms'            => array( $category ),
				'include_children' => true,
			);
		}

		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => false,
			'posts_per_page'      => (int) $per_page,
			'paged'               => (int) $paged,
			'orderby'             => $ordering['orderby'],
			'order'               => $ordering['order'],
			'tax_query'           => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		);

		if ( ! empty( $ordering['meta_key'] ) ) {
			$args['meta_key'] = $ordering['meta_key']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		}

		/**
		 * Filtra los argumentos de la consulta AJAX de productos.
		 *
		 * @param array  $args     Argumentos de WP_Query.
		 * @param string $category Slug de la categoría filtrada.
		 */
		$args = apply_filters( 'wcfc_ajax_query_args', $args, $category );

		$query = new WP_Query( $args );

		wc_set_loop_prop( 'current_page', (int) $paged );
		wc_set_loop_prop( 'is_paginated', true );
		wc_set_loop_prop( 'page_template', '' );
		wc_set_loop_prop( 'per_page', (int) $per_page );
		wc_set_loop_prop( 'total', (int) $query->found_posts );
		wc_set_loop_prop( 'total_pages', (int) $query->max_num_pages );
		wc_set_loop_prop( 'columns', wc_get_default_products_per_row() );
		wc_set_loop_prop( 'name', '' );

		return $query;
	}

	/**
	 * Argumentos de ordenación del catálogo.
	 *
	 * WC()->query solo existe en peticiones de frontend, así que se incluye
	 * una equivalencia mínima por si no está disponible.
	 *
	 * @param string $orderby Criterio elegido.
	 * @return array
	 */
	protected function get_ordering_args( $orderby ) {
		if ( isset( WC()->query ) && is_object( WC()->query ) && method_exists( WC()->query, 'get_catalog_ordering_args' ) ) {
			return WC()->query->get_catalog_ordering_args( $orderby );
		}

		$args = array(
			'orderby'  => 'menu_order title',
			'order'    => 'ASC',
			'meta_key' => '',
		);

		switch ( $orderby ) {
			case 'popularity':
				$args['orderby']  = 'meta_value_num';
				$args['order']    = 'DESC';
				$args['meta_key'] = 'total_sales';
				break;
			case 'rating':
				$args['orderby']  = 'meta_value_num';
				$args['order']    = 'DESC';
				$args['meta_key'] = '_wc_average_rating';
				break;
			case 'date':
				$args['orderby'] = 'date ID';
				$args['order']   = 'DESC';
				break;
			case 'price':
				$args['orderby']  = 'meta_value_num';
				$args['order']    = 'ASC';
				$args['meta_key'] = '_price';
				break;
			case 'price-desc':
				$args['orderby']  = 'meta_value_num';
				$args['order']    = 'DESC';
				$args['meta_key'] = '_price';
				break;
			case 'title':
				$args['orderby'] = 'title';
				break;
		}

		return $args;
	}

	/**
	 * Tax query base, incluyendo la visibilidad del catálogo.
	 *
	 * @return array
	 */
	protected function get_tax_query() {
		if ( class_exists( 'WC_Query' ) && method_exists( 'WC_Query', 'get_tax_query' ) ) {
			return WC_Query::get_tax_query( array(), true );
		}

		$excluded = array( 'exclude-from-catalog' );

		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$excluded[] = 'outofstock';
		}

		return array(
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => $excluded,
				'operator' => 'NOT IN',
			),
		);
	}

	/**
	 * Renderiza el listado de productos usando las plantillas de WooCommerce.
	 *
	 * @param WP_Query $query Consulta ya ejecutada.
	 * @return string
	 */
	protected function render_products( $query ) {
		ob_start();

		if ( $query->have_posts() ) {
			woocommerce_product_loop_start();

			while ( $query->have_posts() ) {
				$query->the_post();
				wc_get_template_part( 'content', 'product' );
			}

			woocommerce_product_loop_end();
		} else {
			echo '<div class="wcfc-no-products woocommerce-info">';
			echo esc_html__( 'No se han encontrado productos en esta categoría.', 'wc-filtro-categorias' );
			echo '</div>';
		}

		wp_reset_postdata();

		return ob_get_clean();
	}

	/**
	 * Renderiza el contador "Mostrando 1-16 de N resultados".
	 *
	 * @return string
	 */
	protected function render_result_count() {
		ob_start();
		woocommerce_result_count();
		return ob_get_clean();
	}

	/**
	 * Renderiza la paginación del catálogo.
	 *
	 * No se usa woocommerce_pagination() porque durante una petición AJAX
	 * get_pagenum_link() devolvería la URL de admin-ajax.php.
	 *
	 * @param string $base_url    URL de la tienda desde la que se filtra.
	 * @param int    $paged       Página actual.
	 * @param int    $total_pages Total de páginas.
	 * @param string $category    Categoría filtrada.
	 * @param string $orderby     Ordenación aplicada.
	 * @return string
	 */
	protected function render_pagination( $base_url, $paged, $total_pages, $category, $orderby ) {
		if ( $total_pages <= 1 || '' === $base_url ) {
			return '';
		}

		$parts = wp_parse_url( $base_url );

		// Solo se aceptan URLs del propio sitio.
		if ( empty( $parts['host'] ) || wp_parse_url( home_url(), PHP_URL_HOST ) !== $parts['host'] ) {
			return '';
		}

		$scheme = ! empty( $parts['scheme'] ) ? $parts['scheme'] : ( is_ssl() ? 'https' : 'http' );
		$origin = $scheme . '://' . $parts['host'];

		if ( ! empty( $parts['port'] ) ) {
			$origin .= ':' . (int) $parts['port'];
		}

		$path = isset( $parts['path'] ) ? $parts['path'] : '/';
		$path = preg_replace( '#/page/\d+/?$#', '/', $path );

		$add_args = array();

		if ( ! empty( $parts['query'] ) ) {
			parse_str( $parts['query'], $add_args );
			unset( $add_args['paged'], $add_args['page'], $add_args['product_cat'], $add_args['orderby'] );
			$add_args = array_map( 'sanitize_text_field', array_filter( $add_args, 'is_scalar' ) );
		}

		if ( '' !== $category ) {
			$add_args['product_cat'] = $category;
		}

		if ( '' !== $orderby ) {
			$add_args['orderby'] = $orderby;
		}

		if ( get_option( 'permalink_structure' ) ) {
			$format = user_trailingslashit( 'page/%#%', 'paged' );
			$base   = $origin . trailingslashit( $path ) . '%_%';
		} else {
			$format = '';
			$base   = $origin . $path . '?paged=%#%';
		}

		$links = paginate_links(
			array(
				'base'      => $base,
				'format'    => $format,
				'add_args'  => $add_args,
				'current'   => max( 1, (int) $paged ),
				'total'     => (int) $total_pages,
				'prev_text' => '&larr;',
				'next_text' => '&rarr;',
				'type'      => 'list',
				'end_size'  => 3,
				'mid_size'  => 3,
			)
		);

		if ( ! $links ) {
			return '';
		}

		return '<nav class="woocommerce-pagination">' . $links . '</nav>';
	}
}
