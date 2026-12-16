<?php
/**
 * Global Time Ghost Uninstall — removes plugin options and user meta.
 *
 * @package Global_Time_Ghost
 * @since   2.6.0
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'gtg_install_time' );
delete_option( 'gtg_activation_time' );
delete_option( 'gtg_review_dismissed' );
delete_option( 'gtg_total_conversions' );
delete_option( 'gtg_seen_timezones' );

delete_metadata( 'user', 0, 'gtg_review_dismissed', '', true );
delete_metadata( 'user', 0, 'gtg_review_eligible', '', true );
delete_metadata( 'user', 0, 'gtg_review_eager', '', true );
