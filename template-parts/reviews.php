<?php
/**
 * Reviews (approved design): the title "What Our Customers Have to Say" (a
 * line of the old homepage text, inc/old-text.php), the rating box ("4.8",
 * stars, "Our shop on Google: Rent A Scooter Bangkok", "741 Google
 * reviews", linked to the reviews) and up to 3 review cards. Phones: the
 * cards as a swipe row with dots.
 *
 * Review names are never translated (data-no-translation: MRB's Thai-
 * script names were a mistake). Review texts are translated with MRB's
 * live Thai (Thai glossary, developer / client 23 Nov 2026); the quote marks are
 * CSS, so the text TranslatePress matches is exactly the review. The 3 reviews of MRB are put in
 * the front page "Reviews" field by Tools → RASB tools → Homepage reviews
 * (inc/home-reviews.php, Preview → Apply → Undo).
 *
 * Rating, number of reviews and the reviews link come from the Customizer
 * (RASB contact & shop, Our shop on Google). Review cards: a shortcode (e.g.
 * a Google reviews plugin) or reviews typed in the "Reviews" field of the
 * front page (first line "Name | Source | 5", then the text; blocks
 * separated by an empty line). The theme never invents reviews or numbers,
 * and prints no review schema.
 *
 * 0.4.0: under them, the banner "700 reviews and rolling! Thanks for
 * sharing the ride." (old homepage H2, word for word) on the theme photo
 * of the shop courtyard.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_shortcode = trim( rasb_home_field( 'rasb_home_reviews_shortcode' ) );
$rasb_reviews   = array();

foreach ( rasb_blocks( rasb_home_field( 'rasb_home_reviews' ) ) as $rasb_block ) {
	$rasb_head = array_map( 'trim', explode( '|', array_shift( $rasb_block ) ) );
	if ( ! $rasb_block ) {
		continue; // A review needs a text under its first line.
	}
	$rasb_reviews[] = array(
		'name'   => $rasb_head[0],
		'source' => ( isset( $rasb_head[1] ) && '' !== $rasb_head[1] ) ? $rasb_head[1] : 'Google',
		'stars'  => isset( $rasb_head[2] ) ? max( 1, min( 5, (int) $rasb_head[2] ) ) : 5,
		'text'   => implode( ' ', $rasb_block ),
	);
}
$rasb_reviews = array_slice( $rasb_reviews, 0, 3 );
$rasb_rating  = rasb_rating_value();
$rasb_count   = trim( rasb_contact( 'rasb_reviews_count' ) );

if ( '' === $rasb_shortcode && ! $rasb_reviews && ! $rasb_rating ) {
	return;
}
$rasb_all  = rasb_reviews_link();
$rasb_shop = rasb_shop_name();
?>
<section class="section reviews reviews--home" id="reviews" aria-labelledby="reviews-title">
	<div class="container">
		<div class="section-head reviews__head">
			<h2 class="section-title section-title--md" id="reviews-title"><?php echo esc_html( rasb_old_text_moved( 'reviews_title', 'title', __( 'What our customers have to say', 'rasb' ) ) ); ?></h2>
			<?php if ( $rasb_rating ) : ?>
				<?php $rasb_box_tag = '' !== $rasb_all ? 'a' : 'div'; ?>
				<<?php echo $rasb_box_tag; // phpcs:ignore WordPress.Security.EscapeOutput -- a or div. ?> class="rating-box"<?php echo '' !== $rasb_all ? ' href="' . esc_url( $rasb_all ) . '" target="_blank" rel="noopener"' : ''; ?>>
					<span class="rating-box__number"><?php echo esc_html( number_format_i18n( $rasb_rating, 1 ) ); ?></span>
					<?php echo rasb_rating_stars( $rasb_rating, 'rating-stars--lg' ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from numbers. ?>
					<span class="rating-box__text">
						<?php if ( '' !== $rasb_shop ) : ?>
							<strong>
								<?php
								/* translators: %s: shop name on Google. */
								echo esc_html( sprintf( __( 'Our shop on Google: %s', 'rasb' ), $rasb_shop ) );
								?>
							</strong>
						<?php endif; ?>
						<?php if ( '' !== $rasb_count ) : ?>
							<span>
								<?php
								/* translators: %s: number of reviews. */
								echo esc_html( sprintf( __( '%s Google reviews', 'rasb' ), $rasb_count ) );
								?>
							</span>
						<?php endif; ?>
					</span>
				</<?php echo $rasb_box_tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<?php endif; ?>
		</div>

		<?php if ( '' !== $rasb_shortcode ) : ?>
			<div class="reviews__shortcode"><?php echo do_shortcode( $rasb_shortcode ); ?></div>
		<?php elseif ( $rasb_reviews ) : ?>
			<ul class="reviews__grid" role="list" id="reviews-list" data-swipe>
				<?php foreach ( $rasb_reviews as $rasb_review ) : ?>
					<li class="review">
						<p class="review__stars" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: stars. */ __( '%d out of 5 stars', 'rasb' ), $rasb_review['stars'] ) ); ?>">
							<?php echo esc_html( str_repeat( '★', $rasb_review['stars'] ) . str_repeat( '☆', 5 - $rasb_review['stars'] ) ); ?>
						</p>
						<blockquote class="review__text"><p><?php echo esc_html( $rasb_review['text'] ); ?></p></blockquote>
						<p class="review__author"><b data-no-translation><?php echo esc_html( $rasb_review['name'] ); ?></b> · <span data-no-translation><?php echo esc_html( $rasb_review['source'] ); ?></span></p>
					</li>
				<?php endforeach; ?>
			</ul>
			<?php if ( count( $rasb_reviews ) > 1 ) : ?>
				<div class="swipe-dots js-only" data-swipe-dots="reviews-list">
					<?php foreach ( $rasb_reviews as $rasb_i => $rasb_review ) : ?>
						<button type="button" class="swipe-dots__dot"<?php echo 0 === $rasb_i ? ' aria-current="true"' : ''; ?>>
							<span class="screen-reader-text">
								<?php
								/* translators: %d: review number. */
								echo esc_html( sprintf( __( 'Review %d', 'rasb' ), $rasb_i + 1 ) );
								?>
							</span>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( '' !== $rasb_all ) : ?>
			<p class="reviews__all"><a class="link-arrow" href="<?php echo esc_url( $rasb_all ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Read all reviews on Google', 'rasb' ); ?> <?php echo rasb_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></p>
		<?php endif; ?>

		<?php $rasb_banner = rasb_old_text_moved( 'reviews_banner', 'title' ); ?>
		<?php if ( '' !== $rasb_banner ) : ?>
			<div class="reviews-banner">
				<?php echo rasb_shop_img( 'rasb_shop_banner', array( 'class' => 'reviews-banner__img', 'sizes' => '(max-width: 1279px) 100vw, 1240px', 'decorative' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?>
				<h2 class="reviews-banner__title"><?php echo esc_html( $rasb_banner ); ?></h2>
			</div>
		<?php endif; ?>
	</div>
</section>
