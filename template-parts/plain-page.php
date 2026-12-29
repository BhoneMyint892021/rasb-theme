<?php
/**
 * Plain page layout (client, 11 Dec 2026) for the language copies (-fr / -jp
 * / -ru), the party pages and the tours pages (inc/special-pages.php): breadcrumb, the H1
 * and the old page text, every word kept (the cleaner without the design
 * layouts). No side cards, no "Our other services", no CTA band.
 *
 * Party pages: the party team line at the top (bachelorbangkok.com); the
 * scooter booking buttons, the sticky bar and the night bot are off
 * (body class rasb-party).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_id      = get_the_ID();
$rasb_header  = rasb_page_header( $rasb_id );
$rasb_content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) );
$rasb_content = rasb_plain_videos( $rasb_content ); // Bare YouTube link lines → click-to-play videos (client, 11 Dec 2026).
?>
<section class="plain-page">
	<div class="container">
		<?php rasb_breadcrumbs( array( array( $rasb_header['title'], '' ) ) ); ?>
		<h1 class="plain-page__title"><?php echo esc_html( $rasb_header['title'] ); ?></h1>
		<?php
		if ( 'party' === rasb_special_page_group( $rasb_id ) ) {
			rasb_party_notice();
		}
		?>
		<article <?php post_class( 'plain-page__body' ); ?>>
			<div class="prose">
				<?php
				echo $rasb_content; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output.
				wp_link_pages();
				?>
			</div>
		</article>
	</div>
</section>
