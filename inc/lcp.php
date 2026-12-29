<?php
/**
 * First photo of a page loads first and fast (speed round 2, client 11 Dec
 * 2026, like the MCRB Honda Click fix): the main bike photo on bike pages
 * (/product/…) and the hero bike on Our Scooters.
 * - <link rel="preload" as="image"> in the <head> with the photo's sizes
 *   (WebP, Media Library sizes 300 / 600 / 768 / 1024 / 1200);
 * - the <img> gets srcset + sizes, width / height (no jump), fetchpriority
 *   "high" and is never lazy-loaded.
 * Display only: no photo, page text or setting is changed.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * The main photo of a bike page (same rule as template-parts/board-bike.php):
 * a fleet bike's side photo, else the product image.
 *
 * @param WP_Post|null $post Product.
 * @return string URL ('' = none).
 */
function rasb_bike_main_photo_url( $post ) {
	if ( ! $post ) {
		return '';
	}
	$bikes = function_exists( 'rasb_board_bikes' ) ? rasb_board_bikes() : array();
	$bike  = $bikes[ $post->post_name ] ?? null;
	if ( $bike && ! empty( $bike['photo'] ) ) {
		return content_url( '/uploads/' . $bike['photo'] );
	}
	$thumb = (int) get_post_thumbnail_id( $post );
	if ( $thumb ) {
		return (string) wp_get_attachment_image_url( $thumb, 'large' );
	}
	foreach ( array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $post->ID, '_product_image_gallery', true ) ) ) ) as $id ) {
		return (string) wp_get_attachment_image_url( $id, 'large' );
	}
	return '';
}

/**
 * srcset, sizes, width and height of a Media Library photo given by URL.
 *
 * @param string $url   Photo URL (full size or a size).
 * @param string $sizes The sizes attribute.
 * @return array{srcset:string,sizes:string,width:int,height:int}
 */
function rasb_lcp_attrs( $url, $sizes ) {
	static $cache = array();
	$key = $url . '|' . $sizes;
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$out = array(
		'srcset' => '',
		'sizes'  => '',
		'width'  => 0,
		'height' => 0,
	);
	$id = (int) attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', (string) $url ) );
	if ( $id ) {
		$meta = wp_get_attachment_metadata( $id );
		if ( is_array( $meta ) && ! empty( $meta['width'] ) ) {
			$out['width']  = (int) $meta['width'];
			$out['height'] = (int) $meta['height'];
			$srcset        = wp_get_attachment_image_srcset( $id, 'full', $meta );
			if ( $srcset ) {
				$out['srcset'] = $srcset;
				$out['sizes']  = $sizes;
			}
		}
	}
	$cache[ $key ] = $out;
	return $out;
}

/**
 * The extra <img> attributes (string, escaped).
 *
 * @param string $url   Photo URL.
 * @param string $sizes The sizes attribute.
 * @return string
 */
function rasb_lcp_img_attrs( $url, $sizes ) {
	$a   = rasb_lcp_attrs( $url, $sizes );
	$out = ' fetchpriority="high" loading="eager" decoding="async"';
	if ( $a['width'] ) {
		$out .= ' width="' . (int) $a['width'] . '" height="' . (int) $a['height'] . '"';
	}
	if ( '' !== $a['srcset'] ) {
		$out .= ' srcset="' . esc_attr( $a['srcset'] ) . '" sizes="' . esc_attr( $a['sizes'] ) . '"';
	}
	return $out;
}

/** Sizes of the bike page main photo (phone: full width; desktop: about 560px). */
define( 'RASB_LCP_BIKE_SIZES', '(max-width: 899px) 92vw, 560px' );
/** Sizes of the Our Scooters hero bike. */
define( 'RASB_LCP_FLEET_SIZES', '(max-width: 899px) 92vw, 520px' );

/**
 * The page's first photo: [URL, sizes] or null.
 *
 * @return array{0:string,1:string}|null
 */
function rasb_lcp_photo() {
	if ( is_singular( 'product' ) ) {
		$url = rasb_bike_main_photo_url( get_queried_object() );
		return '' !== $url ? array( $url, RASB_LCP_BIKE_SIZES ) : null;
	}
	$key = function_exists( 'rasb_board_page_key' ) ? rasb_board_page_key() : '';
	if ( 'fleet' === $key ) {
		return array( content_url( '/uploads/2026/12/honda-forza-350-side.webp' ), RASB_LCP_FLEET_SIZES );
	}
	// 0.15.15 (final PageSpeed, 14 Dec 2026: Contact-Us mobile LCP 3.6 s = the top photo, a CSS background found
	// only after the style sheets): the page heroes' background photo is preloaded as is (no srcset: the CSS
	// background uses the full file, a srcset would download a second size).
	$heroes = array(
		'contact' => '/uploads/2022/06/rent-bike.webp',
		'jobs'    => '/uploads/2022/06/rent-bike.webp',
		'about'   => '/uploads/2022/06/banner-bangkok-trafic-jam.webp',
	);
	if ( isset( $heroes[ $key ] ) ) {
		return array( content_url( $heroes[ $key ] ), '' );
	}
	return null;
}

add_action( 'wp_head', 'rasb_lcp_preload', 2 );
/**
 * Preloads the page's first photo (before the style sheets).
 */
function rasb_lcp_preload() {
	$photo = rasb_lcp_photo();
	if ( ! $photo ) {
		return;
	}
	$a = '' !== $photo[1] ? rasb_lcp_attrs( $photo[0], $photo[1] ) : array( 'srcset' => '' );
	printf(
		'<link rel="preload" as="image" href="%1$s"%2$s fetchpriority="high">' . "\n",
		esc_url( $photo[0] ),
		'' !== $a['srcset'] ? ' imagesrcset="' . esc_attr( $a['srcset'] ) . '" imagesizes="' . esc_attr( $a['sizes'] ) . '"' : ''
	);
}
