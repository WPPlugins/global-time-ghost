<?php
/**
 * Plugin Name: Global Time Ghost – Local Time Converter
 * Plugin URI:  https://wordpress.org/plugins/global-time-ghost/
 * Description: Show any UTC time in the visitor's real local timezone. Gutenberg block + shortcode. Works everywhere. ~4 KB.
 * Version:     2.2.0
 * Author:      PluginJoy
 * Author URI:  https://pluginjoy.com
 * License:     GPL-2.0-or-later
 * Text Domain: global-time-ghost
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'GTG_VERSION', '2.2.0' );
define( 'GTG_FILE',    __FILE__ );

class Global_Time_Ghost {
    private static $instance = null;
    public static function get() { return self::$instance ?? ( self::$instance = new self() ); }

    private function __construct() {
        add_action( 'init',                  [ $this, 'init' ] );
        add_action( 'wp_enqueue_scripts',    [ $this, 'maybe_enqueue' ] );
        add_action( 'wp_ajax_gtg_set_timezone',     [ $this, 'ajax' ] );
        add_action( 'wp_ajax_nopriv_gtg_set_timezone', [ $this, 'ajax' ] );
        add_shortcode( 'gtg_time',   [ $this, 'shortcode' ] );
        add_shortcode( 'local_time', [ $this, 'shortcode' ] );
        add_action( 'init',          [ $this, 'register_block' ] );
        add_action( 'wp_head',       [ $this, 'css' ], 99 );

        // Admin features
        add_action( 'admin_menu',           [ $this, 'admin_menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'admin_assets' ] );
        add_action( 'admin_init',           [ $this, 'handle_review_request' ] );
        add_action( 'wp_ajax_gtg_dismiss_review', [ $this, 'dismiss_review' ] );
    }

    public function init() {
        if ( ! get_option('gtg_install_time') ) update_option('gtg_install_time', time());
        load_plugin_textdomain( 'global-time-ghost', false, dirname( plugin_basename( GTG_FILE ) ) . '/languages' );
    }

    // ───── All your working functions (same as before) ─────
    public function maybe_enqueue() {
        global $post; $load = is_customize_preview() || is_customize_preview();
        if ( is_a($post,'WP_Post') && (has_shortcode($post->post_content,'gtg_time') || has_shortcode($post->post_content,'local_time')) ) $load = true;
        if ( class_exists('WooCommerce') && is_product() ) $load = true;
        if ($load) {
            wp_enqueue_script('gtg-timezone', plugins_url('assets/timezone.js', GTG_FILE), ['jquery'], GTG_VERSION, true);
            wp_localize_script('gtg-timezone', 'gtg_ajax', ['ajax_url' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('gtg_nonce')]);
        }
    }

    public function ajax() {
        check_ajax_referer('gtg_nonce','nonce');
        $tz = !empty($_POST['tz']) ? sanitize_text_field(wp_unslash($_POST['tz'])) : '';
        if ($tz && in_array($tz, timezone_identifiers_list(), true)) {
            setcookie('gtg_timezone', $tz, time() + DAY_IN_SECONDS * 180, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true);
            wp_send_json_success();
        }
        wp_send_json_error();
    }

    private function tz() {
        static $c = null;
        if ($c !== null) return $c;
        if (!empty($_COOKIE['gtg_timezone'])) {
            $t = sanitize_text_field(wp_unslash($_COOKIE['gtg_timezone']));
            if (in_array($t, timezone_identifiers_list(), true)) return $c = $t;
        }
        return $c = 'UTC';
    }

    public function shortcode( $atts ) {
        $a = shortcode_atts(['date'=>'','utc'=>'','format'=>get_option('date_format').' '.get_option('time_format'),'badge'=>'yes','class'=>''], $atts, 'gtg_time');
        $raw = $a['date'] ?: $a['utc'] ?: current_time('mysql',1);
        try {
            $dt = new DateTime($raw, new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone($this->tz()));
            $out = $dt->format($a['format']);
        } catch (Exception $e) { return '<span style="color:red">Invalid date</span>'; }
        $cls = 'gtg-local-time'.($a['class']?' '.esc_attr($a['class']):'');
        if (strtolower($a['badge'])==='no') return '<span class="'.esc_attr($cls).'">'.esc_html($out).'</span>';
        return '<span class="'.esc_attr($cls).'" title="'.esc_attr__('Your local time','global-time-ghost').'">'.esc_html($out).'</span>';
    }

    public function register_block() {
        if (function_exists('register_block_type')) register_block_type(__DIR__.'/block');
    }

    public function css() {
        echo '<style>
        .gtg-local-time{display:inline-block;background:#f5f0ff;color:#6952f4;padding:6px 13px;border-radius:9px;font-size:.94em;font-weight:600;margin:0 6px;vertical-align:middle;box-shadow:0 2px 6px rgba(105,82,244,.2);transition:all .25s}
        .gtg-local-time:hover{background:#ede4ff;transform:translateY(-1px);box-shadow:0 5px 12px rgba(105,82,244,.3)}
        </style>';
    }

    

    // ───── ADMIN MENU + STYLING IN YOUR COLOR #6952f4 ─────
    public function admin_menu() {
        add_menu_page(
            'Global Time Ghost',
            'Time Ghost',
            'manage_options',
            'gtg-dashboard',
            [$this, 'dashboard_page'],
            'dashicons-clock',
            82
        );
    }

    public function admin_assets($hook) {
        if ($hook !== 'toplevel_page_gtg-dashboard') return;
        wp_enqueue_style('gtg-admin', plugins_url('assets/admin.css', GTG_FILE), [], GTG_VERSION);
    }

    public function dashboard_page() { ?>
        echo '<style>
    .gtg-local-time{
        display:inline-block;background:#f5f0ff;color:#6952f4;padding:8px 16px;border-radius:16px;
        font-size:.96em;font-weight:600;margin:0 7px;vertical-align:middle;
        box-shadow:0 4px 12px rgba(105,82,244,.25);border:1px solid #e0d6ff;transition:all .3s ease;
    }
    .gtg-local-time:hover{
        background:#ede4ff;transform:translateY(-2px);box-shadow:0 10px 25px rgba(105,82,244,.35);
    }
    </style>';
    ?>
    <div class="wrap gtg-admin-wrap" style="max-width:1100px;margin:30px auto;">
        <div style="background:linear-gradient(135deg,#7952f4,#6952f4);color:#fff;padding:30px 40px;border-radius:12px;margin-bottom:40px;box-shadow:0 10px 30px rgba(105,82,244,.3);">
            <h1 style="margin:0;font-size:32px;">Global Time Ghost</h1>
            <p style="margin:10px 0 0;font-size:18px;opacity:0.95;">The #1 lightweight local timezone plugin</p>
        </div>

        <h2>Shortcode Examples – Watch the Badge Appear Live</h2>
        <table class="wp-list-table widefat fixed striped" style="margin:25px 0;">
            <thead><tr style="background:#6952f4;color:#fff;"><th style="width:380px;padding:16px;">Shortcode</th><th style="padding:16px;">Live Preview (this is exactly what visitors see)</th></tr></thead>
            <tbody>
                <tr><td><code>[gtg_time date="2025-12-25 15:00:code]</code></td><td><?php echo do_shortcode('[gtg_time date="2025-12-25 15:00:00"]'); ?></td></tr>
                <tr><td><code>[gtg_time date="2025-08-20 14:00:00" format="g:i A (T)"]</code></td><td><?php echo do_shortcode('[gtg_time date="2025-08-20 14:00:00" format="g:i A (T)"]'); ?></td></tr>
                <tr><td><code>[local_time date="2026-01-01 00:00:00"]</code></td><td><?php echo do_shortcode('[local_time date="2026-01-01 00:00:00"]'); ?></td></tr>
                <tr><td><code>[gtg_time date="2025-07-10 09:00:00" badge="no"]</code></td><td><?php echo do_shortcode('[gtg_time date="2025-07-10 09:00:00" badge="no"]'); ?></td></tr>
            </tbody>
        </table>

        <p style="background:#fff3cd;padding:15px;border-left:4px solid #ffc107;border-radius:4px;">
    The beautiful purple badge you see above is included in the free version.<br>
    <strong>Want to change the colors, add an icon, or make it match your brand?</strong><br>
    → <a href="https://pluginjoy.com/product/global-time-ghost-pro/" target="_blank"><strong>Upgrade to Pro → Full Badge Styler included</strong></a>
</p>

            <h2 style="margin-top:60px;">Free vs Pro Comparison</h2>
            <table class="gtg-comparison widefat" cellspacing="0">
                <thead>
                    <tr>
                        <th></th>
                        <th style="text-align:center;background:#f8f4ff;padding:25px;border-radius:12px 0 0 12px;">
                            <strong style="font-size:20px;color:#6952f4;">Free</strong><br><small>Perfect for starters</small>
                        </th>
                        <th style="text-align:center;background:linear-gradient(135deg,#a08cff,#7952f4);color:#fff;padding:30px;border-radius:0 12px 12px 0;position:relative;">
                            <strong style="font-size:26px;">Pro</strong><br><small>Lifetime license</small>
                            <span style="position:absolute;top:10px;right:10px;background:#ff1744;color:#fff;padding:6px 14px;border-radius:30px;font-size:13px;font-weight:bold;">BEST VALUE</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php $features = [
                        ['Shortcode & Gutenberg block', 'Yes', 'Yes'],
                        ['Automatic timezone detection', 'Yes', 'Yes'],
                        ['Works with all caches/CDNs', 'Yes', 'Yes'],
                        ['Beautiful badge styling', 'Yes', 'Yes'],
                        ['Fully customizable badge (color picker, icons, etc.)', 'No', 'Yes'],
                        ['Auto-convert The Events Calendar', 'No', 'Yes'],
                        ['Auto-convert WooCommerce times', 'No', 'Yes'],
                        ['Countdown timer shortcode', 'No', 'Yes'],
                        ['Works in email newsletters', 'No', 'Yes'],
                        ['[current_local_time] live clock', 'No', 'Yes'],
                        ['Priority support', 'No', 'Yes'],
                        ['Lifetime updates', 'Limited', 'Yes'],
                    ];
                    foreach($features as $f) echo "<tr><td><strong>$f[0]</strong></td><td style='text-align:center'>$f[1]</td><td style='text-align:center;color:#2e7d32;font-weight:600'>$f[2]</td></tr>";
                    ?>
                </tbody>
                <tfoot>
                    <tr style="background:transparent;">
                        <td></td>
                        <td style="text-align:center;padding:35px 0;"><strong>Always Free</strong></td>
                        <td style="text-align:center;padding:35px 0;">
                            <div style="font-size:32px;font-weight:bold;color:#6952f4;margin-bottom:12px;">$39</div>
                            <a href="https://pluginjoy.com/product/global-time-ghost-pro/" target="_blank" style="background:#6952f4;color:#fff;padding:16px 36px;border-radius:12px;text-decoration:none;font-size:19px;font-weight:bold;box-shadow:0 8px 20px rgba(105,82,244,.4);display:inline-block;">Get Pro Lifetime Now →</a>
                            <p style="margin:12px 0 0;font-size:14px;color:#555;">One-time payment • No subscription</p>
                        </td>
                    </tr>
                </tfoot>
            </table>

            <p style="text-align:center;margin-top:50px;color:#777;font-size:15px;">
                Made with ❤️ by <a href="https://pluginjoy.com" target="_blank">PluginJoy</a>
            </p>
        </div>
    <?php }

    // Review request system (7 days + reminder after 4 more days)
    public function handle_review_request() {
        if (!current_user_can('manage_options')) return;
        $days = (time() - (int)get_option('gtg_install_time', time())) / DAY_IN_SECONDS;

        if ($days >= 7 && get_option('gtg_review_dismissed') !== 'yes' && get_option('gtg_review_shown') !== 'yes') {
            add_action('admin_notices', [$this, 'review_notice']);
            update_option('gtg_review_shown', 'yes');
        } elseif ($days >= 11 && get_option('gtg_review_reminded') !== 'yes' && get_option('gtg_review_dismissed') !== 'yes') {
            add_action('admin_notices', [$this, 'review_notice_reminder']);
            update_option('gtg_review_reminded', 'yes');
        }
    }

    public function review_notice() {
        echo '<div class="notice notice-success is-dismissible"><p>Enjoying <strong>Global Time Ghost</strong>? Please consider leaving a <a href="https://wordpress.org/support/plugin/global-time-ghost/reviews/#new-post" target="_blank">5-star review</a> – it helps a lot! Thank you!</p></div>';
    }

    public function review_notice_reminder() {
        echo '<div class="notice notice-info is-dismissible"><p>Just a friendly reminder: a quick 5-star rating for <strong>Global Time Ghost</strong> would mean the world to us!</p><p><a href="https://wordpress.org/support/plugin/global-time-ghost/reviews/#new-post" target="_blank" class="button button-primary">Happy to review!</a> <a href="#" class="gtg-dismiss-review">Dismiss</a></p></div>';
        echo '<script>jQuery(function($){$(".gtg-dismiss-review").on("click",function(e){e.preventDefault();$.post(ajaxurl,{action:"gtg_dismiss_review"});$(this).closest(".notice").fadeOut();});});</script>';
    }

    public function dismiss_review() {
        update_option('gtg_review_dismissed', 'yes');
        wp_die();
    }
}

Global_Time_Ghost::get();