<?php
/**
 * Topic chips (0.9.16, JS filter) + post card grid (4 / 3 / 2 / 1 columns)
 * + numbered pagination, for the
 * main query (blog page, category and archive pages).
 *
 * @package RASB
 *
 * @var array $args { @type int $current Current category ID (0 = all). }
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="container blog-list" aria-label="<?php esc_attr_e( 'Posts', 'rasb' ); ?>">
	<?php rasb_blog_chips( (int) ( $args['current'] ?? 0 ) ); ?>
	<?php if ( have_posts() ) : ?>
		<ul class="post-grid" role="list">
			<?php
			while ( have_posts() ) {
				the_post();
				get_template_part( 'template-parts/post-card', null, array( 'post' => get_post() ) );
			}
			?>
		</ul>
		<?php rasb_pagination(); ?>
	<?php elseif ( ! is_home() || ! rasb_newest_post_id() ) : ?>
		<p class="notice"><?php esc_html_e( 'No posts here yet.', 'rasb' ); ?></p>
	<?php endif; ?>
</section>
