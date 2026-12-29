<?php
/**
 * Homepage "Learn to ride with us" band (approved design): deep teal, the
 * text and the WhatsApp button on the left, the automatic and manual price
 * cards on the right. Prices: Customize → Riding lessons (inc/lessons.php).
 *
 * 0.4.0: the eyebrow "Driving Lessons" and the lead are the old homepage
 * Driving Lessons heading and text, word for word (inc/old-text.php); its
 * old "Learn More" button becomes the link to the lessons page.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'rasb_lesson_price' ) ) {
	return;
}
$rasb_lesson_url = function_exists( 'rasb_page_url' ) ? rasb_page_url( RASB_LESSON_SLUG ) : '';
$rasb_types      = array(
	'auto'   => __( 'Automatic', 'rasb' ),
	'manual' => __( 'Manual', 'rasb' ),
);
// WhatsApp message: the greeting, then English (the team reads English).
$rasb_message = rasb_whatsapp_greeting() . "\nI'd like to book a riding lesson.";
$rasb_old     = rasb_old_text_move( 'lessons' );
if ( $rasb_old && '' !== $rasb_old['more_href'] ) {
	$rasb_lesson_url = $rasb_old['more_href'];
}
?>
<section class="lessons-band" id="lessons" aria-labelledby="lessons-title">
	<div class="container lessons-band__grid">
		<div class="lessons-band__text">
			<p class="eyebrow eyebrow--light"><?php echo esc_html( rasb_old_text_moved( 'lessons', 'title', __( 'Driving Lessons', 'rasb' ) ) ); ?></p>
			<h2 class="section-title" id="lessons-title"><?php esc_html_e( 'Learn to ride with us', 'rasb' ); ?></h2>
			<?php if ( $rasb_old && $rasb_old['body'] ) : ?>
				<?php rasb_old_text_print_body( $rasb_old, 'lessons-band__lead' ); ?>
			<?php else : ?>
				<p class="lessons-band__lead"><?php esc_html_e( 'Private 1-on-1 lessons in Bangkok, bike and helmet included. Automatic or manual, and help to prepare for the practical riding test.', 'rasb' ); ?></p>
			<?php endif; ?>
			<div class="lessons-band__actions">
				<a class="btn btn--wa" data-rasb-location="lessons_band" href="<?php echo esc_attr( rasb_whatsapp_url( $rasb_message ) ); ?>" target="_blank" rel="noopener">
					<?php echo rasb_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php esc_html_e( 'Book a lesson on WhatsApp', 'rasb' ); ?>
				</a>
				<?php if ( $rasb_lesson_url ) : ?>
					<a class="link-arrow link-arrow--light" href="<?php echo esc_url( $rasb_lesson_url ); ?>"><?php echo $rasb_old && $rasb_old['more'] ? esc_html__( 'Learn More', 'rasb' ) : esc_html__( 'All about our riding lessons', 'rasb' ); ?> <?php echo rasb_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<?php endif; ?>
			</div>
		</div>

		<ul class="lessons-band__cards" role="list">
			<?php foreach ( $rasb_types as $rasb_type => $rasb_label ) : ?>
				<li class="lesson-mini">
					<h3 class="lesson-mini__title"><?php echo esc_html( $rasb_label ); ?></h3>
					<p class="lesson-mini__row"><span><?php esc_html_e( '1 hour', 'rasb' ); ?></span><b><?php echo rasb_nt( esc_html( rasb_price( rasb_lesson_price( $rasb_type, '1h' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped. ?></b></p>
					<p class="lesson-mini__row"><span><?php esc_html_e( '3-hour package', 'rasb' ); ?></span><b><?php echo rasb_nt( esc_html( rasb_price( rasb_lesson_price( $rasb_type, '3h' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped. ?></b></p>
					<p class="lesson-mini__row"><span><?php esc_html_e( 'Each extra hour (from the 4th)', 'rasb' ); ?></span><b><?php echo rasb_nt( esc_html( rasb_price( rasb_lesson_price( $rasb_type, 'more' ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped. ?></b></p>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
