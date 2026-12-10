<?php
/**
 * [icisb_form] shortcode.
 *
 * Attribute: form (register, corporate or general). The form is a normal post, so
 * it works without JavaScript. The signed token and the result key come from the
 * v1 form engine, so cached pages stay safe.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/helpers.php';

/**
 * Field label HTML. The consent label gets a Privacy Policy link.
 *
 * @param array $field Schema field.
 * @return string Escaped HTML.
 */
function icisb_form_field_label( array $field ) {
	$label = esc_html( $field['label'] );

	if ( 'consent' === $field['name'] ) {
		$url  = icisb_get_site_details()['privacy_policy_url'];
		$text = esc_html__( 'Privacy Policy', 'icisb-core' );
		$link = '<a href="' . esc_url( $url ? $url : home_url( '/privacy-policy/' ) ) . '">' . $text . '</a>';

		$label = false !== strpos( $label, $text ) ? str_replace( $text, $link, $label ) : $label . ' ' . $link;
	}

	if ( $field['required'] ) {
		$label .= ' <span class="icisb-field__required" aria-hidden="true">*</span>';
	}

	return $label;
}

/**
 * Build the output of the shortcode.
 *
 * @param array|string $atts Attributes.
 * @return string Empty for an unknown form.
 */
function icisb_render_form( $atts ) {
	$atts = shortcode_atts( array( 'form' => 'general' ), $atts, 'icisb_form' );
	$form = sanitize_key( $atts['form'] );

	if ( ! in_array( $form, array( 'register', 'corporate', 'general' ), true ) ) {
		return '';
	}

	$fields = icisb_get_form_schema( $form );

	if ( ! $fields ) {
		return '';
	}

	$submit = array(
		'register'  => __( 'Register Now', 'icisb-core' ),
		'corporate' => __( 'Send Request', 'icisb-core' ),
		'general'   => __( 'Send Message', 'icisb-core' ),
	);

	return icisb_get_template(
		'forms/form.php',
		array(
			'form'   => $form,
			'fields' => $fields,
			'action' => icisb_form_action_url(),
			'result' => icisb_get_form_result( $form ),
			'submit' => $submit[ $form ],
		)
	);
}
