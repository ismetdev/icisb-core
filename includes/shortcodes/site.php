<?php
/**
 * [icisb_site_detail] and [icisb_socials] shortcodes.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/helpers.php';

/**
 * One contact detail as escaped text or a link.
 *
 * Attributes: key (a text key of icisb_get_site_details()), link (0 or 1; makes
 * emails, phone numbers and addresses clickable).
 *
 * @param array|string $atts Attributes.
 * @return string Empty for an unknown key or an empty value.
 */
function icisb_render_site_detail( $atts ) {
	$atts    = shortcode_atts(
		array(
			'key'  => '',
			'link' => '0',
		),
		$atts,
		'icisb_site_detail'
	);
	$key     = sanitize_key( $atts['key'] );
	$details = icisb_get_site_details();

	if ( ! isset( $details[ $key ] ) || ! is_string( $details[ $key ] ) || '' === $details[ $key ] ) {
		return '';
	}

	$value = $details[ $key ];

	if ( icisb_flag( $atts['link'] ) ) {
		if ( 'email_general' === $key || 'email_training' === $key ) {
			$email = antispambot( $value );

			return '<a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
		}

		if ( 'phone_mobile' === $key || 'phone_office' === $key ) {
			return '<a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $value ) ) . '">' . esc_html( $value ) . '</a>';
		}

		if ( in_array( $key, array( 'website', 'map_url', 'privacy_policy_url' ), true ) ) {
			return '<a href="' . esc_url( $value ) . '">' . esc_html( $value ) . '</a>';
		}
	}

	// Address and office hours can have more than one line.
	return nl2br( esc_html( $value ) );
}

/**
 * Social links for the platforms that have an address.
 *
 * @param array|string $atts Attributes (none).
 * @return string Empty when no address is set.
 */
function icisb_render_socials( $atts ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
	$socials = array();
	$saved   = icisb_get_site_details()['socials'];

	foreach ( icisb_social_platforms() as $platform => $label ) {
		if ( ! empty( $saved[ $platform ] ) ) {
			$socials[ $platform ] = array(
				'label' => $label,
				'url'   => $saved[ $platform ],
			);
		}
	}

	if ( ! $socials ) {
		return '';
	}

	return icisb_get_template( 'site/socials.php', array( 'socials' => $socials ) );
}
