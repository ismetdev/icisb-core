<?php
/**
 * Field registry for Consultancy Services and Corporate Training.
 *
 * Every field is one entry in icisb_service_field_definitions(). To add a field,
 * add one entry here, or add it from another plugin through the
 * icisb_service_fields filter. The admin screen, saving, sanitising and the API
 * read this list, so nothing else changes.
 *
 * Entry keys:
 * - name      Letters, numbers and underscores. Meta key is _icisb_svc_<name>.
 * - label     Shown in the admin.
 * - hint      One line under the label.
 * - type      text, textarea, richtext, number, money, url, image, checkbox,
 *             select, multiselect, repeater or post_picker.
 * - types     Post types that have the field. Default: both.
 * - required  The service cannot be published without it.
 * - storage   meta (default), excerpt or content.
 * - options   For select and multiselect: value => label.
 * - fields    For repeater: the sub fields (name, label, type text or textarea).
 * - max_rows  For repeater. Default 20.
 * - max_items For post_picker. Default 3.
 * - counter   Suggested length for the character counter.
 * - placeholder, group (a heading that starts a group of fields).
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The post types that use the field engine.
 *
 * @return string[]
 */
function icisb_service_post_types() {
	return array( 'icisb_consultancy', 'icisb_corporate' );
}

/**
 * Meta key of a field.
 *
 * @param string $name Field name.
 * @return string
 */
function icisb_service_meta_key( $name ) {
	return '_icisb_svc_' . $name;
}

/**
 * Built-in fields, in the order the admin shows them. The title is the normal
 * WordPress title and comes first.
 *
 * @return array
 */
function icisb_service_field_definitions() {
	return array(
		array(
			'name'     => 'summary',
			'label'    => __( 'One-line summary', 'icisb-core' ),
			'hint'     => __( 'About 160 characters. Search results and Yoast use it as the description.', 'icisb-core' ),
			'type'     => 'textarea',
			'storage'  => 'excerpt',
			'required' => true,
			'counter'  => 160,
		),
		array(
			'name'  => 'hero_image',
			'label' => __( 'Hero image', 'icisb-core' ),
			'hint'  => __( 'It shows on the site only after the superadmin approves it.', 'icisb-core' ),
			'type'  => 'image',
		),
		array(
			'name'     => 'overview',
			'label'    => __( 'Overview', 'icisb-core' ),
			'hint'     => __( 'What the service is and why it matters.', 'icisb-core' ),
			'type'     => 'richtext',
			'required' => true,
		),
		array(
			'name'   => 'benefits',
			'label'  => __( 'Key benefits', 'icisb-core' ),
			'hint'   => __( 'Short points. Each has a title and one or two sentences.', 'icisb-core' ),
			'type'   => 'repeater',
			'fields' => array(
				array(
					'name'  => 'title',
					'label' => __( 'Title', 'icisb-core' ),
					'type'  => 'text',
				),
				array(
					'name'  => 'text',
					'label' => __( 'Short text', 'icisb-core' ),
					'type'  => 'textarea',
				),
			),
		),
		array(
			'name'  => 'audience',
			'label' => __( 'Who it is for', 'icisb-core' ),
			'hint'  => __( 'The people or organisations this suits.', 'icisb-core' ),
			'type'  => 'richtext',
		),
		array(
			'name'   => 'deliverables',
			'label'  => __( 'Deliverables and outcomes', 'icisb-core' ),
			'hint'   => __( 'What the client receives. Each has a title and one or two sentences.', 'icisb-core' ),
			'type'   => 'repeater',
			'fields' => array(
				array(
					'name'  => 'title',
					'label' => __( 'Title', 'icisb-core' ),
					'type'  => 'text',
				),
				array(
					'name'  => 'text',
					'label' => __( 'Short text', 'icisb-core' ),
					'type'  => 'textarea',
				),
			),
		),
		array(
			'name'   => 'faq',
			'label'  => __( 'FAQ', 'icisb-core' ),
			'hint'   => __( 'Questions people ask. Answers are plain text.', 'icisb-core' ),
			'type'   => 'repeater',
			'fields' => array(
				array(
					'name'    => 'question',
					'label'   => __( 'Question', 'icisb-core' ),
					'type'    => 'text',
					'counter' => 110,
				),
				array(
					'name'    => 'answer',
					'label'   => __( 'Answer', 'icisb-core' ),
					'type'    => 'textarea',
					'counter' => 500,
				),
			),
		),
		array(
			'name'      => 'related',
			'label'     => __( 'Related services', 'icisb-core' ),
			'hint'      => __( 'Up to three. They can be consultancy or corporate training.', 'icisb-core' ),
			'type'      => 'post_picker',
			'max_items' => 3,
		),
		array(
			'name'        => 'price_amount',
			'label'       => __( 'Price (MYR)', 'icisb-core' ),
			'hint'        => __( 'Leave empty if the price is not shown.', 'icisb-core' ),
			'type'        => 'money',
			'group'       => __( 'Price', 'icisb-core' ),
			'placeholder' => '0.00',
		),
		array(
			'name'        => 'price_unit',
			'label'       => __( 'Price unit', 'icisb-core' ),
			'hint'        => __( 'For example per pax, or per day.', 'icisb-core' ),
			'type'        => 'text',
			'group'       => __( 'Price', 'icisb-core' ),
			'placeholder' => __( 'per pax', 'icisb-core' ),
		),
		array(
			'name'  => 'price_quote',
			'label' => __( 'Contact us for quotation', 'icisb-core' ),
			'hint'  => __( 'When ticked, the price is hidden and a quote button shows.', 'icisb-core' ),
			'type'  => 'checkbox',
			'group' => __( 'Price', 'icisb-core' ),
		),
		array(
			'name'        => 'cta_text',
			'label'       => __( 'Button text', 'icisb-core' ),
			'hint'        => __( 'Leave empty to use Enquire Now.', 'icisb-core' ),
			'type'        => 'text',
			'group'       => __( 'Call to action', 'icisb-core' ),
			'placeholder' => __( 'Enquire Now', 'icisb-core' ),
		),
		array(
			'name'  => 'cta_url',
			'label' => __( 'Button link', 'icisb-core' ),
			'hint'  => __( 'Leave empty to open the enquiry form with this service chosen.', 'icisb-core' ),
			'type'  => 'url',
			'group' => __( 'Call to action', 'icisb-core' ),
		),
		array(
			'name'    => 'format',
			'label'   => __( 'Training format', 'icisb-core' ),
			'hint'    => __( 'Choose all that apply.', 'icisb-core' ),
			'type'    => 'multiselect',
			'types'   => array( 'icisb_corporate' ),
			'options' => array(
				'physical'    => __( 'Physical', 'icisb-core' ),
				'online'      => __( 'Online', 'icisb-core' ),
				'hybrid'      => __( 'Hybrid', 'icisb-core' ),
				'client-site' => __( 'At client site', 'icisb-core' ),
			),
		),
		array(
			'name'        => 'duration',
			'label'       => __( 'Duration', 'icisb-core' ),
			'hint'        => __( 'For example 2 days.', 'icisb-core' ),
			'type'        => 'text',
			'types'       => array( 'icisb_corporate' ),
			'placeholder' => __( '2 days', 'icisb-core' ),
		),
		array(
			'name'    => 'extra_content',
			'label'   => __( 'Extra content', 'icisb-core' ),
			'hint'    => __( 'Anything that does not fit the fields above. It shows after the deliverables.', 'icisb-core' ),
			'type'    => 'richtext',
			'storage' => 'content',
			'group'   => __( 'More', 'icisb-core' ),
		),
	);
}

/**
 * Field types the engine can handle.
 *
 * @return string[]
 */
function icisb_service_field_type_names() {
	return array( 'text', 'textarea', 'richtext', 'number', 'money', 'url', 'image', 'checkbox', 'select', 'multiselect', 'repeater', 'post_picker' );
}

/**
 * Clean one entry. Returns null for an entry that cannot work.
 *
 * @param mixed $field   Entry from the registry or the filter.
 * @param bool  $nested  True for a repeater sub field.
 * @return array|null
 */
function icisb_service_normalise_field( $field, $nested = false ) {
	if ( ! is_array( $field ) || empty( $field['name'] ) || empty( $field['type'] ) ) {
		return null;
	}

	$name = (string) $field['name'];
	$type = (string) $field['type'];

	if ( ! preg_match( '/^[a-z0-9_]+$/', $name ) || ! in_array( $type, icisb_service_field_type_names(), true ) ) {
		return null;
	}

	$field = array_merge(
		array(
			'label'       => $name,
			'hint'        => '',
			'types'       => icisb_service_post_types(),
			'required'    => false,
			'storage'     => 'meta',
			'options'     => array(),
			'fields'      => array(),
			'max_rows'    => 20,
			'max_items'   => 3,
			'counter'     => 0,
			'placeholder' => '',
			'group'       => '',
		),
		$field
	);

	$field['name']      = $name;
	$field['type']      = $type;
	$field['types']     = array_values( array_intersect( icisb_service_post_types(), (array) $field['types'] ) );
	$field['required']  = (bool) $field['required'];
	$field['storage']   = in_array( $field['storage'], array( 'meta', 'excerpt', 'content' ), true ) ? $field['storage'] : 'meta';
	$field['options']   = is_array( $field['options'] ) ? $field['options'] : array();
	$field['max_rows']  = max( 1, min( 100, (int) $field['max_rows'] ) );
	$field['max_items'] = max( 1, min( 10, (int) $field['max_items'] ) );
	$field['counter']   = max( 0, (int) $field['counter'] );

	if ( $nested ) {
		// Sub fields are plain text only, and always stored inside their repeater.
		return in_array( $type, array( 'text', 'textarea' ), true ) ? array_merge( $field, array( 'storage' => 'meta' ) ) : null;
	}

	// The core excerpt and content hold one plain value each.
	if ( 'excerpt' === $field['storage'] && 'textarea' !== $type ) {
		$field['storage'] = 'meta';
	}

	if ( 'content' === $field['storage'] && 'richtext' !== $type ) {
		$field['storage'] = 'meta';
	}

	$subs = array();

	if ( 'repeater' === $type ) {
		foreach ( (array) $field['fields'] as $sub ) {
			$sub = icisb_service_normalise_field( $sub, true );

			if ( $sub ) {
				$subs[ $sub['name'] ] = $sub;
			}
		}

		if ( ! $subs ) {
			return null;
		}
	}

	$field['fields'] = array_values( $subs );

	if ( in_array( $type, array( 'select', 'multiselect' ), true ) && ! $field['options'] ) {
		return null;
	}

	return $field;
}

/**
 * The ordered field list for a post type, after the filter.
 *
 * @param string $post_type icisb_consultancy, icisb_corporate, or empty for every field.
 * @return array Field name => field.
 */
function icisb_service_fields( $post_type = '' ) {
	$all    = apply_filters( 'icisb_service_fields', icisb_service_field_definitions() );
	$fields = array();

	foreach ( is_array( $all ) ? $all : array() as $field ) {
		$field = icisb_service_normalise_field( $field );

		// The first field with a name wins. The title belongs to WordPress.
		if ( ! $field || 'title' === $field['name'] || isset( $fields[ $field['name'] ] ) ) {
			continue;
		}

		if ( '' === $post_type || in_array( $post_type, $field['types'], true ) ) {
			$fields[ $field['name'] ] = $field;
		}
	}

	// Only one field can use the excerpt and one the content.
	$used = array();

	foreach ( $fields as $name => $field ) {
		if ( 'meta' !== $field['storage'] ) {
			if ( isset( $used[ $field['storage'] ] ) ) {
				$fields[ $name ]['storage'] = 'meta';
			}

			$used[ $field['storage'] ] = true;
		}
	}

	return $fields;
}
