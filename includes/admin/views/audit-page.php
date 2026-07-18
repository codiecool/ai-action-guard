<?php
/**
 * Audit log admin view.
 *
 * @package AIActionGuard
 *
 * @var list<object> $items
 * @var bool         $is_pro
 * @var string       $export
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap aag-wrap">
	<h1 class="wp-heading-inline"><?php echo esc_html__( 'Audit Log', 'ai-action-guard' ); ?></h1>
	<?php if ( $is_pro ) : ?>
		<a class="page-title-action" href="<?php echo esc_url( $export ); ?>"><?php echo esc_html__( 'Export CSV', 'ai-action-guard' ); ?></a>
	<?php else : ?>
		<span class="page-title-action aag-pro-locked" title="<?php echo esc_attr__( 'Pro feature', 'ai-action-guard' ); ?>"><?php echo esc_html__( 'Export CSV (Pro)', 'ai-action-guard' ); ?></span>
	<?php endif; ?>
	<hr class="wp-header-end" />

	<?php if ( ! empty( $_GET['aag_done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'Undo completed.', 'ai-action-guard' ); ?></p></div>
	<?php endif; ?>
	<?php if ( ! empty( $_GET['aag_error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-error"><p><?php echo esc_html( sanitize_text_field( wp_unslash( (string) $_GET['aag_error'] ) ) ); ?></p></div>
	<?php endif; ?>

	<p class="description">
		<?php echo esc_html__( 'Approved actions are logged here. Free retention is 7 days; Pro unlocks longer history, digests, and CSV export.', 'ai-action-guard' ); ?>
	</p>

	<?php if ( empty( $items ) ) : ?>
		<div class="aag-empty"><p><?php echo esc_html__( 'No audit entries yet.', 'ai-action-guard' ); ?></p></div>
	<?php else : ?>
		<table class="widefat striped aag-table">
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
				<?php foreach ( $items as $item ) : ?>
					<tr>
						<td><?php echo esc_html( (string) $item->created_at ); ?></td>
						<td><?php echo esc_html( (string) $item->title ); ?></td>
						<td><?php echo esc_html( (string) $item->actor_label ); ?></td>
						<td><code><?php echo esc_html( (string) $item->action_type ); ?></code></td>
						<td>
							<?php if ( $item->can_undo && ! $item->undone ) : ?>
								<?php
								$undo = wp_nonce_url(
									admin_url( 'admin-post.php?action=aag_undo&id=' . (int) $item->id ),
									'aag_undo'
								);
								?>
								<a class="button" href="<?php echo esc_url( $undo ); ?>"><?php echo esc_html__( 'Undo', 'ai-action-guard' ); ?></a>
							<?php elseif ( $item->undone ) : ?>
								<span class="aag-badge"><?php echo esc_html__( 'Undone', 'ai-action-guard' ); ?></span>
							<?php else : ?>
								<span class="description"><?php echo esc_html__( 'N/A', 'ai-action-guard' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
