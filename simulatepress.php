<?php

/**
 * Plugin Name:       Simulatepress – Interactive Cost Estimator
 * Plugin URI:        https://desarrollowebdigital.com/plugins/simulatepress/
 * Description:       A WordPress plugin to build dynamic, multi-variable price calculators and service cost simulators. Helps businesses provide instant, customized quotes to users based on conditional logic and user-selected criteria.
 * Version:           1.0.0
 * Author:            Desarrollo Web Digital
 * Author URI:        https://desarrollowebdigital.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       simulatepress
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SIMULATEPRESS_VERSION', '1.0.0' );
define( 'SIMULATEPRESS_FILE', __FILE__ );
define( 'SIMULATEPRESS_DIR', plugin_dir_path( SIMULATEPRESS_FILE ) );
define( 'SIMULATEPRESS_URL', plugin_dir_url( SIMULATEPRESS_FILE ) );

require_once SIMULATEPRESS_DIR . 'admin/class-simulatepress-admin.php';
require_once SIMULATEPRESS_DIR . 'public/class-simulatepress-public.php';

function simulatepress_init() {
    load_plugin_textdomain( 'simulatepress', false, dirname( plugin_basename( SIMULATEPRESS_FILE ) ) . '/languages/' );

    new SimulatePress_Admin();
    new SimulatePress_Public();
}
add_action( 'plugins_loaded', 'simulatepress_init' );
