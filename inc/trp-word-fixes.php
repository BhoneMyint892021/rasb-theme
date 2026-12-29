<?php
/**
 * Word fixes in the 6 other languages (languages step 11, client 16 Dec 2026).
 *
 * Google picked the wrong meaning for words a customer acts on (Home = "a
 * house", Book = "a book", Menu = "food menu", Close = "near", bike =
 * "bicycle"). Tools → RASB tools → "Word fixes (6 languages)": Preview →
 * Apply → Undo on the TranslatePress tables of ar, de, it, es, fr, ja (page
 * text + theme / plugin strings):
 * - exact texts (menu, buttons, class tabs) => the word of the client's list;
 * - bike = motorbike, never bicycle (texts whose English says bike / scooter);
 * - deposit = the rental deposit word (Caution, Cauzione, 保証金, تأمين);
 * - prices as in the English ("฿2,000", not "2.000 Baht" / "2 000 ฿").
 * Rule (client): a text that is also a page title or an SEO title (Rank Math)
 * is listed and NOT changed. Fixed rows become human reviewed. Backup + Undo.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

const RASB_WORD_FIX_BACKUP = 'rasb_trp_word_fixes_backup';

/**
 * Language of a TranslatePress table suffix.
 *
 * @return array<string,string> Table suffix => short code.
 */
function rasb_word_fix_langs() {
	return array(
		'ar'    => 'ar',
		'de_de' => 'de',
		'it_it' => 'it',
		'es_es' => 'es',
		'fr_fr' => 'fr',
		'ja'    => 'ja',
	);
}

/**
 * Exact texts: English (lower case) => [language => fixed text].
 *
 * @return array<string,array<string,string>>
 */
function rasb_word_fix_exact() {
	return array(
		'home'               => array( 'ar' => 'الرئيسية', 'de' => 'Startseite', 'it' => 'Home', 'es' => 'Inicio', 'fr' => 'Accueil', 'ja' => 'ホーム' ),
		'about'              => array( 'ar' => 'من نحن', 'de' => 'Über uns', 'it' => 'Chi siamo', 'ja' => '会社概要' ),
		'policy'             => array( 'ar' => 'الشروط', 'de' => 'Richtlinien', 'it' => 'Condizioni', 'es' => 'Condiciones', 'fr' => 'Conditions' ),
		'faq'                => array( 'ar' => 'الأسئلة الشائعة' ),
		'menu'               => array( 'ar' => 'القائمة', 'de' => 'Menü' ),
		'book'               => array( 'ar' => 'احجز', 'de' => 'Buchen', 'it' => 'Prenota', 'es' => 'Reservar', 'fr' => 'Réserver', 'ja' => '予約' ),
		'details'            => array( 'fr' => 'Détails', 'ja' => '詳細' ),
		'close'              => array( 'ar' => 'إغلاق', 'it' => 'Chiudi', 'es' => 'Cerrar', 'ja' => '閉じる' ),
		'call'               => array( 'ar' => 'اتصل', 'de' => 'Anrufen', 'it' => 'Chiama', 'fr' => 'Appeler' ),
		'professional'       => array( 'de' => 'Professionell' ),
		'pick-up'            => array( 'fr' => 'Retrait', 'ja' => '受け取り' ),
		'return'             => array( 'de' => 'Rückgabe', 'ja' => '返却' ),
		'automatic scooters' => array( 'es' => 'Scooters automáticos' ),
		'big scooters'       => array( 'it' => 'Scooter grandi', 'es' => 'Scooters grandes' ),
		'big scooter'        => array( 'it' => 'Scooter grande', 'es' => 'Scooter grande' ),
		'manual bikes'       => array( 'de' => 'Motorräder mit Schaltung', 'it' => 'Moto con cambio manuale', 'es' => 'Motos con cambio manual', 'fr' => 'Motos à boîte manuelle' ),
		'manual bike'        => array( 'de' => 'Motorrad mit Schaltung', 'it' => 'Moto con cambio manuale', 'es' => 'Moto con cambio manual', 'fr' => 'Moto à boîte manuelle' ),
		'touring bikes'      => array( 'de' => 'Tourenmotorräder', 'it' => 'Moto da turismo', 'es' => 'Motos de turismo', 'fr' => 'Motos de tourisme' ),
		'touring bike'       => array( 'de' => 'Tourenmotorrad', 'it' => 'Moto da turismo', 'es' => 'Moto de turismo', 'fr' => 'Moto de tourisme' ),
	);
}

/**
 * Bike = motorbike, never bicycle: [pattern => replacement] per language
 * (used when the English says bike, motorbike, motorcycle or scooter).
 *
 * @return array<string,array<string,string>>
 */
function rasb_word_fix_bicycle() {
	return array(
		'de' => array( '/Tourenräder/u' => 'Tourenmotorräder', '/Fahrräder/u' => 'Motorräder', '/Fahrrad/u' => 'Motorrad' ),
		'it' => array( '/\bBiciclette\b/u' => 'Moto', '/\bbiciclette\b/u' => 'moto', '/\bBicicletta\b/u' => 'Moto', '/\bbicicletta\b/u' => 'moto', '/\bBici\b/u' => 'Moto', '/\bbici\b/u' => 'moto', '/\bMonopattini\b/u' => 'Scooter', '/\bmonopattini\b/u' => 'scooter', '/\bMonopattino\b/u' => 'Scooter', '/\bmonopattino\b/u' => 'scooter' ),
		'es' => array( '/\bBicicletas\b/u' => 'Motos', '/\bbicicletas\b/u' => 'motos', '/\bBicicleta\b/u' => 'Moto', '/\bbicicleta\b/u' => 'moto', '/\bPatinetes\b/u' => 'Scooters', '/\bpatinetes\b/u' => 'scooters', '/\bPatinete\b/u' => 'Scooter', '/\bpatinete\b/u' => 'scooter' ),
		'fr' => array( '/Vélos/u' => 'Motos', '/vélos/u' => 'motos', '/Vélo/u' => 'Moto', '/vélo/u' => 'moto', '/\b(M|m)otos manuels\b/u' => '$1otos à boîte manuelle', '/\b(M|m)oto manuel\b/u' => '$1oto à boîte manuelle' ),
		'ja' => array( '/自転車/u' => 'バイク' ),
		'ar' => array( '/الدراجات الهوائية/u' => 'الدراجات النارية', '/الدراجة الهوائية/u' => 'الدراجة النارية', '/دراجات هوائية/u' => 'دراجات نارية', '/دراجة هوائية/u' => 'دراجة نارية' ),
	);
}

/**
 * Deposit = the rental deposit word: [pattern => replacement] per language
 * (used when the English says deposit). The right phrases are kept.
 *
 * @return array<string,array<string,string>>
 */
function rasb_word_fix_deposit() {
	return array(
		'de' => array( '/Anzahlung/u' => 'Kaution', '/anzahlung/u' => 'kaution' ),
		'fr' => array( '/Dépôt(?! de garantie)/u' => 'Caution', '/dépôt(?! de garantie)/u' => 'caution' ),
		'it' => array( '/Deposito(?! cauzionale)/u' => 'Cauzione', '/deposito(?! cauzionale)/u' => 'cauzione' ),
		'ja' => array( '/預かり金/u' => '保証金' ),
		'ar' => array( '/الإيداع/u' => 'التأمين', '/إيداع/u' => 'تأمين', '/الوديعة/u' => 'التأمين', '/وديعة/u' => 'تأمين', '/أودع/u' => 'تأمين' ),
	);
}

/**
 * Prices as in the English: each "฿N" of the English, written in the
 * translation as "2.000 Baht", "2 000 ฿", "2,000バーツ", "2000 بات"… becomes "฿N".
 *
 * @param string $english English.
 * @param string $text    Translation.
 * @return string
 */
function rasb_word_fix_prices( $english, $text ) {
	if ( ! preg_match_all( '/฿\s?(\d[\d,]*)/u', $english, $m ) ) {
		return $text;
	}
	$cur = '(?:฿|THB|Baht|baht|バーツ|بات تايلندي|باتًا تايلنديًا|بات تايلاندي|بات)';
	foreach ( array_unique( $m[1] ) as $amount ) {
		$digits = str_replace( ',', '', $amount );
		$num    = implode( '[\s.,٬\x{202F}\x{00A0}]?', str_split( $digits ) );
		$pretty = '฿' . number_format( (int) $digits, 0, '.', ',' );
		// "฿ 2.000", "2.000 ฿", "2 000 Baht", "2,000バーツ"… (a currency mark before or after).
		$text = preg_replace( '/(?:' . $cur . '\s?)(?<!\d)' . $num . '(?!\d)(?:\s?' . $cur . ')?|(?<![\d฿])' . $num . '(?!\d)\s?' . $cur . '/u', $pretty, $text );
	}
	return $text;
}

/**
 * The fixed text of a row, or the same text.
 *
 * @param string $lang    Short language code.
 * @param string $english English.
 * @param string $text    Translation now.
 * @return string
 */
function rasb_word_fix_text( $lang, $english, $text ) {
	$plain = strtolower( trim( wp_strip_all_tags( $english ) ) );
	$exact = rasb_word_fix_exact();
	if ( isset( $exact[ $plain ][ $lang ] ) ) {
		return $exact[ $plain ][ $lang ];
	}
	$new = $text;
	if ( preg_match( '/\b(bikes?|motorbikes?|motorcycles?|scooters?)\b/i', $english ) ) {
		foreach ( rasb_word_fix_bicycle()[ $lang ] ?? array() as $pattern => $to ) {
			$new = preg_replace( $pattern, $to, $new );
		}
	}
	if ( preg_match( '/deposit/i', $english ) ) {
		foreach ( rasb_word_fix_deposit()[ $lang ] ?? array() as $pattern => $to ) {
			$new = preg_replace( $pattern, $to, $new );
		}
	}
	return rasb_word_fix_prices( $english, (string) $new );
}

/**
 * Titles whose translation was made on staging (not on live, checked 16 Dec
 * 2026 11:20): client allows fixing these ("language|english title", lower case).
 *
 * @return string[]
 */
function rasb_word_fix_staging_titles() {
	return array(
		'de|10 tips to hire a bike in bangkok',
		'de|rent a bike bangkok',
		'es|hire bike bangkok: insider tips for a great experience 2024',
		'es|10 tips to hire a bike in bangkok',
		'es|rent a bike bangkok',
		'es|our-scooters',
		'it|hire bike bangkok: insider tips for a great experience 2024',
		'it|bikes for monthly rent in bangkok: your guide to exploring bangkok on two wheels',
		'it|10 tips to hire a bike in bangkok',
		'it|rent a bike bangkok',
	);
}

/**
 * Page titles and SEO titles (lower case), not changed (the client's rule).
 *
 * @return array<string,string> Lower-case title => where.
 */
function rasb_word_fix_titles() {
	global $wpdb;
	static $titles = null;
	if ( null !== $titles ) {
		return $titles;
	}
	$titles = array();
	foreach ( (array) $wpdb->get_col( "SELECT post_title FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','private') AND post_type IN ('page','post','product') AND post_title <> ''" ) as $t ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$titles[ strtolower( trim( wp_strip_all_tags( $t ) ) ) ] = 'page title';
	}
	foreach ( (array) $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = 'rank_math_title' AND meta_value <> ''" ) as $t ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$titles[ strtolower( trim( wp_strip_all_tags( $t ) ) ) ] = 'SEO title';
	}
	return $titles;
}

/**
 * TranslatePress tables of the 6 languages: table => short code.
 *
 * @return array<string,string>
 */
function rasb_word_fix_tables() {
	global $wpdb;
	$out   = array();
	$langs = rasb_word_fix_langs();
	foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'trp_' ) . '%' ) ) as $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! preg_match( '/^' . preg_quote( $wpdb->prefix, '/' ) . 'trp_(dictionary_[a-z_]+?|gettext)_(ar|de_de|it_it|es_es|fr_fr|ja)$/', $table, $m ) ) {
			continue;
		}
		if ( $wpdb->get_var( 'SHOW COLUMNS FROM `' . esc_sql( $table ) . "` LIKE 'translated'" ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
			$out[ $table ] = $langs[ $m[2] ];
		}
	}
	return $out;
}

/**
 * Rows to fix, and rows skipped because they are titles.
 *
 * @return array{fix:array<string,array>,skip:array<int,array>}
 */
function rasb_word_fix_rows() {
	global $wpdb;
	$fix    = array();
	$skip   = array();
	$titles = rasb_word_fix_titles();
	$keys   = "'" . implode( "','", array_map( 'esc_sql', array_keys( rasb_word_fix_exact() ) ) ) . "'";
	foreach ( rasb_word_fix_tables() as $table => $lang ) {
		$found = $wpdb->get_results( 'SELECT id, original, translated, status FROM `' . esc_sql( $table ) . "` WHERE translated <> '' AND ( LOWER(TRIM(original)) IN ($keys) OR original LIKE '%deposit%' OR original LIKE '%฿%' OR original REGEXP '[[:<:]](bikes?|motorbikes?|motorcycles?|scooters?)[[:>:]]' )" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( null === $found && $wpdb->last_error ) {
			// MySQL 8 has no [[:<:]]: same query with \b.
			$found = $wpdb->get_results( 'SELECT id, original, translated, status FROM `' . esc_sql( $table ) . "` WHERE translated <> '' AND ( LOWER(TRIM(original)) IN ($keys) OR original LIKE '%deposit%' OR original LIKE '%฿%' OR original REGEXP '\\\\b(bikes?|motorbikes?|motorcycles?|scooters?)\\\\b' )" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		foreach ( (array) $found as $r ) {
			$new = rasb_word_fix_text( $lang, (string) $r->original, (string) $r->translated );
			if ( $new === (string) $r->translated ) {
				continue;
			}
			$row   = array( 'table' => $table, 'lang' => $lang, 'id' => (int) $r->id, 'original' => (string) $r->original, 'old' => (string) $r->translated, 'new' => $new, 'status' => (int) $r->status );
			$plain = strtolower( trim( wp_strip_all_tags( (string) $r->original ) ) );
			if ( isset( $titles[ $plain ] ) && ! in_array( $lang . '|' . $plain, rasb_word_fix_staging_titles(), true ) ) {
				$row['why'] = $titles[ $plain ];
				$skip[]     = $row;
				continue;
			}
			$fix[ $lang . '-' . md5( $table ) . '-' . (int) $r->id ] = $row;
		}
	}
	return array( 'fix' => $fix, 'skip' => $skip );
}

/**
 * Handles Apply / Undo (called by the Tools page).
 *
 * @return string[] Result lines.
 */
function rasb_word_fix_handle() {
	global $wpdb;
	if ( ! isset( $_POST['rasb_word_fix_apply'] ) && ! isset( $_POST['rasb_word_fix_undo'] ) ) {
		return array();
	}
	check_admin_referer( 'rasb_word_fix', 'rasb_word_fix_nonce' );
	$backup = (array) get_option( RASB_WORD_FIX_BACKUP, array() );
	if ( isset( $_POST['rasb_word_fix_undo'] ) ) {
		foreach ( $backup as $item ) {
			if ( 0 === strpos( (string) $item['table'], $wpdb->prefix . 'trp_' ) ) {
				$wpdb->update( $item['table'], array( 'translated' => $item['old'], 'status' => (int) $item['status'] ), array( 'id' => (int) $item['id'] ), array( '%s', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
		delete_option( RASB_WORD_FIX_BACKUP );
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'trp' );
		}
		/* translators: %d: rows. */
		return array( sprintf( __( '%d rows put back.', 'rasb' ), count( $backup ) ) );
	}
	$rows = rasb_word_fix_rows();
	$done = 0;
	foreach ( $rows['fix'] as $key => $row ) {
		if ( ! isset( $backup[ $key ] ) ) {
			$backup[ $key ] = array( 'table' => $row['table'], 'id' => $row['id'], 'old' => $row['old'], 'status' => $row['status'] );
		}
		$wpdb->update( $row['table'], array( 'translated' => $row['new'], 'status' => 2 ), array( 'id' => $row['id'] ), array( '%s', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		++$done;
	}
	update_option( RASB_WORD_FIX_BACKUP, $backup, false );
	if ( function_exists( 'wp_cache_flush_group' ) ) {
		wp_cache_flush_group( 'trp' );
	}
	/* translators: 1: rows fixed, 2: titles not changed. */
	return array( sprintf( __( '%1$d texts fixed; %2$d page or SEO titles listed and not changed.', 'rasb' ), $done, count( $rows['skip'] ) ) );
}

/**
 * The Tools page section.
 *
 * @param string[] $lines Result lines.
 */
function rasb_word_fix_section( $lines ) {
	$show   = $lines || isset( $_POST['rasb_word_fix_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
	$backup = (array) get_option( RASB_WORD_FIX_BACKUP, array() );
	?>
	<h3 id="rasb-word-fix"><?php esc_html_e( 'Word fixes (ar, de, it, es, fr, ja)', 'rasb' ); ?></h3>
	<p><?php esc_html_e( 'Step 11 (client, 16 Dec 2026): menu and button words, bike = motorbike (never bicycle), the rental deposit word, prices as ฿2,000. Page titles and SEO titles are listed and not changed. Fixed rows become human reviewed. Cloudways backup first; Undo puts every row back.', 'rasb' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline"><?php foreach ( $lines as $rasb_line ) : ?><p><?php echo esc_html( $rasb_line ); ?></p><?php endforeach; ?><p><strong><?php esc_html_e( 'Purge Breeze + Object Cache now.', 'rasb' ); ?></strong></p></div>
	<?php endif; ?>
	<form method="post" action="#rasb-word-fix">
		<?php wp_nonce_field( 'rasb_word_fix', 'rasb_word_fix_nonce' ); ?>
		<?php if ( ! $show ) : ?>
			<?php submit_button( __( 'Preview word fixes', 'rasb' ), 'secondary', 'rasb_word_fix_preview', false ); ?>
		<?php else : ?>
			<?php
			$rows  = rasb_word_fix_rows();
			$count = array();
			foreach ( $rows['fix'] as $r ) {
				$count[ $r['lang'] ] = ( $count[ $r['lang'] ] ?? 0 ) + 1;
			}
			?>
			<p id="rasb-word-fix-count">
				<?php
				/* translators: 1: rows to fix, 2: per language, 3: titles not changed. */
				echo esc_html( sprintf( __( '%1$d texts to fix (%2$s) · %3$d page / SEO titles not changed.', 'rasb' ), count( $rows['fix'] ), implode( ', ', array_map( static function ( $l, $n ) { return $l . ' ' . $n; }, array_keys( $count ), $count ) ), count( $rows['skip'] ) ) );
				?>
			</p>
			<?php if ( $rows['skip'] ) : ?>
				<h4><?php esc_html_e( 'Page / SEO titles: not changed (client)', 'rasb' ); ?></h4>
				<table class="widefat striped" id="rasb-word-fix-skip">
					<thead><tr><th><?php esc_html_e( 'Language', 'rasb' ); ?></th><th><?php esc_html_e( 'English', 'rasb' ); ?></th><th><?php esc_html_e( 'Now', 'rasb' ); ?></th><th><?php esc_html_e( 'Would be', 'rasb' ); ?></th><th><?php esc_html_e( 'Why', 'rasb' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $rows['skip'] as $rasb_row ) : ?>
							<tr><td><?php echo esc_html( $rasb_row['lang'] ); ?></td><td><?php echo esc_html( mb_substr( wp_strip_all_tags( $rasb_row['original'] ), 0, 80 ) ); ?></td><td><?php echo esc_html( mb_substr( wp_strip_all_tags( $rasb_row['old'] ), 0, 80 ) ); ?></td><td><?php echo esc_html( mb_substr( wp_strip_all_tags( $rasb_row['new'] ), 0, 80 ) ); ?></td><td><?php echo esc_html( $rasb_row['why'] ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
			<?php if ( $rows['fix'] ) : ?>
				<h4><?php esc_html_e( 'Texts to fix', 'rasb' ); ?></h4>
				<table class="widefat striped" id="rasb-word-fix-table">
					<thead><tr><th><?php esc_html_e( 'Language', 'rasb' ); ?></th><th><?php esc_html_e( 'English', 'rasb' ); ?></th><th><?php esc_html_e( 'Now', 'rasb' ); ?></th><th><?php esc_html_e( 'Fixed', 'rasb' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $rows['fix'] as $rasb_row ) : ?>
							<tr><td><?php echo esc_html( $rasb_row['lang'] ); ?></td><td><?php echo esc_html( mb_substr( wp_strip_all_tags( $rasb_row['original'] ), 0, 120 ) ); ?></td><td><?php echo esc_html( mb_substr( wp_strip_all_tags( $rasb_row['old'] ), 0, 160 ) ); ?></td><td><?php echo esc_html( mb_substr( wp_strip_all_tags( $rasb_row['new'] ), 0, 160 ) ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><?php submit_button( __( 'Apply', 'rasb' ), 'primary', 'rasb_word_fix_apply', false ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( $backup ) : ?>
			<p>
				<?php
				/* translators: %d: rows. */
				submit_button( sprintf( __( 'Undo (%d rows)', 'rasb' ), count( $backup ) ), 'secondary', 'rasb_word_fix_undo', false );
				?>
			</p>
		<?php endif; ?>
	</form>
	<?php
}
