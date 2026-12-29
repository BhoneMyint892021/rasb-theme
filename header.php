<?php
/**
 * Site header: <head> (with wp_head() for Rank Math), dark top bar
 * (RASB: the old words Bangkok(TH), 10110 · email · WhatsApp, then reviews, hours, EN | TH; scrolls away), then the sticky
 * header: logo, menu and the orange "Book on WhatsApp" button. After 80px
 * of scroll it gets shorter (html.is-scrolled, see main.js); its height is
 * the CSS variable --header-h.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_header_bike = ( is_singular( 'page' ) && rasb_is_bike_page() && ! rasb_unavailable_page() ) ? rasb_get_bike() : null; // Not rented any more: the general message.
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#1E2328">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'rasb' ); ?></a>

<?php get_template_part( 'template-parts/rasb-header' ); // RASB design: board Home, sections 1-2 (top bar + header). ?>
