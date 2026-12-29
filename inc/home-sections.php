<?php
/**
 * Homepage sections (0.4.0): photos from the Media Library (the old
 * homepage photos, found by their upload path, never copied into the
 * theme). The homepage map is the shop's own pin (rasb_map_embed_url(),
 * client 23 Nov 2026: no "Rent a scooter bangkok" search, it shows
 * competitors).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * The homepage photos: key => [where to find it, where it is used].
 * Where: an upload path ("2021/04/scooter1.jpg"); "old:" + the exact file
 * name of a photo of the old homepage (its upload path comes from the old
 * text), or "old:#" + its attachment ID (checked by developer on staging, used
 * only when that ID is one of the old homepage photos); or "find:" + words of the file name / alt text, looked up among
 * the old homepage photos only (never a Media Library search: "holder"
 * matched "placeholder-89.png" there).
 *
 * @return array<string,array{0:string,1:string}>
 */
function rasb_home_photos() {
	return array(
		'group_ride'    => array( '2021/04/20170510_140941-min-1-scaled.jpg', '' ),
		'bmw_gs'        => array( '2021/04/AirBrush_20201110130440.jpg', 'Services: Big Bike Rentals' ),
		'licence'       => array( '2021/05/new-new-14079706_316155618721511_8100602542508738027_n-.png', 'Services: Driving License' ),
		'shop_entrance' => array( '2021/05/21272270_1431625370289737_4343554021119097421_n.jpg', 'About (big photo)' ),
		'pcx_row'       => array( '2021/04/scooter1.jpg', 'Services: Motorcycle Rental · About (small photo)' ),
		'payment'       => array( '2026/11/payment-icons-logo-teal.png', 'Payment Methods' ), // 0.9.36: teal copy (Media 8457), same alt.
		'acc_1'         => array( 'old:b9500509-ebd5-4aca-8c50-4cac38d34441_1.48a230ff6201244d76858bb9489db26a.jpeg', 'Accessories: Motorbike Helmet' ),
		'acc_2'         => array( 'old:#2981', 'Accessories: Motorbike Gloves' ),
		'acc_3'         => array( 'old:1582724921295506889.jpg', 'Accessories: GPS/Cellphone Holder' ),
		'acc_4'         => array( 'old:#3013', 'Accessories: Battery Charger' ),
	);
}

/**
 * Homepage hero slideshow (0.9.36, client 30 Nov 2026): the 3 photos of the
 * old site's homepage slider (Slider Revolution), shown after the hero
 * photo on desktop (main.js part 16). Found by upload path, never by ID;
 * a missing one is skipped. Decorative: no alt (set in main.js).
 *
 * @return array<int,array{src:string,srcset:string}>
 */
function rasb_hero_slides() {
	$slides  = array();
	$uploads = wp_get_upload_dir();
	foreach ( array( '2021/04/AirBrush_20201110130710.jpg', '2021/04/Motorbike-night-5.jpg', '2021/04/scooter1.jpg' ) as $path ) {
		$id = (int) attachment_url_to_postid( trailingslashit( $uploads['baseurl'] ) . $path );
		if ( ! $id || ! wp_attachment_is_image( $id ) ) {
			continue;
		}
		$src = (string) wp_get_attachment_image_url( $id, 'large' );
		if ( '' === $src ) {
			continue;
		}
		$slides[] = array(
			'src'    => $src,
			'srcset' => (string) wp_get_attachment_image_srcset( $id, 'large' ),
		);
	}
	return $slides;
}

/**
 * Attachment ID of a homepage photo, 0 when it is not in the Media Library.
 *
 * @param string $key A key of rasb_home_photos().
 * @return int
 */
function rasb_home_photo_id( $key ) {
	static $ids = array();
	if ( isset( $ids[ $key ] ) ) {
		return $ids[ $key ];
	}
	$photos = rasb_home_photos();
	$path   = $photos[ $key ][0] ?? '';
	$id     = 0;
	if ( 0 === strpos( $path, 'old:' ) ) {
		$id = rasb_home_photo_old( substr( $path, 4 ) );
	} elseif ( 0 === strpos( $path, 'find:' ) ) {
		$id = rasb_home_photo_find( substr( $path, 5 ) );
	} elseif ( '' !== $path ) {
		$uploads = wp_get_upload_dir();
		$id      = (int) attachment_url_to_postid( trailingslashit( $uploads['baseurl'] ) . $path );
	}
	$ids[ $key ] = $id && wp_attachment_is_image( $id ) ? $id : 0;
	return $ids[ $key ];
}

/**
 * The photos of the old homepage (src without size suffix, attachment ID).
 *
 * @return array[]
 */
function rasb_home_old_photos() {
	$old = function_exists( 'rasb_old_text' ) ? rasb_old_text() : array( 'images' => array() );
	return $old['images'];
}

/**
 * A photo of the old homepage by its exact file name (the attachment of
 * its old upload path), or by "#" + attachment ID.
 *
 * @param string $file File name (e.g. "1582724921295506889.jpg") or "#2981".
 * @return int Attachment ID or 0.
 */
function rasb_home_photo_old( $file ) {
	$id = '#' === substr( $file, 0, 1 ) ? (int) substr( $file, 1 ) : 0;
	foreach ( rasb_home_old_photos() as $img ) {
		if ( $id ? (int) $img['id'] === $id : 0 === strcasecmp( wp_basename( (string) $img['src'] ), $file ) ) {
			return (int) $img['id'];
		}
	}
	return 0;
}

/**
 * A photo of the old homepage whose file name or alt text holds one of the
 * words (old homepage photos only).
 *
 * @param string $words Words, separated by "|".
 * @return int Attachment ID or 0.
 */
function rasb_home_photo_find( $words ) {
	foreach ( array_filter( explode( '|', strtolower( $words ) ) ) as $word ) {
		foreach ( rasb_home_old_photos() as $img ) {
			$hay = strtolower( wp_basename( (string) $img['src'] ) . ' ' . $img['alt'] );
			if ( $img['id'] && false !== strpos( $hay, $word ) ) {
				return (int) $img['id'];
			}
		}
	}
	return 0;
}

/**
 * <img> of a homepage photo (responsive sizes and alt text from the Media
 * Library), '' when the photo is missing.
 *
 * @param string $key   A key of rasb_home_photos().
 * @param string $size  Image size.
 * @param array  $attrs Extra attributes (class, sizes…).
 * @return string HTML.
 */
function rasb_home_photo( $key, $size = 'large', $attrs = array() ) {
	$id = rasb_home_photo_id( $key );
	if ( ! $id ) {
		return '';
	}
	return wp_get_attachment_image( $id, $size, false, array_merge( array( 'loading' => 'lazy', 'decoding' => 'async' ), $attrs ) );
}
