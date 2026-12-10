<?php
/**
 * Small helpers shared by the shortcode modules. Loaded by each module.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read a yes or no attribute.
 *
 * @param mixed $value Attribute value.
 * @return bool True for 1, true, yes or on.
 */
function icisb_flag( $value ) {
	return in_array( strtolower( trim( (string) $value ) ), array( '1', 'true', 'yes', 'on' ), true );
}

/**
 * Read a number attribute within limits.
 *
 * @param mixed $value   Attribute value.
 * @param int   $fallback Used for anything that is not a whole number above zero.
 * @param int   $max      Largest allowed value.
 * @return int
 */
function icisb_number_attribute( $value, $fallback, $max ) {
	$number = absint( $value );

	return $number > 0 ? min( $number, $max ) : $fallback;
}

/**
 * Address of the page that holds the shortcode, without query values.
 *
 * @return string
 */
function icisb_current_page_url() {
	$id = get_queried_object_id();

	return $id ? (string) get_permalink( $id ) : home_url( '/' );
}

/**
 * Dates of a session or event as text.
 *
 * @param array|null $session Item with start and end as Y-m-d.
 * @return string Empty when there is no start date.
 */
function icisb_format_session_dates( $session ) {
	if ( empty( $session['start'] ) ) {
		return '';
	}

	$start = mysql2date( 'j M Y', $session['start'] );

	if ( empty( $session['end'] ) || $session['end'] === $session['start'] ) {
		return $start;
	}

	/* translators: 1: start date, 2: end date. */
	return sprintf( __( '%1$s to %2$s', 'icisb-core' ), $start, mysql2date( 'j M Y', $session['end'] ) );
}
