<?php
/**
 * Uninstall cleanup for AI Action Guard.
 *
 * @package AIActionGuard
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

delete_option( 'aag_settings' );
delete_option( 'aag_db_version' );

$queue = $wpdb->prefix . 'aag_queue';
$audit = $wpdb->prefix . 'aag_audit';

// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names from $wpdb->prefix.
$wpdb->query( "DROP TABLE IF EXISTS {$queue}" );
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$audit}" );

remove_role( 'aag_ai_agent' );

foreach ( array( 'aag_daily_cleanup', 'aag_daily_digest' ) as $hook ) {
	$timestamp = wp_next_scheduled( $hook );
	while ( $timestamp ) {
		wp_unschedule_event( $timestamp, $hook );
		$timestamp = wp_next_scheduled( $hook );
	}
}

// Clear any leftover user notice transients (best-effort).
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_aag_notice_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_aag_notice_' ) . '%'
	)
);
