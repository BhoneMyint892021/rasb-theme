<?php
/**
 * Tools → RASB tools → "Bike data": fills the bike fields (name, class,
 * cc, day / week / month prices, deposit, photo) of RASB's 22 bike pages
 * from rasb_import_rows() (inc/admin-import.php), so the homepage fleet
 * lists them.
 *
 * Preview → Apply → Undo (rule 5): the table is the preview; Apply first
 * saves every field it will change (option rasb_bike_data_backup, the
 * value from before the first Apply is kept), Undo puts them back.
 *
 * The page template is NOT changed: the bike pages keep their look until
 * step 4 (after checkpoint 2). rasb_get_bikes() lists a page that has a
 * bike class. Photo: the featured image, else the first image of the page
 * text, only when the bike photo is empty.
 *
 * Admins only, nonce-protected, admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Option: the fields as they were before the first Apply. */
const RASB_BIKE_DATA_BACKUP = 'rasb_bike_data_backup';

/**
 * What Apply would write, page by page.
 *
 * @return array<string,array{id:int,title:string,name:string,changes:array,photo:int,photo_from:string}>
 */
function rasb_bike_data_plan() {
	$keys = array( 'name', 'class', 'engine_cc', 'price_day', 'price_week', 'price_month', 'deposit' );
	$plan = array();
	foreach ( rasb_import_rows() as $slug => $row ) {
		$page = rasb_import_find_page( $slug );
		$item = array(
			'id'         => $page ? (int) $page->ID : 0,
			'title'      => $page ? get_the_title( $page ) : '',
			'name'       => $row[0],
			'changes'    => array(),
			'photo'      => 0,
			'photo_from' => '',
		);
		if ( $page ) {
			foreach ( $keys as $i => $key ) {
				$field   = rasb_bike_field_names()[ $key ];
				$current = (string) get_post_meta( $page->ID, $field, true );
				if ( $current !== (string) $row[ $i ] ) {
					$item['changes'][ $key ] = array( $current, (string) $row[ $i ] );
				}
			}
			if ( ! rasb_image_id( get_post_meta( $page->ID, rasb_bike_field_names()['photo'], true ) ) ) {
				$photo = (int) get_post_thumbnail_id( $page );
				$from  = __( 'featured image', 'rasb' );
				if ( ! $photo ) {
					$photo = rasb_import_first_content_image( $page->post_content );
					$from  = __( 'first image of the page text', 'rasb' );
				}
				if ( $photo ) {
					$item['photo']      = $photo;
					$item['photo_from'] = $from;
				}
			}
		}
		$plan[ $slug ] = $item;
	}
	return $plan;
}

/**
 * Apply: backup, then write.
 *
 * @return int Fields written.
 */
function rasb_bike_data_apply() {
	$backup = get_option( RASB_BIKE_DATA_BACKUP, array() );
	$backup = is_array( $backup ) ? $backup : array();
	$plan   = rasb_bike_data_plan();
	$keep   = static function ( $id, $field ) use ( &$backup ) {
		$key = $id . ':' . $field;
		if ( isset( $backup[ $key ] ) ) {
			return; // The value from before the first Apply stays.
		}
		$backup[ $key ] = array(
			'id'     => (int) $id,
			'field'  => $field,
			'exists' => metadata_exists( 'post', $id, $field ),
			'value'  => get_post_meta( $id, $field, true ),
			'ref'    => get_post_meta( $id, '_' . $field, true ), // ACF field reference.
		);
	};
	// 1. Backup first (saved before anything is written).
	foreach ( $plan as $item ) {
		if ( ! $item['id'] ) {
			continue;
		}
		foreach ( array_keys( $item['changes'] ) as $key ) {
			$keep( $item['id'], rasb_bike_field_names()[ $key ] );
		}
		if ( $item['photo'] ) {
			$keep( $item['id'], rasb_bike_field_names()['photo'] );
		}
	}
	update_option( RASB_BIKE_DATA_BACKUP, $backup, false );

	// 2. Write.
	$n = 0;
	foreach ( $plan as $item ) {
		if ( ! $item['id'] ) {
			continue;
		}
		foreach ( $item['changes'] as $key => $values ) {
			$n += (int) rasb_import_set( $item['id'], $key, $values[1] );
		}
		if ( $item['photo'] ) {
			$n += (int) rasb_import_set( $item['id'], 'photo', $item['photo'] );
		}
		clean_post_cache( $item['id'] );
	}
	return $n;
}

/**
 * Undo: every field back to its value from before the first Apply.
 *
 * @return int Fields restored.
 */
function rasb_bike_data_undo() {
	$backup = get_option( RASB_BIKE_DATA_BACKUP, array() );
	if ( ! is_array( $backup ) || ! $backup ) {
		return 0;
	}
	$n = 0;
	foreach ( $backup as $row ) {
		$id    = (int) $row['id'];
		$field = (string) $row['field'];
		if ( ! $id || '' === $field ) {
			continue;
		}
		if ( $row['exists'] ) {
			update_post_meta( $id, $field, $row['value'] );
			if ( '' !== (string) $row['ref'] ) {
				update_post_meta( $id, '_' . $field, $row['ref'] );
			} else {
				delete_post_meta( $id, '_' . $field );
			}
		} else {
			delete_post_meta( $id, $field );
			delete_post_meta( $id, '_' . $field );
		}
		clean_post_cache( $id );
		$n++;
	}
	delete_option( RASB_BIKE_DATA_BACKUP );
	return $n;
}

/**
 * The section on the Tools page.
 *
 * @param string|null $notice Result line, null = nothing run.
 */
function rasb_bike_data_section( $notice ) {
	$plan  = rasb_bike_data_plan();
	$todo  = 0;
	$found = 0;
	foreach ( $plan as $item ) {
		$found += $item['id'] ? 1 : 0;
		$todo  += count( $item['changes'] ) + ( $item['photo'] ? 1 : 0 );
	}
	$labels = array(
		'name'        => __( 'Name', 'rasb' ),
		'class'       => __( 'Class', 'rasb' ),
		'engine_cc'   => 'cc',
		'price_day'   => __( 'Day', 'rasb' ),
		'price_week'  => __( 'Week', 'rasb' ),
		'price_month' => __( 'Month', 'rasb' ),
		'deposit'     => __( 'Deposit', 'rasb' ),
	);
	?>
	<hr>
	<h2 id="rasb-bike-data"><?php esc_html_e( 'Bike data', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Fills the bike fields of the 22 bike pages (MRB prices and deposits, the project rules section 4), so the homepage fleet lists them. The page template is not changed: the bike pages keep their look until step 4. The table is the preview; Apply saves a backup first, Undo puts every field back.', 'rasb' ); ?></p>
	<?php if ( null !== $notice ) : ?>
		<div class="notice notice-success inline"><p><?php echo esc_html( $notice ); ?></p></div>
	<?php endif; ?>
	<p>
		<?php
		/* translators: 1: pages found, 2: pages in the list, 3: fields to write. */
		echo esc_html( sprintf( __( '%1$d of %2$d pages found · %3$d fields to write', 'rasb' ), $found, count( $plan ), $todo ) );
		?>
	</p>
	<form method="post" action="#rasb-bike-data">
		<?php wp_nonce_field( 'rasb_bike_data', 'rasb_bike_data_nonce' ); ?>
		<?php submit_button( __( 'Apply bike data', 'rasb' ), 'primary', 'rasb_bike_data_apply', false, $todo ? array() : array( 'disabled' => 'disabled' ) ); ?>
		<?php if ( get_option( RASB_BIKE_DATA_BACKUP ) ) : ?>
			<?php submit_button( __( 'Undo', 'rasb' ), 'secondary', 'rasb_bike_data_undo', false ); ?>
		<?php endif; ?>
	</form>
	<table class="widefat striped" style="margin-top:12px">
		<thead><tr><th><?php esc_html_e( 'Page', 'rasb' ); ?></th><th><?php esc_html_e( 'Bike', 'rasb' ); ?></th><th><?php esc_html_e( 'Will change', 'rasb' ); ?></th><th><?php esc_html_e( 'Photo', 'rasb' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( $plan as $slug => $item ) : ?>
				<tr>
					<td>
						<code>/<?php echo esc_html( $slug ); ?>/</code>
						<?php if ( ! $item['id'] ) : ?>
							<br><strong style="color:#b32d2e"><?php esc_html_e( 'Page not found', 'rasb' ); ?></strong>
						<?php else : ?>
							<br><span class="description"><?php echo esc_html( $item['title'] ); ?></span>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $item['name'] ); ?></td>
					<td>
						<?php
						if ( ! $item['changes'] ) {
							echo $item['id'] ? esc_html__( 'No change', 'rasb' ) : '—';
						}
						foreach ( $item['changes'] as $key => $values ) {
							echo esc_html( $labels[ $key ] . ': ' . ( '' === $values[0] ? '∅' : $values[0] ) . ' → ' . $values[1] ) . '<br>';
						}
						?>
					</td>
					<td>
						<?php
						if ( $item['photo'] ) {
							echo wp_get_attachment_image( $item['photo'], array( 60, 60 ) ) . ' <span class="description">' . esc_html( $item['photo_from'] ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- core function.
						} elseif ( $item['id'] ) {
							$rasb_now = rasb_image_id( get_post_meta( $item['id'], rasb_bike_field_names()['photo'], true ) );
							echo $rasb_now ? wp_get_attachment_image( $rasb_now, array( 60, 60 ) ) . ' <span class="description">' . esc_html__( 'already set', 'rasb' ) . '</span>' : esc_html__( 'No image found', 'rasb' ); // phpcs:ignore WordPress.Security.EscapeOutput
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/*
 * "Bike photos": the new studio photos (the client's Drive folder, 20 Nov 2026),
 * uploaded to the Media Library with their file names, e.g.
 * honda-click-125-side.jpg / honda-click-125-front.jpg. Side view = Photo
 * (cards, first photo), front view = Photo 2. Preview → Apply → Undo
 * (option rasb_bike_photos_backup). Alt text is set only when empty.
 */

/** Option: the photo fields as they were before the first Apply. */
const RASB_BIKE_PHOTOS_BACKUP = 'rasb_bike_photos_backup';

/**
 * Page slug => file name start of its photos.
 *
 * @return array<string,string>
 */
function rasb_bike_photo_files() {
	return array(
		'rent-honda-click-in-bangkok'           => 'honda-click-125',
		'rent-honda-scoopy-in-bangkok'          => 'honda-scoopy',
		'rent-yamaha-gt-in-bangkok'             => 'yamaha-gt125',
		'rent-honda-zoomer-x-in-bangkok'        => 'honda-zoomer-x',
		'yamaha-mio-125'                        => 'yamaha-mio-125',
		'rent-honda-pcx-125-in-bangkok'         => 'honda-pcx-125',
		'rent-yamaha-tricity-in-bangkok'        => 'yamaha-tricity',
		'rent-honda-pcx-150-in-bangkok'         => 'honda-pcx-150',
		'aerox'                                 => 'yamaha-aerox-155',
		'yamaha-nmax-155'                       => 'yamaha-nmax-155',
		'honda-pcx-160cc'                       => 'honda-pcx-160',
		'honda-adv-160cc'                       => 'honda-adv-160',
		'rent-honda-msx-in-bangkok'             => 'honda-msx-125',
		'kawasaki-z-250'                        => 'kawasaki-z250-sl',
		'yamaha-xmax-300'                       => 'yamaha-xmax-300',
		'honda-adv-350'                         => 'honda-adv-350',
		'honda-forza-350'                       => 'honda-forza-350',
		'x-adv-750'                             => 'honda-x-adv-750',
		'tmax-560'                              => 'yamaha-tmax-560',
		'rent-kawasaki-versys-in-bangkok'       => 'kawasaki-versys-650',
		'rent-bmw-gs-1200-in-bangkok-2'         => 'bmw-r-1200-gs',
		'rent-bmw-gs-1200-adventure-in-bangkok' => 'bmw-r-1200-gs-adventure',
	);
}

/**
 * The newest Media Library image whose file is "{name}.jpg" (or
 * "{name}-1.jpg"… when uploaded twice), or 0.
 *
 * @param string $name File name without extension.
 * @return int
 */
function rasb_bike_photo_find( $name ) {
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s ORDER BY post_id DESC", '%' . $wpdb->esc_like( $name ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $rows as $row ) {
		if ( preg_match( '#(?:^|/)' . preg_quote( $name, '#' ) . '(?:-\d+)?(?:-scaled)?\.(?:jpe?g|png|webp)$#i', (string) $row->meta_value ) && wp_attachment_is_image( (int) $row->post_id ) ) {
			return (int) $row->post_id;
		}
	}
	return 0;
}

/**
 * What Apply would write.
 *
 * @return array<string,array{id:int,title:string,name:string,side:int,front:int,cur_side:int,cur_front:int}>
 */
function rasb_bike_photos_plan() {
	$rows = rasb_import_rows();
	$plan = array();
	foreach ( rasb_bike_photo_files() as $slug => $file ) {
		$page = rasb_import_find_page( $slug );
		$id   = $page ? (int) $page->ID : 0;
		$plan[ $slug ] = array(
			'id'        => $id,
			'title'     => $page ? get_the_title( $page ) : '',
			'name'      => isset( $rows[ $slug ] ) ? $rows[ $slug ][0] : $file,
			'file'      => $file,
			'side'      => rasb_bike_photo_find( $file . '-side' ),
			'front'     => rasb_bike_photo_find( $file . '-front' ),
			'cur_side'  => $id ? rasb_image_id( get_post_meta( $id, rasb_bike_field_names()['photo'], true ) ) : 0,
			'cur_front' => $id ? rasb_image_id( get_post_meta( $id, rasb_bike_field_names()['photo_2'], true ) ) : 0,
		);
	}
	return $plan;
}

/**
 * Writes one photo field (ACF when the field is registered, else meta).
 *
 * @param int    $post_id Page.
 * @param string $key     'photo' or 'photo_2'.
 * @param int    $value   Attachment ID.
 */
function rasb_bike_photo_set( $post_id, $key, $value ) {
	$acf  = array(
		'photo'   => 'field_rasb_bike_photo',
		'photo_2' => 'field_rasb_bike_photo_2',
	);
	$name = rasb_bike_field_names()[ $key ];
	if ( function_exists( 'update_field' ) && function_exists( 'acf_get_field' ) && acf_get_field( $acf[ $key ] ) ) {
		update_field( $acf[ $key ], $value, $post_id );
	} else {
		update_post_meta( $post_id, $name, $value );
	}
}

/**
 * Apply: backup, then write. Alt text set on the new images when empty.
 *
 * @return int Fields written.
 */
function rasb_bike_photos_apply() {
	$backup = get_option( RASB_BIKE_PHOTOS_BACKUP, array() );
	$backup = is_array( $backup ) ? $backup : array( 'fields' => array(), 'alts' => array() );
	$backup += array( 'fields' => array(), 'alts' => array() );
	$plan   = rasb_bike_photos_plan();
	$todo   = array();
	foreach ( $plan as $item ) {
		if ( ! $item['id'] ) {
			continue;
		}
		foreach ( array( 'photo' => 'side', 'photo_2' => 'front' ) as $key => $view ) {
			$new = $item[ $view ];
			$cur = 'side' === $view ? $item['cur_side'] : $item['cur_front'];
			if ( $new && $new !== $cur ) {
				$field = rasb_bike_field_names()[ $key ];
				$bkey  = $item['id'] . ':' . $field;
				if ( ! isset( $backup['fields'][ $bkey ] ) ) {
					$backup['fields'][ $bkey ] = array(
						'id'     => $item['id'],
						'field'  => $field,
						'exists' => metadata_exists( 'post', $item['id'], $field ),
						'value'  => get_post_meta( $item['id'], $field, true ),
						'ref'    => get_post_meta( $item['id'], '_' . $field, true ),
					);
				}
				$todo[] = array( $item['id'], $key, $new );
			}
			if ( $new && '' === trim( (string) get_post_meta( $new, '_wp_attachment_image_alt', true ) ) ) {
				$backup['alts'][ $new ] = true;
				/* translators: 1: bike name, 2: side or front. */
				update_post_meta( $new, '_wp_attachment_image_alt', sprintf( '%1$s – %2$s', $item['name'], 'side' === $view ? 'side view' : 'front view' ) );
			}
		}
	}
	update_option( RASB_BIKE_PHOTOS_BACKUP, $backup, false );
	foreach ( $todo as $t ) {
		rasb_bike_photo_set( $t[0], $t[1], $t[2] );
		clean_post_cache( $t[0] );
	}
	return count( $todo );
}

/**
 * Undo: the photo fields back to their value from before the first Apply;
 * alt texts set by Apply emptied again.
 *
 * @return int Fields restored.
 */
function rasb_bike_photos_undo() {
	$backup = get_option( RASB_BIKE_PHOTOS_BACKUP, array() );
	if ( ! is_array( $backup ) || ! $backup ) {
		return 0;
	}
	$n = 0;
	foreach ( (array) ( $backup['fields'] ?? array() ) as $row ) {
		$id    = (int) $row['id'];
		$field = (string) $row['field'];
		if ( $row['exists'] ) {
			update_post_meta( $id, $field, $row['value'] );
			if ( '' !== (string) $row['ref'] ) {
				update_post_meta( $id, '_' . $field, $row['ref'] );
			}
		} else {
			delete_post_meta( $id, $field );
			delete_post_meta( $id, '_' . $field );
		}
		clean_post_cache( $id );
		$n++;
	}
	foreach ( array_keys( (array) ( $backup['alts'] ?? array() ) ) as $att ) {
		delete_post_meta( (int) $att, '_wp_attachment_image_alt' );
	}
	delete_option( RASB_BIKE_PHOTOS_BACKUP );
	return $n;
}

/**
 * The section on the Tools page.
 *
 * @param string|null $notice Result line.
 */
function rasb_bike_photos_section( $notice ) {
	$plan    = rasb_bike_photos_plan();
	$found   = 0;
	$changes = 0;
	foreach ( $plan as $item ) {
		$found   += ( $item['side'] ? 1 : 0 ) + ( $item['front'] ? 1 : 0 );
		$changes += ( $item['id'] && $item['side'] && $item['side'] !== $item['cur_side'] ? 1 : 0 ) + ( $item['id'] && $item['front'] && $item['front'] !== $item['cur_front'] ? 1 : 0 );
	}
	$thumb = static function ( $id ) {
		return $id ? wp_get_attachment_image( $id, array( 70, 52 ), false, array( 'style' => 'width:70px;height:52px;object-fit:contain;background:#fff' ) ) : '—';
	};
	?>
	<hr>
	<h2 id="rasb-bike-photos"><?php esc_html_e( 'Bike photos', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Uses the new studio photos (side view = Photo, front view = Photo 2). Upload them first in Media → Add New with their file names (e.g. honda-click-125-side.jpg). The table is the preview; Apply saves a backup first, Undo puts the old photos back.', 'rasb' ); ?></p>
	<?php if ( null !== $notice ) : ?>
		<div class="notice notice-success inline"><p><?php echo esc_html( $notice ); ?></p></div>
	<?php endif; ?>
	<p>
		<?php
		/* translators: 1: photos found, 2: photos expected, 3: fields to change. */
		echo esc_html( sprintf( __( '%1$d of %2$d new photos found in the Media Library · %3$d photo fields to change', 'rasb' ), $found, count( $plan ) * 2, $changes ) );
		?>
	</p>
	<form method="post" action="#rasb-bike-photos">
		<?php wp_nonce_field( 'rasb_bike_photos', 'rasb_bike_photos_nonce' ); ?>
		<?php submit_button( __( 'Apply bike photos', 'rasb' ), 'primary', 'rasb_bike_photos_apply', false, $changes ? array() : array( 'disabled' => 'disabled' ) ); ?>
		<?php if ( get_option( RASB_BIKE_PHOTOS_BACKUP ) ) : ?>
			<?php submit_button( __( 'Undo', 'rasb' ), 'secondary', 'rasb_bike_photos_undo', false ); ?>
		<?php endif; ?>
	</form>
	<table class="widefat striped" style="margin-top:12px">
		<thead><tr><th><?php esc_html_e( 'Bike', 'rasb' ); ?></th><th><?php esc_html_e( 'Photo now', 'rasb' ); ?></th><th><?php esc_html_e( 'New side', 'rasb' ); ?></th><th><?php esc_html_e( 'Photo 2 now', 'rasb' ); ?></th><th><?php esc_html_e( 'New front', 'rasb' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( $plan as $slug => $item ) : ?>
				<tr>
					<td><strong><?php echo esc_html( $item['name'] ); ?></strong><br><code><?php echo esc_html( $item['file'] ); ?>-side / -front</code><?php echo $item['id'] ? '' : '<br><strong style="color:#b32d2e">' . esc_html__( 'Page not found', 'rasb' ) . '</strong>'; ?></td>
					<td><?php echo $thumb( $item['cur_side'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><?php echo $item['side'] ? $thumb( $item['side'] ) : '<span style="color:#b32d2e">' . esc_html__( 'not uploaded', 'rasb' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><?php echo $thumb( $item['cur_front'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
					<td><?php echo $item['front'] ? $thumb( $item['front'] ) : '<span style="color:#b32d2e">' . esc_html__( 'not uploaded', 'rasb' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}
