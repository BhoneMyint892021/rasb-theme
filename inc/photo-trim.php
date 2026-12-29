<?php
/**
 * Trim photos (Tools > RASB tools): crops each bike photo (Photo and
 * Photo 2–5) on a white (or transparent) background to the bike + a 4%
 * margin, so the bike fills the white card box and the bike page gallery.
 *
 * - The crop is saved as a NEW image in the Media Library ("… (trimmed)"),
 *   always a JPEG on white (transparent PNGs are flattened onto white
 *   first); the original is never changed.
 * - The original image remembers its crop (meta _rasb_trimmed_copy; the crop
 *   has _rasb_trim_source = the original). The cards, the bike page gallery
 *   and the category hero show the crop wherever the original is used.
 *   Crops made before Photo 2–5 existed are kept on the bike page
 *   (_rasb_photo_trimmed) and still work.
 * - "Undo" (per photo) stops using it and deletes the trimmed copy.
 * - Photos with a dark or photo background are skipped and listed.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Corner brightness from this = white background (0-255). */
const RASB_TRIM_MIN_CORNER = 235;

/** A pixel with red, green and blue all from this is background. */
const RASB_TRIM_WHITE = 232;

/**
 * Soft shadow under the bike: a neutral light grey pixel (red, green and
 * blue all from this, and at most RASB_TRIM_GREY_SPREAD apart) is
 * background too when the box is found, so a tall / narrow bike (Honda
 * Zoomer-X) fills the card like the others instead of its wide shadow.
 */
const RASB_TRIM_SHADOW = 200;

/** Largest difference between red, green and blue of a "grey" pixel. */
const RASB_TRIM_GREY_SPREAD = 12;

/** Margin around the bike, share of its larger side. */
const RASB_TRIM_MARGIN = 0.04;

/** Trimmed copies: a pixel with red, green and blue all from this becomes pure white. */
const RASB_TRIM_PURE_WHITE = 245;

/**
 * Makes every near-white pixel pure white (255), so no light grey box shows
 * around the bike on the white card.
 *
 * @param GdImage|resource $image Truecolor image.
 */
function rasb_image_whiten( $image ) {
	$w     = imagesx( $image );
	$h     = imagesy( $image );
	$white = imagecolorallocate( $image, 255, 255, 255 );
	for ( $y = 0; $y < $h; $y++ ) {
		for ( $x = 0; $x < $w; $x++ ) {
			$c = imagecolorat( $image, $x, $y );
			if ( 0xFFFFFF !== ( $c & 0xFFFFFF ) && ( ( $c >> 16 ) & 255 ) >= RASB_TRIM_PURE_WHITE && ( ( $c >> 8 ) & 255 ) >= RASB_TRIM_PURE_WHITE && ( $c & 255 ) >= RASB_TRIM_PURE_WHITE ) {
				imagesetpixel( $image, $x, $y, $white );
			}
		}
	}
}

/**
 * Crop box of the bike in an image file: the smallest box around all the
 * pixels that are not white / transparent, + the margin.
 *
 * @param string $file Image file.
 * @return array{status:string,box?:array{x:int,y:int,w:int,h:int},width?:int,height?:int,corner?:int} status: ok, dark, tight, empty, error.
 */
function rasb_photo_trim_box( $file ) {
	$check = rasb_photo_check_file( $file );
	if ( '' !== $check['error'] && null === $check['corner'] ) {
		return array( 'status' => 'error' );
	}
	if ( null === $check['corner'] || $check['corner'] < RASB_TRIM_MIN_CORNER ) {
		return array(
			'status' => 'dark',
			'corner' => (int) $check['corner'],
		);
	}
	$image = rasb_image_load_flat( $file ); // Transparent parts are white.
	if ( ! $image ) {
		return array( 'status' => 'error' );
	}
	$w = imagesx( $image );
	$h = imagesy( $image );

	// Look for the bike on a copy at most 600 px wide (fast), then scale back.
	$scale = min( 1, 600 / max( $w, $h ) );
	$sw    = max( 1, (int) round( $w * $scale ) );
	$sh    = max( 1, (int) round( $h * $scale ) );
	$small = imagecreatetruecolor( $sw, $sh );
	imagecopyresampled( $small, $image, 0, 0, 0, 0, $sw, $sh, $w, $h );
	imagedestroy( $image );

	$is_bike = static function ( $x, $y ) use ( $small ) {
		$c   = imagecolorat( $small, $x, $y );
		$rgb = array( ( $c >> 16 ) & 255, ( $c >> 8 ) & 255, $c & 255 );
		$min = min( $rgb );
		if ( $min >= RASB_TRIM_WHITE ) {
			return false; // White.
		}
		// Light neutral grey: the soft shadow under the bike.
		return ! ( $min >= RASB_TRIM_SHADOW && max( $rgb ) - $min <= RASB_TRIM_GREY_SPREAD );
	};
	$top    = null;
	$bottom = null;
	$left   = null;
	$right  = null;
	for ( $y = 0; $y < $sh && null === $top; $y++ ) {
		for ( $x = 0; $x < $sw; $x++ ) {
			if ( $is_bike( $x, $y ) ) {
				$top = $y;
				break;
			}
		}
	}
	if ( null === $top ) {
		imagedestroy( $small );
		return array( 'status' => 'empty' ); // All white / transparent.
	}
	for ( $y = $sh - 1; $y >= $top && null === $bottom; $y-- ) {
		for ( $x = 0; $x < $sw; $x++ ) {
			if ( $is_bike( $x, $y ) ) {
				$bottom = $y;
				break;
			}
		}
	}
	for ( $x = 0; $x < $sw && null === $left; $x++ ) {
		for ( $y = $top; $y <= $bottom; $y++ ) {
			if ( $is_bike( $x, $y ) ) {
				$left = $x;
				break;
			}
		}
	}
	for ( $x = $sw - 1; $x >= $left && null === $right; $x-- ) {
		for ( $y = $top; $y <= $bottom; $y++ ) {
			if ( $is_bike( $x, $y ) ) {
				$right = $x;
				break;
			}
		}
	}
	imagedestroy( $small );

	// Back to full size (1 small pixel of safety), + the margin.
	$x1     = max( 0, (int) floor( ( $left - 1 ) / $scale ) );
	$y1     = max( 0, (int) floor( ( $top - 1 ) / $scale ) );
	$x2     = min( $w, (int) ceil( ( $right + 2 ) / $scale ) );
	$y2     = min( $h, (int) ceil( ( $bottom + 2 ) / $scale ) );
	$margin = (int) round( max( $x2 - $x1, $y2 - $y1 ) * RASB_TRIM_MARGIN );
	$x1     = max( 0, $x1 - $margin );
	$y1     = max( 0, $y1 - $margin );
	$x2     = min( $w, $x2 + $margin );
	$y2     = min( $h, $y2 + $margin );
	$box    = array(
		'x' => $x1,
		'y' => $y1,
		'w' => $x2 - $x1,
		'h' => $y2 - $y1,
	);
	$status = $box['w'] * $box['h'] >= 0.92 * $w * $h ? 'tight' : 'ok'; // Nothing worth cutting.
	return array(
		'status' => $status,
		'box'    => $box,
		'width'  => $w,
		'height' => $h,
	);
}

/**
 * Writes the cropped copy of an image next to it, always as a JPEG
 * (quality 85) on white: a transparent PNG / GIF / WebP is flattened onto
 * white first, so the copy never gets a black or transparent background,
 * and near-white pixels become pure white (rasb_image_whiten()).
 * Returns the new path ("…-trimmed.jpg").
 *
 * @param string $file Original file.
 * @param array  $box  Crop box.
 * @param string $dest File to write (Refresh: the existing copy), '' = a new "-trimmed.jpg".
 * @return string|null
 */
function rasb_photo_trim_write( $file, $box, $dest = '' ) {
	$image = rasb_image_load_flat( $file );
	if ( ! $image ) {
		return null;
	}
	$crop = imagecreatetruecolor( $box['w'], $box['h'] );
	imagefill( $crop, 0, 0, imagecolorallocate( $crop, 255, 255, 255 ) );
	imagecopy( $crop, $image, 0, 0, $box['x'], $box['y'], $box['w'], $box['h'] );
	imagedestroy( $image );
	rasb_image_whiten( $crop );

	if ( '' !== $dest ) {
		$path = $dest;
	} else {
		$dir  = dirname( $file );
		$info = pathinfo( $file );
		$name = wp_unique_filename( $dir, $info['filename'] . '-trimmed.jpg' );
		$path = $dir . '/' . $name;
	}
	switch ( strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) ) {
		case 'png':
			$ok = imagepng( $crop, $path, 9 );
			break;
		case 'webp':
			$ok = function_exists( 'imagewebp' ) && imagewebp( $crop, $path, 90 );
			break;
		default:
			$ok = imagejpeg( $crop, $path, 85 );
	}
	imagedestroy( $crop );
	return $ok ? $path : null;
}

/**
 * Trims Photo and Photo 2–5 of every bike. Returns one row per photo.
 *
 * @return array<int,array{bike:array,field:string,status:string,source:int,trimmed:int,note:string}>
 */
function rasb_photo_trim_bikes() {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$rows = array();
	foreach ( rasb_get_bikes() as $bike ) {
		$photos = rasb_bike_photos( $bike['id'] );
		if ( ! $photos ) {
			$rows[] = array(
				'bike'    => $bike,
				'field'   => __( 'Photo', 'rasb' ),
				'status'  => 'none',
				'source'  => 0,
				'trimmed' => 0,
				'note'    => '',
			);
			continue;
		}
		foreach ( $photos as $photo ) {
			$rows[] = rasb_photo_trim_one( $bike, $photo['orig'], $photo['field'] );
		}
	}
	return $rows;
}

/**
 * Trims one photo of a bike (see rasb_photo_trim_bikes()).
 *
 * @param array  $bike   Bike.
 * @param int    $source Original image ID.
 * @param string $field  Field label ("Photo 2").
 * @return array{bike:array,field:string,status:string,source:int,trimmed:int,note:string}
 */
function rasb_photo_trim_one( $bike, $source, $field ) {
	$row = array(
		'bike'    => $bike,
		'field'   => $field,
		'status'  => '',
		'source'  => $source,
		'trimmed' => 0,
		'note'    => '',
	);
	$current = rasb_bike_trimmed_photo( $bike['id'], $source );
	if ( $current ) {
		$row['status']  = 'done';
		$row['trimmed'] = $current;
		return $row;
	}
	$file = get_attached_file( $source );
	$trim = $file ? rasb_photo_trim_box( $file ) : array( 'status' => 'error' );
	if ( 'ok' !== $trim['status'] ) {
		$row['status'] = $trim['status'];
		if ( 'dark' === $trim['status'] ) {
			/* translators: %d: corner brightness. */
			$row['note'] = sprintf( __( 'corners %d / 255', 'rasb' ), $trim['corner'] );
		}
		return $row;
	}
	$path = rasb_photo_trim_write( $file, $trim['box'] );
	if ( ! $path ) {
		$row['status'] = 'error';
		return $row;
	}
	$type = wp_check_filetype( $path );
	$id   = wp_insert_attachment(
		array(
			'post_mime_type' => $type['type'],
			/* translators: %s: original image title. */
			'post_title'     => sprintf( __( '%s (trimmed)', 'rasb' ), get_the_title( $source ) ),
			'post_status'    => 'inherit',
		),
		$path,
		$bike['id']
	);
	if ( ! $id || is_wp_error( $id ) ) {
		wp_delete_file( $path );
		$row['status'] = 'error';
		return $row;
	}
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $path ) );
	update_post_meta( $id, '_rasb_trim_source', $source );
	update_post_meta( $id, '_wp_attachment_image_alt', $bike['name'] );
	update_post_meta( $source, '_rasb_trimmed_copy', $id );
	$row['status']  = 'trimmed';
	$row['trimmed'] = $id;
	$row['note']    = sprintf( '%d × %d → %d × %d', $trim['width'], $trim['height'], $trim['box']['w'], $trim['box']['h'] );
	return $row;
}

/**
 * "Refresh trimmed copies": every trimmed copy made by Trim photos is
 * cropped again from its original with the current rules (soft shadow =
 * background) and made pure white, saved over the same file (same format),
 * with its sizes made again; when the original cannot be read, the copy is
 * only made pure white again. For copies made before these rules.
 *
 * @return array<int,array{id:int,title:string,status:string}>
 */
function rasb_photo_trim_refresh() {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$rows = array();
	$ids  = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => '_rasb_trim_source', // phpcs:ignore WordPress.DB.SlowDBQuery -- admin button, a few images.
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);
	foreach ( $ids as $id ) {
		$file  = get_attached_file( $id );
		$row   = array(
			'id'     => (int) $id,
			'title'  => get_the_title( $id ),
			'status' => 'error',
		);
		// Crop again from the original with the current rules (the soft
		// shadow under the bike no longer widens the box), same file.
		$source = (int) get_post_meta( $id, '_rasb_trim_source', true );
		$orig   = $source ? get_attached_file( $source ) : '';
		$trim   = ( $file && $orig && is_readable( $orig ) ) ? rasb_photo_trim_box( $orig ) : array( 'status' => 'error' );
		if ( in_array( $trim['status'], array( 'ok', 'tight' ), true ) && rasb_photo_trim_write( $orig, $trim['box'], $file ) ) {
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
			delete_post_meta( $id, '_rasb_ahash' );
			$row['status'] = 'refreshed';
			$rows[]        = $row;
			continue;
		}
		$image = $file ? rasb_image_load_flat( $file ) : null;
		if ( $image ) {
			rasb_image_whiten( $image );
			switch ( strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) ) {
				case 'png':
					$ok = imagepng( $image, $file, 9 );
					break;
				case 'webp':
					$ok = function_exists( 'imagewebp' ) && imagewebp( $image, $file, 90 );
					break;
				default:
					$ok = imagejpeg( $image, $file, 85 );
			}
			imagedestroy( $image );
			if ( $ok ) {
				wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
				delete_post_meta( $id, '_rasb_ahash' );
				$row['status'] = 'refreshed';
			}
		}
		$rows[] = $row;
	}
	return $rows;
}

/**
 * Undo for one photo of a bike: the original is used again and the trimmed
 * copy made by this tool is deleted.
 *
 * @param int $bike_id Bike page ID.
 * @param int $source  Original image ID.
 * @return bool
 */
function rasb_photo_trim_undo( $bike_id, $source ) {
	$id = rasb_bike_trimmed_photo( $bike_id, $source );
	if ( (int) get_post_meta( $bike_id, '_rasb_photo_trim_source', true ) === (int) $source ) {
		delete_post_meta( $bike_id, '_rasb_photo_trimmed' );
		delete_post_meta( $bike_id, '_rasb_photo_trim_source' );
	}
	delete_post_meta( $source, '_rasb_trimmed_copy' );
	if ( $id && get_post_meta( $id, '_rasb_trim_source', true ) ) {
		wp_delete_attachment( $id, true );
	}
	return (bool) $id;
}

/**
 * Prints the "Trim photos" section of Tools > RASB tools.
 *
 * @param array|null  $rows Result of rasb_photo_trim_bikes(), or null.
 * @param string|null $undo Name of the bike just undone, or null.
 * @param array|null  $refreshed Result of rasb_photo_trim_refresh(), or null.
 */
function rasb_photo_trim_section( $rows, $undo, $refreshed = null ) {
	$labels = array(
		'trimmed' => __( 'Trimmed', 'rasb' ),
		'done'    => __( 'Already trimmed', 'rasb' ),
		'tight'   => __( 'Nothing to trim (the bike already fills the photo)', 'rasb' ),
		'dark'    => __( 'Skipped: dark or photo background', 'rasb' ),
		'none'    => __( 'No photo', 'rasb' ),
		'empty'   => __( 'Skipped: no bike found (blank image)', 'rasb' ),
		'error'   => __( 'Could not read the image', 'rasb' ),
	);
	?>
	<hr>
	<h2><?php esc_html_e( 'Trim photos', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Crops each bike photo (Photo and Photo 2–5) on a white background to the bike + 4% margin, so the bike fills the card and the bike page photo. The crop is saved as a new image in the Media Library (the original is kept) and used for the cards and the bike page. Photos with a dark or photo background are skipped. Safe to run again.', 'rasb' ); ?></p>
	<form method="post" style="display:inline-block;margin-right:8px">
		<?php wp_nonce_field( 'rasb_photo_trim', 'rasb_trim_nonce' ); ?>
		<?php submit_button( __( 'Trim photos', 'rasb' ), 'secondary', 'rasb_trim_run', false ); ?>
	</form>
	<form method="post" style="display:inline-block">
		<?php wp_nonce_field( 'rasb_photo_trim_refresh', 'rasb_trim_refresh_nonce' ); ?>
		<?php submit_button( __( 'Refresh trimmed copies', 'rasb' ), 'secondary', 'rasb_trim_refresh', false ); ?>
	</form>
	<p class="description"><?php esc_html_e( 'Refresh trimmed copies: crops the copies made earlier again from their original with the current rules (the soft grey shadow under a bike no longer makes the bike small) and makes their background pure white, same files.', 'rasb' ); ?></p>
	<?php if ( is_array( $refreshed ) ) : ?>
		<div class="notice notice-success inline"><p>
			<?php
			$rasb_done = count( wp_list_filter( $refreshed, array( 'status' => 'refreshed' ) ) );
			/* translators: 1: copies refreshed, 2: copies found. */
			echo esc_html( sprintf( __( '%1$d of %2$d trimmed copies refreshed.', 'rasb' ), $rasb_done, count( $refreshed ) ) );
			?>
		</p></div>
	<?php endif; ?>
	<?php if ( $undo ) : ?>
		<div class="notice notice-success inline"><p>
			<?php
			/* translators: %s: bike name. */
			echo esc_html( sprintf( __( '%s: the original photo is used again.', 'rasb' ), $undo ) );
			?>
		</p></div>
	<?php endif; ?>
	<?php
	if ( null === $rows ) {
		$rows = array();
		foreach ( rasb_get_bikes() as $bike ) {
			foreach ( rasb_bike_photos( $bike['id'] ) as $photo ) {
				if ( $photo['id'] !== $photo['orig'] ) {
					$rows[] = array(
						'bike'    => $bike,
						'field'   => $photo['field'],
						'status'  => 'done',
						'source'  => $photo['orig'],
						'trimmed' => $photo['id'],
						'note'    => '',
					);
				}
			}
		}
		if ( ! $rows ) {
			return;
		}
	}
	$skipped = wp_list_filter( $rows, array( 'status' => 'dark' ) );
	?>
	<?php if ( $skipped ) : ?>
		<?php
		$rasb_names = array();
		foreach ( $skipped as $rasb_row ) {
			$rasb_names[] = $rasb_row['bike']['name'] . ' (' . $rasb_row['field'] . ')';
		}
		?>
		<p><strong><?php esc_html_e( 'Skipped (dark or photo background):', 'rasb' ); ?></strong> <?php echo esc_html( implode( ', ', $rasb_names ) ); ?></p>
	<?php endif; ?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Bike', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Field', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Original', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Trimmed', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Result', 'rasb' ); ?></th>
				<th></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $rows as $rasb_row ) : ?>
				<?php $rasb_style = array( 'style' => 'width:110px;height:82px;object-fit:contain;background:#fff;border:1px solid #ddd' ); ?>
				<tr>
					<td><?php echo esc_html( $rasb_row['bike']['name'] ); ?></td>
					<td><?php echo esc_html( $rasb_row['field'] ); ?></td>
					<td><?php echo $rasb_row['source'] ? wp_get_attachment_image( $rasb_row['source'], 'medium', false, $rasb_style ) : '—'; ?></td>
					<td><?php echo $rasb_row['trimmed'] ? wp_get_attachment_image( $rasb_row['trimmed'], 'medium', false, $rasb_style ) : '—'; ?></td>
					<td>
						<?php echo esc_html( $labels[ $rasb_row['status'] ] ?? $rasb_row['status'] ); ?>
						<?php if ( '' !== $rasb_row['note'] ) : ?>
							<br><small><?php echo esc_html( $rasb_row['note'] ); ?></small>
						<?php endif; ?>
					</td>
					<td>
						<?php if ( $rasb_row['trimmed'] ) : ?>
							<form method="post">
								<?php wp_nonce_field( 'rasb_photo_trim_undo', 'rasb_trim_undo_nonce' ); ?>
								<input type="hidden" name="rasb_trim_bike" value="<?php echo (int) $rasb_row['bike']['id']; ?>">
								<input type="hidden" name="rasb_trim_source" value="<?php echo (int) $rasb_row['source']; ?>">
								<?php submit_button( __( 'Undo', 'rasb' ), 'small', 'rasb_trim_undo', false ); ?>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}
