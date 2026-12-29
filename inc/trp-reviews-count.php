<?php
/**
 * Tools > "RASB tools" > "Review count translations": saves the human
 * translation of the theme string "%s Google reviews" (domain rasb) in
 * TranslatePress for th, fr, de, ar, it, es, ja (client, 21 Dec 2026).
 *
 * Why: the review count is shown through the theme's translation with the
 * number as a free slot (rasb_reviews_count_text(), 0.15.53), so a new count
 * keeps its translation. The wording is the one of the translated
 * "761 Google reviews" line on live on 21 Dec 2026, with the number replaced
 * by the slot. Written by hand, never Automatic Translation.
 *
 * Preview -> Apply -> Undo. Only gettext rows whose English is exactly
 * "%s Google reviews", domain "rasb", are changed; they become human
 * reviewed. A language whose row does not exist yet is listed "not found":
 * open that language's homepage once (TranslatePress records the string),
 * then Apply again. Admins only, nonce-protected, loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

const RASB_REVIEWS_TR_BACKUP = 'rasb_trp_reviews_count_backup';

/**
 * The translations: language code (start of the TranslatePress code) =>
 * translation of "%s Google reviews".
 *
 * @return array<string,string>
 */
function rasb_reviews_count_translations() {
	// Copied from live on 21 Dec 2026 15:30 (the translated "761 Google reviews" lines), number -> %s.
	return array(
		'th' => 'รีวิวบน Google %s รายการ',
		'fr' => '%s avis Google',
		'de' => '%s Google-Rezensionen', // Space before the hyphen removed (client, 22 Dec 2026).
		'ar' => '%s تقييمًا Google',
		'it' => '%s recensioni Google',
		'es' => '%s reseñas de Google',
		'ja' => 'Googleレビュー%s件',
	);}

/**
 * Gettext tables of the TranslatePress languages: language => table.
 *
 * @return array<string,string>|string Tables, or an error.
 */
function rasb_reviews_count_tables() {
	if ( ! class_exists( 'TRP_Translate_Press' ) ) {
		return __( 'TranslatePress is not active.', 'rasb' );
	}
	$trp      = TRP_Translate_Press::get_trp_instance();
	$settings = $trp->get_component( 'settings' )->get_settings();
	$query    = $trp->get_component( 'query' );
	$out      = array();
	foreach ( (array) ( $settings['translation-languages'] ?? array() ) as $code ) {
		if ( $code === $settings['default-language'] ) {
			continue;
		}
		$short = strtolower( substr( (string) $code, 0, 2 ) );
		if ( isset( rasb_reviews_count_translations()[ $short ] ) ) {
			$out[ $short ] = $query->get_gettext_table_name( $code );
		}
	}
	return $out;
}

/**
 * Rows per language: what is saved now and what Apply writes.
 *
 * @return array<int,array{lang:string,table:string,id:int,old:string,status:int,new:string}>|string
 */
function rasb_reviews_count_rows() {
	global $wpdb;
	$tables = rasb_reviews_count_tables();
	if ( is_string( $tables ) ) {
		return $tables;
	}
	$rows = array();
	foreach ( rasb_reviews_count_translations() as $lang => $new ) {
		if ( ! isset( $tables[ $lang ] ) ) {
			$rows[] = array( 'lang' => $lang, 'table' => '', 'id' => 0, 'old' => '', 'status' => 0, 'new' => $new );
			continue;
		}
		$found = $wpdb->get_results( $wpdb->prepare( 'SELECT id, translated, status FROM `' . esc_sql( $tables[ $lang ] ) . '` WHERE original = %s AND domain = %s', '%s Google reviews', 'rasb' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		if ( ! $found ) {
			$rows[] = array( 'lang' => $lang, 'table' => $tables[ $lang ], 'id' => 0, 'old' => '', 'status' => 0, 'new' => $new );
		}
		foreach ( (array) $found as $r ) {
			$rows[] = array( 'lang' => $lang, 'table' => $tables[ $lang ], 'id' => (int) $r->id, 'old' => (string) $r->translated, 'status' => (int) $r->status, 'new' => $new );
		}
	}
	return $rows;
}

/**
 * Handles Apply / Undo (called by the Tools page).
 *
 * @return string[] Result lines.
 */
function rasb_reviews_count_handle() {
	global $wpdb;
	if ( ! isset( $_POST['rasb_reviews_tr_apply'] ) && ! isset( $_POST['rasb_reviews_tr_undo'] ) ) {
		return array();
	}
	check_admin_referer( 'rasb_reviews_tr', 'rasb_reviews_tr_nonce' );
	$backup = (array) get_option( RASB_REVIEWS_TR_BACKUP, array() );
	if ( isset( $_POST['rasb_reviews_tr_undo'] ) ) {
		foreach ( $backup as $item ) {
			if ( 0 === strpos( (string) $item['table'], $wpdb->prefix . 'trp_' ) ) {
				$wpdb->update( $item['table'], array( 'translated' => $item['old'], 'status' => (int) $item['status'] ), array( 'id' => (int) $item['id'] ), array( '%s', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
		delete_option( RASB_REVIEWS_TR_BACKUP );
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'trp' );
		}
		/* translators: %d: rows. */
		return array( sprintf( __( '%d rows put back.', 'rasb' ), count( $backup ) ) );
	}
	$rows = rasb_reviews_count_rows();
	if ( is_string( $rows ) ) {
		return array( $rows );
	}
	$done    = 0;
	$missing = array();
	foreach ( $rows as $row ) {
		if ( ! $row['id'] ) {
			$missing[] = $row['lang'];
			continue;
		}
		if ( ! rasb_placeholders_match( '%s Google reviews', $row['new'] ) ) {
			continue;
		}
		$key = $row['table'] . ':' . $row['id'];
		if ( ! isset( $backup[ $key ] ) ) {
			$backup[ $key ] = array( 'table' => $row['table'], 'id' => $row['id'], 'old' => $row['old'], 'status' => $row['status'] );
		}
		$wpdb->update( $row['table'], array( 'translated' => $row['new'], 'status' => 2 ), array( 'id' => $row['id'] ), array( '%s', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		++$done;
	}
	update_option( RASB_REVIEWS_TR_BACKUP, $backup, false );
	if ( function_exists( 'wp_cache_flush_group' ) ) {
		wp_cache_flush_group( 'trp' );
	}
	$lines = array( sprintf( /* translators: %d: rows. */ __( '%d rows saved (human reviewed).', 'rasb' ), $done ) );
	if ( $missing ) {
		/* translators: %s: language codes. */
		$lines[] = sprintf( __( 'Not found yet: %s. Open the homepage in those languages once, then Apply again.', 'rasb' ), implode( ', ', array_unique( $missing ) ) );
	}
	return $lines;
}

/**
 * The Tools page section.
 *
 * @param string[] $lines Result lines.
 */
function rasb_reviews_count_section( $lines ) {
	$show   = $lines || isset( $_POST['rasb_reviews_tr_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
	$backup = (array) get_option( RASB_REVIEWS_TR_BACKUP, array() );
	?>
	<h3 id="rasb-reviews-tr"><?php esc_html_e( 'Review count translations (th, fr, de, ar, it, es, ja)', 'rasb' ); ?></h3>
	<p><?php esc_html_e( 'client, 21 Dec 2026: "%s Google reviews" translated by hand in the 7 languages, the number as a free slot, so a new review count keeps its translation. Cloudways backup first; Undo puts every row back.', 'rasb' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline"><?php foreach ( $lines as $rasb_line ) : ?><p><?php echo esc_html( $rasb_line ); ?></p><?php endforeach; ?><p><strong><?php esc_html_e( 'Purge Breeze + Object Cache now.', 'rasb' ); ?></strong></p></div>
	<?php endif; ?>
	<form method="post" action="#rasb-reviews-tr">
		<?php wp_nonce_field( 'rasb_reviews_tr', 'rasb_reviews_tr_nonce' ); ?>
		<?php if ( ! $show ) : ?>
			<?php submit_button( __( 'Preview review count translations', 'rasb' ), 'secondary', 'rasb_reviews_tr_preview', false ); ?>
		<?php else : ?>
			<?php $rows = rasb_reviews_count_rows(); ?>
			<?php if ( is_string( $rows ) ) : ?>
				<p><?php echo esc_html( $rows ); ?></p>
			<?php else : ?>
				<table class="widefat striped" id="rasb-reviews-tr-table">
					<thead><tr><th><?php esc_html_e( 'Language', 'rasb' ); ?></th><th><?php esc_html_e( 'Now', 'rasb' ); ?></th><th><?php esc_html_e( 'After Apply', 'rasb' ); ?></th><th><?php esc_html_e( 'Row', 'rasb' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $rows as $rasb_row ) : ?>
							<tr><td><?php echo esc_html( $rasb_row['lang'] ); ?></td><td><?php echo esc_html( '' === $rasb_row['old'] ? '—' : $rasb_row['old'] ); ?></td><td><?php echo esc_html( $rasb_row['new'] ); ?></td><td><?php echo $rasb_row['id'] ? esc_html( (string) $rasb_row['id'] ) : esc_html__( 'not found: open this language\'s homepage once', 'rasb' ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p>
					<?php submit_button( __( 'Apply review count translations', 'rasb' ), 'primary', 'rasb_reviews_tr_apply', false ); ?>
					<?php if ( $backup ) : ?>
						<?php submit_button( __( 'Undo', 'rasb' ), 'secondary', 'rasb_reviews_tr_undo', false ); ?>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		<?php endif; ?>
	</form>
	<?php
}
