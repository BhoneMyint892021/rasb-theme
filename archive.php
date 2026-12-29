<?php
/**
 * Category, tag, date and author archives: the blog card grid (design
 * blog-page) under a title block. category.php uses this file too.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();

$rasb_blog  = rasb_blog_page_id();
$rasb_title = is_category() || is_tag() ? single_term_title( '', false ) : wp_strip_all_tags( get_the_archive_title() );
$rasb_desc  = wp_strip_all_tags( (string) get_the_archive_description() );
$rasb_crumb = array();
if ( $rasb_blog ) {
	$rasb_crumb[] = array( get_the_title( $rasb_blog ), get_permalink( $rasb_blog ) );
}
$rasb_crumb[] = array( $rasb_title, '' );
?>
<main id="main" class="site-main">
	<section class="container blog-head" aria-labelledby="blog-title">
		<?php rasb_breadcrumbs( $rasb_crumb ); ?>
		<div class="blog-head__row">
			<div>
				<p class="eyebrow"><?php echo is_category() ? esc_html__( 'Category', 'rasb' ) : esc_html__( 'Ride guides & news', 'rasb' ); ?></p>
				<h1 class="blog-head__title blog-head__title--sm" id="blog-title"><?php echo esc_html( $rasb_title ); ?></h1>
			</div>
			<?php if ( '' !== trim( $rasb_desc ) ) : ?>
				<p class="blog-head__lead"><?php echo esc_html( $rasb_desc ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<?php get_template_part( 'template-parts/blog-list', null, array( 'current' => is_category() ? get_queried_object_id() : 0 ) ); ?>
</main>
<?php
get_footer();
