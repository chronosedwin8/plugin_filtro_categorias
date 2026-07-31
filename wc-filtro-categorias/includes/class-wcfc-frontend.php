<?php
/**
 * Renderizado del combo de categorías en la tienda.
 *
 * @package WC_Filtro_Categorias
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCFC_Frontend
 */
class WCFC_Frontend {

	/**
	 * Instancia única.
	 *
	 * @var WCFC_Frontend|null
	 */
	protected static $instance = null;

	/**
	 * Devuelve la instancia única.
	 *
	 * @return WCFC_Frontend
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
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_shortcode( 'wc_filtro_categorias', array( $this, 'shortcode' ) );

		$position = wcfc_get_setting( 'position' );

		if ( 'shortcode_only' !== $position ) {
			$priority = $this->position_priority( $position );
			add_action( 'woocommerce_before_shop_loop', array( $this, 'output' ), $priority );
		}
	}

	/**
	 * Traduce la posición configurada a una prioridad del hook.
	 *
	 * Ganchos por defecto de woocommerce_before_shop_loop:
	 * 10 avisos, 20 contador de resultados, 30 selector de ordenación.
	 *
	 * @param string $position Posición configurada.
	 * @return int
	 */
	protected function position_priority( $position ) {
		switch ( $position ) {
			case 'top':
				return 5;
			case 'before_ordering':
				return 25;
			case 'after_ordering':
			default:
				return 31;
		}
	}

	/**
	 * Registra CSS y JS.
	 */
	public function register_assets() {
		wp_register_style( 'wcfc-frontend', WCFC_URL . 'assets/css/wcfc-frontend.css', array(), WCFC_VERSION );
		wp_register_script( 'wcfc-frontend', WCFC_URL . 'assets/js/wcfc-frontend.js', array(), WCFC_VERSION, true );

		wp_localize_script(
			'wcfc-frontend',
			'wcfcData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wcfc_filter' ),
				'ajax'    => 'yes' === wcfc_get_setting( 'ajax' ) ? 1 : 0,
				'loading' => esc_html__( 'Cargando productos…', 'wc-filtro-categorias' ),
			)
		);
	}

	/**
	 * Encola los assets bajo demanda.
	 */
	protected function enqueue_assets() {
		wp_enqueue_style( 'wcfc-frontend' );
		wp_enqueue_script( 'wcfc-frontend' );
	}

	/**
	 * ¿Debe mostrarse el filtro en la pantalla actual?
	 *
	 * @return bool
	 */
	protected function should_display() {
		$display_on = wcfc_get_setting( 'display_on' );

		if ( 'shop_only' === $display_on ) {
			$show = is_shop();
		} else {
			$show = is_shop() || is_product_taxonomy();
		}

		/**
		 * Permite forzar u ocultar el filtro desde el tema.
		 *
		 * @param bool $show Si se muestra el filtro.
		 */
		return (bool) apply_filters( 'wcfc_should_display', $show );
	}

	/**
	 * Salida del filtro en el hook de la tienda.
	 */
	public function output() {
		if ( ! $this->should_display() ) {
			return;
		}

		echo $this->get_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML escapado en get_html().
	}

	/**
	 * Shortcode [wc_filtro_categorias].
	 *
	 * @param array $atts Atributos.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'label'    => null,
				'all_text' => null,
			),
			$atts,
			'wc_filtro_categorias'
		);

		$overrides = array_filter(
			$atts,
			function ( $value ) {
				return null !== $value && '' !== $value;
			}
		);

		return $this->get_html( $overrides );
	}

	/**
	 * Categorías disponibles ordenadas jerárquicamente.
	 *
	 * @return array Lista de objetos con term y depth.
	 */
	protected function get_categories() {
		$settings = wcfc_get_setting();

		$args = array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => 'yes' === $settings['hide_empty'],
			'exclude'    => array_map( 'absint', (array) $settings['exclude'] ),
		);

		// Selección manual: solo las categorías elegidas y en el orden definido.
		if ( 'custom' === $settings['selection_mode'] ) {
			$included = array_values( array_filter( array_map( 'absint', (array) $settings['included'] ) ) );

			if ( empty( $included ) ) {
				return array();
			}

			$args['include']    = $included;
			$args['orderby']    = 'include';
			$args['hide_empty'] = false;
			unset( $args['exclude'] );

			/** Este filtro también aplica al modo manual. */
			$args  = apply_filters( 'wcfc_get_terms_args', $args );
			$terms = get_terms( $args );

			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				return array();
			}

			if ( 'yes' === $settings['hide_empty'] ) {
				$terms = array_values(
					array_filter(
						$terms,
						function ( $term ) {
							return $term->count > 0;
						}
					)
				);
			}

			return array_map(
				function ( $term ) {
					return array(
						'term'  => $term,
						'depth' => 0,
					);
				},
				$terms
			);
		}

		switch ( $settings['orderby'] ) {
			case 'count':
				$args['orderby'] = 'count';
				$args['order']   = 'DESC';
				break;
			case 'menu_order':
				$args['orderby']  = 'meta_value_num';
				$args['meta_key'] = 'order'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['order']    = 'ASC';
				break;
			default:
				$args['orderby'] = 'name';
				$args['order']   = 'ASC';
		}

		/**
		 * Filtra los argumentos de get_terms usados para poblar el combo.
		 *
		 * @param array $args Argumentos.
		 */
		$args = apply_filters( 'wcfc_get_terms_args', $args );

		$terms = get_terms( $args );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return array();
		}

		if ( 'yes' !== $settings['hierarchical'] ) {
			return array_map(
				function ( $term ) {
					return array(
						'term'  => $term,
						'depth' => 0,
					);
				},
				$terms
			);
		}

		return $this->sort_hierarchically( $terms );
	}

	/**
	 * Ordena los términos en árbol padre > hijo.
	 *
	 * @param array $terms  Términos planos.
	 * @param int   $parent ID del padre.
	 * @param int   $depth  Nivel actual.
	 * @return array
	 */
	protected function sort_hierarchically( $terms, $parent = 0, $depth = 0 ) {
		$output = array();

		foreach ( $terms as $term ) {
			if ( (int) $term->parent !== (int) $parent ) {
				continue;
			}

			$output[] = array(
				'term'  => $term,
				'depth' => $depth,
			);

			$output = array_merge( $output, $this->sort_hierarchically( $terms, $term->term_id, $depth + 1 ) );
		}

		// Términos cuyo padre quedó fuera del listado (por exclusión o hide_empty).
		if ( 0 === $parent ) {
			$listed = wp_list_pluck( wp_list_pluck( $output, 'term' ), 'term_id' );

			foreach ( $terms as $term ) {
				if ( ! in_array( $term->term_id, $listed, true ) ) {
					$output[] = array(
						'term'  => $term,
						'depth' => 0,
					);
				}
			}
		}

		return $output;
	}

	/**
	 * Slug de la categoría seleccionada actualmente.
	 *
	 * @return string
	 */
	protected function get_selected_slug() {
		if ( isset( $_GET['product_cat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return sanitize_title( wp_unslash( $_GET['product_cat'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		if ( is_product_category() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				return $term->slug;
			}
		}

		return '';
	}

	/**
	 * URL base del formulario (página de la tienda).
	 *
	 * @return string
	 */
	protected function get_form_action() {
		$shop_id = wc_get_page_id( 'shop' );
		$url     = $shop_id && $shop_id > 0 ? get_permalink( $shop_id ) : home_url( '/' );

		/**
		 * Filtra la URL a la que apunta el formulario del filtro.
		 *
		 * @param string $url URL de destino.
		 */
		return apply_filters( 'wcfc_form_action', $url );
	}

	/**
	 * Campos ocultos para conservar el resto de parámetros de la URL.
	 *
	 * @return string
	 */
	protected function get_hidden_fields() {
		$html    = '';
		$ignored = array( 'product_cat', 'paged', 'submit', 'wcfc_nonce' );

		foreach ( $_GET as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$key = sanitize_key( $key );

			if ( in_array( $key, $ignored, true ) || '' === $key ) {
				continue;
			}

			if ( is_array( $value ) ) {
				foreach ( $value as $item ) {
					$html .= '<input type="hidden" name="' . esc_attr( $key ) . '[]" value="' . esc_attr( sanitize_text_field( wp_unslash( $item ) ) ) . '" />';
				}
				continue;
			}

			$html .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $value ) ) ) . '" />';
		}

		return $html;
	}

	/**
	 * Devuelve el HTML completo del filtro.
	 *
	 * @param array $overrides Sobrescrituras de configuración (shortcode).
	 * @return string
	 */
	public function get_html( $overrides = array() ) {
		$settings   = wp_parse_args( $overrides, wcfc_get_setting() );
		$categories = $this->get_categories();

		if ( empty( $categories ) ) {
			return '';
		}

		$this->enqueue_assets();

		$selected    = $this->get_selected_slug();
		$auto_submit = 'yes' === $settings['auto_submit'];
		$select_id   = 'wcfc-category-select-' . wp_rand( 1000, 9999 );

		ob_start();
		?>
		<form class="wcfc-filter-form woocommerce-ordering wcfc-ordering" method="get" action="<?php echo esc_url( $this->get_form_action() ); ?>">
			<?php if ( '' !== trim( (string) $settings['label'] ) ) : ?>
				<label class="wcfc-filter-label" for="<?php echo esc_attr( $select_id ); ?>"><?php echo esc_html( $settings['label'] ); ?></label>
			<?php endif; ?>

			<select
				name="product_cat"
				id="<?php echo esc_attr( $select_id ); ?>"
				class="wcfc-category-select<?php echo $auto_submit ? ' wcfc-auto-submit' : ''; ?>"
				aria-label="<?php esc_attr_e( 'Filtrar productos por categoría', 'wc-filtro-categorias' ); ?>">
				<option value=""><?php echo esc_html( $settings['all_text'] ); ?></option>
				<?php foreach ( $categories as $item ) : ?>
					<?php
					$term   = $item['term'];
					$prefix = str_repeat( '&nbsp;&nbsp;&nbsp;', (int) $item['depth'] );
					$prefix = $item['depth'] > 0 ? $prefix . '&#8212; ' : '';
					$name   = $prefix . esc_html( $term->name );

					if ( 'yes' === $settings['show_count'] ) {
						$name .= ' (' . absint( $term->count ) . ')';
					}
					?>
					<option
						value="<?php echo esc_attr( $term->slug ); ?>"
						data-url="<?php echo esc_url( get_term_link( $term ) ); ?>"
						<?php selected( $selected, $term->slug ); ?>>
						<?php echo wp_kses( $name, array() ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<?php if ( ! $auto_submit ) : ?>
				<button type="submit" class="wcfc-filter-button button"><?php echo esc_html( $settings['button_text'] ); ?></button>
			<?php endif; ?>

			<?php echo $this->get_hidden_fields(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escapado en el método. ?>
		</form>
		<?php
		$html = ob_get_clean();

		/**
		 * Filtra el HTML final del combo de categorías.
		 *
		 * @param string $html     HTML generado.
		 * @param array  $settings Configuración aplicada.
		 */
		return apply_filters( 'wcfc_filter_html', $html, $settings );
	}
}
