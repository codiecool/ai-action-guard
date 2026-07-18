<?php
/**
 * Simple PSR-4-ish autoloader for the AIActionGuard namespace.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Maps AIActionGuard\Foo_Bar to includes/class-foo-bar.php (and admin/).
 */
final class Autoloader {

	/**
	 * Register spl autoload.
	 */
	public static function register(): void {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * @param string $class Fully-qualified class name.
	 */
	public static function load( string $class ): void {
		if ( 0 !== strpos( $class, __NAMESPACE__ . '\\' ) ) {
			return;
		}

		$relative = substr( $class, strlen( __NAMESPACE__ ) + 1 );
		$relative = str_replace( '\\', '/', $relative );

		// Admin\Queue_List_Table -> admin/class-queue-list-table.php
		$parts = explode( '/', $relative );
		$file  = array_pop( $parts );
		$file  = 'class-' . strtolower( str_replace( '_', '-', $file ) ) . '.php';

		$subdir = '';
		if ( ! empty( $parts ) ) {
			$subdir = strtolower( implode( '/', $parts ) ) . '/';
		}

		$path = AAG_PLUGIN_DIR . 'includes/' . $subdir . $file;

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
}
