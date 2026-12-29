<?php
/**
 * Brand page (WooCommerce product category, /product-category/<brand>/) in
 * the RASB design (WooCommerce Option A: the old URL stays, no shop list,
 * no WooCommerce prices, no "Select options" buttons; step 4, 11 Dec 2026).
 *
 * - H1 = the category name; the old category description word for word.
 * - Fleet bikes of the brand (rasb_board_bikes(), MRB's 22 bikes, by the
 *   bike name's brand, the same counts as the homepage brand strip): the
 *   theme's bike cards with today's day / week / month prices, Book + Details.
 * - Old bikes of the category not in the fleet: no cards, one small
 *   "No longer in our fleet" line with links to their pages (the project rules 3).
 * - No fleet bike: "Not available right now" with a link to Our Scooters.
 * URL, title and Rank Math meta unchanged (only the template changes).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_term  = get_queried_object();
$rasb_bikes = rasb_board_bikes();
$rasb_types = array(
	'scooter' => 'Automatic scooter',
	'big'     => 'Big scooter',
	'city'    => 'Manual bike',
	'touring' => 'Touring bike',
);
$rasb_money = static function ( $n ) {
	return '฿' . number_format_i18n( (int) $n );
};

$rasb_ids = $rasb_term ? get_posts(
	array(
		'post_type'        => 'product',
		'post_status'      => 'publish',
		'numberposts'      => -1,
		'fields'           => 'ids',
		'orderby'          => 'title',
		'order'            => 'ASC',
		'suppress_filters' => true,
		'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => (int) $rasb_term->term_id,
			),
		),
	)
) : array();

$rasb_fleet   = array(); // slug => bike, in the fleet order.
$rasb_retired = array(); // [title, url].
$rasb_slugs   = array();
foreach ( $rasb_ids as $rasb_id ) {
	$rasb_slugs[ get_post_field( 'post_name', $rasb_id ) ] = $rasb_id;
}
// Fleet bikes by brand, from the theme's bike data (client, 11 Dec 2026: the
// same bikes as the homepage brand strip, Honda 11 · Yamaha 7 · Kawasaki 2 ·
// BMW 2). The brand is the bike name's first word; the page's brand is the
// category slug's first part (honda, honda-fr, honda-ja … → honda). The
// WooCommerce categories in the database are not changed.
$rasb_brand = $rasb_term ? strtolower( strtok( (string) $rasb_term->slug, '-' ) ) : '';
foreach ( $rasb_bikes as $rasb_s => $rasb_b ) {
	if ( '' !== $rasb_brand && rasb_bike_brand( $rasb_b ) === $rasb_brand ) {
		$rasb_fleet[ $rasb_s ] = $rasb_b;
	}
}
foreach ( $rasb_slugs as $rasb_s => $rasb_id ) {
	if ( ! isset( $rasb_bikes[ $rasb_s ] ) ) {
		$rasb_retired[] = array( get_the_title( $rasb_id ), get_permalink( $rasb_id ) );
	}
}
$rasb_desc = $rasb_term ? (string) term_description( $rasb_term ) : '';
?>
<section style="background:linear-gradient(180deg,var(--blue-wash),#fff);padding:28px 0 40px">
	<div class="wrap" style="display:flex;flex-direction:column;gap:18px">
		<nav class="crumb" aria-label="Breadcrumb" style="color:var(--muted)">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:var(--blue)"><?php esc_html_e( 'Home', 'rasb' ); ?></a> <span>/</span>
			<a href="<?php echo esc_url( rasb_board_url( 'fleet' ) ); ?>" style="color:var(--blue)"><?php esc_html_e( 'Our Scooters', 'rasb' ); ?></a> <span>/</span>
			<span data-no-translation><?php echo esc_html( $rasb_term ? $rasb_term->name : '' ); ?></span>
		</nav>
		<div style="display:flex;flex-direction:column;gap:10px;max-width:820px">
			<span class="eyebrow">Our Scooters</span>
			<h1 class="h" style="font-size:clamp(40px,6vw,72px)" data-no-translation><?php echo esc_html( $rasb_term ? $rasb_term->name : '' ); ?></h1>
			<?php if ( '' !== trim( wp_strip_all_tags( $rasb_desc ) ) ) : ?>
				<div class="brand-desc muted" style="font-size:17px;line-height:1.7"><?php echo wp_kses_post( $rasb_desc ); ?></div>
			<?php endif; ?>
		</div>
	</div>
</section>

<section style="padding:0 0 72px">
	<div class="wrap" style="display:flex;flex-direction:column;gap:22px">
		<?php if ( $rasb_fleet ) : ?>
			<div class="bike-similar">
				<?php foreach ( $rasb_fleet as $rasb_s => $rasb_b ) : ?>
					<?php $rasb_url = home_url( '/product/' . $rasb_s . '/' ); ?>
					<article class="bk">
						<a class="bk__stage" href="<?php echo esc_url( $rasb_url ); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url( content_url( '/uploads/' . $rasb_b['photo'] ) ); ?>" alt="<?php echo esc_attr( $rasb_b['name'] ); ?>" loading="lazy" data-no-translation></a>
						<div class="bk__body">
							<div class="bk__meta"><span class="bk__cc"><?php echo esc_html( $rasb_b['cc'] . 'cc' ); ?></span><?php echo esc_html( $rasb_types[ $rasb_b['class'] ] ?? '' ); ?></div>
							<h2 class="h bk__name" data-no-translation><a href="<?php echo esc_url( $rasb_url ); ?>" style="color:inherit;text-decoration:none"><?php echo esc_html( $rasb_b['name'] ); ?></a></h2>
							<div class="bk__prices">
								<div class="bk__p"><small>Day</small><b><?php echo esc_html( $rasb_money( $rasb_b['day'] ) ); ?></b></div>
								<div class="bk__p"><small>Week</small><b><?php echo esc_html( $rasb_money( $rasb_b['week'] ) ); ?></b></div>
								<div class="bk__p"><small>Month</small><b><?php echo esc_html( $rasb_money( $rasb_b['month'] ) ); ?></b></div>
							</div>
							<span class="muted" style="font-size:13px">Deposit <?php echo esc_html( $rasb_money( $rasb_b['deposit'] ) ); ?> · 2 helmets free</span>
							<div class="sim-actions"><a class="btn btn-wa" data-rasb-location="brand_page" href="<?php echo esc_url( 'https://wa.me/' . rasb_whatsapp_number() . '?text=' . rawurlencode( "Hi! I found you on rentascooterbangkok.com.\nI would like to rent the " . $rasb_b['name'] . '.' ) ); ?>" target="_blank" rel="noopener">Book</a><a class="btn btn-soft" href="<?php echo esc_url( $rasb_url ); ?>">Details</a></div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="brand-none">Not available right now. <a href="<?php echo esc_url( rasb_board_url( 'fleet' ) ); ?>">See our scooters →</a></p>
		<?php endif; ?>

		<?php if ( $rasb_retired ) : ?>
			<p class="brand-retired muted"><strong>No longer in our fleet:</strong>
				<?php
				$rasb_links = array();
				foreach ( $rasb_retired as $rasb_r ) {
					$rasb_links[] = '<a href="' . esc_url( $rasb_r[1] ) . '" data-no-translation>' . esc_html( $rasb_r[0] ) . '</a>';
				}
				echo implode( ' · ', $rasb_links ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
				?>
			</p>
		<?php endif; ?>
	</div>
</section>

<section style="padding:0 0 96px">
	<div class="wrap"><div class="cta2">
		<div style="display:flex;flex-direction:column;gap:8px;max-width:640px"><h2 class="h" style="font-size:52px">Ready to ride Bangkok?</h2><p style="margin:0;color:#E3F0FA;font-size:17px">Tell us the scooter and your dates. We reply on WhatsApp Mon–Sat 10:00–18:00.</p></div>
		<div style="display:flex;gap:12px"><a class="btn btn-wa" href="<?php echo esc_url( 'https://wa.me/' . rasb_whatsapp_number() ); ?>">Book on WhatsApp</a><a class="btn btn-line" href="tel:+66905423035">Call us now</a></div>
	</div></div>
</section>
