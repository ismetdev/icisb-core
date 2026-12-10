<?php
/**
 * Form and event additions of version 2. Run through tests/run.php.
 *
 * @package ICISB_Core
 */

// phpcs:disable WordPress -- command line test script.

require_once ICISB_CORE_DIR . 'includes/shortcodes/forms.php';

( static function () {

$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
wp_set_current_user( $admins ? $admins[0]->ID : 1 );

$ids = array();
$mk  = static function ( $type, $title, $status = 'publish' ) use ( &$ids ) {
	$id    = wp_insert_post( array( 'post_type' => $type, 'post_status' => $status, 'post_title' => $title ) );
	$ids[] = $id;

	return $id;
};

$cons  = $mk( 'icisb_consultancy', 'ZZ Consult Service' );
$corp  = $mk( 'icisb_corporate', 'ZZ Corporate Offer' );
$draft = $mk( 'icisb_corporate', 'ZZ Draft Offer', 'draft' );

$old_settings = get_option( ICISB_SETTINGS_OPTION );
$settings     = is_array( $old_settings ) ? $old_settings : array();

// Event register link.
$post = $mk( 'post', 'ZZ Event Post' );
update_post_meta( $post, '_icisb_is_event', '1' );
update_post_meta( $post, '_icisb_event_start', '2099-01-10' );
$event = icisb_get_post_event( $post );
t( 'event register_url key exists and empty', is_array( $event ) && array_key_exists( 'register_url', $event ) && '' === $event['register_url'] );
update_post_meta( $post, '_icisb_event_register_url', 'https://example.test/register' );
t( 'event register_url returned', 'https://example.test/register' === icisb_get_post_event( $post )['register_url'] );
t( 'event in list has register_url', in_array( 'https://example.test/register', wp_list_pluck( icisb_get_events( array( 'from' => '2099-01-01' ) ), 'register_url' ), true ) );

// Topic suggestions on the corporate form.
$topic = null;
foreach ( icisb_get_form_schema( 'corporate' ) as $field ) {
	if ( 'training_topic' === $field['name'] ) {
		$topic = $field;
	}
}
t( 'topic stays a text field', $topic && 'text' === $topic['type'] );
t( 'topic suggestions have published titles', $topic && isset( $topic['options']['ZZ Corporate Offer'] ) && ! isset( $topic['options']['ZZ Draft Offer'] ) );
$html = icisb_get_template( 'forms/field.php', array( 'field' => $topic, 'id' => 'x-topic', 'value' => '', 'error' => '' ) );
t( 'topic renders datalist', false !== strpos( $html, '<datalist id="x-topic-list">' ) && false !== strpos( $html, 'list="x-topic-list"' ) && false !== strpos( $html, 'ZZ Corporate Offer' ) );

// ?service= preselect.
$_GET['service'] = (string) $corp;
t( 'corporate topic preselected', 'ZZ Corporate Offer' === icisb_read_form_result( 'corporate' )['old']['training_topic'] );
t( 'general type for corporate offer', 'training' === icisb_read_form_result( 'general' )['old']['enquiry_type'] );
t( 'register form ignores service', array() === icisb_read_form_result( 'register' )['old'] );
t( 'hidden service field on corporate', false !== strpos( icisb_form_hidden_fields( 'corporate' ), 'name="icisb_service" value="' . $corp . '"' ) );
t( 'no hidden service on register', false === strpos( icisb_form_hidden_fields( 'register' ), 'icisb_service' ) );
$_GET['service'] = (string) $cons;
t( 'general type for consultancy', 'consultancy' === icisb_read_form_result( 'general' )['old']['enquiry_type'] );
$_GET['service'] = (string) $draft;
t( 'draft service ignored', ! isset( icisb_read_form_result( 'corporate' )['old']['training_topic'] ) && false === strpos( icisb_form_hidden_fields( 'corporate' ), 'icisb_service' ) );
$_GET['service'] = '<script>';
t( 'junk service ignored', array() === icisb_read_form_result( 'corporate' )['old'] );
$_GET['service'] = array( '1' );
t( 'array service ignored', array() === icisb_read_form_result( 'corporate' )['old'] );
unset( $_GET['service'] );

// Sending: entry and email name the service.
$settings['rate_limit'] = 500;
update_option( ICISB_SETTINGS_OPTION, $settings );
$mails = array();
$spy   = static function ( $pre, $atts ) use ( &$mails ) {
	$mails[] = $atts;

	return true;
};
add_filter( 'pre_wp_mail', $spy, 10, 2 );

$input = static function ( $extra = array() ) {
	return $extra + array(
		'icisb_token'    => icisb_sign_time( 'token', time() ),
		'icisb_time'     => icisb_sign_time( 'time', time() - 30 ),
		'icisb_website'  => '',
		'full_name'      => 'Test Person',
		'email'          => 'person@example.test',
		'enquiry_type'   => 'consultancy',
		'message'        => 'Hello',
		'consent'        => '1',
	);
};

$res = icisb_process_form( 'general', $input( array( 'icisb_service' => (string) $cons ) ) );
t( 'general send ok', 'sent' === $res['status'], wp_json_encode( $res ) );
t( 'no redirect key when no page set', ! isset( $res['redirect'] ) );
t( 'email names the service', $mails && false !== strpos( $mails[0]['message'], 'Service page: ZZ Consult Service' ) );
$entry = get_posts( array( 'post_type' => 'icisb_entry', 'post_status' => 'private', 'numberposts' => 1, 'orderby' => 'ID', 'order' => 'DESC' ) );
$ids[] = $entry ? $entry[0]->ID : 0;
t( 'entry stores service id', $entry && (int) $cons === (int) get_post_meta( $entry[0]->ID, '_icisb_service_id', true ) );

$mails = array();
$res   = icisb_process_form( 'general', $input( array( 'icisb_service' => (string) $draft ) ) );
$last  = get_posts( array( 'post_type' => 'icisb_entry', 'post_status' => 'private', 'numberposts' => 1, 'orderby' => 'ID', 'order' => 'DESC' ) );
$ids[] = $last ? $last[0]->ID : 0;
t( 'draft service not recorded', $mails && false === strpos( $mails[0]['message'], 'Service page' ) && '' === (string) get_post_meta( $last[0]->ID, '_icisb_service_id', true ) );

$mails = array();
icisb_process_form( 'general', $input() );
$last  = get_posts( array( 'post_type' => 'icisb_entry', 'post_status' => 'private', 'numberposts' => 1, 'orderby' => 'ID', 'order' => 'DESC' ) );
$ids[] = $last ? $last[0]->ID : 0;
t( 'plain send has no service line', $mails && false === strpos( $mails[0]['message'], 'Service page' ) );

// After sending, go to page.
$page   = $mk( 'page', 'ZZ Thank You' );
$page2  = $mk( 'page', 'ZZ Thanks Draft', 'draft' );
$settings['done_page_general'] = $page;
update_option( ICISB_SETTINGS_OPTION, $settings );
$res    = icisb_process_form( 'general', $input() );
$last   = get_posts( array( 'post_type' => 'icisb_entry', 'post_status' => 'private', 'numberposts' => 1, 'orderby' => 'ID', 'order' => 'DESC' ) );
$ids[]  = $last ? $last[0]->ID : 0;
t( 'redirect returned when page set', 'sent' === $res['status'] && get_permalink( $page ) === ( $res['redirect'] ?? '' ), wp_json_encode( $res ) );
$res    = icisb_process_form( 'corporate', array( 'icisb_website' => '' ) + $input() );
t( 'other form has no redirect', ! isset( $res['redirect'] ) );
$settings['done_page_general'] = $page2;
update_option( ICISB_SETTINGS_OPTION, $settings );
t( 'draft page gives no redirect', '' === icisb_form_after_send_url( 'general' ) );
$settings['done_page_general'] = 0;
update_option( ICISB_SETTINGS_OPTION, $settings );
t( 'no page, no redirect', '' === icisb_form_after_send_url( 'general' ) );

// Errors never redirect.
$settings['done_page_general'] = $page;
update_option( ICISB_SETTINGS_OPTION, $settings );
$res = icisb_process_form( 'general', $input( array( 'email' => 'bad' ) ) );
t( 'error has no redirect', 'error' === $res['status'] && ! isset( $res['redirect'] ) );

// Settings save keeps only real pages.
require_once ICISB_CORE_DIR . 'includes/admin/settings.php';
$clean = icisb_sanitize_settings( array( 'done_page_general' => (string) $page, 'done_page_register' => (string) $cons ) );
t( 'settings keep a real page', $page === $clean['done_page_general'] );
t( 'settings drop a non page', 0 === $clean['done_page_register'] );

remove_filter( 'pre_wp_mail', $spy, 10 );
update_option( ICISB_SETTINGS_OPTION, is_array( $old_settings ) ? $old_settings : array() );
delete_transient( 'icisb_rate_send_' . substr( hash_hmac( 'sha256', (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ), wp_salt() ), 0, 32 ) );

foreach ( $ids as $id ) {
	if ( $id ) {
		wp_delete_post( $id, true );
	}
}

} )();
