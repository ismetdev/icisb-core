<?php
/**
 * Entry list table. Loaded only on the entries screen.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';

/**
 * The list.
 */
class ICISB_Entry_List_Table extends WP_List_Table {

	/**
	 * Set names.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'entry',
				'plural'   => 'entries',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'     => '<input type="checkbox">',
			'date'   => __( 'Received', 'icisb-core' ),
			'form'   => __( 'Form', 'icisb-core' ),
			'name'   => __( 'Name', 'icisb-core' ),
			'email'  => __( 'Email', 'icisb-core' ),
			'status' => __( 'Status', 'icisb-core' ),
			'mail'   => __( 'Mail', 'icisb-core' ),
		);
	}

	/**
	 * Bulk actions.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array( 'delete' => __( 'Delete permanently', 'icisb-core' ) );
	}

	/**
	 * Load one page of entries.
	 */
	public function prepare_items() {
		$query = new WP_Query(
			array_merge(
				icisb_entry_query_args( icisb_entry_filters() ),
				array(
					'posts_per_page' => 20,
					'paged'          => $this->get_pagenum(),
					'fields'         => 'ids',
				)
			)
		);

		$this->_column_headers = array( $this->get_columns(), array(), array(), 'date' );
		$this->items           = $query->posts;

		$this->set_pagination_args(
			array(
				'total_items' => $query->found_posts,
				'per_page'    => 20,
			)
		);
	}

	/**
	 * Tick box.
	 *
	 * @param int $item Entry ID.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return '<input type="checkbox" name="entry[]" value="' . (int) $item . '">';
	}

	/**
	 * Date with the row links.
	 *
	 * @param int $item Entry ID.
	 * @return string
	 */
	protected function column_date( $item ) {
		$view = wp_nonce_url( admin_url( 'admin.php?page=icisb-entries&view=' . (int) $item ), 'icisb_view_' . (int) $item );

		return '<a href="' . esc_url( $view ) . '"><strong>' . esc_html( get_the_date( 'Y-m-d H:i', $item ) ) . '</strong></a>'
			. $this->row_actions(
				array(
					'view'   => '<a href="' . esc_url( $view ) . '">' . esc_html__( 'View', 'icisb-core' ) . '</a>',
					'delete' => '<a href="' . esc_url( admin_url( 'admin.php?page=icisb-entries&action=delete&entry[]=' . (int) $item ) ) . '">' . esc_html__( 'Delete permanently', 'icisb-core' ) . '</a>',
				)
			);
	}

	/**
	 * Other cells.
	 *
	 * @param int    $item   Entry ID.
	 * @param string $column Column.
	 * @return string
	 */
	protected function column_default( $item, $column ) {
		$fields = (array) get_post_meta( $item, '_icisb_fields', true );
		$meta   = static function ( $key ) use ( $item ) {
			return (string) get_post_meta( $item, '_icisb_' . $key, true );
		};

		$values = array(
			'form'   => icisb_forms()[ $meta( 'form' ) ] ?? '',
			'name'   => $fields['full_name'] ?? $fields['contact_person'] ?? '',
			'email'  => $meta( 'email' ),
			'status' => icisb_entry_statuses()[ $meta( 'status' ) ] ?? '',
			'mail'   => 'failed' === $meta( 'mail_result' ) ? __( 'Failed', 'icisb-core' ) : __( 'Sent', 'icisb-core' ),
		);

		return esc_html( $values[ $column ] ?? '' );
	}
}
