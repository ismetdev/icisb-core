<?php
/**
 * Service field engine tests. Run through tests/run.php.
 *
 * The real post types arrive in a later step, so this file registers temporary
 * ones for its own run when they do not exist yet.
 *
 * @package ICISB_Core
 */

// phpcs:disable WordPress -- command line test script.

require_once ICISB_CORE_DIR . 'includes/admin/media-field.php';
require_once ICISB_CORE_DIR . 'includes/services/meta-box.php';
require_once ICISB_CORE_DIR . 'includes/services/save.php';

// Local scope, so the test variables never replace WordPress globals such as $post.
( static function () {

$temporary = array();

foreach ( icisb_service_post_types() as $type ) {
	if ( ! post_type_exists( $type ) ) {
		register_post_type( $type, array( 'public' => false, 'show_ui' => true, 'supports' => array( 'title' ) ) );
		$temporary[] = $type;
	}
}

$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
$admin  = $admins ? $admins[0]->ID : 1;
wp_set_current_user( $admin );

$posts = array();
$post  = static function ( $type = 'icisb_consultancy', $title = 'ZZ Field Test' ) use ( &$posts ) {
	$id      = wp_insert_post( array( 'post_type' => $type, 'post_status' => 'draft', 'post_title' => $title ) );
	$posts[] = $id;

	return $id;
};

/**
 * Save like the edit screen does: the nonce, slashed values, then wp_update_post.
 */
$save = static function ( $id, array $svc, array $core = array(), $status = 'draft', $nonce = true ) {
	$_POST = wp_slash(
		array_merge(
			$nonce ? array( 'icisb_service_nonce' => wp_create_nonce( 'icisb_service_save' ) ) : array(),
			array( 'icisb_svc' => $svc )
		)
	);

	$args = array_merge(
		array(
			'ID'           => $id,
			'post_status'  => $status,
			'post_title'   => 'ZZ Field Test',
			'post_excerpt' => '',
			'post_content' => '',
		),
		$core
	);

	wp_update_post( wp_slash( $args ) );
	$_POST = array();
	clean_post_cache( $id );

	return get_post( $id );
};

try {
	// Registry.
	$consultancy = icisb_service_fields( 'icisb_consultancy' );
	$corporate   = icisb_service_fields( 'icisb_corporate' );

	t( 'registry has the PRD fields in order', array_keys( $consultancy ) === array( 'summary', 'hero_image', 'overview', 'benefits', 'audience', 'deliverables', 'faq', 'related', 'price_amount', 'price_unit', 'price_quote', 'cta_text', 'cta_url', 'extra_content' ), implode( ',', array_keys( $consultancy ) ) );
	t( 'corporate has format and duration, consultancy does not', isset( $corporate['format'], $corporate['duration'] ) && ! isset( $consultancy['format'] ) && ! isset( $consultancy['duration'] ) );
	t( 'required are summary and overview', array( 'summary', 'overview' ) === array_keys( array_filter( wp_list_pluck( $consultancy, 'required' ) ) ) );
	t( 'summary uses the excerpt, extra content uses the content', 'excerpt' === $consultancy['summary']['storage'] && 'content' === $consultancy['extra_content']['storage'] );
	t( 'contract function matches the registry', icisb_get_service_fields( 'consultancy' ) === $consultancy && icisb_get_service_fields( 'corporate' ) === $corporate );
	t( 'contract function refuses an unknown type', array() === icisb_get_service_fields( 'evil' ) );

	// A field added by one registry entry, plus entries that must be refused.
	$extra = static function ( $fields ) {
		$fields[] = array( 'name' => 'zz_note', 'label' => 'ZZ Note', 'type' => 'text', 'hint' => 'A test field.' );
		$fields[] = array( 'name' => 'zz_number', 'label' => 'ZZ Number', 'type' => 'number', 'types' => array( 'icisb_consultancy' ) );
		$fields[] = array( 'name' => 'zz_select', 'label' => 'ZZ Select', 'type' => 'select', 'options' => array( 'a' => 'Alpha', 'b' => 'Beta' ) );
		$fields[] = array( 'name' => 'Bad Name!', 'label' => 'Bad', 'type' => 'text' );
		$fields[] = array( 'name' => 'zz_unknown', 'label' => 'Unknown type', 'type' => 'laser' );
		$fields[] = array( 'name' => 'summary', 'label' => 'Duplicate summary', 'type' => 'text' );
		$fields[] = array( 'name' => 'title', 'label' => 'Title', 'type' => 'text' );
		$fields[] = array( 'name' => 'zz_empty_select', 'label' => 'No options', 'type' => 'select' );
		$fields[] = 'not an array';

		return $fields;
	};

	add_filter( 'icisb_service_fields', $extra );
	$with = icisb_service_fields( 'icisb_consultancy' );

	t( 'one registry entry adds a field', isset( $with['zz_note'], $with['zz_select'], $with['zz_number'] ) );
	t( 'a field limited to one type stays there', ! isset( icisb_service_fields( 'icisb_corporate' )['zz_number'] ) );
	t( 'bad entries are dropped', ! isset( $with['Bad Name!'], $with['zz_unknown'], $with['title'], $with['zz_empty_select'] ) && 'Duplicate summary' !== $with['summary']['label'] );
	t( 'new field reaches the contract function', isset( icisb_get_service_fields( 'consultancy' )['zz_note'] ) );

	$id = $post();

	ob_start();
	icisb_service_meta_box( get_post( $id ) );
	$html = ob_get_clean();

	t( 'new field appears in the admin box', false !== strpos( $html, 'name="icisb_svc[zz_note]"' ) && false !== strpos( $html, 'ZZ Note' ) );
	t( 'box has nonce, counters, repeater template and required marks', false !== strpos( $html, 'icisb_service_nonce' ) && false !== strpos( $html, 'data-icisb-counter' ) && false !== strpos( $html, 'icisb-row-template' ) && false !== strpos( $html, 'icisb-required' ) );
	t( 'box keeps the PRD order', strpos( $html, 'icisb_svc_summary' ) < strpos( $html, 'icisb_svc_overview' ) && strpos( $html, 'icisb_svc_overview' ) < strpos( $html, 'icisb_svc_faq' ) && strpos( $html, 'icisb_svc_faq' ) < strpos( $html, 'icisb_svc_price_amount' ) );
	t( 'summary uses the excerpt name, extra content the content name', false !== strpos( $html, 'name="excerpt"' ) && false !== strpos( $html, 'name="content"' ) );

	// Save every field type, then read it back.
	$images = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ) );
	$image  = $images ? $images[0] : 0;
	$other  = $post( 'icisb_corporate', 'ZZ Related One' );
	$third  = $post( 'icisb_consultancy', 'ZZ Related Two' );
	wp_update_post( array( 'ID' => $other, 'post_status' => 'publish' ) );
	wp_update_post( array( 'ID' => $third, 'post_status' => 'publish' ) );
	$page = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'ZZ Page', 'post_status' => 'draft' ) );
	$posts[] = $page;

	$faq = array();

	for ( $i = 0; $i < 25; $i++ ) {
		$faq[] = array( 'question' => "Q$i <b>bold</b>", 'answer' => "A$i" );
	}

	array_splice( $faq, 1, 0, array( array( 'question' => '', 'answer' => '' ) ) );

	$svc = array(
		'hero_image'   => (string) $image,
		'overview'     => '<p>Hello <a href="https://example.com">link</a></p><script>alert(1)</script><img src=x onerror=alert(1)>',
		'benefits'     => array( array( 'title' => 'One <i>x</i>', 'text' => "Line\nbreak" ), array( 'title' => '', 'text' => '' ), array( 'title' => 'Two', 'text' => '' ) ),
		'audience'     => '<p>Managers</p>',
		'deliverables' => array( array( 'title' => 'Report', 'text' => 'A report.' ) ),
		'faq'          => $faq,
		'related'      => array( (string) $other, (string) $other, (string) $id, (string) $page, '0', 'abc', (string) $third, '999999', (string) $other ),
		'price_amount' => 'RM 1,234.5',
		'price_unit'   => 'per pax',
		'price_quote'  => '1',
		'cta_text'     => 'Talk to us',
		'cta_url'      => 'javascript:alert(1)',
		'zz_note'      => "<b>Tom's</b> \"quote\" \\ back",
		'zz_number'    => '12.50',
		'zz_select'    => 'b',
	);

	$core = array(
		'post_excerpt' => '<b>Short</b> summary with "quotes" and a backslash \\ here. Terima kasih, 谢谢.',
		'post_content' => '<p>Extra</p><script>bad()</script>',
	);

	$saved = $save( $id, $svc, $core );
	$v     = icisb_service_get_values( $id );

	t( 'summary: tags removed, quotes and backslash kept', 'Short summary with "quotes" and a backslash \\ here. Terima kasih, 谢谢.' === $saved->post_excerpt, $saved->post_excerpt );
	t( 'overview: safe HTML kept, script and handlers removed', false !== strpos( $v['overview'], '<a href="https://example.com">' ) && false === strpos( $v['overview'], 'script' ) && false === strpos( $v['overview'], 'onerror' ), $v['overview'] );
	t( 'extra content: script removed', false === strpos( $saved->post_content, 'script' ) && false !== strpos( $saved->post_content, '<p>Extra</p>' ), $saved->post_content );
	t( 'image saved when it is an image', $image ? $image === $v['hero_image'] : true );
	t( 'benefits: tags stripped, empty row dropped, order kept', array( array( 'title' => 'One x', 'text' => "Line\nbreak" ), array( 'title' => 'Two', 'text' => '' ) ) === $v['benefits'], wp_json_encode( $v['benefits'] ) );
	t( 'faq: capped at 20 rows, empty row dropped, order kept', 20 === count( $v['faq'] ) && 'Q0 bold' === $v['faq'][0]['question'] && 'Q1 bold' === $v['faq'][1]['question'], wp_json_encode( array_slice( $v['faq'], 0, 2 ) ) );
	t( 'related: unique, no self, no page, no junk, max 3', array( $other, $third ) === $v['related'], wp_json_encode( $v['related'] ) );
	t( 'money: RM and commas handled', '1234.50' === $v['price_amount'], $v['price_amount'] );
	t( 'text and checkbox saved', 'per pax' === $v['price_unit'] && true === $v['price_quote'] && 'Talk to us' === $v['cta_text'] );
	t( 'url: javascript refused', '' === $v['cta_url'], $v['cta_url'] );
	t( 'registry-only text field saved with quotes and backslash', "Tom's \"quote\" \\ back" === $v['zz_note'], $v['zz_note'] );
	t( 'number and select saved', '12.5' === $v['zz_number'] && 'b' === $v['zz_select'], wp_json_encode( array( $v['zz_number'], $v['zz_select'] ) ) );
	t( 'registry-only field is stored as post meta', 'zz_note' !== '' && '' !== get_post_meta( $id, '_icisb_svc_zz_note', true ) );
	t( 'repeater is stored as readable JSON', is_array( json_decode( get_post_meta( $id, '_icisb_svc_benefits', true ), true ) ) );

	// Values that must be refused or cleared.
	$save(
		$id,
		array(
			'hero_image'   => '999999',
			'price_amount' => '-5',
			'cta_url'      => '/contact/',
			'zz_number'    => 'abc',
			'zz_select'    => 'evil',
			'benefits'     => 'not a list',
			'related'      => 'nope',
		),
		$core
	);
	$v = icisb_service_get_values( $id );

	t( 'missing image refused', 0 === $v['hero_image'] );
	t( 'negative money refused', '' === $v['price_amount'] );
	t( 'site path allowed in a link', '/contact/' === $v['cta_url'] );
	t( 'text in a number refused, bad select refused', '' === $v['zz_number'] && '' === $v['zz_select'] );
	t( 'wrong shapes become empty lists', array() === $v['benefits'] && array() === $v['related'] );
	t( 'unticked box clears the meta row', false === $v['price_quote'] && '' === get_post_meta( $id, '_icisb_svc_price_quote', true ) );
	t( 'an empty value removes the meta row', '' === get_post_meta( $id, '_icisb_svc_zz_note', true ) );

	// Corporate fields.
	$corp = $post( 'icisb_corporate', 'ZZ Corporate' );
	$save( $corp, array( 'format' => array( 'online', 'evil', 'physical' ), 'duration' => '2 days' ), array( 'post_excerpt' => 'S' ) );
	$cv = icisb_service_get_values( $corp );
	t( 'multi-choice keeps valid values in option order', array( 'physical', 'online' ) === $cv['format'], wp_json_encode( $cv['format'] ) );
	t( 'corporate values have no consultancy-only keys', ! isset( $cv['zz_number'] ) && '2 days' === $cv['duration'] );

	// Length limit.
	$long  = str_repeat( 'a', 400 );
	$saved = $save( $id, array(), array( 'post_excerpt' => $long ) );
	t( 'summary is cut at twice the advised length', 320 === strlen( $saved->post_excerpt ), strlen( $saved->post_excerpt ) );

	// Required fields keep a service from going live.
	delete_transient( 'icisb_svc_missing_' . $admin );
	$saved = $save( $id, array( 'overview' => '' ), array( 'post_excerpt' => '' ), 'publish' );
	t( 'publishing without summary or overview becomes a draft', 'draft' === $saved->post_status, $saved->post_status );
	$missing = get_transient( 'icisb_svc_missing_' . $admin );
	t( 'the notice names the missing fields', is_array( $missing ) && in_array( 'One-line summary', $missing, true ) && in_array( 'Overview', $missing, true ), wp_json_encode( $missing ) );
	delete_transient( 'icisb_svc_missing_' . $admin );

	$saved = $save( $id, array( 'overview' => '<p>Done</p>' ), array( 'post_excerpt' => 'A summary.' ), 'publish' );
	t( 'a complete service can publish', 'publish' === $saved->post_status, $saved->post_status );

	// Price warning logic: neither price nor quote.
	t( 'no price and no quote is detectable', icisb_service_value_is_empty( icisb_service_get_value( $id, icisb_service_fields( 'icisb_consultancy' )['price_amount'] ) ) && icisb_service_value_is_empty( icisb_service_get_value( $id, icisb_service_fields( 'icisb_consultancy' )['price_quote'] ) ) );

	// Security: no nonce, no rights.
	$before = get_post( $id )->post_excerpt;
	$saved  = $save( $id, array( 'zz_note' => 'HACKED' ), array( 'post_excerpt' => 'Changed without nonce' ), 'publish', false );
	t( 'no nonce: fields are not saved', 'HACKED' !== get_post_meta( $id, '_icisb_svc_zz_note', true ) );

	wp_set_current_user( 0 );
	$save( $id, array( 'zz_note' => 'ANON' ), array( 'post_excerpt' => $before ), 'publish' );
	t( 'no rights: fields are not saved', 'ANON' !== get_post_meta( $id, '_icisb_svc_zz_note', true ) );
	wp_set_current_user( $admin );

	remove_filter( 'icisb_service_fields', $extra );
	t( 'removing the entry removes the field', ! isset( icisb_service_fields( 'icisb_consultancy' )['zz_note'] ) );
} finally {
	foreach ( $posts as $post_id ) {
		wp_delete_post( $post_id, true );
	}

	foreach ( $temporary as $type ) {
		unregister_post_type( $type );
	}

	delete_transient( 'icisb_svc_missing_' . $admin );
	$_POST = array();
	wp_set_current_user( 0 );
}
} )();
