<?php
/**
 * Partner data.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Partner types.
 *
 * @return array Key => label.
 */
function icisb_partner_types() {
	return array(
		'client'  => __( 'Client', 'icisb-core' ),
		'partner' => __( 'Partner', 'icisb-core' ),
	);
}

/**
 * Published, display-approved entries, by sort order then name.
 *
 * @param array $args type (client, partner or empty), sector (slug).
 * @return array
 */
function icisb_query_partners( array $args ) {
	$type   = isset( $args['type'] ) && is_scalar( $args['type'] ) ? (string) $args['type'] : '';
	$sector = isset( $args['sector'] ) && is_scalar( $args['sector'] ) ? (string) $args['sector'] : '';

	$query = array(
		'post_type'      => 'icisb_partner',
		'post_status'    => 'publish',
		'has_password'   => false,
		'posts_per_page' => -1, // phpcs:ignore WordPress.WP.PostsPerPage
		'orderby'        => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
		'meta_key'       => '_icisb_display_approved', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
	);

	if ( '' !== $sector ) {
		$query['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'icisb_sector',
				'field'    => 'slug',
				'terms'    => sanitize_title( $sector ),
			),
		);
	}

	$items = array();

	foreach ( get_posts( $query ) as $post ) {
		$own_type = (string) get_post_meta( $post->ID, '_icisb_partner_type', true );
		$own_type = isset( icisb_partner_types()[ $own_type ] ) ? $own_type : 'client';

		if ( '' !== $type && $type !== $own_type ) {
			continue;
		}

		$terms = get_the_terms( $post->ID, 'icisb_sector' );
		$term  = is_array( $terms ) ? reset( $terms ) : null;
		$logo  = (int) get_post_meta( $post->ID, '_icisb_logo_id', true );

		$items[] = array(
			'id'        => $post->ID,
			'name'      => icisb_plain_text( $post->post_title ),
			'type'      => $own_type,
			'sector'    => array(
				'slug' => $term ? $term->slug : '',
				'name' => $term ? icisb_plain_text( $term->name ) : '',
			),
			'url'       => (string) get_post_meta( $post->ID, '_icisb_website', true ),
			'logo_id'   => $logo && get_post_meta( $post->ID, '_icisb_logo_approved', true ) ? $logo : 0,
			'is_sample' => (bool) get_post_meta( $post->ID, '_icisb_sample', true ),
		);
	}

	return $items;
}
