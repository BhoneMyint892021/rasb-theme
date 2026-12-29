<?php
/**
 * Normal pages (services, about, FAQ, SEO landing pages…): the standard
 * page design, see template-parts/standard-page.php. Bike, category and
 * contact pages use their own templates in templates/. Language copies and
 * party pages: template-parts/plain-page.php; /home-ru/: home-ru.php.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main">
	<?php
	// Language copies, party pages and tours pages (client, 11 and 23 Dec 2026, inc/special-pages.php).
	$rasb_group = rasb_special_page_group();
	while ( have_posts() ) {
		the_post();
		if ( 'home-ru' === $rasb_group ) {
			get_template_part( 'template-parts/home-ru' );
		} elseif ( '' !== $rasb_group ) {
			get_template_part( 'template-parts/plain-page' );
		} else {
			get_template_part( 'template-parts/standard-page' );
		}
	}
	?>
</main>
<?php
get_footer();
