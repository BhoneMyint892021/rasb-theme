<?php
/**
 * Blog page (Settings → Reading → Posts page = /blogs/), design blog-page:
 * title block, the newest post as the big dark featured card (page 1),
 * topic chips (JS filter), card grid (4 columns from 1200px, 12 per page,
 * 0.9.18), numbered pagination, CTA band.
 *
 * Title, eyebrow and text can be changed in the Blogs page's "Page header"
 * fields.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();

$rasb_blog   = rasb_blog_page_id();
$rasb_header = array(
	'title' => __( 'The Bangkok rider’s blog', 'rasb' ),
	'pill'  => __( 'Ride guides & news', 'rasb' ),
	/* translators: %s: year. */
	'lead'  => sprintf( __( 'Routes, safety tips and bike advice from a team renting motorbikes in Bangkok since %s.', 'rasb' ), rasb_contact( 'rasb_since' ) ),
);
if ( $rasb_blog ) {
	$rasb_header = rasb_page_header( $rasb_blog, $rasb_header );
}
$rasb_newest = ( is_paged() && empty( $GLOBALS['rasb_blog_page_fallback'] ) ) ? 0 : rasb_newest_post_id(); // As in 0.9.15 (featured card on page 1; also on an old page number that shows page 1).
?>
<main id="main" class="site-main">
	<section class="container blog-head" aria-labelledby="blog-title">
		<?php rasb_breadcrumbs( array( array( $rasb_blog ? get_the_title( $rasb_blog ) : __( 'Blog', 'rasb' ), '' ) ) ); ?>
		<div class="blog-head__row">
			<div>
				<p class="eyebrow"><?php echo esc_html( $rasb_header['pill'] ); ?></p>
				<h1 class="blog-head__title" id="blog-title"><?php echo esc_html( $rasb_header['title'] ); ?></h1>
			</div>
			<?php if ( '' !== $rasb_header['lead'] ) : ?>
				<p class="blog-head__lead"><?php echo esc_html( $rasb_header['lead'] ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( $rasb_newest ) : ?>
		<?php
		$rasb_post = get_post( $rasb_newest );
		$rasb_tkey = rasb_post_topic( $rasb_post ); // 0.9.18: the theme topic, not the category ("Motobike").
		$rasb_line = array_filter( array( '' !== $rasb_tkey ? rasb_blog_topics()[ $rasb_tkey ]['label'] : '', get_the_date( 'j M Y', $rasb_post ), sprintf( /* translators: %d: minutes. */ __( '%d min read', 'rasb' ), rasb_read_minutes( $rasb_post ) ) ) );
		?>
		<section class="container blog-featured-wrap" aria-label="<?php esc_attr_e( 'Latest post', 'rasb' ); ?>">
			<a class="blog-featured" href="<?php echo esc_url( get_permalink( $rasb_post ) ); ?>">
				<span class="blog-featured__media">
					<?php rasb_post_image( $rasb_post, '(min-width: 1200px) 720px, 92vw', true ); ?>
					<span class="blog-featured__tag"><?php esc_html_e( 'Latest post', 'rasb' ); ?></span>
				</span>
				<span class="blog-featured__body">
					<span class="eyebrow eyebrow--yellow"><?php echo esc_html( implode( ' · ', $rasb_line ) ); ?></span>
					<b class="blog-featured__title"><?php echo esc_html( get_the_title( $rasb_post ) ); ?></b>
					<?php $rasb_excerpt = rasb_post_excerpt( $rasb_post, 30 ); ?>
					<?php if ( '' !== $rasb_excerpt ) : ?>
						<span class="blog-featured__text"><?php echo esc_html( $rasb_excerpt ); ?></span>
					<?php endif; ?>
					<span class="btn btn--primary blog-featured__btn"><?php esc_html_e( 'Read the guide →', 'rasb' ); ?></span>
				</span>
			</a>
		</section>
	<?php endif; ?>

	<?php get_template_part( 'template-parts/blog-list', null, array( 'current' => 0 ) ); ?>

	<?php
	$rasb_from = rasb_bikes_from_price( 'day', 'scooter' );
	get_template_part(
		'template-parts/cta-band',
		null,
		array(
			'title' => __( 'Ride it yourself', 'rasb' ),
			'text'  => $rasb_from
				/* translators: %s: day price. */
				? sprintf( __( 'Scooters from %s a day. Pick your bike and book on WhatsApp in two minutes.', 'rasb' ), rasb_price( $rasb_from ) )
				: __( 'Pick your bike and book on WhatsApp in two minutes.', 'rasb' ),
		)
	);
	?>
</main>
<?php
get_footer();
