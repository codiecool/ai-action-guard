<?php
/**
 * Settings admin view.
 *
 * @package AIActionGuard
 *
 * @var array<string, mixed> $settings
 * @var bool                 $is_pro
 * @var int                  $pending_count
 */

defined( 'ABSPATH' ) || exit;

$ai_action_guard_modes = isset( $settings['modes'] ) && is_array( $settings['modes'] ) ? $settings['modes'] : array();

$aag_page_title    = __( 'Settings', 'ai-action-guard' );
$aag_page_lead     = __( 'Choose what gets held, who is watched, and Pro options.', 'ai-action-guard' );
$aag_pending       = isset( $pending_count ) ? (int) $pending_count : 0;
$aag_header_action = $is_pro
	? '<span class="aag-pill aag-pill--ok">' . esc_html__( 'Pro active', 'ai-action-guard' ) . '</span>'
	: '<span class="aag-pill aag-pill--muted">' . esc_html__( 'Free plan', 'ai-action-guard' ) . '</span>';
include AAG_PLUGIN_DIR . 'includes/admin/views/partial-header.php';
?>
<div class="wrap aag-wrap">
	<?php if ( ! empty( $_GET['aag_done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="aag-toast aag-toast--ok"><?php echo esc_html__( 'Settings saved.', 'ai-action-guard' ); ?></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aag-settings">
		<?php wp_nonce_field( 'aag_save_settings' ); ?>
		<input type="hidden" name="action" value="aag_save_settings" />

		<section class="aag-panel aag-panel--enter">
			<div class="aag-panel__head">
				<h2><?php echo esc_html__( 'Action modes', 'ai-action-guard' ); ?></h2>
				<p><?php echo esc_html__( 'Allow passes through. Ask first queues for approval. Block queues and holds until you approve.', 'ai-action-guard' ); ?></p>
			</div>
			<div class="aag-mode-list">
				<?php
				$ai_action_guard_families = array(
					'draft'    => __( 'Draft create/update', 'ai-action-guard' ),
					'publish'  => __( 'Publish / private / schedule', 'ai-action-guard' ),
					'delete'   => __( 'Trash / delete / media delete', 'ai-action-guard' ),
					'settings' => __( 'Watched options', 'ai-action-guard' ),
					'roles'    => __( 'User role changes', 'ai-action-guard' ),
				);
				foreach ( $ai_action_guard_families as $ai_action_guard_key => $ai_action_guard_label ) :
					$ai_action_guard_current = isset( $ai_action_guard_modes[ $ai_action_guard_key ] ) ? (string) $ai_action_guard_modes[ $ai_action_guard_key ] : 'ask';
					?>
					<div class="aag-mode-row">
						<label class="aag-mode-row__label" for="aag-mode-<?php echo esc_attr( $ai_action_guard_key ); ?>"><?php echo esc_html( $ai_action_guard_label ); ?></label>
						<div class="aag-seg" role="group" aria-label="<?php echo esc_attr( $ai_action_guard_label ); ?>">
							<?php foreach ( array( 'allow' => __( 'Allow', 'ai-action-guard' ), 'ask' => __( 'Ask first', 'ai-action-guard' ), 'block' => __( 'Block', 'ai-action-guard' ) ) as $ai_action_guard_val => $ai_action_guard_opt ) : ?>
								<label class="aag-seg__opt<?php echo $ai_action_guard_current === $ai_action_guard_val ? ' is-active' : ''; ?>">
									<input
										type="radio"
										name="modes[<?php echo esc_attr( $ai_action_guard_key ); ?>]"
										value="<?php echo esc_attr( $ai_action_guard_val ); ?>"
										<?php checked( $ai_action_guard_current, $ai_action_guard_val ); ?>
										id="<?php echo 'ask' === $ai_action_guard_val ? esc_attr( 'aag-mode-' . $ai_action_guard_key ) : esc_attr( 'aag-mode-' . $ai_action_guard_key . '-' . $ai_action_guard_val ); ?>"
									/>
									<span><?php echo esc_html( $ai_action_guard_opt ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="aag-panel aag-panel--enter">
			<div class="aag-panel__head">
				<h2><?php echo esc_html__( 'Who is watched', 'ai-action-guard' ); ?></h2>
				<p><?php echo esc_html__( 'Agents matched by role or Application Password are governed by the modes above.', 'ai-action-guard' ); ?></p>
			</div>
			<div class="aag-fields">
				<label class="aag-field">
					<span><?php echo esc_html__( 'Watched roles', 'ai-action-guard' ); ?></span>
					<input type="text" name="watched_roles" id="watched_roles" value="<?php echo esc_attr( implode( ', ', (array) $settings['watched_roles'] ) ); ?>" />
					<small><?php echo esc_html__( 'Comma-separated role slugs. Default includes aag_ai_agent.', 'ai-action-guard' ); ?></small>
				</label>
				<label class="aag-check">
					<input type="checkbox" name="watch_app_passwords" value="1" <?php checked( ! empty( $settings['watch_app_passwords'] ) ); ?> />
					<span><?php echo esc_html__( 'Treat Application Password / Basic-auth REST requests as agents', 'ai-action-guard' ); ?></span>
				</label>
				<label class="aag-check">
					<input type="checkbox" name="paranoid_mode" value="1" <?php checked( ! empty( $settings['paranoid_mode'] ) ); ?> />
					<span><?php echo esc_html__( 'Paranoid mode — apply modes to every user', 'ai-action-guard' ); ?></span>
				</label>
				<label class="aag-field">
					<span><?php echo esc_html__( 'Watched options', 'ai-action-guard' ); ?></span>
					<textarea name="watched_options" id="watched_options" rows="4"><?php echo esc_textarea( implode( "\n", (array) $settings['watched_options'] ) ); ?></textarea>
					<small><?php echo esc_html__( 'One option key per line.', 'ai-action-guard' ); ?></small>
				</label>
				<label class="aag-field aag-field--narrow">
					<span><?php echo esc_html__( 'Retention (days)', 'ai-action-guard' ); ?></span>
					<input type="number" min="1" max="365" name="retention_days" id="retention_days" value="<?php echo esc_attr( (string) $settings['retention_days'] ); ?>" />
					<small>
						<?php
						echo $is_pro
							? esc_html__( 'Pro: up to 365 days.', 'ai-action-guard' )
							: esc_html__( 'Free: capped at 7 days.', 'ai-action-guard' );
						?>
					</small>
				</label>
			</div>
		</section>

		<section class="aag-panel aag-panel--enter aag-panel--pro">
			<div class="aag-panel__head">
				<h2><?php echo esc_html__( 'Pro', 'ai-action-guard' ); ?></h2>
				<p><?php echo esc_html__( 'Digests, longer retention, CSV export, and role-based approvers.', 'ai-action-guard' ); ?></p>
			</div>
			<div class="aag-fields">
				<label class="aag-field">
					<span><?php echo esc_html__( 'License key', 'ai-action-guard' ); ?></span>
					<input type="text" name="pro_license_key" id="pro_license_key" value="<?php echo esc_attr( (string) $settings['pro_license_key'] ); ?>" autocomplete="off" />
					<small>
						<?php
						echo $is_pro
							? esc_html__( 'Pro unlocked.', 'ai-action-guard' )
							: esc_html__( 'Enter a key to unlock Pro (dev stub: any non-empty value).', 'ai-action-guard' );
						?>
					</small>
				</label>
				<label class="aag-check">
					<input type="checkbox" name="digest_enabled" value="1" <?php checked( ! empty( $settings['digest_enabled'] ) ); ?> <?php disabled( ! $is_pro ); ?> />
					<span><?php echo esc_html__( 'Daily email digest when actions are pending', 'ai-action-guard' ); ?></span>
				</label>
				<label class="aag-field">
					<span><?php echo esc_html__( 'Digest email', 'ai-action-guard' ); ?></span>
					<input type="email" name="digest_email" id="digest_email" value="<?php echo esc_attr( (string) ( $settings['digest_email'] ?: get_option( 'admin_email' ) ) ); ?>" <?php disabled( ! $is_pro ); ?> />
				</label>
				<label class="aag-field">
					<span><?php echo esc_html__( 'Approver roles', 'ai-action-guard' ); ?></span>
					<input type="text" name="approver_roles" id="approver_roles" value="<?php echo esc_attr( implode( ', ', (array) $settings['approver_roles'] ) ); ?>" <?php disabled( ! $is_pro ); ?> />
					<small><?php echo esc_html__( 'Comma-separated roles that can review without being admin.', 'ai-action-guard' ); ?></small>
				</label>
			</div>
		</section>

		<div class="aag-settings__foot">
			<button type="submit" class="aag-btn aag-btn--primary aag-btn--lg"><?php echo esc_html__( 'Save settings', 'ai-action-guard' ); ?></button>
		</div>
	</form>
</div>
