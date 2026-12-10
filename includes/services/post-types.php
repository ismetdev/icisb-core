<?php
/**
 * Consultancy Services and Corporate Training post types.
 *
 * Both are public, with a hub page at the archive address. Each has its own
 * capability type, so only the right staff role can edit them. They share one
 * field engine, see fields.php.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'icisb_register_services' );
add_action( 'init', 'icisb_services_without_elementor', 999 );
add_action( 'pre_get_posts', 'icisb_service_hub_order' );
add_action( 'clean_post_cache', 'icisb_service_purge', 10, 2 );
add_filter( 'wpseo_breadcrumb_links', 'icisb_service_breadcrumb' );
add_filter( 'option_elementor_cpt_support', 'icisb_service_remove_elementor' );
add_filter( 'default_option_elementor_cpt_support', 'icisb_service_remove_elementor' );

/**
 * The post types that use the field engine.
 *
 * @return string[]
 */
function icisb_service_post_types() {
	return array( 'icisb_consultancy', 'icisb_corporate' );
}

/**
 * The post types, with the pieces that differ.
 *
 * @return array Post type => settings.
 */
function icisb_service_type_settings() {
	return array(
		'icisb_consultancy' => array(
			'slug'   => 'consultancy',
			'caps'   => array( 'icisb_consultancy', 'icisb_consultancies' ),
			'icon'   => 'dashicons-businessman',
			'menu'   => 22,
			'crumb'  => __( 'Consultancy', 'icisb-core' ),
			'labels' => array(
				'name'          => __( 'Consultancy Services', 'icisb-core' ),
				'singular_name' => __( 'Consultancy Service', 'icisb-core' ),
				'add_new_item'  => __( 'Add Consultancy Service', 'icisb-core' ),
				'edit_item'     => __( 'Edit Consultancy Service', 'icisb-core' ),
				'search_items'  => __( 'Search Consultancy Services', 'icisb-core' ),
				'not_found'     => __( 'No consultancy services found.', 'icisb-core' ),
			),
		),
		'icisb_corporate'   => array(
			'slug'   => 'corporate-training',
			'caps'   => array( 'icisb_corporate', 'icisb_corporates' ),
			'icon'   => 'dashicons-groups',
			'menu'   => 23,
			'crumb'  => __( 'Corporate Training', 'icisb-core' ),
			'labels' => array(
				'name'          => __( 'Corporate Training', 'icisb-core' ),
				'singular_name' => __( 'Corporate Training Offer', 'icisb-core' ),
				'add_new_item'  => __( 'Add Corporate Training Offer', 'icisb-core' ),
				'edit_item'     => __( 'Edit Corporate Training Offer', 'icisb-core' ),
				'search_items'  => __( 'Search Corporate Training', 'icisb-core' ),
				'not_found'     => __( 'No corporate training offers found.', 'icisb-core' ),
			),
		),
	);
}

/**
 * Register both post types.
 */
function icisb_register_services() {
	foreach ( icisb_service_type_settings() as $type => $settings ) {
		register_post_type(
			$type,
			array(
				// Own permissions, so other editors cannot edit these.
				'capability_type' => $settings['caps'],
				'map_meta_cap'    => true,
				'labels'          => $settings['labels'],
				'public'          => true,
				// The hub page. The theme provides its template.
				'has_archive'     => $settings['slug'],
				'rewrite'         => array(
					'slug'       => $settings['slug'],
					'with_front' => false,
				),
				// The fields box holds the summary and the extra content, so the
				// default editor and excerpt boxes are left out.
				'supports'        => array( 'title', 'revisions' ),
				// The classic edit screen, so the fields box works as built.
				'show_in_rest'    => false,
				'menu_icon'       => $settings['icon'],
				'menu_position'   => $settings['menu'],
			)
		);
	}
}

/**
 * Take the two types out of Elementor's list, so their layout stays the same.
 *
 * @param mixed $types Post types Elementor edits.
 * @return array
 */
function icisb_service_remove_elementor( $types ) {
	return array_values( array_diff( is_array( $types ) ? $types : array( 'page', 'post' ), icisb_service_post_types() ) );
}

/**
 * Remove any Elementor support that was added to the two types.
 */
function icisb_services_without_elementor() {
	foreach ( icisb_service_post_types() as $type ) {
		remove_post_type_support( $type, 'elementor' );
	}
}

/**
 * Order the hub pages by title.
 *
 * @param WP_Query $query Query.
 */
function icisb_service_hub_order( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_post_type_archive( icisb_service_post_types() ) ) {
		$query->set( 'orderby', 'title' );
		$query->set( 'order', 'ASC' );
	}
}

/**
 * Purge the page cache when a service changes.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 */
function icisb_service_purge( $post_id, $post ) {
	if ( in_array( $post->post_type, icisb_service_post_types(), true ) ) {
		icisb_purge_cache();
	}
}

/**
 * Short breadcrumb text for the hub: Home > Consultancy > Service name.
 *
 * @param array $links Yoast breadcrumb links.
 * @return array
 */
function icisb_service_breadcrumb( $links ) {
	$settings = icisb_service_type_settings();

	foreach ( is_array( $links ) ? $links : array() as $index => $link ) {
		if ( isset( $link['ptarchive'], $settings[ $link['ptarchive'] ] ) ) {
			$links[ $index ]['text'] = $settings[ $link['ptarchive'] ]['crumb'];
		}
	}

	return $links;
}
