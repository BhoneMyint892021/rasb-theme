<?php
/**
 * Real shop photos (Appearance > Customize > "Our shop photos").
 *
 * Four image fields (Shop banner, Gallery 1–3) and the "Find us line". An
 * empty image field uses the theme photo in assets/images/shop/ (each has
 * an 800px copy "-800.jpg" for srcset); an empty "Find us line" hides the
 * line. Used by the "Visit our shop" block (template-parts/visit-our-shop.php:
 * homepage, contact page, Why choose us), the Why choose us hero (banner)
 * and the Automatic scooters category hero (gallery 1 file, when the page
 * has no Hero image).
 *
 * Images: width / height always set, lazy + async decoding below the fold,
 * srcset from the Media Library (image picked in the Customizer) or the
 * 800px copy (theme file). Hero images are never lazy.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * The photos: key => [theme file, width, height, alt, label].
 *
 * @return array<string,array{0:string,1:int,2:int,3:string,4:string}>
 */
function rasb_shop_photos() {
	return array(
		'rasb_shop_banner'    => array( 'shop-courtyard-wide.jpg', 1600, 900, __( 'Motorcycle Rental Bangkok shop courtyard on Soi Atthakrawi 1, with rental scooters parked on both sides', 'rasb' ), __( 'Shop banner', 'rasb' ) ),
		'rasb_shop_gallery_1' => array( 'shop-front-aerox-155.jpg', 1200, 900, __( 'Yamaha Aerox 155 in front of the shop gate and the blue Rent a Scooter sign, 39/4 Soi Atthakrawi 1', 'rasb' ), __( 'Gallery 1 (big photo)', 'rasb' ) ),
		'rasb_shop_gallery_2' => array( 'shop-courtyard-bikes.jpg', 1200, 900, __( 'Rental scooters and a Kawasaki touring bike in the shop’s covered courtyard', 'rasb' ), __( 'Gallery 2', 'rasb' ) ),
		'rasb_shop_gallery_3' => array( 'shop-inside-view.jpg', 1200, 900, __( 'View from inside the shop: rows of rental scooters and the helmet rack', 'rasb' ), __( 'Gallery 3', 'rasb' ) ),
	);
}

/**
 * One shop photo: the Customizer image, else the theme file.
 *
 * @param string $key A key of rasb_shop_photos().
 * @return array{id:int,file:string,url:string,width:int,height:int,alt:string}
 */
function rasb_shop_photo( $key ) {
	$photos = rasb_shop_photos();
	$photo  = $photos[ $key ] ?? reset( $photos );
	$id     = absint( get_theme_mod( $key, 0 ) );
	if ( $id && ! wp_attachment_is_image( $id ) ) {
		$id = 0;
	}
	$file = 'assets/images/shop/' . $photo[0];
	if ( $id ) {
		$src = wp_get_attachment_image_src( $id, 'full' );
		$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		return array(
			'id'     => $id,
			'file'   => '',
			'url'    => $src ? (string) $src[0] : '',
			'width'  => $src ? (int) $src[1] : 0,
			'height' => $src ? (int) $src[2] : 0,
			'alt'    => '' !== $alt ? $alt : $photo[3],
		);
	}
	if ( ! file_exists( RASB_DIR . '/' . $file ) ) {
		// RASB: no shop photos in Git (rule 11). Pick them in the Customizer (Media Library).
		return array(
			'id'     => 0,
			'file'   => '',
			'url'    => '',
			'width'  => 0,
			'height' => 0,
			'alt'    => $photo[3],
		);
	}
	return array(
		'id'     => 0,
		'file'   => $file,
		'url'    => add_query_arg( 'ver', rasb_asset_version( $file ), rasb_asset_url( $file ) ),
		'width'  => $photo[1],
		'height' => $photo[2],
		'alt'    => $photo[3],
	);
}

/**
 * <img> of a shop photo.
 *
 * @param string $key  A key of rasb_shop_photos().
 * @param array  $args {
 *     @type string $sizes    sizes attribute.
 *     @type string $class    Class.
 *     @type bool   $hero     Above the fold: eager + fetchpriority high, never lazy.
 *     @type bool   $decorative Empty alt (the photo repeats a text next to it).
 * }
 * @return string HTML.
 */
function rasb_shop_img( $key, $args = array() ) {
	$args  = wp_parse_args(
		$args,
		array(
			'sizes'      => '100vw',
			'class'      => '',
			'hero'       => false,
			'decorative' => false,
		)
	);
	$photo = rasb_shop_photo( $key );
	$attrs = array(
		'class'    => $args['class'],
		'alt'      => $args['decorative'] ? '' : $photo['alt'],
		'sizes'    => $args['sizes'],
		'decoding' => 'async',
	);
	if ( $args['hero'] ) {
		$attrs['loading']       = 'eager';
		$attrs['fetchpriority'] = 'high';
	} else {
		$attrs['loading'] = 'lazy';
	}
	if ( $photo['id'] ) {
		return wp_get_attachment_image( $photo['id'], 'full', false, $attrs );
	}
	if ( '' === $photo['file'] ) {
		return '';
	}
	return rasb_theme_img( $photo['file'], $photo['width'], $photo['height'], $attrs );
}

/**
 * <img> of a theme photo, with its 800px copy ("-800.jpg") in srcset when
 * there is one.
 *
 * @param string $file   Path inside the theme.
 * @param int    $width  Width of the file.
 * @param int    $height Height of the file.
 * @param array  $attrs  Attributes (alt, sizes, class, loading, decoding…).
 * @return string HTML.
 */
function rasb_theme_img( $file, $width, $height, $attrs ) {
	$url    = add_query_arg( 'ver', rasb_asset_version( $file ), rasb_asset_url( $file ) );
	$small  = preg_replace( '/\.jpg$/', '-800.jpg', $file );
	$srcset = array();
	if ( $small !== $file && is_readable( RASB_DIR . '/' . $small ) ) {
		$srcset[] = add_query_arg( 'ver', rasb_asset_version( $small ), rasb_asset_url( $small ) ) . ' 800w';
	}
	$srcset[] = $url . ' ' . (int) $width . 'w';
	$html     = '<img src="' . esc_url( $url ) . '" srcset="' . esc_attr( implode( ', ', $srcset ) ) . '"';
	$html    .= ' width="' . (int) $width . '" height="' . (int) $height . '"';
	foreach ( $attrs as $name => $value ) {
		if ( '' !== (string) $value || 'alt' === $name ) {
			$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
	}
	return $html . '>';
}

/**
 * "Look for the blue Rent a Scooter sign at the gate." (translatable), or
 * '' when the Customizer field is emptied.
 *
 * @return string
 */
function rasb_find_us_line() {
	$line = trim( (string) get_theme_mod( 'rasb_shop_find_us', 'Look for the blue Rent a Scooter sign at the gate.' ) );
	return '' !== $line ? rasb_t( $line ) : '';
}

add_action( 'customize_register', 'rasb_shop_photos_customize' );
/**
 * Customizer section "Our shop photos".
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function rasb_shop_photos_customize( $wp_customize ) {
	$wp_customize->add_section(
		'rasb_shop_photos',
		array(
			'title'       => __( 'Our shop photos', 'rasb' ),
			'description' => __( 'Real photos of the shop: "Visit our shop" (homepage, contact page, Why choose us), the Why choose us hero (banner). Empty = the theme photo. Use landscape photos (4:3 or 16:9); set the Alternative text in the Media Library.', 'rasb' ),
			'priority'    => 33,
		)
	);
	foreach ( rasb_shop_photos() as $key => $photo ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => 0,
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				$key,
				array(
					'label'       => $photo[4],
					/* translators: %s: theme file name. */
					'description' => sprintf( __( 'Empty = %s', 'rasb' ), $photo[0] ),
					'section'     => 'rasb_shop_photos',
					'mime_type'   => 'image',
				)
			)
		);
	}
	$wp_customize->add_setting(
		'rasb_shop_find_us',
		array(
			'default'           => 'Look for the blue Rent a Scooter sign at the gate.',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'rasb_shop_find_us',
		array(
			'label'       => __( 'Find us line', 'rasb' ),
			'description' => __( 'Shown in "Visit our shop". Empty = hidden.', 'rasb' ),
			'section'     => 'rasb_shop_photos',
			'type'        => 'text',
		)
	);
}
