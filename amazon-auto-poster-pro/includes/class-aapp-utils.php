<?php
namespace AAPP;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Utils {
    public static function build_affiliate_link( $url, $associate_tag ) {
        $url = trim( (string) $url );
        if ( empty( $url ) ) return '';

        // If Amazon URL, append tag param (best-effort).
        $parsed = wp_parse_url( $url );
        if ( empty( $parsed['host'] ) ) return $url;

        $host = strtolower( $parsed['host'] );
        $is_amazon = ( false !== strpos( $host, 'amazon.' ) );

        if ( ! $is_amazon || empty( $associate_tag ) ) {
            return $url;
        }

        $query = [];
        if ( ! empty( $parsed['query'] ) ) {
            parse_str( $parsed['query'], $query );
        }
        $query['tag'] = $associate_tag;

        $scheme = isset( $parsed['scheme'] ) ? $parsed['scheme'] : 'https';
        $path = isset( $parsed['path'] ) ? $parsed['path'] : '/';
        $port = isset( $parsed['port'] ) ? ':' . $parsed['port'] : '';
        $user = isset( $parsed['user'] ) ? $parsed['user'] : '';
        $pass = isset( $parsed['pass'] ) ? ':' . $parsed['pass'] : '';
        $pass = ( $user || $pass ) ? "$pass@" : '';
        $host = $parsed['host'];

        $new = $scheme . '://' . $user . $pass . $host . $port . $path;
        $new .= '?' . http_build_query( $query );
        if ( isset( $parsed['fragment'] ) ) $new .= '#' . $parsed['fragment'];
        return $new;
    }

    public static function find_existing_by_asin( $asin ) {
        $asin = sanitize_text_field( $asin );
        if ( empty( $asin ) ) return 0;

        $q = new \WP_Query([
            'post_type' => CPT::POST_TYPE,
            'post_status' => 'any',
            'posts_per_page' => 1,
            'meta_key' => '_amazon_asin',
            'meta_value' => $asin,
            'fields' => 'ids',
        ]);

        return ! empty( $q->posts[0] ) ? intval( $q->posts[0] ) : 0;
    }

    public static function maybe_create_category( $name ) {
        $name = sanitize_text_field( $name );
        if ( empty( $name ) ) return 0;

        $term = term_exists( $name, 'category' );
        if ( $term && ! is_wp_error( $term ) ) {
            return intval( is_array($term) ? $term['term_id'] : $term );
        }

        $created = wp_insert_term( $name, 'category' );
        if ( is_wp_error( $created ) ) return 0;
        return intval( $created['term_id'] );
    }

    public static function format_price( $price ) {
        $price = trim( (string) $price );
        if ( $price === '' ) return '';
        return esc_html( $price );
    }
}
