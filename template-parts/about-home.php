<?php
/**
 * Homepage About (0.4.0, replaces why-us.php): dark band, eyebrow "Who are
 * we", H2 "Why choose us?", the two old story paragraphs on the left, the
 * shop entrance photo with the PCX row photo over its corner on the right,
 * and the four old cards (Modern Fleet, Quality Standard, Safety Is Our #1
 * Priority, Insurance) below. Every word is the old homepage text
 * (inc/old-text.php); the design texts are only a fallback for the cards.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_icons = array(
	'why_1' => '<circle cx="6" cy="17" r="3"/><circle cx="18" cy="17" r="3"/><path d="M9 17h6l-3-7h4M6 17l3-7"/>',
	'why_2' => '<path d="M5 12l4 4L19 6"/>',
	'why_3' => '<path d="M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6z"/>',
	'why_4' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
);
$rasb_fallback = array(
	'why_1' => array( __( 'Modern Fleet', 'rasb' ), __( 'We provide you with the latest models, constantly renewed.', 'rasb' ) ),
	'why_2' => array( __( 'Quality Standard', 'rasb' ), __( 'Every bike is checked before it goes out and when it comes back.', 'rasb' ) ),
	'why_3' => array( __( 'Safety Is Our #1 Priority', 'rasb' ), __( 'Two helmets with every bike, and riding lessons to ride with confidence.', 'rasb' ) ),
	/* translators: %s: "Por Ror Bor" (never translated). */
	'why_4' => array( __( 'Insurance', 'rasb' ), sprintf( __( 'Every bike has the compulsory motor insurance (%s).', 'rasb' ), rasb_por_ror_bor() ) ),
);
$rasb_story = array_filter( array( rasb_old_text_move( 'story_1' ), rasb_old_text_move( 'story_2' ) ) );
$rasb_big   = rasb_home_photo( 'shop_entrance', 'large', array( 'class' => 'about-home__big', 'sizes' => '(max-width: 899px) 92vw, 560px' ) );
$rasb_small = rasb_home_photo( 'pcx_row', 'medium_large', array( 'class' => 'about-home__small', 'sizes' => '(max-width: 899px) 42vw, 260px' ) );
?>
<section class="section section--ink about-home why-us" id="why-us" aria-labelledby="why-us-title">
	<div class="container">
		<div class="about-home__grid<?php echo '' === $rasb_big ? ' about-home__grid--text' : ''; ?>">
			<div class="about-home__text">
				<p class="eyebrow"><?php echo esc_html( rasb_old_text_moved( 'why_eyebrow', 'title', __( 'Who are we', 'rasb' ) ) ); ?></p>
				<h2 class="section-title" id="why-us-title"><?php echo esc_html( rasb_old_text_moved( 'why_title', 'title', __( 'Why choose us?', 'rasb' ) ) ); ?></h2>
				<?php foreach ( $rasb_story as $rasb_para ) : ?>
					<p class="about-home__story"><?php echo wp_kses_post( $rasb_para['title_html'] ); ?></p>
				<?php endforeach; ?>
			</div>
			<?php if ( '' !== $rasb_big ) : ?>
				<div class="about-home__media">
					<?php
					echo $rasb_big; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image().
					echo $rasb_small; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_get_attachment_image().
					?>
				</div>
			<?php endif; ?>
		</div>
		<ul class="why-us__grid" role="list">
			<?php foreach ( $rasb_icons as $rasb_key => $rasb_icon ) : ?>
				<li class="why-card">
					<svg class="why-card__icon" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?php echo $rasb_icon; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?></svg>
					<h3 class="why-card__title"><?php echo esc_html( rasb_old_text_moved( $rasb_key, 'title', $rasb_fallback[ $rasb_key ][0] ) ); ?></h3>
					<p class="why-card__text"><?php echo esc_html( rasb_old_text_moved( $rasb_key, 'text', $rasb_fallback[ $rasb_key ][1] ) ); ?></p>
					<?php $rasb_old = rasb_old_text_move( $rasb_key ); ?>
					<?php if ( $rasb_old && $rasb_old['more'] ) : ?>
						<?php if ( '' !== $rasb_old['more_href'] ) : ?>
							<a class="why-card__more link-arrow link-arrow--light" href="<?php echo esc_url( $rasb_old['more_href'] ); ?>"><?php esc_html_e( 'Learn More', 'rasb' ); ?></a>
						<?php else : ?>
							<span class="why-card__more"><?php esc_html_e( 'Learn More', 'rasb' ); ?></span>
						<?php endif; ?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
