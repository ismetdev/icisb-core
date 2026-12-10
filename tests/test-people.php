<?php
/**
 * People tests. Run through tests/run.php.
 *
 * @package ICISB_Core
 */

// phpcs:disable WordPress -- command line test script.

( static function () {

require_once ICISB_CORE_DIR . 'includes/people/meta-box.php';

$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
wp_set_current_user( $admins ? $admins[0]->ID : 1 );

$type = get_post_type_object( 'icisb_person' );
t( 'person type exists', (bool) $type );
t( 'not public', $type && ! $type->public && ! $type->publicly_queryable && $type->exclude_from_search && false === $type->rewrite );
t( 'group taxonomy exists', taxonomy_exists( 'icisb_person_group' ) );

foreach ( array( 'board-of-directors', 'management', 'consultants' ) as $slug ) {
	t( 'seeded group ' . $slug, (bool) get_term_by( 'slug', $slug, 'icisb_person_group' ) );
}

$roles = wp_roles()->roles;
t( 'content editor manages people', ! empty( $roles['icisb_news_editor']['capabilities']['edit_icisb_people'] ) && ! empty( $roles['icisb_news_editor']['capabilities']['publish_icisb_people'] ) );
t( 'training manager does not', empty( $roles['icisb_programme_manager']['capabilities']['edit_icisb_people'] ) );
t( 'admin manages people', ! empty( $roles['administrator']['capabilities']['edit_icisb_people'] ) );

$board = get_term_by( 'slug', 'board-of-directors', 'icisb_person_group' );
$mgmt  = get_term_by( 'slug', 'management', 'icisb_person_group' );
$ids   = array();
$mk    = static function ( $title, $order, $term, $status = 'publish' ) use ( &$ids ) {
	$id = wp_insert_post( array( 'post_type' => 'icisb_person', 'post_status' => $status, 'post_title' => $title, 'menu_order' => $order ) );
	wp_set_object_terms( $id, array( $term->term_id ), 'icisb_person_group' );
	$ids[] = $id;

	return $id;
};

$c = $mk( 'ZZ Charlie', 3, $board );
$a = $mk( 'ZZ Alice', 1, $board );
$b = $mk( 'ZZ Bob', 2, $mgmt );
$d = $mk( 'ZZ Draft', 0, $board, 'draft' );
update_post_meta( $a, '_icisb_position', 'Chief Executive Officer' );
update_post_meta( $a, '_icisb_bio', 'Short <b>bio</b>' );
update_post_meta( $a, '_icisb_linkedin_url', 'https://www.linkedin.com/in/zz' );

$list = icisb_get_people();
$mine = array_values( array_filter( $list, static function ( $i ) {
	return 0 === strpos( $i['name'], 'ZZ ' );
} ) );
t( 'order respected', array( 'ZZ Alice', 'ZZ Bob', 'ZZ Charlie' ) === wp_list_pluck( $mine, 'name' ), wp_json_encode( wp_list_pluck( $mine, 'name' ) ) );
t( 'draft hidden', ! in_array( 'ZZ Draft', wp_list_pluck( $list, 'name' ), true ) );

$only = icisb_get_people( array( 'group' => 'board-of-directors' ) );
$names = wp_list_pluck( $only, 'name' );
t( 'group filter', in_array( 'ZZ Alice', $names, true ) && ! in_array( 'ZZ Bob', $names, true ) );
t( 'unknown group empty', array() === icisb_get_people( array( 'group' => 'nope' ) ) );

$item = $mine[0];
t( 'item keys', array( 'id', 'name', 'position', 'group', 'photo_id', 'bio', 'linkedin_url', 'order' ) === array_keys( $item ) );
t( 'item values', 'Chief Executive Officer' === $item['position'] && 'board-of-directors' === $item['group']['slug'] && 'Board of Directors' === $item['group']['name'] && 1 === $item['order'] );
t( 'bio plain text', 'Short bio' === $item['bio'] );

// Photo only once approved.
$att = wp_insert_attachment( array( 'post_title' => 'zz', 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ) );
$ids[] = $att;
update_post_meta( $a, '_icisb_photo_id', $att );
t( 'photo hidden until approved', 0 === icisb_get_people()[ array_search( $a, wp_list_pluck( icisb_get_people(), 'id' ), true ) ]['photo_id'] );
update_post_meta( $att, '_icisb_approved', '1' );
t( 'photo shown when approved', $att === icisb_get_people()[ array_search( $a, wp_list_pluck( icisb_get_people(), 'id' ), true ) ]['photo_id'] );

// Not reachable by URL or search.
$get = static function ( $path ) {
	$res = wp_remote_get( 'http://127.0.0.1:10004' . $path, array( 'headers' => array( 'Host' => 'ici-local.local' ), 'timeout' => 20, 'redirection' => 0 ) );

	return is_wp_error( $res ) ? array( 0, '' ) : array( wp_remote_retrieve_response_code( $res ), wp_remote_retrieve_body( $res ) );
};
list( $code, $body ) = $get( '/?p=' . $a . '&post_type=icisb_person' );
t( 'person page shows no person', false === strpos( $body, 'ZZ Alice' ) );
$search = new WP_Query( array( 's' => 'ZZ Alice', 'post_type' => 'any', 'fields' => 'ids' ) );
t( 'not in search', ! in_array( $a, $search->posts, true ) );
list( $code, $body ) = $get( '/wp-sitemap.xml' );
t( 'not in core sitemap', false === strpos( $body, 'icisb_person' ) );
list( $code, $body ) = $get( '/sitemap_index.xml' );
t( 'not in yoast sitemap', false === strpos( $body, 'person' ) );

// Save routine cleans values.
$_POST = wp_slash(
	array(
		'icisb_person_nonce' => wp_create_nonce( 'icisb_person_save' ),
		'icisb_person'       => array(
			'position'     => '<b>Director</b>',
			'group'        => (string) $mgmt->term_id,
			'bio'          => str_repeat( 'x', 900 ),
			'linkedin_url' => 'javascript:alert(1)',
			'photo_id'     => (string) $c,
		),
	)
);
wp_update_post( array( 'ID' => $c, 'post_title' => 'ZZ Charlie' ) );
$_POST = array();
t( 'position cleaned', 'Director' === get_post_meta( $c, '_icisb_position', true ) );
t( 'bio capped', mb_strlen( (string) get_post_meta( $c, '_icisb_bio', true ) ) <= 600 );
t( 'bad linkedin dropped', '' === get_post_meta( $c, '_icisb_linkedin_url', true ) );
t( 'non image photo rejected', 0 === (int) get_post_meta( $c, '_icisb_photo_id', true ) );
t( 'group changed', $mgmt->term_id === wp_get_object_terms( $c, 'icisb_person_group', array( 'fields' => 'ids' ) )[0] );

// Without the nonce nothing is saved.
$_POST = wp_slash( array( 'icisb_person' => array( 'position' => 'Hacked' ) ) );
wp_update_post( array( 'ID' => $c, 'post_title' => 'ZZ Charlie' ) );
$_POST = array();
t( 'no nonce, no save', 'Director' === get_post_meta( $c, '_icisb_position', true ) );

// Drag to reorder: the rows keep their numbers, in the new order.
$_POST = array( 'nonce' => wp_create_nonce( 'icisb_person_order' ), 'ids' => array( $c, $b, $a ) );
$_REQUEST = $_POST;
add_filter( 'wp_doing_ajax', '__return_true' );
$stop = static function () {
	return static function () {
		throw new RuntimeException( 'ajax done' );
	};
};
add_filter( 'wp_die_ajax_handler', $stop );
ob_start();
try {
	icisb_person_save_order();
} catch ( RuntimeException $e ) {
}
$out = ob_get_clean();
remove_filter( 'wp_die_ajax_handler', $stop );
remove_filter( 'wp_doing_ajax', '__return_true' );
$_POST = array();
$_REQUEST = array();
wp_cache_flush();
$mine = array_values( array_filter( icisb_get_people(), static function ( $i ) {
	return 0 === strpos( $i['name'], 'ZZ ' );
} ) );
t( 'reorder saved', array( 'ZZ Charlie', 'ZZ Bob', 'ZZ Alice' ) === wp_list_pluck( $mine, 'name' ), $out . wp_json_encode( wp_list_pluck( $mine, 'name' ) ) );

foreach ( $ids as $id ) {
	wp_delete_post( $id, true );
}

} )();
