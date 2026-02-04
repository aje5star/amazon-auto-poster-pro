<?php
namespace AAPP;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Cron {
    public static function activate() {
        if ( ! wp_next_scheduled( 'aapp_cron_import' ) ) {
            wp_schedule_event( time() + 60, 'hourly', 'aapp_cron_import' );
        }
        if ( ! wp_next_scheduled( 'aapp_cron_update' ) ) {
            wp_schedule_event( time() + 120, 'daily', 'aapp_cron_update' );
        }
    }

    public static function deactivate() {
        $ts = wp_next_scheduled( 'aapp_cron_import' );
        if ( $ts ) wp_unschedule_event( $ts, 'aapp_cron_import' );

        $ts2 = wp_next_scheduled( 'aapp_cron_update' );
        if ( $ts2 ) wp_unschedule_event( $ts2, 'aapp_cron_update' );
    }

    public static function reschedule_from_settings() {
        $s = Settings::get();

        // Import schedule
        $import = $s['import_interval'] ?? 'hourly';
        self::reschedule_hook( 'aapp_cron_import', $import, 60 );

        // Update schedule
        $update = $s['update_interval'] ?? 'daily';
        self::reschedule_hook( 'aapp_cron_update', $update, 120 );
    }

    private static function reschedule_hook( $hook, $recurrence, $offset = 60 ) {
        $allowed = [ 'hourly', 'twicedaily', 'daily' ];
        if ( ! in_array( $recurrence, $allowed, true ) ) $recurrence = 'hourly';

        $ts = wp_next_scheduled( $hook );
        if ( $ts ) wp_unschedule_event( $ts, $hook );
        wp_schedule_event( time() + $offset, $recurrence, $hook );
    }
}
