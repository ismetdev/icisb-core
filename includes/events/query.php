<?php
/**
 * Event data. Events are normal posts with the event box ticked.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Event modes.
 *
 * @return array Key => label.
 */
function icisb_event_modes() {
	return array(
		'physical' => __( 'Physical', 'icisb-core' ),
		'online'   => __( 'Online', 'icisb-core' ),
	);
}

/**
 * Create the post categories if they are missing.
 */
function icisb_seed_post_categories() {
	foreach ( array( 'News', 'Activity', 'Insights' ) as $name ) {
		if ( ! term_exists( $name, 'category' ) ) {
			wp_insert_term( $name, 'category' );
		}
	}
}

/**
 * Event item for a published post.
 *
 * @param WP_Post $post Post.
 * @return array|null Null when the post is not an event or has no start date.
 */
function icisb_build_event_item( WP_Post $post ) {
	$start = (string) get_post_meta( $post->ID, '_icisb_event_start', true );

	if ( ! get_post_meta( $post->ID, '_icisb_is_event', true ) || '' === $start ) {
		return null;
	}

	$end        = (string) get_post_meta( $post->ID, '_icisb_event_end', true );
	$categories = array();
	$terms      = get_the_terms( $post->ID, 'category' );

	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$categories[] = array(
			'slug' => $term->slug,
			'name' => icisb_plain_text( $term->name ),
		);
	}

	return array(
		'post_id'      => $post->ID,
		'title'        => icisb_plain_text( $post->post_title ),
		'url'          => (string) get_permalink( $post ),
		'start'        => $start,
		'end'          => $end < $start ? $start : $end,
		'time'         => (string) get_post_meta( $post->ID, '_icisb_event_time', true ),
		'venue'        => (string) get_post_meta( $post->ID, '_icisb_event_venue', true ),
		'mode'         => (string) get_post_meta( $post->ID, '_icisb_event_mode', true ),
		'register_url' => (string) get_post_meta( $post->ID, '_icisb_event_register_url', true ),
		'categories'   => $categories,
		'is_sample'    => (bool) get_post_meta( $post->ID, '_icisb_sample', true ),
	);
}

/**
 * Events that overlap the date range, earliest first.
 *
 * @param array $args from, to (Y-m-d), limit, category (slug).
 * @return array
 */
function icisb_query_events( array $args ) {
	$from     = icisb_clean_date( $args['from'] ?? '' );
	$to       = icisb_clean_date( $args['to'] ?? '' );
	$limit    = isset( $args['limit'] ) ? (int) $args['limit'] : 0;
	$category = isset( $args['category'] ) && is_scalar( $args['category'] ) ? (string) $args['category'] : '';

	$query = array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'has_password'   => false,
		'posts_per_page' => -1, // phpcs:ignore WordPress.WP.PostsPerPage
		'meta_key'       => '_icisb_is_event', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
	);

	if ( '' !== $category ) {
		$query['category_name'] = sanitize_title( $category );
	}

	$events = array_filter( array_map( 'icisb_build_event_item', get_posts( $query ) ) );

	// Multi-day events count for every range they touch.
	$events = array_filter(
		$events,
		static function ( $event ) use ( $from, $to ) {
			return ( '' === $from || $event['end'] >= $from ) && ( '' === $to || $event['start'] <= $to );
		}
	);

	usort(
		$events,
		static function ( $a, $b ) {
			return strcmp( $a['start'] . $a['title'], $b['start'] . $b['title'] );
		}
	);

	return $limit > 0 ? array_slice( $events, 0, $limit ) : $events;
}
