<?php
namespace AAPP;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Plugin {
    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->includes();
        $this->hooks();
    }

    private function includes() {
        require_once AAPP_PLUGIN_DIR . 'includes/class-aapp-cpt.php';
        require_once AAPP_PLUGIN_DIR . 'includes/class-aapp-settings.php';
        require_once AAPP_PLUGIN_DIR . 'includes/class-aapp-admin.php';
        require_once AAPP_PLUGIN_DIR . 'includes/class-aapp-cron.php';
        require_once AAPP_PLUGIN_DIR . 'includes/class-aapp-importer.php';
        require_once AAPP_PLUGIN_DIR . 'includes/class-aapp-shortcodes.php';
        require_once AAPP_PLUGIN_DIR . 'includes/class-aapp-widget-best-rated.php';
        require_once AAPP_PLUGIN_DIR . 'includes/class-aapp-blocks.php';
        require_once AAPP_PLUGIN_DIR . 'includes/class-aapp-logger.php';
        require_once AAPP_PLUGIN_DIR . 'includes/class-aapp-utils.php';
    }

    private function hooks() {
        add_action( 'init', [ __NAMESPACE__ . '\CPT', 'register' ] );
        add_action( 'init', [ __NAMESPACE__ . '\Shortcodes', 'register' ] );

        add_action( 'admin_menu', [ __NAMESPACE__ . '\Admin', 'register_menu' ] );
        add_action( 'admin_init', [ __NAMESPACE__ . '\Settings', 'register_settings' ] );

        add_action( 'wp_enqueue_scripts', [ __NAMESPACE__ . '\Admin', 'enqueue_front_assets' ] );
        add_action( 'admin_enqueue_scripts', [ __NAMESPACE__ . '\Admin', 'enqueue_admin_assets' ] );

        add_action( 'widgets_init', [ __NAMESPACE__ . '\Widget_Best_Rated', 'register' ] );

        add_action( 'init', [ __NAMESPACE__ . '\Blocks', 'register' ] );

        register_activation_hook( AAPP_PLUGIN_FILE, [ __NAMESPACE__ . '\Cron', 'activate' ] );
        register_deactivation_hook( AAPP_PLUGIN_FILE, [ __NAMESPACE__ . '\Cron', 'deactivate' ] );

        add_action( 'aapp_cron_import', [ __NAMESPACE__ . '\Importer', 'cron_import' ] );
        add_action( 'aapp_cron_update', [ __NAMESPACE__ . '\Importer', 'cron_update' ] );
    }
}
