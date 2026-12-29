<?php
/**
 * Orange call-to-action band of the inner pages: title, text,
 * "Chat on WhatsApp" and "Call".
 *
 * @package RASB
 *
 * @var array $args {
 *     @type string     $eyebrow Small line above the title ('' = none).
 *     @type string     $title   Title.
 *     @type string     $text    Text under the title.
 *     @type string[]   $paras   Paragraphs (sanitized HTML) instead of $text.
 *     @type string     $layout  'home': wide text column (homepage).
 *     @type array|null $bike    Bike, for the WhatsApp message.
 *     @type string     $message WhatsApp message ('' = the bike / default one).
 *     @type string     $button  Label of the WhatsApp button.
 * }
 */

defined( 'ABSPATH' ) || exit;

$rasb_args = wp_parse_args(
	$args,
	array(
		'eyebrow' => '',
		'title'   => __( 'Ready to ride Bangkok?', 'rasb' ),
		'text'    => '',
		'paras'   => array(),
		'layout'  => '',
		'bike'    => null,
		'message' => '',
		'button'  => __( 'Chat on WhatsApp', 'rasb' ),
	)
);
?>
<section class="cta-band<?php echo 'home' === $rasb_args['layout'] ? ' cta-band--home' : ''; ?>" aria-label="<?php echo esc_attr( $rasb_args['title'] ); ?>">
	<div class="container cta-band__inner">
		<div class="cta-band__text">
			<?php if ( '' !== $rasb_args['eyebrow'] ) : ?>
				<p class="eyebrow eyebrow--light"><?php echo esc_html( $rasb_args['eyebrow'] ); ?></p>
			<?php endif; ?>
			<h2 class="cta-band__title"><?php echo esc_html( $rasb_args['title'] ); ?></h2>
			<?php if ( $rasb_args['paras'] ) : ?>
				<?php foreach ( $rasb_args['paras'] as $rasb_para ) : ?>
					<p><?php echo wp_kses_post( $rasb_para ); ?></p>
				<?php endforeach; ?>
			<?php elseif ( '' !== $rasb_args['text'] ) : ?>
				<p><?php echo esc_html( $rasb_args['text'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="cta-band__actions">
			<a class="btn btn--wa btn--lg" data-rasb-location="cta_band" href="<?php echo esc_attr( rasb_whatsapp_url( '' !== $rasb_args['message'] ? $rasb_args['message'] : rasb_bike_whatsapp_message( $rasb_args['bike'] ) ) ); ?>" target="_blank" rel="noopener">
				<?php echo rasb_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php echo esc_html( $rasb_args['button'] ); ?>
			</a>
			<a class="btn btn--outline-light btn--lg" data-rasb-location="cta_band" href="<?php echo esc_url( rasb_phone_link() ); ?>">
				<?php
				echo rasb_call_label(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rasb_call_label().
				?>
			</a>
		</div>
	</div>
</section>
