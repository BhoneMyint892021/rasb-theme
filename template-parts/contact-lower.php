<?php
/**
 * Contact page, lower half (approved design contact-lower.html):
 * "Three things to know" cards → white "About our shop" section (the
 * cleaned old page text in the prose style, with its first photo and the
 * "Opening hours" card on the right) → "Common questions" (first 4 answers
 * of the FAQ page + "See all answers") → CTA band.
 *
 * Old E-MAIL / CALL / Click here buttons, forms and maps are removed by
 * inc/content-cleaner.php.
 *
 * @package RASB
 *
 * @var array $args { @type int $post_id Contact page ID. }
 */

defined( 'ABSPATH' ) || exit;

$rasb_id      = (int) $args['post_id'];
$rasb_content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content( null, false, $rasb_id ) ) );
list( $rasb_photo, $rasb_content ) = rasb_html_take_first_image( $rasb_content );
$rasb_has     = '' !== trim( wp_strip_all_tags( $rasb_content, true ) );
$rasb_deposit = rasb_bikes_from_price( 'deposit' );

$rasb_things = array(
	array(
		__( 'Bring your passport — we only take a copy.', 'rasb' ),
		$rasb_deposit
			/* translators: %s: lowest deposit. */
			? sprintf( __( 'Plus the deposit, from %s. You get it back when you bring the bike back.', 'rasb' ), rasb_price( $rasb_deposit ) )
			: __( 'Plus the deposit. You get it back when you bring the bike back.', 'rasb' ),
	),
	array( __( 'Message us first', 'rasb' ), __( 'Tell us the bike and dates on WhatsApp so it is ready when you arrive.', 'rasb' ) ),
	/* translators: %s: opening hours. */
	array( sprintf( __( 'Come Mon–Sat %s', 'rasb' ), rasb_contact( 'rasb_hours' ) ), __( 'Closed on Sunday. Free delivery within 2 km of the shop, for repeat customers.', 'rasb' ) ),
);

// Common questions: the first 4 answers of the FAQ page, else the homepage
// FAQ; near-duplicate questions ("… a motorbike?" / "… in Bangkok?") once.
$rasb_faq = rasb_unique_questions(
	rasb_faq_page_items(),
	static function ( $item ) {
		return $item['q'];
	},
	4
);
$rasb_all = count( rasb_faq_page_items() );
if ( ! $rasb_faq ) {
	$rasb_first_line = static function ( $block ) {
		return $block[0];
	};
	foreach ( rasb_unique_questions( rasb_home_faq_items(), $rasb_first_line, 4 ) as $rasb_block ) {
		$rasb_faq[] = array(
			'q' => array_shift( $rasb_block ),
			'a' => '<p>' . esc_html( implode( ' ', $rasb_block ) ) . '</p>',
		);
	}
}
$rasb_faq_page = rasb_faq_page();
$rasb_faq_url  = $rasb_faq_page ? get_permalink( $rasb_faq_page ) : home_url( '/' . RASB_FAQ_SLUG . '/' );
?>
<section class="container things" aria-labelledby="things-title">
	<div>
		<p class="eyebrow"><?php esc_html_e( 'Before you come', 'rasb' ); ?></p>
		<h2 class="section-title section-title--lg" id="things-title"><?php esc_html_e( 'Three things to know', 'rasb' ); ?></h2>
	</div>
	<ol class="things__grid" role="list">
		<?php foreach ( $rasb_things as $rasb_i => $rasb_thing ) : ?>
			<li class="thing card">
				<span class="thing__num" aria-hidden="true"><?php echo esc_html( $rasb_i + 1 ); ?></span>
				<b class="thing__title"><?php echo esc_html( $rasb_thing[0] ); ?></b>
				<span class="thing__text"><?php echo esc_html( $rasb_thing[1] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ol>
</section>

<section class="band-white" aria-labelledby="shop-about-title">
	<div class="container shop-about">
		<article class="shop-about__main prose">
			<p class="eyebrow"><?php esc_html_e( 'About our shop', 'rasb' ); ?></p>
			<h2 id="shop-about-title"><?php esc_html_e( 'Motorbike rental on Sukhumvit 26', 'rasb' ); ?></h2>
			<?php
			if ( $rasb_has ) {
				echo $rasb_content; // phpcs:ignore WordPress.Security.EscapeOutput -- cleaned the_content.
			}
			rasb_editor_note( $rasb_id );
			?>
		</article>
		<aside class="shop-about__aside">
			<?php if ( '' !== $rasb_photo ) : ?>
				<figure class="shop-about__photo"><?php echo $rasb_photo; // phpcs:ignore WordPress.Security.EscapeOutput -- image from the cleaned content. ?></figure>
			<?php endif; ?>
			<div class="hours-card">
				<b class="hours-card__title"><?php esc_html_e( 'Opening hours', 'rasb' ); ?></b>
				<div class="hours-card__row"><span><?php esc_html_e( 'Monday – Saturday', 'rasb' ); ?></span><b><?php echo esc_html( str_replace( '–', ' – ', rasb_contact( 'rasb_hours' ) ) ); ?></b></div>
				<div class="hours-card__row"><span><?php esc_html_e( 'Sunday', 'rasb' ); ?></span><b><?php esc_html_e( 'Closed', 'rasb' ); ?></b></div>
				<?php if ( '' !== rasb_notice() ) : ?>
					<p class="hours-card__notice"><?php echo esc_html( rasb_notice() ); ?></p>
				<?php endif; ?>
				<div class="hours-card__row"><span><?php esc_html_e( 'WhatsApp night bot', 'rasb' ); ?></span><b><?php $rasb_night = rasb_night_bot_hours(); /* translators: 1: night bot start time, 2: end time (0.9.41, client 2 Dec 2026). */ echo esc_html( sprintf( __( '%1$s–%2$s · Sunday all day', 'rasb' ), $rasb_night['start'], $rasb_night['end'] ) ); ?></b></div>
			</div>
		</aside>
	</div>
</section>

<?php if ( $rasb_faq ) : ?>
	<section class="container common-q" aria-labelledby="common-q-title">
		<div class="common-q__head">
			<p class="eyebrow"><?php esc_html_e( 'Quick answers', 'rasb' ); ?></p>
			<h2 class="section-title section-title--md" id="common-q-title"><?php esc_html_e( 'Common questions', 'rasb' ); ?></h2>
			<a class="common-q__all" href="<?php echo esc_url( $rasb_faq_url ); ?>">
				<?php
				echo esc_html(
					$rasb_all
						/* translators: %d: number of answers. */
						? sprintf( _n( 'See the %d answer →', 'See all %d answers →', $rasb_all, 'rasb' ), $rasb_all )
						: __( 'See all answers →', 'rasb' )
				);
				?>
			</a>
		</div>
		<div class="common-q__list">
			<?php foreach ( $rasb_faq as $rasb_i => $rasb_item ) : ?>
				<details class="faq-q"<?php echo 0 === $rasb_i ? ' open' : ''; ?>>
					<summary><span class="faq-q__text"><?php echo esc_html( $rasb_item['q'] ); ?></span><span class="faq-q__icon" aria-hidden="true"></span></summary>
					<div class="faq-q__answer"><?php echo '' !== $rasb_item['a'] ? $rasb_item['a'] : '<p>' . esc_html__( 'Message us on WhatsApp and we will answer.', 'rasb' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- cleaned content. ?></div>
				</details>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php
get_template_part(
	'template-parts/cta-band',
	null,
	array(
		'title' => __( 'See you at the shop', 'rasb' ),
		'text'  => __( 'Message us your dates and we will have the bike ready.', 'rasb' ),
	)
);
