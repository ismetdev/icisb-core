<?php
/**
 * Form token, validation, saving and the result.
 *
 * Uses a signed time stamp, not a nonce, so cached pages can still submit.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Token life in seconds. */
const ICISB_TOKEN_LIFE = 7 * DAY_IN_SECONDS;

/** Fastest a person can fill a form, in seconds. */
const ICISB_MIN_FILL = 3;

/** Results stored per visitor per hour for submits without JavaScript. */
const ICISB_MAX_RESULTS = 30;

add_action( 'admin_post_icisb_submit', 'icisb_handle_post' );
add_action( 'admin_post_nopriv_icisb_submit', 'icisb_handle_post' );
add_action( 'template_redirect', 'icisb_result_nocache' );

/**
 * Time stamp with a signature.
 *
 * @param string $purpose token or time.
 * @param int    $time    Time stamp.
 * @return string
 */
function icisb_sign_time( $purpose, $time ) {
	return $time . '.' . hash_hmac( 'sha256', 'icisb|' . $purpose . '|' . $time, wp_salt( 'nonce' ) );
}

/**
 * Read a signed time stamp.
 *
 * @param string $purpose token or time.
 * @param string $signed  Value from the form.
 * @return int 0 when invalid.
 */
function icisb_read_time( $purpose, $signed ) {
	$time = (int) strtok( $signed, '.' );

	return $time && hash_equals( icisb_sign_time( $purpose, $time ), $signed ) ? $time : 0;
}

/**
 * Hidden inputs for a form. Nothing here is about the visitor.
 *
 * @param string $form Form key.
 * @return string
 */
function icisb_build_hidden_fields( $form ) {
	if ( ! isset( icisb_forms()[ $form ] ) ) {
		return '';
	}

	$values = array(
		'action'      => 'icisb_submit',
		'icisb_form'  => $form,
		'icisb_token' => icisb_sign_time( 'token', time() ),
		'icisb_time'  => icisb_sign_time( 'time', time() ),
	);
	$html   = '';

	foreach ( $values as $name => $value ) {
		$html .= '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
	}

	// A service chosen with ?service=<id>. It only adds context to the entry and the email.
	$service = icisb_requested_service( $form );

	if ( $service ) {
		$html .= '<input type="hidden" name="icisb_service" value="' . esc_attr( (string) $service['id'] ) . '">';
	}

	// Honeypot. People never see it, simple bots fill it.
	return $html . '<input type="text" name="icisb_website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" hidden>';
}

/**
 * Result array in the contract's shape.
 *
 * @param string $status  none, sent or error.
 * @param string $message Message.
 * @param array  $errors  Field => text.
 * @param array  $old     Field => value.
 * @return array
 */
function icisb_form_response( $status = 'none', $message = '', array $errors = array(), array $old = array() ) {
	return array(
		'status'  => $status,
		'message' => $message,
		'errors'  => $errors,
		'old'     => $old,
	);
}

/**
 * Clean and check each field.
 *
 * @param array $fields Schema.
 * @param array $input  Unslashed input.
 * @return array Values and errors.
 */
function icisb_validate_form( array $fields, array $input ) {
	$values = array();
	$errors = array();

	foreach ( $fields as $field ) {
		$name = $field['name'];
		$raw  = isset( $input[ $name ] ) && is_scalar( $input[ $name ] ) ? trim( (string) $input[ $name ] ) : '';

		$value = 'textarea' === $field['type'] ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
		$value = mb_substr( $value, 0, 'textarea' === $field['type'] ? 5000 : 200 );
		$error = '';

		if ( 'checkbox' === $field['type'] ) {
			$value = '' === $raw || '0' === $raw ? '' : '1';
		}

		if ( '' === $raw ) {
			if ( $field['required'] ) {
				$error = 'consent' === $name ? __( 'Please tick the consent box.', 'icisb-core' ) : __( 'Please fill in this field.', 'icisb-core' );
			}
		} elseif ( 'email' === $field['type'] && ! is_email( $raw ) ) {
			$error = __( 'Please enter a valid email address.', 'icisb-core' );
		} elseif ( 'tel' === $field['type'] && ! preg_match( '/^[0-9+()\-.\s]{6,30}$/', $raw ) ) {
			$error = __( 'Please enter a valid phone number.', 'icisb-core' );
		} elseif ( 'number' === $field['type'] && ( ! ctype_digit( $raw ) || (int) $raw < 1 || (int) $raw > 10000 ) ) {
			$error = __( 'Please enter a number from 1 to 10000.', 'icisb-core' );
		} elseif ( 'date' === $field['type'] && '' === icisb_clean_date( $raw ) ) {
			$error = __( 'Please enter a valid date.', 'icisb-core' );
		} elseif ( 'select' === $field['type'] && ! isset( $field['options'][ $raw ] ) ) {
			$error = __( 'Please choose from the list.', 'icisb-core' );
		}

		$values[ $name ] = $value;

		if ( $error ) {
			$errors[ $name ] = $error;
		}
	}

	return array( $values, $errors );
}

/**
 * Save an entry.
 *
 * @param string $form   Form key.
 * @param array  $values     Clean values.
 * @param int    $service_id Service the visitor came from, or 0.
 * @return int Entry ID, or 0 on failure.
 */
function icisb_save_entry( $form, array $values, $service_id = 0 ) {
	$id = wp_insert_post(
		array(
			'post_type'   => 'icisb_entry',
			'post_status' => 'private',
			// No personal data in the title.
			'post_title'  => icisb_forms()[ $form ] . ' ' . wp_date( 'Y-m-d H:i' ),
		)
	);

	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}

	$meta = array(
		'form'         => $form,
		'fields'       => $values,
		'email'        => strtolower( $values['email'] ?? '' ),
		'programme_id' => (int) ( $values['programme'] ?? 0 ),
		'consent'      => '1',
		'consent_time' => current_time( 'mysql', true ),
		'privacy_url'  => icisb_get_site_details()['privacy_policy_url'],
		'status'       => 'new',
	);

	if ( $service_id ) {
		$meta['service_id'] = (int) $service_id;
	}

	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, '_icisb_' . $key, wp_slash( $value ) );
	}

	return $id;
}

/**
 * Check a submission, then save and email it.
 *
 * @param string $form  Form key.
 * @param array  $input Unslashed input.
 * @return array Result.
 */
function icisb_process_form( $form, array $input ) {
	$text = static function ( $key ) use ( $input ) {
		return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';
	};

	if ( ! isset( icisb_forms()[ $form ] ) ) {
		return icisb_form_response( 'error', __( 'This form does not exist.', 'icisb-core' ) );
	}

	$sent    = icisb_form_response( 'sent', __( 'Thank you. We have received your message and will contact you.', 'icisb-core' ) );
	$limited = __( 'Too many messages from your connection. Please try again in an hour.', 'icisb-core' );

	// A bot filled the honeypot: say yes and keep nothing.
	if ( '' !== $text( 'icisb_website' ) ) {
		icisb_rate_limit_take();
		return $sent;
	}

	$fields                  = icisb_build_form_schema( $form );
	list( $values, $errors ) = icisb_validate_form( $fields, $input );
	$token                   = icisb_read_time( 'token', $text( 'icisb_token' ) );
	$printed                 = icisb_read_time( 'time', $text( 'icisb_time' ) );

	if ( ! $token || $token < time() - ICISB_TOKEN_LIFE || ! $printed ) {
		return icisb_form_response( 'error', __( 'This page was open too long. Please send the form again.', 'icisb-core' ), array(), $values );
	}

	if ( time() - $printed < ICISB_MIN_FILL ) {
		return icisb_form_response( 'error', __( 'Please wait a few seconds and send the form again.', 'icisb-core' ), array(), $values );
	}

	if ( $errors ) {
		return icisb_form_response( 'error', __( 'Please check the marked fields.', 'icisb-core' ), $errors, $values );
	}

	if ( ! icisb_rate_limit_take() ) {
		return icisb_form_response( 'error', $limited, array(), $values );
	}

	// A service the visitor came from. Only a published one counts.
	$service = in_array( $form, array( 'corporate', 'general' ), true ) ? icisb_form_service( $text( 'icisb_service' ) ) : null;

	// Save first, so nothing is lost when mail fails.
	$entry = icisb_save_entry( $form, $values, $service ? $service['id'] : 0 );

	if ( ! $entry ) {
		return icisb_form_response( 'error', __( 'Your message could not be saved. Please try again.', 'icisb-core' ), array(), $values );
	}

	$mail = icisb_send_form_mail( $form, $fields, $values, $service ? $service['title'] : '' );

	update_post_meta( $entry, '_icisb_sent_to', $mail['to'] );
	update_post_meta( $entry, '_icisb_mail_result', $mail['sent'] ? 'sent' : 'failed' );

	do_action( 'icisb_form_sent', $form, $entry );

	// The "After sending, go to page" setting. Empty keeps the message on the page.
	$after = icisb_form_after_send_url( $form );

	return $after ? $sent + array( 'redirect' => $after ) : $sent;
}

/**
 * Normal form post: process, then go back to the form.
 */
function icisb_handle_post() {
	// Public form: the signed token replaces a nonce. Each field is cleaned in validation.
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	$input  = wp_unslash( $_POST );
	$form   = isset( $input['icisb_form'] ) ? sanitize_key( $input['icisb_form'] ) : '';
	$result = icisb_process_form( $form, $input );
	$back   = strtok( wp_validate_redirect( (string) wp_get_raw_referer(), home_url( '/' ) ), '#' );

	// Sent, and the form has a page to go to.
	if ( 'sent' === $result['status'] && ! empty( $result['redirect'] ) ) {
		nocache_headers();
		wp_safe_redirect( $result['redirect'], 303 );
		exit;
	}

	// Anyone can post here, so cap how many results one visitor can store.
	if ( isset( icisb_forms()[ $form ] ) && icisb_rate_limit_take( 'result', ICISB_MAX_RESULTS ) ) {
		$key = wp_generate_password( 32, false );

		// Typed values live for 10 minutes under a random key.
		set_transient( 'icisb_result_' . $key, array( 'form' => $form ) + $result, 10 * MINUTE_IN_SECONDS );

		$back = add_query_arg( 'icisb_result', $key, $back );
	}

	nocache_headers();
	wp_safe_redirect( $back . ( isset( icisb_forms()[ $form ] ) ? '#' . $form . '-form' : '' ), 303 );
	exit;
}

/**
 * Stop LiteSpeed caching a page that shows a form result.
 */
function icisb_result_nocache() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! isset( $_GET['icisb_result'] ) ) {
		return;
	}

	icisb_set_nocache();
}

/**
 * Mark this response as not cacheable.
 */
function icisb_set_nocache() {
	if ( defined( 'LSCWP_V' ) ) {
		do_action( 'litespeed_control_set_nocache', 'icisb form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}

	if ( ! headers_sent() ) {
		nocache_headers();
	}
}

/**
 * Result of the last submit for this form. On the register form with no result,
 * old holds the programme from ?programme=<id> so the theme can preselect it.
 *
 * @param string $form Form key.
 * @return array
 */
function icisb_read_form_result( $form ) {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$key = isset( $_GET['icisb_result'] ) && is_string( $_GET['icisb_result'] ) ? sanitize_text_field( wp_unslash( $_GET['icisb_result'] ) ) : '';

	if ( preg_match( '/^[A-Za-z0-9]{32}$/', $key ) ) {
		$saved = get_transient( 'icisb_result_' . $key );

		if ( is_array( $saved ) && $form === $saved['form'] ) {
			return icisb_form_response( $saved['status'], $saved['message'], $saved['errors'], $saved['old'] );
		}
	}

	$programme = 'register' === $form && isset( $_GET['programme'] ) ? absint( $_GET['programme'] ) : 0;
	// phpcs:enable

	$old = $programme && isset( icisb_open_programme_options()[ $programme ] ) ? array( 'programme' => (string) $programme ) : array();

	// ?service=<id> on the corporate and general forms chooses the topic.
	$service = icisb_requested_service( $form );

	if ( $service && 'corporate' === $form ) {
		$old['training_topic'] = $service['title'];
	} elseif ( $service ) {
		$old['enquiry_type'] = 'corporate' === $service['type'] ? 'training' : 'consultancy';
	}

	return icisb_form_response( 'none', '', array(), $old );
}
