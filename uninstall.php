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
delete_option( 'icisb_redirects' );

// Update checker: stored check data, scheduled check and error notice.
delete_site_option( 'external_updates-icisb-core' );
wp_clear_scheduled_hook( 'puc_cron_check_updates-icisb-core' );
delete_site_transient( 'puc_manual_check_errors-icisb-core' );

require_once __DIR__ . '/includes/admin/roles.php';

foreach ( icisb_role_definitions() as $icisb_slug => $icisb_definition ) {
	$icisb_role = get_role( $icisb_slug );

	if ( 'administrator' !== $icisb_slug ) {
		remove_role( $icisb_slug );
	} elseif ( $icisb_role ) {
		foreach ( $icisb_definition['caps'] as $icisb_cap ) {
			$icisb_role->remove_cap( $icisb_cap );
		}
	}
}

foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ( 'icisb_programme', 'icisb_partner', 'icisb_entry', 'icisb_consultancy', 'icisb_corporate', 'icisb_person' )" ) as $icisb_id ) {
	wp_delete_post( (int) $icisb_id, true );
}

// Event details on posts. The posts themselves stay.
foreach ( array( 'is_event', 'event_start', 'event_end', 'event_time', 'event_venue', 'event_mode', 'event_register_url' ) as $icisb_key ) {
	delete_post_meta_by_key( '_icisb_' . $icisb_key );
}

delete_post_meta_by_key( '_icisb_approved' );
delete_post_meta_by_key( '_icisb_file_hash' );
delete_post_meta_by_key( '_icisb_sample' );

// Taxonomies are not registered during uninstall.
foreach ( array( 'icisb_prog_cat', 'icisb_prog_type', 'icisb_sector', 'icisb_person_group' ) as $icisb_taxonomy ) {
	register_taxonomy( $icisb_taxonomy, 'icisb_programme' );

	foreach ( get_terms( array( 'taxonomy' => $icisb_taxonomy, 'hide_empty' => false, 'fields' => 'ids' ) ) as $icisb_term ) {
		wp_delete_term( $icisb_term, $icisb_taxonomy );
	}

	delete_option( $icisb_taxonomy . '_children' );
}

// Form results and rate limit counters.
$icisb_names = $wpdb->get_col(
	$wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( '_transient_icisb_' ) . '%' )
);

foreach ( $icisb_names as $icisb_name ) {
	delete_transient( substr( $icisb_name, strlen( '_transient_' ) ) );
}
*/
