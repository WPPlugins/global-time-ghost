<?php

// v3 review boost (since 2.4.1)
require_once plugin_dir_path( __FILE__ ) . 'includes/v3-review-boost.php';
/**
 * Plugin Name: Global Time Ghost – Local Time Converter
 * Plugin URI:  https://wordpress.org/plugins/global-time-ghost/
 * Description: Show any UTC time in the visitor's real local timezone. Gutenberg block + shortcode. Works everywhere. ~4 KB.
 * Version:     2.5.0
 * Author:      PluginJoy
 * Author URI:  https://pluginjoy.com
 * License:     GPL-2.0-or-later
 * Text Domain: global-time-ghost
 * Requires at least: 5.8
 * Tested up to: 6.9
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) exit;

define('GTG_VERSION', '2.5.0');
define('GTG_FILE', __FILE__);
define('GTG_DIR', plugin_dir_path(__FILE__));
define('GTG_URL', plugin_dir_url(__FILE__));
define('GTG_PRO_URL', 'https://pluginjoy.com/product/global-time-ghost-pro/');

class Global_Time_Ghost {
    private static $instance = null;
    public static function get() {
        return self::$instance ?? (self::$instance = new self());
    }

    private function __construct() {
        add_action('init', [$this, 'init']);
        add_action('wp_enqueue_scripts', [$this, 'maybe_enqueue']);
        add_action('wp_ajax_gtg_set_timezone', [$this, 'ajax']);
        add_action('wp_ajax_nopriv_gtg_set_timezone', [$this, 'ajax']);
        add_shortcode('gtg_time', [$this, 'shortcode']);
        add_shortcode('local_time', [$this, 'shortcode']);
        add_action('init', [$this, 'register_block']);
        add_action('wp_head', [$this, 'css'], 99);
        add_action('admin_menu', [$this, 'admin_menu']);
        add_action('admin_notices', [$this, 'review_banner']);
        add_action('wp_ajax_gtg_dismiss_review', [$this, 'dismiss_review']);
        add_action('wp_ajax_gtg_already_reviewed', [$this, 'already_reviewed']);
        add_filter('plugin_action_links_' . plugin_basename(GTG_FILE), [$this, 'action_links']);
    }

    public function init() {
        if (!get_option('gtg_install_time')) {
            update_option('gtg_install_time', time());
        }
        load_plugin_textdomain('global-time-ghost', false, dirname(plugin_basename(GTG_FILE)) . '/languages');
    }

    public function action_links($links) {
        $extra = [
            '<a href="' . esc_url(admin_url('admin.php?page=global-time-ghost')) . '">' . esc_html__('Settings', 'global-time-ghost') . '</a>',
            '<a href="' . esc_url(GTG_PRO_URL) . '" target="_blank" style="color:#9333ea;font-weight:600;">' . esc_html__('Get Pro', 'global-time-ghost') . '</a>',
        ];
        return array_merge($extra, $links);
    }

    public function maybe_enqueue() {
        global $post;
        $load = is_customize_preview();

        if (is_a($post, 'WP_Post') && (has_shortcode($post->post_content, 'gtg_time') || has_shortcode($post->post_content, 'local_time'))) {
            $load = true;
        }

        if (class_exists('WooCommerce') && is_product()) {
            $load = true;
        }

        if ($load) {
            wp_enqueue_script('gtg-timezone', GTG_URL . 'assets/timezone.js', ['jquery'], GTG_VERSION, true);
            wp_localize_script('gtg-timezone', 'gtgAjax', [
                'url'   => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('gtg_tz_nonce'),
            ]);
        }
    }

    public function ajax() {
        check_ajax_referer('gtg_tz_nonce', 'nonce');
        $tz = sanitize_text_field($_POST['timezone'] ?? '');
        if ($tz) {
            setcookie('gtg_user_tz', $tz, time() + YEAR_IN_SECONDS, '/');

            // Real stat tracking — increment counter and seen-timezones set.
            $count = (int) get_option('gtg_total_conversions', 0);
            update_option('gtg_total_conversions', $count + 1, false);

            $seen = get_option('gtg_seen_timezones', []);
            if (is_array($seen) && !in_array($tz, $seen, true)) {
                $seen[] = $tz;
                if (count($seen) > 200) {
                    $seen = array_slice($seen, -200);
                }
                update_option('gtg_seen_timezones', $seen, false);
            }

            wp_send_json_success(['timezone' => $tz]);
        }
        wp_send_json_error();
    }

    public function shortcode($atts) {
        $a = shortcode_atts([
            'date'   => '',
            'format' => 'F j, Y \a\t g:i A (T)',
            'class'  => '',
            'style'  => 'badge',
        ], $atts);

        if (empty($a['date'])) return '';

        $utc_time = strtotime($a['date']);
        if (!$utc_time) return '';

        $user_tz = $_COOKIE['gtg_user_tz'] ?? '';

        if ($user_tz) {
            try {
                $tz = new DateTimeZone($user_tz);
                $dt = new DateTime('@' . $utc_time);
                $dt->setTimezone($tz);
                $local = $dt->format($a['format']);
            } catch (Exception $e) {
                $local = gmdate($a['format'], $utc_time);
            }
        } else {
            $local = gmdate($a['format'], $utc_time);
        }

        $class = 'gtg-time';
        if ($a['style'] === 'badge') $class .= ' gtg-badge';
        if ($a['class']) $class .= ' ' . esc_attr($a['class']);

        return sprintf(
            '<span class="%s" data-utc="%s" data-format="%s">%s</span>',
            $class,
            esc_attr($utc_time),
            esc_attr($a['format']),
            esc_html($local)
        );
    }

    public function register_block() {
        if (!function_exists('register_block_type')) return;
        register_block_type(GTG_DIR . 'block');
    }

    public function css() {
        echo '<style id="gtg-styles">
        .gtg-badge{display:inline-block;background:linear-gradient(135deg,#9333ea,#7e22ce);color:#fff;padding:6px 14px;border-radius:6px;font-size:14px;font-weight:600;box-shadow:0 2px 8px rgba(147,51,234,0.3);transition:all 0.2s}
        .gtg-badge:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(147,51,234,0.4)}
        .gtg-time{font-weight:500}
        </style>';
    }

    public function admin_menu() {
        add_menu_page(
            'Global Time Ghost',
            'Global Time Ghost',
            'manage_options',
            'global-time-ghost',
            [$this, 'admin_page'],
            'dashicons-clock',
            81
        );
    }

    /**
     * Review reminder banner — shows once after 7 days of installation,
     * dismissable. Same pattern as Clarity SEO / SiteFix free plugins.
     */
    public function review_banner() {
        if (!current_user_can('manage_options')) return;
        $screen = get_current_screen();
        if (!$screen) return;
        // Only on the GTG settings page and Plugins screen.
        $allowed = ['toplevel_page_global-time-ghost', 'plugins'];
        if (!in_array($screen->id, $allowed, true)) return;

        $install = (int) get_option('gtg_install_time', time());
        $dismissed = (int) get_option('gtg_review_dismissed', 0);
        if ($dismissed) return;

        $days_active = floor((time() - $install) / DAY_IN_SECONDS);
        if ($days_active < 7) return;

        $review_url = 'https://wordpress.org/support/plugin/global-time-ghost/reviews/?filter=5#new-post';
        ?>
        <div class="notice notice-info gtg-review-notice" style="border-left-color:#9333ea;padding:14px 18px;display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
            <span style="font-size:24px;">⏰</span>
            <div style="flex:1;min-width:280px;">
                <strong><?php esc_html_e('Loving Global Time Ghost?', 'global-time-ghost'); ?></strong>
                <?php
                /* translators: %d: number of days active */
                printf(
                    ' ' . esc_html__("You've been using it for %d days — a quick 5-star review on WordPress.org would mean the world to us. It's the single biggest thing that helps other people discover the plugin.", 'global-time-ghost'),
                    (int) $days_active
                );
                ?>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a href="<?php echo esc_url($review_url); ?>" target="_blank" rel="noopener" class="button button-primary" style="background:#9333ea;border-color:#7e22ce;">⭐ <?php esc_html_e('Leave a 5-star review', 'global-time-ghost'); ?></a>
                <button type="button" class="button gtg-already-reviewed"><?php esc_html_e('I already reviewed', 'global-time-ghost'); ?></button>
                <button type="button" class="button gtg-dismiss-review"><?php esc_html_e('Maybe later', 'global-time-ghost'); ?></button>
            </div>
        </div>
        <script>
        (function(){
            var nonce = '<?php echo esc_js(wp_create_nonce('gtg_review_nonce')); ?>';
            function post(action){
                var fd = new FormData();
                fd.append('action', action);
                fd.append('nonce', nonce);
                fetch(ajaxurl, {method:'POST', credentials:'include', body: fd}).then(function(){
                    var n = document.querySelector('.gtg-review-notice');
                    if (n) n.style.display = 'none';
                });
            }
            document.querySelectorAll('.gtg-dismiss-review').forEach(function(b){
                b.addEventListener('click', function(){ post('gtg_dismiss_review'); });
            });
            document.querySelectorAll('.gtg-already-reviewed').forEach(function(b){
                b.addEventListener('click', function(){ post('gtg_already_reviewed'); });
            });
        })();
        </script>
        <?php
    }

    public function dismiss_review() {
        check_ajax_referer('gtg_review_nonce', 'nonce');
        // Snooze for 30 days.
        update_option('gtg_review_dismissed', time() + (30 * DAY_IN_SECONDS), false);
        wp_send_json_success();
    }

    public function already_reviewed() {
        check_ajax_referer('gtg_review_nonce', 'nonce');
        // Permanent dismiss — far future timestamp.
        update_option('gtg_review_dismissed', time() + (10 * YEAR_IN_SECONDS), false);
        wp_send_json_success();
    }

    public function admin_page() {
        $stats   = $this->get_stats();
        $is_pro  = defined('GTG_PRO_VERSION');
        $version = GTG_VERSION;
        ?>
        <div class="wrap gtg-admin">
            <div class="gtg-header">
                <div class="gtg-header-content">
                    <div>
                        <h1>⏰ Global Time Ghost</h1>
                        <p class="gtg-tagline"><?php esc_html_e("Show times in every visitor's local timezone", 'global-time-ghost'); ?></p>
                    </div>
                    <span class="gtg-version-badge"><?php echo $is_pro ? '⭐ PRO' : 'Free'; ?> v<?php echo esc_html($version); ?></span>
                </div>
            </div>

            <div class="gtg-container">
                <div class="gtg-stats">
                    <div class="gtg-stat">
                        <div class="gtg-stat-icon" style="background:linear-gradient(135deg,#DDD6FE,#C4B5FD)">⏰</div>
                        <div>
                            <div class="gtg-stat-label"><?php esc_html_e('Active Conversions', 'global-time-ghost'); ?></div>
                            <div class="gtg-stat-value"><?php echo esc_html(number_format_i18n($stats['conversions'])); ?></div>
                        </div>
                    </div>

                    <div class="gtg-stat">
                        <div class="gtg-stat-icon" style="background:linear-gradient(135deg,#DBEAFE,#BFDBFE)">🌍</div>
                        <div>
                            <div class="gtg-stat-label"><?php esc_html_e('Unique Timezones', 'global-time-ghost'); ?></div>
                            <div class="gtg-stat-value"><?php echo esc_html(number_format_i18n($stats['timezones'])); ?></div>
                        </div>
                    </div>

                    <div class="gtg-stat">
                        <div class="gtg-stat-icon" style="background:linear-gradient(135deg,#D1FAE5,#A7F3D0)">📅</div>
                        <div>
                            <div class="gtg-stat-label"><?php esc_html_e('Days Active', 'global-time-ghost'); ?></div>
                            <div class="gtg-stat-value"><?php echo esc_html(number_format_i18n($stats['days'])); ?></div>
                        </div>
                    </div>
                </div>

                <div class="gtg-card">
                    <h2>🚀 <?php esc_html_e('Quick Start', 'global-time-ghost'); ?></h2>
                    <p><?php esc_html_e('Use the shortcode anywhere on your site:', 'global-time-ghost'); ?></p>

                    <div class="gtg-code-block">
                        <code>[gtg_time date="2025-12-25 15:00:00"]</code>
                        <button type="button" class="gtg-copy-btn" onclick="navigator.clipboard.writeText('[gtg_time date=&quot;2025-12-25 15:00:00&quot;]')">Copy</button>
                    </div>

                    <h3><?php esc_html_e('Examples:', 'global-time-ghost'); ?></h3>
                    <ul class="gtg-examples">
                        <li><code>[gtg_time date="2025-08-20 14:00:00"]</code> → <?php esc_html_e('Default format with badge', 'global-time-ghost'); ?></li>
                        <li><code>[gtg_time date="2025-08-20 14:00:00" format="g:i A"]</code> → <?php esc_html_e('Custom format', 'global-time-ghost'); ?></li>
                        <li><code>[gtg_time date="2025-08-20 14:00:00" style="plain"]</code> → <?php esc_html_e('No badge styling', 'global-time-ghost'); ?></li>
                    </ul>

                    <h3><?php esc_html_e('Gutenberg Block:', 'global-time-ghost'); ?></h3>
                    <p><?php
                    /* translators: %s: block name "Local Time" */
                    printf(esc_html__('Search for %s in the block inserter.', 'global-time-ghost'), '<strong>"Local Time"</strong>');
                    ?></p>
                </div>

                <?php if (!$is_pro): ?>
                <div class="gtg-pro-card">
                    <div class="gtg-pro-head">
                        <h2>⭐ <?php esc_html_e('Upgrade to Pro', 'global-time-ghost'); ?></h2>
                        <span class="gtg-pro-pill"><?php esc_html_e('Premium AI included', 'global-time-ghost'); ?></span>
                    </div>
                    <p class="gtg-pro-lead">
                        <strong><?php esc_html_e('Stop fighting timezones — start converting them.', 'global-time-ghost'); ?></strong>
                        <?php esc_html_e('Pro adds AI Optimal Posting Times, Smart Scheduling, deep WooCommerce / Events / LearnDash integration and conversion analytics. Powered by Claude Sonnet 4.6 — no API keys needed.', 'global-time-ghost'); ?>
                    </p>

                    <ul class="gtg-pro-features">
                        <li>🤖 <strong><?php esc_html_e('AI Optimal Posting Times', 'global-time-ghost'); ?></strong> — <?php esc_html_e('per-timezone publish recommendations', 'global-time-ghost'); ?></li>
                        <li>📝 <strong><?php esc_html_e('AI Smart Scheduling', 'global-time-ghost'); ?></strong> — <?php esc_html_e('auto-schedule for each region', 'global-time-ghost'); ?></li>
                        <li>🌐 <strong><?php esc_html_e('AI Multi-Region Variants', 'global-time-ghost'); ?></strong> — <?php esc_html_e('region-aware copy generation', 'global-time-ghost'); ?></li>
                        <li>🛒 <strong><?php esc_html_e('WooCommerce + Events Calendar + LearnDash', 'global-time-ghost'); ?></strong> — <?php esc_html_e('auto-convert order, sale, deadline, course and event times', 'global-time-ghost'); ?></li>
                        <li>🎨 <strong><?php esc_html_e('Custom badge colors + timezone dropdown widget', 'global-time-ghost'); ?></strong></li>
                        <li>📊 <strong><?php esc_html_e('Conversion analytics', 'global-time-ghost'); ?></strong> — <?php esc_html_e('top timezones, click-through, attribution', 'global-time-ghost'); ?></li>
                        <li>⚡ <strong><?php esc_html_e('Premium AI credits', 'global-time-ghost'); ?></strong> — <?php esc_html_e('50 / 200 / 1000 per month, shared with SiteFix Pro and Clarity SEO Pro', 'global-time-ghost'); ?></li>
                        <li>💬 <strong><?php esc_html_e('Priority support', 'global-time-ghost'); ?></strong> — <?php esc_html_e('24-hour response, business days', 'global-time-ghost'); ?></li>
                    </ul>

                    <p class="gtg-pro-pricing">
                        <?php esc_html_e('From $9.95/mo. 30-day money-back guarantee.', 'global-time-ghost'); ?>
                    </p>

                    <a href="<?php echo esc_url(GTG_PRO_URL); ?>" target="_blank" rel="noopener" class="gtg-btn-pro">
                        <?php esc_html_e('View Pro Features & Pricing →', 'global-time-ghost'); ?>
                    </a>
                </div>
                <?php endif; ?>

                <div class="gtg-card">
                    <h2>💡 <?php esc_html_e('Tips & Documentation', 'global-time-ghost'); ?></h2>
                    <ul class="gtg-doc-links">
                        <li><a href="https://wordpress.org/plugins/global-time-ghost/" target="_blank" rel="noopener">📚 <?php esc_html_e('Plugin Documentation', 'global-time-ghost'); ?></a></li>
                        <li><a href="https://wordpress.org/support/plugin/global-time-ghost/" target="_blank" rel="noopener">💬 <?php esc_html_e('Support Forum', 'global-time-ghost'); ?></a></li>
                        <li><a href="https://wordpress.org/support/plugin/global-time-ghost/reviews/?filter=5#new-post" target="_blank" rel="noopener">⭐ <?php esc_html_e('Leave a 5-star review', 'global-time-ghost'); ?></a></li>
                    </ul>
                </div>
            </div>
        </div>

        <style>
        .gtg-admin{max-width:1200px;margin:20px 0}
        .gtg-header{background:linear-gradient(135deg,#9333ea,#7e22ce);color:white;padding:40px;border-radius:12px;margin:20px 0}
        .gtg-header-content{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px}
        .gtg-header h1{color:white;margin:0;font-size:32px}
        .gtg-tagline{color:rgba(255,255,255,0.9);margin:8px 0 0 0}
        .gtg-version-badge{background:rgba(255,255,255,0.2);padding:8px 16px;border-radius:8px;font-weight:600}
        .gtg-container{max-width:1200px}
        .gtg-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:24px;margin:24px 0}
        .gtg-stat{background:white;border-radius:12px;padding:24px;box-shadow:0 1px 3px rgba(0,0,0,0.1);display:flex;align-items:center;gap:20px}
        .gtg-stat-icon{width:56px;height:56px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:24px}
        .gtg-stat-label{font-size:13px;font-weight:600;color:#6B7280;text-transform:uppercase;margin-bottom:4px}
        .gtg-stat-value{font-size:28px;font-weight:700;color:#111827}
        .gtg-card{background:white;border-radius:12px;padding:32px;margin:24px 0;box-shadow:0 1px 3px rgba(0,0,0,0.1)}
        .gtg-card h2{margin:0 0 16px 0;font-size:22px}
        .gtg-code-block{background:#F9FAFB;border:2px solid #E5E7EB;border-radius:8px;padding:16px;margin:16px 0;position:relative}
        .gtg-code-block code{font-family:monospace;font-size:14px;color:#9333ea}
        .gtg-copy-btn{position:absolute;right:12px;top:12px;background:#9333ea;color:white;border:none;padding:6px 12px;border-radius:6px;cursor:pointer;font-size:12px}
        .gtg-copy-btn:hover{background:#7e22ce}
        .gtg-examples li{margin:8px 0}
        .gtg-pro-card{background:linear-gradient(135deg,#F5F3FF,#EDE9FE);border:2px solid #A78BFA;border-radius:12px;padding:32px;margin:24px 0}
        .gtg-pro-head{display:flex;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:8px}
        .gtg-pro-card h2{color:#5B21B6;margin:0}
        .gtg-pro-pill{background:#7C3AED;color:#fff;padding:6px 14px;border-radius:999px;font-size:12px;font-weight:600;letter-spacing:.02em}
        .gtg-pro-lead{color:#3730a3;margin:8px 0 16px 0;font-size:15px;line-height:1.55}
        .gtg-pro-features{list-style:none;padding:0;margin:20px 0}
        .gtg-pro-features li{padding:8px 0;color:#1f2937;font-size:14px}
        .gtg-pro-pricing{color:#5B21B6;font-weight:600;margin:18px 0 12px 0}
        .gtg-btn-pro{display:inline-block;background:linear-gradient(135deg,#9333EA,#7C3AED);color:white;padding:14px 28px;border-radius:8px;text-decoration:none;font-weight:600;transition:all 0.2s}
        .gtg-btn-pro:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(147,51,234,0.35);color:white}
        .gtg-doc-links{list-style:none;padding:0;margin:0}
        .gtg-doc-links li{padding:6px 0}
        .gtg-doc-links a{text-decoration:none;color:#7c3aed;font-weight:500}
        .gtg-doc-links a:hover{text-decoration:underline}
        </style>
        <?php
    }

    private function get_stats() {
        $install = (int) get_option('gtg_install_time', time());
        $days    = max(1, floor((time() - $install) / DAY_IN_SECONDS));

        $conversions = (int) get_option('gtg_total_conversions', 0);
        $seen        = get_option('gtg_seen_timezones', []);
        $timezones   = is_array($seen) ? count($seen) : 0;

        return [
            'conversions' => $conversions,
            'timezones'   => $timezones,
            'days'        => $days,
        ];
    }
}

Global_Time_Ghost::get();
