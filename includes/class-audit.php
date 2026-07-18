<?php
/**
 * Audit log + retention + undo storage.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Repository for wp_aag_audit.
 */
final class Audit {

	/**
	 * @var Settings
	 */
	private $settings;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	public function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'aag_audit';
	}

	/**
	 * @param array<string, mixed> $row Audit row.
	 * @return int
	 */
	public function log( array $row ): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom audit table.
		$wpdb->insert(
			$this->table(),
			array(
				'queue_id'      => (int) ( $row['queue_id'] ?? 0 ),
				'action_type'   => sanitize_key( (string) ( $row['action_type'] ?? '' ) ),
				'object_type'   => sanitize_key( (string) ( $row['object_type'] ?? '' ) ),
				'object_id'     => (int) ( $row['object_id'] ?? 0 ),
				'actor_user_id' => (int) ( $row['actor_user_id'] ?? 0 ),
				'actor_label'   => sanitize_text_field( (string) ( $row['actor_label'] ?? '' ) ),
				'title'         => sanitize_text_field( (string) ( $row['title'] ?? '' ) ),
				'before_state'  => isset( $row['before_state'] ) ? wp_json_encode( $row['before_state'] ) : null,
				'after_state'   => isset( $row['after_state'] ) ? wp_json_encode( $row['after_state'] ) : null,
				'undo_payload'  => isset( $row['undo_payload'] ) ? wp_json_encode( $row['undo_payload'] ) : null,
				'can_undo'      => ! empty( $row['can_undo'] ) ? 1 : 0,
				'undone'        => 0,
				'created_at'    => current_time( 'mysql', true ),
			)
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * @param int $id Audit ID.
	 * @return object|null
	 */
	public function get( int $id ) {
		global $wpdb;
		$table = esc_sql( $this->table() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table from $wpdb->prefix + fixed suffix.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table}` WHERE id = %d", $id ) );
		return $row ?: null;
	}

	/**
	 * @param array<string, mixed> $args Args.
	 * @return list<object>
	 */
	public function query( array $args = array() ): array {
		global $wpdb;
		$limit  = isset( $args['limit'] ) ? max( 1, (int) $args['limit'] ) : 50;
		$offset = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;
		$table  = esc_sql( $this->table() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table from $wpdb->prefix + fixed suffix.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$limit,
				$offset
			)
		);

		return is_array( $results ) ? $results : array();
	}

	/**
	 * Mark audit entry as undone.
	 */
	public function mark_undone( int $id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom audit table.
		$ok = $wpdb->update(
			$this->table(),
			array( 'undone' => 1, 'can_undo' => 0 ),
			array( 'id' => $id ),
			array( '%d', '%d' ),
			array( '%d' )
		);
		return false !== $ok;
	}

	/**
	 * Delete rows older than retention.
	 */
	public function cleanup_expired(): void {
		global $wpdb;
		$days = (int) $this->settings->get( 'retention_days', 7 );
		if ( ! $this->settings->is_pro() ) {
			$days = min( 7, $days );
		}
		$days = max( 1, $days );

		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
		$audit  = esc_sql( $this->table() );
		$queue  = esc_sql( $wpdb->prefix . 'aag_queue' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table from $wpdb->prefix + fixed suffix.
		$wpdb->query( $wpdb->prepare( "DELETE FROM `{$audit}` WHERE created_at < %s", $cutoff ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table from $wpdb->prefix + fixed suffix.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM `{$queue}` WHERE status != %s AND created_at < %s",
				'pending',
				$cutoff
			)
		);
	}
}
