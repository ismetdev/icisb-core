<?php
/**
 * Programme list with filters and page links.
 *
 * Plain default markup. The theme can replace this file in icisb-core/programmes/.
 *
 * Args: id, items, total, pages, page, paginate, show_filters, chosen, month,
 * options, action, base_url, view_all_url.
 *
 * @package ICISB_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="icisb-programme-list" id="<?php echo esc_attr( $args['id'] ); ?>" aria-labelledby="<?php echo esc_attr( $args['id'] ); ?>-title">
	<h2 class="screen-reader-text" id="<?php echo esc_attr( $args['id'] ); ?>-title"><?php esc_html_e( 'Training programmes', 'icisb-core' ); ?></h2>

	<?php
	if ( $args['show_filters'] ) {
		echo icisb_get_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template.
			'programmes/filters.php',
			array(
				'action'  => $args['action'] . '#' . $args['id'],
				'results' => $args['id'] . '-results',
				'chosen'  => $args['chosen'],
				'options' => $args['options'],
			)
		);
	}
	?>

	<div id="<?php echo esc_attr( $args['id'] ); ?>-results" data-status="<?php /* translators: %d: number of programmes. */ echo esc_attr( sprintf( _n( '%d programme found', '%d programmes found', $args['total'], 'icisb-core' ), $args['total'] ) ); ?>">
		<?php if ( $args['items'] ) : ?>
			<div class="icisb-programmes">
				<?php
				foreach ( $args['items'] as $icisb_item ) {
					echo icisb_get_template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template.
						'programmes/card.php',
						$icisb_item + array( 'show_month' => $args['month'] )
					);
				}
				?>
			</div>
		<?php else : ?>
			<p><?php esc_html_e( 'No programmes match these filters.', 'icisb-core' ); ?>
				<a href="<?php echo esc_url( $args['action'] ); ?>"><?php esc_html_e( 'Clear filters', 'icisb-core' ); ?></a>
			</p>
		<?php endif; ?>

		<?php if ( $args['paginate'] && $args['pages'] > 1 ) : ?>
			<nav class="icisb-pagination" aria-label="<?php esc_attr_e( 'Programme pages', 'icisb-core' ); ?>">
				<?php for ( $icisb_number = 1; $icisb_number <= $args['pages']; $icisb_number++ ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'prog_page', $icisb_number, $args['base_url'] ) . '#' . $args['id'] ); ?>"<?php echo $icisb_number === $args['page'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( number_format_i18n( $icisb_number ) ); ?></a>
				<?php endfor; ?>
			</nav>
		<?php endif; ?>
	</div>

	<?php if ( $args['view_all_url'] ) : ?>
		<p><a href="<?php echo esc_url( $args['view_all_url'] ); ?>"><?php esc_html_e( 'View All Training Programmes', 'icisb-core' ); ?></a></p>
	<?php endif; ?>
</section>
