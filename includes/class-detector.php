<?php
/**
 * Detect whether the current actor should be governed.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Actor / request detection.
 */
final class Detector {

	/**
	 * @var Settings
	 */
	private $settings;

	/**
	 * Bypass flag while applying approved actions.
	 *
	 * @var bool
	 */
	private static $bypass = false;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Temporarily skip interception (approve/apply path).
	 */
	public static function set_bypass( bool $on ): void {
		self::$bypass = $on;
	}

	public static function is_bypassed(): bool {
		return self::$bypass;
	}

	/**
	 * @return array{watched:bool,reason:string,user_id:int,label:string}
	 */
	public function current_actor(): array {
		$user_id = get_current_user_id();
		$user    = $user_id ? get_userdata( $user_id ) : false;
		$label   = $user ? $user->user_login : __( 'anonymous', 'ai-action-guard' );

		if ( self::$bypass ) {
			return array(
				'watched' => false,
				'reason'  => 'bypass',
				'user_id' => $user_id,
				'label'   => $label,
			);
		}

		if ( $this->settings->get( 'paranoid_mode' ) ) {
			return array(
				'watched' => true,
				'reason'  => 'paranoid',
				'user_id' => $user_id,
				'label'   => $label,
			);
		}

		if ( $this->settings->get( 'watch_app_passwords' ) && $this->is_application_password_request() ) {
			return array(
				'watched' => true,
				'reason'  => 'app_password',
				'user_id' => $user_id,
				'label'   => $label . ' (app password)',
			);
		}

		if ( $user ) {
			$watched_roles = (array) $this->settings->get( 'watched_roles', array() );
			foreach ( (array) $user->roles as $role ) {
				if ( in_array( $role, $watched_roles, true ) ) {
					return array(
						'watched' => true,
						'reason'  => 'role:' . $role,
						'user_id' => $user_id,
						'label'   => $label,
					);
				}
			}
		}

		return array(
			'watched' => false,
			'reason'  => 'human',
			'user_id' => $user_id,
			'label'   => $label,
		);
	}

	/**
	 * Best-effort detection of Application Password auth.
	 */
	private function is_application_password_request(): bool {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			// Application passwords set this via WP core when used.
			if ( ! empty( $GLOBALS['wp_rest_application_password_status'] ) && is_wp_error( $GLOBALS['wp_rest_application_password_status'] ) === false ) {
				// Status object present after successful app-password auth in recent WP.
			}
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared case-insensitively after sanitize.
		$auth = isset( $_SERVER['HTTP_AUTHORIZATION'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_AUTHORIZATION'] ) ) : '';
		if ( '' === $auth && isset( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$auth = sanitize_text_field( wp_unslash( (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) );
		}
		if ( 0 === stripos( $auth, 'basic ' ) ) {
			// Basic auth on REST is typically Application Passwords.
			return true;
		}

		/**
		 * Allow integrations (MCP plugins) to flag the request as agent-driven.
		 *
		 * @param bool $is_agent Whether this request is from an AI agent.
		 */
		return (bool) apply_filters( 'ai_action_guard_is_agent_request', false );
	}
}
