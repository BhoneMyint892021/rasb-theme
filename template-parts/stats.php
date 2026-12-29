<?php
/**
 * Homepage strengths band under the hero (0.8.4, client 24 Nov 2026: the old
 * numbers strip counted models, not bikes). Five white cards half over the
 * dark hero, each a small teal icon, a big teal value (Saira Condensed) and
 * a short label. Every fact comes from one place (no number typed here):
 * 1. Since 2013 · 13 years renting in Bangkok: Customizer "Renting since"
 *    (rasb_since, 2013; the old homepage pill "#1 … since 2013").
 * 2. 60+ bikes · 22 models: Customizer "Fleet size" (rasb_fleet_size,
 *    the project rules section 4) · the fleet bike pages (rasb_model_count(), the
 *    22 rows of MRB's import list).
 * 3. 4.8 ★ · 741 Google reviews: Customizer rating / reviews count, the
 *    same fields as the reviews block and the footer.
 * 4. Up to 1200cc · BMW GS touring bikes: the biggest engine of the fleet
 *    (BMW R 1200 GS / GSA, MRB's import list).
 * 5. Riding lessons · from ฿1,500 / hour: Customizer lesson price,
 *    automatic 1 hour (inc/lessons.php).
 * The old counter lines of the homepage ("Big Bikes / Automatic Scooters /
 * Manual City Bikes / Central Location") are no longer shown here: the client's
 * approved exception ("homepage stats band replaced", 24 Nov 2026), counted
 * as approved removals by the homepage word check.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_since  = (int) rasb_contact( 'rasb_since' );
$rasb_years  = $rasb_since ? (int) wp_date( 'Y' ) - $rasb_since : 0;
$rasb_max_cc = 0;
foreach ( rasb_get_bikes() as $rasb_b ) {
	$rasb_max_cc = max( $rasb_max_cc, (int) $rasb_b['engine_cc'] );
}
$rasb_lesson = function_exists( 'rasb_lesson_price' ) ? rasb_lesson_price( 'auto', '1h' ) : 0;
$rasb_cards  = array(
	array(
		'calendar',
		/* translators: %s: year. */
		sprintf( __( 'Since %s', 'rasb' ), rasb_contact( 'rasb_since' ) ),
		// One string, not _n(): TranslatePress files _n() under its singular
		// text, so the glossary row never matched (0.8.5).
		/* translators: %d: years. */
		// 0.8.6: on /th/ the theme prints the Thai itself (the TranslatePress
		// row never reached this label); the card is marked data-no-translation.
		$rasb_years ? ( rasb_is_thai() ? sprintf( 'ให้เช่ารถในกรุงเทพฯ มา %d ปี', $rasb_years ) : sprintf( __( '%d years renting in Bangkok', 'rasb' ), $rasb_years ) ) : '',
	),
	array(
		'bike',
		/* translators: %s: fleet size ("60+"). */
		sprintf( __( '%s bikes', 'rasb' ), rasb_fleet_size() ),
		/* translators: %d: number of models. */
		sprintf( __( '%d models, scooters to touring bikes', 'rasb' ), rasb_model_count() ),
	),
	array(
		'star',
		trim( rasb_contact( 'rasb_rating' ) ) . ' ★',
		/* translators: %s: number of reviews. */
		sprintf( __( '%s Google reviews', 'rasb' ), rasb_contact( 'rasb_reviews_count' ) ),
	),
	array(
		'road',
		/* translators: %s: engine size. */
		$rasb_max_cc ? sprintf( __( 'Up to %scc', 'rasb' ), $rasb_max_cc ) : '',
		__( 'BMW GS touring bikes', 'rasb' ),
	),
	array(
		'check',
		__( 'Riding lessons', 'rasb' ),
		/* translators: %s: price. */
		$rasb_lesson ? sprintf( __( 'from %s / hour', 'rasb' ), rasb_price( $rasb_lesson ) ) : '',
	),
);
?>
<section class="strengths" aria-label="<?php esc_attr_e( 'Why riders choose us', 'rasb' ); ?>">
	<ul class="container strengths__list" role="list">
		<?php foreach ( $rasb_cards as $rasb_card ) : ?>
			<?php
			if ( '' === $rasb_card[1] ) {
				continue;
			}
			?>
			<li class="strengths__card">
				<span class="strengths__icon" aria-hidden="true"><?php echo rasb_icon( $rasb_card[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<b class="strengths__value"><?php echo esc_html( $rasb_card[1] ); ?></b>
				<?php if ( '' !== $rasb_card[2] ) : ?>
					<span class="strengths__label"<?php echo 'calendar' === $rasb_card[0] && rasb_is_thai() ? ' data-no-translation' : ''; ?>><?php echo esc_html( $rasb_card[2] ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
