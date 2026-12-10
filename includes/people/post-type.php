<?php
/**
 * People: post type and group taxonomy. Not public, so there are no single pages
 * and nothing in search or the sitemap.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'icisb_register_people' );
add_action( 'clean_post_cache', 'icisb_person_purge', 10, 2 );

/**
 * Register the post type and the group taxonomy.
 */
function icisb_register_people() {
	register_post_type(
		'icisb_person',
		array(
			'labels'              => array(
				'name'          => __( 'People', 'icisb-core' ),
				'singular_name' => __( 'Person', 'icisb-core' ),
				'add_new_item'  => __( 'Add Person', 'icisb-core' ),
				'edit_item'     => __( 'Edit Person', 'icisb-core' ),
				'search_items'  => __( 'Search People', 'icisb-core' ),
				'not_found'     => __( 'No people found.', 'icisb-core' ),
				'attributes'    => __( 'Sort order', 'icisb-core' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'rewrite'             => false,
			'has_archive'         => false,
			'show_in_rest'        => false,
			'supports'            => array( 'title', 'page-attributes' ),
			'capability_type'     => array( 'icisb_person', 'icisb_people' ),
			'map_meta_cap'        => true,
			'menu_icon'           => 'dashicons-id',
			'menu_position'       => 24,
		)
	);

	register_taxonomy(
		'icisb_person_group',
		'icisb_person',
		array(
			'labels'            => array(
				'name'          => __( 'Groups', 'icisb-core' ),
				'singular_name' => __( 'Group', 'icisb-core' ),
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
				'assign_terms' => 'edit_icisb_people',
			),
		)
	);
}

/**
 * Create the groups if they are missing. Staff may rename or add groups later.
 */
function icisb_seed_person_groups() {
	foreach ( array( 'Board of Directors', 'Management', 'Consultants' ) as $name ) {
		if ( ! term_exists( $name, 'icisb_person_group' ) ) {
			wp_insert_term( $name, 'icisb_person_group' );
		}
	}
}

/**
 * Clear the page cache when a person changes.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 */
function icisb_person_purge( $post_id, $post ) {
	if ( $post instanceof WP_Post && 'icisb_person' === $post->post_type ) {
		icisb_purge_cache();
	}
}
