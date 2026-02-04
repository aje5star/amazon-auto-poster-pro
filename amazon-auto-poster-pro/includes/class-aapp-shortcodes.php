<?php
namespace AAPP;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Shortcodes {

    public static function register() {
        add_shortcode( 'amazon_products', [ __CLASS__, 'products' ] );
        add_shortcode( 'amazon_best_rated', [ __CLASS__, 'best_rated' ] );
        add_shortcode( 'amazon_latest', [ __CLASS__, 'latest' ] );
        add_shortcode( 'amazon_product', [ __CLASS__, 'single' ] );
    }

    public static function products( $atts ) {
        $atts = shortcode_atts([
            'limit' => 10,
            'category' => '',
        ], $atts );

        $args = [
            'post_type' => CPT::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => max(1, intval($atts['limit'])),
        ];

        if ( ! empty( $atts['category'] ) ) {
            $args['category_name'] = sanitize_title( $atts['category'] );
        }

        $q = new \WP_Query( $args );
        return self::render_cards( $q->posts );
    }

    public static function latest( $atts ) {
        $atts = shortcode_atts([
            'limit' => 10,
        ], $atts );

        $q = new \WP_Query([
            'post_type' => CPT::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => max(1, intval($atts['limit'])),
            'orderby' => 'date',
            'order' => 'DESC',
        ]);

        return self::render_cards( $q->posts );
    }

    public static function best_rated( $atts ) {
        $atts = shortcode_atts([
            'limit' => 10,
            'category' => '',
        ], $atts );

        $meta_query = [
            [
                'key' => '_amazon_rating',
                'compare' => 'EXISTS',
            ],
        ];

        $args = [
            'post_type' => CPT::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => max(1, intval($atts['limit'])),
            'meta_query' => $meta_query,
            'orderby' => [
                'meta_value_num' => 'DESC',
                'date' => 'DESC',
            ],
            'meta_key' => '_amazon_rating',
        ];

        if ( ! empty( $atts['category'] ) ) {
            $args['category_name'] = sanitize_title( $atts['category'] );
        }

        $q = new \WP_Query( $args );
        return self::render_cards( $q->posts );
    }

    public static function single( $atts ) {
        $atts = shortcode_atts([
            'asin' => '',
        ], $atts );

        $asin = sanitize_text_field( $atts['asin'] );
        if ( empty( $asin ) ) return '';

        $q = new \WP_Query([
            'post_type' => CPT::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'meta_key' => '_amazon_asin',
            'meta_value' => $asin,
        ]);

        return self::render_cards( $q->posts );
    }

    private static function render_cards( $posts ) {
        if ( empty( $posts ) ) {
            return '<div class="aapp-empty">No products found.</div>';
        }

        ob_start();
        echo '<div class="aapp-grid">';
        foreach ( $posts as $p ) {
            $id = $p->ID;
            $link = get_post_meta( $id, '_amazon_affiliate_link', true );
            $price = get_post_meta( $id, '_amazon_price', true );
            $rating = get_post_meta( $id, '_amazon_rating', true );
            $reviews = get_post_meta( $id, '_amazon_reviews', true );
            $availability = get_post_meta( $id, '_amazon_availability', true );
            $img = get_post_meta( $id, '_amazon_image_url', true );

            echo '<div class="aapp-card">';
            echo '<a class="aapp-card-media" href="' . esc_url( get_permalink( $id ) ) . '">';
            if ( has_post_thumbnail( $id ) ) {
                echo get_the_post_thumbnail( $id, 'medium_large' );
            } elseif ( $img ) {
                echo '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( get_the_title( $id ) ) . '" />';
            }
            echo '</a>';
            echo '<div class="aapp-card-body">';
            echo '<h3 class="aapp-card-title"><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></h3>';
            echo '<div class="aapp-card-meta">';
            if ( $price ) echo '<span class="aapp-price">' . esc_html( $price ) . '</span>';
            if ( $rating ) echo '<span class="aapp-rating">⭐ ' . esc_html( $rating ) . '</span>';
            if ( $reviews ) echo '<span class="aapp-reviews">(' . esc_html( $reviews ) . ')</span>';
            if ( $availability ) echo '<span class="aapp-availability">' . esc_html( $availability ) . '</span>';
            echo '</div>';
            if ( $link ) {
                echo '<div class="aapp-card-cta"><a class="amazon-buy-button" href="' . esc_url( $link ) . '" target="_blank" rel="nofollow sponsored noopener">Buy on Amazon</a></div>';
            }
            echo '</div></div>';
        }
        echo '</div>';
        return ob_get_clean();
    }
}
