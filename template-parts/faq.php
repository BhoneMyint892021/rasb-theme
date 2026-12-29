<?php
/**
 * Homepage FAQ (approved design): four questions, "All questions →" to the
 * FAQ page. One column (0.4.0: the shop and its map are their own section,
 * template-parts/visit-map.php).
 *
 * The front page "FAQ" field replaces the questions when filled.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

if ( '' !== trim( rasb_home_field( 'rasb_home_faq', '' ) ) ) {
	$rasb_faq = rasb_home_faq_items();
} else {
	$rasb_faq = array(
		array( __( 'What do I need to rent a motorbike in Bangkok?', 'rasb' ), __( 'A copy of your passport and the deposit (from ฿2,000, more for big bikes). We copy your passport and give it straight back.', 'rasb' ) ),
		array( __( 'Are motorbikes allowed outside of Bangkok?', 'rasb' ), __( 'Yes, on bikes of 250cc and above. Smaller scooters stay in Bangkok.', 'rasb' ) ),
		array( __( 'Do you provide helmets?', 'rasb' ), __( 'Yes, two helmets come free with every bike. Kids’ helmets and raincoats are available on request.', 'rasb' ) ),
		/* translators: %s: "Por Ror Bor" (never translated). */
		array( __( 'Do you provide insurance?', 'rasb' ), sprintf( __( 'Every bike has the standard compulsory motor insurance required by Thai law (%s).', 'rasb' ), rasb_por_ror_bor() ) ),
	);
}
$rasb_faq_url = defined( 'RASB_FAQ_SLUG' ) ? rasb_page_url( RASB_FAQ_SLUG ) : '';
?>
<section class="section faq faq--home" id="faq" aria-labelledby="faq-title">
	<div class="container faq__grid">
		<div class="faq__main">
			<h2 class="section-title section-title--md" id="faq-title"><?php esc_html_e( 'FAQ', 'rasb' ); ?></h2>
			<div class="faq__list">
				<?php foreach ( $rasb_faq as $rasb_item ) : ?>
					<details class="faq-q faq__item">
						<summary><span class="faq-q__text"><?php echo esc_html( array_shift( $rasb_item ) ); ?></span><span class="faq-q__icon" aria-hidden="true"></span></summary>
						<div class="faq-q__answer">
							<?php foreach ( $rasb_item as $rasb_para ) : ?>
								<p><?php echo wp_kses( $rasb_para, array( 'a' => array( 'href' => array() ), 'strong' => array(), 'b' => array(), 'em' => array() ) ); ?></p>
							<?php endforeach; ?>
						</div>
					</details>
				<?php endforeach; ?>
			</div>
			<?php if ( '' !== $rasb_faq_url ) : ?>
				<p class="faq__all"><a class="link-arrow" href="<?php echo esc_url( $rasb_faq_url ); ?>"><?php esc_html_e( 'All questions', 'rasb' ); ?> <?php echo rasb_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></p>
			<?php endif; ?>
		</div>
	</div>
</section>
