<?php
namespace AAPP;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Importer {

    /**
     * NOTE:
     * This plugin ships with a DEMO importer (no Amazon PA-API calls) so it works out of the box.
     * To connect real Amazon PA-API, replace fetch_products() with PA-API integration.
     */

    public static function cron_import() {
        self::run_import( 'cron' );
    }

    public static function cron_update() {
        self::run_update( 'cron' );
    }

    public static function run_import( $source = 'manual' ) {
        $s = Settings::get();
        $keywords = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $s['keywords'] ) ) );
        $keyword = ! empty( $keywords ) ? $keywords[ array_rand( $keywords ) ] : 'amazon product';

        $products = self::fetch_products( $keyword, intval( $s['posts_per_import'] ) );

        $created = 0;
        $skipped = 0;

        foreach ( $products as $p ) {
            if ( empty( $p['asin'] ) ) continue;

            // Filters
            if ( floatval( $p['rating'] ) < floatval( $s['min_rating'] ) ) continue;
            if ( intval( $p['reviews'] ) < intval( $s['min_reviews'] ) ) continue;

            $existing = Utils::find_existing_by_asin( $p['asin'] );
            if ( $existing ) {
                $skipped++;
                continue;
            }

            $post_id = self::create_product_post( $p, $keyword );
            if ( $post_id ) {
                $created++;
            }
        }

        Logger::add( 'Import finished', 'info', [
            'source' => $source,
            'keyword' => $keyword,
            'created' => $created,
            'skipped' => $skipped,
        ] );

        return [ 'created' => $created, 'skipped' => $skipped ];
    }

    public static function run_update( $source = 'manual' ) {
        // Demo update: mark last_updated timestamp for recent products.
        $q = new \WP_Query([
            'post_type' => CPT::POST_TYPE,
            'post_status' => 'any',
            'posts_per_page' => 20,
            'orderby' => 'date',
            'order' => 'DESC',
            'fields' => 'ids',
        ]);

        $updated = 0;
        foreach ( $q->posts as $post_id ) {
            update_post_meta( $post_id, '_amazon_last_updated', current_time( 'mysql' ) );
            $updated++;
        }

        Logger::add( 'Update finished', 'info', [
            'source' => $source,
            'updated' => $updated,
        ] );

        return [ 'updated' => $updated ];
    }

    private static function create_product_post( $p, $keyword ) {
        $s = Settings::get();

        $title = sanitize_text_field( $p['title'] ?? 'Amazon Product' );

        $content = self::render_template( $p );

        $postarr = [
            'post_type' => CPT::POST_TYPE,
            'post_title' => $title,
            'post_content' => $content,
            'post_status' => in_array( $s['post_status'], ['draft','publish'], true ) ? $s['post_status'] : 'draft',
        ];

        $post_id = wp_insert_post( $postarr, true );
        if ( is_wp_error( $post_id ) ) {
            Logger::add( 'Failed to create post', 'error', [ 'error' => $post_id->get_error_message() ] );
            return 0;
        }

        // Category assignment (WP categories)
        $cat_name = $s['default_category'];
        if ( empty( $cat_name ) && ! empty( $keyword ) ) {
            $cat_name = ucwords( $keyword );
        }

        if ( ! empty( $cat_name ) && ! empty( $s['auto_create_category'] ) ) {
            $term_id = Utils::maybe_create_category( $cat_name );
            if ( $term_id ) {
                wp_set_post_categories( $post_id, [ $term_id ], false );
            }
        }

        // Save meta
        update_post_meta( $post_id, '_amazon_asin', sanitize_text_field( $p['asin'] ) );
        update_post_meta( $post_id, '_amazon_price', sanitize_text_field( $p['price'] ) );
        update_post_meta( $post_id, '_amazon_rating', floatval( $p['rating'] ) );
        update_post_meta( $post_id, '_amazon_reviews', intval( $p['reviews'] ) );
        update_post_meta( $post_id, '_amazon_image_url', esc_url_raw( $p['image'] ) );
        update_post_meta( $post_id, '_amazon_availability', sanitize_text_field( $p['availability'] ) );
        update_post_meta( $post_id, '_amazon_last_updated', current_time( 'mysql' ) );

        $aff = Utils::build_affiliate_link( $p['url'], $s['associate_tag'] );
        update_post_meta( $post_id, '_amazon_affiliate_link', esc_url_raw( $aff ) );

        // Set featured image from remote URL (best-effort)
        if ( ! empty( $p['image'] ) ) {
            self::maybe_set_featured_image( $post_id, $p['image'] );
        }

        return $post_id;
    }

    private static function render_template( $p ) {
        $s = Settings::get();

        $aff = Utils::build_affiliate_link( $p['url'], $s['associate_tag'] );

        $placeholders = [
            '{title}' => esc_html( $p['title'] ?? '' ),
            '{image}' => ! empty( $p['image'] ) ? '<img src="' . esc_url( $p['image'] ) . '" alt="' . esc_attr( $p['title'] ?? '' ) . '" />' : '',
            '{price}' => ! empty( $p['price'] ) ? '<strong>' . esc_html( $p['price'] ) . '</strong>' : '',
            '{rating}' => esc_html( $p['rating'] ?? '' ),
            '{reviews}' => esc_html( $p['reviews'] ?? '' ),
            '{availability}' => esc_html( $p['availability'] ?? '' ),
            '{description}' => wp_kses_post( $p['description'] ?? '' ),
            '{affiliate_link}' => esc_url( $aff ),
            '{buy_button}' => '<a class="amazon-buy-button" href="' . esc_url( $aff ) . '" target="_blank" rel="nofollow sponsored noopener">Buy on Amazon</a>',
            '{disclaimer}' => esc_html( $s['disclaimer'] ?? '' ),
            '{pros_cons}' => '',
        ];

        $tpl = (string) ( $s['content_template'] ?? Settings::default_template() );
        $html = str_replace( array_keys( $placeholders ), array_values( $placeholders ), $tpl );

        return $html;
    }

    private static function maybe_set_featured_image( $post_id, $image_url ) {
        if ( ! function_exists( 'media_sideload_image' ) ) {
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }

        $image_url = esc_url_raw( $image_url );
        if ( empty( $image_url ) ) return;

        $tmp = download_url( $image_url );
        if ( is_wp_error( $tmp ) ) return;

        $file_array = [
            'name' => basename( wp_parse_url( $image_url, PHP_URL_PATH ) ),
            'tmp_name' => $tmp,
        ];

        $id = media_handle_sideload( $file_array, $post_id );
        if ( is_wp_error( $id ) ) {
            @unlink( $tmp );
            return;
        }

        set_post_thumbnail( $post_id, $id );
    }

    private static function fetch_products( $keyword, $limit = 5 ) {
        // DEMO dataset generator
        $limit = max( 1, min( 20, intval( $limit ) ) );
        $items = [];

        for ( $i = 1; $i <= $limit; $i++ ) {
            $asin = 'B0DEMO' . str_pad( (string) rand(1000, 9999), 4, '0', STR_PAD_LEFT ) . $i;
            $rating = round( rand(40, 50) / 10, 1 );
            $reviews = rand( 10, 2500 );
            $price = '$' . rand( 19, 399 ) . '.99';

            $items[] = [
                'asin' => $asin,
                'title' => ucwords( $keyword ) . " Product {$i}",
                'description' => 'Auto-imported demo product. Replace importer with Amazon PA-API to fetch real items.',
                'price' => $price,
                'rating' => $rating,
                'reviews' => $reviews,
                'availability' => ( rand(1, 10) > 2 ) ? 'In Stock' : 'Out of Stock',
                'image' => 'https://via.placeholder.com/800x800.png?text=Amazon+Product',
                'url' => 'https://www.amazon.com/dp/' . $asin,
            ];
        }

        return $items;
    }
}
