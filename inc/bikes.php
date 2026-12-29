<?php
/**
 * Bike data.
 *
 * A bike is a normal WordPress page that uses the "Bike page" template
 * (templates/template-bike.php). Its URL is never touched by the theme:
 * /rent-honda-click-in-bangkok/ stays /rent-honda-click-in-bangkok/.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bike classes: value stored in ACF => label shown on the site (and tab order).
 *
 * @return array<string,string>
 */
function rasb_bike_classes() {
	// RASB: big bikes first (fleet tabs, booking bar, footer), the project rules section 3; the order of the approved design.
	return array(
		'big-scooter' => __( 'Big scooters', 'rasb' ),
		'touring'     => __( 'Touring bikes', 'rasb' ),
		'city'        => __( 'Manual bikes', 'rasb' ), // Class key and URL /city-bikes/ stay "city".
		'scooter'     => __( 'Automatic scooters', 'rasb' ),
	);
}

/**
 * Other labels of a class: 'short' (tabs on phones), 'one' (singular,
 * booking bar and contact form) and 'tag' (card tag).
 *
 * @param string $class Class value.
 * @param string $form  'short', 'one' or 'tag'.
 * @return string
 */
function rasb_bike_class_label( $class, $form ) {
	$labels = array(
		'short' => array(
			'scooter'     => __( 'Scooters', 'rasb' ),
			'city'        => __( 'Manual bikes', 'rasb' ),
			'big-scooter' => __( 'Big scooters', 'rasb' ),
			'touring'     => __( 'Touring', 'rasb' ),
		),
		'one'   => array(
			'scooter'     => __( 'Automatic scooter', 'rasb' ),
			'city'        => __( 'Manual bike', 'rasb' ),
			'big-scooter' => __( 'Big scooter', 'rasb' ),
			'touring'     => __( 'Touring bike', 'rasb' ),
		),
		'tag'   => array(
			'scooter'     => __( 'Scooter', 'rasb' ),
			'city'        => __( 'Manual bike', 'rasb' ),
			'big-scooter' => __( 'Big scooter', 'rasb' ),
			'touring'     => __( 'Touring', 'rasb' ),
		),
	);
	return $labels[ $form ][ $class ] ?? ( rasb_bike_classes()[ $class ] ?? '' );
}

/**
 * Lowest price of a class (or of all bikes), for "from ฿300" texts.
 *
 * @param string $period day|week|month, or deposit.
 * @param string $class  Class value, or '' for all bikes.
 * @return float 0 when unknown.
 */
function rasb_bikes_from_price( $period = 'day', $class = '' ) {
	$min = 0.0;
	foreach ( rasb_get_bikes() as $bike ) {
		$price = 'deposit' === $period ? $bike['deposit'] : $bike[ 'price_' . $period ];
		if ( $price > 0 && ( '' === $class || $class === $bike['class'] ) && ( ! $min || $price < $min ) ) {
			$min = $price;
		}
	}
	return $min;
}

/**
 * ACF field names read by the theme. If your existing ACF fields use
 * other names, change them here (or with the 'rasb_bike_field_names' filter)
 * instead of editing the templates.
 *
 * @return array<string,string>
 */
function rasb_bike_field_names() {
	return apply_filters(
		'rasb_bike_field_names',
		array(
			'name'        => 'bike_name',
			'price_day'   => 'price_day',
			'price_week'  => 'price_week',
			'price_month' => 'price_month',
			'deposit'     => 'deposit',
			'engine_cc'   => 'engine_cc',
			'class'       => 'bike_class',
			'photo'       => 'bike_photo',
			'photo_2'     => 'bike_photo_2',
			'photo_3'     => 'bike_photo_3',
			'photo_4'     => 'bike_photo_4',
			'photo_5'     => 'bike_photo_5',
			'old_photos'  => 'bike_old_photos',
			'specs'       => 'specs',
			'hide_text'   => 'hide_old_text',
			'lead'        => 'bike_lead',
		)
	);
}

/**
 * Is this page a bike page?
 *
 * @param int|WP_Post|null $post Page.
 * @return bool
 */
function rasb_is_bike_page( $post = null ) {
	$post = get_post( $post );
	return $post && 'page' === $post->post_type && RASB_BIKE_TEMPLATE === get_page_template_slug( $post );
}

/**
 * Default "Short intro" (the line under the H1 of a bike page) by page slug,
 * for the bikes of the import list. Used only when the field is empty, and
 * only on the bike page (never as a meta description: Rank Math does SEO).
 *
 * @return array<string,string> slug => intro.
 */
function rasb_bike_intro_defaults() {
	return array(
		'rent-honda-click-in-bangkok'         => __( 'Light, automatic and easy on fuel. The scooter most first-time riders pick for Bangkok traffic.', 'rasb' ),
		'rent-honda-scoopy-in-bangkok'        => __( 'Retro style, low seat and very light. Easy for beginners and short city trips.', 'rasb' ),
		'rent-yamaha-gt-in-bangkok'           => __( 'Sporty and nimble 125 cc automatic. Slips through traffic with ease.', 'rasb' ),
		'rent-honda-zoomer-x-in-bangkok'      => __( 'Chunky tyres and an upright seat. A fun, easy scooter for short hops around town.', 'rasb' ),
		'rent-yamaha-mio-in-bangkok'          => __( 'Small, light and low. Simple to ride and to park anywhere.', 'rasb' ),
		'rent-honda-pcx-125cc-in-bangkok'     => __( 'Comfortable seat, flat footboard and storage under the seat. Relaxed riding in the city.', 'rasb' ),
		'rent-yamaha-tricity-in-bangkok'      => __( 'Two front wheels for extra grip and stability, great on wet roads.', 'rasb' ),
		'rent-honda-pcx-150cc-in-bangkok'     => __( 'A bit more power than the 125, comfortable for two people.', 'rasb' ),
		'rent-yamaha-aerox-in-bangkok'        => __( 'Sporty maxi-scooter with quick pick-up. Fun for confident riders.', 'rasb' ),
		'yamaha-nmax-155'                     => __( 'Comfortable, stable and roomy for two. A great all-round scooter.', 'rasb' ),
		'honda-pcx-160cc'                     => __( 'The newest PCX. Smooth, quiet and comfortable.', 'rasb' ),
		'honda-adv-160cc'                     => __( 'Adventure-style scooter with an adjustable screen. Handles rough roads well.', 'rasb' ),
		'rent-honda-msx-125-in-bangkok'       => __( 'Mini bike with real gears. Fun to ride and easy to park.', 'rasb' ),
		'kawasaki-z-250'                      => __( 'Light naked sport bike: 249cc single-cylinder, 6-speed manual gearbox. For riders who want more fun.', 'rasb' ),
		'yamaha-xmax-300'                     => __( 'Big scooter with lots of comfort and storage. Great for two and for trips out of town.', 'rasb' ),
		'honda-adv-350cc'                     => __( 'Adventure scooter with long suspension. Comfortable on any road.', 'rasb' ),
		'honda-forza-350'                     => __( 'Comfortable touring scooter with an adjustable windscreen. Relaxed for two on longer rides.', 'rasb' ),
		'rent-honda-x-adv-750-in-bangkok'     => __( 'Automatic adventure bike: the power of a big bike without changing gears.', 'rasb' ),
		'yamaha-tmax-560-2'                   => __( 'Premium sport scooter with cruise control and an electric windscreen.', 'rasb' ),
		'rent-kawasaki-versys-650-in-bangkok' => __( 'Upright, comfortable all-rounder, made for long trips across Thailand.', 'rasb' ),
		'rent-bmw-gs-1200-in-bangkok'         => __( 'The classic adventure touring bike. Strong, comfortable and ready for long rides.', 'rasb' ),
		'rent-bmw-gs-1250-in-bangkok'         => __( 'The Adventure version with a larger fuel tank for long range, built for big trips.', 'rasb' ),
	);
}

/**
 * Short intro of a bike page: the "Short intro" field, else the default of
 * its slug (rasb_bike_intro_defaults()), else ''.
 *
 * @param array $bike Bike (rasb_get_bike()).
 * @return string
 */
function rasb_bike_intro( $bike ) {
	if ( '' !== $bike['lead'] ) {
		return $bike['lead'];
	}
	$slug = (string) get_post_field( 'post_name', $bike['id'] );
	return rasb_bike_intro_defaults()[ $slug ] ?? '';
}

/**
 * The bike photo as set on the page: the "Bike photo" field, else the
 * featured image. 0 when none.
 *
 * @param int $id Bike page ID.
 * @return int Attachment ID.
 */
function rasb_bike_source_photo( $id ) {
	$photo = rasb_image_id( rasb_field( rasb_bike_field_names()['photo'], $id ) );
	return $photo ? $photo : (int) get_post_thumbnail_id( $id );
}

/**
 * The trimmed copy of a bike photo (Tools > RASB tools > Trim
 * photos), only while the bike photo is still the image it was made from.
 *
 * @param int $id     Bike page ID.
 * @param int $source Current bike photo.
 * @return int Attachment ID, or 0.
 */
function rasb_bike_trimmed_photo( $id, $source ) {
	$trimmed = rasb_trimmed_copy( $source );
	if ( $trimmed ) {
		return $trimmed;
	}
	// Trims made before Photo 2–5 existed were kept on the bike page.
	$trimmed = (int) get_post_meta( $id, '_rasb_photo_trimmed', true );
	if ( ! $trimmed || (int) get_post_meta( $id, '_rasb_photo_trim_source', true ) !== (int) $source || ! wp_attachment_is_image( $trimmed ) ) {
		return 0;
	}
	return $trimmed;
}

/**
 * The trimmed copy of an image (Trim photos), kept on the original image
 * as _rasb_trimmed_copy. 0 when none.
 *
 * @param int $source Original image ID.
 * @return int
 */
function rasb_trimmed_copy( $source ) {
	$trimmed = $source ? (int) get_post_meta( $source, '_rasb_trimmed_copy', true ) : 0;
	return $trimmed && wp_attachment_is_image( $trimmed ) ? $trimmed : 0;
}

/**
 * The photos of a bike set in the Bike box: Photo (else the featured
 * image), then Photo 2–5. Each with the image to show (its trimmed copy
 * when there is one) and the original.
 *
 * @param int $id Bike page ID.
 * @return array<int,array{id:int,orig:int,field:string}>
 */
function rasb_bike_photos( $id ) {
	$f      = rasb_bike_field_names();
	$labels = array(
		'photo'   => __( 'Photo', 'rasb' ),
		'photo_2' => __( 'Photo 2', 'rasb' ),
		'photo_3' => __( 'Photo 3', 'rasb' ),
		'photo_4' => __( 'Photo 4', 'rasb' ),
		'photo_5' => __( 'Photo 5', 'rasb' ),
	);
	$photos = array();
	foreach ( $labels as $key => $label ) {
		$orig = 'photo' === $key ? rasb_bike_source_photo( $id ) : rasb_image_id( rasb_field( $f[ $key ], $id ) );
		if ( ! $orig ) {
			continue;
		}
		$trimmed  = rasb_bike_trimmed_photo( $id, $orig );
		$photos[] = array(
			'id'    => $trimmed ? $trimmed : $orig,
			'orig'  => $orig,
			'field' => $label,
		);
	}
	return $photos;
}

/**
 * Loads an image with GD, flattened onto white: transparent parts become
 * white, never black. Indexed (palette) PNGs / GIFs are made truecolor
 * first: copying one straight onto a new canvas skips its transparent
 * pixels, and a new GD canvas is black (the Trim photos bug with the
 * transparent XMAX 300 PNG).
 *
 * @param string $file Image file.
 * @return GdImage|resource|null Truecolor image, no transparency.
 */
function rasb_image_load_flat( $file ) {
	if ( ! $file || ! is_readable( $file ) || ! function_exists( 'imagecreatefromstring' ) ) {
		return null;
	}
	$src = @imagecreatefromstring( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	if ( ! $src ) {
		return null;
	}
	if ( ! imageistruecolor( $src ) ) {
		imagepalettetotruecolor( $src ); // The transparent colour becomes real transparency.
	}
	$w    = imagesx( $src );
	$h    = imagesy( $src );
	$flat = imagecreatetruecolor( $w, $h );
	imagefill( $flat, 0, 0, imagecolorallocate( $flat, 255, 255, 255 ) );
	imagealphablending( $flat, true ); // Semi-transparent pixels are mixed with the white.
	imagecopy( $flat, $src, 0, 0, 0, 0, $w, $h );
	imagedestroy( $src );
	return $flat;
}

/**
 * Perceptual hash of an image that ignores the background, so a photo on a
 * black background and its cleaned white copy get (almost) the same hash:
 * the background colour is read from the corners, pixels that differ from
 * it are the bike, the image is cut to the bike, and an 8×8 grid over it
 * gives 64 "bike here" bits + 64 "lighter than average" bits (grayscale
 * average hash of the bike pixels only). Format: "aspect|32 hex". '' when
 * the image cannot be read or no bike is found.
 *
 * @param string $file Image file.
 * @return string
 */
function rasb_image_hash_file( $file ) {
	$src = rasb_image_load_flat( $file );
	if ( ! $src ) {
		return '';
	}
	// Small copy (at most 96 px), transparent parts on white.
	$w     = imagesx( $src );
	$h     = imagesy( $src );
	$scale = min( 1, 96 / max( $w, $h ) );
	$sw    = max( 8, (int) round( $w * $scale ) );
	$sh    = max( 8, (int) round( $h * $scale ) );
	$img   = imagecreatetruecolor( $sw, $sh );
	imagefill( $img, 0, 0, imagecolorallocate( $img, 255, 255, 255 ) );
	imagecopyresampled( $img, $src, 0, 0, 0, 0, $sw, $sh, $w, $h );
	imagedestroy( $src );

	$px = array();
	for ( $y = 0; $y < $sh; $y++ ) {
		for ( $x = 0; $x < $sw; $x++ ) {
			$c              = imagecolorat( $img, $x, $y );
			$px[ $y ][ $x ] = array( ( $c >> 16 ) & 255, ( $c >> 8 ) & 255, $c & 255 );
		}
	}
	imagedestroy( $img );

	// Background: the average of the 4 corner blocks (3×3).
	$bg = array( 0, 0, 0 );
	$n  = 0;
	foreach ( array( array( 0, 0 ), array( $sw - 3, 0 ), array( 0, $sh - 3 ), array( $sw - 3, $sh - 3 ) ) as $corner ) {
		for ( $y = $corner[1]; $y < $corner[1] + 3; $y++ ) {
			for ( $x = $corner[0]; $x < $corner[0] + 3; $x++ ) {
				for ( $i = 0; $i < 3; $i++ ) {
					$bg[ $i ] += $px[ $y ][ $x ][ $i ];
				}
				++$n;
			}
		}
	}
	$bg = array_map(
		static function ( $v ) use ( $n ) {
			return $v / $n;
		},
		$bg
	);

	// Bike pixels and their box. On a light background the white margin is
	// cut exactly like Trim photos does (a pixel is the bike when a channel
	// is under 232), so an original and its trimmed copy give the same box;
	// on a dark background: pixels different from it.
	$light = min( $bg ) >= 200;
	$mask  = array();
	$x1   = $sw;
	$y1   = $sh;
	$x2   = -1;
	$y2   = -1;
	for ( $y = 0; $y < $sh; $y++ ) {
		for ( $x = 0; $x < $sw; $x++ ) {
			$p    = $px[ $y ][ $x ];
			$fg   = $light
				? min( $p[0], $p[1], $p[2] ) < 232
				: max( abs( $p[0] - $bg[0] ), abs( $p[1] - $bg[1] ), abs( $p[2] - $bg[2] ) ) > 12; // Low: a black bike on a black background still counts.
			$mask[ $y ][ $x ] = $fg;
			if ( $fg ) {
				$x1 = min( $x1, $x );
				$y1 = min( $y1, $y );
				$x2 = max( $x2, $x );
				$y2 = max( $y2, $y );
			}
		}
	}
	if ( $x2 < 0 || ( $x2 - $x1 + 1 ) * ( $y2 - $y1 + 1 ) < 0.03 * $sw * $sh ) {
		return '';
	}

	// 8×8 grid over the bike: coverage and grayscale of the bike pixels.
	$bw    = $x2 - $x1 + 1;
	$bh    = $y2 - $y1 + 1;
	$cover = array();
	$lum   = array();
	for ( $cy = 0; $cy < 8; $cy++ ) {
		for ( $cx = 0; $cx < 8; $cx++ ) {
			$ya  = $y1 + (int) floor( $cy * $bh / 8 );
			$yb  = max( $ya + 1, $y1 + (int) floor( ( $cy + 1 ) * $bh / 8 ) );
			$xa  = $x1 + (int) floor( $cx * $bw / 8 );
			$xb  = max( $xa + 1, $x1 + (int) floor( ( $cx + 1 ) * $bw / 8 ) );
			$all = 0;
			$fgn = 0;
			$sum = 0;
			for ( $y = $ya; $y < $yb; $y++ ) {
				for ( $x = $xa; $x < $xb; $x++ ) {
					++$all;
					if ( $mask[ $y ][ $x ] ) {
						++$fgn;
						$p    = $px[ $y ][ $x ];
						$sum += 0.299 * $p[0] + 0.587 * $p[1] + 0.114 * $p[2];
					}
				}
			}
			$cover[] = $all ? $fgn / $all : 0;
			$lum[]   = $fgn ? $sum / $fgn : null;
		}
	}
	$known = array_filter(
		$lum,
		static function ( $v ) {
			return null !== $v;
		}
	);
	$mean  = $known ? array_sum( $known ) / count( $known ) : 0;
	$bits  = '';
	foreach ( $cover as $f ) {
		$bits .= $f >= 0.5 ? '1' : '0';
	}
	foreach ( $lum as $i => $l ) {
		$bits .= ( null !== $l && $cover[ $i ] >= 0.3 && $l > $mean ) ? '1' : '0';
	}
	$hex = '';
	foreach ( str_split( $bits, 4 ) as $nibble ) {
		$hex .= dechex( bindec( $nibble ) );
	}
	return sprintf( '%.2f|%s', $bw / $bh, $hex );
}

/**
 * Hash of an attachment (rasb_image_hash_file() of its medium size), cached
 * in its meta _rasb_ahash.
 *
 * @param int $id Attachment ID.
 * @return string
 */
function rasb_image_hash( $id ) {
	$cached = get_post_meta( $id, '_rasb_ahash', true );
	if ( is_string( $cached ) && 0 === strpos( $cached, 'v3:' ) ) {
		return substr( $cached, 3 );
	}
	$file = get_attached_file( $id );
	$meta = wp_get_attachment_metadata( $id );
	if ( $file && ! empty( $meta['sizes']['medium']['file'] ) && is_readable( dirname( $file ) . '/' . $meta['sizes']['medium']['file'] ) ) {
		$file = dirname( $file ) . '/' . $meta['sizes']['medium']['file'];
	}
	$hash = rasb_image_hash_file( $file );
	update_post_meta( $id, '_rasb_ahash', 'v3:' . $hash );
	return $hash;
}

/**
 * Comparison key of an uploaded image URL, without the domain (old page
 * texts link the live domain, staging has another one) and without the
 * size or "-scaled" suffix: "https://a.com/wp-content/uploads/2021/06/
 * Honda-Click-1-300x144.jpg" → "2021/06/honda-click-1.jpg".
 *
 * @param string $url URL.
 * @return string
 */
function rasb_upload_key( $url ) {
	$path = (string) wp_parse_url( (string) $url, PHP_URL_PATH );
	$pos  = strpos( $path, '/uploads/' );
	$path = false !== $pos ? substr( $path, $pos + 9 ) : ltrim( $path, '/' );
	return strtolower( preg_replace( '/(?:-\d+x\d+|-scaled)(?=\.[a-z0-9]+$)/i', '', $path ) );
}

/**
 * Attachment ID of an uploaded image URL, also when the URL has another
 * domain or is a resized file ("-300x144"). 0 when none.
 *
 * @param string $url URL.
 * @return int
 */
function rasb_attachment_id_from_url( $url ) {
	static $cache = array();
	$key = rasb_upload_key( $url );
	if ( '' === $key ) {
		return 0;
	}
	if ( ! isset( $cache[ $key ] ) ) {
		$id = (int) attachment_url_to_postid( $url );
		if ( ! $id ) {
			global $wpdb;
			$base = preg_replace( '/\.[a-z0-9]+$/i', '', $key );
			$ext  = substr( $key, strlen( $base ) );
			$id   = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND ( meta_value = %s OR meta_value = %s ) LIMIT 1",
					$key,
					$base . '-scaled' . $ext
				)
			);
		}
		$cache[ $key ] = $id;
	}
	return $cache[ $key ];
}

/**
 * Hash of an image that is not in the Media Library but is a file in the
 * uploads folder (an old page text image). Cached for a week. '' when the
 * file is not there.
 *
 * @param string $url URL.
 * @return string
 */
function rasb_image_hash_url( $url ) {
	$path = (string) wp_parse_url( (string) $url, PHP_URL_PATH );
	$pos  = strpos( $path, '/uploads/' );
	if ( false === $pos || ! function_exists( 'wp_get_upload_dir' ) ) {
		return '';
	}
	$file = wp_get_upload_dir()['basedir'] . '/' . rawurldecode( substr( $path, $pos + 9 ) );
	if ( ! is_readable( $file ) ) {
		return '';
	}
	$cache = 'rasb_ahash3_' . md5( $file );
	$hash  = get_transient( $cache );
	if ( false === $hash ) {
		$hash = rasb_image_hash_file( $file );
		set_transient( $cache, $hash, WEEK_IN_SECONDS );
	}
	return (string) $hash;
}

/**
 * Are two image hashes the same picture? Same shape of the bike box (±15%),
 * at most 8 of the 64 "bike here" bits and 21 of all 128 bits different.
 * Tested on the Honda Click photo: resized, trimmed, with a floor shadow =
 * 2–13 bits, on a black background = 20; other scooters: 9–19 "bike here"
 * bits and 25–46 in all.
 *
 * @param string $a Hash.
 * @param string $b Hash.
 * @return bool
 */
function rasb_image_hash_close( $a, $b ) {
	if ( '' === $a || '' === $b ) {
		return false;
	}
	list( $ra, $ha ) = explode( '|', $a );
	list( $rb, $hb ) = explode( '|', $b );
	if ( abs( (float) $ra - (float) $rb ) > 0.15 * max( (float) $ra, (float) $rb ) || strlen( $ha ) !== strlen( $hb ) ) {
		return false;
	}
	$shape = 0;
	$diff  = 0;
	for ( $i = 0, $len = strlen( $ha ); $i < $len; $i++ ) {
		$bits  = substr_count( decbin( hexdec( $ha[ $i ] ) ^ hexdec( $hb[ $i ] ) ), '1' );
		$diff += $bits;
		$shape += $i < $len / 2 ? $bits : 0;
	}
	return $shape <= 8 && $diff <= 21;
}

/**
 * Best bike photo of a list of bikes, for the category hero: a trimmed
 * photo (Trim photos: white background, cut to the bike) first, then the
 * widest one. 0 when no bike has a photo.
 *
 * @param array[] $bikes Bikes.
 * @return int Attachment ID.
 */
function rasb_bikes_hero_photo( $bikes, $class = '' ) {
	// 0.8.8 (developer ticked it): the hero bike of a category page, by bike page
	// slug; else the best photo of the class.
	$pick = array( 'all' => 'honda-forza-350' );
	if ( isset( $pick[ $class ] ) ) {
		foreach ( rasb_get_bikes() as $bike ) {
			if ( $bike['photo_id'] && trim( (string) wp_parse_url( $bike['url'], PHP_URL_PATH ), '/' ) === $pick[ $class ] ) {
				return (int) $bike['photo_id'];
			}
		}
	}
	$best  = 0;
	$score = -1;
	foreach ( $bikes as $bike ) {
		if ( ! $bike['photo_id'] ) {
			continue;
		}
		$meta = wp_get_attachment_metadata( $bike['photo_id'] );
		$s    = ( (int) $bike['photo_id'] !== (int) ( $bike['photo_orig'] ?? 0 ) ? 100000 : 0 ) + (int) ( $meta['width'] ?? 0 );
		if ( $s > $score ) {
			$score = $s;
			$best  = (int) $bike['photo_id'];
		}
	}
	return $best;
}

/**
 * Inline style for the main bike photo: enlarged at most 1.5× (a small old
 * photo gets blurry), but always at least 60% of the box width (a slightly
 * soft bike is better than a tiny one).
 *
 * @param int $id Attachment ID.
 * @return string
 */
function rasb_image_max_style( $id ) {
	$meta = wp_get_attachment_metadata( $id );
	if ( empty( $meta['width'] ) ) {
		return '';
	}
	return sprintf( 'max-width:max(60%%, %dpx)', round( $meta['width'] * 1.5 ) );
}

/**
 * All the data of one bike, cleaned and ready for templates.
 *
 * @param int|WP_Post|null $post Bike page.
 * @return array|null
 */
function rasb_get_bike( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return null;
	}

	$f   = rasb_bike_field_names();
	$id  = $post->ID;
	$get = static function ( $key ) use ( $f, $id ) {
		return rasb_field( $f[ $key ], $id );
	};

	$classes = rasb_bike_classes();
	$class   = $get( 'class' );
	if ( is_array( $class ) ) { // ACF select can return value/label arrays.
		$class = $class['value'] ?? reset( $class );
	}
	$class = sanitize_title( (string) $class );
	if ( ! isset( $classes[ $class ] ) ) {
		$class = 'scooter';
	}

	$name     = trim( (string) $get( 'name' ) );
	$photo_id = rasb_bike_source_photo( $id );
	$trimmed  = $photo_id ? rasb_bike_trimmed_photo( $id, $photo_id ) : 0;

	return array(
		'id'          => $id,
		'name'        => '' !== $name ? $name : get_the_title( $id ),
		'url'         => get_permalink( $id ),
		'price_day'   => rasb_number( $get( 'price_day' ) ),
		'price_week'  => rasb_number( $get( 'price_week' ) ),
		'price_month' => rasb_number( $get( 'price_month' ) ),
		'deposit'     => rasb_number( $get( 'deposit' ) ),
		'engine_cc'   => (int) rasb_number( $get( 'engine_cc' ) ),
		'class'       => $class,
		'class_label' => $classes[ $class ],
		'photo_id'    => $trimmed ? $trimmed : $photo_id, // The trimmed copy when there is one (Tools > RASB tools > Trim photos).
		'photo_orig'  => $photo_id,
		'photos'      => rasb_bike_photos( $id ), // Photo, Photo 2–5.
		'old_photos'  => 'show' === (string) $get( 'old_photos' ), // "Photos from the old page text": Hide unless set to Show.
		'specs'       => rasb_parse_specs( $get( 'specs' ) ),
		'hide_text'   => (bool) $get( 'hide_text' ),
		'lead'        => trim( (string) $get( 'lead' ) ),
	);
}

/**
 * Specs can be a textarea ("Label: value" one per line) or an ACF repeater
 * (rows with two sub fields). Both become a list of [label, value].
 *
 * @param mixed $raw Field value.
 * @return array<int,array{0:string,1:string}>
 */
function rasb_parse_specs( $raw ) {
	$specs = array();

	if ( is_array( $raw ) ) {
		foreach ( $raw as $row ) {
			$row = array_values( (array) $row );
			if ( isset( $row[0] ) && '' !== trim( (string) $row[0] ) ) {
				$specs[] = array( trim( (string) $row[0] ), trim( (string) ( $row[1] ?? '' ) ) );
			}
		}
		return $specs;
	}

	foreach ( rasb_lines( wp_strip_all_tags( (string) $raw ) ) as $line ) {
		$parts   = array_map( 'trim', explode( ':', $line, 2 ) );
		$specs[] = 2 === count( $parts ) ? $parts : array( '', $parts[0] );
	}
	return $specs;
}

/**
 * All published bike pages, sorted by "Order" (page attributes), then day
 * price, then name.
 *
 * @return array[] List of rasb_get_bike() arrays.
 */
function rasb_get_bikes() {
	static $bikes = null;
	if ( null !== $bikes ) {
		return $bikes;
	}

	$posts = get_posts(
		array(
			'post_type'              => 'page',
			'post_status'            => 'publish',
			'posts_per_page'         => 100,
			// RASB: a bike page has the "Bike page" template, or (until step 4
			// gives them that template) the bike fields filled by Tools → RASB
			// tools → Bike data: the old page keeps its look, the homepage
			// fleet already lists it.
			'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'OR',
				array(
					'key'   => '_wp_page_template',
					'value' => RASB_BIKE_TEMPLATE,
				),
				array(
					'key'     => rasb_bike_field_names()['class'],
					'value'   => '',
					'compare' => '!=',
				),
			),
			'orderby'                => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);

	// Not rented any more (electric scooters…): never in a bike list.
	$posts = array_filter(
		$posts,
		static function ( $post ) {
			return ! rasb_unavailable_page( $post );
		}
	);
	$bikes = array_values( array_filter( array_map( 'rasb_get_bike', $posts ) ) );
	$order = wp_list_pluck( $posts, 'menu_order', 'ID' );
	usort(
		$bikes,
		static function ( $a, $b ) use ( $order ) {
			return array( $order[ $a['id'] ] ?? 0, $a['price_day'], $a['name'] )
				<=> array( $order[ $b['id'] ] ?? 0, $b['price_day'], $b['name'] );
		}
	);
	return $bikes;
}

/**
 * Bikes grouped by class, in the tab order of rasb_bike_classes().
 * Empty classes are left out.
 *
 * @return array<string,array[]>
 */
function rasb_get_bikes_by_class() {
	$groups = array_fill_keys( array_keys( rasb_bike_classes() ), array() );
	foreach ( rasb_get_bikes() as $bike ) {
		$groups[ $bike['class'] ][] = $bike;
	}
	return array_filter( $groups );
}

/**
 * The pre-filled WhatsApp text for a bike without dates (cards, mobile bar).
 *
 * @param array|null $bike Bike data or null for a general message.
 * @return string
 */
function rasb_bike_whatsapp_message( $bike = null ) {
	// The greeting says where the customer came from; the rest is always
	// English (the team reads English): plain strings, never __().
	if ( ! $bike ) {
		return rasb_whatsapp_greeting() . "\nI would like to rent a motorbike.";
	}
	return sprintf( "%1\$s\nI would like to rent the %2\$s.\n%3\$s", rasb_whatsapp_greeting(), $bike['name'], $bike['url'] );
}

/**
 * data-* attributes carrying the prices, read by main.js (price switch and
 * booking estimate), plus the saving of the week / month rate in percent
 * compared with paying the day rate (7 and 30 days).
 *
 * @param array $bike Bike data.
 * @return string Escaped attributes.
 */
function rasb_bike_price_attrs( $bike ) {
	$save = array(
		'week'  => rasb_bike_saving( $bike, 'week' ),
		'month' => rasb_bike_saving( $bike, 'month' ),
	);
	return sprintf(
		'data-day="%s" data-week="%s" data-month="%s" data-save-week="%d" data-save-month="%d"',
		esc_attr( $bike['price_day'] ),
		esc_attr( $bike['price_week'] ),
		esc_attr( $bike['price_month'] ),
		$save['week'],
		$save['month']
	);
}

/**
 * Saving of the week / month rate versus the day rate, in whole percent.
 *
 * @param array  $bike   Bike data.
 * @param string $period week|month.
 * @return int 0 when there is no real saving.
 */
function rasb_bike_saving( $bike, $period ) {
	$days  = 'week' === $period ? 7 : 30;
	$price = $bike[ 'price_' . $period ];
	if ( $bike['price_day'] <= 0 || $price <= 0 ) {
		return 0;
	}
	$save = (int) round( ( 1 - $price / ( $bike['price_day'] * $days ) ) * 100 );
	return $save >= 5 ? $save : 0;
}

/**
 * Preferred category page per class (when two pages share a class, this
 * one is linked). RASB's category pages (staging page list, 23 Nov 2026):
 * /automatic-scooter/, /city-bikes/, /motorcycle-rental-in-bangkok/big-scooter/,
 * /touring-bikes/ and Our Motorcycles /motorcycle-rental-in-bangkok/.
 *
 * @return array<string,string> Class => slug.
 */
function rasb_category_slugs() {
	return array(
		'scooter'     => 'automatic-scooter',
		'city'        => 'city-bikes',
		'big-scooter' => RASB_BIG_SCOOTER_SLUG,
		'touring'     => 'touring-bikes', // RASB's "Big Touring Bikes" page (staging page list, 23 Nov 2026).
		'all'         => 'motorcycle-rental-in-bangkok',
	);
}

/**
 * Class shown by a "Bike category" page: the saved "Bikes shown" value
 * (read from the post meta, never ACF's default, which made an empty or
 * previewed big scooter page show the scooters), else the class of its
 * slug (rasb_category_slugs(), touring-bikes = touring), else scooter.
 *
 * @param int $post_id Page ID.
 * @return string A key of rasb_bike_classes(), or "all".
 */
function rasb_category_class( $post_id ) {
	$valid = rasb_bike_classes() + array( 'all' => '', 'electric' => '' ); // electric: the "not available" group page (client, 23 Nov 2026).
	$value = get_post_meta( (int) $post_id, 'rasb_category_class', true );
	$value = is_array( $value ) ? (string) reset( $value ) : (string) $value;
	if ( isset( $valid[ $value ] ) ) {
		return $value;
	}
	$slug  = (string) get_post_field( 'post_name', (int) $post_id );
	$class = array_search( $slug, rasb_category_slugs() + array( 'touring-old' => 'touring-bikes' ), true );
	if ( 'touring-old' === $class ) {
		return 'touring';
	}
	return false !== $class ? $class : 'scooter';
}

/**
 * Saves the class of a "Bike category" page, as ACF saves it (value +
 * field reference), so the field, the template and the links agree.
 *
 * @param int    $post_id Page ID.
 * @param string $class   Class.
 */
function rasb_set_category_class( $post_id, $class ) {
	update_post_meta( (int) $post_id, 'rasb_category_class', $class );
	update_post_meta( (int) $post_id, '_rasb_category_class', 'field_rasb_category_class' );
}

/**
 * URL of the published "Bike category" page of a class (or "all"), found
 * by its template and class field; the slug of rasb_category_slugs() wins.
 * Falls back to the homepage fleet tab (e.g. while the big scooter page is
 * still a draft).
 *
 * @param string $class Class value or 'all'.
 * @return string
 */
function rasb_category_page_url( $class ) {
	static $urls = null;
	if ( null === $urls ) {
		$urls  = array();
		$slugs = rasb_category_slugs();
		$pages = get_pages(
			array(
				'meta_key'   => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value' => RASB_CATEGORY_TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $pages as $page ) {
			$value = rasb_category_class( $page->ID );
			$preferred = isset( $slugs[ $value ] ) && $slugs[ $value ] === $page->post_name;
			if ( $preferred || ! isset( $urls[ $value ] ) ) {
				$urls[ $value ] = get_permalink( $page );
			}
		}
	}
	if ( isset( $urls[ $class ] ) ) {
		return $urls[ $class ];
	}
	return home_url( 'all' === $class ? '/#fleet' : '/#fleet-' . $class );
}

/**
 * "Our Motorcycles": the "all bikes" category page, else the old page
 * /motorcycle-rental-in-bangkok/ (before it is converted), else the
 * homepage fleet.
 *
 * @return string
 */
function rasb_fleet_page_url() {
	$rasb_fleet = function_exists( 'rasb_page_url' ) ? rasb_page_url( RASB_FLEET_SLUG ) : '';
	if ( '' !== $rasb_fleet ) {
		return $rasb_fleet; // RASB: Our Scooters.
	}
	$url = rasb_category_page_url( 'all' );
	if ( false === strpos( $url, '#fleet' ) ) {
		return $url;
	}
	$page = function_exists( 'rasb_page_url' ) ? rasb_page_url( 'motorcycle-rental-in-bangkok' ) : '';
	return '' !== $page ? $page : $url;
}

/**
 * Specs table of a bike: the ACF "Specs" field first, "Engine: 125 cc"
 * when no engine line is given, then the spec lines taken out of the old
 * page text (inc/content-cleaner.php). Same label = shown once.
 *
 * @param array $bike      Bike data.
 * @param array $extracted Spec pairs from the old text.
 * @return array<int,array{0:string,1:string}>
 */
function rasb_bike_specs( $bike, $extracted = array() ) {
	// Known facts per bike page: rows to drop (old text errors) and rows to
	// set. The Kawasaki Z250 SL is a 249cc single-cylinder with 6 gears (the
	// old text said twin-cylinder).
	$fixes = array(
		'kawasaki-z-250' => array(
			'drop' => '/\btwin\b|\bparallel\b/i',
			'set'  => array(
				'engine'  => array( __( 'Engine', 'rasb' ), __( '249 cc, single-cylinder', 'rasb' ) ),
				'gearbox' => array( __( 'Gearbox', 'rasb' ), __( '6-speed manual', 'rasb' ) ),
			),
		),
	);
	$fix = $fixes[ (string) get_post_field( 'post_name', (int) ( $bike['id'] ?? 0 ) ) ] ?? null;
	if ( $fix ) {
		$keep = static function ( $spec ) use ( $fix ) {
			return ! preg_match( $fix['drop'], $spec[0] . ' ' . $spec[1] );
		};
		$bike['specs'] = array_values( array_filter( (array) $bike['specs'], $keep ) );
		$extracted     = array_values( array_filter( (array) $extracted, $keep ) );
	}
	$rows = array();
	foreach ( $bike['specs'] as $spec ) {
		if ( '' !== $spec[0] ) {
			$rows[ rasb_spec_key( $spec[0] ) ] = $spec;
		}
	}
	if ( $bike['engine_cc'] && ! isset( $rows['engine'] ) ) {
		$rows = array( 'engine' => array( __( 'Engine', 'rasb' ), $bike['engine_cc'] . ' cc' ) ) + $rows;
	}
	foreach ( $extracted as $spec ) {
		$key = rasb_spec_key( $spec[0] );
		if ( '' !== $key && ! isset( $rows[ $key ] ) ) {
			$rows[ $key ] = $spec;
		}
	}
	if ( $fix ) {
		foreach ( $fix['set'] as $key => $spec ) {
			$rows[ $key ] = $spec; // Replaces "Engine: 250 cc" etc.
		}
	}
	return array_values( $rows );
}

/**
 * Photos of a bike page: Photo, Photo 2–5 (always, only the same
 * attachment twice is skipped), then the images of the old page text (when
 * "Photos from the old page text" is Show) that are not one of those
 * (same attachment, its trimmed copy, the same file in another size, or the
 * same picture in another file: see rasb_image_hash()). At most 8.
 *
 * @param array $bike   Bike data.
 * @param array $images Images from the old text (id, src, alt).
 * @return array<int,array{id:int,src:string,alt:string}>
 */
function rasb_bike_gallery( $bike, $images = array() ) {
	$key    = 'rasb_upload_key';
	$items  = array();
	$seen   = array();
	$photos = $bike['photos'] ?? ( $bike['photo_id'] ? array( array( 'id' => $bike['photo_id'], 'orig' => $bike['photo_orig'] ?? 0 ) ) : array() );
	foreach ( $photos as $photo ) {
		if ( isset( $seen[ 'id' . $photo['id'] ] ) || isset( $seen[ 'id' . $photo['orig'] ] ) ) {
			continue;
		}
		$items[] = array(
			'id'  => $photo['id'],
			'src' => '',
			'alt' => $bike['name'],
			'box' => true, // Chosen in the Bike box: always shown.
		);
		foreach ( array_unique( array( $photo['id'], $photo['orig'] ) ) as $rasb_seen_id ) {
			if ( $rasb_seen_id ) { // The trimmed copy and its original are one photo.
				$seen[ 'id' . $rasb_seen_id ]                          = true;
				$seen[ $key( wp_get_attachment_url( $rasb_seen_id ) ) ] = true;
			}
		}
	}
	if ( isset( $bike['old_photos'] ) && ! $bike['old_photos'] ) {
		$images = array(); // "Photos from the old page text": Hide.
	}
	foreach ( $images as $image ) {
		$url = $image['id'] ? wp_get_attachment_url( $image['id'] ) : $image['src'];
		if ( ! $url || isset( $seen[ 'id' . $image['id'] ] ) || isset( $seen[ $key( $url ) ] ) ) {
			continue;
		}
		$seen[ 'id' . $image['id'] ] = true;
		$seen[ $key( $url ) ]         = true;
		$items[]                      = array(
			'id'  => (int) $image['id'],
			'src' => $image['id'] ? '' : $image['src'],
			'alt' => '' !== $image['alt'] ? $image['alt'] : $bike['name'],
			'box' => false,
		);
		if ( count( $items ) >= 16 ) {
			break;
		}
	}

	// Photo and Photo 2–5 of the Bike box are always shown (the same angle
	// of the same bike looked like a duplicate and Photo 2 was dropped).
	// Only an image of the old page text that is the same picture as one
	// already kept goes (a black-background original and its white cleaned
	// copy): compared by a hash of the bike only, white margin and
	// background ignored (rasb_image_hash(), cached in the image meta).
	$kept   = array();
	$hashes = array();
	foreach ( $items as $item ) {
		$id   = $item['id'] ? $item['id'] : rasb_attachment_id_from_url( $item['src'] );
		$hash = $id ? rasb_image_hash( $id ) : rasb_image_hash_url( $item['src'] );
		if ( empty( $item['box'] ) ) {
			foreach ( $hashes as $other ) {
				if ( rasb_image_hash_close( $hash, $other ) ) {
					continue 2;
				}
			}
		}
		if ( '' !== $hash ) {
			$hashes[] = $hash;
		}
		$kept[] = $item;
		if ( count( $kept ) >= 8 ) {
			break;
		}
	}
	return $kept;
}

/**
 * Model name for short texts: "Honda Click 125" → "Click",
 * "Honda PCX 160 (keyless)" → "PCX".
 *
 * @param array $bike Bike data.
 * @return string
 */
function rasb_bike_model( $bike ) {
	$name  = trim( preg_replace( '/\(.*?\)/', '', $bike['name'] ) );
	$words = preg_split( '/\s+/', $name );
	array_shift( $words ); // Brand.
	$words = array_filter(
		$words,
		static function ( $word ) {
			return ! preg_match( '/^\d+(cc)?$/i', $word );
		}
	);
	return $words ? implode( ' ', $words ) : $bike['name'];
}

/**
 * Default texts of a category page: H1, eyebrow of the text section, and
 * the intro before the prices.
 *
 * @param string $class Class value or 'all'.
 * @return array{title:string,why:string,intro:string}
 */
function rasb_category_texts( $class ) {
	$texts = array(
		'scooter'     => array( __( 'Automatic scooter rental in Bangkok', 'rasb' ), __( 'Why a scooter', 'rasb' ), __( 'No gears, easy to park and cheap on fuel. The easiest way to ride Bangkok.', 'rasb' ) ),
		'city'        => array( __( 'Manual bikes', 'rasb' ), __( 'Why a manual bike', 'rasb' ), rasb_manual_bikes_lead( false ) ),
		'big-scooter' => array( __( 'Big scooter rental in Bangkok', 'rasb' ), __( 'Why a big scooter', 'rasb' ), __( 'More power and comfort for two, still automatic. Great for rides out of Bangkok.', 'rasb' ) ),
		'touring'     => array( __( 'Touring bike rental in Bangkok', 'rasb' ), __( 'Why a touring bike', 'rasb' ), __( 'Big bikes for long trips across Thailand. Comfortable for two, with room for luggage.', 'rasb' ) ),
		'all'         => array( __( 'Motorbike rental in Bangkok', 'rasb' ), __( 'About our motorbikes', 'rasb' ), __( 'Automatic scooters, manual bikes, big scooters and touring bikes. Rent by the day, week or month.', 'rasb' ) ),
		// Not rented any more (/motorcycle-rental-in-bangkok/electric-scooter/).
		'electric'    => array( __( 'Electric scooters', 'rasb' ), __( 'About our electric scooters', 'rasb' ), __( 'Our electric scooters are not available right now. Our automatic scooters are just as easy to ride in Bangkok.', 'rasb' ) ),
	);
	$text = $texts[ $class ] ?? $texts['all'];
	return array(
		'title' => $text[0],
		'why'   => $text[1],
		'lead'  => $text[2], // Hero text when the page's "Hero text" field is empty.
		// Manual bikes: "city" is still said once on the page (top of the text).
		'note'  => 'city' === $class ? __( 'Great for the city and short trips out of Bangkok (Z250 SL).', 'rasb' ) : '',
	);
}

/**
 * Hero lead of the Manual bikes page (/city-bikes/), with "riding lesson"
 * linked to the driving class page when $html (and the page exists).
 *
 * @param bool $html HTML with the link, else plain text.
 * @return string
 */
function rasb_manual_bikes_lead( $html = true ) {
	/* translators: %s: "riding lesson" (a link to the driving class page). */
	$text   = __( 'Gears and a clutch, for riders who like to shift: the Honda MSX 125 and the Kawasaki Z250 SL. Not sure you can ride a manual? Book a %s first.', 'rasb' );
	$lesson = __( 'riding lesson', 'rasb' );
	if ( ! $html ) {
		return sprintf( $text, $lesson );
	}
	$url = function_exists( 'rasb_page_url' ) ? rasb_page_url( RASB_LESSON_SLUG ) : '';
	return sprintf( esc_html( $text ), '' !== $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $lesson ) . '</a>' : esc_html( $lesson ) );
}

/**
 * Engine sizes of a class from the bikes: [min, max] cc, or [0, 0].
 *
 * @param string $class Class key.
 * @return int[]
 */
function rasb_bike_class_cc( $class ) {
	$ccs = array();
	foreach ( rasb_get_bikes_by_class()[ $class ] ?? array() as $bike ) {
		if ( ! empty( $bike['engine_cc'] ) ) {
			$ccs[] = (int) $bike['engine_cc'];
		}
	}
	return $ccs ? array( min( $ccs ), max( $ccs ) ) : array( 0, 0 );
}

/**
 * The cc part of a class line: "110–160cc" from the bikes of the class,
 * else the default range.
 *
 * @param string $class Class key.
 * @return string
 */
function rasb_bike_class_range( $class ) {
	$defaults = array(
		'scooter'     => array( 110, 160 ),
		'city'        => array( 125, 250 ),
		'big-scooter' => array( 300, 750 ),
		'touring'     => array( 650, 0 ),
	);
	list( $min, $max ) = rasb_bike_class_cc( $class );
	if ( ! $min ) {
		list( $min, $max ) = $defaults[ $class ] ?? array( 0, 0 );
	}
	if ( 'touring' === $class ) {
		return (string) $min; // "650" (cc and up).
	}
	return $min === $max || ! $max ? $min . 'cc' : $min . '–' . $max . 'cc';
}

/**
 * Short line under a class name (tabs, class pills, class cards):
 * "No gears · 110–160cc", "Gears + clutch · 125–250cc", "Automatic ·
 * 300–750cc", "Manual · 650cc and up". The cc range comes from the engine
 * field of the bikes of the class.
 *
 * @param string $class Class key.
 * @return string
 */
function rasb_bike_class_line( $class ) {
	$range = rasb_bike_class_range( $class );
	switch ( $class ) {
		case 'scooter':
			/* translators: %s: engine sizes, e.g. "110–160cc". */
			return sprintf( __( 'No gears · %s', 'rasb' ), $range );
		case 'city':
			/* translators: %s: engine sizes, e.g. "125–250cc". */
			return sprintf( __( 'Gears + clutch · %s', 'rasb' ), $range );
		case 'big-scooter':
			/* translators: %s: engine sizes, e.g. "300–750cc". */
			return sprintf( __( 'Automatic · %s', 'rasb' ), $range );
		case 'touring':
			/* translators: %s: smallest engine size, e.g. "650". */
			return sprintf( __( 'Manual · %scc and up', 'rasb' ), $range );
	}
	return '';
}

/**
 * Texts of one category page: the class texts, the breadcrumb label (the
 * class name, "Motorbikes" for all bikes), and the texts of pages that
 * cover more than their class: /bangkok-big-bike-rentals/, the one big
 * bike and touring page, is "Big bike & touring bike rental in Bangkok" /
 * "Big bikes & touring". The "Page header" H1 field still wins in the hero.
 *
 * @param int    $post_id Page ID.
 * @param string $class   Class of the page (rasb_category_class()).
 * @return array{title:string,why:string,lead:string,crumb:string}
 */
function rasb_category_page_texts( $post_id, $class ) {
	$texts          = rasb_category_texts( $class );
	$labels         = rasb_bike_classes();
	$texts['crumb'] = $labels[ $class ] ?? ( 'electric' === $class ? __( 'Electric scooters', 'rasb' ) : __( 'Our Motorcycles', 'rasb' ) ); // Breadcrumb = the menu's name (client, 23 Nov 2026).
	if ( 'bangkok-big-bike-rentals' === get_post_field( 'post_name', (int) $post_id ) ) {
		$texts['title'] = __( 'Big bike & touring bike rental in Bangkok', 'rasb' );
		$texts['crumb'] = __( 'Big bikes & touring', 'rasb' );
	}
	return $texts;
}

/**
 * The 3 electric scooter pages (kept, not in the fleet; the project rules section
 * 3): slug => model.
 *
 * @return array<string,string>
 */
function rasb_electric_pages() {
	return array(
		'high-performance-electric-scooter' => 'NIU NQi Sport',
		'advanced-electric-scooter'         => 'NIU MQi GT',
		'eco-friendly-scooter'              => 'NIU MQi GT EVO',
	);
}

/**
 * Slugs of the electric scooter pages.
 *
 * @return string[]
 */
function rasb_electric_slugs() {
	return array_keys( rasb_electric_pages() );
}

/**
 * The models of the removed homepage bike list (Bike types, the client's OK 23
 * Nov 2026) and the page that keeps each one's name and tagline (developer, 23
 * Nov 2026). Rule 2 exception: every name and tagline is kept there, or
 * listed in the homepage word check. model name => [page slug, shown?]
 * ("shown" false: the line is only listed).
 *
 * @return array<string,array{0:string,1:bool}>
 */
function rasb_homepage_model_pages() {
	return array(
		'Honda Click'           => array( 'rent-honda-click-in-bangkok', true ),
		'Honda PCX 150'         => array( 'rent-honda-pcx-150-in-bangkok', true ),
		'Honda MSX 125'         => array( 'rent-honda-msx-in-bangkok', true ),
		'Kawasaki ZL 250'       => array( 'rent-kawasaki-zl-in-bangkok', true ), // Old page with the "not available" notice (client, 23 Nov 2026).
		'Kawasaki Versys 650'   => array( 'rent-kawasaki-versys-in-bangkok', true ),
		'BMW GS 1200'           => array( 'rent-bmw-gs-1200-in-bangkok-2', true ),
		'BMW GS 1200 Adventure' => array( 'rent-bmw-gs-1200-adventure-in-bangkok', true ),
		'NIU NQi Sport'         => array( 'high-performance-electric-scooter', true ),
		'NIU MQi GT'            => array( 'advanced-electric-scooter', true ),
		'NIU MQi GT EVO'        => array( 'eco-friendly-scooter', true ),
		'Yamaha TMAX 560'       => array( 'tmax-560', true ),
		'Yamaha XMAX 300'       => array( 'yamaha-xmax-300', true ),
		'Honda Forza 350'       => array( 'honda-forza-350', true ),
	);
}

/**
 * Comparable form of a model name ("Honda  PCX 150cc" = "honda pcx 150").
 *
 * @param string $name Name.
 * @return string
 */
function rasb_model_key( $name ) {
	$name = strtolower( trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', (string) $name ) ) );
	return (string) preg_replace( '/(\d)\s*cc\b/', '$1', $name );
}

/**
 * The page a model of the old homepage list is kept on: [slug, shown], or
 * null when the model is not in rasb_homepage_model_pages().
 *
 * @param string $name Model name as in the old text.
 * @return array{0:string,1:bool}|null
 */
function rasb_homepage_model_page( $name ) {
	foreach ( rasb_homepage_model_pages() as $model => $page ) {
		if ( rasb_model_key( $model ) === rasb_model_key( $name ) ) {
			return $page;
		}
	}
	return null;
}

/**
 * The old homepage tagline of a page ("Best bike for beginners"), word for
 * word from the old homepage text (inc/old-text.php), or ''. Shown as a
 * short line above the intro of the page (step 4 plan, default 4).
 *
 * @param WP_Post|int|null $post Page.
 * @return string
 */
function rasb_homepage_tagline( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || ! function_exists( 'rasb_old_text' ) ) {
		return '';
	}
	$old = rasb_old_text();
	foreach ( $old['bike_types'] as $card ) {
		foreach ( $card['models'] as $model ) {
			$page = rasb_homepage_model_page( $model['name'] );
			if ( $page && $page[1] && $page[0] === $post->post_name && '' !== $model['tagline'] ) {
				return $model['tagline'];
			}
		}
	}
	return '';
}

/**
 * Pages of bikes that are not rented any more but stay published at their
 * URL for SEO, no redirect (the project rules section 3, client 23 Nov 2026):
 * - the 3 electric scooters → link to the Automatic scooters page;
 * - the old bike pages not in the fleet: Yamaha Fino, Yamaha TTX, the old
 *   Yamaha Mio → Automatic scooters page; Kawasaki KSR, Kawasaki ZL 250 →
 *   Manual bikes page.
 * They use the Bike page template in a "not available" mode: a notice at
 * the top with the link, no price cards, no Book box, no similar bikes;
 * they are left out of the fleet, the booking bar and every bike list
 * (rasb_get_bikes()). The link is the category page of the class
 * (rasb_category_page_url()).
 *
 * @return array<string,array{class:string,link_label:string,eyebrow:string}> slug => notice.
 */
function rasb_unavailable_pages() {
	$auto   = array(
		'class'      => 'scooter',
		'link_label' => __( 'See our automatic scooters', 'rasb' ),
		'eyebrow'    => rasb_bike_class_label( 'scooter', 'one' ),
	);
	$manual = array(
		'class'      => 'city',
		'link_label' => __( 'See our manual bikes', 'rasb' ),
		'eyebrow'    => rasb_bike_class_label( 'city', 'one' ),
	);
	$pages = array();
	foreach ( rasb_electric_slugs() as $slug ) {
		$pages[ $slug ] = array_merge( $auto, array( 'eyebrow' => __( 'Electric scooter', 'rasb' ) ) );
	}
	foreach ( rasb_old_bike_pages() as $slug => $class ) {
		$pages[ $slug ] = 'city' === $class ? $manual : $auto;
	}
	return $pages;
}

/**
 * Old bike pages not in the fleet, kept at their URL with the "not
 * available" notice (client, 23 Nov 2026): slug => closest class.
 *
 * @return array<string,string>
 */
function rasb_old_bike_pages() {
	return array(
		'rent-yamaha-fino-in-bangkok'     => 'scooter',
		'rent-yamaha-ttx-in-bangkok'      => 'scooter',
		'rent-yamaha-mio-in-bangkok'      => 'scooter', // The old Mio page; the fleet Mio is /yamaha-mio-125/.
		'rent-kawasaki-ksr-in-bangkok'    => 'city',
		'rent-kawasaki-zl-in-bangkok'     => 'city', // Kawasaki ZL 250 (RASB slug, staging page list 23 Nov 2026).
	);
}

/**
 * "No longer in our fleet: Yamaha Fino · Yamaha TTX · …" under a class's
 * bike grid (Our Motorcycles and the class pages): the old bike pages of
 * that class (rasb_old_bike_pages(), published), each linking to its page
 * (kept, with its notice). client (24 Nov 2026: no orphans; 27 Nov 2026: a
 * small line, no photo cards, only for Fino, KSR, ZL 250, TTX, old Mio).
 *
 * @param string $class Class key.
 */
function rasb_fleet_gone_line( $class ) {
	$gone = array();
	foreach ( rasb_old_bike_pages() as $slug => $gone_class ) {
		$page = $gone_class === $class ? rasb_page_by_slug( $slug ) : null;
		if ( $page && 'publish' === $page->post_status ) {
			$gone[] = $page;
		}
	}
	if ( ! $gone ) {
		return;
	}
	echo '<p class="fleet-gone"><span class="fleet-gone__label">' . esc_html__( 'No longer in our fleet:', 'rasb' ) . '</span>';
	foreach ( $gone as $i => $page ) {
		echo ( $i ? ' · ' : ' ' ) . '<a href="' . esc_url( get_permalink( $page ) ) . '"><span data-no-translation>' . esc_html( rasb_old_bike_name( $page ) ) . '</span>' . ( 'rent-yamaha-mio-in-bangkok' === $page->post_name ? ' ' . esc_html__( '(older model)', 'rasb' ) : '' ) . '</a>'; // The fleet Mio is /yamaha-mio-125/.
	}
	echo '</p>';
}

/**
 * Short name of an old bike page for links ("Yamaha TTX"): the bike name
 * of the page (its H1), else the title without "Rent … in Bangkok".
 *
 * @param WP_Post $post Page.
 * @return string
 */
function rasb_old_bike_name( $post ) {
	$bike = function_exists( 'rasb_get_bike' ) ? rasb_get_bike( $post ) : array();
	$name = is_array( $bike ) ? trim( (string) ( $bike['name'] ?? '' ) ) : '';
	if ( '' === $name ) {
		$name = trim( (string) preg_replace( '/^\s*rent(?:al)?\s+(?:a\s+)?|\s+(?:rental\s+)?in\s+bangkok\s*$/i', '', html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) ) );
	}
	return $name;
}

/**
 * Link of a "not available" notice: the category page of its class.
 *
 * @param array $off Notice (rasb_unavailable_page()).
 * @return string
 */
function rasb_unavailable_link( $off ) {
	return rasb_category_page_url( $off['class'] );
}

/**
 * The "not available" notice of a page (rasb_unavailable_pages()), or null.
 *
 * @param WP_Post|int|null $post Page.
 * @return array{link:string,link_label:string,eyebrow:string}|null
 */
function rasb_unavailable_page( $post = null ) {
	$post  = get_post( $post );
	$pages = rasb_unavailable_pages();
	return ( $post && 'page' === $post->post_type && isset( $pages[ $post->post_name ] ) ) ? $pages[ $post->post_name ] : null;
}

/**
 * Photos of a "not available" bike page (0.9.26, developer: they looked empty):
 * the gallery as it is when it has photos (old text, bike data), else one
 * old photo of that bike from rasb_retired_bike_photo() (hand-picked map
 * first, e.g. Fino → fino-2-1.jpg; else the old page's photo or a Media
 * Library photo of the model, whole bike only, file must exist).
 *
 * @param int|WP_Post $post   Page.
 * @param array       $bike   Bike data.
 * @param array       $photos Gallery photos (rasb_bike_gallery()).
 * @return array Gallery photos.
 */
function rasb_off_page_photos( $post, $bike, $photos ) {
	if ( $photos || ! function_exists( 'rasb_retired_bike_photo' ) ) {
		return $photos;
	}
	$id = (int) rasb_retired_bike_photo( (string) $bike['name'], (string) get_permalink( $post ) );
	return ( $id && wp_attachment_is_image( $id ) ) ? array(
		array(
			'id'  => $id,
			'src' => '',
			'alt' => $bike['name'],
		),
	) : array();
}

/**
 * Side card of a "not available" bike page (in place of the Book box):
 * "Not available right now" + a button to the bikes we rent instead.
 *
 * @param array $off Notice (rasb_unavailable_page()).
 */
function rasb_unavailable_card( $off ) {
	?>
	<div class="side-card side-card--dark bike-off-card">
		<p class="eyebrow eyebrow--yellow"><?php esc_html_e( 'Not available right now', 'rasb' ); ?></p>
		<a class="btn btn--primary btn--block" href="<?php echo esc_url( rasb_unavailable_link( $off ) ); ?>"><?php echo esc_html( $off['link_label'] ); ?> <span aria-hidden="true">→</span></a>
	</div>
	<?php
}

/**
 * The 5 groups of the removed homepage bike list → fleet class (electric:
 * the "not available" group). Their old names are the group headings of
 * Our Motorcycles (developer, 23 Nov 2026).
 *
 * @return array<string,string> old group name => class.
 */
function rasb_homepage_group_classes() {
	return array(
		'Automatic Scooters'      => 'scooter',
		'Manual City Bikes'       => 'city',
		'Big Motor Touring Bikes' => 'touring',
		'Big Scooter'             => 'big-scooter',
		'Electric Scooters'       => 'electric',
	);
}

/**
 * Old homepage group name of each class, word for word from the old
 * homepage text: class => name.
 *
 * @return array<string,string>
 */
function rasb_old_group_names() {
	$names = array();
	if ( ! function_exists( 'rasb_old_text' ) ) {
		return $names;
	}
	$old = rasb_old_text();
	foreach ( $old['bike_types'] as $card ) {
		foreach ( rasb_homepage_group_classes() as $name => $class ) {
			if ( rasb_model_key( $name ) === rasb_model_key( $card['type'] ) ) {
				$names[ $class ] = $card['type'];
			}
		}
	}
	return $names;
}

/**
 * "We offer professional motor rental services with a variety of
 * motorcycles." (old homepage bike list, word for word), or ''.
 *
 * @return string
 */
function rasb_old_fleet_intro() {
	if ( ! function_exists( 'rasb_old_text' ) ) {
		return '';
	}
	$old = rasb_old_text();
	return $old['bike_types'] ? (string) $old['bike_types'][0]['foot'] : '';
}

/**
 * The electric scooter pages that are published: [page, model] list.
 *
 * @return array<int,array{0:WP_Post,1:string}>
 */
function rasb_electric_page_list() {
	$list = array();
	foreach ( rasb_electric_pages() as $slug => $model ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $page instanceof WP_Post && 'publish' === $page->post_status ) {
			$list[] = array( $page, $model );
		}
	}
	return $list;
}
