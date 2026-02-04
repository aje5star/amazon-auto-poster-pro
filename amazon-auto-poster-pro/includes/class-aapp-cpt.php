<?php
namespace AAPP;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class CPT {
    const POST_TYPE = 'amazon_product';

    public static function register() {
        $labels = [
            'name' => __( 'Amazon Products', 'amazon-auto-poster-pro' ),
            'singular_name' => __( 'Amazon Product', 'amazon-auto-poster-pro' ),
            'add_new' => __( 'Add New', 'amazon-auto-poster-pro' ),
            'add_new_item' => __( 'Add New Amazon Product', 'amazon-auto-poster-pro' ),
            'edit_item' => __( 'Edit Amazon Product', 'amazon-auto-poster-pro' ),
            'new_item' => __( 'New Amazon Product', 'amazon-auto-poster-pro' ),
            'view_item' => __( 'View Amazon Product', 'amazon-auto-poster-pro' ),
            'search_items' => __( 'Search Amazon Products', 'amazon-auto-poster-pro' ),
            'not_found' => __( 'No products found', 'amazon-auto-poster-pro' ),
            'menu_name' => __( 'Amazon Products', 'amazon-auto-poster-pro' ),
        ];

        register_post_type( self::POST_TYPE, [
            'labels' => $labels,
            'public' => true,
            'show_in_rest' => true,
            'has_archive' => true,
            'rewrite' => [ 'slug' => 'amazon-products' ],
            'menu_icon' => 'dashicons-cart',
            'supports' => [ 'title', 'editor', 'thumbnail', 'excerpt' ],
        ] );

        register_post_meta( self::POST_TYPE, '_amazon_asin', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field',
            'auth_callback' => function() { return current_user_can( 'edit_posts' ); },
        ] );

        $meta_fields = [
            '_amazon_price' => 'string',
            '_amazon_rating' => 'number',
            '_amazon_reviews' => 'number',
            '_amazon_affiliate_link' => 'string',
            '_amazon_image_url' => 'string',
            '_amazon_last_updated' => 'string',
            '_amazon_availability' => 'string',
        ];

        foreach ( $meta_fields as $key => $type ) {
            register_post_meta( self::POST_TYPE, $key, [
                'type' => $type,
                'single' => true,
                'show_in_rest' => true,
                'sanitize_callback' => function( $value ) use ( $type ) {
                    if ( 'number' === $type ) return floatval( $value );
                    return is_string( $value ) ? sanitize_text_field( $value ) : $value;
                },
                'auth_callback' => function() { return current_user_can( 'edit_posts' ); },
            ] );
        }
    }
}
