<?php
/**
 * Template Name: Bike page
 * Template Post Type: page
 *
 * One bike (e.g. /rent-honda-click-in-bangkok/), approved design
 * bike-page.html:
 * 1. top: breadcrumb, eyebrow (class · cc · seats), H1 (bike name), intro,
 *    photo with gallery thumbnails, rental price cards (save %), dark
 *    "included" strip, and the sticky "Book your bike" card;
 * 2. white band: Specs table + "Good to know" cards;
 * 3. "About this bike": the cleaned old page text in the styled prose,
 *    with the sticky "Ready to ride" card;
 * 4. Similar bikes (4, same class); 5. orange CTA band.
 *
 * "Not available" mode (rasb_unavailable_page(): the 3 electric scooter
 * pages and the old bike pages not in the fleet, the project rules section 3): a
 * notice under the breadcrumb ("Not available right now. See our automatic
 * scooters →" / "See our manual bikes →"), no price cards, no
 * "included" strip, no Book box or Book buttons, no Good to know, no
 * similar bikes; the specs and every word of the old text stay.
 *
 * The old page text is cleaned by inc/content-cleaner.php: old prices,
 * buttons and Elementor leftovers go, spec lines ("Wheel" / "Cast Wheel",
 * "Torque: 11.2 Nm") move to the Specs table, its images feed the gallery.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$rasb_bike = rasb_get_bike();
	$rasb_off  = rasb_unavailable_page(); // Not rented any more (electric scooters): notice, no prices, no Book.

	// Clean the old text first: the specs and photos found in it are used
	// above it. It is printed only when "Hide old page text" is off.
	$rasb_content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) );
	$rasb_result  = rasb_content_result( get_the_ID() );
	// Short intro: the field, else the bike's default, else the first real
	// sentence of the page text.
	list( $rasb_lead, $rasb_content ) = rasb_hero_lead( get_the_ID(), rasb_bike_intro( $rasb_bike ), $rasb_content );
	$rasb_specs   = rasb_bike_specs( $rasb_bike, $rasb_result['specs'] );
	$rasb_photos  = rasb_bike_gallery( $rasb_bike, $rasb_result['images'] );
	if ( $rasb_off ) {
		$rasb_photos = rasb_off_page_photos( get_the_ID(), $rasb_bike, $rasb_photos ); // 0.9.26: an old photo, greyed out.
	}
	if ( function_exists( 'rasb_keyword_first_photo' ) ) {
		$rasb_photos = rasb_keyword_first_photo( $rasb_photos, get_the_ID() ); // 0.9.31: main photo alt = Media Library alt only when it starts with the focus keyword + ":" (0.9.32).
	}
	$rasb_show    = ! $rasb_bike['hide_text'] && '' !== trim( wp_strip_all_tags( $rasb_content, true ) . ( false !== strpos( $rasb_content, '<img' ) ? 'img' : '' ) );
	$rasb_one     = rasb_bike_class_label( $rasb_bike['class'], 'one' );
	// Group of the page: the bike's class, or on a "not available" page the
	// group its notice links to (KSR, ZL 250 → Manual bikes; Fino, TTX, old
	// Mio, electric → Automatic scooters), so breadcrumb and notice agree.
	$rasb_group   = $rasb_off ? $rasb_off['class'] : $rasb_bike['class'];
	$rasb_cat_url = rasb_category_page_url( $rasb_group );

	// Eyebrow: "Automatic scooter · 125 cc · 2 seats".
	$rasb_eyebrow = array( $rasb_off ? $rasb_off['eyebrow'] : $rasb_one );
	if ( $rasb_bike['engine_cc'] ) {
		$rasb_eyebrow[] = $rasb_bike['engine_cc'] . ' cc';
	}
	foreach ( $rasb_specs as $rasb_spec ) {
		if ( 'seats' === rasb_text_key( $rasb_spec[0] ) && preg_match( '/^\d+$/', trim( $rasb_spec[1] ) ) ) {
			/* translators: %d: number of seats. */
			$rasb_eyebrow[] = sprintf( _n( '%d seat', '%d seats', (int) $rasb_spec[1], 'rasb' ), (int) $rasb_spec[1] );
		}
	}

	$rasb_prices = array(
		'day'   => __( 'Per day', 'rasb' ),
		'week'  => __( 'Per week', 'rasb' ),
		'month' => __( 'Per month', 'rasb' ),
	);
	$rasb_included = array(
		array( __( '2 helmets', 'rasb' ), __( 'free · kids’ helmets and raincoats on request', 'rasb' ) ),
		array( __( 'Phone holder', 'rasb' ), __( 'free with every bike', 'rasb' ) ),
		/* translators: %s: "Por Ror Bor" (never translated). */
		array( __( 'Insurance', 'rasb' ), sprintf( __( 'standard compulsory (%s)', 'rasb' ), rasb_por_ror_bor() ) ),
		array( __( 'Gasohol 95', 'rasb' ), __( 'return with the same level', 'rasb' ) ),
	);
	$rasb_know = array(
		array(
			__( 'What do I need?', 'rasb' ),
			$rasb_bike['deposit']
				/* translators: %s: deposit. */
				? sprintf( __( 'A copy of your passport and the %s deposit.', 'rasb' ), rasb_price( $rasb_bike['deposit'] ) )
				: __( 'A copy of your passport and the deposit.', 'rasb' ),
		),
		/* translators: %s: "Por Ror Bor" (never translated). */
		array( __( 'Is insurance included?', 'rasb' ), sprintf( __( 'Yes: the standard compulsory insurance (%s).', 'rasb' ), rasb_por_ror_bor() ) ),
		array( __( 'Can you deliver it?', 'rasb' ), __( 'Yes: free delivery within 2 km of the shop, for repeat customers. Message us your address.', 'rasb' ) ),
	);
	?>
	<main id="main" class="site-main">
		<article <?php post_class( 'bike' ); ?>>
			<section class="container bike-top">
				<div class="bike-top__main">
					<header class="bike-head">
						<?php
						rasb_breadcrumbs(
							array(
								array( __( 'Our Motorcycles', 'rasb' ), rasb_category_page_url( 'all' ) ),
								array( rasb_bike_classes()[ $rasb_group ], $rasb_cat_url ),
								array( $rasb_bike['name'], '', true ), // English on /th/ too, like the H1 (0.6.9).
							)
						);
						?>
						<?php if ( $rasb_off ) : ?>
							<p class="bike-off">
								<b><?php esc_html_e( 'Not available right now.', 'rasb' ); ?></b>
								<a href="<?php echo esc_url( rasb_unavailable_link( $rasb_off ) ); ?>"><?php echo esc_html( $rasb_off['link_label'] ); ?> <span aria-hidden="true">→</span></a>
							</p>
						<?php endif; ?>
						<p class="eyebrow"><?php echo esc_html( implode( ' · ', $rasb_eyebrow ) ); ?></p>
						<h1 class="bike-head__title" data-no-translation><?php echo esc_html( $rasb_bike['name'] ); ?></h1>
						<?php $rasb_tagline = rasb_homepage_tagline(); // Old homepage line, word for word (rule 2). ?>
						<?php if ( '' !== $rasb_tagline ) : ?>
							<p class="bike-head__tagline"><?php echo esc_html( $rasb_tagline ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $rasb_lead ) : ?>
							<p class="bike-head__lead"><?php echo esc_html( $rasb_lead ); ?></p>
						<?php endif; ?>
					</header>

					<?php if ( $rasb_photos ) : ?>
						<div class="bike-gallery<?php echo $rasb_off ? ' bike-gallery--off' : ''; ?>" data-gallery>
							<figure class="bike-gallery__main card">
								<?php if ( $rasb_off ) : ?>
									<span class="bike-gallery__off"><?php esc_html_e( 'Not available right now', 'rasb' ); ?></span>
								<?php endif; ?>
								<?php
								$rasb_first = $rasb_photos[0];
								if ( $rasb_first['id'] ) {
									echo wp_get_attachment_image(
										$rasb_first['id'],
										'large',
										false,
										array(
											'loading'       => 'eager',
											'fetchpriority' => 'high',
											'sizes'         => '(max-width: 899px) 92vw, (max-width: 1199px) 60vw, 760px',
											'alt'           => $rasb_first['alt'],
											'style'         => rasb_image_max_style( $rasb_first['id'] ),
											'class'         => 'attachment-large size-large' . ( $rasb_off && function_exists( 'rasb_retired_photo_flipped' ) && rasb_retired_photo_flipped( $rasb_first['id'] ) ? ' is-flipped' : '' ),
											'data-gallery-main' => '',
										)
									);
								} else {
									printf( '<img src="%1$s" alt="%2$s" fetchpriority="high" data-gallery-main>', esc_url( $rasb_first['src'] ), esc_attr( $rasb_first['alt'] ) );
								}
								?>
							</figure>
							<?php if ( count( $rasb_photos ) > 1 ) : ?>
								<div class="bike-gallery__thumbs">
									<?php foreach ( $rasb_photos as $rasb_i => $rasb_photo ) : ?>
										<?php
										$rasb_full   = $rasb_photo['id'] ? wp_get_attachment_image_url( $rasb_photo['id'], 'large' ) : $rasb_photo['src'];
										$rasb_srcset = $rasb_photo['id'] ? (string) wp_get_attachment_image_srcset( $rasb_photo['id'], 'large' ) : '';
										?>
										<button type="button" class="bike-gallery__thumb" aria-pressed="<?php echo 0 === $rasb_i ? 'true' : 'false'; ?>" data-full="<?php echo esc_url( $rasb_full ); ?>" data-srcset="<?php echo esc_attr( $rasb_srcset ); ?>" data-style="<?php echo esc_attr( $rasb_photo['id'] ? rasb_image_max_style( $rasb_photo['id'] ) : '' ); ?>" data-alt="<?php echo esc_attr( $rasb_photo['alt'] ); ?>">
											<?php
											if ( $rasb_photo['id'] ) {
												echo wp_get_attachment_image( $rasb_photo['id'], 'medium', false, array( 'alt' => $rasb_bike['name'], 'data-no-translation' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 899px) 72px, 150px' ) );
											} else {
												printf( '<img src="%1$s" alt="%2$s" loading="lazy" data-no-translation>', esc_url( $rasb_photo['src'] ), esc_attr( $rasb_bike['name'] ) );
											}
											?>
											<span class="screen-reader-text">
												<?php
												/* translators: 1: photo number, 2: number of photos. */
												echo esc_html( sprintf( __( 'Photo %1$d of %2$d', 'rasb' ), $rasb_i + 1, count( $rasb_photos ) ) );
												?>
											</span>
										</button>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( ! $rasb_off ) : ?>
					<div class="bike-prices">
						<h2 class="bike-prices__title"><?php esc_html_e( 'Rental prices', 'rasb' ); ?></h2>
						<ul class="price-cards" role="list">
							<?php foreach ( $rasb_prices as $rasb_key => $rasb_label ) : ?>
								<?php $rasb_save = 'day' === $rasb_key ? 0 : rasb_bike_saving( $rasb_bike, $rasb_key ); ?>
								<li class="price-card card">
									<span class="price-card__label"><?php echo esc_html( $rasb_label ); ?></span>
									<b class="price-card__value"><?php echo $rasb_bike[ 'price_' . $rasb_key ] ? rasb_nt( esc_html( rasb_price( $rasb_bike[ 'price_' . $rasb_key ] ) ) ) : esc_html__( 'On request', 'rasb' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped. ?></b>
									<?php if ( $rasb_save ) : ?>
										<span class="save-badge">
											<?php
											// One string "Save %s%" everywhere (also main.js), so it is
											// translated once; the number is put in after translation.
											/* translators: %s: percent. */
											echo esc_html( str_replace( '%s', (string) (int) $rasb_save, __( 'Save %s%', 'rasb' ) ) );
											?>
										</span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
							<li class="price-card price-card--deposit">
								<span class="price-card__label"><?php esc_html_e( 'Deposit', 'rasb' ); ?></span>
								<b class="price-card__value"><?php echo $rasb_bike['deposit'] ? rasb_nt( esc_html( rasb_price( $rasb_bike['deposit'] ) ) ) : esc_html__( 'Ask us', 'rasb' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped. ?></b>
								<span class="price-card__note"><?php esc_html_e( '+ passport copy, deposit back at drop-off', 'rasb' ); ?></span>
							</li>
						</ul>
					</div>

					<ul class="included" role="list" aria-label="<?php esc_attr_e( 'Included with the bike', 'rasb' ); ?>">
						<?php foreach ( $rasb_included as $rasb_item ) : ?>
							<li class="included__item"><b><?php echo esc_html( $rasb_item[0] ); ?></b><span><?php echo esc_html( $rasb_item[1] ); ?></span></li>
						<?php endforeach; ?>
					</ul>
					<?php endif; ?>
				</div>

				<aside class="bike-top__aside">
					<?php if ( $rasb_off ) : ?>
						<?php rasb_unavailable_card( $rasb_off ); ?>
					<?php else : ?>
						<?php get_template_part( 'template-parts/booking-box', null, array( 'bike' => $rasb_bike ) ); ?>
					<?php endif; ?>
				</aside>
			</section>

			<?php // 0.9.26: a "not available" page with no specs prints no empty "… specs" band. ?>
			<?php if ( ! $rasb_off || $rasb_specs || ! empty( $rasb_result['spec_title'] ) ) : ?>
			<section class="band-white">
				<div class="container bike-facts">
					<div class="bike-facts__col">
						<?php // 0.8.0: the page's old "Specifications" heading is this section's title (every word kept). ?>
						<p class="eyebrow"><?php echo ! empty( $rasb_result['spec_title'] ) ? esc_html( $rasb_result['spec_title'] ) : esc_html__( 'Specifications', 'rasb' ); ?></p>
						<h2 class="section-title section-title--sm">
							<?php
							/* translators: %s: bike name (never translated). */
							printf( esc_html__( '%s specs', 'rasb' ), rasb_nt( esc_html( $rasb_bike['name'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
							?>
						</h2>
						<?php
						// 8 rows like the design; the rest (old pages have up to ~30) folds away.
						$rasb_rows = array( array_slice( $rasb_specs, 0, 8 ), array_slice( $rasb_specs, 8 ) );
						foreach ( $rasb_rows as $rasb_part => $rasb_list ) :
							if ( ! $rasb_list ) {
								continue;
							}
							if ( 1 === $rasb_part ) :
								?>
								<details class="spec-more">
									<summary>
										<?php
										/* translators: %d: number of specs. */
										echo esc_html( sprintf( __( 'Show all %d specs', 'rasb' ), count( $rasb_specs ) ) );
										?>
									</summary>
							<?php endif; ?>
							<dl class="spec-table">
								<?php foreach ( $rasb_list as $rasb_spec ) : ?>
									<dt><?php echo esc_html( '' !== $rasb_spec[0] ? $rasb_spec[0] : '—' ); ?></dt>
									<dd><?php echo esc_html( $rasb_spec[1] ); ?></dd>
								<?php endforeach; ?>
							</dl>
							<?php if ( 1 === $rasb_part ) : ?>
								</details>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
					<?php if ( ! $rasb_off ) : ?>
					<div class="bike-facts__col">
						<p class="eyebrow"><?php esc_html_e( 'Before you ride', 'rasb' ); ?></p>
						<h2 class="section-title section-title--sm"><?php esc_html_e( 'Good to know', 'rasb' ); ?></h2>
						<ul class="know-cards" role="list">
							<?php foreach ( $rasb_know as $rasb_item ) : ?>
								<li class="know-card"><b><?php echo esc_html( $rasb_item[0] ); ?></b><span><?php echo esc_html( $rasb_item[1] ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					</div>
					<?php endif; ?>
				</div>
			</section>
			<?php endif; ?>

			<?php if ( $rasb_show || $rasb_bike['hide_text'] || rasb_hidden_lines( get_the_ID() ) ) : ?>
				<section class="container page-body">
					<div class="page-body__main">
						<?php // 0.8.4 (client): no theme label above the old intro block. ?>
						<?php if ( $rasb_show ) : ?>
							<div class="prose">
								<?php echo $rasb_content; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output. ?>
							</div>
						<?php endif; ?>
						<?php rasb_editor_note( get_the_ID(), $rasb_bike['hide_text'] ); ?>
					</div>
					<aside class="page-body__aside">
						<?php if ( $rasb_off ) : ?>
							<?php rasb_unavailable_card( $rasb_off ); ?>
						<?php else : ?>
						<div class="side-card side-card--dark">
							<p class="eyebrow eyebrow--yellow"><?php esc_html_e( 'Ready to ride?', 'rasb' ); ?></p>
							<b class="side-card__title">
								<?php
								echo esc_html(
									$rasb_bike['price_day']
										/* translators: %s: day price. */
										? sprintf( __( '%s a day', 'rasb' ), rasb_price( $rasb_bike['price_day'] ) )
										: __( 'Ask for a price', 'rasb' )
								);
								?>
							</b>
							<a class="btn btn--primary btn--block" data-rasb-location="bike_booking" href="<?php echo esc_attr( rasb_whatsapp_url( rasb_bike_whatsapp_message( $rasb_bike ) ) ); ?>" target="_blank" rel="noopener">
								<?php echo rasb_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								<?php esc_html_e( 'Book on WhatsApp', 'rasb' ); ?>
							</a>
							<a class="btn btn--outline-light btn--block" data-rasb-location="bike_booking" href="<?php echo esc_url( rasb_phone_link() ); ?>">
								<?php
								echo rasb_call_label(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rasb_call_label().
								?>
							</a>
						</div>
						<?php endif; ?>
					</aside>
				</section>
			<?php endif; ?>
		</article>

		<?php
		$rasb_related = array_slice(
			array_values(
				array_filter(
					rasb_get_bikes(),
					static function ( $item ) use ( $rasb_bike ) {
						return $item['class'] === $rasb_bike['class'] && $item['id'] !== $rasb_bike['id'];
					}
				)
			),
			0,
			4
		);
		if ( $rasb_related && ! $rasb_off ) :
			?>
			<section class="container related" aria-labelledby="related-title">
				<div class="section-head">
					<div>
						<p class="eyebrow"><?php esc_html_e( 'Same class', 'rasb' ); ?></p>
						<h2 class="section-title section-title--lg" id="related-title"><?php esc_html_e( 'Similar bikes', 'rasb' ); ?></h2>
					</div>
					<a class="link-strong" href="<?php echo esc_url( $rasb_cat_url ); ?>">
						<?php
						/* translators: %s: class name, e.g. "automatic scooters". */
						echo esc_html( sprintf( __( 'All %s →', 'rasb' ), strtolower( rasb_bike_classes()[ $rasb_bike['class'] ] ) ) );
						?>
					</a>
				</div>
				<ul class="bike-grid" role="list">
					<?php
					foreach ( $rasb_related as $rasb_item ) {
						get_template_part(
							'template-parts/bike-card',
							null,
							array(
								'bike'    => $rasb_item,
								'compact' => true,
							)
						);
					}
					?>
				</ul>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/cta-band',
			null,
			$rasb_off ? array() : array(
				/* translators: %s: bike model, e.g. "Click". */
				'title' => sprintf( __( 'Questions about the %s?', 'rasb' ), rasb_bike_model( $rasb_bike ) ),
				/* translators: %s: opening hours. */
				'text'  => sprintf( __( 'Our team answers on WhatsApp Mon–Sat %s. The night bot takes bookings evenings and Sundays.', 'rasb' ), rasb_contact( 'rasb_hours' ) ),
				'bike'  => $rasb_bike,
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();
