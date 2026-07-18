<?php
/**
 * Soft-block helpers and admin flash notices.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Transient-based notices + soft hold redirects.
 */
final class Notices {

	public const TRANSIENT_PREFIX = 'aag_notice_';

	/**
	 * Store a one-time admin notice for the current user.
	 *
	 * @param string $type    success|warning|error|info.
	 * @param string $message Message HTML-safe plain text.
	 */
	public static function flash( string $type, string $message ): void {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return;
		}
		set_transient(
			self::TRANSIENT_PREFIX . $user_id,
			array(
				'type'    => sanitize_key( $type ),
				'message' => $message,
			),
			120
		);
	}

	/**
	 * Soft-block a permanent delete: keep the post, redirect with notice (no wp_die page).
	 *
	 * @param int $post_id Post ID that was about to be deleted.
	 */
	public static function hold_delete_and_redirect( int $post_id ): void {
		$queue_url = admin_url( 'admin.php?page=ai-action-guard' );
		$message   = sprintf(
			/* translators: 1: post ID, 2: queue URL */
			__( 'Permanent delete of post #%1$d was held for approval. Review it in the Pending Queue.', 'ai-action-guard' ),
			$post_id
		);

		self::flash( 'warning', $message );

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			status_header( 403 );
			nocache_headers();
			wp_send_json(
				array(
					'code'    => 'aag_pending_approval',
					'message' => $message,
					'data'    => array(
						'status'    => 403,
						'queue_url' => $queue_url,
					),
				),
				403
			);
		}

		if ( wp_doing_ajax() ) {
			wp_send_json_error(
				array(
					'code'    => 'aag_pending_approval',
					'message' => $message,
				),
				403
			);
		}

		if ( is_admin() ) {
			$redirect = add_query_arg(
				array(
					'aag_held' => 'delete',
					'post'     => $post_id,
				),
				admin_url( 'edit.php' )
			);
			wp_safe_redirect( $redirect );
			exit;
		}

		// CLI / other contexts: stop without a full error document.
		nocache_headers();
		status_header( 403 );
		echo esc_html( $message );
		exit;
	}

	/**
	 * Render flashed notice on admin_notices.
	 */
	public static function render_flash(): void {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return;
		}
		$key  = self::TRANSIENT_PREFIX . $user_id;
		$data = get_transient( $key );
		if ( ! is_array( $data ) || empty( $data['message'] ) ) {
			return;
		}
		delete_transient( $key );
		$type = isset( $data['type'] ) ? (string) $data['type'] : 'warning';
		if ( ! in_array( $type, array( 'success', 'warning', 'error', 'info' ), true ) ) {
			$type = 'warning';
		}
		printf(
			'<div class="notice notice-%1$s is-dismissible"><p><strong>%2$s</strong> %3$s <a href="%4$s">%5$s</a></p></div>',
			esc_attr( $type ),
			esc_html__( 'AI Action Guard:', 'ai-action-guard' ),
			esc_html( (string) $data['message'] ),
			esc_url( admin_url( 'admin.php?page=ai-action-guard' ) ),
			esc_html__( 'Open queue', 'ai-action-guard' )
		);
	}
}
