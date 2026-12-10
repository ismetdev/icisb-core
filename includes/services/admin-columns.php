<?php
/**
 * List screen columns for the service post types.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( icisb_service_post_types() as $icisb_service_type ) {
	add_filter( 'manage_' . $icisb_service_type . '_posts_columns', 'icisb_service_columns' );
	add_action( 'manage_' . $icisb_service_type . '_posts_custom_column', 'icisb_service_column', 10, 2 );
}

unset( $icisb_service_type );

/**
 * Add summary and price columns after the title.
 *
 * @param array $columns Columns.
 * @return array
 */
function icisb_service_columns( $columns ) {
	$new = array();

	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;

		if ( 'title' === $key ) {
			$new['icisb_summary'] = __( 'Summary', 'icisb-core' );
			$new['icisb_price']   = __( 'Price', 'icisb-core' );
		}
	}

	return $new;
}

/**
 * Print a column.
 *
 * @param string $column  Column key.
 * @param int    $post_id Service ID.
 */
function icisb_service_column( $column, $post_id ) {
	if ( 'icisb_summary' === $column ) {
		echo esc_html( wp_trim_words( (string) get_post_field( 'post_excerpt', $post_id ), 18 ) );
		return;
	}

	if ( 'icisb_price' !== $column ) {
		return;
	}

	require_once ICISB_CORE_DIR . 'includes/services/fields.php';
	require_once ICISB_CORE_DIR . 'includes/services/field-types.php';

	$fields = icisb_service_fields( (string) get_post_type( $post_id ) );

	if ( ! isset( $fields['price_amount'], $fields['price_quote'] ) ) {
		return;
	}

	$amount = icisb_service_get_value( $post_id, $fields['price_amount'] );
	$unit   = isset( $fields['price_unit'] ) ? icisb_service_get_value( $post_id, $fields['price_unit'] ) : '';

	if ( icisb_service_get_value( $post_id, $fields['price_quote'] ) ) {
		esc_html_e( 'By quotation', 'icisb-core' );
	} elseif ( '' !== $amount ) {
		echo esc_html( trim( 'RM ' . number_format_i18n( (float) $amount, 2 ) . ' ' . $unit ) );
	} else {
		echo '<span aria-hidden="true">&mdash;</span><span class="screen-reader-text">' . esc_html__( 'No price', 'icisb-core' ) . '</span>';
	}
}
