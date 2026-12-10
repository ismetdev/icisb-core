<?php
/**
 * Person box, list columns and drag to reorder.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes_icisb_person', 'icisb_person_add_meta_box' );
add_action( 'save_post_icisb_person', 'icisb_person_save' );
add_filter( 'manage_icisb_person_posts_columns', 'icisb_person_columns' );
add_action( 'manage_icisb_person_posts_custom_column', 'icisb_person_column', 10, 2 );
add_action( 'pre_get_posts', 'icisb_person_admin_order' );
add_action( 'admin_enqueue_scripts', 'icisb_person_assets' );
add_action( 'wp_ajax_icisb_person_order', 'icisb_person_save_order' );

/**
 * Longest short bio, in characters.
 *
 * @return int
 */
function icisb_person_bio_limit() {
	return 300;
}

/**
 * Add the box.
 */
function icisb_person_add_meta_box() {
	add_meta_box( 'icisb-person', __( 'Details', 'icisb-core' ), 'icisb_person_meta_box', 'icisb_person', 'normal', 'high' );
}

/**
 * Print the box.
 *
 * @param WP_Post $post Person.
 */
function icisb_person_meta_box( $post ) {
	$meta  = static function ( $key ) use ( $post ) {
		return (string) get_post_meta( $post->ID, '_icisb_' . $key, true );
	};
	$group = wp_get_object_terms( $post->ID, 'icisb_person_group', array( 'fields' => 'ids' ) );

	wp_nonce_field( 'icisb_person_save', 'icisb_person_nonce' );
	?>
	<div class="icisb-box">
		<p>
			<label for="icisb-person-position"><?php esc_html_e( 'Position', 'icisb-core' ); ?></label>
			<input type="text" class="widefat" id="icisb-person-position" name="icisb_person[position]" value="<?php echo esc_attr( $meta( 'position' ) ); ?>" placeholder="<?php esc_attr_e( 'For example: Chief Executive Officer', 'icisb-core' ); ?>">
		</p>
		<p>
			<label for="icisb_person_group"><?php esc_html_e( 'Group', 'icisb-core' ); ?></label>
			<?php
			wp_dropdown_categories(
				array(
					'taxonomy'          => 'icisb_person_group',
					'name'              => 'icisb_person[group]',
					'id'                => 'icisb_person_group',
					'selected'          => $group ? (int) $group[0] : 0,
					'hide_empty'        => false,
					'show_option_none'  => __( 'None', 'icisb-core' ),
					'option_none_value' => 0,
				)
			);
			?>
		</p>
		<?php icisb_media_field( 'icisb_person[photo_id]', (int) $meta( 'photo_id' ), 'image', __( 'Photo', 'icisb-core' ) ); ?>
		<p class="description"><?php esc_html_e( 'The photo shows on the website once an administrator approves it in the media library.', 'icisb-core' ); ?></p>
		<p>
			<label for="icisb-person-bio"><?php esc_html_e( 'Short bio (optional)', 'icisb-core' ); ?></label>
			<textarea class="widefat" rows="4" id="icisb-person-bio" name="icisb_person[bio]" maxlength="<?php echo esc_attr( icisb_person_bio_limit() ); ?>"><?php echo esc_textarea( $meta( 'bio' ) ); ?></textarea>
			<span class="description">
				<?php
				/* translators: %d: number of characters. */
				echo esc_html( sprintf( __( 'About %d characters at most.', 'icisb-core' ), icisb_person_bio_limit() ) );
				?>
			</span>
		</p>
		<p>
			<label for="icisb-person-linkedin"><?php esc_html_e( 'LinkedIn address (optional)', 'icisb-core' ); ?></label>
			<input type="url" class="widefat" id="icisb-person-linkedin" name="icisb_person[linkedin_url]" value="<?php echo esc_attr( $meta( 'linkedin_url' ) ); ?>" placeholder="https://www.linkedin.com/in/">
		</p>
		<p class="description"><?php esc_html_e( 'Order: use the Sort order box on the right, or drag the rows in the People list.', 'icisb-core' ); ?></p>
	</div>
	<?php
}

/**
 * Save the box.
 *
 * @param int $post_id Person ID.
 */
function icisb_person_save( $post_id ) {
	if ( ! isset( $_POST['icisb_person_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['icisb_person_nonce'] ), 'icisb_person_save' ) ) {
		return;
	}

	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Each value is cleaned below.
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$in = isset( $_POST['icisb_person'] ) && is_array( $_POST['icisb_person'] ) ? wp_unslash( $_POST['icisb_person'] ) : array();

	$text  = static function ( $key ) use ( $in ) {
		return isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? (string) $in[ $key ] : '';
	};
	$photo = absint( $text( 'photo_id' ) );
	$group = absint( $text( 'group' ) );
	$bio   = sanitize_textarea_field( $text( 'bio' ) );
	$limit = icisb_person_bio_limit();

	wp_set_object_terms( $post_id, $group && term_exists( $group, 'icisb_person_group' ) ? array( $group ) : array(), 'icisb_person_group' );

	update_post_meta( $post_id, '_icisb_position', sanitize_text_field( $text( 'position' ) ) );
	update_post_meta( $post_id, '_icisb_bio', mb_substr( $bio, 0, $limit * 2 ) );
	update_post_meta( $post_id, '_icisb_linkedin_url', esc_url_raw( trim( $text( 'linkedin_url' ) ), array( 'http', 'https' ) ) );
	update_post_meta( $post_id, '_icisb_photo_id', $photo && str_starts_with( (string) get_post_mime_type( $photo ), 'image/' ) ? $photo : 0 );
}

/**
 * Add position and photo columns.
 *
 * @param array $columns Columns.
 * @return array
 */
function icisb_person_columns( $columns ) {
	$date = $columns['date'] ?? null;
	unset( $columns['date'] );

	$columns['icisb_position'] = __( 'Position', 'icisb-core' );
	$columns['icisb_photo']    = __( 'Photo', 'icisb-core' );

	if ( $date ) {
		$columns['date'] = $date;
	}

	return $columns;
}

/**
 * Print one cell.
 *
 * @param string $column  Column key.
 * @param int    $post_id Person ID.
 */
function icisb_person_column( $column, $post_id ) {
	if ( 'icisb_position' === $column ) {
		echo esc_html( (string) get_post_meta( $post_id, '_icisb_position', true ) );
	} elseif ( 'icisb_photo' === $column ) {
		$photo = (int) get_post_meta( $post_id, '_icisb_photo_id', true );

		if ( ! $photo ) {
			esc_html_e( 'None', 'icisb-core' );
		} elseif ( icisb_image_is_approved( $photo ) ) {
			esc_html_e( 'Approved', 'icisb-core' );
		} else {
			esc_html_e( 'Waiting for approval', 'icisb-core' );
		}
	}
}

/**
 * The People list follows the sort order unless the person picks another column.
 *
 * @param WP_Query $query Query.
 */
function icisb_person_admin_order( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'icisb_person' !== $query->get( 'post_type' ) || $query->get( 'orderby' ) ) {
		return;
	}

	$query->set(
		'orderby',
		array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		)
	);
}

/**
 * Drag to reorder on the People list.
 *
 * @param string $hook Admin page.
 */
function icisb_person_assets( $hook ) {
	if ( 'edit.php' !== $hook || ! current_user_can( 'edit_others_icisb_people' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown -- custom capability of the people type.
		return;
	}

	$screen = get_current_screen();

	if ( ! $screen || 'icisb_person' !== $screen->post_type ) {
		return;
	}

	wp_enqueue_script( 'icisb-admin-people', plugins_url( 'assets/js/admin-people.js', ICISB_CORE_FILE ), array( 'jquery-ui-sortable' ), filemtime( ICISB_CORE_DIR . 'assets/js/admin-people.js' ), true );
	wp_localize_script(
		'icisb-admin-people',
		'icisbPeople',
		array(
			'url'   => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'icisb_person_order' ),
			'saved' => __( 'Order saved.', 'icisb-core' ),
			'error' => __( 'The order could not be saved. Reload the page and try again.', 'icisb-core' ),
		)
	);
}

/**
 * Save a new order. The rows keep the sort numbers they already had, in the new order.
 */
function icisb_person_save_order() {
	check_ajax_referer( 'icisb_person_order', 'nonce' );

	if ( ! current_user_can( 'edit_others_icisb_people' ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown -- custom capability of the people type.
		wp_send_json_error( null, 403 );
	}

	// phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$ids = isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) ? array_values( array_unique( array_filter( array_map( 'absint', wp_unslash( $_POST['ids'] ) ) ) ) ) : array();
	$ids = array_values(
		array_filter(
			$ids,
			static function ( $id ) {
				return 'icisb_person' === get_post_type( $id ) && current_user_can( 'edit_post', $id );
			}
		)
	);

	if ( count( $ids ) < 2 ) {
		wp_send_json_error( null, 400 );
	}

	global $wpdb;

	$slots = array();

	foreach ( $ids as $id ) {
		$slots[] = (int) get_post_field( 'menu_order', $id );
	}

	sort( $slots );

	// Equal numbers (all zero at the start) cannot show an order. Number the rows instead.
	if ( count( array_unique( $slots ) ) < count( $slots ) ) {
		$slots = range( 1, count( $ids ) );
	}

	foreach ( $ids as $index => $id ) {
		$wpdb->update( $wpdb->posts, array( 'menu_order' => $slots[ $index ] ), array( 'ID' => $id ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- menu_order only, cache cleared below.
		clean_post_cache( $id );
	}

	wp_send_json_success();
}
