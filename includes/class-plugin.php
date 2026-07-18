<?php
/**
 * Main plugin bootstrap.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Singleton entry point.
 */
final class Plugin {

	/**
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * @var Settings
	 */
	public $settings;

	/**
	 * @var Detector
	 */
	public $detector;

	/**
	 * @var Queue
	 */
	public $queue;

	/**
	 * @var Audit
	 */
	public $audit;

	/**
	 * @var Interceptor
	 */
	public $interceptor;

	/**
	 * @var Approver
	 */
	public $approver;

	/**
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	/**
	 * Wire components.
	 */
	public function init(): void {
		load_plugin_textdomain( 'ai-action-guard', false, dirname( plugin_basename( AAG_PLUGIN_FILE ) ) . '/languages' );

		if ( version_compare( (string) get_option( 'aag_db_version', '0' ), AAG_DB_VERSION, '<' ) ) {
			Activator::ensure_ai_role();
			update_option( 'aag_db_version', AAG_DB_VERSION );
		}

		$this->settings    = new Settings();
		$this->detector    = new Detector( $this->settings );
		$this->queue       = new Queue();
		$this->audit       = new Audit( $this->settings );
		$this->approver    = new Approver( $this->queue, $this->audit );
		$this->interceptor = new Interceptor( $this->settings, $this->detector, $this->queue, $this->audit );

		$this->interceptor->hooks();

		$rest = new Rest( $this->queue, $this->approver, $this->audit, $this->settings );
		add_action( 'rest_api_init', array( $rest, 'register_routes' ) );

		$digest = new Digest( $this->settings, $this->queue );
		$digest->hooks();

		$export = new Export( $this->settings, $this->audit );
		add_action( 'admin_post_aag_export_audit', array( $export, 'handle' ) );

		if ( is_admin() ) {
			$admin = new Admin\Admin( $this->settings, $this->queue, $this->audit, $this->approver );
			$admin->hooks();

			$onboarding = new Onboarding( $this->settings );
			$onboarding->hooks();

			add_action( 'admin_notices', array( Notices::class, 'render_flash' ) );
		}

		add_action( 'aag_daily_cleanup', array( $this->audit, 'cleanup_expired' ) );
		if ( ! wp_next_scheduled( 'aag_daily_cleanup' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'aag_daily_cleanup' );
		}
	}
}
