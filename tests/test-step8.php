<?php
/**
 * Sample services, help topics and redirect suggestions. Run through tests/run.php.
 *
 * @package ICISB_Core
 */

// phpcs:disable WordPress -- command line test script.

require_once ICISB_CORE_DIR . 'includes/admin/sample-data.php';
require_once ICISB_CORE_DIR . 'includes/admin/help-page.php';

( static function () {

// Sample services: two of each type, tagged, valid for the API.
$ids = icisb_sample_create_services();
t( 'four sample services', 4 === count( $ids ) && ! in_array( 0, $ids, true ) );

$items = icisb_get_services( array( 'ids' => $ids ) );
t( 'API returns all four', 4 === count( $items ) );
t( 'two of each type', 2 === count( array_filter( $items, static fn( $i ) => 'consultancy' === $i['type'] ) ) && 2 === count( array_filter( $items, static fn( $i ) => 'corporate' === $i['type'] ) ) );
t( 'all marked as sample', 4 === count( array_filter( $items, static fn( $i ) => $i['is_sample'] ) ) );
t( 'titles carry the Sample prefix', 4 === count( array_filter( $items, static fn( $i ) => 0 === strpos( $i['title'], 'Sample: ' ) ) ) );
$quote = array_filter( $items, static fn( $i ) => 'quote' === $i['price']['mode'] );
$amount = array_filter( $items, static fn( $i ) => 'amount' === $i['price']['mode'] );
t( 'one quote and one amount per type', 2 === count( $quote ) && 2 === count( $amount ) );
t( 'repeaters read back', 2 === count( $items[0]['benefits'] ) && 1 === count( $items[0]['faq'] ) );
$corp = array_values( array_filter( $items, static fn( $i ) => 'corporate' === $i['type'] ) )[0];
t( 'corporate sample has format and duration', array( 'physical', 'online' ) === $corp['format'] && '1 day' === $corp['duration'] );
t( 'sample ids include services', 4 === count( array_intersect( $ids, icisb_sample_ids() ) ) );

foreach ( $ids as $id ) {
	wp_delete_post( $id, true );
}

t( 'cleaned up', array() === icisb_get_services( array( 'ids' => $ids ) ) );

// Help page topics.
$topics = array_merge( icisb_help_topics(), icisb_help_topics_v2() );
foreach ( array( 'Add a consultancy service', 'Add a corporate training offer', 'Add a person', 'Use a shortcode in Elementor' ) as $title ) {
	t( 'help topic ' . $title, ! empty( $topics[ $title ] ) );
}
t( 'v1 help topics kept', ! empty( $topics['Add a programme'] ) && ! empty( $topics['Export entries'] ) );

$text = wp_json_encode( icisb_help_topics_v2() );
t( 'help text has no em dash', false === strpos( $text, '\u2014' ) );

// Fresh install redirect seed. Run on a copy of the option so live rows are untouched.
$saved = get_option( ICISB_REDIRECTS_OPTION );
delete_option( ICISB_REDIRECTS_OPTION );
icisb_seed_redirects();
$rows = get_option( ICISB_REDIRECTS_OPTION );
$map  = array();
foreach ( $rows as $row ) {
	$map[ $row['from'] ] = $row['to'];
}
t( 'list-of-consultants goes to our-people', '/our-people/' === ( $map['/list-of-consultants/'] ?? '' ) );
t( 'other v1 redirects kept', '/consultancy-projects/' === ( $map['/4794-2/'] ?? '' ) && '/about/' === ( $map['/kod-bidang/'] ?? '' ) );
delete_option( ICISB_REDIRECTS_OPTION );

if ( false !== $saved ) {
	add_option( ICISB_REDIRECTS_OPTION, $saved );
}

} )();
