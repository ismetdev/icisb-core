<?php
/**
 * Programme post type and taxonomies.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'icisb_register_programmes' );
add_action( 'clean_post_cache', 'icisb_programme_purge', 10, 2 );

/**
 * Purge after a programme changes, as lists and the register form show it.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 */
function icisb_programme_purge( $post_id, $post ) {
	if ( 'icisb_programme' === $post->post_type ) {
		icisb_purge_cache();
	}
}

/**
 * Register the post type and its two taxonomies.
 */
function icisb_register_programmes() {
	register_post_type(
		'icisb_programme',
		array(
			// Own permissions, so post editors cannot edit programmes.
			'capability_type' => array( 'icisb_programme', 'icisb_programmes' ),
			'map_meta_cap'    => true,
			'labels'          => array(
				'name'          => __( 'Programmes', 'icisb-core' ),
				'singular_name' => __( 'Programme', 'icisb-core' ),
				'add_new_item'  => __( 'Add Programme', 'icisb-core' ),
				'edit_item'     => __( 'Edit Programme', 'icisb-core' ),
				'search_items'  => __( 'Search Programmes', 'icisb-core' ),
				'not_found'     => __( 'No programmes found.', 'icisb-core' ),
			),
			'public'          => true,
			'has_archive'     => false,
			'rewrite'         => array(
				'slug'       => 'programme',
				'with_front' => false,
			),
			'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'show_in_rest'    => true,
			'menu_icon'       => 'dashicons-welcome-learn-more',
			'menu_position'   => 21,
		)
	);

	$taxonomies = array(
		'icisb_prog_cat'  => array( __( 'Programme Categories', 'icisb-core' ), __( 'Category', 'icisb-core' ) ),
		'icisb_prog_type' => array( __( 'Training Types', 'icisb-core' ), __( 'Training Type', 'icisb-core' ) ),
	);

	foreach ( $taxonomies as $taxonomy => $labels ) {
		// No term archive pages: listing pages are WordPress Pages.
		register_taxonomy(
			$taxonomy,
			'icisb_programme',
			array(
				'labels'            => array(
					'name'          => $labels[0],
					'singular_name' => $labels[1],
				),
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'hierarchical'      => true,
				'rewrite'           => false,
				// The programme box has one dropdown for each.
				'meta_box_cb'       => false,
				'show_in_rest'      => false,
				'capabilities'      => array(
					'manage_terms' => 'manage_icisb_programme_terms',
					'edit_terms'   => 'manage_icisb_programme_terms',
					'delete_terms' => 'manage_icisb_programme_terms',
					'assign_terms' => 'edit_icisb_programmes',
				),
			)
		);
	}
}
