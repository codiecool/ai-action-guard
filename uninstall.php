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

$aag_queue = $wpdb->prefix . 'aag_queue';
$aag_audit = $wpdb->prefix . 'aag_audit';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- uninstall drops plugin tables only.
$wpdb->query( "DROP TABLE IF EXISTS {$aag_queue}" );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- uninstall drops plugin tables only.
$wpdb->query( "DROP TABLE IF EXISTS {$aag_audit}" );

remove_role( 'aag_ai_agent' );

foreach ( array( 'aag_daily_cleanup', 'aag_daily_digest' ) as $aag_hook ) {
	$aag_timestamp = wp_next_scheduled( $aag_hook );
	while ( $aag_timestamp ) {
		wp_unschedule_event( $aag_timestamp, $aag_hook );
		$aag_timestamp = wp_next_scheduled( $aag_hook );
	}
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- cleanup notice transients on uninstall.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_aag_notice_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_aag_notice_' ) . '%'
	)
);
