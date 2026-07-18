<?php
/**
 * Approve / reject / undo pending and audited actions.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Applies queued payloads with interceptor bypass.
 */
final class Approver {

	/**
	 * @var Queue
	 */
	private $queue;

	/**
	 * @var Audit
	 */
	private $audit;

	public function __construct( Queue $queue, Audit $audit ) {
		$this->queue = $queue;
		$this->audit = $audit;
	}

	/**
	 * Approve a pending queue item.
	 *
	 * @return true|\WP_Error
	 */
	public function approve( int $id, int $decided_by ) {
		$row = $this->queue->get( $id );
		if ( ! $row || 'pending' !== $row->status ) {
			return new \WP_Error( 'aag_not_found', __( 'Pending action not found.', 'ai-action-guard' ) );
		}

		$decoded = $this->queue->decode( $row );
		$payload = is_array( $decoded['payload'] ) ? $decoded['payload'] : array();

		Detector::set_bypass( true );
		$result = $this->apply_action( (string) $row->action_type, $payload, $decoded['before_state'] );
		Detector::set_bypass( false );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$this->queue->mark_decided( $id, 'approved', $decided_by );

		$this->audit->log(
			array(
				'queue_id'      => $id,
				'action_type'   => $row->action_type,
				'object_type'   => $row->object_type,
				'object_id'     => $row->object_id,
				'actor_user_id' => $row->actor_user_id,
				'actor_label'   => $row->actor_label,
				'title'         => $row->title,
				'before_state'  => $decoded['before_state'],
				'after_state'   => $result['after_state'] ?? null,
				'undo_payload'  => $result['undo_payload'] ?? $decoded['before_state'],
				'can_undo'      => ! empty( $result['can_undo'] ),
			)
		);

		return true;
	}

	/**
	 * Reject a pending item without applying.
	 *
	 * @return true|\WP_Error
	 */
	public function reject( int $id, int $decided_by ) {
		$row = $this->queue->get( $id );
		if ( ! $row || 'pending' !== $row->status ) {
			return new \WP_Error( 'aag_not_found', __( 'Pending action not found.', 'ai-action-guard' ) );
		}
		$this->queue->mark_decided( $id, 'rejected', $decided_by );
		return true;
	}

	/**
	 * Undo an audit entry.
	 *
	 * @return true|\WP_Error
	 */
	public function undo( int $audit_id ) {
		$row = $this->audit->get( $audit_id );
		if ( ! $row || ! $row->can_undo || $row->undone ) {
			return new \WP_Error( 'aag_cannot_undo', __( 'This action cannot be undone.', 'ai-action-guard' ) );
		}

		$undo = $row->undo_payload ? json_decode( (string) $row->undo_payload, true ) : null;
		if ( ! is_array( $undo ) ) {
			return new \WP_Error( 'aag_cannot_undo', __( 'Missing undo payload.', 'ai-action-guard' ) );
		}

		Detector::set_bypass( true );
		$error = $this->apply_undo( (string) $row->action_type, $undo, (int) $row->object_id );
		Detector::set_bypass( false );

		if ( is_wp_error( $error ) ) {
			return $error;
		}

		$this->audit->mark_undone( $audit_id );
		return true;
	}

	/**
	 * @param array<string, mixed> $payload Payload.
	 * @param mixed                $before  Before state.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function apply_action( string $action_type, array $payload, $before ) {
		switch ( $action_type ) {
			case 'post_publish':
			case 'post_publish_blocked':
			case 'post_update_blocked':
				$post_data = isset( $payload['post_data'] ) && is_array( $payload['post_data'] ) ? $payload['post_data'] : array();
				$post_id   = isset( $payload['postarr']['ID'] ) ? (int) $payload['postarr']['ID'] : 0;
				if ( $post_id ) {
					$post_data['ID'] = $post_id;
				}
				$new_id = wp_insert_post( $post_data, true );
				if ( is_wp_error( $new_id ) ) {
					return $new_id;
				}
				return array(
					'after_state'  => get_post( $new_id, ARRAY_A ),
					'undo_payload' => is_array( $before ) ? $before : array( 'ID' => $new_id, 'post_status' => 'draft' ),
					'can_undo'     => true,
				);

			case 'post_trash':
				$post_id = (int) ( $payload['post_id'] ?? 0 );
				wp_trash_post( $post_id );
				return array(
					'after_state'  => get_post( $post_id, ARRAY_A ),
					'undo_payload' => array( 'action' => 'untrash', 'post_id' => $post_id ),
					'can_undo'     => true,
				);

			case 'post_delete':
			case 'media_delete':
				$post_id = (int) ( $payload['post_id'] ?? 0 );
				$force   = ! empty( $payload['force_delete'] );
				wp_delete_post( $post_id, $force );
				return array(
					'after_state'  => null,
					'undo_payload' => $before,
					'can_undo'     => false, // Permanent delete: no safe undo without full restore.
				);

			case 'option_update':
				$option = sanitize_key( (string) ( $payload['option'] ?? '' ) );
				$value  = $payload['value'] ?? null;
				update_option( $option, $value );
				return array(
					'after_state'  => array( 'option' => $option, 'value' => $value ),
					'undo_payload' => is_array( $before ) ? $before : array(),
					'can_undo'     => true,
				);

			case 'user_role_change':
				$user_id = (int) ( $payload['user_id'] ?? 0 );
				$role    = sanitize_key( (string) ( $payload['role'] ?? '' ) );
				$user    = new \WP_User( $user_id );
				$user->set_role( $role );
				return array(
					'after_state'  => array( 'user_id' => $user_id, 'role' => $role ),
					'undo_payload' => is_array( $before ) ? $before : array(),
					'can_undo'     => true,
				);
		}

		return new \WP_Error( 'aag_unknown', __( 'Unknown action type.', 'ai-action-guard' ) );
	}

	/**
	 * @param array<string, mixed> $undo Undo payload.
	 * @return true|\WP_Error
	 */
	private function apply_undo( string $action_type, array $undo, int $object_id ) {
		switch ( $action_type ) {
			case 'post_publish':
			case 'post_publish_blocked':
			case 'post_update_blocked':
				if ( isset( $undo['ID'] ) ) {
					wp_insert_post( $undo, true );
				} elseif ( $object_id ) {
					wp_update_post(
						array(
							'ID'          => $object_id,
							'post_status' => 'draft',
						)
					);
				}
				return true;

			case 'post_trash':
				if ( isset( $undo['post_id'] ) ) {
					wp_untrash_post( (int) $undo['post_id'] );
				}
				return true;

			case 'option_update':
				if ( isset( $undo['option'] ) ) {
					update_option( (string) $undo['option'], $undo['value'] ?? null );
				}
				return true;

			case 'user_role_change':
				$user_id = (int) ( $undo['user_id'] ?? $object_id );
				$roles   = isset( $undo['roles'] ) && is_array( $undo['roles'] ) ? $undo['roles'] : array();
				$user    = new \WP_User( $user_id );
				if ( ! empty( $roles ) ) {
					$user->set_role( (string) $roles[0] );
					foreach ( array_slice( $roles, 1 ) as $extra ) {
						$user->add_role( (string) $extra );
					}
				}
				return true;
		}

		return new \WP_Error( 'aag_cannot_undo', __( 'Undo not supported for this action.', 'ai-action-guard' ) );
	}
}
