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

// Table names are built only from $wpdb->prefix + fixed suffixes.
$ai_action_guard_queue_table = $wpdb->prefix . 'aag_queue';
$ai_action_guard_audit_table = $wpdb->prefix . 'aag_audit';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- uninstall drops this plugin's tables only.
$wpdb->query( "DROP TABLE IF EXISTS {$ai_action_guard_queue_table}" );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- uninstall drops this plugin's tables only.
$wpdb->query( "DROP TABLE IF EXISTS {$ai_action_guard_audit_table}" );

remove_role( 'aag_ai_agent' );

foreach ( array( 'aag_daily_cleanup', 'aag_daily_digest' ) as $ai_action_guard_hook ) {
	$ai_action_guard_timestamp = wp_next_scheduled( $ai_action_guard_hook );
	while ( $ai_action_guard_timestamp ) {
		wp_unschedule_event( $ai_action_guard_timestamp, $ai_action_guard_hook );
		$ai_action_guard_timestamp = wp_next_scheduled( $ai_action_guard_hook );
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
