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
?>
<div class="wrap aag-wrap">
	<h1><?php echo esc_html__( 'Pending Queue', 'ai-action-guard' ); ?></h1>

	<?php if ( ! empty( $_GET['aag_done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin flash flag. ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'Done.', 'ai-action-guard' ); ?></p></div>
	<?php endif; ?>
	<?php if ( ! empty( $_GET['aag_error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin flash flag. ?>
		<div class="notice notice-error"><p><?php echo esc_html( sanitize_text_field( wp_unslash( (string) $_GET['aag_error'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></p></div>
	<?php endif; ?>

	<p class="description">
		<?php echo esc_html__( 'AI/MCP and watched-role writes land here when mode is Ask first or Block. Approve to apply, or Reject to discard.', 'ai-action-guard' ); ?>
	</p>

	<?php if ( empty( $items ) ) : ?>
		<div class="aag-empty">
			<p><?php echo esc_html__( 'No pending actions. Your site is clear.', 'ai-action-guard' ); ?></p>
		</div>
	<?php else : ?>
		<table class="widefat striped aag-table">
			<thead>
				<tr>
					<th><?php echo esc_html__( 'When (UTC)', 'ai-action-guard' ); ?></th>
					<th><?php echo esc_html__( 'Action', 'ai-action-guard' ); ?></th>
					<th><?php echo esc_html__( 'Actor', 'ai-action-guard' ); ?></th>
					<th><?php echo esc_html__( 'Detection', 'ai-action-guard' ); ?></th>
					<th><?php echo esc_html__( 'Summary / diff', 'ai-action-guard' ); ?></th>
					<th><?php echo esc_html__( 'Decide', 'ai-action-guard' ); ?></th>
				</tr>
			</thead>
			<tbody>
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
					<tr>
						<td><?php echo esc_html( (string) $ai_action_guard_item->created_at ); ?></td>
						<td>
							<strong><?php echo esc_html( (string) $ai_action_guard_item->title ); ?></strong><br>
							<code><?php echo esc_html( (string) $ai_action_guard_item->action_type ); ?></code>
						</td>
						<td><?php echo esc_html( (string) $ai_action_guard_item->actor_label ); ?></td>
						<td><code><?php echo esc_html( (string) $ai_action_guard_item->detection_reason ); ?></code></td>
						<td>
							<p class="aag-summary"><?php echo esc_html( $ai_action_guard_summary['summary'] ); ?></p>
							<?php if ( ! empty( $ai_action_guard_summary['rows'] ) ) : ?>
								<table class="aag-diff-table">
									<thead>
										<tr>
											<th><?php echo esc_html__( 'Field', 'ai-action-guard' ); ?></th>
											<th><?php echo esc_html__( 'Before', 'ai-action-guard' ); ?></th>
											<th><?php echo esc_html__( 'After', 'ai-action-guard' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $ai_action_guard_summary['rows'] as $ai_action_guard_row ) : ?>
											<tr>
												<td><?php echo esc_html( $ai_action_guard_row['label'] ); ?></td>
												<td class="aag-before"><?php echo esc_html( $ai_action_guard_row['before'] ); ?></td>
												<td class="aag-after"><?php echo esc_html( $ai_action_guard_row['after'] ); ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							<?php endif; ?>
							<details class="aag-diff">
								<summary><?php echo esc_html__( 'Raw JSON', 'ai-action-guard' ); ?></summary>
								<pre class="aag-pre"><?php echo esc_html( (string) $ai_action_guard_payload ); ?></pre>
							</details>
						</td>
						<td class="aag-actions">
							<a class="button button-primary" href="<?php echo esc_url( $ai_action_guard_approve ); ?>"><?php echo esc_html__( 'Approve', 'ai-action-guard' ); ?></a>
							<a class="button" href="<?php echo esc_url( $ai_action_guard_reject ); ?>"><?php echo esc_html__( 'Reject', 'ai-action-guard' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
