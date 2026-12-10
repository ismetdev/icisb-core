<?php
/**
 * Form definitions.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Forms with their names.
 *
 * @return array Key => label.
 */
function icisb_forms() {
	return array(
		'register'  => __( 'Register', 'icisb-core' ),
		'corporate' => __( 'Corporate Training enquiry', 'icisb-core' ),
		'general'   => __( 'General enquiry', 'icisb-core' ),
	);
}

/**
 * One field with every schema key.
 *
 * @param string $name  Field name.
 * @param string $label Label.
 * @param string $type  Field type.
 * @param array  $extra required, options, help, autocomplete.
 * @return array
 */
function icisb_field( $name, $label, $type = 'text', array $extra = array() ) {
	return array_merge(
		array(
			'name'         => $name,
			'label'        => $label,
			'type'         => $type,
			'required'     => false,
			'options'      => array(),
			'help'         => '',
			'autocomplete' => '',
		),
		$extra
	);
}

/**
 * Programmes open for registration.
 *
 * @return array ID => title.
 */
function icisb_open_programme_options() {
	$options = array();

	foreach ( icisb_published_programmes() as $post ) {
		if ( icisb_programme_registration_open( $post->ID ) ) {
			$options[ $post->ID ] = icisb_plain_text( $post->post_title );
		}
	}

	return $options;
}

/**
 * Ordered fields of one form.
 *
 * @param string $form Form key.
 * @return array Empty for an unknown form.
 */
function icisb_build_form_schema( $form ) {
	$req   = array( 'required' => true );
	$name  = array(
		'required'     => true,
		'autocomplete' => 'name',
	);
	$email = array(
		'required'     => true,
		'autocomplete' => 'email',
	);
	$phone = array( 'autocomplete' => 'tel' );
	$org   = array( 'autocomplete' => 'organization' );

	switch ( $form ) {
		case 'register':
			$fields = array(
				icisb_field(
					'programme',
					__( 'Programme', 'icisb-core' ),
					'select',
					array(
						'required' => true,
						'options'  => icisb_open_programme_options(),
					)
				),
				icisb_field( 'full_name', __( 'Full name', 'icisb-core' ), 'text', $name ),
				icisb_field( 'email', __( 'Email', 'icisb-core' ), 'email', $email ),
				icisb_field( 'phone', __( 'Phone', 'icisb-core' ), 'tel', $phone + $req ),
				icisb_field( 'organisation', __( 'Organisation', 'icisb-core' ), 'text', $org ),
				icisb_field( 'job_title', __( 'Job title', 'icisb-core' ), 'text', array( 'autocomplete' => 'organization-title' ) ),
				icisb_field( 'participants', __( 'Number of participants', 'icisb-core' ), 'number' ),
				icisb_field( 'notes', __( 'Notes', 'icisb-core' ), 'textarea' ),
			);
			break;

		case 'corporate':
			$fields = array(
				icisb_field( 'organisation', __( 'Organisation name', 'icisb-core' ), 'text', $org ),
				icisb_field( 'contact_person', __( 'Contact person', 'icisb-core' ), 'text', $name ),
				icisb_field( 'email', __( 'Email address', 'icisb-core' ), 'email', $email ),
				icisb_field( 'phone', __( 'Phone number', 'icisb-core' ), 'tel', $phone ),
				// Free text. The options are suggestions: titles of published Corporate Training offers.
				icisb_field( 'training_topic', __( 'Training topic', 'icisb-core' ), 'text', array( 'options' => icisb_corporate_topic_options() ) ),
				icisb_field( 'preferred_dates', __( 'Preferred dates', 'icisb-core' ), 'date' ),
				icisb_field( 'participants', __( 'Estimated participants', 'icisb-core' ), 'number' ),
				icisb_field( 'requirements', __( 'Specific requirements', 'icisb-core' ), 'textarea' ),
			);
			break;

		case 'general':
			$types  = array(
				'consultancy'   => __( 'Consultancy Services', 'icisb-core' ),
				'training'      => __( 'Training Programme Registration', 'icisb-core' ),
				'collaboration' => __( 'Innovation and Strategic Collaboration', 'icisb-core' ),
				'other'         => __( 'Other', 'icisb-core' ),
			);
			$fields = array(
				icisb_field( 'full_name', __( 'Full name', 'icisb-core' ), 'text', $name ),
				icisb_field( 'email', __( 'Email', 'icisb-core' ), 'email', $email ),
				icisb_field( 'enquiry_type', __( 'Enquiry type', 'icisb-core' ), 'select', array( 'options' => $types ) ),
				icisb_field( 'message', __( 'Message', 'icisb-core' ), 'textarea', $req ),
			);
			break;

		default:
			return array();
	}

	// Draft wording. Needs legal review before launch.
	$fields[] = icisb_field( 'consent', __( 'I agree that ICISB may collect and use my details to respond to this form, as described in the Privacy Policy.', 'icisb-core' ), 'checkbox', $req );

	return apply_filters( 'icisb_form_schema', $fields, $form );
}

/**
 * A published service by ID, for the forms. Null for anything else.
 *
 * @param mixed $id Service ID.
 * @return array|null Service item.
 */
function icisb_form_service( $id ) {
	$id = is_scalar( $id ) ? absint( $id ) : 0;

	return $id ? icisb_get_service( $id ) : null;
}

/**
 * The service named in the address (?service=<id>), for the corporate and general forms.
 *
 * @param string $form Form key.
 * @return array|null Service item.
 */
function icisb_requested_service( $form ) {
	// A link from a service page. It only chooses a value on a form, so no nonce.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! in_array( $form, array( 'corporate', 'general' ), true ) || empty( $_GET['service'] ) || ! is_string( $_GET['service'] ) ) {
		return null;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return icisb_form_service( sanitize_text_field( wp_unslash( $_GET['service'] ) ) );
}

/**
 * Titles of published Corporate Training offers, for the topic suggestions.
 *
 * @return array Title => title.
 */
function icisb_corporate_topic_options() {
	$options = array();

	foreach ( icisb_get_services( array( 'type' => 'corporate' ) ) as $item ) {
		$options[ $item['title'] ] = $item['title'];
	}

	return $options;
}

/**
 * Where a form sends the visitor after it is sent. Empty means stay on the page.
 *
 * @param string $form Form key.
 * @return string
 */
function icisb_form_after_send_url( $form ) {
	$page = icisb_get_settings()[ 'done_page_' . $form ] ?? 0;
	$post = $page ? get_post( (int) $page ) : null;

	return $post && 'page' === $post->post_type && 'publish' === $post->post_status ? (string) get_permalink( $post ) : '';
}
