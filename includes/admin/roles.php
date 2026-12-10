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
 * The ten capabilities of a post type that has its own capability type.
 *
 * @param string $plural Plural part of the capability type, for example icisb_corporates.
 * @return string[]
 */
function icisb_post_type_caps( $plural ) {
	return array(
		'edit_' . $plural,
		'edit_others_' . $plural,
		'edit_published_' . $plural,
		'edit_private_' . $plural,
		'publish_' . $plural,
		'read_private_' . $plural,
		'delete_' . $plural,
		'delete_others_' . $plural,
		'delete_published_' . $plural,
		'delete_private_' . $plural,
	);
}

/**
 * Roles with their names and capabilities.
 *
 * The internal role names never change. The names shown in the admin are
 * Training Manager (icisb_programme_manager) and Content Editor (icisb_news_editor).
 *
 * @return array Role => array of name and caps.
 */
function icisb_role_definitions() {
	// Training Manager edits corporate training. Content Editor edits consultancy services.
	$corporate   = icisb_post_type_caps( 'icisb_corporates' );
	$consultancy = icisb_post_type_caps( 'icisb_consultancies' );
	$people      = icisb_post_type_caps( 'icisb_people' );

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
			'name' => __( 'Training Manager', 'icisb-core' ),
			'caps' => array_merge( array( 'read', 'upload_files', 'icisb_manage_own_uploads' ), $programmes, $corporate ),
		),
		'icisb_news_editor'       => array(
			'name' => __( 'Content Editor', 'icisb-core' ),
			'caps' => array_merge( array( 'read', 'upload_files' ), $posts, $partners, $consultancy, $people ),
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
				$corporate,
				$consultancy,
				$people,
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

		icisb_rename_role( $slug, $definition['name'] );
	}
}

/**
 * Change the name an existing role shows in the admin. The role key stays.
 *
 * @param string $slug Role key.
 * @param string $name New name.
 */
function icisb_rename_role( $slug, $name ) {
	$roles = wp_roles();

	// The administrator keeps its own name.
	if ( 'administrator' === $slug || ! isset( $roles->roles[ $slug ] ) || $roles->roles[ $slug ]['name'] === $name ) {
		return;
	}

	$roles->roles[ $slug ]['name'] = $name;
	$roles->role_names[ $slug ]    = $name;

	update_option( $roles->role_key, $roles->roles );
}
