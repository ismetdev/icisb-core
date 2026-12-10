<?php
/**
 * Sample content for local testing. Not available on a production site.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'icisb_sample_menu', 12 );
add_action( 'admin_post_icisb_sample', 'icisb_sample_handle' );

/**
 * Whether sample data may be used here.
 *
 * @return bool
 */
function icisb_sample_allowed() {
	return 'production' !== wp_get_environment_type();
}

/**
 * Add the page under ICISB Settings.
 */
function icisb_sample_menu() {
	if ( icisb_sample_allowed() ) {
		add_submenu_page( 'icisb-settings', __( 'Sample Data', 'icisb-core' ), __( 'Sample Data', 'icisb-core' ), icisb_settings_capability(), 'icisb-sample', 'icisb_sample_page' );
	}
}

/**
 * IDs of all sample items, in any status.
 *
 * @return int[]
 */
function icisb_sample_ids() {
	return get_posts(
		array(
			'post_type'      => array( 'icisb_programme', 'post', 'icisb_partner', 'icisb_consultancy', 'icisb_corporate' ),
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
			'posts_per_page' => -1, // phpcs:ignore WordPress.WP.PostsPerPage
			'fields'         => 'ids',
			'meta_key'       => '_icisb_sample', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

/**
 * Term ID for a sample term, created and tagged if missing.
 *
 * @param string $name     Name without the prefix.
 * @param string $taxonomy Taxonomy.
 * @return int
 */
function icisb_sample_term( $name, $taxonomy ) {
	$name  = 'Sample: ' . $name;
	$found = term_exists( $name, $taxonomy );

	if ( $found ) {
		return (int) $found['term_id'];
	}

	$term = wp_insert_term( $name, $taxonomy );

	if ( is_wp_error( $term ) ) {
		return 0;
	}

	add_term_meta( $term['term_id'], '_icisb_sample', '1' );

	return (int) $term['term_id'];
}

/**
 * Insert one tagged sample item.
 *
 * @param array $post Post data. The title gets the prefix.
 * @param array $meta Meta without the _icisb_ prefix.
 * @return int
 */
function icisb_sample_insert( array $post, array $meta ) {
	$post['post_title']  = 'Sample: ' . $post['post_title'];
	$post['post_status'] = 'publish';
	$post['meta_input']  = array( '_icisb_sample' => '1' );

	foreach ( $meta as $key => $value ) {
		$post['meta_input'][ '_icisb_' . $key ] = $value;
	}

	return (int) wp_insert_post( wp_slash( $post ) );
}

/**
 * Date a number of months ahead, on a given day.
 *
 * @param int $months Months from now.
 * @param int $day    Day of the month.
 * @return string Y-m-d.
 */
function icisb_sample_date( $months, $day ) {
	$first = new DateTimeImmutable( wp_date( 'Y-m' ) . '-01' );

	return $first->modify( "+{$months} months" )->format( 'Y-m-' ) . sprintf( '%02d', $day );
}

/**
 * Create two sample services of each type.
 *
 * @return int[] IDs.
 */
function icisb_sample_create_services() {
	$ids = array();

	// Two sample services of each type. Sample amounts are only for layout tests.
	$services = array(
		array( 'icisb_consultancy', 'Strategy Review', 'Sample summary of a consultancy service.', '', '' ),
		array( 'icisb_consultancy', 'Process Improvement', 'Sample summary of another consultancy service.', '4500', 'per project' ),
		array( 'icisb_corporate', 'Team Communication Workshop', 'Sample summary of a corporate training offer.', '', '' ),
		array( 'icisb_corporate', 'Leadership Day', 'Sample summary of another corporate training offer.', '3000', 'per group' ),
	);

	$benefits     = array(
		array(
			'title' => 'First sample benefit',
			'text'  => 'Sample text.',
		),
		array(
			'title' => 'Second sample benefit',
			'text'  => 'Sample text.',
		),
	);
	$deliverables = array(
		array(
			'title' => 'Sample report',
			'text'  => 'Sample text.',
		),
	);
	$faq          = array(
		array(
			'question' => 'Is this a sample question?',
			'answer'   => 'Yes. This is sample text.',
		),
	);

	foreach ( $services as list( $type, $title, $summary, $amount, $unit ) ) {
		$meta = array(
			'svc_overview'     => '<p>This is sample text for testing the website layout. It does not describe a real service.</p>',
			'svc_benefits'     => wp_json_encode( $benefits ),
			'svc_deliverables' => wp_json_encode( $deliverables ),
			'svc_audience'     => '<p>Sample audience text.</p>',
			'svc_faq'          => wp_json_encode( $faq ),
			'svc_price_amount' => $amount,
			'svc_price_unit'   => $unit,
			'svc_price_quote'  => '' === $amount ? '1' : '',
		);

		if ( 'icisb_corporate' === $type ) {
			$meta['svc_format']   = array( 'physical', 'online' );
			$meta['svc_duration'] = '1 day';
		}

		$ids[] = icisb_sample_insert(
			array(
				'post_type'    => $type,
				'post_title'   => $title,
				'post_excerpt' => $summary,
			),
			array_filter(
				$meta,
				static function ( $value ) {
					return '' !== $value;
				}
			)
		);
	}

	return $ids;
}

/**
 * Create the sample content, unless some exists.
 *
 * @return bool
 */
function icisb_sample_create() {
	if ( ! icisb_sample_allowed() ) {
		return false;
	}

	// Sample data from version 1 exists but has no services yet: add only the services.
	if ( icisb_sample_ids() ) {
		$has_services = get_posts(
			array(
				'post_type'      => array( 'icisb_consultancy', 'icisb_corporate' ),
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_icisb_sample', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);

		if ( $has_services ) {
			return false;
		}

		icisb_sample_create_services();
		icisb_purge_cache();

		return true;
	}

	// Title, category, type, modes, months ahead, fee, featured, open, HRD, duration.
	$programmes = array(
		array( 'Leading High Performing Teams', 'Leadership', 'Short Course', array( 'physical' ), array( 1 ), '1200', true, true, true, '2 days' ),
		array( 'Data Dashboards for Managers', 'Digital Skills', 'Workshop', array( 'online' ), array( 2, 5 ), '850', true, true, true, '1 day' ),
		array( 'Workplace Safety Essentials', 'Safety', 'Certification', array( 'in-house' ), array( 3 ), '', true, false, false, '3 days' ),
		array( 'Finance Basics for Non-Finance Staff', 'Finance', 'Short Course', array( 'physical', 'online' ), array( 4 ), '990', false, true, true, '2 days' ),
		array( 'Cyber Awareness Briefing', 'Digital Skills', 'Seminar', array( 'online', 'in-house' ), array( 5 ), '0', false, true, false, 'Half day' ),
		array( 'Coaching Skills for Supervisors', 'Leadership', 'Workshop', array( 'physical', 'in-house' ), array( 6 ), '1500', false, false, true, '2 days' ),
	);

	foreach ( $programmes as list( $title, $category, $type, $modes, $months, $fee, $featured, $open, $hrd, $duration ) ) {
		$sessions = array();

		foreach ( $months as $index => $month ) {
			$mode       = $modes[ $index % count( $modes ) ];
			$sessions[] = array(
				'start' => icisb_sample_date( $month, 10 ),
				'end'   => icisb_sample_date( $month, 11 ),
				'venue' => 'online' === $mode ? 'Online' : 'Sample Training Room',
				'mode'  => $mode,
			);
		}

		$id = icisb_sample_insert(
			array(
				'post_type'    => 'icisb_programme',
				'post_title'   => $title,
				'post_excerpt' => 'This is sample text for testing the website layout.',
				'post_content' => 'This is sample text for testing the website layout. It does not describe a real programme.',
			),
			array(
				'modes'      => $modes,
				'sessions'   => $sessions,
				'fee_amount' => $fee,
				'fee_note'   => '' === $fee ? 'Fee on request' : 'Per participant',
				'featured'   => $featured ? '1' : '',
				'reg_open'   => $open ? '1' : '',
				'hrd'        => $hrd ? '1' : '',
				'duration'   => $duration,
				'objectives' => "First sample objective\nSecond sample objective\nThird sample objective",
			)
		);

		wp_set_object_terms( $id, icisb_sample_term( $category, 'icisb_prog_cat' ), 'icisb_prog_cat' );
		wp_set_object_terms( $id, icisb_sample_term( $type, 'icisb_prog_type' ), 'icisb_prog_type' );
	}

	$activity = term_exists( 'Activity', 'category' );
	// Title, start, end, time, venue, mode.
	$events = array(
		array( 'Open Day', icisb_sample_date( 1, 15 ), '', '9.00 am to 4.00 pm', 'Sample Hall', 'physical' ),
		array( 'Industry Webinar', icisb_sample_date( 2, 5 ), '', '10.00 am', 'Online', 'online' ),
		array( 'Two Month Study Visit', icisb_sample_date( 2, 27 ), icisb_sample_date( 3, 2 ), '', 'Sample Campus', 'physical' ),
		array( 'Networking Evening', icisb_sample_date( 4, 20 ), '', '7.30 pm', 'Sample Hall', 'physical' ),
	);

	foreach ( $events as list( $title, $start, $end, $time, $venue, $mode ) ) {
		icisb_sample_insert(
			array(
				'post_type'     => 'post',
				'post_title'    => $title,
				'post_content'  => 'This is sample text for testing the website layout.',
				'post_category' => $activity ? array( (int) $activity['term_id'] ) : array(),
			),
			array(
				'is_event'    => '1',
				'event_start' => $start,
				'event_end'   => $end,
				'event_time'  => $time,
				'event_venue' => $venue,
				'event_mode'  => $mode,
			)
		);
	}

	// Name, type, sector.
	$partners = array(
		array( 'Alpha Agency', 'client', 'Government Agencies' ),
		array( 'Beta University', 'partner', 'Universities' ),
		array( 'Gamma Holdings', 'client', 'Corporate Organisations' ),
		array( 'Delta Industries', 'partner', 'Industry Partners' ),
		array( 'Epsilon Foundation', 'client', 'NGOs / Institutions' ),
		array( 'Zeta Ministry', 'client', 'Government Agencies' ),
	);

	foreach ( $partners as $order => list( $name, $type, $sector ) ) {
		$id   = icisb_sample_insert(
			array(
				'post_type'  => 'icisb_partner',
				'post_title' => $name,
				'menu_order' => $order,
			),
			array(
				'partner_type'     => $type,
				'display_approved' => '1',
			)
		);
		$term = term_exists( $sector, 'icisb_sector' );

		if ( $term ) {
			wp_set_object_terms( $id, (int) $term['term_id'], 'icisb_sector' );
		}
	}

	icisb_sample_create_services();

	icisb_purge_cache();

	return true;
}

/**
 * Delete every sample item and the sample terms.
 *
 * @return int Number of items deleted.
 */
function icisb_sample_remove() {
	$ids = icisb_sample_ids();

	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
	}

	foreach ( array( 'icisb_prog_cat', 'icisb_prog_type' ) as $taxonomy ) {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'fields'     => 'ids',
				'meta_key'   => '_icisb_sample', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);

		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			wp_delete_term( $term, $taxonomy );
		}
	}

	icisb_purge_cache();

	return count( $ids );
}

/**
 * Handle the two buttons.
 */
function icisb_sample_handle() {
	if ( ! icisb_sample_allowed() || ! current_user_can( icisb_settings_capability() ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'icisb-core' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'icisb_sample' );

	if ( isset( $_POST['remove'] ) ) {
		icisb_sample_remove();
	} else {
		icisb_sample_create();
	}

	wp_safe_redirect( admin_url( 'admin.php?page=icisb-sample' ) );
	exit;
}

/**
 * Print the page.
 */
function icisb_sample_page() {
	if ( ! icisb_sample_allowed() || ! current_user_can( icisb_settings_capability() ) ) {
		return;
	}

	$count = count( icisb_sample_ids() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Sample Data', 'icisb-core' ); ?></h1>
		<p><?php esc_html_e( 'Made-up programmes, events and partners for testing. Each title starts with "Sample:".', 'icisb-core' ); ?></p>
		<?php /* translators: %d: number of items. */ ?>
		<p><?php echo esc_html( sprintf( __( 'Sample items now: %d', 'icisb-core' ), $count ) ); ?></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="icisb_sample">
			<?php wp_nonce_field( 'icisb_sample' ); ?>
			<?php
			if ( $count ) {
				submit_button( __( 'Remove all', 'icisb-core' ), 'delete', 'remove', false );
			} else {
				submit_button( __( 'Create', 'icisb-core' ), 'primary', 'create', false );
			}
			?>
		</form>
	</div>
	<?php
}
