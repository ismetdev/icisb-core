<?php
/**
 * Programme data.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Delivery modes.
 *
 * @return array Key => label.
 */
function icisb_programme_modes() {
	return array(
		'physical' => __( 'Physical', 'icisb-core' ),
		'online'   => __( 'Online', 'icisb-core' ),
		'in-house' => __( 'In-House', 'icisb-core' ),
	);
}

/**
 * Saved sessions, dated ones first in date order.
 *
 * @param int $id Programme ID.
 * @return array
 */
function icisb_programme_sessions( $id ) {
	$sessions = get_post_meta( $id, '_icisb_sessions', true );

	return is_array( $sessions ) ? $sessions : array();
}

/**
 * First session that has not ended.
 *
 * @param array $sessions Sessions in date order.
 * @return array|null
 */
function icisb_next_session( array $sessions ) {
	$today = wp_date( 'Y-m-d' );

	foreach ( $sessions as $session ) {
		if ( '' !== $session['end'] && $session['end'] >= $today ) {
			return $session;
		}
	}

	return null;
}

/**
 * Ticked as open, and the closing date has not passed.
 *
 * @param int $id Programme ID.
 * @return bool
 */
function icisb_programme_registration_open( $id ) {
	if ( ! get_post_meta( $id, '_icisb_reg_open', true ) ) {
		return false;
	}

	$closes = (string) get_post_meta( $id, '_icisb_reg_closes', true );

	return '' === $closes || $closes >= wp_date( 'Y-m-d' );
}
