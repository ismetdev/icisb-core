<?php
/**
 * News card. Event posts show a date badge.
 *
 * Args: post (WP_Post), event (event item or null), image_id (0 unless approved).
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$icisb_post  = $args['post'];
$icisb_event = $args['event'];
?>
<article class="icisb-news icisb-card">
	<?php
	if ( $args['image_id'] ) {
		echo wp_get_attachment_image( $args['image_id'], 'medium_large', false, array( 'class' => 'icisb-news__image' ) );
	}
	?>
	<div class="icisb-card__body">
		<?php if ( $icisb_event && $icisb_event['is_sample'] ) : ?>
			<span class="icisb-badge icisb-badge--sample"><?php esc_html_e( 'Sample', 'icisb-core' ); ?></span>
		<?php endif; ?>
		<?php if ( $icisb_event && $icisb_event['start'] ) : ?>
			<p class="icisb-badge icisb-badge--date">
				<span class="screen-reader-text"><?php esc_html_e( 'Event date', 'icisb-core' ); ?>: </span>
				<strong><?php echo esc_html( mysql2date( 'j', $icisb_event['start'] ) ); ?></strong>
				<span><?php echo esc_html( mysql2date( 'M Y', $icisb_event['start'] ) ); ?></span>
			</p>
		<?php endif; ?>
		<h3 class="icisb-news__title">
			<a href="<?php echo esc_url( get_permalink( $icisb_post ) ); ?>"><?php echo esc_html( get_the_title( $icisb_post ) ); ?></a>
		</h3>
		<p class="icisb-caption"><?php echo esc_html( wp_trim_words( get_the_excerpt( $icisb_post ), 18 ) ); ?></p>
		<p class="icisb-fine">
			<time datetime="<?php echo esc_attr( get_the_date( 'c', $icisb_post ) ); ?>"><?php echo esc_html( get_the_date( '', $icisb_post ) ); ?></time>
		</p>
	</div>
</article>
