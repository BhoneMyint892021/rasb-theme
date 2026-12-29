<?php
/**
 * Inner pages drawn from the RASB boards (inc/rasb-design.php,
 * rasb_board_page_key()): About, Lessons, FAQ, Policy, Contact, Our Scooters.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main">
	<?php get_template_part( 'template-parts/board-' . rasb_board_page_key() ); ?>
</main>
<?php
get_footer();
