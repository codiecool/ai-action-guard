<?php
/**
 * Capability checks (free admins + Pro approvers).
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Who can review the queue.
 */
final class Caps {

	public const REVIEW = 'aag_review_actions';

	/**
	 * Whether current user can manage queue / audit / settings (settings still admin-only).
	 */
	public static function can_review(): bool {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		$settings = Plugin::instance()->settings;
		if ( $settings && $settings->is_pro() && current_user_can( self::REVIEW ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Settings remain admin-only.
	 */
	public static function can_manage_settings(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Grant review cap to listed roles (Pro).
	 *
	 * @param list<string> $roles Role slugs.
	 */
	public static function sync_approver_roles( array $roles ): void {
		$all_roles = wp_roles();
		foreach ( $all_roles->roles as $slug => $_info ) {
			$role = get_role( $slug );
			if ( ! $role ) {
				continue;
			}
			if ( in_array( $slug, $roles, true ) ) {
				$role->add_cap( self::REVIEW );
			} else {
				$role->remove_cap( self::REVIEW );
			}
		}
	}
}
