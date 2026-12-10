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

( static function () {

$saved = get_option( ICISB_REDIRECTS_OPTION );
$done  = get_option( 'icisb_redirects_v2_done' );
$find  = static function () {
	foreach ( get_option( ICISB_REDIRECTS_OPTION ) as $row ) {
		if ( '/list-of-consultants/' === $row['from'] ) {
			return $row;
		}
	}

	return null;
};

// Untouched v1 rule: changed once.
update_option( ICISB_REDIRECTS_OPTION, array( array( 'from' => '/list-of-consultants/', 'to' => '/consultancy-projects/', 'enabled' => true ), array( 'from' => '/x/', 'to' => '/y/', 'enabled' => true ) ) );
delete_option( 'icisb_redirects_v2_done' );
icisb_update_redirects_v2();
t( 'untouched rule updated', '/our-people/' === $find()['to'] );
t( 'other rules untouched', '/y/' === get_option( ICISB_REDIRECTS_OPTION )[1]['to'] );

// Runs once: a later edit stays.
update_option( ICISB_REDIRECTS_OPTION, array( array( 'from' => '/list-of-consultants/', 'to' => '/consultancy-projects/', 'enabled' => true ) ) );
icisb_update_redirects_v2();
t( 'runs only once', '/consultancy-projects/' === $find()['to'] );

// Edited rule: left alone.
update_option( ICISB_REDIRECTS_OPTION, array( array( 'from' => '/list-of-consultants/', 'to' => '/custom/', 'enabled' => true ) ) );
delete_option( 'icisb_redirects_v2_done' );
icisb_update_redirects_v2();
t( 'edited target kept', '/custom/' === $find()['to'] );

// Disabled rule: left alone. No rule: nothing added.
update_option( ICISB_REDIRECTS_OPTION, array( array( 'from' => '/list-of-consultants/', 'to' => '/consultancy-projects/', 'enabled' => false ) ) );
delete_option( 'icisb_redirects_v2_done' );
icisb_update_redirects_v2();
t( 'disabled rule kept', '/consultancy-projects/' === $find()['to'] );
update_option( ICISB_REDIRECTS_OPTION, array() );
delete_option( 'icisb_redirects_v2_done' );
icisb_update_redirects_v2();
t( 'nothing added when removed', array() === get_option( ICISB_REDIRECTS_OPTION ) );

update_option( ICISB_REDIRECTS_OPTION, $saved );

if ( false === $done ) {
	delete_option( 'icisb_redirects_v2_done' );
} else {
	update_option( 'icisb_redirects_v2_done', $done );
}

} )();
