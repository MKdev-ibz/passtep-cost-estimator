<?php
/**
 * Limpieza al borrar el plugin: elimina su configuración.
 *
 * @package Step_Cost_Estimator
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'stce_settings' );

if ( is_multisite() ) {
	delete_site_option( 'stce_settings' );
}
