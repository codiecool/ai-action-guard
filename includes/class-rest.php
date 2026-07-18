<?php
/**
 * REST API for queue decisions.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Registers /wp-json/ai-action-guard/v1 routes.
 */
final class Rest {

	/**
	 * @var Queue
	 */
	private $queue;

	/**
	 * @var Approver
	 */
	private $approver;

	/**
	 * @var Audit
	 */
	private $audit;

	/**
	 * @var Settings
	 */
	private $settings;

	public function __construct( Queue $queue, Approver $approver, Audit $audit, Settings $settings ) {
		$this->queue    = $queue;
		$this->approver = $approver;
		$this->audit    = $audit;
		$this->settings = $settings;
	}

	/**
	 * Register routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			'ai-action-guard/v1',
			'/queue',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_queue' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		register_rest_route(
			'ai-action-guard/v1',
			'/queue/(?P<id>\d+)/approve',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'approve' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		register_rest_route(
			'ai-action-guard/v1',
			'/queue/(?P<id>\d+)/reject',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'reject' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		register_rest_route(
			'ai-action-guard/v1',
			'/audit/(?P<id>\d+)/undo',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'undo' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);

		register_rest_route(
			'ai-action-guard/v1',
			'/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'can_manage_settings' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'update_settings' ),
					'permission_callback' => array( $this, 'can_manage_settings' ),
				),
			)
		);
	}

	/**
	 * @return bool
	 */
	public function can_manage(): bool {
		return Caps::can_review();
	}

	/**
	 * @return bool
	 */
	public function can_manage_settings(): bool {
		return Caps::can_manage_settings();
	}

	/**
	 * @return \WP_REST_Response
	 */
	public function list_queue( \WP_REST_Request $request ) {
		$items = $this->queue->query(
			array(
				'status' => 'pending',
				'limit'  => 100,
			)
		);
		return rest_ensure_response(
			array(
				'count' => $this->queue->count( 'pending' ),
				'items' => $items,
			)
		);
	}

	/**
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function approve( \WP_REST_Request $request ) {
		$result = $this->approver->approve( (int) $request['id'], get_current_user_id() );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function reject( \WP_REST_Request $request ) {
		$result = $this->approver->reject( (int) $request['id'], get_current_user_id() );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function undo( \WP_REST_Request $request ) {
		$result = $this->approver->undo( (int) $request['id'] );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * @return \WP_REST_Response
	 */
	public function get_settings() {
		return rest_ensure_response(
			array(
				'settings' => $this->settings->all(),
				'is_pro'   => $this->settings->is_pro(),
			)
		);
	}

	/**
	 * @return \WP_REST_Response
	 */
	public function update_settings( \WP_REST_Request $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}
		$updated = $this->settings->update( is_array( $params ) ? $params : array() );
		return rest_ensure_response( array( 'settings' => $updated ) );
	}
}
