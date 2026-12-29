<?php
/**
 * Tools > "RASB tools" > "Launch redirects".
 *
 * RASB (0.5.0): both lists are EMPTY (the project rules rule 1: every URL stays,
 * no redirect without the client's OK; emptying approved by client, 23 Nov 2026,
 * in rasb-theme only: the MRB repo is never touched). The code is MRB's,
 * kept for launch.
 *
 * A fixed list of old pages (duplicates, old bikes, old landing pages, the
 * old blog) → their new page. Nothing happens until rows are ticked and
 * "Create selected" is clicked. For each created row, through the
 * Redirection plugin's own API (Red_Item::create), in its "Redirections"
 * group:
 * - a 301 for the path, with and without the trailing slash (Redirection's
 *   "ignore trailing slash" flag, case ignored, query string passed on);
 * - a 301 regex for the same path with a language prefix
 *   (/th/…, /fr/… … /my/…, TranslatePress) → the target with that prefix;
 * - the old page is set to Draft (never trashed).
 * The row then shows "Done" and an Undo button (deletes those redirects,
 * publishes the page again). A row whose source already has a redirect is
 * skipped and shows it. Existing redirects are never changed.
 *
 * Admins only, nonce-protected, loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Language prefixes of the site (TranslatePress: English + Thai). */
define( 'RASB_LANG_PREFIXES', 'th' );

/** Option holding what this tool created: source => [ids, page, status]. */
define( 'RASB_REDIRECTS_OPTION', 'rasb_launch_redirects' );

/**
 * The launch redirects: source path => target path.
 *
 * @return array<string,string>
 */
function rasb_launch_redirect_rows() {
	// RASB: empty (0.5.0). MRB's list redirected the 3 electric scooter
	// pages and the old bike pages (Fino, TTX, KSR, ZL 250), which RASB
	// keeps at their URLs (the project rules rule 1: no redirect without the client's OK).
	// Add rows here only with the client's written OK.
	return array();
}

/**
 * Regex rows: pattern => target. The removed TranslatePress languages
 * (/fr/, /de/rent-honda-click-in-bangkok/, with or without the end slash)
 * go to the same path without the prefix. The existing 410 rule (e.g.
 * /fr/product/…) must stay before it in Redirection, so it still wins.
 *
 * @return array<string,string>
 */
function rasb_launch_regex_rows() {
	// RASB: empty (0.5.0). Other-language URLs (/fr/, /de/ …) are not
	// redirected or deleted until client decides (the project rules section 6.4).
	return array();
}

/**
 * Is the Redirection plugin loaded?
 *
 * @return bool
 */
function rasb_redirection_ready() {
	return class_exists( 'Red_Item' ) && class_exists( 'Red_Group' );
}

/**
 * ID of Redirection's "Redirections" group, or 0.
 *
 * @return int
 */
function rasb_redirection_group() {
	global $wpdb;
	$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}redirection_groups WHERE name = %s ORDER BY id LIMIT 1", 'Redirections' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	return ( $id && false !== Red_Group::get( $id ) ) ? $id : 0;
}

/**
 * Language regex of a source path: "^/(th|fr|…)/honda-adv-350/?$".
 *
 * @param string $source Source path.
 * @return string
 */
function rasb_redirect_lang_regex( $source ) {
	$path = trim( $source, '/' );
	return '^/(' . RASB_LANG_PREFIXES . ')/' . preg_quote( $path ) . '/?$';
}

/**
 * Redirects that already exist for a source (plain or language regex).
 *
 * @param string $source Source path.
 * @return array<int,array{id:int,url:string,target:string,status:string}>
 */
function rasb_redirect_existing( $source ) {
	global $wpdb;
	if ( isset( rasb_launch_regex_rows()[ $source ] ) ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, url, action_data, status FROM {$wpdb->prefix}redirection_items WHERE url = %s", $source ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$data  = maybe_unserialize( $row->action_data );
			$out[] = array(
				'id'     => (int) $row->id,
				'url'    => (string) $row->url,
				'target' => is_array( $data ) ? (string) ( $data['url'] ?? '' ) : (string) $data,
				'status' => (string) $row->status,
			);
		}
		return $out;
	}
	$match = class_exists( 'Red_Url_Match' ) ? ( new Red_Url_Match( $source ) )->get_url() : strtolower( untrailingslashit( $source ) );
	$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT id, url, action_data, status FROM {$wpdb->prefix}redirection_items WHERE match_url IN (%s, %s) OR url IN (%s, %s, %s)",
			$match,
			untrailingslashit( $match ),
			trailingslashit( $source ),
			untrailingslashit( $source ),
			rasb_redirect_lang_regex( $source )
		)
	);
	$out   = array();
	foreach ( (array) $rows as $row ) {
		$data   = maybe_unserialize( $row->action_data );
		$out[]  = array(
			'id'     => (int) $row->id,
			'url'    => (string) $row->url,
			'target' => is_array( $data ) ? (string) ( $data['url'] ?? '' ) : (string) $data,
			'status' => (string) $row->status,
		);
	}
	return $out;
}

/**
 * The old page of a source path (any status except trash), or null.
 *
 * @param string $source Source path.
 * @return WP_Post|null
 */
function rasb_redirect_page( $source ) {
	$page = get_page_by_path( trim( $source, '/' ) );
	return ( $page && 'trash' !== $page->post_status ) ? $page : null;
}

/**
 * Does the target exist ("/" always; else a published page)?
 *
 * @param string $target Target path.
 * @return bool
 */
function rasb_redirect_target_ok( $target ) {
	if ( '/' === $target ) {
		return true;
	}
	$page = get_page_by_path( trim( $target, '/' ) );
	return $page && 'publish' === $page->post_status;
}

/**
 * Creates the redirects of one row and sets the old page to Draft.
 *
 * @param string $source Source path.
 * @param string $target Target path.
 * @param int    $group  Redirection group ID.
 * @return string Result line.
 */
function rasb_redirect_create( $source, $target, $group ) {
	$done = (array) get_option( RASB_REDIRECTS_OPTION, array() );
	if ( isset( $done[ $source ] ) ) {
		return sprintf( /* translators: %s: path. */ __( '%s: already done.', 'rasb' ), $source );
	}
	$existing = rasb_redirect_existing( $source );
	if ( $existing ) {
		return sprintf( /* translators: 1: path, 2: redirect IDs. */ __( '%1$s: skipped, a redirect already exists (#%2$s).', 'rasb' ), $source, implode( ', #', wp_list_pluck( $existing, 'id' ) ) );
	}
	if ( isset( rasb_launch_regex_rows()[ $source ] ) ) {
		return rasb_redirect_create_regex( $source, $target, $group, $done );
	}
	if ( ! rasb_redirect_target_ok( $target ) ) {
		return sprintf( /* translators: 1: path, 2: target. */ __( '%1$s: skipped, the target %2$s is not a published page.', 'rasb' ), $source, $target );
	}
	$base = array(
		'group_id'    => $group,
		'match_type'  => 'url',
		'action_type' => 'url',
		'action_code' => 301,
		'title'       => __( 'RASB launch redirect', 'rasb' ),
	);
	$plain = Red_Item::create(
		$base + array(
			'url'         => $source,
			'regex'       => 0,
			'match_data'  => array(
				'source' => array(
					'flag_regex'    => false,
					'flag_trailing' => true, // With and without the end slash.
					'flag_case'     => true,
					'flag_query'    => 'pass',
				),
			),
			'action_data' => array( 'url' => $target ),
		)
	);
	if ( is_wp_error( $plain ) ) {
		return sprintf( /* translators: 1: path, 2: error. */ __( '%1$s: not created (%2$s).', 'rasb' ), $source, $plain->get_error_message() );
	}
	$ids  = array( (int) $plain->get_id() );
	$lang = Red_Item::create(
		$base + array(
			'url'         => rasb_redirect_lang_regex( $source ),
			'regex'       => 1,
			'match_data'  => array(
				'source' => array(
					'flag_regex' => true,
					'flag_case'  => true,
					'flag_query' => 'pass',
				),
			),
			'action_data' => array( 'url' => '/$1' . ( '/' === $target ? '/' : $target ) ),
		)
	);
	$note = '';
	if ( is_wp_error( $lang ) ) {
		$note = ' ' . sprintf( /* translators: %s: error. */ __( 'Language redirect not created (%s).', 'rasb' ), $lang->get_error_message() );
	} else {
		$ids[] = (int) $lang->get_id();
	}

	$page   = rasb_redirect_page( $source );
	$status = $page ? $page->post_status : '';
	if ( $page && 'draft' !== $page->post_status ) {
		wp_update_post(
			array(
				'ID'          => $page->ID,
				'post_status' => 'draft',
			)
		);
	}
	$done[ $source ] = array(
		'ids'    => $ids,
		'page'   => $page ? (int) $page->ID : 0,
		'status' => $status,
		'target' => $target,
	);
	update_option( RASB_REDIRECTS_OPTION, $done, false );
	return sprintf( /* translators: 1: path, 2: target. */ __( '%1$s → %2$s: done.', 'rasb' ), $source, $target ) . ( $page ? ' ' . __( 'Old page set to Draft.', 'rasb' ) : '' ) . $note;
}

/**
 * Creates a regex row (one 301, no page to draft).
 *
 * @param string $source Regex.
 * @param string $target Target with $1.
 * @param int    $group  Redirection group ID.
 * @param array  $done   Rows done so far (option).
 * @return string Result line.
 */
function rasb_redirect_create_regex( $source, $target, $group, $done ) {
	$item = Red_Item::create(
		array(
			'group_id'    => $group,
			'match_type'  => 'url',
			'action_type' => 'url',
			'action_code' => 301,
			'title'       => false !== strpos( $source, 'blog-2' ) ? __( 'RASB launch redirect: Thai old blog page', 'rasb' ) : __( 'RASB launch redirect: removed languages', 'rasb' ),
			'url'         => $source,
			'regex'       => 1,
			'match_data'  => array(
				'source' => array(
					'flag_regex' => true,
					'flag_case'  => true,
				),
			),
			'action_data' => array( 'url' => $target ),
		)
	);
	if ( is_wp_error( $item ) ) {
		return sprintf( /* translators: 1: pattern, 2: error. */ __( '%1$s: not created (%2$s).', 'rasb' ), $source, $item->get_error_message() );
	}
	$done[ $source ] = array(
		'ids'    => array( (int) $item->get_id() ),
		'page'   => 0,
		'status' => '',
		'target' => $target,
	);
	update_option( RASB_REDIRECTS_OPTION, $done, false );
	return sprintf( /* translators: 1: pattern, 2: target. */ __( '%1$s → %2$s: done. Check in Tools → Redirection that the 410 rule is above the language rules.', 'rasb' ), $source, $target );
}

/**
 * Undo of one row: deletes its redirects, publishes the page again.
 *
 * @param string $source Source path.
 * @return string Result line.
 */
function rasb_redirect_undo( $source ) {
	$done = (array) get_option( RASB_REDIRECTS_OPTION, array() );
	if ( ! isset( $done[ $source ] ) ) {
		return sprintf( /* translators: %s: path. */ __( '%s: nothing to undo.', 'rasb' ), $source );
	}
	foreach ( (array) $done[ $source ]['ids'] as $id ) {
		$item = Red_Item::get_by_id( (int) $id );
		if ( $item ) {
			$item->delete();
		}
	}
	$page_id = (int) $done[ $source ]['page'];
	$status  = (string) $done[ $source ]['status'];
	if ( $page_id && get_post( $page_id ) && '' !== $status && 'draft' !== $status ) {
		wp_update_post(
			array(
				'ID'          => $page_id,
				'post_status' => $status,
			)
		);
	}
	unset( $done[ $source ] );
	update_option( RASB_REDIRECTS_OPTION, $done, false );
	return sprintf( /* translators: %s: path. */ __( '%s: undone (redirects deleted, page published again).', 'rasb' ), $source );
}

/**
 * Handles the section's buttons (called by the Tools page).
 *
 * @return string[] Result lines.
 */
function rasb_launch_redirects_handle() {
	if ( ! isset( $_POST['rasb_redirects_create'] ) && ! isset( $_POST['rasb_redirect_undo'] ) ) {
		return array();
	}
	check_admin_referer( 'rasb_launch_redirects', 'rasb_redirects_nonce' );
	if ( ! rasb_redirection_ready() ) {
		return array( __( 'The Redirection plugin is not active: nothing was done.', 'rasb' ) );
	}
	$rows = rasb_launch_redirect_rows() + rasb_launch_regex_rows();
	if ( isset( $_POST['rasb_redirect_undo'] ) ) {
		$source = sanitize_text_field( wp_unslash( $_POST['rasb_redirect_undo'] ) );
		return isset( $rows[ $source ] ) ? array( rasb_redirect_undo( $source ) ) : array();
	}
	$group = rasb_redirection_group();
	if ( ! $group ) {
		return array( __( 'Redirection group "Redirections" not found: nothing was done.', 'rasb' ) );
	}
	$lines = array();
	foreach ( (array) wp_unslash( $_POST['rasb_redirect'] ?? array() ) as $source ) {
		$source = sanitize_text_field( $source );
		if ( isset( $rows[ $source ] ) ) {
			$lines[] = rasb_redirect_create( $source, $rows[ $source ], $group );
		}
	}
	return $lines ? $lines : array( __( 'No row ticked: nothing was done.', 'rasb' ) );
}

/**
 * The section on the Tools page.
 *
 * @param string[] $lines Result lines of the last action.
 */
function rasb_launch_redirects_section( $lines ) {
	$ready = rasb_redirection_ready();
	$done  = (array) get_option( RASB_REDIRECTS_OPTION, array() );
	?>
	<hr>
	<h2 id="rasb-launch-redirects"><?php esc_html_e( 'Launch redirects', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Old pages → their new page, with the Redirection plugin (group "Redirections"). For each ticked row: a 301 for the path with and without the end slash, a 301 for the same path with a language prefix (/th/, /fr/ … /my/ → the target with that prefix), and the old page is set to Draft (not trashed). Rows that already have a redirect are skipped. Existing redirects are never changed. Each done row has an Undo button.', 'rasb' ); ?></p>
	<?php if ( ! $ready ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'The Redirection plugin is not active.', 'rasb' ); ?></p></div>
	<?php elseif ( ! rasb_redirection_group() ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'Redirection group "Redirections" not found.', 'rasb' ); ?></p></div>
	<?php endif; ?>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline">
			<?php foreach ( $lines as $rasb_line ) : ?>
				<p><?php echo esc_html( $rasb_line ); ?></p>
			<?php endforeach; ?>
			<p><strong><?php esc_html_e( 'Purge Breeze + Varnish + Object Cache now.', 'rasb' ); ?></strong></p>
		</div>
	<?php endif; ?>
	<form method="post" action="#rasb-launch-redirects">
		<?php wp_nonce_field( 'rasb_launch_redirects', 'rasb_redirects_nonce' ); ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<td class="check-column"></td>
					<th><?php esc_html_e( 'Old URL', 'rasb' ); ?></th>
					<th><?php esc_html_e( 'New URL', 'rasb' ); ?></th>
					<th><?php esc_html_e( 'Old page', 'rasb' ); ?></th>
					<th><?php esc_html_e( 'Status', 'rasb' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( rasb_launch_redirect_rows() + rasb_launch_regex_rows() as $rasb_source => $rasb_target ) : ?>
					<?php
					$rasb_regex    = isset( rasb_launch_regex_rows()[ $rasb_source ] );
					$rasb_done     = isset( $done[ $rasb_source ] );
					$rasb_existing = ( $ready && ! $rasb_done ) ? rasb_redirect_existing( $rasb_source ) : array();
					$rasb_page     = $rasb_regex ? null : rasb_redirect_page( $rasb_source );
					$rasb_target_ok = $rasb_regex || rasb_redirect_target_ok( $rasb_target );
					$rasb_can      = $ready && ! $rasb_done && ! $rasb_existing && $rasb_target_ok;
					?>
					<tr>
						<th scope="row" class="check-column">
							<?php if ( $rasb_can ) : ?>
								<input type="checkbox" name="rasb_redirect[]" value="<?php echo esc_attr( $rasb_source ); ?>" aria-label="<?php echo esc_attr( $rasb_source ); ?>">
							<?php endif; ?>
						</th>
						<td><code><?php echo esc_html( $rasb_source ); ?></code></td>
						<td><code><?php echo esc_html( $rasb_target ); ?></code><?php echo $rasb_target_ok ? '' : ' <strong>' . esc_html__( '(not a published page)', 'rasb' ) . '</strong>'; ?></td>
						<td>
							<?php if ( $rasb_regex ) : ?>
								<span class="description"><?php echo false !== strpos( $rasb_source, 'blog-2' ) ? esc_html__( 'Regex: the old blog page in Thai → the Thai blog.', 'rasb' ) : esc_html__( 'Regex: every URL of the removed languages (fr, es, de, it, hi, ar, my) → the same path without the prefix. Keep the 410 rule above it.', 'rasb' ); ?></span>
							<?php elseif ( $rasb_page ) : ?>
								<a href="<?php echo esc_url( get_edit_post_link( $rasb_page->ID ) ); ?>"><?php echo esc_html( get_the_title( $rasb_page ) ?: $rasb_page->post_name ); ?></a>
								<span class="description">(<?php echo esc_html( get_post_status_object( $rasb_page->post_status )->label ?? $rasb_page->post_status ); ?>)</span>
							<?php else : ?>
								—
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $rasb_done ) : ?>
								<strong><?php esc_html_e( 'Done', 'rasb' ); ?></strong>
								<span class="description">(#<?php echo esc_html( implode( ', #', (array) $done[ $rasb_source ]['ids'] ) ); ?>)</span>
								<button type="submit" class="button button-small" name="rasb_redirect_undo" value="<?php echo esc_attr( $rasb_source ); ?>"><?php esc_html_e( 'Undo', 'rasb' ); ?></button>
							<?php elseif ( $rasb_existing ) : ?>
								<?php esc_html_e( 'Skipped, a redirect exists:', 'rasb' ); ?>
								<?php foreach ( $rasb_existing as $rasb_item ) : ?>
									<br><span class="description">#<?php echo esc_html( $rasb_item['id'] . ' ' . $rasb_item['url'] . ' → ' . $rasb_item['target'] . ( 'enabled' !== $rasb_item['status'] ? ' (' . $rasb_item['status'] . ')' : '' ) ); ?></span>
								<?php endforeach; ?>
							<?php else : ?>
								<?php esc_html_e( 'Not created', 'rasb' ); ?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><?php submit_button( __( 'Create selected', 'rasb' ), 'primary', 'rasb_redirects_create', false, $ready ? array() : array( 'disabled' => 'disabled' ) ); ?></p>
	</form>
	<?php
}
