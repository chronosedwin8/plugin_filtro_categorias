<?php
/**
 * Plugin Name:       WC Filtro de Categorías
 * Plugin URI:        https://example.com/wc-filtro-categorias
 * Description:       Añade un combo (desplegable) en la tienda para que los usuarios filtren los productos por categoría. Se puede colocar junto al selector de ordenación, mostrar de forma jerárquica y funcionar con o sin AJAX.
 * Version:           1.0.0
 * Requires at least: 5.6
 * Requires PHP:      7.2
 * Author:            Edwin Ortiz
 * Text Domain:       wc-filtro-categorias
 * Domain Path:       /languages
 * WC requires at least: 4.0
 * WC tested up to:   9.9
 *
 * @package WC_Filtro_Categorias
 */

defined( 'ABSPATH' ) || exit;

define( 'WCFC_VERSION', '1.0.0' );
define( 'WCFC_FILE', __FILE__ );
define( 'WCFC_PATH', plugin_dir_path( __FILE__ ) );
define( 'WCFC_URL', plugin_dir_url( __FILE__ ) );
define( 'WCFC_OPTION', 'wcfc_settings' );

/**
 * Valores por defecto de la configuración.
 *
 * @return array
 */
function wcfc_default_settings() {
	return array(
		'label'          => '',
		'all_text'       => __( 'Todas las categorías', 'wc-filtro-categorias' ),
		'position'       => 'after_ordering',
		'hide_empty'     => 'yes',
		'show_count'     => 'no',
		'hierarchical'   => 'yes',
		'orderby'        => 'name',
		'exclude'        => array(),
		'selection_mode' => 'all',
		'included'       => array(),
		'category_order' => array(),
		'ajax'           => 'no',
		'auto_submit'    => 'yes',
		'button_text'    => __( 'Filtrar', 'wc-filtro-categorias' ),
		'display_on'     => 'shop_and_tax',
	);
}

/**
 * Devuelve la configuración guardada mezclada con los valores por defecto.
 *
 * @param string|null $key Clave concreta a devolver.
 * @return mixed
 */
function wcfc_get_setting( $key = null ) {
	$settings = wp_parse_args( (array) get_option( WCFC_OPTION, array() ), wcfc_default_settings() );

	if ( null === $key ) {
		return $settings;
	}

	return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
}

/**
 * Arranca el plugin cuando WooCommerce está disponible.
 */
function wcfc_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'wcfc_missing_woocommerce_notice' );
		return;
	}

	load_plugin_textdomain( 'wc-filtro-categorias', false, dirname( plugin_basename( WCFC_FILE ) ) . '/languages' );

	require_once WCFC_PATH . 'includes/class-wcfc-frontend.php';
	require_once WCFC_PATH . 'includes/class-wcfc-ajax.php';

	WCFC_Frontend::instance();
	WCFC_Ajax::instance();

	if ( is_admin() ) {
		require_once WCFC_PATH . 'includes/class-wcfc-settings.php';
		WCFC_Settings::instance();
	}
}
add_action( 'plugins_loaded', 'wcfc_init' );

/**
 * Aviso cuando WooCommerce no está activo.
 */
function wcfc_missing_woocommerce_notice() {
	echo '<div class="notice notice-error"><p>';
	echo esc_html__( 'WC Filtro de Categorías necesita que WooCommerce esté instalado y activo.', 'wc-filtro-categorias' );
	echo '</p></div>';
}

/**
 * Declara compatibilidad con el almacenamiento HPOS de WooCommerce.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WCFC_FILE, true );
		}
	}
);

/**
 * Enlace directo a los ajustes desde la lista de plugins.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( WCFC_FILE ),
	function ( $links ) {
		$url = admin_url( 'admin.php?page=wcfc-settings' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Ajustes', 'wc-filtro-categorias' ) . '</a>' );
		return $links;
	}
);
