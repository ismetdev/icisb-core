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

foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'icisb_programme'" ) as $icisb_id ) {
	wp_delete_post( (int) $icisb_id, true );
}

// Taxonomies are not registered during uninstall.
foreach ( array( 'icisb_prog_cat', 'icisb_prog_type' ) as $icisb_taxonomy ) {
	register_taxonomy( $icisb_taxonomy, 'icisb_programme' );

	foreach ( get_terms( array( 'taxonomy' => $icisb_taxonomy, 'hide_empty' => false, 'fields' => 'ids' ) ) as $icisb_term ) {
		wp_delete_term( $icisb_term, $icisb_taxonomy );
	}
}
*/
