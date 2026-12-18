<?php
/**
 * Plugin Name:       Global Time Ghost – Local Timezone Converter for Events & UTC
 * Plugin URI:        https://wordpress.org/plugins/global-time-ghost/
 * Description:       Automatic UTC to local time zone converter for webinars, events, and sales. Handles daylight saving time via Gutenberg block or shortcode (~2 KB).
 * Version:           2.6.3
 * Author:            PluginJoy
 * Author URI:        https://pluginjoy.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       global-time-ghost
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Tested up to: 7.2
 * Requires PHP:      7.4
 *
 * @package Global_Time_Ghost
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GTG_VERSION', '2.6.3' );
define( 'GTG_FILE', __FILE__ );
define( 'GTG_DIR', plugin_dir_path( __FILE__ ) );
define( 'GTG_URL', plugin_dir_url( __FILE__ ) );
define( 'GTG_PRO_URL', 'https://pluginjoy.com/plugins/global-time-ghost/' );

require_once GTG_DIR . 'includes/v3-review-boost.php';

/**
 * Helper: Check if Global Time Ghost Pro is active.
 *
 * @return bool
 */
function gtg_is_pro_active() {
	return defined( 'GTG_PRO_VERSION' )
		|| defined( 'GTGP_VERSION' )
		|| defined( 'GLOBAL_TIME_GHOST_PRO_VERSION' );
}

/**
 * Main Global Time Ghost class.
 */
final class Global_Time_Ghost {

	/**
	 * Singleton instance.
	 *
	 * @var Global_Time_Ghost|null
	 */
	private static $instance = null;

	/**
	 * Whether frontend assets were requested on this page render.
	 *
	 * @var bool
	 */
	private $assets_needed = false;

	/**
	 * Cached valid IANA timezone lookup map.
	 *
	 * @var array<string,bool>|null
	 */
	private static $valid_timezones = null;

	/**
	 * Get singleton instance.
	 *
	 * @return Global_Time_Ghost
	 */
	public static function get() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'init' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'wp_footer', array( $this, 'maybe_output_styles' ), 5 );

		add_action( 'wp_ajax_gtg_set_timezone', array( $this, 'ajax' ) );
		add_action( 'wp_ajax_nopriv_gtg_set_timezone', array( $this, 'ajax' ) );
		add_action( 'wp_ajax_gtg_dismiss_review', array( $this, 'dismiss_review' ) );
		add_action( 'wp_ajax_gtg_already_reviewed', array( $this, 'already_reviewed' ) );

		add_shortcode( 'gtg_time', array( $this, 'shortcode' ) );
		add_shortcode( 'local_time', array( $this, 'shortcode' ) );

		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_notices', array( $this, 'review_banner' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( GTG_FILE ), array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'plugin_row_meta' ), 10, 2 );
		add_filter( 'admin_footer_text', array( $this, 'admin_footer_text' ) );
	}

	/**
	 * Initialize options and translations.
	 */
	public function init() {
		if ( ! get_option( 'gtg_install_time' ) ) {
			update_option( 'gtg_install_time', time(), false );
		}
		load_plugin_textdomain( 'global-time-ghost', false, dirname( plugin_basename( GTG_FILE ) ) . '/languages' );
	}

	/**
	 * Plugin action links.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		$extra = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=global-time-ghost' ) ) . '">' . esc_html__( 'Settings', 'global-time-ghost' ) . '</a>',
		);

		if ( ! gtg_is_pro_active() ) {
			$extra[] = '<a href="' . esc_url( GTG_PRO_URL ) . '" target="_blank" rel="noopener noreferrer" style="color:#9333ea;font-weight:600;">' . esc_html__( 'Get Pro', 'global-time-ghost' ) . '</a>';
		}

		return array_merge( $extra, $links );
	}

	/**
	 * Plugin list row meta links (Support + Rate this plugin).
	 *
	 * @param array  $links Existing meta links.
	 * @param string $file  Plugin file basename.
	 * @return array
	 */
	public function plugin_row_meta( $links, $file ) {
		if ( plugin_basename( GTG_FILE ) !== $file ) {
			return $links;
		}

		$links[] = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/global-time-ghost/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support', 'global-time-ghost' ) . '</a>';
		$links[] = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/global-time-ghost/reviews/#new-post' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Rate this plugin', 'global-time-ghost' ) . '</a>';

		return $links;
	}

	/**
	 * Subtle admin footer text strictly on Global Time Ghost's own screen.
	 *
	 * @param string $text Existing footer text.
	 * @return string
	 */
	public function admin_footer_text( $text ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'toplevel_page_global-time-ghost' !== $screen->id ) {
			return $text;
		}

		$review_link  = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/global-time-ghost/reviews/#new-post' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'WordPress.org', 'global-time-ghost' ) . '</a>';
		$support_link = '<a href="' . esc_url( 'https://wordpress.org/support/plugin/global-time-ghost/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support Forum', 'global-time-ghost' ) . '</a>';

		return sprintf(
			/* translators: 1: WordPress.org reviews link, 2: WordPress.org support forum link */
			esc_html__( 'Enjoying Global Time Ghost? Leave an honest review on %1$s · Need help? Visit our %2$s.', 'global-time-ghost' ),
			$review_link,
			$support_link
		);
	}

	/**
	 * Validate an IANA timezone string strictly against PHP's timezone database.
	 *
	 * @param string $tz Candidate timezone identifier.
	 * @return string Valid IANA timezone or empty string.
	 */
	private function validate_timezone( $tz ) {
		if ( ! is_string( $tz ) ) {
			return '';
		}
		$tz = trim( $tz );
		if ( '' === $tz || strlen( $tz ) > 64 ) {
			return '';
		}
		if ( null === self::$valid_timezones ) {
			self::$valid_timezones = array_fill_keys( timezone_identifiers_list(), true );
		}
		return isset( self::$valid_timezones[ $tz ] ) ? $tz : '';
	}

	/**
	 * Register lightweight zero-jQuery script and enqueue if post uses shortcode/block.
	 */
	public function register_assets() {
		wp_register_script(
			'gtg-timezone',
			GTG_URL . 'assets/timezone.js',
			array(),
			GTG_VERSION,
			true
		);
		wp_localize_script(
			'gtg-timezone',
			'gtgAjax',
			array(
				'url'   => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'gtg_tz_nonce' ),
			)
		);

		global $post;
		$load = is_customize_preview();

		if ( is_a( $post, 'WP_Post' ) ) {
			$content = (string) $post->post_content;
			if (
				has_shortcode( $content, 'gtg_time' )
				|| has_shortcode( $content, 'local_time' )
				|| ( function_exists( 'has_block' ) && has_block( 'gtg/local-time', $post ) )
			) {
				$load = true;
			}
		}

		if ( $load ) {
			$this->enqueue_frontend();
		}
	}

	/**
	 * Enqueue the frontend script and mark styles needed.
	 */
	private function enqueue_frontend() {
		$this->assets_needed = true;
		if ( ! wp_script_is( 'gtg-timezone', 'enqueued' ) ) {
			wp_enqueue_script( 'gtg-timezone' );
		}
	}

	/**
	 * Output tiny badge styles only when a shortcode or block is actually rendered on the page.
	 */
	public function maybe_output_styles() {
		if ( ! $this->assets_needed ) {
			return;
		}
		echo '<style id="gtg-styles">'
			. '.gtg-badge{display:inline-block;background:linear-gradient(135deg,#9333ea,#7e22ce);color:#fff;padding:6px 14px;border-radius:6px;font-size:14px;font-weight:600;box-shadow:0 2px 8px rgba(147,51,234,0.3);transition:all 0.2s}'
			. '.gtg-badge:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(147,51,234,0.4)}'
			. '.gtg-time{font-weight:500}'
			. '</style>' . "\n";
	}

	/**
	 * AJAX: Persist validated IANA timezone cookie and anonymous stats.
	 */
	public function ajax() {
		check_ajax_referer( 'gtg_tz_nonce', 'nonce' );

		$raw_tz = isset( $_POST['timezone'] ) ? sanitize_text_field( wp_unslash( $_POST['timezone'] ) ) : '';
		$tz     = $this->validate_timezone( $raw_tz );

		if ( '' === $tz ) {
			wp_send_json_error( array( 'message' => __( 'Invalid timezone.', 'global-time-ghost' ) ), 400 );
		}

		$cookie_opts = array(
			'expires'  => time() + YEAR_IN_SECONDS,
			'path'     => '/',
			'secure'   => is_ssl(),
			'httponly' => false,
			'samesite' => 'Lax',
		);
		setcookie( 'gtg_user_tz', $tz, $cookie_opts );

		// Anonymous aggregate stat tracking (no PII).
		$count = (int) get_option( 'gtg_total_conversions', 0 );
		update_option( 'gtg_total_conversions', $count + 1, false );

		$seen = get_option( 'gtg_seen_timezones', array() );
		if ( ! is_array( $seen ) ) {
			$seen = array();
		}
		if ( ! in_array( $tz, $seen, true ) ) {
			$seen[] = $tz;
			if ( count( $seen ) > 200 ) {
				$seen = array_slice( $seen, -200 );
			}
			update_option( 'gtg_seen_timezones', $seen, false );
		}

		wp_send_json_success( array( 'timezone' => $tz ) );
	}

	/**
	 * Render [gtg_time] / [local_time] shortcode and dynamic Gutenberg block.
	 *
	 * @param array|string $atts Shortcode or block attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$a = shortcode_atts(
			array(
				'date'   => '',
				'format' => 'F j, Y \a\t g:i A (T)',
				'class'  => '',
				'style'  => 'badge',
			),
			is_array( $atts ) ? $atts : array(),
			'gtg_time'
		);

		$date_str = trim( (string) $a['date'] );
		if ( '' === $date_str ) {
			return '';
		}

		try {
			$dt_utc   = new DateTimeImmutable( $date_str, new DateTimeZone( 'UTC' ) );
			$utc_time = $dt_utc->getTimestamp();
		} catch ( Exception $e ) {
			$parsed = strtotime( $date_str . ' UTC' );
			if ( false === $parsed ) {
				return '';
			}
			$utc_time = $parsed;
		}

		$format = trim( (string) $a['format'] );
		if ( '' === $format ) {
			$format = 'F j, Y \a\t g:i A (T)';
		}

		$raw_cookie_tz = isset( $_COOKIE['gtg_user_tz'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['gtg_user_tz'] ) ) : '';
		$user_tz       = $this->validate_timezone( $raw_cookie_tz );

		if ( '' !== $user_tz ) {
			try {
				$dt = new DateTimeImmutable( '@' . $utc_time );
				$dt = $dt->setTimezone( new DateTimeZone( $user_tz ) );
				$local = $dt->format( $format );
			} catch ( Exception $e ) {
				$local = gmdate( $format, $utc_time ) . ' UTC';
			}
		} else {
			$local = gmdate( $format, $utc_time );
		}

		// Ensure script & styles are enqueued even when used in widgets/templates/page builders.
		$this->enqueue_frontend();

		$classes = array( 'gtg-time' );
		if ( 'plain' !== $a['style'] ) {
			$classes[] = 'gtg-badge';
		}
		if ( '' !== trim( (string) $a['class'] ) ) {
			foreach ( preg_split( '/\s+/', trim( (string) $a['class'] ) ) as $cls ) {
				$san = sanitize_html_class( $cls );
				if ( '' !== $san ) {
					$classes[] = $san;
				}
			}
		}

		$html = sprintf(
			'<time class="%s" datetime="%s" data-utc="%s" data-format="%s">%s</time>',
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( gmdate( 'c', $utc_time ) ),
			esc_attr( (string) $utc_time ),
			esc_attr( $format ),
			esc_html( $local )
		);

		/**
		 * Filter the rendered local-time HTML output.
		 *
		 * @since 2.6.0
		 * @param string $html     Rendered HTML.
		 * @param array  $a        Normalized attributes.
		 * @param int    $utc_time Unix UTC timestamp.
		 * @param string $user_tz  Detected IANA timezone (may be empty on first server render).
		 */
		return apply_filters( 'gtg_shortcode_output', $html, $a, $utc_time, $user_tz );
	}

	/**
	 * Register the dynamic Gutenberg block with PHP render callback.
	 */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		$block_dir = GTG_DIR . 'block';
		if ( ! file_exists( $block_dir . '/block.json' ) ) {
			return;
		}
		register_block_type(
			$block_dir,
			array(
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * Render callback for the gtg/local-time Gutenberg block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_block( $attributes ) {
		return $this->shortcode(
			array(
				'date'   => isset( $attributes['date'] ) ? (string) $attributes['date'] : '',
				'format' => isset( $attributes['format'] ) ? (string) $attributes['format'] : '',
				'style'  => isset( $attributes['style'] ) ? (string) $attributes['style'] : 'badge',
			)
		);
	}

	/**
	 * Register top-level admin menu.
	 */
	public function admin_menu() {
		add_menu_page(
			__( 'Global Time Ghost', 'global-time-ghost' ),
			__( 'Global Time Ghost', 'global-time-ghost' ),
			'manage_options',
			'global-time-ghost',
			array( $this, 'admin_page' ),
			'dashicons-clock',
			81
		);
	}

	/**
	 * Subtle, permanently dismissible review banner — shown ONLY on GTG's own admin page after 7+ days.
	 */
	public function review_banner() {
		if ( ! gtg_v3_should_show() ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'toplevel_page_global-time-ghost' !== $screen->id ) {
			return;
		}

		$install     = (int) get_option( 'gtg_activation_time', (int) get_option( 'gtg_install_time', time() ) );
		$days_active = max( 7, (int) floor( ( time() - $install ) / DAY_IN_SECONDS ) );
		$review_url  = 'https://wordpress.org/support/plugin/global-time-ghost/reviews/#new-post';
		$support_url = 'https://wordpress.org/support/plugin/global-time-ghost/';
		?>
		<div class="notice notice-info gtg-review-notice" style="border-left-color:#9333ea;padding:14px 18px;display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
			<div style="flex:1;min-width:280px;">
				<strong><?php esc_html_e( 'Loving Global Time Ghost?', 'global-time-ghost' ); ?></strong>
				<?php
				printf(
					/* translators: %d: number of days active */
					' ' . esc_html__( "You've been using it for %d days — a quick review on WordPress.org helps other WordPress site owners discover the plugin.", 'global-time-ghost' ),
					absint( $days_active )
				);
				?>
			</div>
			<div style="display:flex;gap:8px;flex-wrap:wrap;">
				<a href="<?php echo esc_url( $review_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary" style="background:#9333ea;border-color:#7e22ce;"><?php esc_html_e( 'Leave a review', 'global-time-ghost' ); ?></a>
				<a href="<?php echo esc_url( $support_url ); ?>" target="_blank" rel="noopener noreferrer" class="button"><?php esc_html_e( 'Support Forum', 'global-time-ghost' ); ?></a>
				<button type="button" class="button gtg-already-reviewed"><?php esc_html_e( 'I already reviewed', 'global-time-ghost' ); ?></button>
				<button type="button" class="button gtg-dismiss-review"><?php esc_html_e( 'Dismiss', 'global-time-ghost' ); ?></button>
			</div>
		</div>
		<script>
		(function(){
			var nonce = '<?php echo esc_js( wp_create_nonce( 'gtg_review_nonce' ) ); ?>';
			function post(action){
				var fd = new FormData();
				fd.append('action', action);
				fd.append('nonce', nonce);
				fetch(ajaxurl, {method:'POST', credentials:'same-origin', body: fd}).then(function(){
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

	/**
	 * AJAX: Dismiss review notice (requires nonce + manage_options).
	 */
	public function dismiss_review() {
		check_ajax_referer( 'gtg_review_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized', 'global-time-ghost' ), 403 );
		}
		update_option( 'gtg_review_dismissed', time() + ( 10 * YEAR_IN_SECONDS ), false );
		update_user_meta( get_current_user_id(), 'gtg_review_dismissed', 1 );
		wp_send_json_success();
	}

	/**
	 * AJAX: Mark as already reviewed (requires nonce + manage_options).
	 */
	public function already_reviewed() {
		check_ajax_referer( 'gtg_review_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized', 'global-time-ghost' ), 403 );
		}
		update_option( 'gtg_review_dismissed', time() + ( 10 * YEAR_IN_SECONDS ), false );
		update_user_meta( get_current_user_id(), 'gtg_review_dismissed', 1 );
		wp_send_json_success();
	}

	/**
	 * Render admin dashboard page.
	 */
	public function admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'global-time-ghost' ), 403 );
		}

		$stats   = $this->get_stats();
		$is_pro  = gtg_is_pro_active();
		$version = GTG_VERSION;
		?>
		<div class="wrap gtg-admin">
			<div class="gtg-header">
				<div class="gtg-header-content">
					<div>
						<h1><?php esc_html_e( 'Global Time Ghost', 'global-time-ghost' ); ?></h1>
						<p class="gtg-tagline"><?php esc_html_e( "Show times in every visitor's local timezone", 'global-time-ghost' ); ?></p>
					</div>
					<span class="gtg-version-badge"><?php echo esc_html( $is_pro ? __( 'PRO', 'global-time-ghost' ) : __( 'Free', 'global-time-ghost' ) ); ?> v<?php echo esc_html( $version ); ?></span>
				</div>
			</div>

			<div class="gtg-container">
				<div class="gtg-stats">
					<div class="gtg-stat">
						<div class="gtg-stat-icon" style="background:linear-gradient(135deg,#DDD6FE,#C4B5FD);" aria-hidden="true">&#9200;</div>
						<div>
							<div class="gtg-stat-label"><?php esc_html_e( 'Active Conversions', 'global-time-ghost' ); ?></div>
							<div class="gtg-stat-value"><?php echo esc_html( number_format_i18n( $stats['conversions'] ) ); ?></div>
						</div>
					</div>

					<div class="gtg-stat">
						<div class="gtg-stat-icon" style="background:linear-gradient(135deg,#DBEAFE,#BFDBFE);" aria-hidden="true">&#127757;</div>
						<div>
							<div class="gtg-stat-label"><?php esc_html_e( 'Unique Timezones', 'global-time-ghost' ); ?></div>
							<div class="gtg-stat-value"><?php echo esc_html( number_format_i18n( $stats['timezones'] ) ); ?></div>
						</div>
					</div>

					<div class="gtg-stat">
						<div class="gtg-stat-icon" style="background:linear-gradient(135deg,#D1FAE5,#A7F3D0);" aria-hidden="true">&#128197;</div>
						<div>
							<div class="gtg-stat-label"><?php esc_html_e( 'Days Active', 'global-time-ghost' ); ?></div>
							<div class="gtg-stat-value"><?php echo esc_html( number_format_i18n( $stats['days'] ) ); ?></div>
						</div>
					</div>
				</div>

				<div class="gtg-card">
					<h2><?php esc_html_e( 'Quick Start', 'global-time-ghost' ); ?></h2>
					<p><?php esc_html_e( 'Use the shortcode anywhere on your site:', 'global-time-ghost' ); ?></p>

					<div class="gtg-code-block">
						<code>[gtg_time date="2026-12-25 15:00:00"]</code>
						<button type="button" class="gtg-copy-btn" data-copy='[gtg_time date="2026-12-25 15:00:00"]'><?php esc_html_e( 'Copy', 'global-time-ghost' ); ?></button>
					</div>

					<h3><?php esc_html_e( 'Examples:', 'global-time-ghost' ); ?></h3>
					<ul class="gtg-examples">
						<li><code>[gtg_time date="2026-08-20 14:00:00"]</code> &rarr; <?php esc_html_e( 'Default format with badge', 'global-time-ghost' ); ?></li>
						<li><code>[gtg_time date="2026-08-20 14:00:00" format="g:i A (T)"]</code> &rarr; <?php esc_html_e( 'Custom time-only format', 'global-time-ghost' ); ?></li>
						<li><code>[gtg_time date="2026-08-20 14:00:00" style="plain"]</code> &rarr; <?php esc_html_e( 'Plain inline text (no badge)', 'global-time-ghost' ); ?></li>
					</ul>

					<h3><?php esc_html_e( 'Gutenberg Block:', 'global-time-ghost' ); ?></h3>
					<p>
						<?php
						printf(
							/* translators: %s: block name "Local Time" */
							esc_html__( 'Search for %s in the WordPress block inserter to add a live-preview local time block.', 'global-time-ghost' ),
							'<strong>&ldquo;Local Time&rdquo;</strong>'
						);
						?>
					</p>
				</div>

				<?php
				/**
				 * Extension hook for Global Time Ghost Pro dashboard panels.
				 *
				 * @since 2.6.0
				 * @param array $stats Current stats array.
				 */
				do_action( 'gtg_after_dashboard', $stats );
				?>

				<?php if ( ! $is_pro ) : ?>
					<div class="gtg-pro-card">
						<div class="gtg-pro-head">
							<h2><?php esc_html_e( 'Upgrade to Global Time Ghost Pro', 'global-time-ghost' ); ?></h2>
							<span class="gtg-pro-pill"><?php esc_html_e( 'Premium AI included', 'global-time-ghost' ); ?></span>
						</div>
						<p class="gtg-pro-lead">
							<strong><?php esc_html_e( 'Stop fighting timezones — start converting them.', 'global-time-ghost' ); ?></strong>
							<?php esc_html_e( 'Pro adds AI Optimal Posting Times, Smart Scheduling, deep WooCommerce / Events Calendar / LearnDash integration, custom badge styling, and timezone conversion analytics.', 'global-time-ghost' ); ?>
						</p>

						<ul class="gtg-pro-features">
							<li><strong><?php esc_html_e( 'AI Optimal Posting Times', 'global-time-ghost' ); ?></strong> — <?php esc_html_e( 'per-timezone publish recommendations', 'global-time-ghost' ); ?></li>
							<li><strong><?php esc_html_e( 'AI Smart Scheduling', 'global-time-ghost' ); ?></strong> — <?php esc_html_e( 'schedule launches for each global region', 'global-time-ghost' ); ?></li>
							<li><strong><?php esc_html_e( 'WooCommerce + Events Calendar + LearnDash', 'global-time-ghost' ); ?></strong> — <?php esc_html_e( 'auto-convert sale, event, deadline, and course times', 'global-time-ghost' ); ?></li>
							<li><strong><?php esc_html_e( 'Custom badge themes + visitor timezone switcher widget', 'global-time-ghost' ); ?></strong></li>
							<li><strong><?php esc_html_e( 'Shared PluginJoy AI credits & Priority support', 'global-time-ghost' ); ?></strong></li>
						</ul>

						<p class="gtg-pro-pricing">
							<?php esc_html_e( '30-day money-back guarantee. No third-party API keys needed.', 'global-time-ghost' ); ?>
						</p>

						<a href="<?php echo esc_url( GTG_PRO_URL ); ?>" target="_blank" rel="noopener noreferrer" class="gtg-btn-pro">
							<?php esc_html_e( 'View Pro Features & Pricing →', 'global-time-ghost' ); ?>
						</a>
					</div>
				<?php endif; ?>

				<div class="gtg-card">
					<h2><?php esc_html_e( 'Tips & Documentation', 'global-time-ghost' ); ?></h2>
					<ul class="gtg-doc-links">
						<li><a href="https://wordpress.org/plugins/global-time-ghost/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Plugin Documentation', 'global-time-ghost' ); ?></a></li>
						<li><a href="https://wordpress.org/support/plugin/global-time-ghost/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support Forum', 'global-time-ghost' ); ?></a></li>
						<li><a href="https://wordpress.org/support/plugin/global-time-ghost/reviews/#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'global-time-ghost' ); ?></a></li>
					</ul>
				</div>
			</div>
		</div>

		<script>
		document.querySelectorAll('.gtg-copy-btn').forEach(function(btn){
			btn.addEventListener('click', function(){
				if (navigator.clipboard) {
					navigator.clipboard.writeText(btn.getAttribute('data-copy') || '').then(function(){
						var prev = btn.textContent;
						btn.textContent = '<?php echo esc_js( __( 'Copied!', 'global-time-ghost' ) ); ?>';
						setTimeout(function(){ btn.textContent = prev; }, 1400);
					});
				}
			});
		});
		</script>

		<style>
		.gtg-admin{max-width:1200px;margin:20px 0}
		.gtg-header{background:linear-gradient(135deg,#9333ea,#7e22ce);color:white;padding:36px 40px;border-radius:12px;margin:20px 0}
		.gtg-header-content{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px}
		.gtg-header h1{color:white;margin:0;font-size:30px}
		.gtg-tagline{color:rgba(255,255,255,0.9);margin:8px 0 0 0}
		.gtg-version-badge{background:rgba(255,255,255,0.2);padding:8px 16px;border-radius:8px;font-weight:600}
		.gtg-container{max-width:1200px}
		.gtg-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:20px;margin:24px 0}
		.gtg-stat{background:white;border-radius:12px;padding:24px;box-shadow:0 1px 3px rgba(0,0,0,0.08);border:1px solid #e5e7eb;display:flex;align-items:center;gap:20px}
		.gtg-stat-icon{width:56px;height:56px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:24px}
		.gtg-stat-label{font-size:12px;font-weight:600;color:#6B7280;text-transform:uppercase;margin-bottom:4px}
		.gtg-stat-value{font-size:26px;font-weight:700;color:#111827}
		.gtg-card{background:white;border-radius:12px;padding:28px 32px;margin:20px 0;box-shadow:0 1px 3px rgba(0,0,0,0.08);border:1px solid #e5e7eb}
		.gtg-card h2{margin:0 0 14px 0;font-size:20px}
		.gtg-code-block{background:#F9FAFB;border:2px solid #E5E7EB;border-radius:8px;padding:16px;margin:16px 0;position:relative}
		.gtg-code-block code{font-family:monospace;font-size:14px;color:#9333ea}
		.gtg-copy-btn{position:absolute;right:12px;top:12px;background:#9333ea;color:white;border:none;padding:6px 12px;border-radius:6px;cursor:pointer;font-size:12px}
		.gtg-copy-btn:hover{background:#7e22ce}
		.gtg-examples li{margin:8px 0}
		.gtg-pro-card{background:linear-gradient(135deg,#F5F3FF,#EDE9FE);border:2px solid #A78BFA;border-radius:12px;padding:28px 32px;margin:24px 0}
		.gtg-pro-head{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:8px}
		.gtg-pro-card h2{color:#5B21B6;margin:0}
		.gtg-pro-pill{background:#7C3AED;color:#fff;padding:5px 12px;border-radius:999px;font-size:12px;font-weight:600}
		.gtg-pro-lead{color:#3730a3;margin:8px 0 16px 0;font-size:14px;line-height:1.55}
		.gtg-pro-features{list-style:none;padding:0;margin:18px 0}
		.gtg-pro-features li{padding:6px 0;color:#1f2937;font-size:14px}
		.gtg-pro-pricing{color:#5B21B6;font-weight:600;margin:16px 0 12px 0}
		.gtg-btn-pro{display:inline-block;background:linear-gradient(135deg,#9333EA,#7C3AED);color:white;padding:13px 26px;border-radius:8px;text-decoration:none;font-weight:600;transition:all 0.2s}
		.gtg-btn-pro:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(147,51,234,0.35);color:white}
		.gtg-doc-links{list-style:none;padding:0;margin:0}
		.gtg-doc-links li{padding:6px 0}
		.gtg-doc-links a{text-decoration:none;color:#7c3aed;font-weight:500}
		.gtg-doc-links a:hover{text-decoration:underline}
		</style>
		<?php
	}

	/**
	 * Compute dashboard statistics.
	 *
	 * @return array{conversions:int,timezones:int,days:int}
	 */
	private function get_stats() {
		$install     = (int) get_option( 'gtg_install_time', time() );
		$days        = max( 1, (int) floor( ( time() - $install ) / DAY_IN_SECONDS ) );
		$conversions = (int) get_option( 'gtg_total_conversions', 0 );
		$seen        = get_option( 'gtg_seen_timezones', array() );
		$timezones   = is_array( $seen ) ? count( $seen ) : 0;

		return array(
			'conversions' => $conversions,
			'timezones'   => $timezones,
			'days'        => $days,
		);
	}
}

Global_Time_Ghost::get();
