<?php
/**
 * Form Entries screens: list, view, status and delete.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'icisb_entries_menu' );
add_action( 'admin_post_icisb_entry_status', 'icisb_entry_status_save' );
add_action( 'admin_post_icisb_delete_entries', 'icisb_delete_entries_confirmed' );

/**
 * Add the menu page.
 */
function icisb_entries_menu() {
	add_menu_page(
		__( 'Form Entries', 'icisb-core' ),
		__( 'Form Entries', 'icisb-core' ),
		'icisb_manage_entries',
		'icisb-entries',
		'icisb_entries_page',
		'dashicons-email-alt',
		23
	);
}

/**
 * Filters from the address bar. They only narrow what is shown.
 *
 * @return array
 */
function icisb_entry_filters() {
	$filters = array();

	foreach ( array( 'form', 'status', 'from', 'to' ) as $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$filters[ $key ] = isset( $_GET[ 'icisb_' . $key ] ) && is_string( $_GET[ 'icisb_' . $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ 'icisb_' . $key ] ) ) : '';
	}

	return $filters;
}

/**
 * Show the list, one entry, or the delete confirmation.
 */
function icisb_entries_page() {
	if ( ! current_user_can( 'icisb_manage_entries' ) ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$view   = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0;
	$ids    = isset( $_GET['entry'] ) ? array_filter( array_map( 'absint', (array) $_GET['entry'] ) ) : array();
	$delete = ( isset( $_GET['action'] ) && 'delete' === $_GET['action'] ) || ( isset( $_GET['action2'] ) && 'delete' === $_GET['action2'] );
	// phpcs:enable

	echo '<div class="wrap">';

	if ( $delete && $ids ) {
		icisb_entry_confirm_delete( $ids );
	} elseif ( $view && 'icisb_entry' === get_post_type( $view ) ) {
		icisb_entry_view( $view );
	} else {
		icisb_entry_list();
	}

	echo '</div>';
}

/**
 * The list with filters and export.
 */
function icisb_entry_list() {
	require_once ICISB_CORE_DIR . 'includes/entries/class-icisb-entry-list-table.php';

	$table   = new ICISB_Entry_List_Table();
	$filters = icisb_entry_filters();
	$export  = array( 'action' => 'icisb_export_entries' );

	foreach ( $filters as $key => $value ) {
		$export[ 'icisb_' . $key ] = rawurlencode( $value );
	}

	$table->prepare_items();

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$deleted = isset( $_GET['icisb_deleted'] ) ? absint( $_GET['icisb_deleted'] ) : 0;
	?>
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Form Entries', 'icisb-core' ); ?></h1>
	<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( add_query_arg( $export, admin_url( 'admin-post.php' ) ), 'icisb_export_entries' ) ); ?>"><?php esc_html_e( 'Export CSV', 'icisb-core' ); ?></a>
	<hr class="wp-header-end">

	<?php if ( $deleted ) : ?>
		<?php /* translators: %d: number of entries. */ ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( _n( '%d entry deleted.', '%d entries deleted.', $deleted, 'icisb-core' ), $deleted ) ); ?></p></div>
	<?php endif; ?>

	<form method="get">
		<input type="hidden" name="page" value="icisb-entries">
		<p>
			<?php
			$selects = array(
				'form'   => array( __( 'All forms', 'icisb-core' ), icisb_forms() ),
				'status' => array( __( 'All statuses', 'icisb-core' ), icisb_entry_statuses() ),
			);

			foreach ( $selects as $key => $select ) :
				?>
				<select name="icisb_<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( $select[0] ); ?>">
					<option value=""><?php echo esc_html( $select[0] ); ?></option>
					<?php foreach ( $select[1] as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $filters[ $key ], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php endforeach; ?>
			<label><?php esc_html_e( 'From', 'icisb-core' ); ?> <input type="date" name="icisb_from" value="<?php echo esc_attr( $filters['from'] ); ?>"></label>
			<label><?php esc_html_e( 'To', 'icisb-core' ); ?> <input type="date" name="icisb_to" value="<?php echo esc_attr( $filters['to'] ); ?>"></label>
			<?php submit_button( __( 'Filter', 'icisb-core' ), 'secondary', '', false ); ?>
		</p>
		<?php $table->display(); ?>
	</form>
	<?php
}

/**
 * One entry.
 *
 * @param int $id Entry ID.
 */
function icisb_entry_view( $id ) {
	$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_key( $_GET['_wpnonce'] ) : '';

	// Opening from the list marks a new entry as read.
	if ( wp_verify_nonce( $nonce, 'icisb_view_' . $id ) && 'new' === get_post_meta( $id, '_icisb_status', true ) ) {
		update_post_meta( $id, '_icisb_status', 'read' );
	}

	$status = (string) get_post_meta( $id, '_icisb_status', true );
	?>
	<h1><?php esc_html_e( 'Form Entry', 'icisb-core' ); ?></h1>
	<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=icisb-entries' ) ); ?>">&larr; <?php esc_html_e( 'All entries', 'icisb-core' ); ?></a></p>

	<table class="widefat striped">
		<tbody>
			<?php foreach ( icisb_entry_rows( $id ) as $row ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
					<td><?php echo nl2br( esc_html( $row['value'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="icisb_entry_status">
		<input type="hidden" name="entry" value="<?php echo esc_attr( $id ); ?>">
		<?php wp_nonce_field( 'icisb_entry_status_' . $id ); ?>
		<p>
			<label for="icisb-status"><?php esc_html_e( 'Status', 'icisb-core' ); ?></label>
			<select id="icisb-status" name="status">
				<?php foreach ( icisb_entry_statuses() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $status, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Save status', 'icisb-core' ), 'primary', 'submit', false ); ?>
		</p>
	</form>

	<p><a class="submitdelete" href="<?php echo esc_url( admin_url( 'admin.php?page=icisb-entries&action=delete&entry[]=' . $id ) ); ?>"><?php esc_html_e( 'Delete permanently', 'icisb-core' ); ?></a></p>
	<?php
}

/**
 * Ask before deleting. Nothing is deleted on this screen.
 *
 * @param int[] $ids Entry IDs.
 */
function icisb_entry_confirm_delete( array $ids ) {
	?>
	<h1><?php esc_html_e( 'Delete entries', 'icisb-core' ); ?></h1>
	<?php /* translators: %d: number of entries. */ ?>
	<p><strong><?php echo esc_html( sprintf( _n( 'Delete %d entry permanently? This cannot be undone.', 'Delete %d entries permanently? This cannot be undone.', count( $ids ), 'icisb-core' ), count( $ids ) ) ); ?></strong></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="icisb_delete_entries">
		<?php wp_nonce_field( 'icisb_delete_entries' ); ?>
		<?php foreach ( $ids as $id ) : ?>
			<input type="hidden" name="entry[]" value="<?php echo esc_attr( $id ); ?>">
		<?php endforeach; ?>
		<?php submit_button( __( 'Yes, delete permanently', 'icisb-core' ), 'delete', 'submit', false ); ?>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=icisb-entries' ) ); ?>"><?php esc_html_e( 'Cancel', 'icisb-core' ); ?></a>
	</form>
	<?php
}

/**
 * Stop unless this user sent this form.
 *
 * @param string $action Nonce action.
 */
function icisb_check_entry_request( $action ) {
	if ( ! current_user_can( 'icisb_manage_entries' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'icisb-core' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( $action );
}

/**
 * Save the status.
 */
function icisb_entry_status_save() {
	$id = isset( $_POST['entry'] ) ? absint( $_POST['entry'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

	icisb_check_entry_request( 'icisb_entry_status_' . $id );

	// The nonce is checked above, in icisb_check_entry_request().
	$status = isset( $_POST['status'] ) ? sanitize_key( $_POST['status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( 'icisb_entry' === get_post_type( $id ) && isset( icisb_entry_statuses()[ $status ] ) ) {
		update_post_meta( $id, '_icisb_status', $status );
	}

	wp_safe_redirect( admin_url( 'admin.php?page=icisb-entries&view=' . $id ) );
	exit;
}

/**
 * Delete after the confirmation screen.
 */
function icisb_delete_entries_confirmed() {
	icisb_check_entry_request( 'icisb_delete_entries' );

	$ids   = isset( $_POST['entry'] ) ? array_map( 'absint', (array) $_POST['entry'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$count = count( array_filter( array_map( 'icisb_delete_entry', $ids ) ) );

	wp_safe_redirect( admin_url( 'admin.php?page=icisb-entries&icisb_deleted=' . $count ) );
	exit;
}
