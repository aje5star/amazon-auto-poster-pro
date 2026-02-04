<?php
namespace AAPP;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class Admin {

    public static function register_menu() {
        add_menu_page(
            __( 'Amazon Auto Poster Pro', 'amazon-auto-poster-pro' ),
            __( 'Amazon Auto Poster Pro', 'amazon-auto-poster-pro' ),
            'manage_options',
            'aapp',
            [ __CLASS__, 'render_page' ],
            'dashicons-megaphone',
            56
        );
    }

    public static function enqueue_front_assets() {
        wp_enqueue_style( 'aapp-front', AAPP_PLUGIN_URL . 'assets/css/front.css', [], AAPP_VERSION );
    }

    public static function enqueue_admin_assets( $hook ) {
        if ( false === strpos( (string) $hook, 'aapp' ) ) return;

        wp_enqueue_style( 'aapp-admin', AAPP_PLUGIN_URL . 'assets/css/admin.css', [], AAPP_VERSION );
        wp_enqueue_script( 'aapp-admin', AAPP_PLUGIN_URL . 'assets/js/admin.js', [ 'jquery' ], AAPP_VERSION, true );

        wp_localize_script( 'aapp-admin', 'AAPP_ADMIN', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'aapp_admin_nonce' ),
        ] );
    }

    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) return;

        $tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'dashboard';

        // Handle actions
        if ( isset($_POST['aapp_action']) && check_admin_referer('aapp_action_nonce', 'aapp_nonce') ) {
            $action = sanitize_key( $_POST['aapp_action'] );

            if ( $action === 'run_import' ) {
                $res = Importer::run_import( 'admin' );
                add_settings_error( 'aapp', 'aapp_import', sprintf( 'Import done. Created: %d, Skipped: %d', $res['created'], $res['skipped'] ), 'updated' );
            }

            if ( $action === 'run_update' ) {
                $res = Importer::run_update( 'admin' );
                add_settings_error( 'aapp', 'aapp_update', sprintf( 'Update done. Updated: %d', $res['updated'] ), 'updated' );
            }

            if ( $action === 'clear_logs' ) {
                Logger::clear();
                add_settings_error( 'aapp', 'aapp_logs', 'Logs cleared.', 'updated' );
            }

            if ( $action === 'reschedule' ) {
                Cron::reschedule_from_settings();
                add_settings_error( 'aapp', 'aapp_cron', 'Cron rescheduled from settings.', 'updated' );
            }
        }

        settings_errors('aapp');

        $s = Settings::get();
        ?>
        <div class="wrap aapp-wrap">
            <h1 class="aapp-title"><?php esc_html_e('Amazon Auto Poster Pro', 'amazon-auto-poster-pro'); ?></h1>

            <nav class="aapp-tabs">
                <?php self::tab_link('dashboard', 'Dashboard', $tab); ?>
                <?php self::tab_link('settings', 'Import Settings', $tab); ?>
                <?php self::tab_link('template', 'Post Template', $tab); ?>
                <?php self::tab_link('automation', 'Cron & Automation', $tab); ?>
                <?php self::tab_link('logs', 'Logs', $tab); ?>
                <?php self::tab_link('shortcodes', 'Shortcodes', $tab); ?>
            </nav>

            <div class="aapp-panel">
                <?php if ( $tab === 'dashboard' ) : ?>
                    <div class="aapp-cards">
                        <?php
                        $count = wp_count_posts( CPT::POST_TYPE );
                        $published = isset($count->publish) ? intval($count->publish) : 0;
                        $draft = isset($count->draft) ? intval($count->draft) : 0;
                        ?>
                        <div class="aapp-card">
                            <div class="aapp-card-label">Products Published</div>
                            <div class="aapp-card-value"><?php echo esc_html($published); ?></div>
                        </div>
                        <div class="aapp-card">
                            <div class="aapp-card-label">Drafts</div>
                            <div class="aapp-card-value"><?php echo esc_html($draft); ?></div>
                        </div>
                        <div class="aapp-card">
                            <div class="aapp-card-label">Associate Tag</div>
                            <div class="aapp-card-value"><?php echo esc_html( $s['associate_tag'] ?: 'Not set' ); ?></div>
                        </div>
                    </div>

                    <form method="post" class="aapp-actions">
                        <?php wp_nonce_field('aapp_action_nonce', 'aapp_nonce'); ?>
                        <button class="button button-primary" name="aapp_action" value="run_import">
                            Run Import Now
                        </button>
                        <button class="button" name="aapp_action" value="run_update">
                            Run Update Now
                        </button>
                        <button class="button" name="aapp_action" value="reschedule">
                            Reschedule Cron
                        </button>
                    </form>

                    <div class="aapp-note">
                        <strong>Note:</strong> This plugin ships with a demo importer (placeholder products).
                        To fetch real Amazon items, connect Amazon PA-API in <code>includes/class-aapp-importer.php</code>.
                    </div>

                <?php elseif ( $tab === 'settings' ) : ?>
                    <form method="post" action="options.php" class="aapp-form">
                        <?php
                        settings_fields( 'aapp_settings_group' );
                        $opt = Settings::OPTION_KEY;
                        ?>
                        <div class="aapp-grid-2">
                            <div class="aapp-field">
                                <label>Amazon Associate Tag (Store ID)</label>
                                <input type="text" name="<?php echo esc_attr($opt); ?>[associate_tag]" value="<?php echo esc_attr($s['associate_tag']); ?>" placeholder="example-20">
                            </div>

                            <div class="aapp-field">
                                <label>Region</label>
                                <select name="<?php echo esc_attr($opt); ?>[region]">
                                    <?php foreach ( ['US','UK','DE','FR','CA','IT','ES','NL'] as $r ) : ?>
                                        <option value="<?php echo esc_attr($r); ?>" <?php selected($s['region'], $r); ?>><?php echo esc_html($r); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="aapp-field">
                                <label>Post Status</label>
                                <select name="<?php echo esc_attr($opt); ?>[post_status]">
                                    <option value="draft" <?php selected($s['post_status'], 'draft'); ?>>Draft</option>
                                    <option value="publish" <?php selected($s['post_status'], 'publish'); ?>>Publish</option>
                                </select>
                            </div>

                            <div class="aapp-field">
                                <label>Products per Import</label>
                                <input type="number" min="1" max="20" name="<?php echo esc_attr($opt); ?>[posts_per_import]" value="<?php echo esc_attr($s['posts_per_import']); ?>">
                            </div>

                            <div class="aapp-field">
                                <label>Min Rating</label>
                                <input type="number" step="0.1" min="0" max="5" name="<?php echo esc_attr($opt); ?>[min_rating]" value="<?php echo esc_attr($s['min_rating']); ?>">
                            </div>

                            <div class="aapp-field">
                                <label>Min Reviews</label>
                                <input type="number" min="0" name="<?php echo esc_attr($opt); ?>[min_reviews]" value="<?php echo esc_attr($s['min_reviews']); ?>">
                            </div>

                            <div class="aapp-field">
                                <label>Default Category (optional)</label>
                                <input type="text" name="<?php echo esc_attr($opt); ?>[default_category]" value="<?php echo esc_attr($s['default_category']); ?>" placeholder="Best Laptops">
                            </div>

                            <div class="aapp-field">
                                <label>Auto-create Category</label>
                                <label class="aapp-toggle">
                                    <input type="checkbox" name="<?php echo esc_attr($opt); ?>[auto_create_category]" value="1" <?php checked( (int)$s['auto_create_category'], 1 ); ?>>
                                    <span>Enable</span>
                                </label>
                            </div>

                            <div class="aapp-field aapp-span-2">
                                <label>Keywords (one per line)</label>
                                <textarea name="<?php echo esc_attr($opt); ?>[keywords]" rows="5"><?php echo esc_textarea($s['keywords']); ?></textarea>
                            </div>

                            <div class="aapp-field aapp-span-2">
                                <label>Affiliate Disclaimer</label>
                                <input type="text" name="<?php echo esc_attr($opt); ?>[disclaimer]" value="<?php echo esc_attr($s['disclaimer']); ?>">
                            </div>
                        </div>

                        <p>
                            <button class="button button-primary">Save Settings</button>
                        </p>
                    </form>

                <?php elseif ( $tab === 'template' ) : ?>
                    <form method="post" action="options.php" class="aapp-form">
                        <?php settings_fields( 'aapp_settings_group' ); $opt = Settings::OPTION_KEY; ?>
                        <div class="aapp-field">
                            <label>Post Template (HTML + placeholders)</label>
                            <textarea name="<?php echo esc_attr($opt); ?>[content_template]" rows="16"><?php echo esc_textarea($s['content_template']); ?></textarea>
                            <p class="description">
                                Placeholders: {title} {image} {price} {rating} {reviews} {availability} {affiliate_link} {buy_button} {description} {disclaimer}
                            </p>
                        </div>
                        <p>
                            <button class="button button-primary">Save Template</button>
                        </p>
                    </form>

                <?php elseif ( $tab === 'automation' ) : ?>
                    <form method="post" action="options.php" class="aapp-form">
                        <?php settings_fields( 'aapp_settings_group' ); $opt = Settings::OPTION_KEY; ?>
                        <div class="aapp-grid-2">
                            <div class="aapp-field">
                                <label>Import Interval</label>
                                <select name="<?php echo esc_attr($opt); ?>[import_interval]">
                                    <option value="hourly" <?php selected($s['import_interval'], 'hourly'); ?>>Hourly</option>
                                    <option value="twicedaily" <?php selected($s['import_interval'], 'twicedaily'); ?>>Twice Daily</option>
                                    <option value="daily" <?php selected($s['import_interval'], 'daily'); ?>>Daily</option>
                                </select>
                            </div>

                            <div class="aapp-field">
                                <label>Update Interval</label>
                                <select name="<?php echo esc_attr($opt); ?>[update_interval]">
                                    <option value="daily" <?php selected($s['update_interval'], 'daily'); ?>>Daily</option>
                                    <option value="twicedaily" <?php selected($s['update_interval'], 'twicedaily'); ?>>Twice Daily</option>
                                    <option value="hourly" <?php selected($s['update_interval'], 'hourly'); ?>>Hourly</option>
                                </select>
                            </div>
                        </div>
                        <p>
                            <button class="button button-primary">Save Automation</button>
                        </p>
                    </form>

                    <form method="post" class="aapp-actions">
                        <?php wp_nonce_field('aapp_action_nonce', 'aapp_nonce'); ?>
                        <button class="button" name="aapp_action" value="reschedule">Apply & Reschedule Cron</button>
                    </form>

                <?php elseif ( $tab === 'logs' ) : ?>
                    <form method="post" class="aapp-actions">
                        <?php wp_nonce_field('aapp_action_nonce', 'aapp_nonce'); ?>
                        <button class="button" name="aapp_action" value="clear_logs">Clear Logs</button>
                    </form>

                    <div class="aapp-logs">
                        <?php
                        $logs = Logger::all();
                        if ( empty( $logs ) ) {
                            echo '<p>No logs yet.</p>';
                        } else {
                            echo '<table class="widefat striped"><thead><tr><th>Time</th><th>Level</th><th>Message</th><th>Context</th></tr></thead><tbody>';
                            foreach ( $logs as $row ) {
                                echo '<tr>';
                                echo '<td>' . esc_html( $row['time'] ) . '</td>';
                                echo '<td><span class="aapp-badge aapp-' . esc_attr($row['level']) . '">' . esc_html( strtoupper($row['level']) ) . '</span></td>';
                                echo '<td>' . esc_html( $row['message'] ) . '</td>';
                                echo '<td><code>' . esc_html( $row['context'] ) . '</code></td>';
                                echo '</tr>';
                            }
                            echo '</tbody></table>';
                        }
                        ?>
                    </div>

                <?php elseif ( $tab === 'shortcodes' ) : ?>
                    <div class="aapp-shortcodes">
                        <h2>Shortcodes</h2>
                        <ul>
                            <li><code>[amazon_products limit="10" category="electronics"]</code></li>
                            <li><code>[amazon_best_rated limit="10" category="kitchen"]</code></li>
                            <li><code>[amazon_latest limit="10"]</code></li>
                            <li><code>[amazon_product asin="B0XXXXXXX"]</code></li>
                        </ul>

                        <h2>Gutenberg Block</h2>
                        <p>Add block: <strong>AAPP – Best Rated Products</strong></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    private static function tab_link( $key, $label, $active ) {
        $url = admin_url( 'admin.php?page=aapp&tab=' . $key );
        $cls = ( $key === $active ) ? 'aapp-tab active' : 'aapp-tab';
        echo '<a class="' . esc_attr($cls) . '" href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
    }
}
