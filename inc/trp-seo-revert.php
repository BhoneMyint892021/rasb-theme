<?php
/**
 * Page titles and meta descriptions back to what live shows (rule 3, client 16 Dec 2026).
 *
 * The 16 Dec translation run translated some page titles / meta descriptions
 * that live still shows in English (or with live's own translation). The
 * comparison (live vs staging, th + fr, de, ar, it, es, ja) is saved in
 * inc/data/seo-revert.json: language, the staging text, the live text. This
 * tool finds the TranslatePress rows whose translation is the staging text and
 * puts back the live text (live = English → the row is emptied: TranslatePress
 * then shows the English). The 10 "bicycle" titles client OK'd are not in the
 * list. Tools → RASB tools: Preview → Apply → Undo (Cloudways backup first).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

const RASB_SEO_REVERT_BACKUP = 'rasb_trp_seo_revert_backup';

/**
 * The list (inc/data/seo-revert.json).
 *
 * @return array<int,array{lang:string,staging:string,live:string,url:string,field:string}>
 */
function rasb_seo_revert_list() {
	$saved = get_option( 'rasb_seo_revert_list' );
	if ( is_array( $saved ) && $saved ) {
		return $saved;
	}
	$file = get_template_directory() . '/inc/data/seo-revert.json';
	if ( ! is_readable( $file ) ) {
		return array();
	}
	$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	return is_array( $data ) ? $data : array();
}

/**
 * TranslatePress tables per short language code.
 *
 * @return array<string,string[]>
 */
function rasb_seo_revert_tables() {
	global $wpdb;
	$map = array( 'th' => 'th', 'ar' => 'ar', 'de_de' => 'de', 'it_it' => 'it', 'es_es' => 'es', 'fr_fr' => 'fr', 'ja' => 'ja' );
	$out = array();
	foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'trp_' ) . '%' ) ) as $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( preg_match( '/^' . preg_quote( $wpdb->prefix, '/' ) . 'trp_(dictionary_[a-z_]+?|gettext)_(th|ar|de_de|it_it|es_es|fr_fr|ja)$/', $table, $m ) ) {
			$out[ $map[ $m[2] ] ][] = $table;
		}
	}
	return $out;
}

/**
 * Rows to change, and list items with no row found.
 *
 * @return array{fix:array<string,array>,missing:array<int,array>}
 */
function rasb_seo_revert_rows() {
	global $wpdb;
	$tables  = rasb_seo_revert_tables();
	$fix     = array();
	$missing = array();
	foreach ( rasb_seo_revert_list() as $item ) {
		$found = false;
		$want  = array_unique( array( $item['staging'], esc_html( $item['staging'] ), htmlspecialchars( $item['staging'], ENT_QUOTES ) ) );
		foreach ( $tables[ $item['lang'] ] ?? array() as $table ) {
			$in   = implode( ',', array_fill( 0, count( $want ), '%s' ) );
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, original, translated, status FROM `' . esc_sql( $table ) . "` WHERE TRIM(translated) IN ($in)", $want ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( ! $rows ) {
				// Thai output has no spaces between words where the stored translation has some.
				$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, original, translated, status FROM `' . esc_sql( $table ) . "` WHERE REPLACE(translated, ' ', '') = %s", preg_replace( '/\s+/u', '', $item['staging'] ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
			foreach ( (array) $rows as $r ) {
				$found    = true;
				$original = html_entity_decode( (string) $r->original, ENT_QUOTES, 'UTF-8' );
				$english  = trim( $original ) === trim( $item['live'] );
				$fix[ md5( $table ) . '-' . (int) $r->id ] = array(
					'table'    => $table,
					'id'       => (int) $r->id,
					'lang'     => $item['lang'],
					'url'      => $item['url'],
					'field'    => $item['field'],
					'original' => (string) $r->original,
					'old'      => (string) $r->translated,
					'status'   => (int) $r->status,
					'new'      => $english ? '' : $item['live'],
					'newst'    => $english ? 0 : 2,
				);
			}
		}
		if ( ! $found ) {
			$missing[] = $item;
		}
	}
	return array( 'fix' => $fix, 'missing' => $missing );
}

/**
 * Apply / Undo.
 *
 * @return string[]
 */
function rasb_seo_revert_handle() {
	global $wpdb;
	if ( isset( $_POST['rasb_seo_revert_save'], $_POST['rasb_seo_revert_json'] ) ) {
		check_admin_referer( 'rasb_seo_revert', 'rasb_seo_revert_nonce' );
		$list = json_decode( wp_unslash( (string) $_POST['rasb_seo_revert_json'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON list, each field checked below.
		$keep = array();
		foreach ( (array) $list as $item ) {
			if ( is_array( $item ) && isset( $item['lang'], $item['staging'], $item['live'] ) && in_array( $item['lang'], array( 'th', 'ar', 'de', 'it', 'es', 'fr', 'ja' ), true ) ) {
				$keep[] = array(
					'lang'    => $item['lang'],
					'staging' => (string) $item['staging'],
					'live'    => (string) $item['live'],
					'url'     => sanitize_text_field( (string) ( $item['url'] ?? '' ) ),
					'field'   => sanitize_key( (string) ( $item['field'] ?? '' ) ),
				);
			}
		}
		update_option( 'rasb_seo_revert_list', $keep, false );
		/* translators: %d: items. */
		return array( sprintf( __( 'List saved: %d items (from the live vs staging comparison in the browser).', 'rasb' ), count( $keep ) ) );
	}
	if ( ! isset( $_POST['rasb_seo_revert_apply'] ) && ! isset( $_POST['rasb_seo_revert_undo'] ) ) {
		return array();
	}
	check_admin_referer( 'rasb_seo_revert', 'rasb_seo_revert_nonce' );
	$backup = (array) get_option( RASB_SEO_REVERT_BACKUP, array() );
	if ( isset( $_POST['rasb_seo_revert_undo'] ) ) {
		foreach ( $backup as $item ) {
			if ( 0 === strpos( (string) $item['table'], $wpdb->prefix . 'trp_' ) ) {
				$wpdb->update( $item['table'], array( 'translated' => $item['old'], 'status' => (int) $item['status'] ), array( 'id' => (int) $item['id'] ), array( '%s', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
		delete_option( RASB_SEO_REVERT_BACKUP );
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'trp' );
		}
		/* translators: %d: rows. */
		return array( sprintf( __( '%d rows put back.', 'rasb' ), count( $backup ) ) );
	}
	$rows = rasb_seo_revert_rows();
	$done = 0;
	foreach ( $rows['fix'] as $key => $row ) {
		if ( ! isset( $backup[ $key ] ) ) {
			$backup[ $key ] = array( 'table' => $row['table'], 'id' => $row['id'], 'old' => $row['old'], 'status' => $row['status'] );
		}
		$wpdb->update( $row['table'], array( 'translated' => $row['new'], 'status' => $row['newst'] ), array( 'id' => $row['id'] ), array( '%s', '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		++$done;
	}
	update_option( RASB_SEO_REVERT_BACKUP, $backup, false );
	if ( function_exists( 'wp_cache_flush_group' ) ) {
		wp_cache_flush_group( 'trp' );
	}
	/* translators: 1: rows, 2: list items with no row. */
	return array( sprintf( __( '%1$d rows set back to live; %2$d list items with no row found.', 'rasb' ), $done, count( $rows['missing'] ) ) );
}

/**
 * Tools page section.
 *
 * @param string[] $lines Result lines.
 */
function rasb_seo_revert_section( $lines ) {
	$show   = $lines || isset( $_POST['rasb_seo_revert_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
	$backup = (array) get_option( RASB_SEO_REVERT_BACKUP, array() );
	?>
	<h3 id="rasb-seo-revert"><?php esc_html_e( 'Titles and descriptions back to live (rule 3, client 16 Dec 2026)', 'rasb' ); ?></h3>
	<p>
		<?php
		/* translators: %d: list items. */
		echo esc_html( sprintf( __( 'Page titles / meta descriptions that differ from live after the 16 Dec translation run (th, fr, de, ar, it, es, ja): %d items in inc/data/seo-revert.json. The 10 "bicycle" titles client OK\'d are not in it. Cloudways backup first; Undo puts every row back.', 'rasb' ), count( rasb_seo_revert_list() ) ) );
		?>
	</p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline"><?php foreach ( $lines as $rasb_line ) : ?><p id="rasb-seo-revert-result"><?php echo esc_html( $rasb_line ); ?></p><?php endforeach; ?><p><strong><?php esc_html_e( 'Purge Breeze + Object Cache now.', 'rasb' ); ?></strong></p></div>
	<?php endif; ?>
	<form method="post" action="#rasb-seo-revert">
		<?php wp_nonce_field( 'rasb_seo_revert', 'rasb_seo_revert_nonce' ); ?>
		<textarea name="rasb_seo_revert_json" id="rasb-seo-revert-json" hidden></textarea>
		<button type="submit" name="rasb_seo_revert_save" id="rasb-seo-revert-save" value="1" hidden></button>
		<?php if ( ! $show ) : ?>
			<?php submit_button( __( 'Preview titles back to live', 'rasb' ), 'secondary', 'rasb_seo_revert_preview', false ); ?>
		<?php else : ?>
			<?php $rows = rasb_seo_revert_rows(); ?>
			<p id="rasb-seo-revert-count">
				<?php
				/* translators: 1: rows, 2: list items with no row. */
				echo esc_html( sprintf( __( '%1$d rows to set back · %2$d list items with no row found.', 'rasb' ), count( $rows['fix'] ), count( $rows['missing'] ) ) );
				?>
			</p>
			<table class="widefat striped" id="rasb-seo-revert-table">
				<thead><tr><th><?php esc_html_e( 'Language', 'rasb' ); ?></th><th><?php esc_html_e( 'Page', 'rasb' ); ?></th><th><?php esc_html_e( 'Field', 'rasb' ); ?></th><th><?php esc_html_e( 'Now (staging)', 'rasb' ); ?></th><th><?php esc_html_e( 'Back to (live)', 'rasb' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $rows['fix'] as $rasb_row ) : ?>
						<tr><td><?php echo esc_html( $rasb_row['lang'] ); ?></td><td><?php echo esc_html( $rasb_row['url'] ); ?></td><td><?php echo esc_html( $rasb_row['field'] ); ?></td><td><?php echo esc_html( mb_substr( $rasb_row['old'], 0, 120 ) ); ?></td><td><?php echo esc_html( '' === $rasb_row['new'] ? '(English) ' . mb_substr( html_entity_decode( $rasb_row['original'] ), 0, 110 ) : mb_substr( $rasb_row['new'], 0, 120 ) ); ?></td></tr>
					<?php endforeach; ?>
					<?php foreach ( $rows['missing'] as $rasb_item ) : ?>
						<tr><td><?php echo esc_html( $rasb_item['lang'] ); ?></td><td><?php echo esc_html( $rasb_item['url'] ); ?></td><td><?php echo esc_html( $rasb_item['field'] ); ?></td><td><?php echo esc_html( mb_substr( $rasb_item['staging'], 0, 120 ) ); ?></td><td><strong><?php esc_html_e( 'No TranslatePress row found', 'rasb' ); ?></strong></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $rows['fix'] ) : ?>
				<p><?php submit_button( __( 'Apply', 'rasb' ), 'primary', 'rasb_seo_revert_apply', false ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( $backup ) : ?>
			<p>
				<?php
				/* translators: %d: rows. */
				submit_button( sprintf( __( 'Undo (%d rows)', 'rasb' ), count( $backup ) ), 'secondary', 'rasb_seo_revert_undo', false );
				?>
			</p>
		<?php endif; ?>
	</form>
	<?php
}
