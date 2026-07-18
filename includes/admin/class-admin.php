<?php
/**
 * Admin menus, assets, form handlers.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard\Admin;

use AIActionGuard\Approver;
use AIActionGuard\Audit;
use AIActionGuard\Caps;
use AIActionGuard\Queue;
use AIActionGuard\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * wp-admin UI.
 */
final class Admin {

	/**
	 * @var Settings
	 */
	private $settings;

	/**
	 * @var Queue
	 */
	private $queue;

	/**
	 * @var Audit
	 */
	private $audit;

	/**
	 * @var Approver
	 */
	private $approver;

	public function __construct( Settings $settings, Queue $queue, Audit $audit, Approver $approver ) {
		$this->settings = $settings;
		$this->queue    = $queue;
		$this->audit    = $audit;
		$this->approver = $approver;
	}

	/**
	 * Register admin hooks.
	 */
	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_post_aag_approve', array( $this, 'handle_approve' ) );
		add_action( 'admin_post_aag_reject', array( $this, 'handle_reject' ) );
		add_action( 'admin_post_aag_undo', array( $this, 'handle_undo' ) );
		add_action( 'admin_post_aag_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_notices', array( $this, 'pending_notice' ) );
	}

	/**
	 * Top-level menu.
	 */
	public function register_menu(): void {
		if ( ! Caps::can_review() && ! Caps::can_manage_settings() ) {
			return;
		}

		$pending = $this->queue->count( 'pending' );
		$title   = __( 'AI Action Guard', 'ai-action-guard' );
		if ( $pending > 0 ) {
			$title .= ' <span class="awaiting-mod">' . (int) $pending . '</span>';
		}

		$cap = Caps::can_manage_settings() ? 'manage_options' : Caps::REVIEW;

		add_menu_page(
			__( 'AI Action Guard', 'ai-action-guard' ),
			$title,
			$cap,
			'ai-action-guard',
			array( $this, 'render_queue_page' ),
			'dashicons-shield',
			58
		);

		add_submenu_page(
			'ai-action-guard',
			__( 'Pending Queue', 'ai-action-guard' ),
			__( 'Pending Queue', 'ai-action-guard' ),
			$cap,
			'ai-action-guard',
			array( $this, 'render_queue_page' )
		);

		add_submenu_page(
			'ai-action-guard',
			__( 'Audit Log', 'ai-action-guard' ),
			__( 'Audit Log', 'ai-action-guard' ),
			$cap,
			'ai-action-guard-audit',
			array( $this, 'render_audit_page' )
		);

		if ( Caps::can_manage_settings() ) {
			add_submenu_page(
				'ai-action-guard',
				__( 'Settings', 'ai-action-guard' ),
				__( 'Settings', 'ai-action-guard' ),
				'manage_options',
				'ai-action-guard-settings',
				array( $this, 'render_settings_page' )
			);
		}
	}

	/**
	 * @param string $hook Hook suffix.
	 */
	public function enqueue( string $hook ): void {
		if ( false === strpos( $hook, 'ai-action-guard' ) ) {
			return;
		}
		wp_enqueue_style(
			'aag-admin',
			AAG_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			AAG_VERSION
		);
		wp_enqueue_script(
			'aag-admin',
			AAG_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			AAG_VERSION,
			true
		);
	}

	/**
	 * Banner when pending items exist.
	 */
	public function pending_notice(): void {
		if ( ! Caps::can_review() ) {
			return;
		}
		$count = $this->queue->count( 'pending' );
		if ( $count < 1 ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && false !== strpos( (string) $screen->id, 'ai-action-guard' ) ) {
			return;
		}
		$url = admin_url( 'admin.php?page=ai-action-guard' );
		echo '<div class="notice notice-warning"><p>';
		printf(
			/* translators: 1: count, 2: URL */
			wp_kses_post( __( '<strong>AI Action Guard:</strong> %1$d action(s) waiting for approval. <a href="%2$s">Review queue</a>', 'ai-action-guard' ) ),
			(int) $count,
			esc_url( $url )
		);
		echo '</p></div>';
	}

	/**
	 * Queue page.
	 */
	public function render_queue_page(): void {
		if ( ! Caps::can_review() ) {
			return;
		}
		$items = $this->queue->query( array( 'status' => 'pending', 'limit' => 100 ) );
		$queue = $this->queue;
		include AAG_PLUGIN_DIR . 'includes/admin/views/queue-page.php';
	}

	/**
	 * Audit page.
	 */
	public function render_audit_page(): void {
		if ( ! Caps::can_review() ) {
			return;
		}
		$items         = $this->audit->query( array( 'limit' => 100 ) );
		$is_pro        = $this->settings->is_pro();
		$export        = wp_nonce_url( admin_url( 'admin-post.php?action=aag_export_audit' ), 'aag_export_audit' );
		$pending_count = $this->queue->count( 'pending' );
		include AAG_PLUGIN_DIR . 'includes/admin/views/audit-page.php';
	}

	/**
	 * Settings page.
	 */
	public function render_settings_page(): void {
		if ( ! Caps::can_manage_settings() ) {
			return;
		}
		$settings      = $this->settings->all();
		$is_pro        = $this->settings->is_pro();
		$pending_count = $this->queue->count( 'pending' );
		include AAG_PLUGIN_DIR . 'includes/admin/views/settings-page.php';
	}

	public function handle_approve(): void {
		$this->verify_and_decide( 'approve' );
	}

	public function handle_reject(): void {
		$this->verify_and_decide( 'reject' );
	}

	/**
	 * Shared approve/reject.
	 */
	private function verify_and_decide( string $action ): void {
		if ( ! Caps::can_review() ) {
			wp_die( esc_html__( 'Forbidden', 'ai-action-guard' ) );
		}
		check_admin_referer( 'aag_decide_' . $action );
		$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		if ( 'approve' === $action ) {
			$result = $this->approver->approve( $id, get_current_user_id() );
		} else {
			$result = $this->approver->reject( $id, get_current_user_id() );
		}
		$redirect = admin_url( 'admin.php?page=ai-action-guard' );
		if ( is_wp_error( $result ) ) {
			$redirect = add_query_arg( 'aag_error', rawurlencode( $result->get_error_message() ), $redirect );
		} else {
			$redirect = add_query_arg( 'aag_done', $action, $redirect );
		}
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Undo handler.
	 */
	public function handle_undo(): void {
		if ( ! Caps::can_review() ) {
			wp_die( esc_html__( 'Forbidden', 'ai-action-guard' ) );
		}
		check_admin_referer( 'aag_undo' );
		$id       = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		$result   = $this->approver->undo( $id );
		$redirect = admin_url( 'admin.php?page=ai-action-guard-audit' );
		if ( is_wp_error( $result ) ) {
			$redirect = add_query_arg( 'aag_error', rawurlencode( $result->get_error_message() ), $redirect );
		} else {
			$redirect = add_query_arg( 'aag_done', 'undo', $redirect );
		}
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Save settings.
	 */
	public function handle_save_settings(): void {
		if ( ! Caps::can_manage_settings() ) {
			wp_die( esc_html__( 'Forbidden', 'ai-action-guard' ) );
		}
		check_admin_referer( 'aag_save_settings' );

		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below per field.
		$raw_modes = ( isset( $_POST['modes'] ) && is_array( $_POST['modes'] ) ) ? wp_unslash( $_POST['modes'] ) : array();
		// phpcs:enable

		$modes = array();
		if ( is_array( $raw_modes ) ) {
			foreach ( $raw_modes as $family => $mode ) {
				$modes[ sanitize_key( (string) $family ) ] = sanitize_key( (string) $mode );
			}
		}

		$input = array(
			'modes'               => $modes,
			'watched_roles'       => isset( $_POST['watched_roles'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['watched_roles'] ) ) : '',
			'watch_app_passwords' => ! empty( $_POST['watch_app_passwords'] ),
			'paranoid_mode'       => ! empty( $_POST['paranoid_mode'] ),
			'watched_options'     => isset( $_POST['watched_options'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['watched_options'] ) ) : '',
			'retention_days'      => isset( $_POST['retention_days'] ) ? (int) $_POST['retention_days'] : 7,
			'pro_license_key'     => isset( $_POST['pro_license_key'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['pro_license_key'] ) ) : '',
			'digest_enabled'      => ! empty( $_POST['digest_enabled'] ),
			'digest_email'        => isset( $_POST['digest_email'] ) ? sanitize_email( wp_unslash( (string) $_POST['digest_email'] ) ) : '',
			'approver_roles'      => isset( $_POST['approver_roles'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['approver_roles'] ) ) : '',
		);

		$this->settings->update( $input );
		wp_safe_redirect( admin_url( 'admin.php?page=ai-action-guard-settings&aag_done=saved' ) );
		exit;
	}
}
