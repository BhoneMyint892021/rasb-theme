<?php
/**
 * /home-ru/: the homepage layout with the old Russian text (inc/home-ru.php).
 * Not translated by TranslatePress (Russian page).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

ob_start();
get_template_part( 'template-parts/home-board' );
$rasb_board = (string) ob_get_clean();
?>
<div class="home-ru" lang="ru" data-no-translation>
	<?php echo rasb_home_ru_html( $rasb_board ); // phpcs:ignore WordPress.Security.EscapeOutput -- theme template + escaped old texts. ?>
</div>
