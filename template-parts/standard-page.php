<?php
/**
 * Standard page (approved design standard-page.html), used by page.php
 * (services, about, FAQ, SEO landing pages) and single.php (blog posts).
 *
 * Dark hero (breadcrumb, eyebrow pill, H1, lead, chips, featured image on
 * the right when set; Why choose us: the shop banner behind it, then
 * "Visit our shop") → the cleaned page text in the styled prose (first
 * paragraph as lead, "Tip:" / "Note:" boxes, h2 / h3, lists, images) with
 * the sticky side cards (Ask us on WhatsApp, Popular bikes) → on About us,
 * its child pages ("More about us") → Our other services → orange CTA band.
 *
 * Eyebrow, lead, chips and H1 can be set in the "Page header" fields.
 * Defaults: eyebrow = parent page (pages) or first category (posts), lead =
 * "Hero text" field, else the first real sentence of the text (never old
 * lines), else none; chips = date (posts).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_id   = get_the_ID();
$rasb_post = 'post' === get_post_type();

// Breadcrumb and defaults.
$rasb_crumbs = array();
$rasb_pill   = '';
$rasb_chips  = array();
if ( $rasb_post ) {
	$rasb_blog = rasb_blog_page_id();
	if ( $rasb_blog ) {
		$rasb_crumbs[] = array( rasb_menu_label( $rasb_blog, get_the_title( $rasb_blog ) ), get_permalink( $rasb_blog ) );
	}
	$rasb_cats = get_the_category();
	$rasb_pill = $rasb_cats ? $rasb_cats[0]->name : '';
	$rasb_chips[] = get_the_date();
} else {
	foreach ( array_reverse( get_post_ancestors( $rasb_id ) ) as $rasb_parent ) {
		$rasb_crumbs[] = array( rasb_menu_label( $rasb_parent, get_the_title( $rasb_parent ) ), get_permalink( $rasb_parent ) );
	}
	$rasb_parents = get_post_ancestors( $rasb_id );
	$rasb_pill    = $rasb_parents ? get_the_title( $rasb_parents[0] ) : '';
}
// Breadcrumb = the menu's labels where the page is in the menu (client, 23 Nov 2026).
$rasb_crumbs[] = array( $rasb_post ? get_the_title() : rasb_menu_label( $rasb_id, get_the_title() ), '' );

$rasb_header = rasb_page_header(
	$rasb_id,
	array(
		'pill'  => $rasb_pill,
		'chips' => $rasb_chips,
	)
);

// Cleaned text (inc/content-cleaner.php), then the hero lead: "Hero text"
// field, else the first real sentence (taken out of the text), else none.
$rasb_content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) );
$rasb_typed_lead = '' !== $rasb_header['lead']; // The "Hero text" field is filled.
list( $rasb_header['lead'], $rasb_content ) = rasb_hero_lead( $rasb_id, $rasb_header['lead'], $rasb_content );
$rasb_content = rasb_lonely_headings_html( $rasb_content ); // Step 5: no old heading alone (inc/lonely-headings.php).
// About us (inc/about.php): its own hero lead while "Hero text" is empty
// (the old first sentence still leaves the text), "Our team" for the old
// team heading, and the "Who we are" card after the first paragraph.
// Driving class page: its own hero lead while "Hero text" is empty (the old
// first sentence still leaves the text, inc/lessons.php).
if ( ! $rasb_post && ! $rasb_typed_lead && function_exists( 'rasb_lesson_lead' ) && RASB_LESSON_SLUG === get_post_field( 'post_name', $rasb_id ) ) {
	$rasb_header['lead'] = rasb_lesson_lead();
}
if ( ! $rasb_post && rasb_is_about_page( $rasb_id ) ) {
	if ( ! $rasb_typed_lead ) {
		$rasb_header['lead'] = rasb_about_lead();
	}
	$rasb_content = rasb_about_insert_who_card( rasb_about_fix_text( $rasb_content ) );
}

// Side card "Popular bikes": the first bike of 3 classes.
$rasb_popular = array();
foreach ( array( 'scooter', 'big-scooter', 'touring', 'city' ) as $rasb_class ) {
	$rasb_list = rasb_get_bikes_by_class()[ $rasb_class ] ?? array();
	if ( $rasb_list && count( $rasb_popular ) < 3 ) {
		$rasb_popular[] = $rasb_list[0];
	}
}

// "Our other services": 4 services, without the current page.
$rasb_here     = untrailingslashit( get_permalink() );
$rasb_services = array_slice(
	array_values(
		array_filter(
			rasb_home_services_list(),
			static function ( $service ) use ( $rasb_here ) {
				return '' === $service['link'] || untrailingslashit( $service['link'] ) !== $rasb_here;
			}
		)
	),
	0,
	4
);
$rasb_from = rasb_bikes_from_price( 'day', 'scooter' );

// Why choose us: the shop banner behind the hero, then "Visit our shop".
$rasb_why = ! $rasb_post && RASB_WHY_SLUG === get_post_field( 'post_name', $rasb_id );

get_template_part(
	'template-parts/page-hero',
	null,
	array(
		'crumbs'     => $rasb_crumbs,
		'pill'       => $rasb_header['pill'],
		'title'      => $rasb_header['title'],
		'lead'       => $rasb_header['lead'],
		'chips'      => $rasb_header['chips'],
		'image_id'   => $rasb_why ? 0 : (int) get_post_thumbnail_id(),
		'background' => $rasb_why ? rasb_shop_img( 'rasb_shop_banner', array( 'hero' => true, 'decorative' => true ) ) : '',
	)
);
if ( $rasb_why ) {
	get_template_part( 'template-parts/visit-our-shop', null, array( 'class' => 'shop-visit--after-hero' ) );
}
// Driving class page: the riding lesson prices near the top (inc/lessons.php).
if ( ! $rasb_post && function_exists( 'rasb_lesson_prices_block' ) && RASB_LESSON_SLUG === get_post_field( 'post_name', $rasb_id ) ) {
	rasb_lesson_prices_block();
}
?>
<section class="container page-body page-body--standard">
	<article <?php post_class( 'page-body__main' ); ?>>
		<div class="prose">
			<?php
			echo $rasb_content; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output.
			wp_link_pages();
			?>
		</div>
		<?php rasb_editor_note( $rasb_id ); ?>
	</article>

	<aside class="page-body__aside">
		<div class="side-card side-card--dark">
			<p class="eyebrow eyebrow--yellow"><?php esc_html_e( 'Questions?', 'rasb' ); ?></p>
			<b class="side-card__title side-card__title--sm"><?php esc_html_e( 'Ask us on WhatsApp', 'rasb' ); ?></b>
			<p class="side-card__text">
				<?php
				/* translators: %s: opening hours. */
				echo esc_html( sprintf( __( 'We answer Mon–Sat %s.', 'rasb' ), rasb_contact( 'rasb_hours' ) ) );
				?>
			</p>
			<a class="btn btn--primary btn--block" href="<?php echo esc_attr( rasb_whatsapp_url( rasb_bike_whatsapp_message() ) ); ?>" target="_blank" rel="noopener">
				<?php echo rasb_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php esc_html_e( 'Chat on WhatsApp', 'rasb' ); ?>
			</a>
			<a class="btn btn--outline-light btn--block" href="<?php echo esc_url( rasb_phone_link() ); ?>">
				<?php
				echo rasb_call_label(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rasb_call_label().
				?>
			</a>
		</div>

		<?php if ( $rasb_popular ) : ?>
			<div class="side-card card">
				<b class="side-card__label"><?php esc_html_e( 'Popular bikes', 'rasb' ); ?></b>
				<ul class="mini-bikes" role="list">
					<?php foreach ( $rasb_popular as $rasb_bike ) : ?>
						<li>
							<a class="mini-bike" href="<?php echo esc_url( $rasb_bike['url'] ); ?>">
								<span class="mini-bike__photo<?php echo $rasb_bike['photo_id'] ? ' has-photo' : ''; ?>">
									<?php
									if ( $rasb_bike['photo_id'] ) {
										// "medium" (never the square-cropped "thumbnail"): the whole bike, contained in the 4:3 box.
										echo wp_get_attachment_image( $rasb_bike['photo_id'], 'medium', false, array( 'alt' => $rasb_bike['name'], 'data-no-translation' => '', 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '84px' ) );
									}
									?>
								</span>
								<span class="mini-bike__text">
									<b data-no-translation><?php echo esc_html( $rasb_bike['name'] ); ?></b>
									<?php if ( $rasb_bike['price_day'] ) : ?>
										<span><?php echo rasb_nt( esc_html( rasb_price( $rasb_bike['price_day'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped. ?> <?php esc_html_e( '/ day', 'rasb' ); ?></span>
									<?php endif; ?>
								</span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
				<a class="side-card__more" href="<?php echo esc_url( rasb_category_page_url( 'all' ) ); ?>"><?php esc_html_e( 'See all bikes →', 'rasb' ); ?></a>
			</div>
		<?php endif; ?>
	</aside>
</section>

<?php
// About us: its child pages ("More about us", inc/about.php).
if ( ! $rasb_post ) {
	rasb_more_about_us( $rasb_id );
}
?>

<?php if ( $rasb_services ) : ?>
	<section class="band-white band-white--top">
		<div class="container other-services">
			<div>
				<p class="eyebrow"><?php esc_html_e( 'More than rentals', 'rasb' ); ?></p>
				<h2 class="section-title section-title--sm"><?php esc_html_e( 'Our other services', 'rasb' ); ?></h2>
			</div>
			<ul class="other-services__grid" role="list">
				<?php foreach ( $rasb_services as $rasb_service ) : ?>
					<?php $rasb_tag = '' !== $rasb_service['link'] ? 'a' : 'div'; ?>
					<li>
						<<?php echo $rasb_tag; // phpcs:ignore WordPress.Security.EscapeOutput -- a or div. ?> class="mini-service"<?php echo 'a' === $rasb_tag ? ' href="' . esc_url( $rasb_service['link'] ) . '"' : ''; ?>>
							<b><?php echo esc_html( $rasb_service['title'] ); ?></b>
							<?php if ( '' !== $rasb_service['text'] ) : ?>
								<span class="mini-service__text"><?php echo esc_html( $rasb_service['text'] ); ?></span>
							<?php endif; ?>
							<?php if ( 'a' === $rasb_tag ) : ?>
								<span class="mini-service__more" aria-hidden="true"><?php esc_html_e( 'Learn more →', 'rasb' ); ?></span>
							<?php endif; ?>
						</<?php echo $rasb_tag; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>

<?php
if ( $rasb_post ) {
	get_template_part( 'template-parts/more-guides' );
}
get_template_part(
	'template-parts/cta-band',
	null,
	array(
		'title' => __( 'Ready to ride Bangkok?', 'rasb' ),
		'text'  => $rasb_from
			/* translators: %s: day price. */
			? sprintf( __( 'Scooters from %s a day. Pick your bike and book on WhatsApp in two minutes.', 'rasb' ), rasb_price( $rasb_from ) )
			: __( 'Pick your bike and book on WhatsApp in two minutes.', 'rasb' ),
	)
);
