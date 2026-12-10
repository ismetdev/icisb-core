<?php
/**
 * Service schema and Yoast bridge tests. Run through tests/run.php.
 *
 * @package ICISB_Core
 */

// phpcs:disable WordPress -- command line test script.

( static function () {

require_once ICISB_CORE_DIR . 'includes/services/query.php';
require_once ICISB_CORE_DIR . 'includes/services/yoast.php';

$base = array(
	'title'   => 'ZZ Service',
	'summary' => 'Short summary',
	'price'   => array( 'mode' => 'amount', 'amount' => 1500.0, 'currency' => 'MYR', 'unit' => '' ),
	'faq'     => array( array( 'question' => 'Why?', 'answer' => '<p>Because.</p>' ), array( 'question' => '', 'answer' => 'x' ) ),
);
$url = 'https://example.test/consultancy/zz/';

$pieces = icisb_service_schema_pieces( $base, $url, 'https://example.test/#organization', $url . '#webpage' );
t( 'two pieces with faq', 2 === count( $pieces ) && 'Service' === $pieces[0]['@type'] && 'FAQPage' === $pieces[1]['@type'] );
t( 'provider by id', array( '@id' => 'https://example.test/#organization' ) === $pieces[0]['provider'] );
t( 'area served Malaysia', 'Malaysia' === $pieces[0]['areaServed']['name'] );
t( 'offer when amount', 'MYR' === $pieces[0]['offers']['priceCurrency'] && '1500' === $pieces[0]['offers']['price'] );
t( 'faq skips empty rows and tags', 1 === count( $pieces[1]['mainEntity'] ) && 'Because.' === $pieces[1]['mainEntity'][0]['acceptedAnswer']['text'] );
t( 'webpage linked', array( '@id' => $url . '#webpage' ) === $pieces[1]['mainEntityOfPage'] );
t( 'ids are unique', $pieces[0]['@id'] !== $pieces[1]['@id'] );

$quote               = $base;
$quote['price']      = array( 'mode' => 'quote', 'amount' => null, 'currency' => 'MYR', 'unit' => '' );
t( 'no offer for quote', ! isset( icisb_service_schema_pieces( $quote, $url, 'o', 'w' )[0]['offers'] ) );
$none                = $base;
$none['price']['mode'] = 'none';
t( 'no offer for no price', ! isset( icisb_service_schema_pieces( $none, $url, 'o', 'w' )[0]['offers'] ) );
t( 'faq skipped when told', 1 === count( icisb_service_schema_pieces( $base, $url, 'o', 'w', false ) ) );
$nofaq        = $base;
$nofaq['faq'] = array();
t( 'no faq piece without rows', 1 === count( icisb_service_schema_pieces( $nofaq, $url, 'o', 'w' ) ) );
$nosum            = $base;
$nosum['summary'] = '';
t( 'no empty description', ! isset( icisb_service_schema_pieces( $nosum, $url, 'o', 'w' )[0]['description'] ) );

// Finding Yoast ids.
$graph = array( array( '@type' => array( 'Organization', 'Place' ), '@id' => 'https://x.test/#organization' ), array( '@type' => 'WebPage', '@id' => 'https://x.test/p/#webpage' ) );
t( 'find organization id', 'https://x.test/#organization' === icisb_schema_find_id( $graph, array( 'Organization' ), 'fb' ) );
t( 'find webpage id', 'https://x.test/p/#webpage' === icisb_schema_find_id( $graph, array( 'WebPage' ), 'fb' ) );
t( 'fallback id', 'fb' === icisb_schema_find_id( array(), array( 'WebPage' ), 'fb' ) );

// Graph filter leaves other pages alone.
t( 'graph untouched off service pages', $graph === icisb_service_schema_graph( $graph, (object) array( 'canonical' => $url ) ) );

// Bridge field list.
$fields = icisb_service_analysis_fields();
t( 'analysis fields include overview and faq', in_array( 'overview', $fields, true ) && in_array( 'faq', $fields, true ) );
add_filter( 'icisb_service_analysis_fields', $f = static function ( $n ) {
	$n[] = 'Extra_Field';
	return $n;
} );
t( 'analysis fields filter and sanitise', in_array( 'extra_field', icisb_service_analysis_fields(), true ) );
remove_filter( 'icisb_service_analysis_fields', $f );
t( 'bridge script exists', is_readable( ICISB_CORE_DIR . 'assets/js/yoast-bridge.js' ) );

// A real page: the graph in the page source has one Organization and the new pieces.
$id = wp_insert_post( array( 'post_type' => 'icisb_consultancy', 'post_status' => 'publish', 'post_title' => 'ZZ Schema Page' ) );
update_post_meta( $id, '_icisb_svc_faq', wp_json_encode( array( array( 'question' => 'Is it real?', 'answer' => 'Yes.' ) ) ) );
update_post_meta( $id, '_icisb_svc_price_amount', '2000' );
$res  = wp_remote_get( str_replace( home_url(), 'http://127.0.0.1:10004', get_permalink( $id ) ), array( 'headers' => array( 'Host' => 'ici-local.local' ), 'timeout' => 20 ) );
$body = is_wp_error( $res ) ? '' : wp_remote_retrieve_body( $res );
preg_match_all( '#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $body, $m );
$all = array();

foreach ( $m[1] as $json ) {
	$data = json_decode( $json, true );
	$all  = array_merge( $all, isset( $data['@graph'] ) ? $data['@graph'] : array() );
}

$types = array();

foreach ( $all as $piece ) {
	foreach ( (array) ( $piece['@type'] ?? array() ) as $type ) {
		$types[ $type ] = ( $types[ $type ] ?? 0 ) + 1;
	}
}

t( 'page has Service piece', 1 === ( $types['Service'] ?? 0 ), wp_json_encode( $types ) );
t( 'page has FAQPage piece', 1 === ( $types['FAQPage'] ?? 0 ) );
t( 'page has one Organization', 1 === ( $types['Organization'] ?? 0 ), wp_json_encode( $types ) );
t( 'one jsonld block (no duplicate plugin)', 1 === count( $m[1] ), (string) count( $m[1] ) );

$org = '';
foreach ( $all as $piece ) {
	if ( in_array( 'Organization', (array) ( $piece['@type'] ?? array() ), true ) ) {
		$org = $piece['@id'];
	}
	if ( 'Service' === ( $piece['@type'] ?? '' ) ) {
		$svc = $piece;
	}
}
t( 'provider matches Yoast Organization', isset( $svc ) && $org && $org === $svc['provider']['@id'], $org );
t( 'offer price in page', isset( $svc['offers'] ) && '2000' === $svc['offers']['price'] );

wp_delete_post( $id, true );

} )();
