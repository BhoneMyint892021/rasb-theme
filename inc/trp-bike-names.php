<?php
/**
 * Bike names never machine-translated (languages step 11, client 16 Dec 2026).
 *
 * client: bike names stay English in all 6 new languages, like /th/ (H1,
 * breadcrumb, cards, photo alts). Never "هوندا سكوبي".
 * - rasb_bike_name_list(): the 22 fleet names (with and without the year in
 *   brackets) + brands; used by the "never translate" list (inc/languages.php).
 * - Tools → RASB tools → "Bike names in translations": Preview → Apply → Undo
 *   on the TranslatePress page-text tables of fr, de, ar, it, es, ja:
 *   1. a text that is only a bike name or brand, or a short title starting
 *      with a brand ("Honda Pcx 160cc", up to 40 characters), translated into
 *      something else → set back to the English text (human reviewed, so
 *      Google never changes it again);
 *   2. a longer text whose translation lost a bike name (e.g. "هوندا كليك")
 *      → its translation is emptied, so TranslatePress translates it again
 *      with the name kept in English (excluded words).
 *   Backup before Apply; Undo puts every row back.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

const RASB_BIKE_NAMES_BACKUP = 'rasb_trp_bike_names_backup';

/**
 * Bike names and brands, longest first.
 *
 * @return string[]
 */
function rasb_bike_name_list() {
	static $list = null;
	if ( null !== $list ) {
		return $list;
	}
	$list = array( 'BMW', 'Honda', 'Yamaha', 'Kawasaki', 'Suzuki' );
	if ( function_exists( 'rasb_board_bikes' ) ) {
		foreach ( rasb_board_bikes() as $bike ) {
			$name   = trim( (string) $bike['name'] );
			$list[] = $name;
			$list[] = trim( preg_replace( '/\s*\([^)]*\)/', '', $name ) );
		}
	}
	$list = array_values( array_unique( array_filter( $list ) ) );
	usort(
		$list,
		static function ( $a, $b ) {
			return strlen( $b ) - strlen( $a );
		}
	);
	return $list;
}

/**
 * Full bike names only (no brand alone), for the "longer text" check.
 *
 * @return string[]
 */
function rasb_bike_full_names() {
	return array_values(
		array_filter(
			rasb_bike_name_list(),
			static function ( $n ) {
				return false !== strpos( $n, ' ' );
			}
		)
	);
}

/**
 * TranslatePress page-text tables of the 6 new languages: table => language.
 *
 * @return array<string,string>
 */
function rasb_bike_names_tables() {
	global $wpdb;
	$out = array();
	foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'trp_dictionary_' ) . '%' ) ) as $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( preg_match( '/_(fr_fr|de_de|ar|it_it|es_es|ja)$/', $table, $m ) ) {
			$out[ $table ] = $m[1];
		}
	}
	return $out;
}

/**
 * Rows to fix: key => row.
 *
 * @return array<string,array{table:string,lang:string,id:int,original:string,old:string,new:string,status:int,kind:string}>
 */
function rasb_bike_names_rows() {
	global $wpdb;
	$rows  = array();
	$names = rasb_bike_name_list();
	$full  = rasb_bike_full_names();
	$lower = array_map( 'strtolower', $names );
	foreach ( rasb_bike_names_tables() as $table => $lang ) {
		$like  = array();
		$vals  = array();
		foreach ( $names as $n ) {
			$like[] = 'original LIKE %s';
			$vals[] = '%' . $wpdb->esc_like( $n ) . '%';
		}
		$found = $wpdb->get_results( $wpdb->prepare( 'SELECT id, original, translated, status FROM `' . esc_sql( $table ) . "` WHERE translated <> '' AND (" . implode( ' OR ', $like ) . ')', $vals ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		foreach ( (array) $found as $r ) {
			$orig  = (string) $r->original;
			$trans = (string) $r->translated;
			$plain = strtolower( trim( wp_strip_all_tags( $orig ) ) );
			$key   = $lang . '-' . (int) $r->id;
			// A bike name, or a short title that starts with a brand ("Honda Pcx 160cc", old product titles).
			$title = mb_strlen( $plain ) <= 40 && preg_match( '/^(bmw|honda|yamaha|kawasaki|suzuki)\b/', $plain );
			if ( in_array( $plain, $lower, true ) || $title ) {
				if ( trim( wp_strip_all_tags( $trans ) ) !== trim( wp_strip_all_tags( $orig ) ) ) {
					$rows[ $key ] = array( 'table' => $table, 'lang' => $lang, 'id' => (int) $r->id, 'original' => $orig, 'old' => $trans, 'new' => $orig, 'status' => (int) $r->status, 'kind' => 'name' );
				}
				continue;
			}
			foreach ( $full as $n ) {
				if ( false !== stripos( $orig, $n ) && false === stripos( $trans, $n ) ) {
					$rows[ $key ] = array( 'table' => $table, 'lang' => $lang, 'id' => (int) $r->id, 'original' => $orig, 'old' => $trans, 'new' => '', 'status' => (int) $r->status, 'kind' => 'text' );
					break;
				}
			}
		}
	}
	return $rows;
}

/**
 * Handles Apply / Undo (called by the Tools page).
 *
 * @return string[] Result lines.
 */
function rasb_bike_names_handle() {
	global $wpdb;
	if ( ! isset( $_POST['rasb_bike_names_apply'] ) && ! isset( $_POST['rasb_bike_names_undo'] ) ) {
		return array();
	}
	check_admin_referer( 'rasb_bike_names', 'rasb_bike_names_nonce' );
	$backup = (array) get_option( RASB_BIKE_NAMES_BACKUP, array() );
	if ( isset( $_POST['rasb_bike_names_undo'] ) ) {
		foreach ( $backup as $item ) {
			if ( 0 === strpos( (string) $item['table'], $wpdb->prefix . 'trp_dictionary_' ) ) {
				$wpdb->update( $item['table'], array( 'translated' => $item['old'], 'status' => (int) $item['status'] ), array( 'id' => (int) $item['id'] ), array( '%s', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
		delete_option( RASB_BIKE_NAMES_BACKUP );
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'trp' );
		}
		/* translators: %d: rows. */
		return array( sprintf( __( '%d rows put back.', 'rasb' ), count( $backup ) ) );
	}
	$names = 0;
	$texts = 0;
	foreach ( rasb_bike_names_rows() as $key => $row ) {
		if ( ! isset( $backup[ $key ] ) ) {
			$backup[ $key ] = array( 'table' => $row['table'], 'id' => $row['id'], 'old' => $row['old'], 'status' => $row['status'] );
		}
		$status = 'name' === $row['kind'] ? 2 : 0;
		$wpdb->update( $row['table'], array( 'translated' => $row['new'], 'status' => $status ), array( 'id' => $row['id'] ), array( '%s', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		'name' === $row['kind'] ? ++$names : ++$texts;
	}
	update_option( RASB_BIKE_NAMES_BACKUP, $backup, false );
	if ( function_exists( 'wp_cache_flush_group' ) ) {
		wp_cache_flush_group( 'trp' );
	}
	/* translators: 1: bike names set back, 2: texts emptied. */
	return array( sprintf( __( '%1$d bike names set back to English, %2$d texts emptied (translated again with the names in English).', 'rasb' ), $names, $texts ) );
}

/**
 * The Tools page section.
 *
 * @param string[] $lines Result lines.
 */
function rasb_bike_names_section( $lines ) {
	$show   = $lines || isset( $_POST['rasb_bike_names_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
	$backup = (array) get_option( RASB_BIKE_NAMES_BACKUP, array() );
	?>
	<h3 id="rasb-bike-names"><?php esc_html_e( 'Bike names in translations (fr, de, ar, it, es, ja)', 'rasb' ); ?></h3>
	<p><?php esc_html_e( 'Step 11 (client, 16 Dec 2026): bike names stay English in every language. A text that is only a bike name or brand goes back to the English name (human reviewed); a longer text whose translation lost a bike name is emptied, so it is translated again with the name in English. Backup + Undo.', 'rasb' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline"><?php foreach ( $lines as $rasb_line ) : ?><p><?php echo esc_html( $rasb_line ); ?></p><?php endforeach; ?><p><strong><?php esc_html_e( 'Purge Breeze + Object Cache now.', 'rasb' ); ?></strong></p></div>
	<?php endif; ?>
	<form method="post" action="#rasb-bike-names">
		<?php wp_nonce_field( 'rasb_bike_names', 'rasb_bike_names_nonce' ); ?>
		<?php if ( ! $show ) : ?>
			<?php submit_button( __( 'Preview bike names', 'rasb' ), 'secondary', 'rasb_bike_names_preview', false ); ?>
		<?php else : ?>
			<?php
			$rows  = rasb_bike_names_rows();
			$count = array( 'name' => 0, 'text' => 0 );
			$chars = 0;
			foreach ( $rows as $r ) {
				++$count[ $r['kind'] ];
				if ( 'text' === $r['kind'] ) {
					$chars += mb_strlen( wp_strip_all_tags( $r['original'] ) );
				}
			}
			?>
			<p id="rasb-bike-names-count">
				<?php
				/* translators: 1: names, 2: texts, 3: characters. */
				echo esc_html( sprintf( __( '%1$d bike names to set back · %2$d texts to empty (%3$s English characters to translate again).', 'rasb' ), $count['name'], $count['text'], number_format( $chars ) ) );
				?>
			</p>
			<?php if ( $rows ) : ?>
				<table class="widefat striped" id="rasb-bike-names-table">
					<thead><tr><th><?php esc_html_e( 'Language', 'rasb' ); ?></th><th><?php esc_html_e( 'English', 'rasb' ); ?></th><th><?php esc_html_e( 'Now', 'rasb' ); ?></th><th><?php esc_html_e( 'After', 'rasb' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $rows as $rasb_row ) : ?>
							<tr>
								<td><?php echo esc_html( $rasb_row['lang'] ); ?></td>
								<td><?php echo esc_html( mb_substr( wp_strip_all_tags( $rasb_row['original'] ), 0, 120 ) ); ?></td>
								<td><?php echo esc_html( mb_substr( wp_strip_all_tags( $rasb_row['old'] ), 0, 120 ) ); ?></td>
								<td><?php echo 'name' === $rasb_row['kind'] ? esc_html( wp_strip_all_tags( $rasb_row['new'] ) ) : '<em>' . esc_html__( '(translated again)', 'rasb' ) . '</em>'; ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><?php submit_button( __( 'Apply', 'rasb' ), 'primary', 'rasb_bike_names_apply', false ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( $backup ) : ?>
			<p>
				<?php
				/* translators: %d: rows. */
				submit_button( sprintf( __( 'Undo (%d rows)', 'rasb' ), count( $backup ) ), 'secondary', 'rasb_bike_names_undo', false );
				?>
			</p>
		<?php endif; ?>
	</form>
	<?php
}

/**
 * Every price the theme shows, as "฿300", "฿2,000"…: fleet day / week / month
 * prices and deposits, lesson prices, and the fixed "from" prices. Used by the
 * "never translate" words (inc/languages.php), longest first.
 *
 * @return string[]
 */
function rasb_price_words() {
	static $list = null;
	if ( null !== $list ) {
		return $list;
	}
	$n = array( 300, 900, 2000, 2500 );
	if ( function_exists( 'rasb_board_bikes' ) ) {
		foreach ( rasb_board_bikes() as $bike ) {
			foreach ( array( 'day', 'week', 'month', 'deposit' ) as $k ) {
				$n[] = (int) ( $bike[ $k ] ?? 0 );
			}
		}
	}
	if ( function_exists( 'rasb_lesson_price' ) ) {
		foreach ( array( 'auto', 'manual' ) as $type ) {
			foreach ( array( '1h', '3h', 'more' ) as $len ) {
				$n[] = (int) rasb_lesson_price( $type, $len );
			}
		}
	}
	$list = array();
	foreach ( array_unique( array_filter( $n ) ) as $amount ) {
		$list[] = '฿' . number_format( $amount, 0, '.', ',' );
	}
	usort(
		$list,
		static function ( $a, $b ) {
			return strlen( $b ) - strlen( $a );
		}
	);
	return $list;
}
