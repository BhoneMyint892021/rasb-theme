<?php
/**
 * Site footer: the RASB design's photo footer (template-parts/rasb-footer.php,
 * generated from board Home section 16) and the phone board's sticky bar
 * "Book on WhatsApp" + "Call" (under 900px), and wp_footer().
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_bar_bike = ( is_singular( 'page' ) && rasb_is_bike_page() && ! rasb_unavailable_page() ) ? rasb_get_bike() : null; // Not rented any more: the general message.
?>
<?php get_template_part( 'template-parts/rasb-footer' ); // RASB design: board Home, section 16 (photo footer). ?>

<div class="bar" role="region" aria-label="<?php esc_attr_e( 'Quick booking', 'rasb' ); ?>">
	<a class="btn btn-wa" data-rasb-location="sticky_bar" href="<?php echo esc_attr( rasb_whatsapp_url( rasb_bike_whatsapp_message( $rasb_bar_bike ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Book on WhatsApp', 'rasb' ); ?></a>
	<a class="btn" data-rasb-location="sticky_bar" href="<?php echo esc_url( rasb_phone_link() ); ?>" style="background:var(--dark-2);color:var(--white)"><?php esc_html_e( 'Call', 'rasb' ); ?></a>
</div>

<?php wp_footer(); ?>
</body>
</html>
