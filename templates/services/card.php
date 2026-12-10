<?php
/**
 * Service card.
 *
 * Args: a service item from icisb_get_services().
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$icisb_price = '';

if ( 'quote' === $args['price']['mode'] ) {
	$icisb_price = __( 'Contact us for quotation', 'icisb-core' );
} elseif ( 'amount' === $args['price']['mode'] ) {
	$icisb_price = trim( 'RM ' . number_format_i18n( $args['price']['amount'], 2 ) . ' ' . $args['price']['unit'] );
}
?>
<article class="icisb-service icisb-card">
	<?php
	if ( $args['hero_image_id'] ) {
		echo wp_get_attachment_image( $args['hero_image_id'], 'medium_large', false, array( 'class' => 'icisb-service__image' ) );
	}
	?>
	<div class="icisb-card__body">
		<?php if ( $args['is_sample'] ) : ?>
			<span class="icisb-badge icisb-badge--sample"><?php esc_html_e( 'Sample', 'icisb-core' ); ?></span>
		<?php endif; ?>
		<h3 class="icisb-service__title"><a href="<?php echo esc_url( $args['url'] ); ?>"><?php echo esc_html( $args['title'] ); ?></a></h3>
		<?php if ( '' !== $args['summary'] ) : ?>
			<p class="icisb-caption"><?php echo esc_html( $args['summary'] ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $icisb_price ) : ?>
			<p class="icisb-service__price"><?php echo esc_html( $icisb_price ); ?></p>
		<?php endif; ?>
		<div class="icisb-card__actions">
			<a class="icisb-btn icisb-btn--outline" href="<?php echo esc_url( $args['url'] ); ?>">
				<?php esc_html_e( 'View Details', 'icisb-core' ); ?>
				<span class="screen-reader-text">: <?php echo esc_html( $args['title'] ); ?></span>
			</a>
		</div>
	</div>
</article>
