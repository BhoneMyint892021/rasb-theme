<?php
/**
 * Fallback template: blog index, archives, search, and other post types.
 * Pages use page.php, blog posts single.php.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main section">
	<div class="container container--narrow">
		<?php if ( is_singular() ) : ?>
			<?php while ( have_posts() ) : ?>
				<?php the_post(); ?>
				<article <?php post_class(); ?>>
					<?php rasb_breadcrumbs( array( array( get_the_title(), '' ) ) ); ?>
					<h1 class="page-title"><?php the_title(); ?></h1>
					<?php if ( 'post' === get_post_type() ) : ?>
						<p class="entry-meta"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
					<?php endif; ?>
					<?php if ( has_post_thumbnail() ) : ?>
						<figure class="entry-thumb"><?php the_post_thumbnail( 'large', array( 'loading' => 'eager' ) ); ?></figure>
					<?php endif; ?>
					<div class="prose">
						<?php
						the_content();
						wp_link_pages();
						?>
					</div>
				</article>
			<?php endwhile; ?>
		<?php else : ?>
			<h1 class="page-title">
				<?php
				if ( is_search() ) {
					/* translators: %s: search terms. */
					printf( esc_html__( 'Search: %s', 'rasb' ), esc_html( get_search_query() ) );
				} elseif ( is_archive() ) {
					echo wp_kses_post( get_the_archive_title() );
				} else {
					echo esc_html( single_post_title( '', false ) ?: get_bloginfo( 'name' ) );
				}
				?>
			</h1>

			<?php if ( have_posts() ) : ?>
				<ul class="post-list" role="list">
					<?php while ( have_posts() ) : ?>
						<?php the_post(); ?>
						<li <?php post_class( 'post-list__item' ); ?>>
							<h2 class="post-list__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 30 ) ); ?></p>
						</li>
					<?php endwhile; ?>
				</ul>
				<?php the_posts_pagination(); ?>
			<?php else : ?>
				<p><?php esc_html_e( 'Nothing found.', 'rasb' ); ?></p>
				<?php get_search_form(); ?>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
