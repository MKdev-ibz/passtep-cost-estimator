<?php
/**
 * Limpieza al borrar el plugin: elimina su configuración.
 *
 * @package Passtep_Cost_Estimator
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'passtep_settings' );

if ( is_multisite() ) {
	delete_site_option( 'passtep_settings' );
}
