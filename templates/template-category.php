<?php
/**
 * Template Name: Bike category
 * Template Post Type: page
 *
 * Category page (approved design category-page.html): Automatic scooters,
 * Manual bikes (class key "city", URL /city-bikes/), Big scooters, Touring bikes, or all bikes. The "Bikes shown"
 * field picks the class; "all" shows the class tabs like the homepage.
 *
 * "all" (Our Motorcycles, /motorcycle-rental-in-bangkok/, step 4 part 4):
 * the old homepage sentence "We offer professional motor rental services
 * with a variety of motorcycles." under the tabs, the old homepage group
 * names as group headings, and an "Electric scooters" group last, marked
 * "Not available right now" (links to the 3 kept pages, no prices, no
 * Book; the project rules section 3).
 *
 * "electric" (/motorcycle-rental-in-bangkok/electric-scooter/, client 23 Nov
 * 2026): not available: a notice linking to Automatic scooters and the
 * "Electric scooters – not available right now" list of the 3 NIU pages;
 * no prices, no Book; every word of its old text (keep_words).
 *
 * Dark hero (breadcrumb, pill with the count, H1, intro with the real
 * chips, image) → class pills + Day / Week / Month switch + cards →
 * the cleaned old page text with the sticky "Quick answers" → Other classes
 * → orange CTA band. H1, pill, lead and chips can be changed in the
 * "Page header" fields.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$rasb_id      = get_the_ID();
	$rasb_class   = rasb_category_class( $rasb_id );
	$rasb_labels  = rasb_bike_classes();
	$rasb_groups  = rasb_get_bikes_by_class();
	$rasb_old     = 'all' === rasb_category_class( get_the_ID() ) ? rasb_old_group_names() : array(); // Old homepage group names (rule 2).
	$rasb_ev_page = 'electric' === rasb_category_class( get_the_ID() ); // The electric group page: not available.
	$rasb_evs     = ( 'all' === rasb_category_class( get_the_ID() ) || $rasb_ev_page ) ? rasb_electric_page_list() : array();
	$rasb_bikes   = 'all' === $rasb_class ? rasb_get_bikes() : ( $rasb_groups[ $rasb_class ] ?? array() );
	$rasb_texts   = rasb_category_page_texts( $rasb_id, $rasb_class );
	$rasb_filter  = 'all' === $rasb_class ? '' : $rasb_class;
	$rasb_day     = rasb_bikes_from_price( 'day', $rasb_filter );
	$rasb_deposit = rasb_bikes_from_price( 'deposit', $rasb_filter );

	$rasb_chips = array();
	if ( $rasb_ev_page ) {
		$rasb_day     = 0;
		$rasb_deposit = 0;
	}
	if ( $rasb_day ) {
		/* translators: %s: price. */
		$rasb_chips[] = sprintf( __( 'From %s / day', 'rasb' ), rasb_price( $rasb_day ) );
	}
	if ( $rasb_deposit ) {
		/* translators: %s: deposit. */
		$rasb_chips[] = sprintf( __( 'Deposit from %s + passport copy', 'rasb' ), rasb_price( $rasb_deposit ) );
	}
	if ( ! $rasb_ev_page ) {
		$rasb_chips[] = __( '2 free helmets', 'rasb' );
		$rasb_chips[] = __( 'Free delivery within 2 km for repeat customers', 'rasb' );
	}

	// Old page text (cleaned) and the quick answers.
	$rasb_content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) );
	$rasb_faq     = rasb_blocks( (string) rasb_field( 'rasb_category_faq', $rasb_id ) );
	// Near-duplicate questions once ("… a motorbike?" / "… in Bangkok?").
	$rasb_first_line = static function ( $block ) {
		return $block[0];
	};
	$rasb_faq = $rasb_faq ? rasb_unique_questions( $rasb_faq, $rasb_first_line, count( $rasb_faq ) ) : rasb_unique_questions( rasb_home_faq_items(), $rasb_first_line, 3 );
	$rasb_header = rasb_page_header(
		$rasb_id,
		array(
			'title' => $rasb_texts['title'],
			// "60+ bikes · 22 models" (all bikes), "12 models" (one class): the
			// number of models, never read as the size of the fleet.
			/* translators: %s: number of models. */
			'pill'  => $rasb_ev_page ? __( 'Not available right now', 'rasb' ) : ( 'all' === $rasb_class ? rasb_fleet_line() : sprintf( _n( '%s model', '%s models', count( $rasb_bikes ), 'rasb' ), count( $rasb_bikes ) ) ),
			'chips' => $rasb_chips,
		)
	);
	// Hero text: the "Hero text" field, else the class default (Manual
	// bikes: with "riding lesson" linked to the driving class page).
	$rasb_lead_html = '';
	if ( '' === $rasb_header['lead'] ) {
		$rasb_header['lead'] = $rasb_texts['lead'];
		$rasb_lead_html      = 'city' === $rasb_class ? rasb_manual_bikes_lead() : '';
	}
	$rasb_has = '' !== trim( wp_strip_all_tags( $rasb_content, true ) );

	// Hero image: the "Hero image" field, else the best bike photo of the
	// class on a white card. Never the featured image or a video still.
	// Automatic scooters: the real shop photo (Aerox 155 at the gate).
	$rasb_hero_img  = rasb_image_id( rasb_field( 'rasb_page_hero_image', $rasb_id ) );
	$rasb_hero_shop = ( ! $rasb_hero_img && 'scooter' === $rasb_class ) ? rasb_theme_img(
		'assets/images/shop/shop-front-aerox-155.jpg',
		1200,
		900,
		array(
			'alt'           => '',
			'sizes'         => '(min-width: 900px) 38vw, 92vw',
			'loading'       => 'eager',
			'fetchpriority' => 'high',
		)
	) : '';
	$rasb_hero_bike = ( $rasb_hero_img || '' !== $rasb_hero_shop ) ? 0 : rasb_bikes_hero_photo( $rasb_bikes, $rasb_class );

	$rasb_crumbs = array();
	if ( 'all' !== $rasb_class ) {
		$rasb_crumbs[] = array( __( 'Our Motorcycles', 'rasb' ), rasb_category_page_url( 'all' ) ); // The menu's name (client, 23 Nov 2026).
	}
	$rasb_crumbs[] = array( $rasb_texts['crumb'], '' );

	?>
	<main id="main" class="site-main">
		<?php
		get_template_part(
			'template-parts/page-hero',
			null,
			array(
				'crumbs'     => $rasb_crumbs,
				'pill'       => $rasb_header['pill'],
				'title'      => $rasb_header['title'],
				'lead'       => $rasb_header['lead'],
				'lead_html'  => $rasb_lead_html,
				'chips'      => $rasb_header['chips'],
				'image_id'   => $rasb_hero_img ? $rasb_hero_img : $rasb_hero_bike,
				'image_html' => $rasb_hero_shop,
				'bike'       => (bool) $rasb_hero_bike,
				'rating'     => true,
			)
		);
		?>

		<section class="container cat-fleet" id="fleet" aria-label="<?php esc_attr_e( 'Bikes and prices', 'rasb' ); ?>">
			<div class="cat-fleet__bar">
				<?php if ( 'all' === $rasb_class ) : ?>
					<div class="cat-pills" role="tablist" aria-label="<?php esc_attr_e( 'Bike classes', 'rasb' ); ?>">
						<?php $rasb_first = true; ?>
						<?php foreach ( $rasb_groups as $rasb_key => $rasb_list ) : ?>
							<button class="tabs__tab cat-pill" type="button" role="tab" id="tab-<?php echo esc_attr( $rasb_key ); ?>" data-class="<?php echo esc_attr( $rasb_key ); ?>" aria-controls="panel-<?php echo esc_attr( $rasb_key ); ?>" aria-selected="<?php echo $rasb_first ? 'true' : 'false'; ?>" tabindex="<?php echo $rasb_first ? '0' : '-1'; ?>">
								<span class="tabs__text"><?php echo esc_html( $rasb_labels[ $rasb_key ] . ' · ' . count( $rasb_list ) ); ?><small class="tabs__sub"><?php echo esc_html( rasb_bike_class_line( $rasb_key ) ); ?></small></span>
							</button>
							<?php $rasb_first = false; ?>
						<?php endforeach; ?>
						<?php if ( $rasb_evs ) : ?>
							<button class="tabs__tab cat-pill cat-pill--off" type="button" role="tab" id="tab-electric" data-class="electric" aria-controls="panel-electric" aria-selected="false" tabindex="-1">
								<span class="tabs__text"><?php echo esc_html( $rasb_old['electric'] ?? __( 'Electric scooters', 'rasb' ) ); ?><small class="tabs__sub"><?php esc_html_e( 'Not available right now', 'rasb' ); ?></small></span>
							</button>
						<?php endif; ?>
					</div>
				<?php else : ?>
					<nav class="cat-pills" aria-label="<?php esc_attr_e( 'Bike classes', 'rasb' ); ?>">
						<?php foreach ( $rasb_labels as $rasb_key => $rasb_label ) : ?>
							<?php
							if ( empty( $rasb_groups[ $rasb_key ] ) ) {
								continue;
							}
							$rasb_current = $rasb_key === $rasb_class;
							?>
							<a class="cat-pill<?php echo $rasb_current ? ' is-active' : ''; ?>" href="<?php echo esc_url( $rasb_current ? '#fleet' : rasb_category_page_url( $rasb_key ) ); ?>"<?php echo $rasb_current ? ' aria-current="page"' : ''; ?>>
								<span class="tabs__text"><?php echo esc_html( $rasb_label . ' · ' . count( $rasb_groups[ $rasb_key ] ) ); ?><small class="tabs__sub"><?php echo esc_html( rasb_bike_class_line( $rasb_key ) ); ?></small></span>
							</a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>

				<?php if ( $rasb_bikes ) : ?>
					<div class="period js-only" role="group" aria-label="<?php esc_attr_e( 'Rental period', 'rasb' ); ?>">
						<button type="button" class="period__btn" data-period="day" aria-pressed="true"><?php esc_html_e( 'Per day', 'rasb' ); ?></button>
						<button type="button" class="period__btn" data-period="week" aria-pressed="false"><?php esc_html_e( 'Per week', 'rasb' ); ?></button>
						<button type="button" class="period__btn" data-period="month" aria-pressed="false"><?php esc_html_e( 'Per month', 'rasb' ); ?></button>
					</div>
				<?php endif; ?>
			</div>

			<?php $rasb_intro = 'all' === $rasb_class ? rasb_old_fleet_intro() : ''; ?>
			<?php if ( '' !== $rasb_intro ) : ?>
				<p class="cat-fleet__intro"><?php echo esc_html( $rasb_intro ); ?></p>
			<?php endif; ?>

			<?php
			$rasb_panels = 'all' === $rasb_class ? $rasb_groups : array( $rasb_class => $rasb_bikes );
			$rasb_first  = true;
			foreach ( $rasb_panels as $rasb_key => $rasb_list ) :
				if ( ! $rasb_list ) {
					continue;
				}
				?>
				<div class="fleet__panel"<?php echo 'all' === $rasb_class ? ' role="tabpanel" id="panel-' . esc_attr( $rasb_key ) . '" aria-labelledby="tab-' . esc_attr( $rasb_key ) . '" data-panel' . ( $rasb_first ? '' : ' data-inactive' ) : ''; ?>>
					<?php if ( isset( $rasb_old[ $rasb_key ] ) ) : ?>
						<h2 class="fleet__group-title fleet__group-title--old"><?php echo esc_html( $rasb_old[ $rasb_key ] ); ?></h2>
					<?php elseif ( 'all' === $rasb_class ) : ?>
						<h2 class="fleet__group-title no-js-only"><?php echo esc_html( $rasb_labels[ $rasb_key ] ); ?></h2>
					<?php endif; ?>
					<ul class="bike-grid" role="list">
						<?php
						foreach ( $rasb_list as $rasb_bike ) {
							get_template_part(
								'template-parts/bike-card',
								null,
								array(
									'bike'    => $rasb_bike,
									'compact' => true,
								)
							);
						}
						?>
					</ul>
					<?php rasb_fleet_gone_line( $rasb_key ); // 0.9.14 (client, 27 Nov 2026): retired bikes = one small line, no cards. ?>
				</div>
				<?php $rasb_first = false; ?>
			<?php endforeach; ?>

			<?php if ( $rasb_ev_page ) : ?>
				<p class="bike-off">
					<b><?php esc_html_e( 'Not available right now.', 'rasb' ); ?></b>
					<a href="<?php echo esc_url( rasb_category_page_url( 'scooter' ) ); ?>"><?php esc_html_e( 'See our automatic scooters', 'rasb' ); ?> <span aria-hidden="true">→</span></a>
				</p>
				<h2 class="fleet__group-title fleet__group-title--old">
					<?php esc_html_e( 'Electric scooters – not available right now', 'rasb' ); ?>
				</h2>
				<ul class="ev-grid" role="list">
					<?php foreach ( $rasb_evs as $rasb_ev ) : ?>
						<li>
							<a class="ev-card" href="<?php echo esc_url( get_permalink( $rasb_ev[0] ) ); ?>">
								<b class="ev-card__name" data-no-translation><?php echo esc_html( $rasb_ev[1] ); ?></b>
								<span class="ev-card__status"><?php esc_html_e( 'Not available right now', 'rasb' ); ?></span>
								<span class="ev-card__more"><?php esc_html_e( 'Details', 'rasb' ); ?> <span aria-hidden="true">→</span></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php elseif ( $rasb_evs ) : ?>
				<div class="fleet__panel" role="tabpanel" id="panel-electric" aria-labelledby="tab-electric" data-panel data-inactive>
					<h2 class="fleet__group-title fleet__group-title--old">
						<?php echo esc_html( $rasb_old['electric'] ?? __( 'Electric scooters', 'rasb' ) ); ?>
						<span class="ev-badge"><?php esc_html_e( 'Not available right now', 'rasb' ); ?></span>
					</h2>
					<?php // 0.9.14 (client, 27 Nov 2026): one line, the project rules wording (they may come back). ?>
					<p class="fleet-gone fleet-gone--ev">
						<span class="fleet-gone__label"><?php esc_html_e( 'Not available right now:', 'rasb' ); ?></span>
						<?php foreach ( $rasb_evs as $rasb_i => $rasb_ev ) : ?>
							<?php echo $rasb_i ? ' · ' : ' '; ?><a href="<?php echo esc_url( get_permalink( $rasb_ev[0] ) ); ?>" data-no-translation><?php echo esc_html( $rasb_ev[1] ); ?></a>
						<?php endforeach; ?>.
						<a class="fleet-gone__more" href="<?php echo esc_url( rasb_category_page_url( 'scooter' ) ); ?>"><?php esc_html_e( 'See our automatic scooters', 'rasb' ); ?> <span aria-hidden="true">→</span></a>
					</p>
				</div>
			<?php endif; ?>


			<?php if ( ! $rasb_bikes && ! $rasb_ev_page && current_user_can( 'edit_pages' ) ) : ?>
				<p class="notice"><?php esc_html_e( 'No bikes in this class yet: run Tools > RASB tools.', 'rasb' ); ?></p>
			<?php endif; ?>
		</section>

		<?php if ( $rasb_has || rasb_hidden_lines( $rasb_id ) || '' !== $rasb_texts['note'] ) : ?>
			<section class="band-white band-white--top">
				<div class="container page-body">
					<div class="page-body__main">
						<?php // 0.8.4 (client): no theme label ("About our motorbikes") above the old intro block. ?>
						<?php if ( '' !== $rasb_texts['note'] ) : ?>
							<p class="cat-note"><?php echo esc_html( $rasb_texts['note'] ); ?></p>
						<?php endif; ?>
						<?php if ( $rasb_has ) : ?>
							<div class="prose">
								<?php echo $rasb_content; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output. ?>
							</div>
						<?php endif; ?>
						<?php rasb_editor_note( $rasb_id ); ?>
					</div>
					<?php if ( $rasb_faq ) : ?>
						<aside class="page-body__aside quick-answers">
							<h2 class="quick-answers__title"><?php esc_html_e( 'Quick answers', 'rasb' ); ?></h2>
							<?php foreach ( $rasb_faq as $rasb_item ) : ?>
								<details class="faq-q quick-answer">
									<summary><span class="faq-q__text"><?php echo esc_html( array_shift( $rasb_item ) ); ?></span><span class="faq-q__icon" aria-hidden="true"></span></summary>
									<div class="faq-q__answer">
										<?php foreach ( $rasb_item as $rasb_para ) : ?>
											<p><?php echo esc_html( $rasb_para ); ?></p>
										<?php endforeach; ?>
									</div>
								</details>
							<?php endforeach; ?>
						</aside>
					<?php endif; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php
		$rasb_others = array_diff_key( $rasb_groups, array( $rasb_class => true ) );
		if ( $rasb_others ) :
			?>
			<section class="container other-classes" aria-labelledby="other-title">
				<h2 class="section-title section-title--sm" id="other-title">
					<?php 'all' === $rasb_class ? esc_html_e( 'Browse by class', 'rasb' ) : esc_html_e( 'Other classes', 'rasb' ); ?>
				</h2>
				<ul class="class-cards class-cards--<?php echo esc_attr( count( $rasb_others ) ); ?>" role="list">
					<?php foreach ( $rasb_others as $rasb_key => $rasb_list ) : ?>
						<?php
						$rasb_photo = 0;
						foreach ( $rasb_list as $rasb_bike ) {
							if ( $rasb_bike['photo_id'] ) {
								$rasb_photo = $rasb_bike['photo_id'];
								break;
							}
						}
						$rasb_from = rasb_bikes_from_price( 'day', $rasb_key );
						?>
						<li>
							<a class="class-card card" href="<?php echo esc_url( rasb_category_page_url( $rasb_key ) ); ?>">
								<span class="class-card__media<?php echo $rasb_photo ? ' has-photo' : ''; ?>">
									<?php
									if ( $rasb_photo ) {
										echo wp_get_attachment_image( $rasb_photo, 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 899px) 92vw, 400px' ) );
									}
									?>
								</span>
								<span class="class-card__body">
									<span class="class-card__name"><b><?php echo esc_html( $rasb_labels[ $rasb_key ] ); ?></b><small class="class-card__sub"><?php echo esc_html( rasb_bike_class_line( $rasb_key ) ); ?></small></span>
									<?php if ( $rasb_from ) : ?>
										<span class="class-card__from">
											<?php
											/* translators: %s: price. */
											echo esc_html( sprintf( __( 'from %s →', 'rasb' ), rasb_price( $rasb_from ) ) );
											?>
										</span>
									<?php endif; ?>
								</span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/cta-band',
			null,
			array(
				'title' => __( 'Not sure which one?', 'rasb' ),
				'text'  => __( 'Tell us your trip on WhatsApp and we will suggest the right bike.', 'rasb' ),
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();
