<?php
/**
 * Fatal error logger for Digitrix Site Rescue.
 *
 * @package DigitrixWpRescue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Captures PHP fatal errors at shutdown and stores a short, capped log.
 *
 * Only the last 50 entries are kept, in a non-autoloaded option, so the
 * log never grows without limit. Logging can be disabled in settings.
 */
class DWR_Logger {

	/**
	 * Singleton instance.
	 *
	 * @var DWR_Logger|null
	 */
	private static $instance = null;

	/**
	 * Option key for the error log.
	 *
	 * @var string
	 */
	const LOG_OPTION = 'dwr_error_log';

	/**
	 * Option key for settings.
	 *
	 * @var string
	 */
	const SETTINGS_OPTION = 'dwr_settings';

	/**
	 * Maximum entries kept.
	 *
	 * @var int
	 */
	const MAX_ENTRIES = 50;

	/**
	 * Get the singleton instance.
	 *
	 * @return DWR_Logger
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor: register the shutdown handler.
	 */
	private function __construct() {
		register_shutdown_function( array( $this, 'handle_shutdown' ) );
	}

	/**
	 * Whether error logging is enabled.
	 *
	 * @return bool
	 */
	public static function is_logging_enabled() {
		$settings = get_option( self::SETTINGS_OPTION, array() );
		if ( ! is_array( $settings ) || ! isset( $settings['logging_enabled'] ) ) {
			return true;
		}
		return 1 === (int) $settings['logging_enabled'];
	}

	/**
	 * Get all stored log entries, newest first.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_entries() {
		$entries = get_option( self::LOG_OPTION, array() );
		if ( ! is_array( $entries ) ) {
			return array();
		}
		return array_values( $entries );
	}

	/**
	 * Clear the whole log.
	 *
	 * @return bool
	 */
	public static function clear_log() {
		return update_option( self::LOG_OPTION, array(), false );
	}

	/**
	 * Shutdown handler: if a fatal error occurred, record it.
	 *
	 * Runs during shutdown, so it must be defensive: no throwing, no
	 * reliance on code that may itself be in a broken state.
	 *
	 * @return void
	 */
	public function handle_shutdown() {
		$error = error_get_last();
		if ( null === $error || ! isset( $error['type'] ) ) {
			return;
		}

		$fatal_types = array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR );
		if ( ! in_array( (int) $error['type'], $fatal_types, true ) ) {
			return;
		}

		// Respect the setting without risking a second failure: wrap the
		// option read so a broken database layer simply skips logging.
		try {
			if ( ! self::is_logging_enabled() ) {
				return;
			}

			$file   = isset( $error['file'] ) ? (string) $error['file'] : '';
			$entry  = array(
				'time'    => time(),
				'type'    => (int) $error['type'],
				'message' => isset( $error['message'] ) ? (string) $error['message'] : '',
				'file'    => $file,
				'line'    => isset( $error['line'] ) ? (int) $error['line'] : 0,
				'source'  => self::identify_source( $file ),
			);

			$entries   = self::get_entries();
			$entries[] = $entry;
			if ( count( $entries ) > self::MAX_ENTRIES ) {
				$entries = array_slice( $entries, -self::MAX_ENTRIES );
			}

			update_option( self::LOG_OPTION, $entries, false );
		} catch ( Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Logging must never break shutdown.
			// Intentionally silent: a logger must never make a fatal worse.
			return;
		}
	}

	/**
	 * Identify whether an error file belongs to a plugin, theme, mu-plugin
	 * or WordPress core, in plain language.
	 *
	 * @param string $file Absolute file path from the error.
	 * @return string Human readable source, e.g. "Plugin: akismet".
	 */
	public static function identify_source( $file ) {
		if ( '' === $file ) {
			return __( 'Unknown source', 'digitrix-site-rescue' );
		}

		$normalised = wp_normalize_path( $file );

		$plugins_dir = wp_normalize_path( WP_PLUGIN_DIR ) . '/';
		if ( 0 === strpos( $normalised, $plugins_dir ) ) {
			$rest = substr( $normalised, strlen( $plugins_dir ) );
			$slug = strtok( $rest, '/' );
			/* translators: %s: plugin folder name. */
			return sprintf( __( 'Plugin: %s', 'digitrix-site-rescue' ), $slug ? $slug : __( 'unknown plugin', 'digitrix-site-rescue' ) );
		}

		$mu_dir = wp_normalize_path( WPMU_PLUGIN_DIR ) . '/';
		if ( 0 === strpos( $normalised, $mu_dir ) ) {
			$rest = substr( $normalised, strlen( $mu_dir ) );
			$slug = strtok( $rest, '/' );
			/* translators: %s: must-use plugin file or folder name. */
			return sprintf( __( 'Must-use plugin: %s', 'digitrix-site-rescue' ), $slug ? $slug : __( 'unknown', 'digitrix-site-rescue' ) );
		}

		$content_dir = wp_normalize_path( WP_CONTENT_DIR ) . '/themes/';
		if ( 0 === strpos( $normalised, $content_dir ) ) {
			$rest = substr( $normalised, strlen( $content_dir ) );
			$slug = strtok( $rest, '/' );
			/* translators: %s: theme folder name. */
			return sprintf( __( 'Theme: %s', 'digitrix-site-rescue' ), $slug ? $slug : __( 'unknown theme', 'digitrix-site-rescue' ) );
		}

		if ( false !== strpos( $normalised, '/wp-admin/' ) || false !== strpos( $normalised, '/wp-includes/' ) ) {
			return __( 'WordPress core', 'digitrix-site-rescue' );
		}

		return __( 'Other file (not a plugin or theme)', 'digitrix-site-rescue' );
	}

	/**
	 * Plain-language label for a PHP error type constant.
	 *
	 * @param int $type PHP error type constant.
	 * @return string
	 */
	public static function error_type_label( $type ) {
		switch ( (int) $type ) {
			case E_ERROR:
				return __( 'Fatal error (E_ERROR)', 'digitrix-site-rescue' );
			case E_PARSE:
				return __( 'Parse error — usually a code syntax mistake (E_PARSE)', 'digitrix-site-rescue' );
			case E_CORE_ERROR:
				return __( 'PHP core error (E_CORE_ERROR)', 'digitrix-site-rescue' );
			case E_COMPILE_ERROR:
				return __( 'Compile error (E_COMPILE_ERROR)', 'digitrix-site-rescue' );
			case E_USER_ERROR:
				return __( 'User-triggered fatal error (E_USER_ERROR)', 'digitrix-site-rescue' );
			default:
				return __( 'Fatal error', 'digitrix-site-rescue' );
		}
	}
}
