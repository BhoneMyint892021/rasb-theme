<?php
/**
 * "Page not found", with links back to the bikes and to WhatsApp.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main section">
	<div class="container container--narrow not-found">
		<p class="eyebrow">404</p>
		<h1 class="page-title"><?php esc_html_e( 'This page took a wrong turn', 'rasb' ); ?></h1>
		<p><?php esc_html_e( 'The page you are looking for does not exist. Our bikes and prices are on the homepage.', 'rasb' ); ?></p>
		<p class="not-found__actions">
			<a class="btn btn--primary" href="<?php echo esc_url( home_url( '/#fleet' ) ); ?>"><?php esc_html_e( 'See bikes & prices', 'rasb' ); ?></a>
			<a class="btn btn--line" href="<?php echo esc_attr( rasb_whatsapp_url( rasb_bike_whatsapp_message() ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ask on WhatsApp', 'rasb' ); ?></a>
		</p>
	</div>
</main>
<?php
get_footer();
