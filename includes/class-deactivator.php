<?php
/**
 * Plugin deactivation.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on deactivation (does not drop tables).
 */
final class Deactivator {

	/**
	 * Flush rewrite rules; keep data for reactivation.
	 */
	public static function deactivate(): void {
		$cleanup = wp_next_scheduled( 'aag_daily_cleanup' );
		if ( $cleanup ) {
			wp_unschedule_event( $cleanup, 'aag_daily_cleanup' );
		}
		$digest = wp_next_scheduled( Digest::CRON_HOOK );
		if ( $digest ) {
			wp_unschedule_event( $digest, Digest::CRON_HOOK );
		}
		flush_rewrite_rules();
	}
}
