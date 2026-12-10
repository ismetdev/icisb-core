<?php
/**
 * People data.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Published people, by sort order then name.
 *
 * @param array $args group (slug).
 * @return array List of person items.
 */
function icisb_query_people( array $args ) {
	$group = isset( $args['group'] ) && is_scalar( $args['group'] ) ? sanitize_title( (string) $args['group'] ) : '';

	$query = array(
		'post_type'      => 'icisb_person',
		'post_status'    => 'publish',
		'has_password'   => false,
		'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage
		'orderby'        => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
	);

	if ( '' !== $group ) {
		$query['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'icisb_person_group',
				'field'    => 'slug',
				'terms'    => $group,
			),
		);
	}

	$items = array();

	foreach ( get_posts( $query ) as $post ) {
		$terms = get_the_terms( $post->ID, 'icisb_person_group' );
		$term  = is_array( $terms ) ? reset( $terms ) : null;
		$photo = (int) get_post_meta( $post->ID, '_icisb_photo_id', true );

		$items[] = array(
			'id'           => $post->ID,
			'name'         => icisb_plain_text( $post->post_title ),
			'position'     => icisb_plain_text( (string) get_post_meta( $post->ID, '_icisb_position', true ) ),
			'group'        => array(
				'slug' => $term ? $term->slug : '',
				'name' => $term ? icisb_plain_text( $term->name ) : '',
			),
			'photo_id'     => $photo && icisb_image_is_approved( $photo ) ? $photo : 0,
			'bio'          => icisb_plain_text( (string) get_post_meta( $post->ID, '_icisb_bio', true ) ),
			'linkedin_url' => (string) get_post_meta( $post->ID, '_icisb_linkedin_url', true ),
			'order'        => (int) $post->menu_order,
		);
	}

	return $items;
}
