<?php
/**
 * Homepage: what is left of the old homepage text (inc/old-text.php) once
 * its lines are shown in their sections (0.4.0). Expected: nothing (the
 * old prices are hidden). A line the moves do not find stays here, so no
 * word is ever lost; Tools → RASB tools → Homepage word check lists it.
 * The old photos are no longer shown as a gallery (the sections use them).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_old = rasb_old_text();
if ( '' === $rasb_old['html'] ) {
	return;
}
?>
<section class="section old-text" id="about-our-shop" aria-label="<?php esc_attr_e( 'About Motorcycle Rental Bangkok', 'rasb' ); ?>">
	<div class="container old-text__inner">
		<div class="prose old-text__prose">
			<?php echo wp_kses_post( $rasb_old['html'] ); ?>
		</div>
	</div>
</section>
