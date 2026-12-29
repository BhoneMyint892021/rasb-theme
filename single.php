<?php
/**
 * Single blog posts: the standard page design (dark hero, styled text,
 * side cards, other services, CTA band), see template-parts/standard-page.php.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main">
	<?php
	while ( have_posts() ) {
		the_post();
		get_template_part( 'template-parts/standard-page' );
	}
	?>
</main>
<?php
get_footer();
