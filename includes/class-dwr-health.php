<?php
/**
 * Site health checklist for Digitrix Site Rescue.
 *
 * Every check reports only facts read from the current site — no scores
 * are invented and no external services are called.
 *
 * @package DigitrixWpRescue
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the health and speed information shown on the Digitrix Site Rescue page.
 */
class DWR_Health {

	/**
	 * Run all health checks.
	 *
	 * @return array<int,array{label:string,status:string,detail:string,help:string}>
	 *               status is "pass" or "warn".
	 */
	public static function get_checks() {
		return array(
			self::check_php_version(),
			self::check_wp_version(),
			self::check_memory_limit(),
			self::check_debug_mode(),
			self::check_permalink_structure(),
			self::check_object_cache(),
			self::check_image_sizes(),
		);
	}

	/**
	 * PHP version check.
	 *
	 * @return array{label:string,status:string,detail:string,help:string}
	 */
	private static function check_php_version() {
		$version     = PHP_VERSION;
		$recommended = '8.0';

		return array(
			'label'  => __( 'PHP version', 'digitrix-site-rescue' ),
			'status' => version_compare( $version, $recommended, '>=' ) ? 'pass' : 'warn',
			'detail' => $version,
			'help'   => __( 'WordPress runs faster and more safely on PHP 8.0 or newer. Ask your host to upgrade if you are below that.', 'digitrix-site-rescue' ),
		);
	}

	/**
	 * WordPress version check.
	 *
	 * @return array{label:string,status:string,detail:string,help:string}
	 */
	private static function check_wp_version() {
		global $wp_version;

		$detail  = isset( $wp_version ) ? (string) $wp_version : '';
		$updates = get_site_transient( 'update_core' );
		$has_new = false;

		if ( $updates && isset( $updates->updates ) && is_array( $updates->updates ) ) {
			foreach ( $updates->updates as $update ) {
				if ( isset( $update->response ) && 'upgrade' === $update->response ) {
					$has_new = true;
					break;
				}
			}
		}

		return array(
			'label'  => __( 'WordPress version', 'digitrix-site-rescue' ),
			'status' => $has_new ? 'warn' : 'pass',
			'detail' => $has_new
				? sprintf(
					/* translators: %s: installed WordPress version. */
					__( '%s (an update is available)', 'digitrix-site-rescue' ),
					$detail
				)
				: $detail,
			'help'   => __( 'Keeping WordPress up to date fixes security issues. If an update is listed here, back up first, then update from Dashboard → Updates.', 'digitrix-site-rescue' ),
		);
	}

	/**
	 * Memory limit check.
	 *
	 * @return array{label:string,status:string,detail:string,help:string}
	 */
	private static function check_memory_limit() {
		$limit       = defined( 'WP_MEMORY_LIMIT' ) ? WP_MEMORY_LIMIT : ini_get( 'memory_limit' );
		$limit_bytes = wp_convert_hr_to_bytes( (string) $limit );
		$minimum     = 128 * MB_IN_BYTES;

		return array(
			'label'  => __( 'Memory limit', 'digitrix-site-rescue' ),
			'status' => ( $limit_bytes >= $minimum || -1 === $limit_bytes ) ? 'pass' : 'warn',
			'detail' => (string) $limit,
			'help'   => __( 'Low memory is a common cause of "critical error" crashes. 128M or more is a healthy minimum for most sites.', 'digitrix-site-rescue' ),
		);
	}

	/**
	 * Debug mode check.
	 *
	 * @return array{label:string,status:string,detail:string,help:string}
	 */
	private static function check_debug_mode() {
		$enabled = defined( 'WP_DEBUG' ) && WP_DEBUG;
		$display = defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY;

		return array(
			'label'  => __( 'Debug mode (WP_DEBUG)', 'digitrix-site-rescue' ),
			'status' => ( $enabled && $display ) ? 'warn' : 'pass',
			'detail' => $enabled
				? ( $display
					? __( 'On, and errors are shown to visitors', 'digitrix-site-rescue' )
					: __( 'On, errors hidden from visitors', 'digitrix-site-rescue' ) )
				: __( 'Off', 'digitrix-site-rescue' ),
			'help'   => __( 'Debug mode helps developers find problems, but errors should not be shown to visitors on a live site (WP_DEBUG_DISPLAY should be off).', 'digitrix-site-rescue' ),
		);
	}

	/**
	 * Permalink structure check.
	 *
	 * @return array{label:string,status:string,detail:string,help:string}
	 */
	private static function check_permalink_structure() {
		$structure = (string) get_option( 'permalink_structure', '' );

		return array(
			'label'  => __( 'Permalink structure', 'digitrix-site-rescue' ),
			'status' => '' !== $structure ? 'pass' : 'warn',
			'detail' => '' !== $structure ? $structure : __( 'Plain (?p=123)', 'digitrix-site-rescue' ),
			'help'   => __( 'A readable structure such as /%postname%/ is better for visitors and search engines than plain ?p=123 links.', 'digitrix-site-rescue' ),
		);
	}

	/**
	 * Object cache check.
	 *
	 * @return array{label:string,status:string,detail:string,help:string}
	 */
	private static function check_object_cache() {
		$using = function_exists( 'wp_using_ext_object_cache' ) ? wp_using_ext_object_cache() : false;

		return array(
			'label'  => __( 'Persistent object cache', 'digitrix-site-rescue' ),
			'status' => $using ? 'pass' : 'warn',
			'detail' => $using
				? __( 'In use', 'digitrix-site-rescue' )
				: __( 'Not detected', 'digitrix-site-rescue' ),
			'help'   => __( 'A persistent object cache (such as Redis or Memcached, if your host offers it) can make busy sites noticeably faster. It is optional for small sites.', 'digitrix-site-rescue' ),
		);
	}

	/**
	 * Registered image sizes info.
	 *
	 * @return array{label:string,status:string,detail:string,help:string}
	 */
	private static function check_image_sizes() {
		$sizes = wp_get_registered_image_subsizes();
		$count = is_array( $sizes ) ? count( $sizes ) : 0;

		return array(
			'label'  => __( 'Registered image sizes', 'digitrix-site-rescue' ),
			'status' => 'pass',
			'detail' => sprintf(
				/* translators: %d: number of registered image sizes. */
				__( '%d sizes registered', 'digitrix-site-rescue' ),
				$count
			),
			'help'   => __( 'Every registered size creates an extra copy of each uploaded image. This is information only — many sizes are normal for themes and WooCommerce.', 'digitrix-site-rescue' ),
		);
	}

	/**
	 * Speed quick info: factual counts only, no invented scores.
	 *
	 * @return array<int,array{label:string,detail:string}>
	 */
	public static function get_speed_info() {
		$active_plugins = get_option( 'active_plugins', array() );
		$plugin_count   = is_array( $active_plugins ) ? count( $active_plugins ) : 0;

		if ( is_multisite() ) {
			$network = get_site_option( 'active_sitewide_plugins', array() );
			if ( is_array( $network ) ) {
				$plugin_count += count( $network );
			}
		}

		$theme = wp_get_theme();

		return array(
			array(
				'label'  => __( 'Active plugins', 'digitrix-site-rescue' ),
				'detail' => (string) $plugin_count,
			),
			array(
				'label'  => __( 'Active theme', 'digitrix-site-rescue' ),
				'detail' => $theme ? $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) : __( 'Unknown', 'digitrix-site-rescue' ),
			),
			array(
				'label'  => __( 'Persistent object cache', 'digitrix-site-rescue' ),
				'detail' => ( function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache() )
					? __( 'In use', 'digitrix-site-rescue' )
					: __( 'Not detected', 'digitrix-site-rescue' ),
			),
		);
	}
}
