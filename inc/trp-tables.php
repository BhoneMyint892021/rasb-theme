<?php
/**
 * Tools > RASB tools > "TranslatePress tables" (read-only).
 *
 * client, 15 Dec 2026 (languages version A, steps 2 and 7): the row count of
 * every TranslatePress table (prefix + "trp_"), so the translations Google
 * already ranks (fr, de, ar, it, es, ja) can be counted before the old
 * TranslatePress Business copy is deleted and again after the paid plugin is
 * installed. Only SHOW TABLES and SELECT COUNT(*): nothing is changed.
 * Admins only; loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Row count of every TranslatePress table.
 *
 * @return array<string,int> Table name => rows.
 */
function rasb_trp_table_counts() {
	global $wpdb;
	$like   = $wpdb->esc_like( $wpdb->prefix . 'trp_' ) . '%';
	$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$out    = array();
	foreach ( (array) $tables as $table ) {
		if ( ! preg_match( '/^[A-Za-z0-9_]+$/', (string) $table ) ) {
			continue;
		}
		$out[ $table ] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from SHOW TABLES, checked above.
	}
	ksort( $out );
	return $out;
}

/**
 * The section on the tools page.
 */
function rasb_trp_tables_section() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$show = isset( $_GET['rasb_trp_tables'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only.
	?>
	<hr>
	<h2 id="rasb-trp-tables"><?php esc_html_e( 'TranslatePress tables (row counts, read-only)', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Counts the rows of every TranslatePress table (translations per language). Used before and after the TranslatePress change (client, 15 Dec 2026): the counts for fr, de, ar, it, es and ja must stay the same. Nothing is changed.', 'rasb' ); ?></p>
	<form method="get" action="<?php echo esc_url( admin_url( 'tools.php' ) ); ?>#rasb-trp-tables">
		<input type="hidden" name="page" value="rasb-tools">
		<input type="hidden" name="rasb_trp_tables" value="1">
		<?php submit_button( __( 'Count rows', 'rasb' ), 'secondary', '', false ); ?>
	</form>
	<?php
	if ( ! $show ) {
		return;
	}
	$counts = rasb_trp_table_counts();
	if ( ! $counts ) {
		echo '<p>' . esc_html__( 'No TranslatePress table found.', 'rasb' ) . '</p>';
		return;
	}
	$watch = '/_(fr_fr|de_de|ar|it_it|es_es|ja)$/';
	echo '<p>' . esc_html( sprintf( /* translators: 1: date and time, 2: number of tables */ __( 'Counted %1$s (Bangkok time): %2$d tables.', 'rasb' ), wp_date( 'j M Y, H:i:s' ), count( $counts ) ) ) . '</p>';
	echo '<table class="widefat striped" style="max-width:720px"><thead><tr><th>' . esc_html__( 'Table', 'rasb' ) . '</th><th style="text-align:right">' . esc_html__( 'Rows', 'rasb' ) . '</th><th>' . esc_html__( 'Language kept (client)', 'rasb' ) . '</th></tr></thead><tbody>';
	foreach ( $counts as $table => $rows ) {
		$kept = preg_match( $watch, $table ) ? '✔' : '';
		printf( '<tr><td><code>%1$s</code></td><td style="text-align:right">%2$s</td><td>%3$s</td></tr>', esc_html( $table ), esc_html( number_format_i18n( $rows ) ), esc_html( $kept ) );
	}
	echo '</tbody></table>';
	rasb_trp_slug_list();
}

/**
 * Read-only list of the SEO Pack slug tables (client, 15 Dec 2026: the slug
 * translations made by "Automatically translate slugs"). SELECT only.
 */
function rasb_trp_slug_list() {
	global $wpdb;
	$orig_t = $wpdb->prefix . 'trp_slug_originals';
	$tr_t   = $wpdb->prefix . 'trp_slug_translations';
	if ( $orig_t !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $orig_t ) ) || $tr_t !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tr_t ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return;
	}
	$originals = $wpdb->get_results( "SELECT * FROM `{$orig_t}` LIMIT 500", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table names.
	$rows      = $wpdb->get_results( "SELECT * FROM `{$tr_t}` LIMIT 500", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table names.
	$by_id     = array();
	foreach ( (array) $originals as $o ) {
		$by_id[ (string) ( $o['id'] ?? '' ) ] = $o;
	}
	echo '<h3 id="rasb-trp-slugs">' . esc_html__( 'Slug translations (SEO Pack, read-only)', 'rasb' ) . '</h3>';
	echo '<p>' . esc_html( sprintf( /* translators: 1: originals, 2: translations */ __( '%1$d original slugs, %2$d translations.', 'rasb' ), count( (array) $originals ), count( (array) $rows ) ) ) . '</p>';
	echo '<table class="widefat striped" id="rasb-trp-slug-table"><thead><tr><th>#</th><th>' . esc_html__( 'Language', 'rasb' ) . '</th><th>' . esc_html__( 'English slug', 'rasb' ) . '</th><th>' . esc_html__( 'Translated slug', 'rasb' ) . '</th><th>' . esc_html__( 'Other columns', 'rasb' ) . '</th></tr></thead><tbody>';
	foreach ( (array) $rows as $r ) {
		$oid  = (string) ( $r['original_id'] ?? '' );
		$o    = $by_id[ $oid ] ?? array();
		$orig = $o['original'] ?? ( $o['slug'] ?? '' );
		$lang = $r['language'] ?? ( $r['lang'] ?? '' );
		$tr   = $r['translated'] ?? ( $r['translation'] ?? '' );
		$rest = array();
		foreach ( $r as $k => $v ) {
			if ( ! in_array( $k, array( 'original_id', 'language', 'lang', 'translated', 'translation' ), true ) ) {
				$rest[] = $k . '=' . $v;
			}
		}
		foreach ( $o as $k => $v ) {
			if ( ! in_array( $k, array( 'id', 'original', 'slug' ), true ) ) {
				$rest[] = 'original.' . $k . '=' . $v;
			}
		}
		printf( '<tr><td>%1$s</td><td>%2$s</td><td><code>%3$s</code></td><td><code>%4$s</code></td><td><small>%5$s</small></td></tr>', esc_html( (string) ( $r['id'] ?? '' ) ), esc_html( (string) $lang ), esc_html( urldecode( (string) $orig ) ), esc_html( urldecode( (string) $tr ) ), esc_html( implode( ' · ', $rest ) ) );
	}
	echo '</tbody></table>';
}
