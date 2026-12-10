<?php
/**
 * [icisb_calendar] shortcode. Reads ?month=YYYY-MM. No JavaScript needed.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/helpers.php';

/**
 * First day of the month named in the address, else of the current month.
 *
 * @return DateTimeImmutable
 */
function icisb_calendar_month() {
	// Public, read-only navigation. No nonce, so pages stay cacheable.
	$value = isset( $_GET['month'] ) && is_string( $_GET['month'] ) ? sanitize_text_field( wp_unslash( $_GET['month'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( ! preg_match( '/^20\d{2}-(0[1-9]|1[0-2])$/', $value ) ) {
		$value = wp_date( 'Y-m' );
	}

	return new DateTimeImmutable( $value . '-01', wp_timezone() );
}

/**
 * Events of one month grouped by day. A multi-day event appears on each day.
 *
 * @param array             $events Event items.
 * @param DateTimeImmutable $month  First day of the month.
 * @return array Day number => list of events.
 */
function icisb_calendar_events_by_day( array $events, DateTimeImmutable $month ) {
	$days = array();
	$last = (int) $month->format( 't' );

	for ( $day = 1; $day <= $last; $day++ ) {
		$date = $month->format( 'Y-m-' ) . sprintf( '%02d', $day );

		foreach ( $events as $event ) {
			if ( $event['start'] <= $date && max( $event['end'], $event['start'] ) >= $date ) {
				$days[ $day ][] = $event;
			}
		}
	}

	return $days;
}

/**
 * Build the output of the shortcode.
 *
 * @param array|string $atts Attributes (none).
 * @return string
 */
function icisb_render_calendar( $atts ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
	global $wp_locale;

	$month = icisb_calendar_month();
	$start = (int) get_option( 'start_of_week' );
	$blank = ( (int) $month->format( 'w' ) - $start + 7 ) % 7;
	$last  = (int) $month->format( 't' );
	$page  = icisb_current_page_url();

	$events = icisb_get_events(
		array(
			'from' => $month->format( 'Y-m-01' ),
			'to'   => $month->format( 'Y-m-t' ),
		)
	);

	$weekdays = array();

	for ( $i = 0; $i < 7; $i++ ) {
		$name       = $wp_locale->get_weekday( ( $start + $i ) % 7 );
		$weekdays[] = array(
			'name'  => $name,
			'short' => $wp_locale->get_weekday_abbrev( $name ),
		);
	}

	return icisb_get_template(
		'events/calendar.php',
		array(
			'label'    => wp_date( 'F Y', $month->getTimestamp() ),
			'prev_url' => add_query_arg( 'month', $month->modify( '-1 month' )->format( 'Y-m' ), $page ),
			'next_url' => add_query_arg( 'month', $month->modify( '+1 month' )->format( 'Y-m' ), $page ),
			'events'   => $events,
			'days'     => icisb_calendar_events_by_day( $events, $month ),
			'weekdays' => $weekdays,
			'blank'    => $blank,
			'last'     => $last,
			'cells'    => (int) ceil( ( $blank + $last ) / 7 ) * 7,
		)
	);
}
