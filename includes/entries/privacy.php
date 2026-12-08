<?php
/**
 * WordPress personal data export and erase, matched by email.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'wp_privacy_personal_data_exporters', 'icisb_register_exporter' );
add_filter( 'wp_privacy_personal_data_erasers', 'icisb_register_eraser' );

/**
 * Add the exporter.
 *
 * @param array $exporters Exporters.
 * @return array
 */
function icisb_register_exporter( $exporters ) {
	$exporters['icisb-entries'] = array(
		'exporter_friendly_name' => __( 'ICISB form entries', 'icisb-core' ),
		'callback'               => 'icisb_export_personal_data',
	);

	return $exporters;
}

/**
 * Add the eraser.
 *
 * @param array $erasers Erasers.
 * @return array
 */
function icisb_register_eraser( $erasers ) {
	$erasers['icisb-entries'] = array(
		'eraser_friendly_name' => __( 'ICISB form entries', 'icisb-core' ),
		'callback'             => 'icisb_erase_personal_data',
	);

	return $erasers;
}

/**
 * Entries for one email address.
 *
 * @param string $email Email.
 * @param int    $page  Page.
 * @return array
 */
function icisb_export_personal_data( $email, $page = 1 ) {
	$ids  = icisb_entry_ids_by_email( $email, 100, (int) $page );
	$data = array();

	foreach ( $ids as $id ) {
		$items = array();

		foreach ( icisb_entry_rows( $id ) as $row ) {
			$items[] = array(
				'name'  => $row['label'],
				'value' => $row['value'],
			);
		}

		$data[] = array(
			'group_id'    => 'icisb-entries',
			'group_label' => __( 'ICISB form entries', 'icisb-core' ),
			'item_id'     => 'icisb-entry-' . $id,
			'data'        => $items,
		);
	}

	return array(
		'data' => $data,
		'done' => count( $ids ) < 100,
	);
}

/**
 * Permanently delete the entries for one email address.
 *
 * @param string $email Email.
 * @return array
 */
function icisb_erase_personal_data( $email ) {
	// Always the first page, because deleting moves the rest up.
	$ids     = icisb_entry_ids_by_email( $email, 100 );
	$removed = count( array_filter( array_map( 'icisb_delete_entry', $ids ) ) );

	return array(
		'items_removed'  => $removed > 0,
		'items_retained' => $removed < count( $ids ),
		'messages'       => array(),
		'done'           => count( $ids ) < 100 || ! $removed,
	);
}
