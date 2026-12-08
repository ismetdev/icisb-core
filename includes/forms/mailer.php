<?php
/**
 * Plain-text form emails.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Email the entry to staff, and acknowledge the visitor if that is on.
 *
 * @param string $form   Form key.
 * @param array  $fields Schema fields.
 * @param array  $values Clean values.
 * @return array Keys to and sent.
 */
function icisb_send_form_mail( $form, array $fields, array $values ) {
	$settings = icisb_get_settings();
	$to       = 'general' === $form ? $settings['route_general'] : $settings['route_training'];
	$to       = $to ? $to : get_option( 'admin_email' );
	$lines    = array();

	foreach ( $fields as $field ) {
		$name  = $field['name'];
		$value = $values[ $name ] ?? '';

		if ( 'consent' === $name ) {
			$value = __( 'Yes', 'icisb-core' );
		} elseif ( 'select' === $field['type'] ) {
			$value = $field['options'][ $value ] ?? '';
		}

		$lines[] = ( 'consent' === $name ? __( 'Consent given', 'icisb-core' ) : $field['label'] ) . ': ' . $value;
	}

	/* translators: %s: form name. */
	$subject = sprintf( __( 'Website form: %s', 'icisb-core' ), icisb_forms()[ $form ] );
	$headers = empty( $values['email'] ) ? array() : array( 'Reply-To: ' . $values['email'] );
	$sent    = wp_mail( $to, $subject, implode( "\n", $lines ), $headers );

	// The acknowledgement carries nothing the visitor typed.
	if ( $settings['ack_email'] && ! empty( $values['email'] ) ) {
		wp_mail(
			$values['email'],
			__( 'We received your message', 'icisb-core' ),
			/* translators: %s: company name. */
			sprintf( __( 'Thank you for contacting %s. We have received your message and will contact you.', 'icisb-core' ), $settings['company_name'] )
		);
	}

	return compact( 'to', 'sent' );
}
