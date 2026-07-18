<?php
/**
 * Pro: daily email digest of pending actions.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Cron email digest.
 */
final class Digest {

	public const CRON_HOOK = 'aag_daily_digest';

	/**
	 * @var Settings
	 */
	private $settings;

	/**
	 * @var Queue
	 */
	private $queue;

	public function __construct( Settings $settings, Queue $queue ) {
		$this->settings = $settings;
		$this->queue    = $queue;
	}

	/**
	 * Register cron + handler.
	 */
	public function hooks(): void {
		add_action( self::CRON_HOOK, array( $this, 'send' ) );
		if ( $this->settings->is_pro() && $this->settings->get( 'digest_enabled' ) ) {
			if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
			}
		} else {
			$ts = wp_next_scheduled( self::CRON_HOOK );
			if ( $ts ) {
				wp_unschedule_event( $ts, self::CRON_HOOK );
			}
		}
	}

	/**
	 * Send digest if pending items exist.
	 */
	public function send(): void {
		if ( ! $this->settings->is_pro() || ! $this->settings->get( 'digest_enabled' ) ) {
			return;
		}

		$count = $this->queue->count( 'pending' );
		if ( $count < 1 ) {
			return;
		}

		$to = (string) $this->settings->get( 'digest_email', '' );
		if ( '' === $to ) {
			$to = (string) get_option( 'admin_email' );
		}
		$to = sanitize_email( $to );
		if ( ! is_email( $to ) ) {
			return;
		}

		$items = $this->queue->query( array( 'status' => 'pending', 'limit' => 10 ) );
		$lines = array();
		foreach ( $items as $item ) {
			$lines[] = sprintf(
				'- [%s] %s (%s)',
				(string) $item->action_type,
				(string) $item->title,
				(string) $item->actor_label
			);
		}

		$subject = sprintf(
			/* translators: 1: site name, 2: count */
			__( '[%1$s] AI Action Guard: %2$d pending action(s)', 'ai-action-guard' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			$count
		);

		$body  = __( 'Pending actions waiting for approval:', 'ai-action-guard' ) . "\n\n";
		$body .= implode( "\n", $lines ) . "\n\n";
		$body .= __( 'Review queue:', 'ai-action-guard' ) . ' ' . admin_url( 'admin.php?page=ai-action-guard' ) . "\n";

		wp_mail( $to, $subject, $body );
	}
}
