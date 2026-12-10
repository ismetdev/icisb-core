<?php
/**
 * Small shared helpers.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a file belongs to this plugin.
 *
 * @param string $file Absolute file path.
 * @return bool
 */
function icisb_is_plugin_file( $file ) {
	return str_starts_with( wp_normalize_path( $file ), wp_normalize_path( ICISB_CORE_DIR ) );
}

/** Option that holds all plugin settings. */
const ICISB_SETTINGS_OPTION = 'icisb_settings';

/**
 * Social platforms with a settings field.
 *
 * @return array Key => label.
 */
function icisb_social_platforms() {
	return array(
		'facebook'  => 'Facebook',
		'instagram' => 'Instagram',
		'linkedin'  => 'LinkedIn',
		'x'         => 'X',
		'youtube'   => 'YouTube',
		'tiktok'    => 'TikTok',
	);
}

/**
 * Default settings. Contact details stay empty until staff confirm them.
 *
 * @return array
 */
function icisb_default_settings() {
	return array(
		'company_name'        => 'IIUM Consultancy and Innovation Sdn. Bhd.',
		'parent_name'         => 'IIUM Holdings Sdn. Bhd.',
		'email_general'       => '',
		'email_training'      => '',
		'phone_mobile'        => '',
		'phone_office'        => '',
		'address'             => '',
		'office_hours'        => '',
		'website'             => '',
		'map_url'             => '',
		'socials'             => array_fill_keys( array_keys( icisb_social_platforms() ), '' ),
		// Set on each site. Empty means the site admin email.
		'route_training'      => '',
		'route_general'       => '',
		'privacy_policy_page' => 0,
		'privacy_approved'    => false,
		'retention_months'    => '',
		'rate_limit'          => 5,
		'ack_email'           => false,
		// Page for the Enquire button of each service type. 0 means the contact page.
		'cta_consult_page'    => 0,
		'cta_corporate_page'  => 0,
		// Page to open after a form is sent, for each form. 0 keeps the message on the same page.
		'done_page_register'  => 0,
		'done_page_corporate' => 0,
		'done_page_general'   => 0,
	);
}

/**
 * Saved settings over the defaults.
 *
 * @return array
 */
function icisb_get_settings() {
	$defaults = icisb_default_settings();
	$saved    = get_option( ICISB_SETTINGS_OPTION, array() );
	$settings = array_merge( $defaults, is_array( $saved ) ? $saved : array() );

	$settings['socials'] = array_merge( $defaults['socials'], (array) $settings['socials'] );

	return $settings;
}

/**
 * A real date in Y-m-d, or an empty string.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function icisb_clean_date( $value ) {
	if ( ! is_string( $value ) || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) {
		return '';
	}

	return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : '';
}

/**
 * Ask LiteSpeed Cache to purge, for values that show on many pages.
 */
function icisb_purge_cache() {
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
}
