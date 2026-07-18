<?php
/**
 * Plugin activation: DB tables + defaults.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on plugin activation.
 */
final class Activator {

	/**
	 * Create tables and seed options.
	 */
	public static function activate(): void {
		self::create_tables();
		self::seed_options();
		self::ensure_ai_role();
		update_option( 'aag_db_version', AAG_DB_VERSION );
		flush_rewrite_rules();
	}

	/**
	 * Create custom tables for queue + audit.
	 */
	private static function create_tables(): void {
		global $wpdb;

		$charset = $wpdb->get_charset_collate();
		$queue   = $wpdb->prefix . 'aag_queue';
		$audit   = $wpdb->prefix . 'aag_audit';

		$sql_queue = "CREATE TABLE {$queue} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			action_type varchar(64) NOT NULL DEFAULT '',
			object_type varchar(64) NOT NULL DEFAULT '',
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			actor_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			actor_label varchar(191) NOT NULL DEFAULT '',
			detection_reason varchar(64) NOT NULL DEFAULT '',
			title text NOT NULL,
			payload longtext NOT NULL,
			before_state longtext NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL,
			decided_at datetime NULL,
			decided_by bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY action_type (action_type),
			KEY created_at (created_at)
		) {$charset};";

		$sql_audit = "CREATE TABLE {$audit} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			queue_id bigint(20) unsigned NOT NULL DEFAULT 0,
			action_type varchar(64) NOT NULL DEFAULT '',
			object_type varchar(64) NOT NULL DEFAULT '',
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			actor_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			actor_label varchar(191) NOT NULL DEFAULT '',
			title text NOT NULL,
			before_state longtext NULL,
			after_state longtext NULL,
			undo_payload longtext NULL,
			can_undo tinyint(1) NOT NULL DEFAULT 1,
			undone tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY can_undo (can_undo, undone)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql_queue );
		dbDelta( $sql_audit );
	}

	/**
	 * Default settings.
	 */
	private static function seed_options(): void {
		$defaults = Settings::defaults();
		if ( false === get_option( 'aag_settings', false ) ) {
			add_option( 'aag_settings', $defaults, '', false );
		}
	}

	/**
	 * Capabilities for the watched AI agent role (Author-like so they can reach wp-admin).
	 *
	 * @return array<string, bool>
	 */
	public static function ai_role_capabilities(): array {
		return array(
			'read'                   => true,
			'edit_posts'             => true,
			'edit_published_posts'   => true,
			'publish_posts'          => true,
			'delete_posts'           => true,
			'delete_published_posts' => true,
			'upload_files'           => true,
		);
	}

	/**
	 * Create or refresh the dedicated AI agent role.
	 */
	public static function ensure_ai_role(): void {
		$caps = self::ai_role_capabilities();
		$role = get_role( 'aag_ai_agent' );

		if ( ! $role ) {
			add_role(
				'aag_ai_agent',
				__( 'AI Agent (watched)', 'ai-action-guard' ),
				$caps
			);
			return;
		}

		foreach ( $caps as $cap => $grant ) {
			if ( $grant ) {
				$role->add_cap( $cap );
			}
		}
	}
}
