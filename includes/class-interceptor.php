<?php
/**
 * Intercept sensitive writes and enqueue when mode is ask/block.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Hooks into post, media, options, and role changes.
 */
final class Interceptor {

	/**
	 * @var Settings
	 */
	private $settings;

	/**
	 * @var Detector
	 */
	private $detector;

	/**
	 * @var Queue
	 */
	private $queue;

	/**
	 * @var Audit
	 */
	private $audit;

	/**
	 * Prevent re-entry.
	 *
	 * @var bool
	 */
	private $reentry = false;

	public function __construct( Settings $settings, Detector $detector, Queue $queue, Audit $audit ) {
		$this->settings = $settings;
		$this->detector = $detector;
		$this->queue    = $queue;
		$this->audit    = $audit;
	}

	/**
	 * Register WP hooks.
	 */
	public function hooks(): void {
		add_filter( 'wp_insert_post_data', array( $this, 'filter_insert_post_data' ), 5, 2 );
		add_action( 'before_delete_post', array( $this, 'on_before_delete_post' ), 5, 2 );
		add_action( 'wp_trash_post', array( $this, 'on_trash_post' ), 5 );
		add_filter( 'pre_delete_attachment', array( $this, 'filter_pre_delete_attachment' ), 5, 3 );
		add_filter( 'pre_update_option', array( $this, 'filter_pre_update_option' ), 5, 3 );
		add_action( 'set_user_role', array( $this, 'on_set_user_role' ), 5, 3 );
	}

	/**
	 * Hold publish transitions for watched actors.
	 *
	 * @param array<string, mixed> $data    Sanitized post data.
	 * @param array<string, mixed> $postarr Raw post array.
	 * @return array<string, mixed>
	 */
	public function filter_insert_post_data( array $data, array $postarr ): array {
		if ( $this->reentry || Detector::is_bypassed() ) {
			return $data;
		}

		$actor = $this->detector->current_actor();
		if ( ! $actor['watched'] ) {
			return $data;
		}

		$status     = isset( $data['post_status'] ) ? (string) $data['post_status'] : 'draft';
		$is_publish = in_array( $status, array( 'publish', 'future', 'private' ), true );
		$family     = $is_publish ? 'publish' : 'draft';
		$mode       = $this->settings->mode_for( $family );

		if ( 'allow' === $mode ) {
			return $data;
		}

		$post_id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
		$before  = $post_id ? get_post( $post_id, ARRAY_A ) : null;
		$title   = isset( $data['post_title'] ) ? (string) $data['post_title'] : __( '(no title)', 'ai-action-guard' );

		$payload = array(
			'post_data' => $data,
			'postarr'   => array(
				'ID'          => $post_id,
				'post_type'   => $data['post_type'] ?? 'post',
				'post_status' => $status,
			),
		);

		if ( 'block' === $mode ) {
			$this->queue->enqueue(
				array(
					'action_type'      => $is_publish ? 'post_publish_blocked' : 'post_update_blocked',
					'object_type'      => 'post',
					'object_id'        => $post_id,
					'actor_user_id'    => $actor['user_id'],
					'actor_label'      => $actor['label'],
					'detection_reason' => $actor['reason'],
					'title'            => sprintf(
						/* translators: %s: post title */
						__( 'Blocked: %s', 'ai-action-guard' ),
						$title
					),
					'payload'          => $payload,
					'before_state'     => $before,
				)
			);

			// Force draft so the write does not publish.
			$data['post_status'] = 'draft';
			return $data;
		}

		// ask: stash intended publish as pending + keep as draft until approved.
		if ( $is_publish ) {
			$this->queue->enqueue(
				array(
					'action_type'      => 'post_publish',
					'object_type'      => 'post',
					'object_id'        => $post_id,
					'actor_user_id'    => $actor['user_id'],
					'actor_label'      => $actor['label'],
					'detection_reason' => $actor['reason'],
					'title'            => sprintf(
						/* translators: %s: post title */
						__( 'Publish request: %s', 'ai-action-guard' ),
						$title
					),
					'payload'          => $payload,
					'before_state'     => $before,
				)
			);
			$data['post_status'] = 'draft';
		}

		return $data;
	}

	/**
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 */
	public function on_before_delete_post( int $post_id, $post = null ): void {
		$this->handle_delete_like( $post_id, 'post_delete', __( 'Delete request', 'ai-action-guard' ) );
	}

	/**
	 * @param int $post_id Post ID.
	 */
	public function on_trash_post( int $post_id ): void {
		$this->handle_delete_like( $post_id, 'post_trash', __( 'Trash request', 'ai-action-guard' ) );
	}

	/**
	 * Shared delete/trash interception.
	 */
	private function handle_delete_like( int $post_id, string $action_type, string $label ): void {
		if ( $this->reentry || Detector::is_bypassed() ) {
			return;
		}

		$actor = $this->detector->current_actor();
		if ( ! $actor['watched'] ) {
			return;
		}

		$mode = $this->settings->mode_for( 'delete' );
		if ( 'allow' === $mode ) {
			return;
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			return;
		}

		$this->queue->enqueue(
			array(
				'action_type'      => $action_type,
				'object_type'      => 'post',
				'object_id'        => $post_id,
				'actor_user_id'    => $actor['user_id'],
				'actor_label'      => $actor['label'],
				'detection_reason' => $actor['reason'],
				'title'            => $label . ': ' . $post->post_title,
				'payload'          => array(
					'post_id'     => $post_id,
					'post_status' => $post->post_status,
					'action'      => $action_type,
				),
				'before_state'     => get_post( $post_id, ARRAY_A ),
			)
		);

		if ( 'ask' === $mode || 'block' === $mode ) {
			// Stop deletion by short-circuiting via die/wp_die is too harsh; restore from trash after.
			// For trash: wp_trash_post already running — we schedule untrash.
			if ( 'post_trash' === $action_type && 'ask' === $mode ) {
				add_action(
					'shutdown',
					static function () use ( $post_id ) {
						Detector::set_bypass( true );
						wp_untrash_post( $post_id );
						Detector::set_bypass( false );
					},
					1
				);
			}
			if ( 'post_delete' === $action_type ) {
				// Soft-block: stop deletion (exit) and redirect with admin notice — no wp_die error page.
				Notices::hold_delete_and_redirect( $post_id );
			}
			if ( 'block' === $mode && 'post_trash' === $action_type ) {
				add_action(
					'shutdown',
					static function () use ( $post_id ) {
						Detector::set_bypass( true );
						wp_untrash_post( $post_id );
						Detector::set_bypass( false );
					},
					1
				);
			}
		}
	}

	/**
	 * @param mixed    $delete       Null to continue, non-null to short-circuit.
	 * @param \WP_Post $post         Attachment.
	 * @param bool     $force_delete Force.
	 * @return mixed
	 */
	public function filter_pre_delete_attachment( $delete, $post, bool $force_delete ) {
		if ( $this->reentry || Detector::is_bypassed() || null !== $delete ) {
			return $delete;
		}

		$actor = $this->detector->current_actor();
		if ( ! $actor['watched'] ) {
			return $delete;
		}

		$mode = $this->settings->mode_for( 'delete' );
		if ( 'allow' === $mode ) {
			return $delete;
		}

		$this->queue->enqueue(
			array(
				'action_type'      => 'media_delete',
				'object_type'      => 'attachment',
				'object_id'        => (int) $post->ID,
				'actor_user_id'    => $actor['user_id'],
				'actor_label'      => $actor['label'],
				'detection_reason' => $actor['reason'],
				'title'            => __( 'Media delete request: ', 'ai-action-guard' ) . $post->post_title,
				'payload'          => array(
					'post_id'      => (int) $post->ID,
					'force_delete' => $force_delete,
				),
				'before_state'     => get_post( $post->ID, ARRAY_A ),
			)
		);

		return new \WP_Error(
			'aag_pending_approval',
			__( 'Media delete queued for approval by AI Action Guard.', 'ai-action-guard' )
		);
	}

	/**
	 * @param mixed  $value     New value.
	 * @param string $option    Option name.
	 * @param mixed  $old_value Old value.
	 * @return mixed
	 */
	public function filter_pre_update_option( $value, string $option, $old_value ) {
		if ( $this->reentry || Detector::is_bypassed() ) {
			return $value;
		}

		$watched = (array) $this->settings->get( 'watched_options', array() );
		if ( ! in_array( $option, $watched, true ) ) {
			return $value;
		}

		$actor = $this->detector->current_actor();
		if ( ! $actor['watched'] ) {
			return $value;
		}

		$mode = $this->settings->mode_for( 'settings' );
		if ( 'allow' === $mode ) {
			return $value;
		}

		$this->queue->enqueue(
			array(
				'action_type'      => 'option_update',
				'object_type'      => 'option',
				'object_id'        => 0,
				'actor_user_id'    => $actor['user_id'],
				'actor_label'      => $actor['label'],
				'detection_reason' => $actor['reason'],
				'title'            => sprintf(
					/* translators: %s: option name */
					__( 'Settings change: %s', 'ai-action-guard' ),
					$option
				),
				'payload'          => array(
					'option' => $option,
					'value'  => $value,
				),
				'before_state'     => array(
					'option' => $option,
					'value'  => $old_value,
				),
			)
		);

		// Keep old value until approved (ask/block).
		return $old_value;
	}

	/**
	 * @param int    $user_id   User ID.
	 * @param string $role      New role.
	 * @param array  $old_roles Old roles.
	 */
	public function on_set_user_role( int $user_id, string $role, array $old_roles ): void {
		if ( $this->reentry || Detector::is_bypassed() ) {
			return;
		}

		$actor = $this->detector->current_actor();
		if ( ! $actor['watched'] ) {
			return;
		}

		$mode = $this->settings->mode_for( 'roles' );
		if ( 'allow' === $mode ) {
			return;
		}

		$this->queue->enqueue(
			array(
				'action_type'      => 'user_role_change',
				'object_type'      => 'user',
				'object_id'        => $user_id,
				'actor_user_id'    => $actor['user_id'],
				'actor_label'      => $actor['label'],
				'detection_reason' => $actor['reason'],
				'title'            => sprintf(
					/* translators: 1: user id, 2: role */
					__( 'Role change for user #%1$d → %2$s', 'ai-action-guard' ),
					$user_id,
					$role
				),
				'payload'          => array(
					'user_id' => $user_id,
					'role'    => $role,
				),
				'before_state'     => array(
					'user_id' => $user_id,
					'roles'   => $old_roles,
				),
			)
		);

		if ( 'ask' === $mode || 'block' === $mode ) {
			// Revert role change until approved.
			$this->reentry = true;
			Detector::set_bypass( true );
			$user = new \WP_User( $user_id );
			foreach ( $old_roles as $old ) {
				$user->add_role( $old );
			}
			$user->remove_role( $role );
			Detector::set_bypass( false );
			$this->reentry = false;
		}
	}
}
