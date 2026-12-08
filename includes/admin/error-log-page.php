<?php
/**
 * Error log viewer under Tools.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'icisb_error_log_menu' );
add_action( 'admin_post_icisb_clear_error_log', 'icisb_error_log_clear' );

/**
 * Add the Tools page.
 */
function icisb_error_log_menu() {
	add_management_page(
		__( 'ICISB Error Log', 'icisb-core' ),
		__( 'ICISB Error Log', 'icisb-core' ),
		'manage_options',
		'icisb-error-log',
		'icisb_error_log_page'
	);
}

/**
 * Print the newest 100 rows.
 */
function icisb_error_log_page() {
	global $wpdb;

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// Our own table, read only on this screen.
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT 100', icisb_error_log_table() )
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'ICISB Error Log', 'icisb-core' ); ?></h1>
		<p><?php esc_html_e( 'Errors from the ICISB Core plugin. Message text is not saved, so no personal data is kept. Times are UTC.', 'icisb-core' ); ?></p>

		<?php if ( ! $rows ) : ?>
			<p><?php esc_html_e( 'No errors logged.', 'icisb-core' ); ?></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Time', 'icisb-core' ); ?></th>
						<th><?php esc_html_e( 'Type', 'icisb-core' ); ?></th>
						<th><?php esc_html_e( 'File', 'icisb-core' ); ?></th>
						<th><?php esc_html_e( 'Line', 'icisb-core' ); ?></th>
						<th><?php esc_html_e( 'Request', 'icisb-core' ); ?></th>
						<th><?php esc_html_e( 'Version', 'icisb-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row->created_at ); ?></td>
							<td><?php echo esc_html( $row->type ); ?></td>
							<td><?php echo esc_html( $row->file ); ?></td>
							<td><?php echo esc_html( $row->line ); ?></td>
							<td><?php echo esc_html( $row->context ); ?></td>
							<td><?php echo esc_html( $row->version ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="icisb_clear_error_log">
				<?php wp_nonce_field( 'icisb_clear_error_log' ); ?>
				<?php submit_button( __( 'Clear log', 'icisb-core' ), 'delete' ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Empty the table.
 */
function icisb_error_log_clear() {
	global $wpdb;

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'icisb-core' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'icisb_clear_error_log' );

	$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', icisb_error_log_table() ) );

	wp_safe_redirect( admin_url( 'tools.php?page=icisb-error-log' ) );
	exit;
}
