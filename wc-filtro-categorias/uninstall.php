<?php
/**
 * Limpieza al desinstalar el plugin.
 *
 * @package WC_Filtro_Categorias
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wcfc_settings' );
delete_site_option( 'wcfc_settings' );
