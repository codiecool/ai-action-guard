<?php
/**
 * Pending queue admin view.
 *
 * @package AIActionGuard
 *
 * @var list<object>           $items
 * @var \AIActionGuard\Queue   $queue
 */

defined( 'ABSPATH' ) || exit;

$aag_page_title = __( 'Pending Queue', 'ai-action-guard' );
$aag_page_lead  = __( 'Review AI and watched-role writes before they go live.', 'ai-action-guard' );
$aag_pending    = count( $items );
$aag_header_action = '';
include AAG_PLUGIN_DIR . 'includes/admin/views/partial-header.php';
?>
<div class="wrap aag-wrap">
	<?php if ( ! empty( $_GET['aag_done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="aag-toast aag-toast--ok"><?php echo esc_html__( 'Done.', 'ai-action-guard' ); ?></div>
	<?php endif; ?>
	<?php if ( ! empty( $_GET['aag_error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="aag-toast aag-toast--err"><?php echo esc_html( sanitize_text_field( wp_unslash( (string) $_GET['aag_error'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></div>
	<?php endif; ?>

	<?php if ( empty( $items ) ) : ?>
		<div class="aag-empty aag-empty--hero">
			<div class="aag-empty__icon" aria-hidden="true">✓</div>
			<h2><?php echo esc_html__( 'Nothing waiting', 'ai-action-guard' ); ?></h2>
			<p><?php echo esc_html__( 'Your site is clear. When an agent tries to publish, delete, or change settings, it will land here.', 'ai-action-guard' ); ?></p>
		</div>
	<?php else : ?>
		<div class="aag-card-list">
			<?php foreach ( $items as $ai_action_guard_item ) : ?>
				<?php
				$ai_action_guard_decoded = $queue->decode( $ai_action_guard_item );
				$ai_action_guard_summary = \AIActionGuard\Diff::summarize( $ai_action_guard_item, $ai_action_guard_decoded );
				$ai_action_guard_payload = wp_json_encode( $ai_action_guard_decoded['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
				$ai_action_guard_approve = wp_nonce_url(
					admin_url( 'admin-post.php?action=aag_approve&id=' . (int) $ai_action_guard_item->id ),
					'aag_decide_approve'
				);
				$ai_action_guard_reject  = wp_nonce_url(
					admin_url( 'admin-post.php?action=aag_reject&id=' . (int) $ai_action_guard_item->id ),
					'aag_decide_reject'
				);
				?>
				<article class="aag-card aag-card--enter">
					<div class="aag-card__top">
						<div>
							<p class="aag-card__eyebrow">
								<code><?php echo esc_html( (string) $ai_action_guard_item->action_type ); ?></code>
								<span class="aag-dot" aria-hidden="true"></span>
								<span><?php echo esc_html( (string) $ai_action_guard_item->created_at ); ?> UTC</span>
							</p>
							<h2 class="aag-card__title"><?php echo esc_html( (string) $ai_action_guard_item->title ); ?></h2>
							<p class="aag-card__meta">
								<span class="aag-chip"><?php echo esc_html( (string) $ai_action_guard_item->actor_label ); ?></span>
								<span class="aag-chip aag-chip--muted"><?php echo esc_html( (string) $ai_action_guard_item->detection_reason ); ?></span>
							</p>
						</div>
						<div class="aag-card__actions">
							<a class="aag-btn aag-btn--primary" href="<?php echo esc_url( $ai_action_guard_approve ); ?>"><?php echo esc_html__( 'Approve', 'ai-action-guard' ); ?></a>
							<a class="aag-btn aag-btn--ghost" href="<?php echo esc_url( $ai_action_guard_reject ); ?>"><?php echo esc_html__( 'Reject', 'ai-action-guard' ); ?></a>
						</div>
					</div>

					<p class="aag-card__summary"><?php echo esc_html( $ai_action_guard_summary['summary'] ); ?></p>

					<?php if ( ! empty( $ai_action_guard_summary['rows'] ) ) : ?>
						<div class="aag-diff-grid">
							<div class="aag-diff-grid__head">
								<span><?php echo esc_html__( 'Field', 'ai-action-guard' ); ?></span>
								<span><?php echo esc_html__( 'Before', 'ai-action-guard' ); ?></span>
								<span><?php echo esc_html__( 'After', 'ai-action-guard' ); ?></span>
							</div>
							<?php foreach ( $ai_action_guard_summary['rows'] as $ai_action_guard_row ) : ?>
								<div class="aag-diff-grid__row">
									<span class="aag-diff-grid__label"><?php echo esc_html( $ai_action_guard_row['label'] ); ?></span>
									<span class="aag-before"><?php echo esc_html( $ai_action_guard_row['before'] ); ?></span>
									<span class="aag-after"><?php echo esc_html( $ai_action_guard_row['after'] ); ?></span>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<details class="aag-raw">
						<summary><?php echo esc_html__( 'Raw payload', 'ai-action-guard' ); ?></summary>
						<pre class="aag-pre"><?php echo esc_html( (string) $ai_action_guard_payload ); ?></pre>
					</details>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
