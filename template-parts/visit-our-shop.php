<?php
/**
 * "Visit our shop": real shop photos (1 big + 2 small on desktop, a swipe
 * row with dots on phones), the address, opening hours, the Google rating
 * line, the "Find us" line, "What to bring" (passport; deposit from the
 * Customizer "Deposit payment" text), then "Get directions" and "Book on
 * WhatsApp" at the bottom. Photos and the Find us line: Customize > Our shop photos
 * (inc/shop-photos.php); address, hours, rating and the Maps link:
 * Customize > RASB contact & shop / Our shop on Google.
 *
 * Homepage (after the reviews), Why choose us (after the hero and its
 * intro), contact page (side column, above the map: "compact", with the
 * photos, rating, Find us line and Get directions; address, hours and
 * WhatsApp are already in the tiles and the shop card there).
 *
 * All photos are lazy (below the fold) with width / height and srcset.
 *
 * @package RASB
 *
 * @var array $args {
 *     @type string $id      Section id. Default "visit-shop".
 *     @type bool   $compact Contact page side column.
 *     @type string $class   Extra section class.
 * }
 */

defined( 'ABSPATH' ) || exit;

$rasb_args  = wp_parse_args(
	$args ?? array(),
	array(
		'id'      => 'visit-shop',
		'compact' => false,
		'class'   => '',
	)
);
$rasb_id    = sanitize_html_class( $rasb_args['id'] );
$rasb_find  = rasb_find_us_line();
// "Deposit: cash, bank transfer, Wise or Revolut": the Customizer "Deposit
// payment" text (Thai from the glossary), like the contact page.
$rasb_dep     = trim( rasb_contact( 'rasb_deposit_pay' ) );
$rasb_dep     = '' !== $rasb_dep ? rasb_t( $rasb_dep ) : '';
/* translators: %s: how the deposit can be paid ("cash, bank transfer, Wise or Revolut"). */
$rasb_deposit = '' !== $rasb_dep ? sprintf( __( 'Deposit: %s', 'rasb' ), mb_strtolower( mb_substr( $rasb_dep, 0, 1 ) ) . mb_substr( $rasb_dep, 1 ) ) : '';
// sizes: phones = the swipe row (86% of the screen), desktop = the grid.
$rasb_small = $rasb_args['compact'] ? '(max-width: 899px) 46vw, 190px' : '(max-width: 899px) 86vw, (max-width: 1199px) 30vw, 300px';
$rasb_big   = $rasb_args['compact'] ? '(max-width: 899px) 92vw, 380px' : '(max-width: 899px) 86vw, (max-width: 1199px) 62vw, 620px';
?>
<section class="shop-visit<?php echo $rasb_args['compact'] ? ' shop-visit--compact' : ' section section--tight'; ?> <?php echo esc_attr( $rasb_args['class'] ); ?>" id="<?php echo esc_attr( $rasb_id ); ?>" aria-labelledby="<?php echo esc_attr( $rasb_id ); ?>-title">
	<div class="<?php echo $rasb_args['compact'] ? 'shop-visit__inner' : 'container shop-visit__inner'; ?>">
		<div class="shop-visit__head">
			<?php if ( ! $rasb_args['compact'] ) : ?>
				<p class="eyebrow"><?php esc_html_e( 'Sukhumvit 26', 'rasb' ); ?></p>
			<?php endif; ?>
			<h2 class="<?php echo $rasb_args['compact'] ? 'shop-card__title' : 'section-title section-title--md'; ?>" id="<?php echo esc_attr( $rasb_id ); ?>-title"><?php esc_html_e( 'Visit our shop', 'rasb' ); ?></h2>
		</div>

		<div class="shop-visit__photos-wrap">
			<ul class="shop-visit__photos" id="<?php echo esc_attr( $rasb_id ); ?>-photos" role="list">
				<li class="shop-visit__photo shop-visit__photo--big"><?php echo rasb_shop_img( 'rasb_shop_gallery_1', array( 'sizes' => $rasb_big ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rasb_shop_img(). ?></li>
				<li class="shop-visit__photo"><?php echo rasb_shop_img( 'rasb_shop_gallery_2', array( 'sizes' => $rasb_small ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
				<li class="shop-visit__photo"><?php echo rasb_shop_img( 'rasb_shop_gallery_3', array( 'sizes' => $rasb_small ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
			</ul>
			<div class="swipe-dots js-only" data-swipe-dots="<?php echo esc_attr( $rasb_id ); ?>-photos">
				<?php for ( $rasb_i = 0; $rasb_i < 3; $rasb_i++ ) : ?>
					<button type="button" class="swipe-dots__dot"<?php echo 0 === $rasb_i ? ' aria-current="true"' : ''; ?>>
						<span class="screen-reader-text">
							<?php
							/* translators: %d: photo number. */
							echo esc_html( sprintf( __( 'Photo %d', 'rasb' ), $rasb_i + 1 ) );
							?>
						</span>
					</button>
				<?php endfor; ?>
			</div>
		</div>

		<div class="shop-visit__card">
			<?php rasb_rating_line( 'shop-visit__rating' ); ?>
			<?php if ( ! $rasb_args['compact'] ) : ?>
				<p class="shop-visit__line shop-visit__line--address"><?php echo rasb_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( rasb_contact( 'rasb_address' ) ); ?></span></p>
				<p class="shop-visit__line">
					<?php echo rasb_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span>
						<?php
						/* translators: %s: opening hours. */
						echo esc_html( sprintf( __( 'Open Mon–Sat %s · Sunday closed', 'rasb' ), rasb_contact( 'rasb_hours' ) ) ) . rasb_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
						?>
					</span>
				</p>
			<?php endif; ?>
			<?php if ( '' !== $rasb_find ) : ?>
				<p class="shop-visit__find"><?php echo esc_html( $rasb_find ); ?></p>
			<?php endif; ?>
			<?php if ( ! $rasb_args['compact'] ) : ?>
				<div class="shop-visit__bring">
					<p class="shop-visit__bring-title"><?php esc_html_e( 'What to bring', 'rasb' ); ?></p>
					<ul class="shop-visit__bring-list" role="list">
						<li><?php echo rasb_icon( 'passport' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Your passport (we keep a copy)', 'rasb' ); ?></span></li>
						<?php if ( '' !== $rasb_deposit ) : ?>
							<li><?php echo rasb_icon( 'wallet' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $rasb_deposit ); ?></span></li>
						<?php endif; ?>
					</ul>
				</div>
			<?php endif; ?>
			<div class="shop-visit__actions">
				<a class="btn <?php echo $rasb_args['compact'] ? 'btn--line btn--sm' : 'btn--line'; ?>" href="<?php echo esc_url( rasb_map_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get directions', 'rasb' ); ?></a>
				<?php if ( ! $rasb_args['compact'] ) : ?>
					<a class="btn btn--primary" data-rasb-location="shop_block" href="<?php echo esc_attr( rasb_whatsapp_url( rasb_bike_whatsapp_message() ) ); ?>" target="_blank" rel="noopener">
						<?php echo rasb_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php esc_html_e( 'Book on WhatsApp', 'rasb' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
