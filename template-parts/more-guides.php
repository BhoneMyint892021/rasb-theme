<?php
/**
 * "More guides" at the bottom of a blog post: 3 post cards, same category
 * first, then the newest posts (never the current one).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_guides = rasb_more_guides( get_the_ID() );
if ( ! $rasb_guides ) {
	return;
}
$rasb_blog = rasb_blog_page_id();
?>
<section class="container more-guides" aria-labelledby="more-guides-title">
	<div class="more-guides__head">
		<div>
			<p class="eyebrow"><?php esc_html_e( 'Keep reading', 'rasb' ); ?></p>
			<h2 class="section-title section-title--sm" id="more-guides-title"><?php esc_html_e( 'More guides', 'rasb' ); ?></h2>
		</div>
		<?php if ( $rasb_blog ) : ?>
			<a class="more-guides__all" href="<?php echo esc_url( get_permalink( $rasb_blog ) ); ?>"><?php esc_html_e( 'All posts →', 'rasb' ); ?></a>
		<?php endif; ?>
	</div>
	<ul class="post-grid" role="list">
		<?php
		foreach ( $rasb_guides as $rasb_guide ) {
			get_template_part( 'template-parts/post-card', null, array( 'post' => $rasb_guide ) );
		}
		?>
	</ul>
</section>
