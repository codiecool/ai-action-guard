<?php
/**
 * Pro: CSV export of audit log.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Streams audit CSV download.
 */
final class Export {

	/**
	 * @var Settings
	 */
	private $settings;

	/**
	 * @var Audit
	 */
	private $audit;

	public function __construct( Settings $settings, Audit $audit ) {
		$this->settings = $settings;
		$this->audit    = $audit;
	}

	/**
	 * Handle admin-post export.
	 */
	public function handle(): void {
		if ( ! Caps::can_review() ) {
			wp_die( esc_html__( 'Forbidden', 'ai-action-guard' ) );
		}
		check_admin_referer( 'aag_export_audit' );

		if ( ! $this->settings->is_pro() ) {
			wp_die( esc_html__( 'CSV export is a Pro feature. Add a license key in Settings.', 'ai-action-guard' ) );
		}

		$items = $this->audit->query( array( 'limit' => 5000, 'offset' => 0 ) );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=ai-action-guard-audit-' . gmdate( 'Y-m-d' ) . '.csv' );

		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			exit;
		}

		fputcsv( $out, array( 'id', 'created_at', 'action_type', 'object_type', 'object_id', 'actor', 'title', 'undone', 'can_undo' ) );
		foreach ( $items as $item ) {
			fputcsv(
				$out,
				array(
					(int) $item->id,
					(string) $item->created_at,
					(string) $item->action_type,
					(string) $item->object_type,
					(int) $item->object_id,
					(string) $item->actor_label,
					(string) $item->title,
					(int) $item->undone,
					(int) $item->can_undo,
				)
			);
		}
		fclose( $out );
		exit;
	}
}
