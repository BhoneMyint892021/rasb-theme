<?php
/**
 * Template Name: Services
 * Template Post Type: page
 *
 * Services page (/motorbike-rental-services/, URL kept): dark hero (H1
 * "Our services", lead = "Hero text" field, else the default line) →
 * service cards (the same services as the homepage: icon, title, text,
 * "from ฿…" for rentals and touring bikes from the bike data, "Learn more →",
 * the same strings as the homepage, "Our other services" and the footer)
 * → How it works → the cleaned old page text under "More about our
 * services" (its first heading dropped when the text starts with one; a
 * heading that names a service gets a "See … →" link) →
 * orange CTA band. H1 / lead / eyebrow: "Page header" fields.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$rasb_id     = get_the_ID();
$rasb_header = rasb_page_header( $rasb_id, rasb_template_header_defaults( RASB_SERVICES_TEMPLATE ) );
$rasb_here     = (string) get_permalink();
$rasb_services = rasb_home_services_list();

// Old page text, cleaned (inc/content-cleaner.php), with "See … →" links.
$rasb_content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) );
$rasb_content = rasb_html_drop_first_heading( $rasb_content ); // Under "More about our services": no second big heading.
$rasb_content = rasb_service_heading_links( $rasb_content, $rasb_services, $rasb_here );
$rasb_from    = rasb_bikes_from_price( 'day', 'scooter' );
?>
<main id="main" class="site-main">
	<?php
	get_template_part(
		'template-parts/page-hero',
		null,
		array(
			'crumbs' => array( array( rasb_menu_label( get_the_ID(), $rasb_header['title'] ), '' ) ), // The menu's label (client, 23 Nov 2026).
			'pill'   => $rasb_header['pill'],
			'title'  => $rasb_header['title'],
			'lead'   => $rasb_header['lead'],
			'chips'  => $rasb_header['chips'],
		)
	);
	?>

	<?php if ( $rasb_services ) : ?>
		<section class="container services-page" aria-label="<?php esc_attr_e( 'Our services', 'rasb' ); ?>">
			<ul class="service-list" role="list">
				<?php foreach ( $rasb_services as $rasb_i => $rasb_service ) : ?>
					<?php
					$rasb_link = untrailingslashit( strtok( $rasb_service['link'], '?#' ) ) === untrailingslashit( $rasb_here ) ? '' : $rasb_service['link'];
					$rasb_from_text = rasb_service_from( $rasb_service['kind'] );
					?>
					<li class="service-box">
						<span class="service-box__icon" aria-hidden="true"><?php echo rasb_icon( rasb_service_icon( $rasb_service['kind'], $rasb_i ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<div class="service-box__body">
							<h2 class="service-box__title"><?php echo esc_html( $rasb_service['title'] ); ?></h2>
							<?php if ( '' !== $rasb_service['text'] ) : ?>
								<p class="service-box__text"><?php echo esc_html( $rasb_service['text'] ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== $rasb_from_text ) : ?>
								<p class="service-box__from"><?php echo esc_html( $rasb_from_text ); ?></p>
							<?php endif; ?>
						</div>
						<?php if ( '' !== $rasb_link ) : ?>
							<a class="btn btn--line btn--sm service-box__btn" href="<?php echo esc_url( $rasb_link ); ?>">
								<?php esc_html_e( 'Learn more →', 'rasb' ); ?>
								<span class="screen-reader-text"><?php echo esc_html( $rasb_service['title'] ); ?></span>
							</a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<div class="band-white band-white--top">
		<?php get_template_part( 'template-parts/how-it-works' ); ?>
	</div>

	<?php if ( '' !== trim( wp_strip_all_tags( $rasb_content ) ) ) : ?>
		<section class="container page-body page-body--single services-more" aria-labelledby="services-more-title">
			<article <?php post_class( 'page-body__main' ); ?>>
				<p class="eyebrow"><?php esc_html_e( 'About our services', 'rasb' ); ?></p>
				<h2 class="section-title section-title--sm" id="services-more-title"><?php esc_html_e( 'More about our services', 'rasb' ); ?></h2>
				<div class="prose">
					<?php echo $rasb_content; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output. ?>
				</div>
				<?php rasb_editor_note( $rasb_id ); ?>
			</article>
		</section>
	<?php endif; ?>

	<?php
	get_template_part(
		'template-parts/cta-band',
		null,
		array(
			'title' => __( 'Ready to ride Bangkok?', 'rasb' ),
			'text'  => $rasb_from
				/* translators: %s: day price. */
				? sprintf( __( 'Scooters from %s a day. Tell us what you need on WhatsApp: bike, lesson, test prep or a bike to buy.', 'rasb' ), rasb_price( $rasb_from ) )
				: __( 'Tell us what you need on WhatsApp: bike, lesson, test prep or a bike to buy.', 'rasb' ),
		)
	);
	?>
</main>
<?php
get_footer();
