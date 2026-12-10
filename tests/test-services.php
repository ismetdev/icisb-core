<?php
/**
 * Consultancy and Corporate Training tests. Run through tests/run.php.
 *
 * @package ICISB_Core
 */

// phpcs:disable WordPress -- command line test script.

( static function () {

$ids = array();
$mk  = static function ( $type, $title, $meta = array(), $status = 'publish' ) use ( &$ids ) {
	$id = wp_insert_post( array( 'post_type' => $type, 'post_status' => $status, 'post_title' => $title ) );

	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, $key, $value );
	}

	$ids[] = $id;

	return $id;
};

// Post types and routing.
t( 'consultancy type exists', post_type_exists( 'icisb_consultancy' ) );
t( 'corporate type exists', post_type_exists( 'icisb_corporate' ) );

$con = get_post_type_object( 'icisb_consultancy' );
$cor = get_post_type_object( 'icisb_corporate' );
t( 'consultancy is public with archive', $con && $con->public && 'consultancy' === $con->has_archive );
t( 'corporate archive slug', $cor && 'corporate-training' === $cor->has_archive );
t( 'consultancy not in REST', $con && ! $con->show_in_rest );
t( 'archive url consultancy', untrailingslashit( get_post_type_archive_link( 'icisb_consultancy' ) ) === untrailingslashit( home_url( '/consultancy/' ) ) );
t( 'archive url corporate', untrailingslashit( get_post_type_archive_link( 'icisb_corporate' ) ) === untrailingslashit( home_url( '/corporate-training/' ) ) );
t( 'elementor off for consultancy', ! post_type_supports( 'icisb_consultancy', 'elementor' ) );
t( 'elementor off for corporate', ! post_type_supports( 'icisb_corporate', 'elementor' ) );
t( 'elementor cpt option excludes services', ! in_array( 'icisb_consultancy', (array) get_option( 'elementor_cpt_support', array() ), true ) );

// Roles.
$roles = wp_roles();
t( 'training manager name', 'Training Manager' === $roles->role_names['icisb_programme_manager'] );
t( 'content editor name', 'Content Editor' === $roles->role_names['icisb_news_editor'] );
t( 'old role keys kept', isset( $roles->roles['icisb_programme_manager'], $roles->roles['icisb_news_editor'] ) );

$tm = $roles->roles['icisb_programme_manager']['capabilities'];
$ce = $roles->roles['icisb_news_editor']['capabilities'];
t( 'training manager edits corporate', ! empty( $tm['edit_icisb_corporates'] ) && ! empty( $tm['publish_icisb_corporates'] ) );
t( 'training manager not consultancy', empty( $tm['edit_icisb_consultancies'] ) );
t( 'content editor edits consultancy', ! empty( $ce['edit_icisb_consultancies'] ) && ! empty( $ce['publish_icisb_consultancies'] ) );
t( 'content editor not corporate', empty( $ce['edit_icisb_corporates'] ) );
t( 'v1 caps kept', ! empty( $tm['edit_icisb_programmes'] ) && ! empty( $ce['edit_icisb_partners'] ) );
$ad = $roles->roles['administrator']['capabilities'];
t( 'admin has both', ! empty( $ad['edit_icisb_corporates'] ) && ! empty( $ad['edit_icisb_consultancies'] ) );

// API items.
$a = $mk( 'icisb_consultancy', 'ZZ Alpha', array(
	'_icisb_svc_summary'      => 'Short',
	'_icisb_svc_overview'     => '<p>Overview</p><script>x</script>',
	'_icisb_svc_price_amount' => '1500',
	'_icisb_svc_price_unit'   => 'per day',
) );
wp_update_post( array( 'ID' => $a, 'post_excerpt' => 'Alpha summary' ) );
$b = $mk( 'icisb_corporate', 'ZZ Beta', array(
	'_icisb_svc_price_amount' => '900',
	'_icisb_svc_price_quote'  => '1',
	'_icisb_svc_format'       => wp_json_encode( array( 'online' ) ),
	'_icisb_svc_duration'     => '2 days',
	'_icisb_sample'           => '1',
) );
$d = $mk( 'icisb_consultancy', 'ZZ Draft', array(), 'draft' );
$p = $mk( 'icisb_corporate', 'ZZ Gamma' );

$item = icisb_get_service( $a );
t( 'get_service returns item', is_array( $item ) && $item['id'] === $a );
t( 'type short name', 'consultancy' === $item['type'] );
t( 'price amount mode', 'amount' === $item['price']['mode'] && 1500.0 === (float) $item['price']['amount'] && 'MYR' === $item['price']['currency'] && 'per day' === $item['price']['unit'] );
t( 'overview scrubbed', false === strpos( $item['overview'], '<script' ) );
t( 'consultancy has no format key', ! isset( $item['format'] ) );
t( 'default cta text', 'Enquire Now' === $item['cta']['text'] );
t( 'consultancy cta url', false !== strpos( $item['cta']['url'], 'service=' . $a ) );
t( 'is_sample false by default', false === $item['is_sample'] );
t( 'custom is array', is_array( $item['custom'] ) );

$corp = icisb_get_service( $b );
t( 'quote beats amount', 'quote' === $corp['price']['mode'] && null === $corp['price']['amount'] );
t( 'corporate has format and duration', isset( $corp['format'], $corp['duration'] ) && '2 days' === $corp['duration'] );
t( 'is_sample true', true === $corp['is_sample'] );
t( 'corporate cta url', false !== strpos( $corp['cta']['url'], 'service=' . $b ) );
t( 'no price mode none', 'none' === icisb_get_service( $p )['price']['mode'] );
t( 'draft not returned', null === icisb_get_service( $d ) );
t( 'unknown id null', null === icisb_get_service( 99999999 ) );
t( 'non service id null', null === icisb_get_service( (int) get_option( 'page_on_front' ) ) );

// Button page setting. With none chosen the contact page is used, or the home page.
$old_settings = get_option( ICISB_SETTINGS_OPTION );
$page_id      = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'ZZ Enquiry Page' ) );
$ids[]        = $page_id;
$set          = is_array( $old_settings ) ? $old_settings : array();
$set['cta_corporate_page'] = $page_id;
update_option( ICISB_SETTINGS_OPTION, $set );
$u = icisb_get_service( $b )['cta']['url'];
t( 'corporate cta uses chosen page', 0 === strpos( $u, (string) get_permalink( $page_id ) ) && '#corporate-form' === substr( $u, -15 ), $u );
$set['cta_corporate_page'] = 0;
update_option( ICISB_SETTINGS_OPTION, $set );
$u = icisb_get_service( $b )['cta']['url'];
t( 'no page falls back to a real address', 0 === strpos( $u, home_url( '/' ) ), $u );
update_option( ICISB_SETTINGS_OPTION, is_array( $old_settings ) ? $old_settings : array() );

// Lists.
$all = wp_list_pluck( icisb_get_services(), 'id' );
t( 'list has published', in_array( $a, $all, true ) && in_array( $b, $all, true ) && in_array( $p, $all, true ) );
t( 'list skips draft', ! in_array( $d, $all, true ) );
$only = wp_list_pluck( icisb_get_services( array( 'type' => 'corporate' ) ), 'id' );
t( 'type filter', in_array( $b, $only, true ) && ! in_array( $a, $only, true ) );
t( 'ids order kept', array( $p, $a ) === wp_list_pluck( icisb_get_services( array( 'ids' => array( $p, $a ) ) ), 'id' ) );
t( 'empty ids empty', array() === icisb_get_services( array( 'ids' => array() ) ) );
t( 'per_page limit', 1 === count( icisb_get_services( array( 'per_page' => 1 ) ) ) );
$p1 = icisb_get_services( array( 'per_page' => 1, 'paged' => 1 ) );
$p2 = icisb_get_services( array( 'per_page' => 1, 'paged' => 2 ) );
t( 'paged differs', $p1 && $p2 && $p1[0]['id'] !== $p2[0]['id'] );

// Single page and hub.
$host = array( 'Host: ' . wp_parse_url( home_url(), PHP_URL_HOST ) );
$get  = static function ( $url ) {
	$res = wp_remote_get( set_url_scheme( str_replace( home_url(), 'http://127.0.0.1:10004', $url ), 'http' ), array( 'headers' => array( 'Host' => 'ici-local.local' ), 'timeout' => 20 ) );

	return is_wp_error( $res ) ? array( 0, $res->get_error_message() ) : array( wp_remote_retrieve_response_code( $res ), wp_remote_retrieve_body( $res ) );
};
flush_rewrite_rules( false );
list( $code, $body ) = $get( get_permalink( $a ) );
t( 'single consultancy 200', 200 === $code, (string) $code );
t( 'single shows title', false !== strpos( $body, 'ZZ Alpha' ) );
list( $code, $body ) = $get( get_post_type_archive_link( 'icisb_corporate' ) );
t( 'corporate hub 200', 200 === $code, (string) $code );
t( 'hub lists published', false !== strpos( $body, 'ZZ Gamma' ) );

// Shortcode.
$html = do_shortcode( '[icisb_services type="corporate" limit="10"]' );
t( 'shortcode shows corporate', false !== strpos( $html, 'ZZ Beta' ) && false === strpos( $html, 'ZZ Alpha' ) );
t( 'shortcode skips draft', false === strpos( do_shortcode( '[icisb_services]' ), 'ZZ Draft' ) );
t( 'shortcode template whitelisted', in_array( 'services/card.php', icisb_template_names(), true ) );

// Admin columns exist.
require_once ICISB_CORE_DIR . 'includes/services/admin-columns.php';
$cols = apply_filters( 'manage_icisb_consultancy_posts_columns', array( 'title' => 'Title' ) );
t( 'summary and price columns', count( $cols ) >= 3 );

foreach ( $ids as $id ) {
	wp_delete_post( $id, true );
}

} )();
