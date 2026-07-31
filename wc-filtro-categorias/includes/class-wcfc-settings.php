<?php
/**
 * Página de ajustes del plugin.
 *
 * @package WC_Filtro_Categorias
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WCFC_Settings
 */
class WCFC_Settings {

	/**
	 * Instancia única.
	 *
	 * @var WCFC_Settings|null
	 */
	protected static $instance = null;

	/**
	 * Hook suffix de la página de ajustes.
	 *
	 * @var string
	 */
	protected $hook_suffix = '';

	/**
	 * Devuelve la instancia única.
	 *
	 * @return WCFC_Settings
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
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Carga los assets solo en la página de ajustes del plugin.
	 *
	 * @param string $hook Hook suffix de la pantalla actual.
	 */
	public function enqueue_assets( $hook ) {
		if ( $hook !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wcfc-admin', WCFC_URL . 'assets/css/wcfc-admin.css', array(), WCFC_VERSION );
		wp_enqueue_script( 'wcfc-admin', WCFC_URL . 'assets/js/wcfc-admin.js', array( 'jquery', 'jquery-ui-sortable' ), WCFC_VERSION, true );
	}

	/**
	 * Submenú dentro de WooCommerce.
	 */
	public function add_menu() {
		$this->hook_suffix = add_submenu_page(
			'woocommerce',
			__( 'Filtro de Categorías', 'wc-filtro-categorias' ),
			__( 'Filtro de Categorías', 'wc-filtro-categorias' ),
			'manage_woocommerce',
			'wcfc-settings',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Registra la opción y su saneado.
	 */
	public function register_settings() {
		register_setting(
			'wcfc_settings_group',
			WCFC_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => wcfc_default_settings(),
			)
		);
	}

	/**
	 * Sanea los valores enviados desde el formulario.
	 *
	 * @param array $input Valores del formulario.
	 * @return array
	 */
	public function sanitize( $input ) {
		$defaults = wcfc_default_settings();
		$input    = (array) $input;
		$clean    = array();

		$clean['label']       = isset( $input['label'] ) ? sanitize_text_field( $input['label'] ) : $defaults['label'];
		$clean['all_text']    = isset( $input['all_text'] ) && '' !== trim( $input['all_text'] ) ? sanitize_text_field( $input['all_text'] ) : $defaults['all_text'];
		$clean['button_text'] = isset( $input['button_text'] ) && '' !== trim( $input['button_text'] ) ? sanitize_text_field( $input['button_text'] ) : $defaults['button_text'];

		$positions         = array( 'after_ordering', 'before_ordering', 'top', 'shortcode_only' );
		$clean['position'] = isset( $input['position'] ) && in_array( $input['position'], $positions, true ) ? $input['position'] : $defaults['position'];

		$orderbys         = array( 'name', 'count', 'menu_order' );
		$clean['orderby'] = isset( $input['orderby'] ) && in_array( $input['orderby'], $orderbys, true ) ? $input['orderby'] : $defaults['orderby'];

		$displays            = array( 'shop_and_tax', 'shop_only' );
		$clean['display_on'] = isset( $input['display_on'] ) && in_array( $input['display_on'], $displays, true ) ? $input['display_on'] : $defaults['display_on'];

		foreach ( array( 'hide_empty', 'show_count', 'hierarchical', 'ajax', 'auto_submit' ) as $checkbox ) {
			$clean[ $checkbox ] = ! empty( $input[ $checkbox ] ) ? 'yes' : 'no';
		}

		$clean['exclude'] = isset( $input['exclude'] ) ? array_map( 'absint', (array) $input['exclude'] ) : array();

		$modes                    = array( 'all', 'custom' );
		$clean['selection_mode']  = isset( $input['selection_mode'] ) && in_array( $input['selection_mode'], $modes, true ) ? $input['selection_mode'] : $defaults['selection_mode'];
		$clean['included']        = $this->sanitize_id_list( isset( $input['included'] ) ? $input['included'] : array() );
		$clean['category_order']  = $this->sanitize_id_list( isset( $input['category_order'] ) ? $input['category_order'] : array() );

		return $clean;
	}

	/**
	 * Sanea una lista ordenada de IDs de término.
	 *
	 * @param mixed $list Lista recibida.
	 * @return array
	 */
	protected function sanitize_id_list( $list ) {
		$ids = array_map( 'absint', (array) $list );
		$ids = array_filter( $ids );

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Ordena las categorías según el orden guardado, añadiendo al final las nuevas.
	 *
	 * @param array $categories Términos disponibles.
	 * @param array $order      IDs en el orden guardado.
	 * @return array
	 */
	protected function sort_by_saved_order( $categories, $order ) {
		$order = array_map( 'absint', (array) $order );

		if ( empty( $order ) ) {
			return $categories;
		}

		$by_id = array();

		foreach ( $categories as $category ) {
			$by_id[ (int) $category->term_id ] = $category;
		}

		$sorted = array();

		foreach ( $order as $id ) {
			if ( isset( $by_id[ $id ] ) ) {
				$sorted[] = $by_id[ $id ];
				unset( $by_id[ $id ] );
			}
		}

		return array_merge( $sorted, array_values( $by_id ) );
	}

	/**
	 * Pinta la página de ajustes.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$settings = wcfc_get_setting();

		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);

		if ( is_wp_error( $categories ) ) {
			$categories = array();
		}

		$ordered  = $this->sort_by_saved_order( $categories, $settings['category_order'] );
		$included = array_map( 'absint', (array) $settings['included'] );
		$excluded = array_map( 'absint', (array) $settings['exclude'] );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Filtro de Categorías para la Tienda', 'wc-filtro-categorias' ); ?></h1>
			<p>
				<?php esc_html_e( 'Configura el desplegable que permite a tus clientes filtrar los productos por categoría. También puedes insertarlo en cualquier página con el shortcode:', 'wc-filtro-categorias' ); ?>
				<code>[wc_filtro_categorias]</code>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'wcfc_settings_group' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="wcfc_position"><?php esc_html_e( 'Posición', 'wc-filtro-categorias' ); ?></label></th>
						<td>
							<select name="<?php echo esc_attr( WCFC_OPTION ); ?>[position]" id="wcfc_position">
								<option value="after_ordering" <?php selected( $settings['position'], 'after_ordering' ); ?>><?php esc_html_e( 'Junto al selector de ordenación (a su izquierda)', 'wc-filtro-categorias' ); ?></option>
								<option value="before_ordering" <?php selected( $settings['position'], 'before_ordering' ); ?>><?php esc_html_e( 'Junto al selector de ordenación (a su derecha)', 'wc-filtro-categorias' ); ?></option>
								<option value="top" <?php selected( $settings['position'], 'top' ); ?>><?php esc_html_e( 'Encima del listado, en su propia línea', 'wc-filtro-categorias' ); ?></option>
								<option value="shortcode_only" <?php selected( $settings['position'], 'shortcode_only' ); ?>><?php esc_html_e( 'Solo mediante shortcode', 'wc-filtro-categorias' ); ?></option>
							</select>
							<p class="description"><?php esc_html_e( 'En temas que alinean los elementos a la derecha, la primera opción deja el combo justo a la izquierda de "Orden por defecto".', 'wc-filtro-categorias' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="wcfc_display_on"><?php esc_html_e( 'Mostrar en', 'wc-filtro-categorias' ); ?></label></th>
						<td>
							<select name="<?php echo esc_attr( WCFC_OPTION ); ?>[display_on]" id="wcfc_display_on">
								<option value="shop_and_tax" <?php selected( $settings['display_on'], 'shop_and_tax' ); ?>><?php esc_html_e( 'Tienda y archivos de categoría/etiqueta', 'wc-filtro-categorias' ); ?></option>
								<option value="shop_only" <?php selected( $settings['display_on'], 'shop_only' ); ?>><?php esc_html_e( 'Solo la página de la tienda', 'wc-filtro-categorias' ); ?></option>
							</select>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="wcfc_all_text"><?php esc_html_e( 'Texto de la opción "todas"', 'wc-filtro-categorias' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="wcfc_all_text" name="<?php echo esc_attr( WCFC_OPTION ); ?>[all_text]" value="<?php echo esc_attr( $settings['all_text'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Por ejemplo: Todas las Klasses.', 'wc-filtro-categorias' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="wcfc_label"><?php esc_html_e( 'Etiqueta previa (opcional)', 'wc-filtro-categorias' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="wcfc_label" name="<?php echo esc_attr( WCFC_OPTION ); ?>[label]" value="<?php echo esc_attr( $settings['label'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Texto que aparece delante del desplegable. Déjalo vacío para no mostrar ninguno.', 'wc-filtro-categorias' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Comportamiento', 'wc-filtro-categorias' ); ?></th>
						<td>
							<fieldset>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( WCFC_OPTION ); ?>[auto_submit]" value="yes" <?php checked( $settings['auto_submit'], 'yes' ); ?> />
									<?php esc_html_e( 'Filtrar automáticamente al elegir una categoría (sin botón)', 'wc-filtro-categorias' ); ?>
								</label><br />
								<label>
									<input type="checkbox" name="<?php echo esc_attr( WCFC_OPTION ); ?>[ajax]" value="yes" <?php checked( $settings['ajax'], 'yes' ); ?> />
									<?php esc_html_e( 'Actualizar los productos por AJAX (sin recargar la página)', 'wc-filtro-categorias' ); ?>
								</label>
								<p class="description"><?php esc_html_e( 'Si tu tema usa un maquetador muy personalizado y el listado no se refresca bien, desactiva el AJAX.', 'wc-filtro-categorias' ); ?></p>
							</fieldset>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="wcfc_button_text"><?php esc_html_e( 'Texto del botón', 'wc-filtro-categorias' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="wcfc_button_text" name="<?php echo esc_attr( WCFC_OPTION ); ?>[button_text]" value="<?php echo esc_attr( $settings['button_text'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Solo se usa si desactivas el filtrado automático.', 'wc-filtro-categorias' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Categorías listadas', 'wc-filtro-categorias' ); ?></th>
						<td>
							<fieldset>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( WCFC_OPTION ); ?>[hide_empty]" value="yes" <?php checked( $settings['hide_empty'], 'yes' ); ?> />
									<?php esc_html_e( 'Ocultar categorías sin productos', 'wc-filtro-categorias' ); ?>
								</label><br />
								<label>
									<input type="checkbox" name="<?php echo esc_attr( WCFC_OPTION ); ?>[hierarchical]" value="yes" <?php checked( $settings['hierarchical'], 'yes' ); ?> />
									<?php esc_html_e( 'Mostrar subcategorías indentadas bajo su categoría padre', 'wc-filtro-categorias' ); ?>
								</label><br />
								<label>
									<input type="checkbox" name="<?php echo esc_attr( WCFC_OPTION ); ?>[show_count]" value="yes" <?php checked( $settings['show_count'], 'yes' ); ?> />
									<?php esc_html_e( 'Mostrar el número de productos entre paréntesis', 'wc-filtro-categorias' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Qué categorías mostrar', 'wc-filtro-categorias' ); ?></th>
						<td>
							<fieldset class="wcfc-mode-fieldset">
								<label>
									<input type="radio" class="wcfc-mode" name="<?php echo esc_attr( WCFC_OPTION ); ?>[selection_mode]" value="all" <?php checked( $settings['selection_mode'], 'all' ); ?> />
									<?php esc_html_e( 'Todas las categorías (puedes excluir algunas)', 'wc-filtro-categorias' ); ?>
								</label><br />
								<label>
									<input type="radio" class="wcfc-mode" name="<?php echo esc_attr( WCFC_OPTION ); ?>[selection_mode]" value="custom" <?php checked( $settings['selection_mode'], 'custom' ); ?> />
									<?php esc_html_e( 'Solo las que yo elija, en el orden que yo defina', 'wc-filtro-categorias' ); ?>
								</label>
							</fieldset>
						</td>
					</tr>
				</table>

				<div class="wcfc-panel wcfc-panel-all" data-mode="all">
					<h2><?php esc_html_e( 'Todas las categorías', 'wc-filtro-categorias' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="wcfc_orderby"><?php esc_html_e( 'Ordenar las categorías por', 'wc-filtro-categorias' ); ?></label></th>
							<td>
								<select name="<?php echo esc_attr( WCFC_OPTION ); ?>[orderby]" id="wcfc_orderby">
									<option value="name" <?php selected( $settings['orderby'], 'name' ); ?>><?php esc_html_e( 'Nombre (A-Z)', 'wc-filtro-categorias' ); ?></option>
									<option value="count" <?php selected( $settings['orderby'], 'count' ); ?>><?php esc_html_e( 'Número de productos', 'wc-filtro-categorias' ); ?></option>
									<option value="menu_order" <?php selected( $settings['orderby'], 'menu_order' ); ?>><?php esc_html_e( 'Orden personalizado de WooCommerce', 'wc-filtro-categorias' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wcfc_exclude"><?php esc_html_e( 'Excluir categorías', 'wc-filtro-categorias' ); ?></label></th>
							<td>
								<select name="<?php echo esc_attr( WCFC_OPTION ); ?>[exclude][]" id="wcfc_exclude" multiple size="8" style="min-width:320px;">
									<?php foreach ( $categories as $category ) : ?>
										<option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( in_array( (int) $category->term_id, $excluded, true ) ); ?>>
											<?php echo esc_html( $category->name ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Mantén pulsado Ctrl (Cmd en Mac) para seleccionar varias.', 'wc-filtro-categorias' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<div class="wcfc-panel wcfc-panel-custom" data-mode="custom">
					<h2><?php esc_html_e( 'Selección y orden manual', 'wc-filtro-categorias' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Marca las categorías que quieres en el desplegable y arrástralas para colocarlas en el orden en que deben aparecer. El orden de esta lista es el orden del combo.', 'wc-filtro-categorias' ); ?>
					</p>

					<?php if ( 'custom' === $settings['selection_mode'] && empty( $included ) ) : ?>
						<div class="notice notice-warning inline">
							<p><?php esc_html_e( 'No has marcado ninguna categoría, así que el desplegable no se está mostrando en la tienda. Marca al menos una y guarda los cambios.', 'wc-filtro-categorias' ); ?></p>
						</div>
					<?php endif; ?>

					<?php if ( empty( $ordered ) ) : ?>
						<p><em><?php esc_html_e( 'Todavía no hay categorías de producto creadas.', 'wc-filtro-categorias' ); ?></em></p>
					<?php else : ?>
						<p class="wcfc-bulk-actions">
							<button type="button" class="button" id="wcfc-check-all"><?php esc_html_e( 'Marcar todas', 'wc-filtro-categorias' ); ?></button>
							<button type="button" class="button" id="wcfc-uncheck-all"><?php esc_html_e( 'Desmarcar todas', 'wc-filtro-categorias' ); ?></button>
							<button type="button" class="button" id="wcfc-sort-alpha"><?php esc_html_e( 'Ordenar A-Z', 'wc-filtro-categorias' ); ?></button>
							<button type="button" class="button" id="wcfc-checked-first"><?php esc_html_e( 'Llevar las marcadas arriba', 'wc-filtro-categorias' ); ?></button>
						</p>

						<ul id="wcfc-category-list" class="wcfc-category-list">
							<?php foreach ( $ordered as $category ) : ?>
								<?php $parent = $category->parent ? get_term( $category->parent, 'product_cat' ) : null; ?>
								<li class="wcfc-category-item" data-id="<?php echo esc_attr( $category->term_id ); ?>" data-name="<?php echo esc_attr( $category->name ); ?>">
									<span class="wcfc-handle dashicons dashicons-menu" aria-hidden="true"></span>
									<label class="wcfc-category-label">
										<input
											type="checkbox"
											class="wcfc-include-check"
											name="<?php echo esc_attr( WCFC_OPTION ); ?>[included][]"
											value="<?php echo esc_attr( $category->term_id ); ?>"
											<?php checked( in_array( (int) $category->term_id, $included, true ) ); ?> />
										<span class="wcfc-category-name"><?php echo esc_html( $category->name ); ?></span>
										<?php if ( $parent && ! is_wp_error( $parent ) ) : ?>
											<span class="wcfc-category-parent"><?php echo esc_html( sprintf( /* translators: %s: nombre de la categoría padre */ __( 'sub de %s', 'wc-filtro-categorias' ), $parent->name ) ); ?></span>
										<?php endif; ?>
										<span class="wcfc-category-count"><?php echo esc_html( sprintf( /* translators: %d: número de productos */ _n( '%d producto', '%d productos', (int) $category->count, 'wc-filtro-categorias' ), (int) $category->count ) ); ?></span>
									</label>
									<input type="hidden" class="wcfc-order-input" name="<?php echo esc_attr( WCFC_OPTION ); ?>[category_order][]" value="<?php echo esc_attr( $category->term_id ); ?>" />
								</li>
							<?php endforeach; ?>
						</ul>
						<p class="description"><?php esc_html_e( 'En este modo la lista es plana: se respeta exactamente el orden que definas, sin agrupar por categoría padre.', 'wc-filtro-categorias' ); ?></p>
					<?php endif; ?>
				</div>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
