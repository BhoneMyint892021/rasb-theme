<?php
/**
 * One bike card (approved designs main + bike-card-photos): 4:3 white photo
 * box (whole bike visible, never stretched or cropped, soft floor shadow),
 * cc badge, class tag, name, price with the
 * Day / Week / Month switch, save badge on week / month, deposit, and the
 * Book (WhatsApp) + Details buttons.
 *
 * "Book" opens WhatsApp with the bike. main.js adds the dates of the hero
 * booking bar to the message when they are filled in.
 *
 * @package RASB
 *
 * 0.8.4: an old bike list card of the page text becomes this card
 * (inc/layouts.php): 'old_name' (the old title when the bike name does not
 * hold its words), 'tagline' (the old line, as card text) and 'more_label'
 * (the old link words, e.g. "Learn More", instead of "Details").
 *
 * @var array $args { @type array $bike Bike data from rasb_get_bike(). @type bool $compact 170px photo (inner pages). @type string $old_name @type string $tagline @type string $more_label }
 */

defined( 'ABSPATH' ) || exit;

$rasb_bike = $args['bike'];
?>
<li class="bike-card<?php echo empty( $args['compact'] ) ? '' : ' bike-card--compact'; ?>" data-class="<?php echo esc_attr( $rasb_bike['class'] ); ?>">
	<a class="bike-card__media" href="<?php echo esc_url( $rasb_bike['url'] ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( $rasb_bike['engine_cc'] ) : ?>
			<span class="bike-card__cc" data-no-translation><?php echo esc_html( $rasb_bike['engine_cc'] ); ?>cc</span>
		<?php endif; ?>
		<span class="bike-card__tag"><?php echo esc_html( rasb_bike_class_label( $rasb_bike['class'], 'tag' ) ); ?></span>
		<span class="bike-card__floor"></span>
		<span class="bike-card__photo">
			<?php
			if ( $rasb_bike['photo_id'] ) {
				echo wp_get_attachment_image(
					$rasb_bike['photo_id'],
					'medium_large',
					false,
					array(
						// Photo box: 96px on phones (card as a row), 2 / 3 / 4 cards per row above.
						'sizes'         => '(max-width: 599px) 100px, (max-width: 899px) 38vw, (max-width: 1199px) 26vw, 240px',
						'alt'           => $rasb_bike['name'], // The bike name (also for image search).
						'data-no-translation' => '', // English on /th/ too (0.6.9).
						// Below the hero: lazy, and never WordPress's automatic
						// fetchpriority="high" (that is for the hero image).
						'loading'       => 'lazy',
						'decoding'      => 'async',
						'fetchpriority' => 'auto',
					)
				);
			}
			?>
		</span>
	</a>
	<div class="bike-card__body">
		<p class="bike-card__kind"><?php echo esc_html( rasb_bike_class_label( $rasb_bike['class'], 'one' ) ); ?></p>
		<h3 class="bike-card__name" data-no-translation><a href="<?php echo esc_url( $rasb_bike['url'] ); ?>"><?php echo esc_html( $rasb_bike['name'] ); ?></a></h3>
		<?php if ( ! empty( $args['old_name'] ) ) : ?>
			<p class="bike-card__old-name"><?php echo esc_html( $args['old_name'] ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $args['tagline'] ) ) : ?>
			<p class="bike-card__tagline"><?php echo esc_html( $args['tagline'] ); ?></p>
		<?php endif; ?>

		<p class="bike-card__price" data-price <?php echo rasb_bike_price_attrs( $rasb_bike ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<?php if ( $rasb_bike['price_day'] ) : ?>
				<b data-price-value data-no-translation><?php echo esc_html( rasb_price( $rasb_bike['price_day'] ) ); ?></b>
				<span data-price-per><?php esc_html_e( '/ day', 'rasb' ); ?></span>
			<?php else : ?>
				<b data-price-value><?php esc_html_e( 'On request', 'rasb' ); ?></b>
				<span data-price-per></span>
			<?php endif; ?>
		</p>

		<span class="bike-card__save" data-save hidden></span>

		<p class="bike-card__deposit">
			<?php esc_html_e( 'Deposit', 'rasb' ); ?>
			<?php echo $rasb_bike['deposit'] ? rasb_nt( esc_html( rasb_price( $rasb_bike['deposit'] ) ) ) : esc_html__( 'on request', 'rasb' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped. ?>
			<span class="bike-card__helmets"><?php esc_html_e( '· 2 helmets free', 'rasb' ); ?></span>
		</p>

		<div class="bike-card__actions">
			<a class="btn btn--wa btn--sm" data-rasb-location="bike_card" href="<?php echo esc_attr( rasb_whatsapp_url( rasb_bike_whatsapp_message( $rasb_bike ) ) ); ?>" target="_blank" rel="noopener" data-book-name="<?php echo esc_attr( $rasb_bike['name'] ); ?>" data-book-url="<?php echo esc_url( $rasb_bike['url'] ); ?>">
				<?php esc_html_e( 'Book', 'rasb' ); ?>
				<span class="screen-reader-text" data-no-translation><?php echo esc_html( $rasb_bike['name'] ); ?></span>
			</a>
			<a class="btn btn--soft btn--sm" href="<?php echo esc_url( $rasb_bike['url'] ); ?>">
				<?php echo ! empty( $args['more_label'] ) ? esc_html( $args['more_label'] ) : esc_html__( 'Details', 'rasb' ); ?>
				<span class="screen-reader-text" data-no-translation><?php echo esc_html( $rasb_bike['name'] ); ?></span>
			</a>
		</div>
	</div>
</li>
