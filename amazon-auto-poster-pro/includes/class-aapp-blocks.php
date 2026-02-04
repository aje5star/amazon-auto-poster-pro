<?php
namespace AAPP;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Blocks {
    public static function register() {
        // Register block script
        wp_register_script(
            'aapp-blocks',
            AAPP_PLUGIN_URL . 'assets/js/blocks.js',
            [ 'wp-blocks', 'wp-element', 'wp-editor', 'wp-components', 'wp-i18n' ],
            AAPP_VERSION,
            true
        );

        register_block_type( 'aapp/best-rated', [
            'editor_script' => 'aapp-blocks',
            'render_callback' => [ __CLASS__, 'render_best_rated' ],
            'attributes' => [
                'limit' => [ 'type' => 'number', 'default' => 6 ],
                'category' => [ 'type' => 'string', 'default' => '' ],
                'title' => [ 'type' => 'string', 'default' => 'Best Rated Products' ],
            ],
        ] );
    }

    public static function render_best_rated( $attributes ) {
        $limit = isset( $attributes['limit'] ) ? intval( $attributes['limit'] ) : 6;
        $category = isset( $attributes['category'] ) ? sanitize_text_field( $attributes['category'] ) : '';
        $title = isset( $attributes['title'] ) ? sanitize_text_field( $attributes['title'] ) : '';

        $html = '';
        if ( $title ) {
            $html .= '<h3 class="aapp-block-title">' . esc_html( $title ) . '</h3>';
        }

        $short = '[amazon_best_rated limit="' . $limit . '"';
        if ( $category ) $short .= ' category="' . esc_attr( $category ) . '"';
        $short .= ']';

        $html .= do_shortcode( $short );
        return $html;
    }
}
