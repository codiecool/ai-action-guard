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

		$lines   = array();
		$lines[] = self::row(
			array( 'id', 'created_at', 'action_type', 'object_type', 'object_id', 'actor', 'title', 'undone', 'can_undo' )
		);

		foreach ( $items as $item ) {
			$lines[] = self::row(
				array(
					(string) (int) $item->id,
					(string) $item->created_at,
					(string) $item->action_type,
					(string) $item->object_type,
					(string) (int) $item->object_id,
					(string) $item->actor_label,
					(string) $item->title,
					(string) (int) $item->undone,
					(string) (int) $item->can_undo,
				)
			);
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV download body; cells are quoted/escaped in row().
		echo implode( "\n", $lines );
		exit;
	}

	/**
	 * Build one CSV line with RFC-style quoting.
	 *
	 * @param list<string> $cells Cells.
	 */
	private static function row( array $cells ): string {
		$out = array();
		foreach ( $cells as $cell ) {
			$cell  = str_replace( '"', '""', (string) $cell );
			$out[] = '"' . $cell . '"';
		}
		return implode( ',', $out );
	}
}
