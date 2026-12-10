<?php
/**
 * Social links. Only platforms with an address are listed.
 *
 * Args: socials (platform => label, url). The default shows text links. The theme
 * can replace this file to show icons.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<ul class="icisb-socials">
	<?php foreach ( $args['socials'] as $icisb_platform => $icisb_social ) : ?>
		<li class="icisb-socials__item icisb-socials__item--<?php echo esc_attr( $icisb_platform ); ?>">
			<a href="<?php echo esc_url( $icisb_social['url'] ); ?>" rel="noopener"><?php echo esc_html( $icisb_social['label'] ); ?></a>
		</li>
	<?php endforeach; ?>
</ul>
