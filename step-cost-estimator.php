<?php
/**
 * Plugin Name:       Step Cost Estimator
 * Plugin URI:        https://desarrollowebdigital.com/plugins/step-cost-estimator/
 * Description:       Multi-step cost calculator. Configure steps, fields (dropdown, checkbox, number) with prices and complete style controls from the admin. Embed with the [step-cost-estimator] shortcode.
 * Version:           1.2.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Desarrollo Web Digital
 * Author URI:        https://desarrollowebdigital.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       step-cost-estimator
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'STCE_VERSION', '1.2.1' );
define( 'STCE_FILE', __FILE__ );
define( 'STCE_DIR', plugin_dir_path( STCE_FILE ) );
define( 'STCE_URL', plugin_dir_url( STCE_FILE ) );

require_once STCE_DIR . 'admin/class-stce-admin.php';
require_once STCE_DIR . 'public/class-stce-public.php';

function stce_init() {
    new STCE_Admin();
    new STCE_Public();
}

/**
 * Carga las traducciones del plugin.
 */
function stce_load_textdomain() {
    load_plugin_textdomain( 'step-cost-estimator', false, dirname( plugin_basename( STCE_FILE ) ) . '/languages' );
}
add_action( 'init', 'stce_load_textdomain' );

add_action( 'plugins_loaded', 'stce_init' );
