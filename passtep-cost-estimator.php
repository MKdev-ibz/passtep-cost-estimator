<?php
/**
 * Plugin Name:       Passtep – Cost Estimator
 * Plugin URI:        https://desarrollowebdigital.com/plugins/step-cost-estimator/
 * Description:       Multi-step cost calculator. Configure steps, fields (dropdown, checkbox, number) with prices and complete style controls from the admin. Embed with the [passtep-cost-estimator] shortcode.
 * Version:           1.3.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Desarrollo Web Digital
 * Author URI:        https://desarrollowebdigital.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       passtep-cost-estimator
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PASSTEP_VERSION', '1.3.0' );
define( 'PASSTEP_FILE', __FILE__ );
define( 'PASSTEP_DIR', plugin_dir_path( PASSTEP_FILE ) );
define( 'PASSTEP_URL', plugin_dir_url( PASSTEP_FILE ) );

require_once PASSTEP_DIR . 'admin/class-passtep-admin.php';
require_once PASSTEP_DIR . 'public/class-passtep-public.php';

function passtep_init() {
    new Passtep_Admin();
    new Passtep_Public();
}

// On init: the default example content is translatable, and translations must not load earlier.
add_action( 'init', 'passtep_init' );
