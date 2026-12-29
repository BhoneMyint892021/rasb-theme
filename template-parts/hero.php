<?php
/**
 * Homepage hero (approved design, board "Home"): dark band with the teal
 * ring, the pill ("#1 motorcycle rental in Bangkok since 2013"), the H1
 * "Bangkok Motorcycle Rental" with its teal second line, the lead, the
 * price line, a rounded photo / video box on the right, and the white
 * booking card under both.
 *
 * The pill and the H1 are lines of the old homepage text, shown here word
 * for word (inc/old-text.php, rasb_old_text_moved()).
 *
 * Media: the front page field "Hero video (MP4)" plays in the box (poster
 * first, main.js attaches it after "load", 900px+ only); else the "Hero
 * image" field; else the theme's shop photo (big bikes in the courtyard).
 * 0.9.36: without a video, on desktop the photo is followed by the 3 old
 * slider photos in a crossfade (rasb_hero_slides(), main.js part 16,
 * added after "load": the first photo stays the LCP).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_since = rasb_contact( 'rasb_since' );

/* translators: %s: year. */
$rasb_pill  = rasb_old_text_moved( 'hero_pill', 'title', sprintf( __( '#1 motorcycle rental in Bangkok since %s', 'rasb' ), $rasb_since ) );
$rasb_field = rasb_home_field( 'rasb_home_hero_title' );
if ( '' !== $rasb_field ) {
	$rasb_title = array_map( 'trim', explode( '|', $rasb_field, 2 ) );
} else {
	$rasb_title = array( rasb_old_text_moved( 'hero_title', 'title', __( 'Bangkok Motorcycle Rental', 'rasb' ) ), __( 'big bikes, scooters & riding lessons', 'rasb' ) );
}

// Media: video field, else image field, else the theme shop photo.
$rasb_front  = (int) get_option( 'page_on_front' );
$rasb_video  = $rasb_front ? rasb_field( 'rasb_home_hero_video', $rasb_front ) : '';
$rasb_video  = is_array( $rasb_video ) ? ( $rasb_video['url'] ?? '' ) : ( is_numeric( $rasb_video ) ? wp_get_attachment_url( (int) $rasb_video ) : (string) $rasb_video );
$rasb_poster = rasb_hero_poster();
$rasb_slides = '' === $rasb_video && function_exists( 'rasb_hero_slides' ) ? rasb_hero_slides() : array();
// 0.9.43 (developer, 2 Dec 2026): the slideshow opens on the first slider
// photo and the courtyard photo comes last. Done here only (no code in the
// page head, unlike 0.9.39). 0.9.44 (client, 2 Dec 2026): phones too.
$rasb_hero_first = $rasb_slides ? $rasb_slides[0] : null;
if ( $rasb_hero_first ) {
	$rasb_slides   = array_slice( $rasb_slides, 1 );
	$rasb_slides[] = array(
		'src'    => $rasb_poster['jpg'],
		'srcset' => $rasb_poster['srcset'],
	);
}

// Prices: lowest real prices, the design values as fallback.
$rasb_from_scooter = rasb_bikes_from_price( 'day', 'scooter' ) ?: 300;
$rasb_from_big     = rasb_bikes_from_price( 'day', 'big-scooter' ) ?: 900;
$rasb_custom       = rasb_home_field( 'rasb_home_hero_text' );
$rasb_fleet        = rasb_fleet_size( rasb_is_thai() ); // Thai: "รถมากกว่า 60 คัน" (no "+").
?>
<section class="hero hero--rasb" aria-labelledby="hero-title">
	<span class="hero__ring" aria-hidden="true"></span>

	<div class="container hero__grid">
		<div class="hero__text">
			<p class="pill pill--solid"><?php echo esc_html( $rasb_pill ); ?></p>

			<h1 class="hero__title" id="hero-title">
				<?php echo esc_html( $rasb_title[0] ); ?>
				<?php if ( ! empty( $rasb_title[1] ) ) : ?>
					<span class="hero__accent"><?php echo esc_html( $rasb_title[1] ); ?></span>
				<?php endif; ?>
			</h1>

			<?php if ( '' !== $rasb_custom ) : ?>
				<p class="hero__lead"><?php echo esc_html( $rasb_custom ); ?></p>
			<?php else : ?>
				<p class="hero__lead">
					<?php
					/* translators: %s: fleet size ("60+"). */
					echo esc_html( sprintf( __( '%s bikes from our shop on Sukhumvit 26. Two helmets and a phone holder come free with every bike.', 'rasb' ), $rasb_fleet ) );
					?>
				</p>
			<?php endif; ?>

			<p class="hero__prices">
				<?php
				// One sentence, the prices as placeholders (never translated).
				printf(
					/* translators: 1: scooter price a day, 2: big scooter price a day. */
					esc_html__( 'Scooters from %1$s / day · big scooters from %2$s / day', 'rasb' ),
					'<b data-no-translation>' . esc_html( rasb_price( $rasb_from_scooter ) ) . '</b>', // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
					'<b data-no-translation>' . esc_html( rasb_price( $rasb_from_big ) ) . '</b>' // phpcs:ignore WordPress.Security.EscapeOutput -- escaped.
				);
				?>
			</p>
		</div>

		<div class="hero__media"<?php echo $rasb_slides ? ' data-hero-slides="' . esc_attr( wp_json_encode( $rasb_slides ) ) . '"' : ''; ?>>
			<?php if ( '' !== $rasb_video ) : ?>
				<video class="hero__video" muted autoplay loop playsinline disablepictureinpicture preload="none" tabindex="-1" aria-hidden="true" poster="<?php echo esc_url( $rasb_poster['jpg'] ); ?>" data-hero-video>
					<source data-src="<?php echo esc_url( $rasb_video ); ?>" type="video/mp4" media="(min-width: 900px)">
				</video>
			<?php else : ?>
				<picture class="hero__pic">
				<?php if ( $rasb_hero_first ) : ?>
					<source srcset="<?php echo esc_attr( '' !== $rasb_hero_first['srcset'] ? $rasb_hero_first['srcset'] : $rasb_hero_first['src'] ); ?>" sizes="(max-width: 899px) 92vw, 600px">
				<?php endif; ?>
				<img class="hero__img" src="<?php echo esc_url( $rasb_poster['jpg'] ); ?>"<?php echo '' !== $rasb_poster['srcset'] ? ' srcset="' . esc_attr( $rasb_poster['srcset'] ) . '" sizes="(max-width: 899px) 92vw, 600px"' : ''; ?> width="1200" height="900" alt="<?php echo esc_attr( $rasb_poster['alt'] ); ?>" fetchpriority="high" decoding="async">
				</picture>
			<?php endif; ?>
		</div>
	</div>

	<div class="container hero__book">
		<?php get_template_part( 'template-parts/booking-bar' ); ?>
	</div>
</section>
