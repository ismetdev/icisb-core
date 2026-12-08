<?php
/**
 * Private post type for form entries.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'icisb_register_entries' );
add_filter( 'pre_trash_post', 'icisb_block_entry_trash', 10, 2 );

/**
 * Entries are deleted for good or kept. They never go to the trash.
 *
 * @param bool|null $trash Null to carry on.
 * @param WP_Post   $post  Post.
 * @return bool|null
 */
function icisb_block_entry_trash( $trash, $post ) {
	return 'icisb_entry' === $post->post_type ? false : $trash;
}

/**
 * Register the post type. The admin screens come in step 11.
 */
function icisb_register_entries() {
	$caps = array_fill_keys(
		array( 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts' ),
		'icisb_manage_entries'
	);

	// Entries only come from the forms.
	$caps['create_posts'] = 'do_not_allow';

	register_post_type(
		'icisb_entry',
		array(
			'labels'       => array(
				'name'          => __( 'Form Entries', 'icisb-core' ),
				'singular_name' => __( 'Form Entry', 'icisb-core' ),
			),
			'public'       => false,
			'show_ui'      => false,
			'rewrite'      => false,
			'query_var'    => false,
			'supports'     => false,
			'capabilities' => $caps,
			'map_meta_cap' => true,
			// Keeps personal data out of Tools > Export.
			'can_export'   => false,
		)
	);
}
