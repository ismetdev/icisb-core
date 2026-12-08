<?php
/**
 * ICISB Core uninstall handler.
 *
 * Runs only when the plugin is deleted. All data is preserved by default.
 * To remove data on delete, uncomment the block below.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/*
global $wpdb;

$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'icisb_error_log' ) );
delete_option( 'icisb_core_version' );
delete_option( 'icisb_settings' );
*/
