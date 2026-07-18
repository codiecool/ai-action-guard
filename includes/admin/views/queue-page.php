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

	<?php if ( ! empty( $_GET['aag_done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'Done.', 'ai-action-guard' ); ?></p></div>
	<?php endif; ?>
	<?php if ( ! empty( $_GET['aag_error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-error"><p><?php echo esc_html( sanitize_text_field( wp_unslash( (string) $_GET['aag_error'] ) ) ); ?></p></div>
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
				<?php foreach ( $items as $item ) : ?>
					<?php
					$decoded  = $queue->decode( $item );
					$summary  = \AIActionGuard\Diff::summarize( $item, $decoded );
					$payload  = wp_json_encode( $decoded['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
					$approve  = wp_nonce_url(
						admin_url( 'admin-post.php?action=aag_approve&id=' . (int) $item->id ),
						'aag_decide_approve'
					);
					$reject   = wp_nonce_url(
						admin_url( 'admin-post.php?action=aag_reject&id=' . (int) $item->id ),
						'aag_decide_reject'
					);
					?>
					<tr>
						<td><?php echo esc_html( (string) $item->created_at ); ?></td>
						<td>
							<strong><?php echo esc_html( (string) $item->title ); ?></strong><br>
							<code><?php echo esc_html( (string) $item->action_type ); ?></code>
						</td>
						<td><?php echo esc_html( (string) $item->actor_label ); ?></td>
						<td><code><?php echo esc_html( (string) $item->detection_reason ); ?></code></td>
						<td>
							<p class="aag-summary"><?php echo esc_html( $summary['summary'] ); ?></p>
							<?php if ( ! empty( $summary['rows'] ) ) : ?>
								<table class="aag-diff-table">
									<thead>
										<tr>
											<th><?php echo esc_html__( 'Field', 'ai-action-guard' ); ?></th>
											<th><?php echo esc_html__( 'Before', 'ai-action-guard' ); ?></th>
											<th><?php echo esc_html__( 'After', 'ai-action-guard' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $summary['rows'] as $row ) : ?>
											<tr>
												<td><?php echo esc_html( $row['label'] ); ?></td>
												<td class="aag-before"><?php echo esc_html( $row['before'] ); ?></td>
												<td class="aag-after"><?php echo esc_html( $row['after'] ); ?></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							<?php endif; ?>
							<details class="aag-diff">
								<summary><?php echo esc_html__( 'Raw JSON', 'ai-action-guard' ); ?></summary>
								<pre class="aag-pre"><?php echo esc_html( (string) $payload ); ?></pre>
							</details>
						</td>
						<td class="aag-actions">
							<a class="button button-primary" href="<?php echo esc_url( $approve ); ?>"><?php echo esc_html__( 'Approve', 'ai-action-guard' ); ?></a>
							<a class="button" href="<?php echo esc_url( $reject ); ?>"><?php echo esc_html__( 'Reject', 'ai-action-guard' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
