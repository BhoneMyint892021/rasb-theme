<?php
/**
 * Homepage "Visit the shop" (0.4.0): the eyebrow, how to get there, "Get
 * directions" + "Call"; an info row with the old homepage blocks
 * (working hours, Address, Phone & Email: the old words as written,
 * inc/old-text.php; the Customizer values when the old text has none);
 * a full-width Google map with the shop's own pin (rasb_map_embed_url(),
 * like every map of the site; client 23 Nov 2026).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_info = array(
	'visit_hours'   => array( __( 'Opening hours', 'rasb' ), esc_html( sprintf( __( 'Mon–Sat %s · Sunday closed', 'rasb' ), rasb_contact( 'rasb_hours' ) ) ), '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>' ),
	'visit_address' => array( __( 'Address', 'rasb' ), esc_html( rasb_contact( 'rasb_address' ) ), '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>' ),
	'visit_contact' => array( __( 'Phone & Email', 'rasb' ), rasb_email_html( rasb_email() ) . '<br><span data-no-translation>' . esc_html( rasb_phone_display() ) . '</span>', '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>' ),
);
?>
<section class="section visit-map" id="visit" aria-labelledby="visit-map-title">
	<div class="container">
		<div class="visit-map__top">
			<div class="visit-map__intro">
				<h2 class="eyebrow visit-map__title" id="visit-map-title"><?php esc_html_e( 'Visit the shop', 'rasb' ); ?></h2>
				<p class="visit-map__how">
					<?php
					printf(
						/* translators: %s: BTS station name. */
						esc_html__( 'BTS to %s, then a motorbike taxi to Sukhumvit 26 (about 5 min, ~฿20).', 'rasb' ),
						'<b>' . esc_html__( 'Phrom Phong', 'rasb' ) . '</b>' // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
					);
					$rasb_night = rasb_night_bot_hours();
					/* translators: 1: night bot start time, 2: end time (0.9.41, client 2 Dec 2026). */
					echo ' ' . esc_html( sprintf( __( 'WhatsApp night bot %1$s–%2$s and all day Sunday', 'rasb' ), $rasb_night['start'], $rasb_night['end'] ) ) . rasb_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
					?>
				</p>
			</div>
			<div class="visit-map__actions">
				<a class="btn btn--primary" href="<?php echo esc_url( rasb_map_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get directions', 'rasb' ); ?></a>
				<a class="btn btn--soft" data-rasb-location="shop_block" href="<?php echo esc_url( rasb_phone_link() ); ?>">
					<?php
					/* translators: %s: phone number. */
					printf( esc_html__( 'Call %s', 'rasb' ), '<span data-no-translation>' . esc_html( rasb_phone_display() ) . '</span>' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
					?>
				</a>
			</div>
		</div>

		<ul class="visit-info" role="list">
			<?php foreach ( $rasb_info as $rasb_key => $rasb_item ) : ?>
				<?php $rasb_old = rasb_old_text_move( $rasb_key ); ?>
				<li class="visit-info__item">
					<span class="visit-info__icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><?php echo $rasb_item[2]; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?></svg></span>
					<div class="visit-info__text">
						<h3 class="visit-info__title"><?php echo esc_html( $rasb_old ? $rasb_old['title'] : $rasb_item[0] ); ?></h3>
						<?php if ( $rasb_old && $rasb_old['body'] ) : ?>
							<?php rasb_old_text_print_body( $rasb_old ); ?>
						<?php elseif ( ! $rasb_old ) : ?>
							<p><?php echo $rasb_item[1]; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></p>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<div class="visit-map__map">
		<iframe src="<?php echo esc_url( rasb_map_embed_url() ); ?>" title="<?php esc_attr_e( 'Map: our shop in Bangkok', 'rasb' ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
	</div>
</section>
