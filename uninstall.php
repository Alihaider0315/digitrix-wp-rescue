<?php
/**
 * Uninstall cleanup for Digitrix Site Rescue.
 *
 * @package DigitrixWpRescue
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'dwr_settings' );
delete_option( 'dwr_error_log' );
