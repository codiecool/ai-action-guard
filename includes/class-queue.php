<?php
/**
 * Pending action queue repository.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * CRUD for wp_aag_queue.
 */
final class Queue {

	/**
	 * Table name (prefixed).
	 */
	public function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'aag_queue';
	}

	/**
	 * Insert a pending action.
	 *
	 * @param array<string, mixed> $row Row data.
	 * @return int Insert ID.
	 */
	public function enqueue( array $row ): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom queue table.
		$wpdb->insert(
			$this->table(),
			array(
				'action_type'      => sanitize_key( (string) ( $row['action_type'] ?? '' ) ),
				'object_type'      => sanitize_key( (string) ( $row['object_type'] ?? '' ) ),
				'object_id'        => (int) ( $row['object_id'] ?? 0 ),
				'actor_user_id'    => (int) ( $row['actor_user_id'] ?? 0 ),
				'actor_label'      => sanitize_text_field( (string) ( $row['actor_label'] ?? '' ) ),
				'detection_reason' => sanitize_text_field( (string) ( $row['detection_reason'] ?? '' ) ),
				'title'            => sanitize_text_field( (string) ( $row['title'] ?? '' ) ),
				'payload'          => wp_json_encode( $row['payload'] ?? array() ),
				'before_state'     => isset( $row['before_state'] ) ? wp_json_encode( $row['before_state'] ) : null,
				'status'           => 'pending',
				'created_at'       => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * @param int $id Queue ID.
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
	 * @param array<string, mixed> $args Query args.
	 * @return list<object>
	 */
	public function query( array $args = array() ): array {
		global $wpdb;

		$status = isset( $args['status'] ) ? sanitize_key( (string) $args['status'] ) : 'pending';
		$limit  = isset( $args['limit'] ) ? max( 1, (int) $args['limit'] ) : 50;
		$offset = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;
		$table  = esc_sql( $this->table() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table from $wpdb->prefix + fixed suffix.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table}` WHERE status = %s ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$status,
				$limit,
				$offset
			)
		);

		return is_array( $results ) ? $results : array();
	}

	/**
	 * Count by status.
	 */
	public function count( string $status = 'pending' ): int {
		global $wpdb;
		$table = esc_sql( $this->table() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table from $wpdb->prefix + fixed suffix.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE status = %s",
				sanitize_key( $status )
			)
		);
	}

	/**
	 * Update status after decision.
	 */
	public function mark_decided( int $id, string $status, int $decided_by ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom queue table.
		$ok = $wpdb->update(
			$this->table(),
			array(
				'status'     => sanitize_key( $status ),
				'decided_at' => current_time( 'mysql', true ),
				'decided_by' => $decided_by,
			),
			array( 'id' => $id ),
			array( '%s', '%s', '%d' ),
			array( '%d' )
		);
		return false !== $ok;
	}

	/**
	 * Decode JSON columns on a row.
	 *
	 * @param object $row DB row.
	 * @return array{payload:mixed,before_state:mixed}
	 */
	public function decode( object $row ): array {
		return array(
			'payload'      => json_decode( (string) $row->payload, true ),
			'before_state' => $row->before_state ? json_decode( (string) $row->before_state, true ) : null,
		);
	}
}
