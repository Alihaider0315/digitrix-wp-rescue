<?php
/**
 * Plugin Name:       Digitrix Site Rescue — Critical Error Log & Health Guard
 * Plugin URI:        https://digitrix.net/plugins/digitrix-site-rescue/
 * Description:       Logs WordPress fatal errors in plain language, shows the likely source, and gives a simple site health checklist.
 * Version:           1.0.0
 * Author:            Digitrix
 * Author URI:        https://digitrix.net
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       digitrix-site-rescue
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
