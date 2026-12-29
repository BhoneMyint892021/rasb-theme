<?php
/**
 * Photo check (Tools > RASB tools): finds bike photos that will not
 * look right in the white 4:3 card box.
 *
 * For each bike photo, the 4 corners are sampled with GD (a 6×6 px block
 * in each corner, transparent pixels count as white):
 * - "dark / not white background" when the corner average is under 200
 *   (0 = black, 255 = white);
 * - "very small" when the image is under 600 px wide.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Corner brightness under this = dark / not white background. */
const RASB_PHOTO_MIN_CORNER = 200;

/** Width under this = very small. */
const RASB_PHOTO_MIN_WIDTH = 600;

/**
 * Analyses one image file.
 *
 * @param string $file Path to the image.
 * @return array{ok:bool,width:int,height:int,corner:int|null,flags:string[],error:string}
 */
function rasb_photo_check_file( $file ) {
	$result = array(
		'ok'     => false,
		'width'  => 0,
		'height' => 0,
		'corner' => null,
		'flags'  => array(),
		'error'  => '',
	);
	if ( ! $file || ! is_readable( $file ) ) {
		$result['error'] = __( 'File not found', 'rasb' );
		return $result;
	}
	$size = @getimagesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( ! $size ) {
		$result['error'] = __( 'Not an image', 'rasb' );
		return $result;
	}
	$result['width']  = (int) $size[0];
	$result['height'] = (int) $size[1];
	if ( $result['width'] < RASB_PHOTO_MIN_WIDTH ) {
		$result['flags'][] = __( 'very small', 'rasb' );
	}

	if ( ! function_exists( 'imagecreatefromstring' ) ) {
		$result['error'] = __( 'GD is not available: background not checked', 'rasb' );
		$result['ok']    = ! $result['flags'];
		return $result;
	}
	// Flattened onto white: transparent corners count as white.
	$image = rasb_image_load_flat( $file );
	if ( ! $image ) {
		$result['error'] = __( 'Could not read the image', 'rasb' );
		return $result;
	}

	$w      = imagesx( $image );
	$h      = imagesy( $image );
	$block  = max( 1, min( 6, (int) floor( min( $w, $h ) / 4 ) ) );
	$starts = array(
		array( 0, 0 ),
		array( $w - $block, 0 ),
		array( 0, $h - $block ),
		array( $w - $block, $h - $block ),
	);
	$sum    = 0;
	$count  = 0;
	foreach ( $starts as $start ) {
		for ( $x = $start[0]; $x < $start[0] + $block; $x++ ) {
			for ( $y = $start[1]; $y < $start[1] + $block; $y++ ) {
				$rgba  = imagecolorsforindex( $image, imagecolorat( $image, $x, $y ) );
				$alpha = $rgba['alpha'] / 127; // 1 = fully transparent: shows as white on the card.
				$value = ( $rgba['red'] + $rgba['green'] + $rgba['blue'] ) / 3;
				$sum  += $value * ( 1 - $alpha ) + 255 * $alpha;
				++$count;
			}
		}
	}
	imagedestroy( $image );

	$result['corner'] = (int) round( $sum / max( 1, $count ) );
	if ( $result['corner'] < RASB_PHOTO_MIN_CORNER ) {
		array_unshift( $result['flags'], __( 'dark / not white background', 'rasb' ) );
	}
	$result['ok'] = ! $result['flags'];
	return $result;
}

/**
 * Checks Photo and Photo 2–5 of every bike page (the trimmed copy when
 * there is one: that is the image the site shows).
 *
 * @return array<int,array{bike:array,field:string,photo:int,check:array|null}>
 */
function rasb_photo_check_bikes() {
	$rows = array();
	foreach ( rasb_get_bikes() as $bike ) {
		$photos = rasb_bike_photos( $bike['id'] );
		if ( ! $photos ) {
			$rows[] = array(
				'bike'  => $bike,
				'field' => __( 'Photo', 'rasb' ),
				'photo' => 0,
				'check' => null,
			);
			continue;
		}
		// Photo 2–5 that look like an earlier photo of the same bike were
		// hidden from the gallery before part 18b; they are always shown now.
		$hashes = array();
		foreach ( $photos as $photo ) {
			$hash = function_exists( 'rasb_image_hash' ) ? rasb_image_hash( $photo['id'] ) : '';
			$was  = false;
			foreach ( $hashes as $other ) {
				if ( '' !== $hash && rasb_image_hash_close( $hash, $other ) ) {
					$was = true;
					break;
				}
			}
			if ( '' !== $hash ) {
				$hashes[] = $hash;
			}
			$rows[] = array(
				'bike'       => $bike,
				'field'      => $photo['field'],
				'photo'      => $photo['id'],
				'check'      => rasb_photo_check_file( get_attached_file( $photo['id'] ) ),
				'was_hidden' => $was,
			);
		}
	}
	return $rows;
}

/**
 * Prints the "Photo check" section of Tools > RASB tools.
 *
 * @param array|null $rows Result of rasb_photo_check_bikes(), or null before the check.
 */
function rasb_photo_check_section( $rows ) {
	?>
	<hr>
	<h2><?php esc_html_e( 'Photo check', 'rasb' ); ?></h2>
	<p>
		<?php
		printf(
			/* translators: 1: corner brightness limit, 2: width limit. */
			esc_html__( 'Bike cards show every photo in a white 4:3 box. This check samples the 4 corners of each bike photo: a corner average under %1$d means a dark or coloured background (replace it with a white-background photo); photos under %2$d px wide look blurry.', 'rasb' ),
			(int) RASB_PHOTO_MIN_CORNER,
			(int) RASB_PHOTO_MIN_WIDTH
		);
		?>
	</p>
	<form method="post">
		<?php wp_nonce_field( 'rasb_photo_check', 'rasb_photo_nonce' ); ?>
		<?php submit_button( __( 'Run photo check', 'rasb' ), 'secondary', 'rasb_photo_run', false ); ?>
	</form>
	<?php if ( null === $rows ) : ?>
		<?php return; ?>
	<?php endif; ?>
	<?php
	$flagged = count(
		array_filter(
			$rows,
			static function ( $row ) {
				return ! $row['check'] || ! $row['check']['ok'];
			}
		)
	);
	?>
	<p>
		<?php
		/* translators: 1: photos to replace, 2: bikes checked. */
		printf( esc_html__( '%1$d of %2$d photos need a look.', 'rasb' ), (int) $flagged, count( $rows ) );
		?>
	</p>
	<?php
	$rasb_more = array();
	foreach ( $rows as $rasb_row ) {
		if ( ! empty( $rasb_row['was_hidden'] ) ) {
			$rasb_more[ $rasb_row['bike']['name'] ] = ( $rasb_more[ $rasb_row['bike']['name'] ] ?? 0 ) + 1;
		}
	}
	?>
	<?php if ( $rasb_more ) : ?>
		<p>
			<strong><?php esc_html_e( 'Bike pages that now show more photos:', 'rasb' ); ?></strong>
			<?php
			echo esc_html(
				implode(
					', ',
					array_map(
						static function ( $name, $n ) {
							return $name . ' (+' . $n . ')';
						},
						array_keys( $rasb_more ),
						$rasb_more
					)
				)
			);
			?>
		</p>
	<?php endif; ?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Photo', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Bike', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Field', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Size', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Corners', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Result', 'rasb' ); ?></th>
				<th></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $rows as $rasb_row ) : ?>
				<?php
				$rasb_bike  = $rasb_row['bike'];
				$rasb_check = $rasb_row['check'];
				$rasb_edit  = get_edit_post_link( $rasb_bike['id'] );
				?>
				<tr>
					<td style="width:96px">
						<?php
						echo $rasb_row['photo']
							? wp_get_attachment_image( $rasb_row['photo'], array( 88, 66 ), false, array( 'style' => 'width:88px;height:66px;object-fit:contain;background:#fff;border:1px solid #ddd' ) )
							: '—';
						?>
					</td>
					<td><?php echo esc_html( $rasb_bike['name'] ); ?></td>
					<td><?php echo esc_html( $rasb_row['field'] ); ?></td>
					<td><?php echo $rasb_check && $rasb_check['width'] ? esc_html( $rasb_check['width'] . ' × ' . $rasb_check['height'] ) : '—'; ?></td>
					<td><?php echo $rasb_check && null !== $rasb_check['corner'] ? esc_html( $rasb_check['corner'] . ' / 255' ) : '—'; ?></td>
					<td>
						<?php
						if ( ! $rasb_check ) {
							echo '<strong>' . esc_html__( 'No photo', 'rasb' ) . '</strong>';
						} elseif ( $rasb_check['ok'] ) {
							echo esc_html__( 'OK', 'rasb' );
						} else {
							echo '<strong>' . esc_html( implode( ', ', $rasb_check['flags'] ) ) . '</strong>';
						}
						if ( $rasb_check && '' !== $rasb_check['error'] ) {
							echo '<br><small>' . esc_html( $rasb_check['error'] ) . '</small>';
						}
						if ( ! empty( $rasb_row['was_hidden'] ) ) {
							echo '<br><em>' . esc_html__( 'Now shown in the gallery (was hidden as a look-alike of an earlier photo).', 'rasb' ) . '</em>';
						}
						?>
					</td>
					<td>
						<?php if ( ! $rasb_check || ! $rasb_check['ok'] ) : ?>
							<a href="<?php echo esc_url( $rasb_edit ); ?>"><?php esc_html_e( 'Replace this photo', 'rasb' ); ?></a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}
