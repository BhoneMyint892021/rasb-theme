<?php
/**
 * Arabic word fixes (languages step 11, client 16 Dec 2026).
 *
 * client: phone bar "Call" = اتصل (not يتصل); menu "Home" = الرئيسية (not بيت);
 * deposit = تأمين (security deposit), not إيداع (bank deposit), e.g.
 * "تأمين من ฿2,000"; prices always as ฿2,000, like English and Thai.
 *
 * Tools → RASB tools → "Arabic fixes": Preview → Apply → Undo on the Arabic
 * TranslatePress tables (page text + theme / plugin strings). Fixed rows
 * become human reviewed, so Google never changes them again. Backup + Undo.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

const RASB_AR_FIX_BACKUP = 'rasb_trp_arabic_fixes_backup';

/**
 * Exact texts: English (lower case) => Arabic.
 *
 * @return array<string,string>
 */
function rasb_ar_fix_exact() {
	return array(
		'call' => 'اتصل',
		'home' => 'الرئيسية',
	);
}

/**
 * The fixed Arabic of a row, or the same text when nothing changes.
 *
 * @param string $english English.
 * @param string $arabic  Arabic now.
 * @return string
 */
function rasb_ar_fix_text( $english, $arabic ) {
	$plain = strtolower( trim( wp_strip_all_tags( $english ) ) );
	$exact = rasb_ar_fix_exact();
	if ( isset( $exact[ $plain ] ) ) {
		return $exact[ $plain ];
	}
	$new = $arabic;
	// Deposit: تأمين (security deposit), never إيداع / وديعة.
	if ( preg_match( '/deposit/i', $english ) ) {
		$new = str_replace( array( 'الإيداع', 'إيداع', 'الوديعة', 'وديعة', 'العربون', 'عربون' ), array( 'التأمين', 'تأمين', 'التأمين', 'تأمين', 'التأمين', 'تأمين' ), $new );
	}
	// Prices: "฿2,000" as in the English, not "2000 بات تايلندي".
	if ( preg_match_all( '/฿\s?([\d,]+)/u', $english, $m ) && false === strpos( $new, '฿' ) ) {
		$i   = 0;
		$new = preg_replace_callback(
			'/([\d٠-٩][\d٠-٩,٬.]*)\s*(?:بات تايلندي|باتًا تايلنديًا|بات تايلاندي|بات)/u',
			static function () use ( $m, &$i ) {
				$v = $m[1][ min( $i, count( $m[1] ) - 1 ) ];
				++$i;
				return '฿' . $v;
			},
			$new
		);
	}
	return $new;
}

/**
 * Arabic TranslatePress tables with a "translated" column.
 *
 * @return string[]
 */
function rasb_ar_fix_tables() {
	global $wpdb;
	$out = array();
	foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'trp_' ) . '%' ) ) as $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( preg_match( '/_ar$/', $table ) && $wpdb->get_var( 'SHOW COLUMNS FROM `' . esc_sql( $table ) . "` LIKE 'translated'" ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
			$out[] = $table;
		}
	}
	return $out;
}

/**
 * Rows to fix: key => row.
 *
 * @return array<string,array{table:string,id:int,original:string,old:string,new:string,status:int}>
 */
function rasb_ar_fix_rows() {
	global $wpdb;
	$rows = array();
	foreach ( rasb_ar_fix_tables() as $i => $table ) {
		$found = $wpdb->get_results( "SELECT id, original, translated, status FROM `" . esc_sql( $table ) . "` WHERE translated <> '' AND ( LOWER(TRIM(original)) IN ('call','home') OR original LIKE '%deposit%' OR original LIKE '%฿%' )" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		foreach ( (array) $found as $r ) {
			$new = rasb_ar_fix_text( (string) $r->original, (string) $r->translated );
			if ( $new !== (string) $r->translated ) {
				$rows[ 't' . $i . '-' . (int) $r->id ] = array( 'table' => $table, 'id' => (int) $r->id, 'original' => (string) $r->original, 'old' => (string) $r->translated, 'new' => $new, 'status' => (int) $r->status );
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
function rasb_ar_fix_handle() {
	global $wpdb;
	if ( ! isset( $_POST['rasb_ar_fix_apply'] ) && ! isset( $_POST['rasb_ar_fix_undo'] ) ) {
		return array();
	}
	check_admin_referer( 'rasb_ar_fix', 'rasb_ar_fix_nonce' );
	$backup = (array) get_option( RASB_AR_FIX_BACKUP, array() );
	if ( isset( $_POST['rasb_ar_fix_undo'] ) ) {
		foreach ( $backup as $item ) {
			if ( 0 === strpos( (string) $item['table'], $wpdb->prefix . 'trp_' ) ) {
				$wpdb->update( $item['table'], array( 'translated' => $item['old'], 'status' => (int) $item['status'] ), array( 'id' => (int) $item['id'] ), array( '%s', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
		delete_option( RASB_AR_FIX_BACKUP );
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'trp' );
		}
		/* translators: %d: rows. */
		return array( sprintf( __( '%d rows put back.', 'rasb' ), count( $backup ) ) );
	}
	$done = 0;
	foreach ( rasb_ar_fix_rows() as $key => $row ) {
		if ( ! isset( $backup[ $key ] ) ) {
			$backup[ $key ] = array( 'table' => $row['table'], 'id' => $row['id'], 'old' => $row['old'], 'status' => $row['status'] );
		}
		$wpdb->update( $row['table'], array( 'translated' => $row['new'], 'status' => 2 ), array( 'id' => $row['id'] ), array( '%s', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		++$done;
	}
	update_option( RASB_AR_FIX_BACKUP, $backup, false );
	if ( function_exists( 'wp_cache_flush_group' ) ) {
		wp_cache_flush_group( 'trp' );
	}
	/* translators: %d: rows. */
	return array( sprintf( __( '%d Arabic texts fixed.', 'rasb' ), $done ) );
}

/**
 * The Tools page section.
 *
 * @param string[] $lines Result lines.
 */
function rasb_ar_fix_section( $lines ) {
	$show   = $lines || isset( $_POST['rasb_ar_fix_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
	$backup = (array) get_option( RASB_AR_FIX_BACKUP, array() );
	?>
	<h3 id="rasb-ar-fix"><?php esc_html_e( 'Arabic fixes (client, 16 Dec 2026)', 'rasb' ); ?></h3>
	<p><?php esc_html_e( 'Call = اتصل · Home = الرئيسية · deposit = تأمين (not إيداع / وديعة) · prices as ฿2,000 like the English. Fixed rows become human reviewed. Backup + Undo.', 'rasb' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline"><?php foreach ( $lines as $rasb_line ) : ?><p><?php echo esc_html( $rasb_line ); ?></p><?php endforeach; ?><p><strong><?php esc_html_e( 'Purge Breeze + Object Cache now.', 'rasb' ); ?></strong></p></div>
	<?php endif; ?>
	<form method="post" action="#rasb-ar-fix">
		<?php wp_nonce_field( 'rasb_ar_fix', 'rasb_ar_fix_nonce' ); ?>
		<?php if ( ! $show ) : ?>
			<?php submit_button( __( 'Preview Arabic fixes', 'rasb' ), 'secondary', 'rasb_ar_fix_preview', false ); ?>
		<?php else : ?>
			<?php $rows = rasb_ar_fix_rows(); ?>
			<p id="rasb-ar-fix-count">
				<?php
				/* translators: %d: rows. */
				echo esc_html( sprintf( __( '%d Arabic texts to fix.', 'rasb' ), count( $rows ) ) );
				?>
			</p>
			<?php if ( $rows ) : ?>
				<table class="widefat striped" id="rasb-ar-fix-table">
					<thead><tr><th><?php esc_html_e( 'English', 'rasb' ); ?></th><th><?php esc_html_e( 'Arabic now', 'rasb' ); ?></th><th><?php esc_html_e( 'Fixed Arabic', 'rasb' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $rows as $rasb_row ) : ?>
							<tr>
								<td><?php echo esc_html( mb_substr( wp_strip_all_tags( $rasb_row['original'] ), 0, 160 ) ); ?></td>
								<td dir="rtl" lang="ar"><?php echo esc_html( mb_substr( wp_strip_all_tags( $rasb_row['old'] ), 0, 160 ) ); ?></td>
								<td dir="rtl" lang="ar"><?php echo esc_html( mb_substr( wp_strip_all_tags( $rasb_row['new'] ), 0, 160 ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><?php submit_button( __( 'Apply', 'rasb' ), 'primary', 'rasb_ar_fix_apply', false ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( $backup ) : ?>
			<p>
				<?php
				/* translators: %d: rows. */
				submit_button( sprintf( __( 'Undo (%d rows)', 'rasb' ), count( $backup ) ), 'secondary', 'rasb_ar_fix_undo', false );
				?>
			</p>
		<?php endif; ?>
	</form>
	<?php
}
