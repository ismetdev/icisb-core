<?php
/**
 * [icisb_news] shortcode.
 *
 * Attributes: limit, category (slug), events_only, view_all.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/helpers.php';

/**
 * Build the output of the shortcode.
 *
 * @param array|string $atts Attributes.
 * @return string Empty when there are no posts.
 */
function icisb_render_news( $atts ) {
	$atts = shortcode_atts(
		array(
			'limit'       => '3',
			'category'    => '',
			'events_only' => '0',
			'view_all'    => '0',
		),
		$atts,
		'icisb_news'
	);

	$query = array(
		'numberposts'         => icisb_number_attribute( $atts['limit'], 3, 24 ),
		'post_status'         => 'publish',
		'has_password'        => false,
		'ignore_sticky_posts' => true,
	);

	if ( '' !== sanitize_title( $atts['category'] ) ) {
		$query['category_name'] = sanitize_title( $atts['category'] );
	}

	if ( icisb_flag( $atts['events_only'] ) ) {
		$query['meta_key']   = '_icisb_is_event'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		$query['meta_value'] = '1'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	}

	$posts = get_posts( $query );

	if ( ! $posts ) {
		return '';
	}

	$cards = '';

	foreach ( $posts as $post ) {
		$image = (int) get_post_thumbnail_id( $post );

		$cards .= icisb_get_template(
			'news/card.php',
			array(
				'post'     => $post,
				'event'    => icisb_get_post_event( $post->ID ),
				'image_id' => icisb_image_is_approved( $image ) ? $image : 0,
			)
		);
	}

	$blog = (int) get_option( 'page_for_posts' );

	return icisb_get_template(
		'news/list.php',
		array(
			'cards'        => $cards,
			'view_all_url' => icisb_flag( $atts['view_all'] ) ? ( $blog ? (string) get_permalink( $blog ) : home_url( '/blog/' ) ) : '',
		)
	);
}
