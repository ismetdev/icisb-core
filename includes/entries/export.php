<?php
/**
 * CSV export of the filtered list.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_icisb_export_entries', 'icisb_export_entries' );

/**
 * Stop a spreadsheet reading a cell as a formula.
 *
 * @param string $value Cell.
 * @return string
 */
function icisb_csv_cell( $value ) {
	$value = (string) $value;

	// A plain phone number such as +60 12-345 is harmless.
	if ( preg_match( '/^\+[0-9 ().\-]+$/', $value ) ) {
		return $value;
	}

	return preg_match( '/^[=+\-@\t\r]/', $value ) ? "'" . $value : $value;
}

/**
 * Header row and one row per entry.
 *
 * @param array    $filters form, status, from, to.
 * @param resource $out     Open stream.
 */
function icisb_write_entries_csv( array $filters, $out ) {
	$labels = icisb_entry_field_labels();
	$extra  = array(
		'consent_time' => __( 'Consent time (UTC)', 'icisb-core' ),
		'privacy_url'  => __( 'Privacy policy at that time', 'icisb-core' ),
		'sent_to'      => __( 'Sent to', 'icisb-core' ),
		'mail_result'  => __( 'Mail result', 'icisb-core' ),
	);

	fputcsv( $out, array_merge( array( __( 'Received', 'icisb-core' ), __( 'Form', 'icisb-core' ), __( 'Status', 'icisb-core' ) ), array_values( $labels ), array_values( $extra ) ), ',', '"', '' );

	$ids = get_posts(
		array_merge(
			icisb_entry_query_args( $filters ),
			array(
				'posts_per_page' => -1, // phpcs:ignore WordPress.WP.PostsPerPage
				'fields'         => 'ids',
			)
		)
	);

	foreach ( array_chunk( $ids, 200 ) as $chunk ) {
		_prime_post_caches( $chunk, false, true );

		foreach ( $chunk as $id ) {
			$form   = (string) get_post_meta( $id, '_icisb_form', true );
			$fields = (array) get_post_meta( $id, '_icisb_fields', true );
			$row    = array(
				get_the_date( 'Y-m-d H:i', $id ),
				icisb_forms()[ $form ] ?? $form,
				icisb_entry_statuses()[ get_post_meta( $id, '_icisb_status', true ) ] ?? '',
			);

			foreach ( array_keys( $labels ) as $name ) {
				$row[] = icisb_entry_display_value( $name, $fields[ $name ] ?? '' );
			}

			foreach ( array_keys( $extra ) as $key ) {
				$row[] = (string) get_post_meta( $id, '_icisb_' . $key, true );
			}

			fputcsv( $out, array_map( 'icisb_csv_cell', $row ), ',', '"', '' );
		}
	}
}

/**
 * Send the file.
 */
function icisb_export_entries() {
	if ( ! current_user_can( 'icisb_manage_entries' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'icisb-core' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'icisb_export_entries' );

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="icisb-entries-' . wp_date( 'Y-m-d' ) . '.csv"' );

	// phpcs:disable WordPress.WP.AlternativeFunctions
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // So Excel reads UTF-8.
	icisb_write_entries_csv( icisb_entry_filters(), $out );
	fclose( $out );
	// phpcs:enable
	exit;
}
