<?php
/**
 * Tools > "RASB tools" > "Step 5 page templates" (step 5: every other page).
 *
 * The list is read from the database each time (never typed in): every
 * published page that is not the homepage, not the Posts page and not a
 * step 4 page (bike, electric, old bike, category, Contact). Each row says
 * which template the page gets:
 * - /motorcycle-rental-services/ → "Services";
 * - /secondhand-motorcycles/ → "Second-hand";
 * - /rent-motorcycle-bangkok/ (FAQ) → "FAQ";
 * - /for-performers/ → the standard page design, NOT MRB's "Work with us"
 *   template, which does not print the old page text (rule 2);
 * - the blog page (/blog/, the theme's blog list) → left as it is;
 * - Elementor leftovers saved as pages (/footer-default/, /error-page/) →
 *   left as they are (listed for checkpoint 3);
 * - every other page → the standard page design (template "default").
 * A page whose template is already right is not changed.
 *
 * Preview (page, template now, after), Apply (the old templates are saved
 * in the option first), Undo (puts them back). Only the template changes:
 * text, title, slug and SEO meta are never touched (rules 1, 3). Every
 * old word stays (keep_words, inc/content-cleaner.php, plus the Elementor
 * extras, inc/elementor-extras.php); one H1 (old H1s become H2); the
 * breadcrumb uses the menu's labels. Check with Page word check.
 *
 * Admins only, nonce-protected, loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Option: page ID => template before "Apply". */
define( 'RASB_STEP5_BACKUP', 'rasb_step5_templates_backup' );

/**
 * Paths of the step 4 pages (and the homepage / Posts page IDs are left
 * out by ID).
 *
 * @return string[]
 */
function rasb_step4_paths() {
	$paths = function_exists( 'rasb_step4_template_rows' ) ? array_keys( rasb_step4_template_rows() ) : array();
	$paths[] = RASB_CONTACT_SLUG;
	return $paths;
}

/**
 * Pages that keep their template on purpose: path => why.
 *
 * @return array<string,string>
 */
function rasb_step5_kept() {
	return array(
		RASB_BLOG_SLUG   => __( 'Blog page: the theme lists the posts (home.php / blog helpers); template left as it is.', 'rasb' ),
		'footer-default' => __( 'Elementor footer saved as a page (not a real page): left as it is, listed for checkpoint 3.', 'rasb' ),
		'error-page'     => __( 'Elementor error page saved as a page (not a real page): left as it is, listed for checkpoint 3.', 'rasb' ),
	);
}

/**
 * The step 5 pages, from the database: path => [page, template to set
 * ('' = left as it is), why].
 *
 * @return array<string,array{0:WP_Post,1:string,2:string}>
 */
function rasb_step5_rows() {
	static $rows = null;
	if ( null !== $rows ) {
		return $rows;
	}
	$rows  = array();
	$skip  = array_flip( rasb_step4_paths() );
	$ids   = array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) );
	$fixed = array(
		'motorcycle-rental-services' => array( RASB_SERVICES_TEMPLATE, __( 'Services page', 'rasb' ) ),
		'secondhand-motorcycles'     => array( RASB_SECOND_HAND_TEMPLATE, __( 'Second-hand page', 'rasb' ) ),
		RASB_FAQ_SLUG                => array( RASB_FAQ_TEMPLATE, __( 'FAQ page', 'rasb' ) ),
	);
	$kept  = rasb_step5_kept();
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'no_found_rows'  => true,
		)
	);
	foreach ( $pages as $page ) {
		$path = get_page_uri( $page );
		if ( in_array( (int) $page->ID, $ids, true ) || isset( $skip[ $path ] ) ) {
			continue;
		}
		if ( isset( $kept[ $path ] ) ) {
			$rows[ $path ] = array( $page, '', $kept[ $path ] );
		} elseif ( isset( $fixed[ $path ] ) ) {
			$rows[ $path ] = array( $page, $fixed[ $path ][0], $fixed[ $path ][1] );
		} else {
			$rows[ $path ] = array( $page, 'default', __( 'Standard page', 'rasb' ) );
		}
	}
	return $rows;
}

/**
 * Is a row already right?
 *
 * @param array $row Row of rasb_step5_rows().
 * @return bool
 */
function rasb_step5_done( $row ) {
	if ( '' === $row[1] ) {
		return true;
	}
	$now = (string) get_post_meta( $row[0]->ID, '_wp_page_template', true );
	return 'default' === $row[1] ? in_array( $now, array( '', 'default' ), true ) : $row[1] === $now;
}

/**
 * Handles "Apply" and "Undo" (called by the Tools page).
 *
 * @return string[] Result lines.
 */
function rasb_step5_handle() {
	if ( ! isset( $_POST['rasb_step5_apply'] ) && ! isset( $_POST['rasb_step5_undo'] ) ) {
		return array();
	}
	check_admin_referer( 'rasb_step5', 'rasb_step5_nonce' );
	$backup = get_option( RASB_STEP5_BACKUP, array() );
	$backup = is_array( $backup ) ? $backup : array();
	if ( isset( $_POST['rasb_step5_undo'] ) ) {
		if ( ! $backup ) {
			return array( __( 'Nothing to undo.', 'rasb' ) );
		}
		foreach ( $backup as $id => $template ) {
			update_post_meta( (int) $id, '_wp_page_template', '' !== (string) $template ? $template : 'default' );
			clean_post_cache( (int) $id );
		}
		delete_option( RASB_STEP5_BACKUP );
		/* translators: %d: pages. */
		return array( sprintf( __( 'Undone: %d pages have their old template back.', 'rasb' ), count( $backup ) ) );
	}
	$done = 0;
	foreach ( rasb_step5_rows() as $row ) {
		if ( rasb_step5_done( $row ) ) {
			continue;
		}
		$id = (int) $row[0]->ID;
		if ( ! array_key_exists( $id, $backup ) ) {
			$backup[ $id ] = (string) get_post_meta( $id, '_wp_page_template', true );
		}
		update_post_meta( $id, '_wp_page_template', $row[1] );
		clean_post_cache( $id );
		++$done;
	}
	update_option( RASB_STEP5_BACKUP, $backup, false );
	/* translators: %d: pages. */
	return array( sprintf( __( 'Applied: %d pages changed (old templates saved for Undo).', 'rasb' ), $done ) );
}

/**
 * The section on the Tools page.
 *
 * @param string[] $lines Result lines of the last action.
 */
function rasb_step5_section( $lines ) {
	$show   = $lines || isset( $_POST['rasb_step5_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
	$backup = get_option( RASB_STEP5_BACKUP, array() );
	?>
	<hr>
	<h2 id="rasb-step5"><?php esc_html_e( 'Step 5 page templates', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Every other published page (read from the database: not the homepage, not a step 4 page): Services, Second-hand and FAQ get their templates, every other page the standard page design. The blog page and the Elementor leftovers keep theirs. Only the template changes: text, title, slug and SEO meta stay. Every old word stays on the page, one H1, breadcrumb like the menu. Take a Cloudways backup first, then check with Page word check.', 'rasb' ); ?></p>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline">
			<?php foreach ( $lines as $rasb_line ) : ?>
				<p><?php echo esc_html( $rasb_line ); ?></p>
			<?php endforeach; ?>
			<p><strong><?php esc_html_e( 'Purge Breeze + Varnish + Object Cache now.', 'rasb' ); ?></strong></p>
		</div>
	<?php endif; ?>
	<?php rasb_leftover_pages_report(); ?>
	<form method="post" action="#rasb-step5">
		<?php wp_nonce_field( 'rasb_step5', 'rasb_step5_nonce' ); ?>
		<?php if ( ! $show ) : ?>
			<?php submit_button( __( 'Show step 5 templates preview', 'rasb' ), 'secondary', 'rasb_step5_preview', false ); ?>
		<?php else : ?>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Page', 'rasb' ); ?></th><th><?php esc_html_e( 'Title', 'rasb' ); ?></th><th><?php esc_html_e( 'Becomes', 'rasb' ); ?></th><th><?php esc_html_e( 'Template now', 'rasb' ); ?></th><th><?php esc_html_e( 'After Apply', 'rasb' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( rasb_step5_rows() as $rasb_path => $rasb_row ) : ?>
						<?php $rasb_now = (string) get_post_meta( $rasb_row[0]->ID, '_wp_page_template', true ); ?>
						<tr>
							<td><code>/<?php echo esc_html( $rasb_path ); ?>/</code></td>
							<td><?php echo esc_html( get_the_title( $rasb_row[0] ) ); ?></td>
							<td><?php echo esc_html( $rasb_row[2] ); ?></td>
							<td><?php echo esc_html( '' !== $rasb_now ? $rasb_now : 'default' ); ?></td>
							<td><?php echo rasb_step5_done( $rasb_row ) ? '✔ ' . esc_html( '' === $rasb_row[1] ? __( 'kept', 'rasb' ) : __( 'already', 'rasb' ) ) : esc_html( $rasb_row[1] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p>
				<?php submit_button( __( 'Apply', 'rasb' ), 'primary', 'rasb_step5_apply', false ); ?>
				<?php if ( $backup ) : ?>
					<?php submit_button( __( 'Undo (old templates back)', 'rasb' ), 'secondary', 'rasb_step5_undo', false ); ?>
				<?php endif; ?>
			</p>
		<?php endif; ?>
	</form>
	<?php
}

/**
 * Read-only facts about the two Elementor leftovers saved as pages
 * (/error-page/, /footer-default/), for checkpoint 3: what they are and
 * where they show. Nothing is changed (client, 23 Nov 2026: leave them).
 */
function rasb_leftover_pages_report() {
	global $wpdb;
	$yes  = __( 'yes', 'rasb' );
	$no   = __( 'no', 'rasb' );
	$rows = array();
	foreach ( array( 'error-page', 'footer-default' ) as $slug ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		if ( ! $page ) {
			$rows[ $slug ] = null;
			continue;
		}
		$url    = (string) get_permalink( $page );
		$robots = (array) get_post_meta( $page->ID, 'rank_math_robots', true );
		// Menus that link to it.
		$menu = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_menu_item_object_id' AND meta_value = %s", (string) $page->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		// Published pages / posts whose text links to it.
		$links = $wpdb->get_col( $wpdb->prepare( "SELECT post_name FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('page','post') AND ID <> %d AND post_content LIKE %s LIMIT 10", $page->ID, '%' . $wpdb->esc_like( '/' . $slug ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		// A plugin's "404 page" setting pointing to it (404page plugin).
		$is_404 = (int) get_option( '404page_page_id', 0 ) === (int) $page->ID;
		// Rank Math sitemap: pages on, and this page not excluded / noindex.
		$sitemap = get_option( 'rank-math-options-sitemap', array() );
		$excl    = array_map( 'intval', array_filter( array_map( 'trim', explode( ',', (string) ( $sitemap['exclude_posts'] ?? '' ) ) ) ) );
		$noindex = in_array( 'noindex', $robots, true );
		$in_map  = ! empty( $sitemap ) && 'on' === ( $sitemap['pt_page_sitemap'] ?? 'on' ) && ! $noindex && ! in_array( (int) $page->ID, $excl, true );
		$rows[ $slug ] = array(
			__( 'Title', 'rasb' )                                     => get_the_title( $page ),
			__( 'Status', 'rasb' )                                    => $page->post_status,
			__( 'Template (meta)', 'rasb' )                           => (string) get_post_meta( $page->ID, '_wp_page_template', true ),
			__( 'Elementor template type', 'rasb' )                   => (string) get_post_meta( $page->ID, '_elementor_template_type', true ),
			__( 'Words in its text', 'rasb' )                         => (string) count( rasb_old_text_words( rasb_old_text_plain( $page->post_content ) ) ),
			__( 'In a menu', 'rasb' )                                 => $menu ? $yes . ' (' . $menu . ')' : $no,
			__( 'Linked from pages / posts', 'rasb' )                 => $links ? implode( ', ', $links ) : $no,
			__( 'Set as the site\'s 404 page (404page plugin)', 'rasb' ) => $is_404 ? $yes : $no,
			__( 'Rank Math robots', 'rasb' )                          => $robots ? implode( ', ', $robots ) : __( 'default (index)', 'rasb' ),
			__( 'Rank Math title', 'rasb' )                           => (string) get_post_meta( $page->ID, 'rank_math_title', true ),
			__( 'In the Rank Math sitemap (estimate)', 'rasb' )       => empty( $sitemap ) ? __( 'Rank Math sitemap settings not found', 'rasb' ) : ( $in_map ? $yes : $no ),
		);
	}
	?>
	<h3 id="rasb-leftovers"><?php esc_html_e( 'Error Page and Footer Default (left as they are)', 'rasb' ); ?></h3>
	<p><?php esc_html_e( 'Facts for the checkpoint 3 report, read from the database; nothing is changed. The theme prints its own footer (footer.php) and its own 404 page (404.php) on every page: these two pages are not used by the theme. Each still opens at its URL like a normal page (standard design).', 'rasb' ); ?></p>
	<table class="widefat striped">
		<thead><tr><th></th><th><code>/error-page/</code></th><th><code>/footer-default/</code></th></tr></thead>
		<tbody>
			<?php
			$rasb_keys = array();
			foreach ( $rows as $rasb_r ) {
				if ( $rasb_r ) {
					$rasb_keys = array_keys( $rasb_r );
					break;
				}
			}
			foreach ( $rasb_keys as $rasb_k ) :
				?>
				<tr>
					<th><?php echo esc_html( $rasb_k ); ?></th>
					<?php foreach ( array( 'error-page', 'footer-default' ) as $rasb_slug ) : ?>
						<td><?php echo esc_html( $rows[ $rasb_slug ] ? $rows[ $rasb_slug ][ $rasb_k ] : __( 'page not found', 'rasb' ) ); ?></td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}
