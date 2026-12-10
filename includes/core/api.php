<?php
/**
 * Contract functions the theme calls. Loads on every request, keep it small.
 * All return plain data, never HTML.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Company contact details. Values are plain text, escape them on output.
 *
 * @return array
 */
function icisb_get_site_details() {
	$settings = icisb_get_settings();
	$details  = array();

	foreach ( array( 'company_name', 'parent_name', 'email_general', 'email_training', 'phone_mobile', 'phone_office', 'address', 'office_hours', 'website', 'map_url' ) as $key ) {
		$details[ $key ] = (string) $settings[ $key ];
	}

	if ( '' === $details['website'] ) {
		$details['website'] = home_url( '/' );
	}

	$page = (int) $settings['privacy_policy_page'];

	$details['socials']            = array_filter( $settings['socials'] );
	$details['privacy_policy_url'] = $page && 'publish' === get_post_status( $page ) ? (string) get_permalink( $page ) : '';
	$details['privacy_approved']   = (bool) $settings['privacy_approved'];

	return $details;
}

/**
 * Programmes that match the filters.
 *
 * @param array $args category, type, mode, month, featured, open_only, per_page, paged, search.
 * @return array Keys items, total, pages.
 */
function icisb_get_programmes( array $args = array() ) {
	return icisb_query_programmes( $args );
}

/**
 * One published programme.
 *
 * @param int $id Programme ID.
 * @return array|null
 */
function icisb_get_programme( int $id ) {
	$post = $id ? get_post( $id ) : null;

	if ( ! $post || 'icisb_programme' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
		return null;
	}

	return icisb_build_programme_item( $post );
}

/**
 * Values for the programme filters.
 *
 * @return array Keys categories, types, modes, months.
 */
function icisb_get_programme_filter_options() {
	return icisb_programme_filters();
}

/**
 * Whether the superadmin approved an image. The approval screen comes in step 9.
 *
 * @param int $attachment_id Attachment ID.
 * @return bool
 */
function icisb_image_is_approved( int $attachment_id ) {
	return $attachment_id > 0 && (bool) get_post_meta( $attachment_id, '_icisb_approved', true );
}

/**
 * Events, earliest first.
 *
 * @param array $args from, to (Y-m-d), limit, category.
 * @return array
 */
function icisb_get_events( array $args = array() ) {
	return icisb_query_events( $args );
}

/**
 * Event details of one published post.
 *
 * @param int $post_id Post ID.
 * @return array|null
 */
function icisb_get_post_event( int $post_id ) {
	$post = $post_id ? get_post( $post_id ) : null;

	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
		return null;
	}

	return icisb_build_event_item( $post );
}

/**
 * Approved partners and clients.
 *
 * @param array $args type (client, partner or empty), sector (slug).
 * @return array
 */
function icisb_get_partners( array $args = array() ) {
	return icisb_query_partners( $args );
}

/**
 * Fields of a form.
 *
 * @param string $form register, corporate or general.
 * @return array
 */
function icisb_get_form_schema( string $form ) {
	return icisb_build_form_schema( $form );
}

/**
 * Hidden inputs for a form. The only HTML the plugin gives the front end.
 *
 * @param string $form Form key.
 * @return string
 */
function icisb_form_hidden_fields( string $form ) {
	return icisb_build_hidden_fields( $form );
}

/**
 * Result of the last submit.
 *
 * @param string $form Form key.
 * @return array Keys status, message, errors, old.
 */
function icisb_get_form_result( string $form ) {
	return icisb_read_form_result( $form );
}

/**
 * Where the theme posts forms.
 *
 * @return string
 */
function icisb_form_action_url() {
	return admin_url( 'admin-post.php' );
}

/**
 * One published consultancy service or corporate training offer.
 *
 * @param int $id Post ID.
 * @return array|null
 */
function icisb_get_service( int $id ) {
	require_once ICISB_CORE_DIR . 'includes/services/query.php';

	return icisb_query_service( $id );
}

/**
 * Published services, by title or in the order of the ids given.
 *
 * @param array $args type (consultancy, corporate or empty), per_page, paged, ids.
 * @return array List of service items.
 */
function icisb_get_services( array $args = array() ) {
	require_once ICISB_CORE_DIR . 'includes/services/query.php';

	return icisb_query_services( $args );
}

/**
 * The ordered field list of a service type, so the theme can print fields it does
 * not know about yet.
 *
 * @param string $type consultancy or corporate.
 * @return array Field name => definition (label, hint, type, options, fields and so on).
 */
function icisb_get_service_fields( string $type ) {
	$types = array(
		'consultancy' => 'icisb_consultancy',
		'corporate'   => 'icisb_corporate',
	);

	if ( ! isset( $types[ $type ] ) ) {
		return array();
	}

	require_once ICISB_CORE_DIR . 'includes/services/fields.php';

	return icisb_service_fields( $types[ $type ] );
}

/**
 * Published people, by sort order then name.
 *
 * @param array $args group (slug).
 * @return array List of person items.
 */
function icisb_get_people( array $args = array() ) {
	require_once ICISB_CORE_DIR . 'includes/people/query.php';

	return icisb_query_people( $args );
}
