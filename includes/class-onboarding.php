<?php
/**
 * First-run onboarding admin notice.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Setup checklist for new installs.
 */
final class Onboarding {

	/**
	 * @var Settings
	 */
	private $settings;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	public function hooks(): void {
		add_action( 'admin_notices', array( $this, 'render' ) );
		add_action( 'admin_post_aag_dismiss_onboarding', array( $this, 'dismiss' ) );
	}

	/**
	 * Render setup card.
	 */
	public function render(): void {
		if ( ! Caps::can_manage_settings() ) {
			return;
		}
		if ( $this->settings->get( 'onboarding_dismissed' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'plugins' !== $screen->id && false === strpos( (string) $screen->id, 'ai-action-guard' ) ) {
			return;
		}

		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=aag_dismiss_onboarding' ), 'aag_dismiss_onboarding' );
		$users   = admin_url( 'user-new.php' );
		$profile = admin_url( 'profile.php' );
		$settings_url = admin_url( 'admin.php?page=ai-action-guard-settings' );
		?>
		<div class="notice notice-info aag-onboarding">
			<p><strong><?php echo esc_html__( 'Welcome to AI Action Guard', 'ai-action-guard' ); ?></strong></p>
			<p><?php echo esc_html__( 'Get protected in three steps:', 'ai-action-guard' ); ?></p>
			<ol>
				<li>
					<?php
					printf(
						/* translators: %s: URL */
						wp_kses_post( __( 'Create a user with the <code>AI Agent (watched)</code> role — or assign that role to your bot. <a href="%s">Add user</a>', 'ai-action-guard' ) ),
						esc_url( $users )
					);
					?>
				</li>
				<li>
					<?php
					printf(
						/* translators: %s: URL */
						wp_kses_post( __( 'For MCP/REST agents, create an <strong>Application Password</strong> on that user. <a href="%s">Profile</a>', 'ai-action-guard' ) ),
						esc_url( $profile )
					);
					?>
				</li>
				<li>
					<?php
					printf(
						/* translators: %s: URL */
						wp_kses_post( __( 'Confirm Publish / Delete modes are <strong>Ask first</strong>. <a href="%s">Open settings</a>', 'ai-action-guard' ) ),
						esc_url( $settings_url )
					);
					?>
				</li>
			</ol>
			<p><a class="button" href="<?php echo esc_url( $dismiss ); ?>"><?php echo esc_html__( 'Dismiss', 'ai-action-guard' ); ?></a></p>
		</div>
		<?php
	}

	/**
	 * Dismiss onboarding.
	 */
	public function dismiss(): void {
		if ( ! Caps::can_manage_settings() ) {
			wp_die( esc_html__( 'Forbidden', 'ai-action-guard' ) );
		}
		check_admin_referer( 'aag_dismiss_onboarding' );
		$this->settings->update( array( 'onboarding_dismissed' => true ) );
		wp_safe_redirect( admin_url( 'admin.php?page=ai-action-guard' ) );
		exit;
	}
}
