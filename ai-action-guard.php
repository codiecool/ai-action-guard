<?php
/**
 * Plugin Name:       AI Action Guard
 * Plugin URI:        https://github.com/ai-action-guard/ai-action-guard
 * Description:       Human-approval queue, audit log, and undo for AI/MCP agent writes on WordPress.
 * Version:           0.2.2
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            AI Action Guard
 * Author URI:        https://github.com/ai-action-guard/ai-action-guard
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ai-action-guard
 * Domain Path:       /languages
 *
 * @package AIActionGuard
 */

defined( 'ABSPATH' ) || exit;

define( 'AAG_VERSION', '0.2.2' );
define( 'AAG_PLUGIN_FILE', __FILE__ );
define( 'AAG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AAG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AAG_DB_VERSION', '1.2.0' );

require_once AAG_PLUGIN_DIR . 'includes/class-autoloader.php';
AIActionGuard\Autoloader::register();

register_activation_hook( __FILE__, array( 'AIActionGuard\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'AIActionGuard\\Deactivator', 'deactivate' ) );

/**
 * Bootstrap the plugin.
 */
function ai_action_guard_init(): void {
	$plugin = AIActionGuard\Plugin::instance();
	$plugin->init();
}
add_action( 'plugins_loaded', 'ai_action_guard_init' );
