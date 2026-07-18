<?php
/**
 * Settings admin view.
 *
 * @package AIActionGuard
 *
 * @var array<string, mixed> $settings
 * @var bool                 $is_pro
 */

defined( 'ABSPATH' ) || exit;

$ai_action_guard_modes = isset( $settings['modes'] ) && is_array( $settings['modes'] ) ? $settings['modes'] : array();
?>
<div class="wrap aag-wrap">
	<h1><?php echo esc_html__( 'AI Action Guard Settings', 'ai-action-guard' ); ?></h1>

	<?php if ( ! empty( $_GET['aag_done'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only admin flash flag. ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'Settings saved.', 'ai-action-guard' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aag-settings">
		<?php wp_nonce_field( 'aag_save_settings' ); ?>
		<input type="hidden" name="action" value="aag_save_settings" />

		<h2><?php echo esc_html__( 'Action modes', 'ai-action-guard' ); ?></h2>
		<p class="description"><?php echo esc_html__( 'Allow = pass through. Ask first = queue for approval. Block = queue and never apply until approved (publish forced to draft).', 'ai-action-guard' ); ?></p>

		<table class="form-table" role="presentation">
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
				<tr>
					<th scope="row"><label for="aag-mode-<?php echo esc_attr( $ai_action_guard_key ); ?>"><?php echo esc_html( $ai_action_guard_label ); ?></label></th>
					<td>
						<select name="modes[<?php echo esc_attr( $ai_action_guard_key ); ?>]" id="aag-mode-<?php echo esc_attr( $ai_action_guard_key ); ?>">
							<option value="allow" <?php selected( $ai_action_guard_current, 'allow' ); ?>><?php echo esc_html__( 'Allow', 'ai-action-guard' ); ?></option>
							<option value="ask" <?php selected( $ai_action_guard_current, 'ask' ); ?>><?php echo esc_html__( 'Ask first', 'ai-action-guard' ); ?></option>
							<option value="block" <?php selected( $ai_action_guard_current, 'block' ); ?>><?php echo esc_html__( 'Block', 'ai-action-guard' ); ?></option>
						</select>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>

		<h2><?php echo esc_html__( 'Who is watched', 'ai-action-guard' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="watched_roles"><?php echo esc_html__( 'Watched roles', 'ai-action-guard' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" name="watched_roles" id="watched_roles" value="<?php echo esc_attr( implode( ', ', (array) $settings['watched_roles'] ) ); ?>" />
					<p class="description"><?php echo esc_html__( 'Comma-separated role slugs. Default includes aag_ai_agent (created on activation).', 'ai-action-guard' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php echo esc_html__( 'Application Passwords', 'ai-action-guard' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="watch_app_passwords" value="1" <?php checked( ! empty( $settings['watch_app_passwords'] ) ); ?> />
						<?php echo esc_html__( 'Treat Basic-auth / Application Password REST requests as agents', 'ai-action-guard' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php echo esc_html__( 'Paranoid mode', 'ai-action-guard' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="paranoid_mode" value="1" <?php checked( ! empty( $settings['paranoid_mode'] ) ); ?> />
						<?php echo esc_html__( 'Apply modes to every user (including administrators)', 'ai-action-guard' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="watched_options"><?php echo esc_html__( 'Watched options', 'ai-action-guard' ); ?></label></th>
				<td>
					<textarea class="large-text code" rows="4" name="watched_options" id="watched_options"><?php echo esc_textarea( implode( "\n", (array) $settings['watched_options'] ) ); ?></textarea>
					<p class="description"><?php echo esc_html__( 'One option key per line.', 'ai-action-guard' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="retention_days"><?php echo esc_html__( 'Retention (days)', 'ai-action-guard' ); ?></label></th>
				<td>
					<input type="number" min="1" max="365" name="retention_days" id="retention_days" value="<?php echo esc_attr( (string) $settings['retention_days'] ); ?>" />
					<p class="description">
						<?php
						echo $is_pro
							? esc_html__( 'Pro: up to 365 days.', 'ai-action-guard' )
							: esc_html__( 'Free: capped at 7 days.', 'ai-action-guard' );
						?>
					</p>
				</td>
			</tr>
		</table>

		<h2><?php echo esc_html__( 'Pro', 'ai-action-guard' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="pro_license_key"><?php echo esc_html__( 'License key', 'ai-action-guard' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" name="pro_license_key" id="pro_license_key" value="<?php echo esc_attr( (string) $settings['pro_license_key'] ); ?>" autocomplete="off" />
					<p class="description">
						<?php
						echo $is_pro
							? esc_html__( 'Pro unlocked (dev stub: any non-empty key). Digests, CSV export, and approver roles are active.', 'ai-action-guard' )
							: esc_html__( 'Enter any non-empty key to unlock Pro features while building. Replace with real licensing later.', 'ai-action-guard' );
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php echo esc_html__( 'Daily email digest', 'ai-action-guard' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="digest_enabled" value="1" <?php checked( ! empty( $settings['digest_enabled'] ) ); ?> <?php disabled( ! $is_pro ); ?> />
						<?php echo esc_html__( 'Email a daily summary when pending actions exist (Pro)', 'ai-action-guard' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="digest_email"><?php echo esc_html__( 'Digest email', 'ai-action-guard' ); ?></label></th>
				<td>
					<input type="email" class="regular-text" name="digest_email" id="digest_email" value="<?php echo esc_attr( (string) ( $settings['digest_email'] ?: get_option( 'admin_email' ) ) ); ?>" <?php disabled( ! $is_pro ); ?> />
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="approver_roles"><?php echo esc_html__( 'Approver roles', 'ai-action-guard' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" name="approver_roles" id="approver_roles" value="<?php echo esc_attr( implode( ', ', (array) $settings['approver_roles'] ) ); ?>" <?php disabled( ! $is_pro ); ?> />
					<p class="description"><?php echo esc_html__( 'Pro: comma-separated roles that can review the queue without being administrators (e.g. editor).', 'ai-action-guard' ); ?></p>
				</td>
			</tr>
		</table>

		<?php submit_button( __( 'Save settings', 'ai-action-guard' ) ); ?>
	</form>
</div>
