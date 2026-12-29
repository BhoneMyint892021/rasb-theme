<?php
/**
 * Template Name: Contact page
 * Template Post Type: page
 *
 * Contact page (approved design contact.html): dark hero with a shop photo
 * in the slanted right panel (0.6.9; the logo before), "Send us a request" form, WhatsApp / phone / email /
 * hours tiles, shop card with map and directions, ways to pay.
 *
 * Below it (design contact-lower, template-parts/contact-lower.php): three
 * things to know, "About our shop" with the page's old text cleaned
 * (inc/content-cleaner.php: the old form and map go, every word stays), common
 * questions from the FAQ page, CTA band. The H1 and intro can be changed with the "Contact page"
 * fields. The real contact page is /rent-a-motorcycle-now/ (RASB_CONTACT_SLUG,
 * URL kept; Tools > RASB tools > Contact page template, Preview → Apply →
 * Undo). Every old word of the page stays (keep_words, rule 2).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$rasb_id    = get_the_ID();
list( $rasb_title, $rasb_intro ) = rasb_contact_header( $rasb_id );
$rasb_logo  = rasb_logo_url( 'color' );
// 0.6.9 (client, 24 Nov 2026): a real shop photo in the right panel, the same
// in EN and TH: the homepage's shop entrance photo (Media), cover-cropped;
// else the theme's shop front photo. The logo only if neither exists.
$rasb_photo = function_exists( 'rasb_home_photo' ) ? rasb_home_photo( 'shop_entrance', 'large', array( 'class' => 'contact-hero__photo', 'alt' => '', 'loading' => 'eager', 'sizes' => '(max-width: 899px) 1px, 34vw' ) ) : '';
if ( '' === $rasb_photo && function_exists( 'rasb_shop_img' ) ) {
	$rasb_photo = rasb_shop_img( 'rasb_shop_gallery_1', array( 'class' => 'contact-hero__photo', 'decorative' => true, 'hero' => true, 'sizes' => '(max-width: 899px) 1px, 34vw' ) );
}
?>
<main id="main" class="site-main">
	<section class="contact-hero" aria-labelledby="contact-title">
		<div class="contact-hero__panel<?php echo '' !== $rasb_photo ? ' contact-hero__panel--photo' : ''; ?>" aria-hidden="true">
			<?php if ( '' !== $rasb_photo ) : ?>
				<?php echo $rasb_photo; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image() / rasb_shop_img(). ?>
			<?php elseif ( $rasb_logo ) : ?>
				<img class="contact-hero__logo" src="<?php echo esc_url( $rasb_logo ); ?>" width="236" height="67" alt="">
			<?php endif; ?>
		</div>
		<div class="container contact-hero__inner">
			<p class="eyebrow eyebrow--yellow"><?php esc_html_e( 'Contact us', 'rasb' ); ?></p>
			<h1 class="contact-hero__title" id="contact-title"><?php echo esc_html( $rasb_title ); ?></h1>
			<p class="contact-hero__lead"><?php echo esc_html( $rasb_intro ); ?></p>
			<div class="contact-hero__actions">
				<a class="btn btn--primary btn--lg" data-rasb-location="contact_page" href="<?php echo esc_attr( rasb_whatsapp_url( rasb_bike_whatsapp_message() ) ); ?>" target="_blank" rel="noopener">
					<?php echo rasb_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php esc_html_e( 'Chat on WhatsApp', 'rasb' ); ?>
				</a>
				<a class="btn btn--outline-light btn--lg" data-rasb-location="contact_page" href="<?php echo esc_url( rasb_phone_link() ); ?>">
					<?php
					echo rasb_call_label(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rasb_call_label().
					?>
				</a>
			</div>
		</div>
	</section>

	<?php
	// Map card: in the side column on phones and tablets (order unchanged),
	// under the form from 1024px wide, where the side column was about
	// 700px taller than the form (printed twice, one hidden per breakpoint;
	// the hidden map iframe is lazy, so it is never loaded).
	ob_start();
	?>
			<div class="shop-card">
				<div class="shop-card__map">
					<iframe src="<?php echo esc_url( rasb_map_embed_url() ); ?>" title="<?php esc_attr_e( 'Map: our shop in Bangkok', 'rasb' ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
				</div>
				<div class="shop-card__body">
					<h2 class="shop-card__title">
						<?php
						/* translators: %s: shop name on Google. */
						echo esc_html( '' !== rasb_shop_name() ? sprintf( __( 'Our shop: %s', 'rasb' ), rasb_shop_name() ) : __( 'Our shop', 'rasb' ) );
						?>
					</h2>
					<p class="shop-card__address"><?php echo esc_html( rasb_contact( 'rasb_address' ) ); ?></p>
					<?php $rasb_steps = rasb_directions(); ?>
					<?php if ( $rasb_steps ) : ?>
						<ol class="shop-card__steps" role="list">
							<?php foreach ( $rasb_steps as $rasb_i => $rasb_step ) : ?>
								<li><b class="shop-card__num" aria-hidden="true"><?php echo esc_html( $rasb_i + 1 ); ?></b><span><?php echo $rasb_step; // phpcs:ignore WordPress.Security.EscapeOutput -- kses in rasb_directions(). ?></span></li>
							<?php endforeach; ?>
						</ol>
					<?php endif; ?>
					<a class="shop-card__link" href="<?php echo esc_url( rasb_map_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open in Google Maps →', 'rasb' ); ?></a>
				</div>
			</div>
	<?php
	$rasb_shop_card = ob_get_clean();
	?>
	<section class="container contact-main">
		<div class="contact-main__form" data-sticky-fit>
			<?php rasb_contact_form(); ?>
			<?php echo str_replace( 'class="shop-card"', 'class="shop-card shop-card--under-form"', $rasb_shop_card ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. From 1024px: here. ?>
		</div>

		<div class="contact-main__side">
			<ul class="contact-tiles" role="list">
				<li>
					<a class="contact-tile contact-tile--dark" data-rasb-location="contact_page" href="<?php echo esc_attr( rasb_whatsapp_url( rasb_bike_whatsapp_message() ) ); ?>" target="_blank" rel="noopener">
						<b data-no-translation>WhatsApp</b>
						<span><?php esc_html_e( 'Fastest · night bot after hours', 'rasb' ); ?></span>
					</a>
				</li>
				<li>
					<a class="contact-tile" data-rasb-location="contact_page" href="<?php echo esc_url( rasb_phone_link() ); ?>">
						<b><?php esc_html_e( 'Phone', 'rasb' ); ?></b>
						<span data-no-translation><?php echo esc_html( rasb_phone_display() ); ?></span>
					</a>
				</li>
				<li>
					<a class="contact-tile contact-tile--email" data-rasb-location="contact_page" href="<?php echo esc_url( 'mailto:' . rasb_email() ); ?>">
						<b><?php esc_html_e( 'Email', 'rasb' ); ?></b>
						<span class="email"><?php echo rasb_email_html( rasb_email() ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped, <wbr> only. ?></span>
					</a>
				</li>
				<li>
					<div class="contact-tile">
						<b><?php esc_html_e( 'Opening hours', 'rasb' ); ?></b>
						<span><?php echo esc_html( sprintf( __( 'Mon–Sat %s · Sunday closed', 'rasb' ), rasb_contact( 'rasb_hours' ) ) ) . rasb_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped. ?></span>
					</div>
				</li>
			</ul>

			<?php get_template_part( 'template-parts/visit-our-shop', null, array( 'compact' => true ) ); ?>

			<?php echo str_replace( 'class="shop-card"', 'class="shop-card shop-card--side"', $rasb_shop_card ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. Phones and tablets: here. ?>

			<div class="pay-note">
				<b><?php esc_html_e( 'Ways to pay', 'rasb' ); ?></b>
				<span><?php echo rasb_payment_html( rasb_payment( rasb_is_thai() ? 'thai-full' : 'full' ) ) . ' · ' . esc_html( rasb_t( rasb_contact( 'rasb_deposit_note' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped. 0.7.0: list built in the page's language, items nowrap; deposit note from the glossary. ?></span>
				<?php
				$rasb_dep_pay = trim( rasb_contact( 'rasb_deposit_pay' ) );
				if ( '' !== $rasb_dep_pay ) :
					?>
					<span>
						<?php
						/* translators: %s: how the deposit can be paid ("cash, bank transfer, Wise or Revolut"). */
						$rasb_dep_pay = rasb_t( $rasb_dep_pay ); // Thai from the glossary.
						echo esc_html( sprintf( __( 'Deposit: %s', 'rasb' ), function_exists( 'mb_strtolower' ) ? mb_strtolower( mb_substr( $rasb_dep_pay, 0, 1 ) ) . mb_substr( $rasb_dep_pay, 1 ) : lcfirst( $rasb_dep_pay ) ) );
						?>
					</span>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<?php get_template_part( 'template-parts/contact-lower', null, array( 'post_id' => $rasb_id ) ); ?>
</main>
<?php
get_footer();
