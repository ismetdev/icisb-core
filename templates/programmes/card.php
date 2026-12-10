<?php
/**
 * Programme card.
 *
 * Args: a programme item from icisb_get_programmes(), plus show_month (Y-m, or
 * empty) to show the session of the filtered month. Lines without a value are
 * left out. "Register Now" shows only when registration is open.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$icisb_modes   = array_intersect_key( icisb_programme_modes(), array_flip( $args['modes'] ) );
$icisb_session = icisb_card_session( $args, $args['show_month'] );
$icisb_lines   = array_filter(
	array(
		__( 'Date', 'icisb-core' )     => icisb_format_session_dates( $icisb_session ),
		__( 'Duration', 'icisb-core' ) => $args['duration'],
		__( 'Mode', 'icisb-core' )     => implode( ' / ', $icisb_modes ),
		__( 'Venue', 'icisb-core' )    => isset( $icisb_session['venue'] ) ? $icisb_session['venue'] : '',
	),
	'strlen'
);
?>
<article class="icisb-programme icisb-card">
	<?php
	if ( $args['image_id'] ) {
		echo wp_get_attachment_image( $args['image_id'], 'medium_large', false, array( 'class' => 'icisb-programme__image' ) );
	}
	?>
	<div class="icisb-card__body">
		<?php if ( $args['is_sample'] ) : ?>
			<span class="icisb-badge icisb-badge--sample"><?php esc_html_e( 'Sample', 'icisb-core' ); ?></span>
		<?php endif; ?>
		<h3 class="icisb-programme__title"><?php echo esc_html( $args['title'] ); ?></h3>
		<?php if ( $icisb_lines ) : ?>
			<ul class="icisb-programme__meta">
				<?php foreach ( $icisb_lines as $icisb_label => $icisb_text ) : ?>
					<li><span class="icisb-programme__label"><?php echo esc_html( $icisb_label ); ?>:</span> <?php echo esc_html( $icisb_text ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php if ( $args['hrd_claimable'] ) : ?>
			<span class="icisb-badge icisb-badge--hrd"><?php esc_html_e( 'HRD Corp Claimable', 'icisb-core' ); ?></span>
		<?php endif; ?>
		<div class="icisb-card__actions">
			<a class="icisb-btn icisb-btn--outline" href="<?php echo esc_url( $args['url'] ); ?>">
				<?php esc_html_e( 'View Details', 'icisb-core' ); ?>
				<span class="screen-reader-text">: <?php echo esc_html( $args['title'] ); ?></span>
			</a>
			<?php if ( $args['registration_open'] && $args['register_url'] ) : ?>
				<a class="icisb-btn icisb-btn--gold" href="<?php echo esc_url( $args['register_url'] ); ?>">
					<?php esc_html_e( 'Register Now', 'icisb-core' ); ?>
					<span class="screen-reader-text">: <?php echo esc_html( $args['title'] ); ?></span>
				</a>
			<?php endif; ?>
		</div>
	</div>
</article>
