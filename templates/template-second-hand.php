<?php
/**
 * Template Name: Second-hand
 * Template Post Type: page
 *
 * Second-hand motorbikes page (/second-hand-motorbikes/, URL kept): dark
 * hero (the "Hero image" field, else the best trimmed touring / big scooter
 * photo on a white card) → "Bikes for sale" ("Bikes for sale change often…"
 * + WhatsApp and email buttons; no bike list) with the dark "Questions?"
 * card on the right → "How buying works" (4 steps) → two paragraphs
 * ("Every bike we sell comes from our own rental fleet…"); the old page
 * text only when "Show old page text" is on, without its lines about
 * ownership transfer, the Land Transport Office or documents
 * (rasb_second_hand_clean()) → orange CTA "Ask about bikes for sale".
 * H1 / lead / eyebrow: "Page header" fields.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$rasb_id     = get_the_ID();
$rasb_header = rasb_page_header( $rasb_id, rasb_template_header_defaults( RASB_SECOND_HAND_TEMPLATE ) );
// Old page text: hidden unless "Show old page text" is on (it made claims
// that are not true); the two paragraphs below are shown instead.
$rasb_content = '';
if ( rasb_field( 'rasb_sale_show_old_text', $rasb_id ) ) {
	$rasb_content = rasb_second_hand_clean( str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) ) );
	$rasb_content = '' !== trim( wp_strip_all_tags( $rasb_content ) ) ? $rasb_content : '';
}
$rasb_message = rasb_whatsapp_greeting() . "\nI’m interested in buying a second-hand motorbike."; // WhatsApp message: the greeting, then English.

// Hero image: the "Hero image" field, else the best (trimmed) photo of the
// touring and big scooter bikes on a white card, like the category hero.
$rasb_hero_img  = rasb_image_id( rasb_field( 'rasb_page_hero_image', $rasb_id ) );
$rasb_by_class  = rasb_get_bikes_by_class();
$rasb_hero_bike = $rasb_hero_img ? 0 : rasb_bikes_hero_photo( array_merge( $rasb_by_class['touring'] ?? array(), $rasb_by_class['big-scooter'] ?? array() ) );
?>
<main id="main" class="site-main">
	<?php
	get_template_part(
		'template-parts/page-hero',
		null,
		array(
			'crumbs'   => rasb_page_crumbs( get_the_ID(), $rasb_header['title'] ), // About › Secondhand motorcycles, like the menu (client, 23 Nov 2026).
			'pill'     => $rasb_header['pill'],
			'title'    => $rasb_header['title'],
			'lead'     => $rasb_header['lead'],
			'chips'    => $rasb_header['chips'],
			'image_id' => $rasb_hero_img ? $rasb_hero_img : $rasb_hero_bike,
			'bike'     => (bool) $rasb_hero_bike,
		)
	);
	?>

	<section class="container sale" aria-labelledby="sale-title">
		<div class="sale__main">
			<p class="eyebrow"><?php esc_html_e( 'Available now', 'rasb' ); ?></p>
			<h2 class="section-title section-title--sm" id="sale-title"><?php esc_html_e( 'Bikes for sale', 'rasb' ); ?></h2>
			<div class="sale-empty">
				<p><?php esc_html_e( 'Bikes for sale change often. Ask us on WhatsApp or by email what’s available now.', 'rasb' ); ?></p>
				<div class="sale-empty__actions">
					<a class="btn btn--primary" href="<?php echo esc_attr( rasb_whatsapp_url( $rasb_message ) ); ?>" target="_blank" rel="noopener">
						<?php echo rasb_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php esc_html_e( 'Ask on WhatsApp', 'rasb' ); ?>
					</a>
					<a class="btn btn--line" href="<?php echo esc_url( 'mailto:' . rasb_email() . '?subject=' . rawurlencode( 'Second-hand motorbike' ) ); ?>">
						<?php echo rasb_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php esc_html_e( 'Ask by email', 'rasb' ); ?>
					</a>
				</div>
			</div>
		</div>

		<aside class="sale__aside">
			<div class="side-card side-card--dark">
				<p class="eyebrow eyebrow--yellow"><?php esc_html_e( 'Questions?', 'rasb' ); ?></p>
				<b class="side-card__title side-card__title--sm"><?php esc_html_e( 'Ask before you buy', 'rasb' ); ?></b>
				<p class="side-card__text"><?php esc_html_e( 'Price, a test ride or renting the bike first: ask us on WhatsApp or call.', 'rasb' ); ?></p>
				<a class="btn btn--primary btn--block" href="<?php echo esc_attr( rasb_whatsapp_url( $rasb_message ) ); ?>" target="_blank" rel="noopener">
					<?php echo rasb_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php esc_html_e( 'Chat on WhatsApp', 'rasb' ); ?>
				</a>
				<a class="btn btn--outline-light btn--block" href="<?php echo esc_url( rasb_phone_link() ); ?>">
					<?php
					echo rasb_call_label(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rasb_call_label().
					?>
				</a>
			</div>
		</aside>
	</section>

	<div class="band-white band-white--top">
		<?php
		get_template_part(
			'template-parts/how-it-works',
			null,
			array(
				'id'      => 'buying',
				'eyebrow' => __( 'Buying a bike', 'rasb' ),
				'title'   => __( 'How buying works', 'rasb' ),
				'text'    => __( 'You buy a bike we know well: every bike for sale comes from our own rental fleet.', 'rasb' ),
				'steps'   => array(
					array( __( 'Ask us what’s available', 'rasb' ), __( 'Message us on WhatsApp or by email: tell us the kind of bike and your budget.', 'rasb' ) ),
					/* translators: %s: opening hours. */
					array( __( 'See the bike at the shop', 'rasb' ), sprintf( __( 'Come to Sukhumvit 26 and look at the bike, open Mon–Sat %s.', 'rasb' ), rasb_contact( 'rasb_hours' ) ) ),
					array( __( 'Test it', 'rasb' ), __( 'Take it for a test ride, or rent it for a few days to be sure it suits you.', 'rasb' ) ),
					array( __( 'Pay and take it home', 'rasb' ), __( 'Agree on the price, pay, and ride it home.', 'rasb' ) ),
				),
			)
		);
		?>
	</div>

	<section class="container page-body page-body--single">
		<article <?php post_class( 'page-body__main' ); ?>>
			<div class="prose">
				<?php if ( '' !== $rasb_content ) : ?>
					<?php echo $rasb_content; // phpcs:ignore WordPress.Security.EscapeOutput -- the_content output. ?>
				<?php else : ?>
					<p><?php esc_html_e( 'Every bike we sell comes from our own rental fleet, so we know its history and how it has been looked after.', 'rasb' ); ?></p>
					<p><?php esc_html_e( 'Bikes for sale change often. Message us on WhatsApp or email us to ask what is available, the price, and when you can see it at our shop on Sukhumvit 26.', 'rasb' ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( '' !== $rasb_content ) : ?>
				<?php rasb_editor_note( $rasb_id ); ?>
			<?php elseif ( current_user_can( 'edit_post', $rasb_id ) ) : ?>
				<p class="editor-note"><?php esc_html_e( 'Old page text hidden ("Show old page text" is off in the "Second-hand page" box).', 'rasb' ); ?> <span><?php esc_html_e( '(only editors see this)', 'rasb' ); ?></span></p>
			<?php endif; ?>
		</article>
	</section>

	<?php
	get_template_part(
		'template-parts/cta-band',
		null,
		array(
			'title'   => __( 'Ask about bikes for sale', 'rasb' ),
			'text'    => __( 'Tell us your budget and the kind of bike you want. We reply on WhatsApp.', 'rasb' ),
			'message' => $rasb_message,
			'button'  => __( 'Ask about bikes for sale', 'rasb' ),
		)
	);
	?>
</main>
<?php
get_footer();
