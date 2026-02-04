<?php
/**
 * Plugin Name: Amazon Auto Poster Pro
 * Description: Auto-import and auto-post Amazon affiliate products (manual/demo importer included). Includes Best Rated widget, shortcode, and Gutenberg block.
 * Version: 1.0.0
 * Author: Amazon Auto Poster Pro
 * Text Domain: amazon-auto-poster-pro
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'AAPP_VERSION', '1.0.0' );
define( 'AAPP_PLUGIN_FILE', __FILE__ );
define( 'AAPP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AAPP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once AAPP_PLUGIN_DIR . 'includes/class-aapp-plugin.php';

function aapp_bootstrap() {
    return \AAPP\Plugin::instance();
}
aapp_bootstrap();
