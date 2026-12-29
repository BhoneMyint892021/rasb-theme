<?php
/**
 * Homepage, under "Book, pick up, ride" (0.4.0): two boxes side by side,
 * the old homepage "Accessories" (2 × 2 big photos with their captions) and
 * "Payment Methods" (the old sentence, the old icon strip, the old lines
 * as a ✓ list, links kept). Every word is the old text (inc/old-text.php);
 * photos from the Media Library (inc/home-sections.php).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_acc = array(
	'acc_1' => __( 'Motorbike Helmet', 'rasb' ),
	'acc_2' => __( 'Motorbike Gloves', 'rasb' ),
	'acc_3' => __( 'GPS/Cellphone Holder', 'rasb' ),
	'acc_4' => __( 'Battery Charger', 'rasb' ),
);
$rasb_pay = rasb_old_text_move( 'pay_title' );
$rasb_has = (bool) rasb_old_text_move( 'acc_title' );
foreach ( array_keys( $rasb_acc ) as $rasb_key ) {
	$rasb_has = $rasb_has || (bool) rasb_old_text_move( $rasb_key );
}
if ( ! $rasb_has && ! $rasb_pay ) {
	return; // Not the homepage, or the old text has neither box.
}
?>
<div class="extras">
	<?php if ( $rasb_has ) : ?>
		<div class="extras__box">
			<h3 class="extras__title"><?php echo esc_html( rasb_old_text_moved( 'acc_title', 'title', __( 'Accessories', 'rasb' ) ) ); ?></h3>
			<ul class="acc-grid" role="list">
				<?php foreach ( $rasb_acc as $rasb_key => $rasb_label ) : ?>
					<li class="acc">
						<span class="acc__tile"><?php echo rasb_home_photo( $rasb_key, 'medium', array( 'sizes' => '(max-width: 599px) 120px, 170px' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image(). ?></span>
						<span class="acc__name"><?php echo esc_html( rasb_old_text_moved( $rasb_key, 'title', $rasb_label ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<?php if ( $rasb_pay ) : ?>
		<?php
		$rasb_lines = $rasb_pay['body'];
		$rasb_intro = ( $rasb_lines && 'li' !== $rasb_lines[0]['tag'] ) ? array_shift( $rasb_lines ) : null;
		?>
		<div class="extras__box">
			<h3 class="extras__title"><?php echo esc_html( $rasb_pay['title'] ); ?></h3>
			<?php if ( $rasb_intro ) : ?>
				<p class="extras__text"><?php echo wp_kses_post( $rasb_intro['html'] ); ?></p>
			<?php endif; ?>
			<?php
			$rasb_icons = rasb_home_photo( 'payment', 'medium_large', array( 'class' => 'pay__icons', 'sizes' => '(max-width: 479px) 90vw, 420px' ) );
			echo $rasb_icons; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image().
			?>
			<?php if ( $rasb_lines ) : ?>
				<ul class="pay__list" role="list">
					<?php foreach ( $rasb_lines as $rasb_line ) : ?>
						<li><?php echo wp_kses_post( $rasb_line['html'] ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
