<?php
/**
 * List of service cards.
 *
 * Args: cards (HTML of the cards, escaped in services/card.php).
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="icisb-services" aria-label="<?php esc_attr_e( 'Services', 'icisb-core' ); ?>">
	<div class="icisb-services__grid">
		<?php echo $args['cards']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the card template. ?>
	</div>
</section>
