<?php
namespace AAPP;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Logger {
    const OPTION_KEY = 'aapp_logs';

    public static function add( $message, $level = 'info', $context = [] ) {
        $logs = get_option( self::OPTION_KEY, [] );
        if ( ! is_array( $logs ) ) $logs = [];

        $logs[] = [
            'time' => current_time( 'mysql' ),
            'level' => sanitize_text_field( $level ),
            'message' => sanitize_text_field( $message ),
            'context' => wp_json_encode( $context ),
        ];

        // Keep last 300
        if ( count( $logs ) > 300 ) {
            $logs = array_slice( $logs, -300 );
        }

        update_option( self::OPTION_KEY, $logs );
    }

    public static function all() {
        $logs = get_option( self::OPTION_KEY, [] );
        return is_array( $logs ) ? array_reverse( $logs ) : [];
    }

    public static function clear() {
        update_option( self::OPTION_KEY, [] );
    }
}
