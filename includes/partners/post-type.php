<?php
/**
 * Partner post type, sectors and the approval rules.
 *
 * The rules load on every request, so no editing route can skip them.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'icisb_register_partners' );
add_action( 'post_updated', 'icisb_partner_check_rename', 10, 3 );
add_action( 'added_post_meta', 'icisb_partner_meta_changed', 10, 4 );
add_action( 'updated_post_meta', 'icisb_partner_meta_changed', 10, 4 );
add_action( 'deleted_post_meta', 'icisb_partner_meta_changed', 10, 4 );
add_action( 'clean_post_cache', 'icisb_partner_purge', 10, 2 );

/**
 * Register the post type and the sector taxonomy.
 */
function icisb_register_partners() {
	register_post_type(
		'icisb_partner',
		array(
			'labels'          => array(
				'name'          => __( 'Partners', 'icisb-core' ),
				'singular_name' => __( 'Partner', 'icisb-core' ),
				'add_new_item'  => __( 'Add Partner or Client', 'icisb-core' ),
				'edit_item'     => __( 'Edit Partner or Client', 'icisb-core' ),
				'search_items'  => __( 'Search Partners', 'icisb-core' ),
				'not_found'     => __( 'No partners found.', 'icisb-core' ),
				'attributes'    => __( 'Sort order', 'icisb-core' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'rewrite'         => false,
			'has_archive'     => false,
			'supports'        => array( 'title', 'page-attributes' ),
			'capability_type' => array( 'icisb_partner', 'icisb_partners' ),
			'map_meta_cap'    => true,
			'menu_icon'       => 'dashicons-groups',
			'menu_position'   => 22,
		)
	);

	register_taxonomy(
		'icisb_sector',
		'icisb_partner',
		array(
			'labels'            => array(
				'name'          => __( 'Sectors', 'icisb-core' ),
				'singular_name' => __( 'Sector', 'icisb-core' ),
			),
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'hierarchical'      => true,
			'rewrite'           => false,
			'meta_box_cb'       => false,
			'capabilities'      => array(
				'manage_terms' => 'manage_options',
				'edit_terms'   => 'manage_options',
				'delete_terms' => 'manage_options',
				'assign_terms' => 'edit_icisb_partners',
			),
		)
	);
}

/**
 * Create the sectors if they are missing.
 */
function icisb_seed_sectors() {
	foreach ( array( 'Government Agencies', 'Universities', 'Corporate Organisations', 'Industry Partners', 'NGOs / Institutions' ) as $name ) {
		if ( ! term_exists( $name, 'icisb_sector' ) ) {
			wp_insert_term( $name, 'icisb_sector' );
		}
	}
}

/**
 * A rename by someone without approval rights removes display approval.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $after   Post now.
 * @param WP_Post $before  Post before.
 */
function icisb_partner_check_rename( $post_id, $after, $before ) {
	if ( 'icisb_partner' !== $after->post_type || current_user_can( 'icisb_approve' ) ) {
		return;
	}

	// Compare decoded, because saving can turn & into &amp;.
	if ( icisb_plain_text( $after->post_title ) !== icisb_plain_text( $before->post_title ) ) {
		delete_post_meta( $post_id, '_icisb_display_approved' );
	}
}

/**
 * Remove approval when the logo or website link changes, and purge on changes.
 *
 * @param int|int[] $meta_id Meta row ID.
 * @param int       $post_id Post ID.
 * @param string    $key     Meta key.
 * @param mixed     $value   Meta value.
 */
function icisb_partner_meta_changed( $meta_id, $post_id, $key, $value = '' ) {
	if ( '_icisb_logo_id' === $key && ! current_user_can( 'icisb_approve' ) ) {
		delete_post_meta( $post_id, '_icisb_logo_approved' );
	}

	// Saving an empty link for the first time changes nothing.
	$new_empty = 'added_post_meta' === current_action() && '' === $value;

	if ( '_icisb_website' === $key && ! $new_empty && ! current_user_can( 'icisb_approve' ) ) {
		delete_post_meta( $post_id, '_icisb_display_approved' );
	}

	if ( in_array( $key, array( '_icisb_display_approved', '_icisb_logo_approved' ), true ) ) {
		icisb_purge_cache();
	}
}

/**
 * Purge after a partner is saved, trashed or deleted.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 */
function icisb_partner_purge( $post_id, $post ) {
	if ( 'icisb_partner' === $post->post_type ) {
		icisb_purge_cache();
	}
}
