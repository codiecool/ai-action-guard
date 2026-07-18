<?php
/**
 * Plugin settings (Allow / Ask first / Block).
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and writes aag_settings option.
 */
final class Settings {

	public const OPTION_KEY = 'aag_settings';

	/**
	 * Default configuration.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'modes'              => array(
				'draft'    => 'allow',
				'publish'  => 'ask',
				'delete'   => 'ask',
				'settings' => 'ask',
				'roles'    => 'ask',
			),
			'watched_roles'      => array( 'aag_ai_agent', 'editor' ),
			'watch_app_passwords'=> true,
			'paranoid_mode'      => false,
			'watched_options'    => array(
				'blogname',
				'blogdescription',
				'siteurl',
				'home',
				'admin_email',
				'permalink_structure',
				'users_can_register',
				'default_role',
			),
			'retention_days'      => 7,
			'pro_license_key'     => '',
			'digest_enabled'      => false,
			'digest_email'        => '',
			'approver_roles'      => array(),
			'onboarding_dismissed'=> false,
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function all(): array {
		$stored = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_replace_recursive( self::defaults(), $stored );
	}

	/**
	 * @param string $key Settings key.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public function get( string $key, $default = null ) {
		$all = $this->all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Mode for an action family: allow|ask|block.
	 *
	 * @param string $family draft|publish|delete|settings|roles.
	 */
	public function mode_for( string $family ): string {
		$modes = $this->get( 'modes', array() );
		$mode  = isset( $modes[ $family ] ) ? (string) $modes[ $family ] : 'ask';
		return in_array( $mode, array( 'allow', 'ask', 'block' ), true ) ? $mode : 'ask';
	}

	/**
	 * Persist settings (sanitized).
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return array<string, mixed>
	 */
	public function update( array $input ): array {
		$current = $this->all();
		$out     = $current;

		if ( isset( $input['modes'] ) && is_array( $input['modes'] ) ) {
			foreach ( array( 'draft', 'publish', 'delete', 'settings', 'roles' ) as $family ) {
				if ( isset( $input['modes'][ $family ] ) && in_array( $input['modes'][ $family ], array( 'allow', 'ask', 'block' ), true ) ) {
					$out['modes'][ $family ] = $input['modes'][ $family ];
				}
			}
		}

		if ( isset( $input['watched_roles'] ) ) {
			$roles = is_array( $input['watched_roles'] ) ? $input['watched_roles'] : preg_split( '/[\s,]+/', (string) $input['watched_roles'] );
			$out['watched_roles'] = array_values( array_filter( array_map( 'sanitize_key', (array) $roles ) ) );
		}

		if ( array_key_exists( 'watch_app_passwords', $input ) ) {
			$out['watch_app_passwords'] = ! empty( $input['watch_app_passwords'] );
		}
		if ( array_key_exists( 'paranoid_mode', $input ) ) {
			$out['paranoid_mode'] = ! empty( $input['paranoid_mode'] );
		}

		if ( isset( $input['watched_options'] ) ) {
			$opts = is_array( $input['watched_options'] ) ? $input['watched_options'] : preg_split( '/[\s,]+/', (string) $input['watched_options'] );
			$out['watched_options'] = array_values( array_filter( array_map( 'sanitize_key', (array) $opts ) ) );
		}

		if ( isset( $input['retention_days'] ) ) {
			$days = (int) $input['retention_days'];
			if ( ! $this->is_pro() ) {
				$days = min( 7, max( 1, $days ) );
			} else {
				$days = min( 365, max( 1, $days ) );
			}
			$out['retention_days'] = $days;
		}

		if ( isset( $input['pro_license_key'] ) ) {
			$out['pro_license_key'] = sanitize_text_field( (string) $input['pro_license_key'] );
		}

		if ( array_key_exists( 'digest_enabled', $input ) ) {
			$out['digest_enabled'] = ! empty( $input['digest_enabled'] );
		}
		if ( isset( $input['digest_email'] ) ) {
			$out['digest_email'] = sanitize_email( (string) $input['digest_email'] );
		}

		if ( isset( $input['approver_roles'] ) ) {
			$roles = is_array( $input['approver_roles'] ) ? $input['approver_roles'] : preg_split( '/[\s,]+/', (string) $input['approver_roles'] );
			$out['approver_roles'] = array_values( array_filter( array_map( 'sanitize_key', (array) $roles ) ) );
		}

		if ( array_key_exists( 'onboarding_dismissed', $input ) ) {
			$out['onboarding_dismissed'] = ! empty( $input['onboarding_dismissed'] );
		}

		update_option( self::OPTION_KEY, $out, false );

		if ( $this->is_pro() ) {
			Caps::sync_approver_roles( (array) $out['approver_roles'] );
		} else {
			Caps::sync_approver_roles( array() );
		}

		return $out;
	}

	/**
	 * Pro stub: non-empty license key unlocks Pro flags in MVP.
	 */
	public function is_pro(): bool {
		$key = (string) $this->get( 'pro_license_key', '' );
		/**
		 * Filter whether Pro features are active.
		 *
		 * @param bool $is_pro Whether Pro is unlocked.
		 */
		return (bool) apply_filters( 'ai_action_guard_is_pro', '' !== trim( $key ) );
	}
}
