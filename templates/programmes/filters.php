<?php
/**
 * Programme filter form. A plain GET form, so it works without JavaScript.
 *
 * Args: action, results (id of the results box), chosen (values), options (from
 * icisb_get_programme_filter_options()).
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$icisb_months = array();

foreach ( $args['options']['months'] as $icisb_month ) {
	$icisb_months[] = array(
		'slug' => $icisb_month,
		'name' => mysql2date( 'F Y', $icisb_month . '-01' ),
	);
}

$icisb_selects = array(
	'category' => array( __( 'Category', 'icisb-core' ), __( 'All Categories', 'icisb-core' ), $args['options']['categories'] ),
	'month'    => array( __( 'Month', 'icisb-core' ), __( 'All Months', 'icisb-core' ), $icisb_months ),
	'mode'     => array( __( 'Delivery mode', 'icisb-core' ), __( 'All Delivery Modes', 'icisb-core' ), $args['options']['modes'] ),
	'type'     => array( __( 'Training type', 'icisb-core' ), __( 'All Training Types', 'icisb-core' ), $args['options']['types'] ),
);
?>
<form class="icisb-filters" method="get" action="<?php echo esc_url( $args['action'] ); ?>" data-icisb-filter="<?php echo esc_attr( $args['results'] ); ?>">
	<?php foreach ( $icisb_selects as $icisb_key => list( $icisb_label, $icisb_all, $icisb_list ) ) : ?>
		<div class="icisb-field">
			<label class="screen-reader-text" for="<?php echo esc_attr( $args['results'] ); ?>-<?php echo esc_attr( $icisb_key ); ?>"><?php echo esc_html( $icisb_label ); ?></label>
			<select class="icisb-field__control" id="<?php echo esc_attr( $args['results'] ); ?>-<?php echo esc_attr( $icisb_key ); ?>" name="prog_<?php echo esc_attr( $icisb_key ); ?>">
				<option value=""><?php echo esc_html( $icisb_all ); ?></option>
				<?php foreach ( $icisb_list as $icisb_option ) : ?>
					<option value="<?php echo esc_attr( $icisb_option['slug'] ); ?>" <?php selected( isset( $args['chosen'][ $icisb_key ] ) ? $args['chosen'][ $icisb_key ] : '', $icisb_option['slug'] ); ?>><?php echo esc_html( $icisb_option['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
	<?php endforeach; ?>
	<button type="submit" class="icisb-btn"><?php esc_html_e( 'Filter', 'icisb-core' ); ?></button>
</form>
