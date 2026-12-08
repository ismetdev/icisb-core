<?php
/**
 * Extra columns in the programme list.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'manage_icisb_programme_posts_columns', 'icisb_programme_columns' );
add_action( 'manage_icisb_programme_posts_custom_column', 'icisb_programme_column', 10, 2 );

/**
 * Add columns before the date.
 *
 * @param array $columns Columns.
 * @return array
 */
function icisb_programme_columns( $columns ) {
	$date = $columns['date'] ?? null;
	unset( $columns['date'] );

	$columns['icisb_next']     = __( 'Next session', 'icisb-core' );
	$columns['icisb_open']     = __( 'Registration', 'icisb-core' );
	$columns['icisb_featured'] = __( 'Featured', 'icisb-core' );

	if ( $date ) {
		$columns['date'] = $date;
	}

	return $columns;
}

/**
 * Print one cell.
 *
 * @param string $column  Column key.
 * @param int    $post_id Programme ID.
 */
function icisb_programme_column( $column, $post_id ) {
	if ( 'icisb_next' === $column ) {
		$next = icisb_next_session( icisb_programme_sessions( $post_id ) );
		echo esc_html( $next ? wp_date( get_option( 'date_format' ), strtotime( $next['start'] . ' 12:00:00' ) ) : '' );
	} elseif ( 'icisb_open' === $column ) {
		echo esc_html( icisb_programme_registration_open( $post_id ) ? __( 'Open', 'icisb-core' ) : __( 'Closed', 'icisb-core' ) );
	} elseif ( 'icisb_featured' === $column ) {
		echo esc_html( get_post_meta( $post_id, '_icisb_featured', true ) ? __( 'Yes', 'icisb-core' ) : '' );
	}
}
