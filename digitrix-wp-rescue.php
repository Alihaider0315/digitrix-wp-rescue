<?php
/**
 * Plugin Name:       WP Rescue — Critical Error Log & Site Health Guard — Digitrix
 * Plugin URI:        https://digitrix.net
 * Description:       Logs WordPress fatal ("critical") errors in plain language, shows which plugin or theme caused them, and gives you a simple site health checklist.
 * Version:           1.0.0
 * Author:            Digitrix
 * Author URI:        https://digitrix.net
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       digitrix-wp-rescue
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package DigitrixWpRescue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DWR_VERSION', '1.0.0' );
define( 'DWR_PLUGIN_FILE', __FILE__ );
define( 'DWR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DWR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once DWR_PLUGIN_DIR . 'includes/class-dwr-logger.php';
require_once DWR_PLUGIN_DIR . 'includes/class-dwr-health.php';
require_once DWR_PLUGIN_DIR . 'includes/class-dwr-admin.php';

/**
 * Load the plugin text domain for translations.
 *
 * @return void
 */
function dwr_load_textdomain() {
	load_plugin_textdomain( 'digitrix-wp-rescue', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'dwr_load_textdomain', 1 );

/**
 * Bootstrap the plugin.
 *
 * The logger is registered as early as possible so its shutdown handler
 * is in place before most other plugin code runs.
 *
 * @return void
 */
function dwr_bootstrap() {
	DWR_Logger::instance();
	DWR_Admin::instance();
}
add_action( 'plugins_loaded', 'dwr_bootstrap', 5 );

/**
 * Activation hook: set default settings.
 *
 * @return void
 */
function dwr_activate() {
	if ( false === get_option( 'dwr_settings', false ) ) {
		add_option(
			'dwr_settings',
			array(
				'logging_enabled' => 1,
			)
		);
	}
	if ( false === get_option( 'dwr_error_log', false ) ) {
		add_option( 'dwr_error_log', array(), '', false );
	}
}
register_activation_hook( __FILE__, 'dwr_activate' );
