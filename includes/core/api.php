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
