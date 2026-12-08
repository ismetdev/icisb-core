<?php
/**
 * Optional automatic deletion. Off while the retention period is empty.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'icisb_schedule_retention' );
add_action( 'icisb_daily_retention', 'icisb_run_retention' );

/**
 * Schedule the daily job.
 */
function icisb_schedule_retention() {
	if ( ! wp_next_scheduled( 'icisb_daily_retention' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'icisb_daily_retention' );
	}
}

/**
 * Delete entries older than the retention period, 500 at most per run.
 *
 * @return int Number deleted.
 */
function icisb_run_retention() {
	$months = (int) icisb_get_settings()['retention_months'];

	if ( $months < 1 ) {
		return 0;
	}

	$ids = get_posts(
		array(
			'post_type'      => 'icisb_entry',
			'post_status'    => array_values( get_post_stati() ),
			'posts_per_page' => 500, // phpcs:ignore WordPress.WP.PostsPerPage
			'fields'         => 'ids',
			'date_query'     => array(
				array(
					'column' => 'post_date_gmt',
					'before' => gmdate( 'Y-m-d H:i:s', strtotime( '-' . $months . ' months' ) ),
				),
			),
		)
	);

	return count( array_filter( array_map( 'icisb_delete_entry', $ids ) ) );
}
