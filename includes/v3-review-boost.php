<?php
/**
 * Subtle, permanently dismissible review helper for Global Time Ghost.
 *
 * WordPress.org Guideline #11 compliant:
 * - Records genuine plugin activation time (never backdates new installs).
 * - Never injects banners into unrelated wp-admin screens or post editors.
 *
 * @package Global_Time_Ghost
 * @since   2.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Record activation time if missing.
 */
add_action( 'admin_init', function () {
	if ( ! get_option( 'gtg_activation_time' ) ) {
		$existing = (int) get_option( 'gtg_install_time', 0 );
		update_option( 'gtg_activation_time', $existing > 0 ? $existing : time(), false );
	}
}, 5 );

/**
 * Success-event hook (e.g. fired when conversions reach a milestone).
 */
add_action( 'gtg_user_won', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	update_user_meta( get_current_user_id(), 'gtg_review_eligible', 1 );
} );

/**
 * Determine whether the subtle review banner should be shown on GTG's page.
 *
 * @return bool
 */
function gtg_v3_should_show() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return false;
	}
	$uid = get_current_user_id();
	if ( get_user_meta( $uid, 'gtg_review_dismissed', true ) ) {
		return false;
	}
	$dismissed_until = (int) get_option( 'gtg_review_dismissed', 0 );
	if ( $dismissed_until > time() ) {
		return false;
	}
	$activation = (int) get_option( 'gtg_activation_time', (int) get_option( 'gtg_install_time', 0 ) );
	if ( ! $activation ) {
		return false;
	}
	return ( time() - $activation ) >= ( 7 * DAY_IN_SECONDS );
}
