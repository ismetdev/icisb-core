<?php
/**
 * Latest posts.
 *
 * Args: cards (HTML of the cards, escaped in news/card.php), view_all_url.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="icisb-news-list" aria-label="<?php esc_attr_e( 'Latest updates', 'icisb-core' ); ?>">
	<div class="icisb-updates__grid">
		<?php echo $args['cards']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the card template. ?>
	</div>
	<?php if ( $args['view_all_url'] ) : ?>
		<p><a class="icisb-btn" href="<?php echo esc_url( $args['view_all_url'] ); ?>"><?php esc_html_e( 'View All', 'icisb-core' ); ?></a></p>
	<?php endif; ?>
</section>
