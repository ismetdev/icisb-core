<?php
/**
 * Staff roles and capabilities. Loaded only when they need to be written.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Roles with their names and capabilities.
 *
 * @return array Role => array of name and caps.
 */
function icisb_role_definitions() {
	$programmes = array(
		'edit_icisb_programmes',
		'edit_others_icisb_programmes',
		'edit_published_icisb_programmes',
		'edit_private_icisb_programmes',
		'publish_icisb_programmes',
		'read_private_icisb_programmes',
		'delete_icisb_programmes',
		'delete_others_icisb_programmes',
		'delete_published_icisb_programmes',
		'delete_private_icisb_programmes',
		'manage_icisb_programme_terms',
	);

	$posts = array(
		'edit_posts',
		'edit_others_posts',
		'edit_published_posts',
		'edit_private_posts',
		'publish_posts',
		'read_private_posts',
		'delete_posts',
		'delete_others_posts',
		'delete_published_posts',
		'delete_private_posts',
		'manage_categories',
	);

	// The news editor creates and edits partners but never deletes them.
	$partners = array(
		'edit_icisb_partners',
		'edit_others_icisb_partners',
		'edit_published_icisb_partners',
		'edit_private_icisb_partners',
		'publish_icisb_partners',
		'read_private_icisb_partners',
	);

	return array(
		'icisb_programme_manager' => array(
			'name' => __( 'Programme Manager', 'icisb-core' ),
			'caps' => array_merge( array( 'read', 'upload_files', 'icisb_manage_own_uploads' ), $programmes ),
		),
		'icisb_news_editor'       => array(
			'name' => __( 'News Editor', 'icisb-core' ),
			'caps' => array_merge( array( 'read', 'upload_files' ), $posts, $partners ),
		),
		'icisb_enquiry_officer'   => array(
			'name' => __( 'Enquiry Officer', 'icisb-core' ),
			'caps' => array( 'read', 'icisb_manage_entries' ),
		),
		// Added to the existing role.
		'administrator'           => array(
			'name' => 'Administrator',
			'caps' => array_merge(
				$programmes,
				$partners,
				array(
					'delete_icisb_partners',
					'delete_others_icisb_partners',
					'delete_published_icisb_partners',
					'delete_private_icisb_partners',
					'icisb_manage_entries',
					'icisb_approve',
					'icisb_manage_settings',
				)
			),
		),
	);
}

/**
 * Create the roles and add their capabilities.
 */
function icisb_add_roles() {
	foreach ( icisb_role_definitions() as $slug => $definition ) {
		$role = get_role( $slug );

		if ( ! $role ) {
			if ( 'administrator' === $slug ) {
				continue;
			}

			$role = add_role( $slug, $definition['name'] );
		}

		foreach ( $definition['caps'] as $cap ) {
			$role->add_cap( $cap );
		}
	}
}
