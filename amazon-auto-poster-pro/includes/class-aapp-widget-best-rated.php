<?php
namespace AAPP;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Widget_Best_Rated extends \WP_Widget {

    public function __construct() {
        parent::__construct(
            'aapp_best_rated_widget',
            __( 'Amazon Best Rated Products (AAPP)', 'amazon-auto-poster-pro' ),
            [ 'description' => __( 'Displays best rated Amazon products imported by Amazon Auto Poster Pro.', 'amazon-auto-poster-pro' ) ]
        );
    }

    public static function register() {
        register_widget( __CLASS__ );
    }

    public function form( $instance ) {
        $title = $instance['title'] ?? __( 'Best Rated Products', 'amazon-auto-poster-pro' );
        $limit = isset( $instance['limit'] ) ? intval( $instance['limit'] ) : 5;
        ?>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id('title') ); ?>"><?php esc_html_e('Title:', 'amazon-auto-poster-pro'); ?></label>
            <input class="widefat" id="<?php echo esc_attr( $this->get_field_id('title') ); ?>" name="<?php echo esc_attr( $this->get_field_name('title') ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id('limit') ); ?>"><?php esc_html_e('Limit:', 'amazon-auto-poster-pro'); ?></label>
            <input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id('limit') ); ?>" name="<?php echo esc_attr( $this->get_field_name('limit') ); ?>" type="number" step="1" min="1" value="<?php echo esc_attr( $limit ); ?>">
        </p>
        <?php
    }

    public function update( $new_instance, $old_instance ) {
        $instance = [];
        $instance['title'] = sanitize_text_field( $new_instance['title'] ?? '' );
        $instance['limit'] = max( 1, intval( $new_instance['limit'] ?? 5 ) );
        return $instance;
    }

    public function widget( $args, $instance ) {
        $title = $instance['title'] ?? __( 'Best Rated Products', 'amazon-auto-poster-pro' );
        $limit = isset( $instance['limit'] ) ? intval( $instance['limit'] ) : 5;

        echo $args['before_widget'];
        if ( ! empty( $title ) ) {
            echo $args['before_title'] . esc_html( $title ) . $args['after_title'];
        }

        echo do_shortcode( '[amazon_best_rated limit="' . intval($limit) . '"]' );

        echo $args['after_widget'];
    }
}
