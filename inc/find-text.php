<?php
/**
 * Tools > "RASB tools" > "Find text" (0.7.7, client 24 Nov 2026), read-only.
 *
 * Finds one string (case-insensitive) everywhere it can be stored, any
 * status, English and Thai: posts of every type (title, text, excerpt),
 * post meta (Rank Math, ACF, Elementor data…), options (widgets,
 * Customizer / theme mods, plugin settings) and every TranslatePress table
 * (dictionary, gettext, other trp_ tables: original and Thai). Each hit
 * shows where it is and a short piece of text around it. Nothing is
 * changed.
 *
 * Admins only, loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Hits shown per place (posts, meta, options, each table). */
define( 'RASB_FIND_LIMIT', 50 );

/**
 * A short piece of text around the first hit.
 *
 * @param string $value Stored value.
 * @param string $text  Searched text.
 * @return string
 */
function rasb_find_snippet( $value, $text ) {
	$value = (string) $value;
	if ( is_serialized( $value ) ) {
		$value = str_replace( array( '\\u', '\\/' ), array( 'u', '/' ), $value );
	}
	$plain = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( str_replace( '<', ' <', $value ) ) ) );
	$pos   = mb_stripos( $plain, $text );
	if ( false === $pos ) {
		$plain = trim( (string) preg_replace( '/\s+/u', ' ', $value ) ); // The hit is in markup (a link, an attribute).
		$pos   = mb_stripos( $plain, $text );
	}
	if ( false === $pos ) {
		return mb_substr( $plain, 0, 160 );
	}
	$start = max( 0, $pos - 70 );
	return ( $start ? '… ' : '' ) . mb_substr( $plain, $start, mb_strlen( $text ) + 140 ) . ( mb_strlen( $plain ) > $start + mb_strlen( $text ) + 140 ? ' …' : '' );
}

/**
 * Every place a text is stored.
 *
 * @param string $text Text (3 characters or more).
 * @return array<int,array{where:string,what:string,id:string,status:string,lang:string,snippet:string,link:string}>
 */
function rasb_find_text( $text ) {
	global $wpdb;
	$like  = '%' . $wpdb->esc_like( $text ) . '%';
	$limit = (int) RASB_FIND_LIMIT;
	$hits  = array();
	$thai  = static function ( $value ) {
		return preg_match( '/[\x{0E00}-\x{0E7F}]/u', (string) $value ) ? 'TH' : 'EN';
	};

	// 1. Posts of every type and status (pages, posts, menus, popups, forms…).
	foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $field ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_type, post_status, post_title, {$field} AS value FROM {$wpdb->posts} WHERE {$field} LIKE %s ORDER BY post_type, ID LIMIT %d", $like, $limit ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( (array) $rows as $row ) {
			$hits[] = array(
				'where'   => 'posts · ' . $field,
				'what'    => $row->post_type . ': ' . $row->post_title,
				'id'      => (string) $row->ID,
				'status'  => (string) $row->post_status,
				'lang'    => $thai( $row->value ),
				'snippet' => rasb_find_snippet( $row->value, $text ),
				'link'    => in_array( $row->post_type, array( 'page', 'post' ), true ) ? (string) get_edit_post_link( (int) $row->ID, 'raw' ) : '',
			);
		}
	}

	// 2. Post meta (Rank Math title / description, ACF fields, Elementor data…).
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT m.meta_id, m.post_id, m.meta_key, m.meta_value, p.post_type, p.post_status, p.post_title FROM {$wpdb->postmeta} m LEFT JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_value LIKE %s ORDER BY m.post_id LIMIT %d", $like, $limit ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( (array) $rows as $row ) {
		$hits[] = array(
			'where'   => 'postmeta · ' . $row->meta_key,
			'what'    => $row->post_type . ': ' . $row->post_title,
			'id'      => (string) $row->post_id,
			'status'  => (string) $row->post_status,
			'lang'    => $thai( $row->meta_value ),
			'snippet' => rasb_find_snippet( $row->meta_value, $text ),
			'link'    => (string) get_edit_post_link( (int) $row->post_id, 'raw' ),
		);
	}

	// 3. Options: widgets, Customizer (theme_mods_*), plugin settings.
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_value LIKE %s AND option_name NOT LIKE %s ORDER BY option_name LIMIT %d", $like, $wpdb->esc_like( '_transient' ) . '%', $limit ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( (array) $rows as $row ) {
		$name = (string) $row->option_name;
		$kind = 0 === strpos( $name, 'widget_' ) || 'sidebars_widgets' === $name ? __( 'widget', 'rasb' ) : ( 0 === strpos( $name, 'theme_mods_' ) ? __( 'Customizer', 'rasb' ) : __( 'setting', 'rasb' ) );
		$hits[] = array(
			'where'   => 'options · ' . $name,
			'what'    => $kind,
			'id'      => $name,
			'status'  => '',
			'lang'    => $thai( $row->option_value ),
			'snippet' => rasb_find_snippet( $row->option_value, $text ),
			'link'    => 0 === strpos( $name, 'widget_' ) ? admin_url( 'widgets.php' ) : ( 0 === strpos( $name, 'theme_mods_' ) ? admin_url( 'customize.php' ) : '' ),
		);
	}

	// 4. TranslatePress tables (dictionary, gettext, others): English and Thai.
	foreach ( (array) $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'trp_' ) . '%' ) ) as $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$cols = (array) $wpdb->get_col( 'SHOW COLUMNS FROM `' . esc_sql( $table ) . '`' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		$find = array_values( array_intersect( array( 'original', 'translated' ), $cols ) );
		if ( ! $find || ! in_array( 'id', $cols, true ) ) {
			continue;
		}
		$where  = implode( ' OR ', array_map( static function ( $c ) { return '`' . $c . '` LIKE %s'; }, $find ) );
		$select = implode( ', ', array_map( static function ( $c ) { return '`' . $c . '`'; }, $find ) ) . ( in_array( 'status', $cols, true ) ? ', `status`' : '' );
		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT id, ' . $select . ' FROM `' . esc_sql( $table ) . '` WHERE ' . $where . ' LIMIT %d', array_merge( array_fill( 0, count( $find ), $like ), array( $limit ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
		foreach ( (array) $rows as $row ) {
			$original   = (string) ( $row->original ?? '' );
			$translated = (string) ( $row->translated ?? '' );
			$in_th      = '' !== $translated && false !== mb_stripos( $translated, $text );
			$hits[]     = array(
				'where'   => $table . ' · ' . ( $in_th ? 'translated' : 'original' ),
				'what'    => $in_th ? __( 'Thai translation', 'rasb' ) : __( 'English original', 'rasb' ) . ( '' !== $translated ? ' → ' . mb_substr( $translated, 0, 80 ) : '' ),
				'id'      => (string) $row->id,
				'status'  => isset( $row->status ) ? (string) $row->status : '',
				'lang'    => $in_th ? 'TH' : 'EN',
				'snippet' => rasb_find_snippet( $in_th ? $translated : $original, $text ),
				'link'    => '',
			);
		}
	}
	return $hits;
}

/**
 * The "Find text" section on the Tools page.
 */
function rasb_find_text_section() {
	$text = isset( $_GET['rasb_find_text'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['rasb_find_text'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- read-only search.
	?>
	<hr>
	<h2 id="rasb-find-text"><?php esc_html_e( 'Find text (everywhere, read-only)', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Searches one text (not case-sensitive) in every post type and status (title, text, excerpt), post meta (Rank Math, ACF, Elementor data), options (widgets, Customizer, plugin settings) and every TranslatePress table (English originals and Thai translations). Shows where it is, with a piece of text around it. Nothing is changed.', 'rasb' ); ?></p>
	<form method="get" action="<?php echo esc_url( admin_url( 'tools.php' ) ); ?>#rasb-find-text">
		<input type="hidden" name="page" value="rasb-tools">
		<input type="text" name="rasb_find_text" value="<?php echo esc_attr( $text ); ?>" class="regular-text" placeholder="benjamin.conrazier">
		<?php submit_button( __( 'Find', 'rasb' ), 'secondary', '', false ); ?>
	</form>
	<?php
	if ( '' === $text ) {
		return;
	}
	if ( mb_strlen( $text ) < 3 ) {
		echo '<p>' . esc_html__( 'Type 3 characters or more.', 'rasb' ) . '</p>';
		return;
	}
	$hits = rasb_find_text( $text );
	?>
	<p>
		<strong>
			<?php
			/* translators: 1: number of places, 2: searched text. */
			echo esc_html( sprintf( __( '%1$d places hold "%2$s".', 'rasb' ), count( $hits ), $text ) );
			?>
		</strong>
		<?php
		/* translators: %d: limit. */
		echo esc_html( sprintf( __( '(At most %d per place type / table.)', 'rasb' ), RASB_FIND_LIMIT ) );
		?>
	</p>
	<?php if ( $hits ) : ?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Where', 'rasb' ); ?></th><th><?php esc_html_e( 'What', 'rasb' ); ?></th><th>ID</th><th><?php esc_html_e( 'Status', 'rasb' ); ?></th><th><?php esc_html_e( 'Lang', 'rasb' ); ?></th><th><?php esc_html_e( 'Text around it', 'rasb' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $hits as $rasb_hit ) : ?>
					<tr>
						<td><code><?php echo esc_html( $rasb_hit['where'] ); ?></code></td>
						<td><?php echo '' !== $rasb_hit['link'] ? '<a href="' . esc_url( $rasb_hit['link'] ) . '">' . esc_html( $rasb_hit['what'] ) . '</a>' : esc_html( $rasb_hit['what'] ); ?></td>
						<td><?php echo esc_html( $rasb_hit['id'] ); ?></td>
						<td><?php echo esc_html( $rasb_hit['status'] ); ?></td>
						<td><?php echo esc_html( $rasb_hit['lang'] ); ?></td>
						<td<?php echo 'TH' === $rasb_hit['lang'] ? ' lang="th"' : ''; ?>><?php echo esc_html( $rasb_hit['snippet'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<?php
}
