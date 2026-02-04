<?php
namespace AAPP;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Settings {
    const OPTION_KEY = 'aapp_settings';

    public static function defaults() {
        return [
            'associate_tag' => '',
            'extra_tags' => '',
            'region' => 'US',
            'post_status' => 'draft',
            'posts_per_import' => 5,
            'min_rating' => 4.0,
            'min_reviews' => 10,
            'price_min' => '',
            'price_max' => '',
            'sort_by' => 'best_rated',
            'default_category' => '',
            'auto_create_category' => 1,
            'keywords' => "gaming laptop
kitchen appliance
phone accessories",
            'content_template' => self::default_template(),
            'import_interval' => 'hourly',
            'update_interval' => 'daily',
            'disclaimer' => 'As an Amazon Associate I earn from qualifying purchases.',
        ];
    }

    public static function get() {
        $saved = get_option( self::OPTION_KEY, [] );
        return wp_parse_args( is_array( $saved ) ? $saved : [], self::defaults() );
    }

    public static function update( $data ) {
        $current = self::get();
        $new = array_merge( $current, $data );
        update_option( self::OPTION_KEY, $new );
    }

    public static function register_settings() {
        register_setting( 'aapp_settings_group', self::OPTION_KEY, [
            'type' => 'array',
            'sanitize_callback' => [ __CLASS__, 'sanitize' ],
            'default' => self::defaults(),
        ] );
    }

    public static function sanitize( $input ) {
        $out = self::get();

        $fields_text = [
            'associate_tag','extra_tags','region','post_status','sort_by',
            'default_category','keywords','content_template','import_interval','update_interval','disclaimer'
        ];

        foreach ( $fields_text as $k ) {
            if ( isset( $input[$k] ) ) {
                $out[$k] = is_string( $input[$k] ) ? wp_kses_post( $input[$k] ) : $input[$k];
            }
        }

        $out['posts_per_import'] = isset( $input['posts_per_import'] ) ? max( 1, intval( $input['posts_per_import'] ) ) : $out['posts_per_import'];
        $out['min_rating'] = isset( $input['min_rating'] ) ? floatval( $input['min_rating'] ) : $out['min_rating'];
        $out['min_reviews'] = isset( $input['min_reviews'] ) ? intval( $input['min_reviews'] ) : $out['min_reviews'];

        $out['price_min'] = isset( $input['price_min'] ) ? sanitize_text_field( $input['price_min'] ) : $out['price_min'];
        $out['price_max'] = isset( $input['price_max'] ) ? sanitize_text_field( $input['price_max'] ) : $out['price_max'];

        $out['auto_create_category'] = isset( $input['auto_create_category'] ) ? (int) (bool) $input['auto_create_category'] : 0;

        return $out;
    }

    public static function default_template() {
        return <<<HTML
<div class="aapp-product-card">
  <div class="aapp-product-media">{image}</div>
  <div class="aapp-product-body">
    <h2 class="aapp-product-title">{title}</h2>
    <div class="aapp-product-meta">
      <span class="aapp-product-price">{price}</span>
      <span class="aapp-product-rating">⭐ {rating} ({reviews} reviews)</span>
      <span class="aapp-product-availability">{availability}</span>
    </div>
    <div class="aapp-product-desc">{description}</div>
    <div class="aapp-product-cta">{buy_button}</div>
    <p class="aapp-disclaimer">{disclaimer}</p>
  </div>
</div>
HTML;
    }
}
