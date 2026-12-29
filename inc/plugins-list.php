<?php
/**
 * Tools > "RASB tools" > "Plugins list for client" (step 6, rule 16, 0.7.0).
 *
 * Read-only: every installed plugin (active or not) with its version, what
 * it does on RASB (a short note for the known ones, else the plugin's own
 * description) and what we suggest (keep / ask client), plus every WPCode and
 * Code Snippets snippet with what it holds (tracking IDs, popup code).
 * Nothing is deactivated or deleted here: that happens only with the client's OK
 * (deactivate → test → delete, like MRB). CSV / text export for the report.
 *
 * Admins only, loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * What a known plugin does on RASB: folder => [what it does, suggestion].
 *
 * @return array<string,array{0:string,1:string}>
 */
function rasb_plugin_notes() {
	$keep    = __( 'Keep', 'rasb' );
	$ask     = __( 'Ask client', 'rasb' );
	$off     = __( 'Off on staging since setup (8 Dec 2026): delete after launch, with client\'s OK', 'rasb' );
	$after   = __( 'Delete after launch (the project rules 5.4), with client\'s OK', 'rasb' );
	$woo     = __( 'Pending: client\'s WooCommerce decision (the project rules 5.1)', 'rasb' );
	$lang    = __( 'Pending: client\'s languages decision (the project rules 5.2)', 'rasb' );
	return array(
		'elementor'                     => array( __( 'Old page builder. The theme does not use it.', 'rasb' ), $off ),
		'elementor-pro'                 => array( __( 'Old page builder (Pro). The theme does not use it.', 'rasb' ), $off ),
		'elementskit-lite'              => array( __( 'Elementor add-on (widgets, header / footer).', 'rasb' ), $off ),
		'connect-polylang-elementor'    => array( __( 'Elementor add-on for Polylang.', 'rasb' ), $off ),
		'material-design-icons-for-elementor' => array( __( 'Elementor add-on (icons).', 'rasb' ), $off ),
		'translatepress-business'       => array( __( 'TranslatePress Business add-on: the old cracked copy ("Your License is Invalid"). Security risk.', 'rasb' ), $lang ),
		'translatepress-multilingual'   => array( __( 'TranslatePress: the language versions (/th/ and the other languages).', 'rasb' ), $lang ),
		'polylang'                      => array( __( 'Polylang: a second translation plugin, active next to TranslatePress.', 'rasb' ), $lang ),
		'wpml-to-polylang'              => array( __( 'One-time import tool from WPML to Polylang.', 'rasb' ), $lang ),
		'woocommerce'                   => array( __( 'WooCommerce: the old shop. Bike pages are products (/product/…), brands are product categories (/product-category/…).', 'rasb' ), $woo ),
		'woocommerce-legacy-rest-api'   => array( __( 'WooCommerce add-on (old REST API).', 'rasb' ), $woo ),
		'bookings-and-appointments-for-woocommerce' => array( __( 'WooCommerce bookings (old booking system; the theme books on WhatsApp).', 'rasb' ), $woo ),
		'wp-reviews-plugin-for-google'  => array( __( 'Trustindex Google reviews widget. Replaced by the theme\'s reviews.', 'rasb' ), $after ),
		'seo-by-rank-math'              => array( __( 'SEO: titles, meta descriptions, sitemaps, schema (rule 3: never change its meta).', 'rasb' ), $keep ),
		'breeze'                        => array( __( 'Cloudways cache (Purge All after each Pull).', 'rasb' ), $keep ),
		'object-cache-pro'              => array( __( 'Cloudways object cache (Flush after each Pull).', 'rasb' ), $keep ),
		'popup-maker'                   => array( __( 'Popups. The night bot popup (+66 92 915 8498, 18:00–09:30 and Sunday) like MCRB.', 'rasb' ), $keep ),
		'wp-whatsapp-chat'              => array( __( 'Social Chat: the floating WhatsApp button.', 'rasb' ), $ask ),
		'insert-headers-and-footers'    => array( __( 'WPCode: code snippets (see the snippets below).', 'rasb' ), $ask ),
		'google-site-kit'               => array( __( 'Google Site Kit: Analytics / Search Console tags (rule 13: check GTM loads once).', 'rasb' ), $ask ),
		// client, 14 Dec 2026: PENDING, don't deactivate.
		'duracelltomi-google-tag-manager' => array( __( 'GTM4WP: holds GTM-NM3PQR7, which is not on the page (Site Kit places GTM-5WRF52Q7 and GT-WBZK4VS). Off on staging when it was cloned.', 'rasb' ), __( 'DELETE AFTER LAUNCH: it outputs nothing; Site Kit places the tags. Leo checks it in his launch-day tracking check (client, 15 Dec 2026).', 'rasb' ) ),
		// client, 11 Dec 2026 17:23: RASB's Meta dataset gets Pixel + Conversions API (server) events from this plugin; GTM cannot send server events.
		'official-facebook-pixel'       => array( __( '"Meta pixel for WordPress": sends RASB\'s Meta events (Meta Pixel in the browser + Conversions API from the server) to the dataset "Rent A Scooter Bangkok 2025 August". Pixel Cat is not installed on RASB (only its old settings are left in the database).', 'rasb' ), __( 'KEEP. Meta Pixel + Conversions API stay in the Meta pixel for WordPress plugin (client, 11 Dec 2026). Not moved to GTM. One pixel only, checked with Meta Pixel Helper. Never change its settings; never click "Submit Event" (test Purchase into the real Meta data).', 'rasb' ) ),
		'wordfence'                     => array( __( 'Security firewall and login protection.', 'rasb' ), $keep ),
		'wp-fail2ban'                   => array( __( 'Security: logs failed logins for the server firewall.', 'rasb' ), $ask ),
		'wp-mail-smtp'                  => array( __( 'Sends the site\'s e-mails (contact form) through SMTP.', 'rasb' ), $keep ),
		'updraftplus'                   => array( __( 'Backups (never touched, like MCRB).', 'rasb' ), $keep ),
		'akismet'                       => array( __( 'Spam filter for comments and forms (not set up).', 'rasb' ), $ask ),
		'broken-link-checker'           => array( __( 'Finds broken links.', 'rasb' ), $ask ),
		'lazy-load-for-videos'          => array( __( 'Loads YouTube videos on click (the theme does it itself).', 'rasb' ), $after ),
		'redirection'                   => array( __( 'Redirects (rule 1: no new redirects without client).', 'rasb' ), $keep ),
		'wp-smushit'                    => array( __( 'Smush: image compression.', 'rasb' ), $ask ),
		'astra-sites'                   => array( __( 'Starter Templates: demo import tool, not needed on a live site.', 'rasb' ), $after ),
		'tablepress'                    => array( __( 'Tables (check which pages use a [table] shortcode).', 'rasb' ), $ask ),
		'wordpress-importer'            => array( __( 'One-time import tool.', 'rasb' ), $after ),
		'delete-all-comments-of-website' => array( __( 'WP Comment Cleaner: bulk-deletes comments.', 'rasb' ), $ask ),
	);
}

/**
 * Every plugin: rows for the table.
 *
 * @return array<int,array{name:string,folder:string,version:string,active:bool,does:string,suggest:string}>
 */
function rasb_plugins_list() {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$notes = rasb_plugin_notes();
	$rows  = array();
	foreach ( get_plugins() as $file => $data ) {
		$folder = false !== strpos( $file, '/' ) ? dirname( $file ) : basename( $file, '.php' );
		$note   = $notes[ $folder ] ?? null;
		if ( ! $note && false !== stripos( $data['Name'] . ' ' . $data['Description'], 'elementor' ) ) {
			$note = array( __( 'Elementor add-on.', 'rasb' ), $notes['elementor'][1] );
		}
		$rows[] = array(
			'name'    => (string) $data['Name'],
			'folder'  => $folder,
			'version' => (string) $data['Version'],
			'active'  => is_plugin_active( $file ),
			'does'    => $note ? $note[0] : wp_trim_words( wp_strip_all_tags( (string) $data['Description'] ), 25 ),
			'suggest' => $note ? $note[1] : __( 'Ask client (what it does on RASB is not known yet)', 'rasb' ),
		);
	}
	usort(
		$rows,
		static function ( $a, $b ) {
			return array( ! $a['active'], strtolower( $a['name'] ) ) <=> array( ! $b['active'], strtolower( $b['name'] ) );
		}
	);
	return $rows;
}

/**
 * What a snippet holds: tracking IDs, popup code.
 *
 * @param string $code Code.
 * @return string
 */
function rasb_snippet_holds( $code ) {
	$out = array();
	if ( function_exists( 'rasb_tracking_ids' ) ) {
		$ids = rasb_tracking_ids( $code );
		foreach ( array( 'meta' => 'Meta Pixel', 'gtm' => 'GTM', 'google' => 'Google tag' ) as $key => $label ) {
			if ( $ids[ $key ] ) {
				$out[] = $label . ' ' . implode( ', ', array_unique( $ids[ $key ] ) );
			}
		}
		if ( ! $out && $ids['code'] ) {
			$out[] = __( 'tracking code (no ID found)', 'rasb' );
		}
	}
	if ( preg_match( '/popup|pum[-_]|modal|lightbox/i', $code ) ) {
		$out[] = __( 'popup code', 'rasb' );
	}
	if ( preg_match( '/wa\.me|whatsapp/i', $code ) ) {
		$out[] = 'WhatsApp';
	}
	return $out ? implode( ' · ', $out ) : __( 'other code', 'rasb' );
}

/**
 * WPCode and Code Snippets snippets: [plugin, title, active, holds, edit link].
 *
 * @return array<int,array{0:string,1:string,2:bool,3:string,4:string}>
 */
function rasb_snippets_list() {
	global $wpdb;
	$rows = array();
	// WPCode: post type "wpcode" (published = active).
	if ( post_type_exists( 'wpcode' ) || (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'wpcode'" ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( (array) $wpdb->get_results( "SELECT ID, post_title, post_status, post_content FROM {$wpdb->posts} WHERE post_type = 'wpcode' AND post_status IN ('publish','draft','private')" ) as $p ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$rows[] = array( 'WPCode', (string) $p->post_title, 'publish' === $p->post_status, rasb_snippet_holds( (string) $p->post_content ), admin_url( 'admin.php?page=wpcode-snippet-manager&snippet_id=' . (int) $p->ID ) );
		}
	}
	// WPCode global header / footer.
	foreach ( array( 'ihaf_insert_header' => 'WPCode header', 'ihaf_insert_footer' => 'WPCode footer', 'ihaf_insert_body' => 'WPCode body' ) as $option => $label ) {
		$code = (string) get_option( $option, '' );
		if ( '' !== trim( $code ) ) {
			$rows[] = array( 'WPCode', $label, true, rasb_snippet_holds( $code ), admin_url( 'admin.php?page=wpcode-headers-footers' ) );
		}
	}
	// Code Snippets: table {prefix}snippets.
	$table = $wpdb->prefix . 'snippets';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( (array) $wpdb->get_results( 'SELECT id, name, code, active FROM `' . esc_sql( $table ) . '`' ) as $s ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
			$rows[] = array( 'Code Snippets', (string) $s->name, (bool) $s->active, rasb_snippet_holds( (string) $s->code ), admin_url( 'admin.php?page=edit-snippet&id=' . (int) $s->id ) );
		}
	}
	return $rows;
}

/**
 * The section on the Tools page.
 */
function rasb_plugins_list_section() {
	$show = isset( $_GET['rasb_plugins'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
	?>
	<hr>
	<h2 id="rasb-plugins"><?php esc_html_e( 'Plugins list for client (the project rules 5.4)', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Every installed plugin with what it does on RASB and a suggestion, then every WPCode / Code Snippets snippet with what it holds. Read-only: nothing is deactivated or deleted (only with client\'s OK: deactivate → test → delete, like MCRB).', 'rasb' ); ?></p>
	<?php if ( ! $show ) : ?>
		<p><a class="button" href="<?php echo esc_url( add_query_arg( 'rasb_plugins', 1, admin_url( 'tools.php?page=rasb-tools' ) ) . '#rasb-plugins' ); ?>"><?php esc_html_e( 'Show the plugins list', 'rasb' ); ?></a></p>
		<?php
		return;
	endif;
	$plugins  = rasb_plugins_list();
	$snippets = rasb_snippets_list();
	$q        = static function ( $c ) {
		return '"' . str_replace( '"', '""', (string) $c ) . '"';
	};
	$csv      = '"Plugin","Version","Active","What it does on RASB","Suggestion"' . "\n";
	foreach ( $plugins as $p ) {
		$csv .= implode( ',', array_map( $q, array( $p['name'], $p['version'], $p['active'] ? 'yes' : 'no', $p['does'], $p['suggest'] ) ) ) . "\n";
	}
	$csv .= "\n" . '"Snippet plugin","Snippet","Active","Holds"' . "\n";
	foreach ( $snippets as $s ) {
		$csv .= implode( ',', array_map( $q, array( $s[0], $s[1], $s[2] ? 'yes' : 'no', $s[3] ) ) ) . "\n";
	}
	?>
	<table class="widefat striped">
		<thead><tr><th><?php esc_html_e( 'Plugin', 'rasb' ); ?></th><th><?php esc_html_e( 'Version', 'rasb' ); ?></th><th><?php esc_html_e( 'Active', 'rasb' ); ?></th><th><?php esc_html_e( 'What it does on RASB', 'rasb' ); ?></th><th><?php esc_html_e( 'Suggestion', 'rasb' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( $plugins as $rasb_p ) : ?>
				<tr>
					<td><b><?php echo esc_html( $rasb_p['name'] ); ?></b><br><code><?php echo esc_html( $rasb_p['folder'] ); ?></code></td>
					<td><?php echo esc_html( $rasb_p['version'] ); ?></td>
					<td><?php echo $rasb_p['active'] ? '✔' : '—'; ?></td>
					<td><?php echo esc_html( $rasb_p['does'] ); ?></td>
					<td><?php echo esc_html( $rasb_p['suggest'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<h3><?php esc_html_e( 'WPCode and Code Snippets', 'rasb' ); ?> (<?php echo (int) count( $snippets ); ?>)</h3>
	<?php if ( ! $snippets ) : ?>
		<p><?php esc_html_e( 'No snippets found.', 'rasb' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Plugin', 'rasb' ); ?></th><th><?php esc_html_e( 'Snippet', 'rasb' ); ?></th><th><?php esc_html_e( 'Active', 'rasb' ); ?></th><th><?php esc_html_e( 'Holds', 'rasb' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $snippets as $rasb_s ) : ?>
					<tr><td><?php echo esc_html( $rasb_s[0] ); ?></td><td><a href="<?php echo esc_url( $rasb_s[4] ); ?>"><?php echo esc_html( '' !== $rasb_s[1] ? $rasb_s[1] : '(no title)' ); ?></a></td><td><?php echo $rasb_s[2] ? '✔' : '—'; ?></td><td><?php echo esc_html( $rasb_s[3] ); ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<p><a class="button" download="rasb-plugins.csv" href="<?php echo esc_attr( 'data:text/csv;charset=utf-8,' . rawurlencode( "\xEF\xBB\xBF" . $csv ) ); ?>"><?php esc_html_e( 'Download CSV', 'rasb' ); ?></a></p>
	<p><label for="rasb-plugins-text"><?php esc_html_e( 'Or copy this text:', 'rasb' ); ?></label></p>
	<textarea id="rasb-plugins-text" class="large-text code" rows="8" readonly onclick="this.select()"><?php echo esc_textarea( $csv ); ?></textarea>
	<?php
}
