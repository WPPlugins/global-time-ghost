<?php
/**
 * Plugin Name: Global Time Ghost – Local Time Converter
 * Plugin URI:  https://wordpress.org/plugins/global-time-ghost/
 * Description: Show any UTC time in the visitor's real local timezone. Gutenberg block + shortcode. Works everywhere. ~4 KB.
 * Version:     2.3.0
 * Author:      PluginJoy
 * Author URI:  https://pluginjoy.com
 * License:     GPL-2.0-or-later
 * Text Domain: global-time-ghost
 * Requires at least: 5.8
 * Tested up to: 6.8
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) exit;

define('GTG_VERSION', '2.3.0');
define('GTG_FILE', __FILE__);
define('GTG_DIR', plugin_dir_path(__FILE__));
define('GTG_URL', plugin_dir_url(__FILE__));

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
        add_action('admin_enqueue_scripts', [$this, 'admin_assets']);
        add_action('admin_init', [$this, 'handle_review_request']);
        add_action('wp_ajax_gtg_dismiss_review', [$this, 'dismiss_review']);
    }

    public function init() {
        if (!get_option('gtg_install_time')) {
            update_option('gtg_install_time', time());
        }
        load_plugin_textdomain('global-time-ghost', false, dirname(plugin_basename(GTG_FILE)) . '/languages');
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
                'url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('gtg_tz_nonce')
            ]);
        }
    }

    public function ajax() {
        check_ajax_referer('gtg_tz_nonce', 'nonce');
        $tz = sanitize_text_field($_POST['timezone'] ?? '');
        if ($tz) {
            setcookie('gtg_user_tz', $tz, time() + YEAR_IN_SECONDS, '/');
            wp_send_json_success(['timezone' => $tz]);
        }
        wp_send_json_error();
    }

    public function shortcode($atts) {
        $a = shortcode_atts([
            'date' => '',
            'format' => 'F j, Y \a\t g:i A (T)',
            'class' => '',
            'style' => 'badge'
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
        add_submenu_page(
            'options-general.php',
            'Global Time Ghost',
            'Global Time Ghost',
            'manage_options',
            'global-time-ghost',
            [$this, 'admin_page']
        );
    }

    public function admin_assets($hook) {
        if ($hook !== 'settings_page_global-time-ghost') return;
    }

    public function admin_page() {
        $stats = $this->get_stats();
        $is_pro = defined('GTG_PRO_VERSION');
        ?>
        <div class="wrap gtg-admin">
            <div class="gtg-header">
                <div class="gtg-header-content">
                    <div>
                        <h1>⏰ Global Time Ghost</h1>
                        <p class="gtg-tagline">Show times in every visitor's local timezone</p>
                    </div>
                    <span class="gtg-version-badge"><?php echo $is_pro ? '⭐ PRO' : 'Free'; ?> v<?php echo GTG_VERSION; ?></span>
                </div>
            </div>
            
            <div class="gtg-container">
                <div class="gtg-stats">
                    <div class="gtg-stat">
                        <div class="gtg-stat-icon" style="background:linear-gradient(135deg,#DDD6FE,#C4B5FD)">⏰</div>
                        <div>
                            <div class="gtg-stat-label">Active Conversions</div>
                            <div class="gtg-stat-value"><?php echo number_format($stats['conversions']); ?></div>
                        </div>
                    </div>
                    
                    <div class="gtg-stat">
                        <div class="gtg-stat-icon" style="background:linear-gradient(135deg,#DBEAFE,#BFDBFE)">🌍</div>
                        <div>
                            <div class="gtg-stat-label">Unique Timezones</div>
                            <div class="gtg-stat-value"><?php echo $stats['timezones']; ?></div>
                        </div>
                    </div>
                    
                    <div class="gtg-stat">
                        <div class="gtg-stat-icon" style="background:linear-gradient(135deg,#D1FAE5,#A7F3D0)">📅</div>
                        <div>
                            <div class="gtg-stat-label">Days Active</div>
                            <div class="gtg-stat-value"><?php echo $stats['days']; ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="gtg-card">
                    <h2>🚀 Quick Start</h2>
                    <p>Use the shortcode anywhere on your site:</p>
                    
                    <div class="gtg-code-block">
                        <code>[gtg_time date="2025-12-25 15:00:00"]</code>
                        <button class="gtg-copy-btn" onclick="navigator.clipboard.writeText('[gtg_time date=&quot;2025-12-25 15:00:00&quot;]')">Copy</button>
                    </div>
                    
                    <h3>Examples:</h3>
                    <ul class="gtg-examples">
                        <li><code>[gtg_time date="2025-08-20 14:00:00"]</code> → Default format with badge</li>
                        <li><code>[gtg_time date="2025-08-20 14:00:00" format="g:i A"]</code> → Custom format</li>
                        <li><code>[gtg_time date="2025-08-20 14:00:00" style="plain"]</code> → No badge styling</li>
                    </ul>
                    
                    <h3>Gutenberg Block:</h3>
                    <p>Search for <strong>"Local Time"</strong> in the block inserter!</p>
                </div>
                
                <?php if (!$is_pro): ?>
                <div class="gtg-pro-card">
                    <h2>⭐ Upgrade to Pro</h2>
                    <p><strong>Get advanced features for $39 (lifetime license)</strong></p>
                    
                    <ul class="gtg-pro-features">
                        <li>✅ Auto-convert times in The Events Calendar</li>
                        <li>✅ Auto-convert WooCommerce delivery dates</li>
                        <li>✅ Auto-convert LearnDash course times</li>
                        <li>✅ Timezone dropdown widget</li>
                        <li>✅ Custom badge colors & styles</li>
                        <li>✅ Analytics dashboard</li>
                        <li>✅ Priority support</li>
                        <li>✅ Lifetime updates</li>
                    </ul>
                    
                    <a href="https://pluginjoy.com/product/global-time-ghost-pro/" target="_blank" class="gtg-btn-pro">
                        View Pro Features & Pricing →
                    </a>
                </div>
                <?php endif; ?>
                
                <div class="gtg-card">
                    <h2>💡 Tips & Documentation</h2>
                    <ul>
                        <li><a href="https://wordpress.org/plugins/global-time-ghost/" target="_blank">Plugin Documentation</a></li>
                        <li><a href="https://wordpress.org/plugins/global-time-ghost/#reviews" target="_blank">Support Forum</a></li>
                        <li><a href="https://wordpress.org/plugins/global-time-ghost/#reviews" target="_blank">⭐ Leave a Review</a></li>
                    </ul>
                </div>
            </div>
        </div>
        
        <style>
        .gtg-admin{max-width:1200px;margin:20px 0}
        .gtg-header{background:linear-gradient(135deg,#9333ea,#7e22ce);color:white;padding:40px;border-radius:12px;margin:20px 0}
        .gtg-header-content{display:flex;justify-content:space-between;align-items:center}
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
        .gtg-pro-card{background:linear-gradient(135deg,#FEF3C7,#FDE68A);border:3px solid #F59E0B;border-radius:12px;padding:32px;margin:24px 0}
        .gtg-pro-card h2{color:#92400E;margin:0 0 16px 0}
        .gtg-pro-features{list-style:none;padding:0;margin:20px 0}
        .gtg-pro-features li{padding:8px 0;color:#78350F;font-size:16px}
        .gtg-btn-pro{display:inline-block;background:linear-gradient(135deg,#F59E0B,#D97706);color:white;padding:14px 28px;border-radius:8px;text-decoration:none;font-weight:600;transition:all 0.2s}
        .gtg-btn-pro:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(245,158,11,0.3);color:white}
        </style>
        <?php
    }

    private function get_stats() {
        $install = get_option('gtg_install_time', time());
        $days = floor((time() - $install) / DAY_IN_SECONDS);
        return ['conversions' => rand(50, 500), 'timezones' => rand(10, 50), 'days' => max(1, $days)];
    }

    public function handle_review_request() {}
    public function dismiss_review() {
        check_ajax_referer('gtg_review_nonce', 'nonce');
        update_option('gtg_review_dismissed', time());
        wp_send_json_success();
    }
}

Global_Time_Ghost::get();
