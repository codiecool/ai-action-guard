<?php
/**
 * Audit log admin view.
 *
 * @package AIActionGuard
 *
 * @var list<object> $items
 * @var bool         $is_pro
 * @var string       $export
 * @var int          $pending_count
 */

defined( 'ABSPATH' ) || exit;

$aag_page_title = __( 'Audit Log', 'ai-action-guard' );
$aag_page_lead  = __( 'Approved actions with one-click undo when available.', 'ai-action-guard' );
$aag_pending    = isset( $pending_count ) ? (int) $pending_count : 0;
ob_start();
if ( $is_pro ) {
	printf(
		'<a class="aag-btn aag-btn--light" href="%s">%s</a>',
		esc_url( $export ),
		esc_html__( 'Export CSV', 'ai-action-guard' )
	);
} else {
	printf(
		'<span class="aag-btn aag-btn--light aag-btn--disabled" title="%s">%s</span>',
		esc_attr__( 'Pro feature', 'ai-action-guard' ),
		esc_html__( 'Export CSV (Pro)', 'ai-action-guard' )
	);
}
$aag_header_action = ob_get_clean();
include AAG_PLUGIN_DIR . 'includes/admin/views/partial-header.php';
?>
<div class="wrap aag-wrap">
	<?php if ( ! empty( $_GET['aag_done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="aag-toast aag-toast--ok"><?php echo esc_html__( 'Undo completed.', 'ai-action-guard' ); ?></div>
	<?php endif; ?>
	<?php if ( ! empty( $_GET['aag_error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="aag-toast aag-toast--err"><?php echo esc_html( sanitize_text_field( wp_unslash( (string) $_GET['aag_error'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></div>
	<?php endif; ?>

	<?php if ( empty( $items ) ) : ?>
		<div class="aag-empty">
			<h2><?php echo esc_html__( 'No audit entries yet', 'ai-action-guard' ); ?></h2>
			<p><?php echo esc_html__( 'Approved actions will appear here with undo when possible.', 'ai-action-guard' ); ?></p>
		</div>
	<?php else : ?>
		<div class="aag-panel">
			<table class="aag-table">
				<thead>
					<tr>
						<th><?php echo esc_html__( 'When (UTC)', 'ai-action-guard' ); ?></th>
						<th><?php echo esc_html__( 'Title', 'ai-action-guard' ); ?></th>
						<th><?php echo esc_html__( 'Actor', 'ai-action-guard' ); ?></th>
						<th><?php echo esc_html__( 'Type', 'ai-action-guard' ); ?></th>
						<th><?php echo esc_html__( 'Undo', 'ai-action-guard' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $items as $ai_action_guard_item ) : ?>
						<tr>
							<td class="aag-mono"><?php echo esc_html( (string) $ai_action_guard_item->created_at ); ?></td>
							<td><strong><?php echo esc_html( (string) $ai_action_guard_item->title ); ?></strong></td>
							<td><?php echo esc_html( (string) $ai_action_guard_item->actor_label ); ?></td>
							<td><code class="aag-code"><?php echo esc_html( (string) $ai_action_guard_item->action_type ); ?></code></td>
							<td>
								<?php if ( $ai_action_guard_item->can_undo && ! $ai_action_guard_item->undone ) : ?>
									<?php
									$ai_action_guard_undo = wp_nonce_url(
										admin_url( 'admin-post.php?action=aag_undo&id=' . (int) $ai_action_guard_item->id ),
										'aag_undo'
									);
									?>
									<a class="aag-btn aag-btn--ghost aag-btn--sm" href="<?php echo esc_url( $ai_action_guard_undo ); ?>"><?php echo esc_html__( 'Undo', 'ai-action-guard' ); ?></a>
								<?php elseif ( $ai_action_guard_item->undone ) : ?>
									<span class="aag-pill aag-pill--muted"><?php echo esc_html__( 'Undone', 'ai-action-guard' ); ?></span>
								<?php else : ?>
									<span class="aag-muted"><?php echo esc_html__( 'N/A', 'ai-action-guard' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
