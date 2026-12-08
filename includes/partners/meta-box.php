<?php
/**
 * Partner box, list columns and bulk approval.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes_icisb_partner', 'icisb_partner_add_meta_box' );
add_action( 'save_post_icisb_partner', 'icisb_partner_save' );
add_filter( 'manage_icisb_partner_posts_columns', 'icisb_partner_columns' );
add_action( 'manage_icisb_partner_posts_custom_column', 'icisb_partner_column', 10, 2 );
add_filter( 'bulk_actions-edit-icisb_partner', 'icisb_partner_bulk_actions' );
add_filter( 'handle_bulk_actions-edit-icisb_partner', 'icisb_partner_bulk_approve', 10, 3 );
add_action( 'admin_notices', 'icisb_partner_bulk_notice' );

/**
 * Add the box.
 */
function icisb_partner_add_meta_box() {
	add_meta_box( 'icisb-partner', __( 'Details', 'icisb-core' ), 'icisb_partner_meta_box', 'icisb_partner', 'normal', 'high' );
}

/**
 * Print the box.
 *
 * @param WP_Post $post Partner.
 */
function icisb_partner_meta_box( $post ) {
	$meta = static function ( $key ) use ( $post ) {
		return (string) get_post_meta( $post->ID, '_icisb_' . $key, true );
	};

	$sector = wp_get_object_terms( $post->ID, 'icisb_sector', array( 'fields' => 'ids' ) );

	wp_nonce_field( 'icisb_partner_save', 'icisb_partner_nonce' );
	?>
	<div class="icisb-box">
		<p>
			<label for="icisb-partner-type"><?php esc_html_e( 'Type', 'icisb-core' ); ?></label>
			<select id="icisb-partner-type" name="icisb_partner[type]">
				<?php foreach ( icisb_partner_types() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $meta( 'partner_type' ), $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p>
			<label for="icisb_sector"><?php esc_html_e( 'Sector', 'icisb-core' ); ?></label>
			<?php
			wp_dropdown_categories(
				array(
					'taxonomy'          => 'icisb_sector',
					'name'              => 'icisb_partner[sector]',
					'id'                => 'icisb_sector',
					'selected'          => $sector ? (int) $sector[0] : 0,
					'hide_empty'        => false,
					'show_option_none'  => __( 'None', 'icisb-core' ),
					'option_none_value' => 0,
				)
			);
			?>
		</p>
		<p>
			<label for="icisb-partner-website"><?php esc_html_e( 'Website', 'icisb-core' ); ?></label>
			<input type="url" class="regular-text" id="icisb-partner-website" name="icisb_partner[website]" value="<?php echo esc_attr( $meta( 'website' ) ); ?>">
		</p>
		<?php icisb_media_field( 'icisb_partner[logo_id]', (int) $meta( 'logo_id' ), 'image', __( 'Logo', 'icisb-core' ) ); ?>

		<?php if ( current_user_can( 'icisb_approve' ) ) : ?>
			<fieldset>
				<legend><?php esc_html_e( 'Approval', 'icisb-core' ); ?></legend>
				<label class="icisb-inline"><input type="checkbox" name="icisb_partner[display_approved]" value="1" <?php checked( $meta( 'display_approved' ) ); ?>> <?php esc_html_e( 'Show on the website', 'icisb-core' ); ?></label>
				<label class="icisb-inline"><input type="checkbox" name="icisb_partner[logo_approved]" value="1" <?php checked( $meta( 'logo_approved' ) ); ?>> <?php esc_html_e( 'Show the logo', 'icisb-core' ); ?></label>
			</fieldset>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'An administrator approves entries and logos. Changing the name, website or logo removes that approval.', 'icisb-core' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Save the box.
 *
 * @param int $post_id Partner ID.
 */
function icisb_partner_save( $post_id ) {
	if ( ! isset( $_POST['icisb_partner_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['icisb_partner_nonce'] ), 'icisb_partner_save' ) ) {
		return;
	}

	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Each value is cleaned below.
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$in = isset( $_POST['icisb_partner'] ) && is_array( $_POST['icisb_partner'] ) ? wp_unslash( $_POST['icisb_partner'] ) : array();

	$type   = sanitize_key( $in['type'] ?? '' );
	$logo   = absint( $in['logo_id'] ?? 0 );
	$sector = absint( $in['sector'] ?? 0 );

	wp_set_object_terms( $post_id, $sector && term_exists( $sector, 'icisb_sector' ) ? array( $sector ) : array(), 'icisb_sector' );

	update_post_meta( $post_id, '_icisb_partner_type', isset( icisb_partner_types()[ $type ] ) ? $type : 'client' );
	update_post_meta( $post_id, '_icisb_website', esc_url_raw( trim( (string) ( $in['website'] ?? '' ) ), array( 'http', 'https' ) ) );
	update_post_meta( $post_id, '_icisb_logo_id', str_starts_with( (string) get_post_mime_type( $logo ), 'image/' ) && $logo ? $logo : 0 );

	if ( current_user_can( 'icisb_approve' ) ) {
		foreach ( array( 'display_approved', 'logo_approved' ) as $flag ) {
			update_post_meta( $post_id, '_icisb_' . $flag, empty( $in[ $flag ] ) ? '' : '1' );
		}
	}
}

/**
 * Add columns before the date.
 *
 * @param array $columns Columns.
 * @return array
 */
function icisb_partner_columns( $columns ) {
	$date = $columns['date'] ?? null;
	unset( $columns['date'] );

	$columns['icisb_type']    = __( 'Type', 'icisb-core' );
	$columns['icisb_display'] = __( 'Approved', 'icisb-core' );
	$columns['icisb_logo']    = __( 'Logo', 'icisb-core' );

	if ( $date ) {
		$columns['date'] = $date;
	}

	return $columns;
}

/**
 * Print one cell.
 *
 * @param string $column  Column key.
 * @param int    $post_id Partner ID.
 */
function icisb_partner_column( $column, $post_id ) {
	if ( 'icisb_type' === $column ) {
		echo esc_html( icisb_partner_types()[ get_post_meta( $post_id, '_icisb_partner_type', true ) ] ?? '' );
	} elseif ( 'icisb_display' === $column ) {
		echo esc_html( get_post_meta( $post_id, '_icisb_display_approved', true ) ? __( 'Yes', 'icisb-core' ) : __( 'No', 'icisb-core' ) );
	} elseif ( 'icisb_logo' === $column ) {
		if ( ! get_post_meta( $post_id, '_icisb_logo_id', true ) ) {
			esc_html_e( 'None', 'icisb-core' );
		} else {
			echo esc_html( get_post_meta( $post_id, '_icisb_logo_approved', true ) ? __( 'Approved', 'icisb-core' ) : __( 'Not approved', 'icisb-core' ) );
		}
	}
}

/**
 * Offer "Approve" to approvers.
 *
 * @param array $actions Bulk actions.
 * @return array
 */
function icisb_partner_bulk_actions( $actions ) {
	if ( current_user_can( 'icisb_approve' ) ) {
		$actions['icisb_approve'] = __( 'Approve', 'icisb-core' );
	}

	return $actions;
}

/**
 * Approve the entry and its logo. WordPress has already checked the nonce.
 *
 * @param string $redirect Return address.
 * @param string $action   Action.
 * @param int[]  $ids      Partner IDs.
 * @return string
 */
function icisb_partner_bulk_approve( $redirect, $action, $ids ) {
	if ( 'icisb_approve' !== $action || ! current_user_can( 'icisb_approve' ) ) {
		return $redirect;
	}

	$count = 0;

	foreach ( array_map( 'absint', $ids ) as $id ) {
		if ( 'icisb_partner' !== get_post_type( $id ) ) {
			continue;
		}

		update_post_meta( $id, '_icisb_display_approved', '1' );

		if ( get_post_meta( $id, '_icisb_logo_id', true ) ) {
			update_post_meta( $id, '_icisb_logo_approved', '1' );
		}

		++$count;
	}

	return add_query_arg( 'icisb_approved', $count, $redirect );
}

/**
 * Say how many were approved.
 */
function icisb_partner_bulk_notice() {
	// Only prints a number.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$count = isset( $_GET['icisb_approved'] ) ? absint( $_GET['icisb_approved'] ) : 0;

	if ( $count && 'edit-icisb_partner' === get_current_screen()->id ) {
		/* translators: %d: number of entries. */
		printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( sprintf( _n( '%d entry approved.', '%d entries approved.', $count, 'icisb-core' ), $count ) ) );
	}
}
