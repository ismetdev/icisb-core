<?php
/**
 * ICISB Help: short how-tos for staff.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'icisb_help_menu' );

/**
 * Whether this user is staff who works with the plugin.
 *
 * @return bool
 */
function icisb_is_staff() {
	return current_user_can( 'edit_icisb_programmes' ) || current_user_can( 'edit_icisb_partners' ) || current_user_can( 'icisb_manage_entries' );
}

/**
 * Add the page.
 */
function icisb_help_menu() {
	if ( icisb_is_staff() ) {
		add_menu_page( __( 'ICISB Help', 'icisb-core' ), __( 'ICISB Help', 'icisb-core' ), 'read', 'icisb-help', 'icisb_help_page', 'dashicons-editor-help', 59 );
	}
}

/**
 * The how-tos.
 *
 * @return array Title => steps.
 */
function icisb_help_topics() {
	return array(
		__( 'Add a programme', 'icisb-core' )            => array(
			__( 'Go to Programmes, then Add Programme.', 'icisb-core' ),
			__( 'Add the title, the description and the excerpt. The excerpt is the summary on lists.', 'icisb-core' ),
			__( 'In Programme details, choose the category, training type and modes, and add sessions.', 'icisb-core' ),
			__( 'Set the featured image. It shows only after an administrator approves it in Media.', 'icisb-core' ),
			__( 'Click Publish.', 'icisb-core' ),
		),
		__( 'Open registration', 'icisb-core' )          => array(
			__( 'Edit the programme and tick Registration open.', 'icisb-core' ),
			__( 'Add a closing date if needed. Registration closes after that day.', 'icisb-core' ),
			__( 'Click Update. The programme now appears on the Register form.', 'icisb-core' ),
		),
		__( 'Mark a post as an event', 'icisb-core' )    => array(
			__( 'Edit the post and find the Event box at the side.', 'icisb-core' ),
			__( 'Tick This post is an event and add the start date. Without a start date it is not an event.', 'icisb-core' ),
			__( 'Add the end date, time, venue and mode if needed, then save.', 'icisb-core' ),
		),
		__( 'Approve a partner and logo', 'icisb-core' ) => array(
			__( 'Only an administrator can approve.', 'icisb-core' ),
			__( 'Edit the partner and tick Show on the website, and Show the logo, then update.', 'icisb-core' ),
			__( 'To approve several, tick them in the Partners list and choose Approve under Bulk actions.', 'icisb-core' ),
			__( 'Changing the name, website or logo without approval rights removes the approval.', 'icisb-core' ),
		),
		__( 'Export entries', 'icisb-core' )             => array(
			__( 'Go to Form Entries.', 'icisb-core' ),
			__( 'Filter by form, status or date, then click Filter.', 'icisb-core' ),
			__( 'Click Export CSV. The file holds personal data: keep it safe and delete it after use.', 'icisb-core' ),
		),
		__( 'Handle a deletion request', 'icisb-core' )  => array(
			__( 'An administrator goes to Tools, then Erase Personal Data, and enters the person\'s email address.', 'icisb-core' ),
			__( 'An enquiry officer can instead open Form Entries and delete each of the person\'s entries.', 'icisb-core' ),
			__( 'Delete the form emails from the staff mailboxes and any exported files. The website cannot do this.', 'icisb-core' ),
		),
	);
}

/**
 * Print the page.
 */
function icisb_help_page() {
	if ( ! icisb_is_staff() ) {
		return;
	}

	echo '<div class="wrap"><h1>' . esc_html__( 'ICISB Help', 'icisb-core' ) . '</h1>';

	foreach ( icisb_help_topics() as $title => $steps ) {
		echo '<h2>' . esc_html( $title ) . '</h2><ol>';

		foreach ( $steps as $step ) {
			echo '<li>' . esc_html( $step ) . '</li>';
		}

		echo '</ol>';
	}

	echo '</div>';
}
