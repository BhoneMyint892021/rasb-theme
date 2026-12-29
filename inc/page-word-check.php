<?php
/**
 * Tools > "RASB tools" > "Page word check" and "Find a page" (step 4).
 *
 * Page word check (the project rules rule 2), for any page: the words of the old
 * page text (post_content, what shows once Elementor is off) compared with
 * the words the page shows: the cleaned text (inc/content-cleaner.php),
 * the specs moved to the Specs table, and the H1. Every line the cleaner
 * hides is listed with the rule that hid it (the cleaner's trace):
 * - "Old price": an old price line, hidden on bike pages (the client's rule 2
 *   exception, 23 Nov 2026; rasb_is_old_price_bit());
 * - anything else: must come back on the page (rule 2).
 * "Check all step 4 pages" runs it on the 22 bike pages, the electric and
 * old bike pages, Our Motorcycles and Contact.
 *
 * Find a page: searches every page and post, any status (drafts, private,
 * trash), by title, slug and old slug (_wp_old_slug).
 *
 * H1 column (rule 4): the template's H1 + any H1 left in the cleaned old
 * text; must be 1 (old H1s become H2 on bike, category and contact pages).
 *
 * Read-only: nothing is changed. Admins only, loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * The step 4 pages, by group: label => page paths (developer, 23 Nov 2026).
 *
 * @return array<string,string[]>
 */
function rasb_step4_pages() {
	return array(
		__( 'Bike pages (fleet)', 'rasb' )      => function_exists( 'rasb_import_rows' ) ? array_keys( rasb_import_rows() ) : array(),
		__( 'Electric scooters', 'rasb' )        => rasb_electric_slugs(),
		__( 'Old bike pages (not available)', 'rasb' ) => array_keys( rasb_old_bike_pages() ),
		__( 'Our Motorcycles', 'rasb' )          => array( 'motorcycle-rental-in-bangkok', 'motorcycle-rental-in-bangkok/electric-scooter', 'motorcycle-rental-in-bangkok/big-scooter', 'automatic-scooter', 'city-bikes', 'touring-bikes' ),
		__( 'Contact', 'rasb' )                  => array( 'rent-a-motorcycle-now' ),
		// Step 5: every other published page, read from the database.
		__( 'Step 5 pages', 'rasb' )             => function_exists( 'rasb_step5_rows' ) ? array_keys( rasb_step5_rows() ) : array(),
	);
}

/**
 * Photo of a "not available" bike page (0.9.26): file name, "" (no photo:
 * its specs band is not printed when it has no specs either), or null.
 *
 * @param WP_Post $post   Page.
 * @param array   $result Clean result.
 * @return string|null
 */
function rasb_wc_off_photo( $post, $result ) {
	if ( ! function_exists( 'rasb_unavailable_page' ) || ! rasb_unavailable_page( $post ) || ! function_exists( 'rasb_off_page_photos' ) ) {
		return null;
	}
	$bike   = rasb_get_bike( $post );
	$photos = rasb_off_page_photos( $post, $bike, rasb_bike_gallery( $bike, (array) ( $result['images'] ?? array() ) ) );
	if ( ! $photos ) {
		return empty( $result['specs'] ) && empty( $result['spec_title'] ) ? '' : '-';
	}
	return $photos[0]['id'] ? wp_basename( (string) get_attached_file( $photos[0]['id'] ) ) : wp_basename( (string) $photos[0]['src'] );
}

/**
 * A page by its path ("parent/child"), any status but trash, or null.
 *
 * @param string $path Path.
 * @return WP_Post|null
 */
function rasb_wc_page( $path ) {
	$page = get_page_by_path( trim( $path, '/' ), OBJECT, 'page' );
	return ( $page instanceof WP_Post && 'trash' !== $page->post_status ) ? $page : null;
}

/**
 * Word check of one page.
 *
 * @param WP_Post $post Page.
 * @return array{visible:array,figures:array,h1:int,extras:int,extra_imgs:int,in:int,shown:int,specs:int,hidden:array,missing:array,price_words:int,other_words:int}
 */
function rasb_page_word_check( $post ) {
	rasb_price_page( $post ); // Page-bound price exceptions (lesson prices).
	// 0.9.23: reset first (the Elementor-only texts below are laid out, and
	// claims hidden there, before the page text).
	$GLOBALS['rasb_hidden_claims_log'] = array();
	$raw  = wpautop( strip_shortcodes( (string) $post->post_content ) );
	$prep = function_exists( 'rasb_extras_prep' );
	// Words are counted with the glued Elementor widgets apart
	// ("working hoursSun" = "working hours" + "Sun", as the old page showed
	// them): element boundaries split words too.
	$html = $prep ? rasb_extras_prep( $raw, $post->ID, false ) : $raw;
	// What the page shows: also the counters' real numbers and without the
	// carousel button labels (same as the_content, inc/content-cleaner.php).
	$info  = array(
		'counters' => array(),
		'ui'       => array(),
	);
	$shown = $prep ? rasb_extras_prep( $raw, $post->ID, true, $info ) : $raw;
	// Old Elementor text missing from the page text (sliders, carousels…):
	// old words too, shown in the page (inc/elementor-extras.php).
	$extras   = function_exists( 'rasb_extras' ) ? rasb_extras( $post ) : array( 'plain' => '', 'texts' => array(), 'images' => array() );
	$words_in = rasb_old_text_words( rasb_old_text_plain( $html ) . ' ' . ( $extras['old'] ?? $extras['plain'] ) );

	$GLOBALS['rasb_clean_trace']   = array();
	$GLOBALS['rasb_kept_deposits'] = array();
	$GLOBALS['rasb_retired_photos'] = array();
	$GLOBALS['rasb_retired_rejected'] = array();
	$GLOBALS['rasb_lazy_fixed']       = 0;
	$GLOBALS['rasb_missing_images']   = array();
	$result                        = rasb_clean_content( $shown, rasb_content_clean_args( $post ) );
	if ( function_exists( 'rasb_extras_place' ) && ! empty( $extras['texts'] ) ) {
		rasb_extras_place( (string) $result['html'], $extras ); // Elementor-only texts: their images counted too.
	}
	$lazy_fixed = (int) $GLOBALS['rasb_lazy_fixed'];
	// 0.9.22 / 0.9.23: hidden claims [text, claim], once each.
	$hidden_claims = array();
	foreach ( (array) $GLOBALS['rasb_hidden_claims_log'] as $rasb_hc ) {
		$hidden_claims[ function_exists( 'rasb_claim_key' ) ? rasb_claim_key( $rasb_hc[0] ) : $rasb_hc[0] ] = $rasb_hc;
	}
	$hidden_claims = array_values( $hidden_claims );
	// 0.9.13: old images whose file is missing in uploads (404), not shown.
	$missing_imgs = (array) $GLOBALS['rasb_missing_images'];
	foreach ( (array) ( $result['dropped_images'] ?? array() ) as $rasb_d ) {
		if ( 'missing file' === ( $rasb_d['why'] ?? '' ) ) {
			$missing_imgs[] = (string) $rasb_d['src'];
		}
	}
	$missing_imgs = array_values( array_unique( array_map( static function ( $u ) { return wp_basename( (string) strtok( (string) $u, '?' ) ); }, $missing_imgs ) ) );
	$retired                       = (array) $GLOBALS['rasb_retired_photos'];
	$kept                          = array_merge( (array) $GLOBALS['rasb_kept_deposits'], (array) ( $extras['kept'] ?? array() ) );
	$trace                       = $GLOBALS['rasb_clean_trace'];
	unset( $GLOBALS['rasb_clean_trace'] );

	$specs = '';
	foreach ( $result['specs'] as $spec ) {
		$specs .= ' ' . $spec[0] . ' ' . $spec[1];
	}
	// 0.8.0: the old "Specifications" heading is the spec table's title.
	if ( ! empty( $result['spec_title'] ) ) {
		$specs .= ' ' . $result['spec_title'];
	}
	// The H1 is shown too (a heading repeating it is dropped from the text).
	$h1        = function_exists( 'rasb_is_bike_page' ) && rasb_is_bike_page( $post ) ? rasb_get_bike( $post )['name'] : get_the_title( $post );
	$words_out = rasb_old_text_words( rasb_old_text_plain( $result['html'] ) . ' ' . $specs . ' ' . $h1 . ' ' . $extras['plain'] );

	$hidden      = array();
	$price_words = 0;
	$line_rows   = array();
	foreach ( $trace as $row ) {
		$text = (string) ( $row[3] ?? $row[2] );
		if ( '' === $text ) {
			continue;
		}
		$price = rasb_is_old_price_bit( $text ) || rasb_has_price( $text );
		if ( $price ) {
			$why = __( 'Old price', 'rasb' );
		} elseif ( rasb_text_key( $text ) === rasb_text_key( $h1 ) ) {
			$why = __( 'Repeats the H1 (its words are the H1)', 'rasb' );
		} else {
			$why = __( 'Hidden by the cleaner: must come back (rule 2)', 'rasb' );
		}
		$hidden[] = array(
			'text' => $text,
			'why'  => $why,
			'rule' => (string) $row[0],
		);
		if ( $price ) {
			$price_words += count( rasb_old_text_words( $text ) );
			$line_rows[]  = array( $text, $text ); // 0.7.1: listed in Hidden prices too (whole line = figure).
		}
	}
	$line_words = $price_words; // Short old price lines hidden whole by the cleaner.
	// Old price figures hidden (client, 23 Nov 2026: only the figures, every
	// page): they are the "old price words hidden". 0.7.1: the Hidden prices
	// list holds every one (figures, extras figures, whole old price lines),
	// and its words are the price words of the count.
	$result['figures'] = array_merge( $result['figures'], $extras['figures'] ?? array(), $line_rows );
	$fig_words  = 0;
	$fig_list   = array();
	foreach ( $result['figures'] as $fig ) {
		$w          = rasb_old_text_words( $fig[1] );
		$fig_words += count( $w );
		$fig_list   = array_merge( $fig_list, $w );
	}
	$fig_words  -= $line_words; // Figures only (the lines are counted in line_words).
	$price_words = $fig_words + $line_words;
	// Safety net (0.6.7): any price figure still visible anywhere on the
	// page (cleaned text, specs, slider / carousel extras) fails the page.
	$visible = rasb_visible_price_figures( $result['html'] . '<p>' . esc_html( $specs ) . '</p><div>' . ( $extras['html'] ?? '' ) . '</div>' );
	// Approved: an old counter's start number replaced by its end number;
	// carousel button labels ("Previous", "Next": Elementor UI, not content).
	$counter_words = 0;
	foreach ( $info['counters'] as $c ) {
		$counter_words += count( rasb_old_text_words( $c[0] ) );
	}
	$ui_words = count( rasb_old_text_words( implode( ' ', $info['ui'] ) ) );
	// 0.7.1: the one word count (rasb_word_partition(), same as the homepage):
	// old words = shown + old price words hidden + approved UI words + other.
	// Approved replacements (client, 24 Nov 2026: the old e-mail): their old
	// words are approved, not "other hidden".
	$replaced      = array_merge( (array) ( $result['replaced'] ?? array() ), (array) ( $extras['replaced'] ?? array() ) );
	$ui_labels     = (array) ( $result['ui_labels'] ?? array() ); // 0.8.4: lone builder labels ("Divider", "Next").
	$approved_list = rasb_old_text_words( implode( ' ', array_merge( array_column( $info['counters'], 0 ), $info['ui'], $ui_labels, array_map( 'wp_strip_all_tags', array_column( $replaced, 0 ) ), array_column( $hidden_claims, 0 ) ) ) );
	$part          = rasb_word_partition( $words_in, $words_out, $fig_list, $approved_list );
	return array(
		'figures'       => $result['figures'],
		'visible'       => $visible,
		'counters'      => $info['counters'],
		'ui'            => $info['ui'],
		'counter_words' => $counter_words,
		'ui_words'      => $ui_words,
		// Rule 4: the template's H1 + any H1 left in the old text (must be 1).
		'h1'          => 1 + (int) preg_match_all( '/<h1[\s>]/i', (string) $result['html'] ),
		'extras'      => count( rasb_old_text_words( $extras['plain'] ) ),
		'extra_imgs'  => count( $extras['images'] ),
		'in'          => count( $words_in ),
		'shown'       => $part['shown'],
		'specs'       => count( rasb_old_text_words( $specs ) ),
		'hidden'      => $hidden,
		'missing'     => $part['other_words'], // Words not shown that are no price / approved word (must be none).
		'price_words' => $part['price'],
		'approved_words' => $part['approved'],
		// 0.8.3: what the approved words are made of (before the per-word cap).
		'approved_parts' => array(
			'counters' => count( rasb_old_text_words( implode( ' ', array_column( $info['counters'], 0 ) ) ) ),
			'ui'       => count( rasb_old_text_words( implode( ' ', array_merge( $info['ui'], $ui_labels ) ) ) ),
			'replaced' => count( rasb_old_text_words( implode( ' ', array_map( 'wp_strip_all_tags', array_column( $replaced, 0 ) ) ) ) ),
		),
		'list_words'  => $price_words, // Words of this page's Hidden prices rows.
		'glued'       => $part['glued'],
		// B3 (0.6.9): where the price words come from.
		'fig_words'   => $fig_words,
		'line_words'  => $line_words,
		'kept'        => $kept, // Current deposits kept visible: [line, figure].
		'replaced'    => $replaced, // Approved replacements: [old, new, label].
		// 0.8.0: headings with nothing under them (must be 0) and layouts used.
		'empty_heads' => function_exists( 'rasb_empty_headings' ) ? rasb_empty_headings( $result['html'] ) : array(),
		'layouts'     => array_count_values( (array) ( $result['layouts'] ?? array() ) ),
		'clean_html'  => $result['html'],
		'ui_labels'   => $ui_labels,
		'comparison'  => (int) ( $result['comparison_words'] ?? 0 ),
		'unmatched'   => (array) ( $result['unmatched_cards'] ?? array() ),
		'retired'     => $retired, // 0.9.0: retired bike cards: title => old photo file ('' = none).
		'lazy_fixed'  => $lazy_fixed, // 0.9.11: old lazy-load images repaired (src from data-src).
		'hidden_claims' => $hidden_claims, // 0.9.22: hidden claims (approved exception, client 27 Nov 2026).
		'off_photo'   => rasb_wc_off_photo( $post, $result ), // 0.9.26: "not available" page: its photo or '' (null = not such a page).
		'claims_words'  => min( (int) $part['approved'], count( rasb_old_text_words( implode( ' ', array_column( $hidden_claims, 0 ) ) ) ) ),
		'missing_imgs' => $missing_imgs, // 0.9.13: old image files missing in uploads (not shown).
		'rejected'    => (array) $GLOBALS['rasb_retired_rejected'], // 0.9.1: photos not used (not a whole bike).
		'other_words' => $part['other'],
	);
}

/**
 * Pages and posts (any status) matching a word in the title, the slug or
 * an old slug.
 *
 * @param string $term Word.
 * @return array<int,array{id:int,type:string,status:string,title:string,slug:string,path:string,old:string[]}>
 */
function rasb_find_pages( $term ) {
	global $wpdb;
	$like = '%' . $wpdb->esc_like( $term ) . '%';
	$ids  = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('page','post') AND post_status NOT IN ('auto-draft','inherit') AND ( post_title LIKE %s OR post_name LIKE %s )
			UNION SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE m.meta_key = '_wp_old_slug' AND m.meta_value LIKE %s
			LIMIT 100",
			$like,
			$like,
			$like
		)
	);
	$out = array();
	foreach ( array_map( 'intval', (array) $ids ) as $id ) {
		$post = get_post( $id );
		if ( ! $post ) {
			continue;
		}
		$out[] = array(
			'id'     => $id,
			'type'   => $post->post_type,
			'status' => $post->post_status,
			'title'  => get_the_title( $post ),
			'slug'   => $post->post_name,
			'path'   => 'page' === $post->post_type ? get_page_uri( $post ) : $post->post_name,
			'old'    => array_map( 'strval', (array) get_post_meta( $id, '_wp_old_slug', false ) ),
		);
	}
	return $out;
}

/**
 * The two sections on the Tools page (read-only, GET).
 */
function rasb_page_word_check_section() {
	// phpcs:disable WordPress.Security.NonceVerification -- read-only views.
	$base = admin_url( 'tools.php?page=rasb-tools' );
	$one  = isset( $_GET['rasb_wc'] ) ? sanitize_text_field( wp_unslash( $_GET['rasb_wc'] ) ) : '';
	$all  = isset( $_GET['rasb_wc_all'] );
	$find = isset( $_GET['rasb_find'] ) ? sanitize_text_field( wp_unslash( $_GET['rasb_find'] ) ) : '';
	// phpcs:enable
	?>
	<hr>
	<h2 id="rasb-page-wc"><?php esc_html_e( 'Page word check', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Rule 2 for any page: the words of the old page text compared with the words the page shows (cleaned text + Specs table + H1). Every line the cleaner hides is listed with its rule. "Old price" lines stay hidden only where client agreed; every other hidden line must come back. Nothing is changed.', 'rasb' ); ?></p>
	<form method="get" action="<?php echo esc_url( admin_url( 'tools.php' ) ); ?>#rasb-page-wc">
		<input type="hidden" name="page" value="rasb-tools">
		<label><?php esc_html_e( 'Page path', 'rasb' ); ?> <input type="text" name="rasb_wc" value="<?php echo esc_attr( $one ); ?>" placeholder="rent-honda-click-in-bangkok" class="regular-text"></label>
		<?php submit_button( __( 'Check this page', 'rasb' ), 'secondary', '', false ); ?>
		<a class="button" href="<?php echo esc_url( add_query_arg( 'rasb_wc_all', '1', $base ) . '#rasb-page-wc' ); ?>"><?php esc_html_e( 'Check all pages (steps 4 and 5)', 'rasb' ); ?></a>
	</form>
	<?php
	if ( $all ) {
		rasb_page_word_check_table();
	}
	if ( '' !== $one ) {
		rasb_page_word_check_detail( $one );
	}
	?>
	<hr>
	<h2 id="rasb-find"><?php esc_html_e( 'Find a page', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Searches every page and post, any status (published, draft, private, pending, trash), by title, slug and old slug. Nothing is changed.', 'rasb' ); ?></p>
	<form method="get" action="<?php echo esc_url( admin_url( 'tools.php' ) ); ?>#rasb-find">
		<input type="hidden" name="page" value="rasb-tools">
		<input type="text" name="rasb_find" value="<?php echo esc_attr( $find ); ?>" placeholder="nmax">
		<?php submit_button( __( 'Search', 'rasb' ), 'secondary', '', false ); ?>
	</form>
	<?php if ( '' !== $find ) : ?>
		<?php $rasb_found = rasb_find_pages( $find ); ?>
		<?php if ( ! $rasb_found ) : ?>
			<p><?php esc_html_e( 'Nothing found.', 'rasb' ); ?></p>
		<?php else : ?>
			<table class="widefat striped">
				<thead><tr><th>ID</th><th><?php esc_html_e( 'Type', 'rasb' ); ?></th><th><?php esc_html_e( 'Status', 'rasb' ); ?></th><th><?php esc_html_e( 'Title', 'rasb' ); ?></th><th><?php esc_html_e( 'Path', 'rasb' ); ?></th><th><?php esc_html_e( 'Old slugs', 'rasb' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $rasb_found as $rasb_row ) : ?>
						<tr>
							<td><a href="<?php echo esc_url( (string) get_edit_post_link( $rasb_row['id'] ) ); ?>"><?php echo (int) $rasb_row['id']; ?></a></td>
							<td><?php echo esc_html( $rasb_row['type'] ); ?></td>
							<td><?php echo esc_html( $rasb_row['status'] ); ?></td>
							<td><?php echo esc_html( $rasb_row['title'] ); ?></td>
							<td><code>/<?php echo esc_html( $rasb_row['path'] ); ?>/</code></td>
							<td><?php echo esc_html( implode( ', ', $rasb_row['old'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	<?php endif; ?>
	<?php
}

/**
 * Summary table of every step 4 page.
 */
function rasb_page_word_check_table() {
	$base = admin_url( 'tools.php?page=rasb-tools' );
	$sum  = array(
		'pages'  => 0,
		'in'     => 0,
		'shown'  => 0,
		'prices' => 0,
		'other'  => 0,
		'bad'    => array(),
		'extras' => 0,
		'approved' => 0,
		'list'       => 0, // Words of the pages' Hidden prices rows.
	);
	$kept = array(); // Current deposits kept visible: [path, line, figure].
	$repl = array(); // Approved replacements: [path, old, new, label].
	$figs = array(); // Hidden prices of every page: [path, line, figure].
	if ( function_exists( 'rasb_old_text' ) ) {
		$home = rasb_old_text();
		foreach ( $home['removed'] as $line ) {
			if ( 'price' === $line['why'] ) {
				$figs[] = array( '/', $line['text'], $line['figure'] ?? $line['text'] );
			}
		}
	}
	?>
	<table class="widefat striped" style="margin-top:12px">
		<thead><tr><th><?php esc_html_e( 'Page', 'rasb' ); ?></th><th><?php esc_html_e( 'Template', 'rasb' ); ?></th><th><?php esc_html_e( 'Old words', 'rasb' ); ?></th><th><?php esc_html_e( 'Shown', 'rasb' ); ?></th><th><?php esc_html_e( 'Old price figures hidden (words)', 'rasb' ); ?></th><th><?php esc_html_e( 'Other words hidden (must be 0)', 'rasb' ); ?></th><th><?php esc_html_e( 'H1 (must be 1)', 'rasb' ); ?></th><th><?php esc_html_e( 'Prices visible (must be 0)', 'rasb' ); ?></th><th><?php esc_html_e( 'Empty headings (must be 0)', 'rasb' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( rasb_step4_pages() as $rasb_group => $rasb_paths ) : ?>
				<tr><th colspan="9"><?php echo esc_html( $rasb_group ); ?></th></tr>
				<?php foreach ( $rasb_paths as $rasb_path ) : ?>
					<?php $rasb_page = rasb_wc_page( $rasb_path ); ?>
					<tr>
						<td><a href="<?php echo esc_url( add_query_arg( 'rasb_wc', rawurlencode( $rasb_path ), $base ) . '#rasb-page-wc' ); ?>"><code>/<?php echo esc_html( $rasb_path ); ?>/</code></a></td>
						<?php if ( ! $rasb_page ) : ?>
							<td colspan="8"><strong>✘ <?php esc_html_e( 'page not found', 'rasb' ); ?></strong></td>
						<?php else : ?>
							<?php
							$rasb_r = rasb_page_word_check( $rasb_page );
							++$sum['pages'];
							$sum['in']     += $rasb_r['in'];
							$sum['shown']  += $rasb_r['shown'];
							$sum['prices'] += $rasb_r['price_words'];
							$sum['list']   += $rasb_r['list_words'];
							foreach ( $rasb_r['ui_labels'] as $rasb_lab ) {
								$sum['labels'][] = '/' . $rasb_path . '/: ' . $rasb_lab;
							}
							if ( isset( $rasb_r['off_photo'] ) && null !== $rasb_r['off_photo'] ) {
								$sum['off'][] = '/' . $rasb_path . '/: ' . ( '' === $rasb_r['off_photo'] ? __( 'no photo (specs band not printed)', 'rasb' ) : ( '-' === $rasb_r['off_photo'] ? __( 'no photo (specs shown)', 'rasb' ) : __( 'photo:', 'rasb' ) . ' ' . $rasb_r['off_photo'] ) );
							}
							foreach ( (array) ( $rasb_r['hidden_claims'] ?? array() ) as $rasb_hc ) {
								$sum['claims'][] = '/' . $rasb_path . '/: "' . $rasb_hc[0] . '" (' . $rasb_hc[1] . ')';
							}
							$sum['claims_words'] = ( $sum['claims_words'] ?? 0 ) + (int) ( $rasb_r['claims_words'] ?? 0 );
							if ( ! empty( $rasb_r['missing_imgs'] ) ) {
								$sum['missing_imgs'][] = '/' . $rasb_path . '/: ' . implode( ', ', $rasb_r['missing_imgs'] );
								$sum['missing_total'] = ( $sum['missing_total'] ?? 0 ) + count( $rasb_r['missing_imgs'] );
							}
							if ( ! empty( $rasb_r['lazy_fixed'] ) ) {
								$sum['lazy'][] = '/' . $rasb_path . '/: ' . (int) $rasb_r['lazy_fixed'];
								$sum['lazy_total'] = ( $sum['lazy_total'] ?? 0 ) + (int) $rasb_r['lazy_fixed'];
							}
							foreach ( $rasb_r['unmatched'] as $rasb_um ) {
								$sum['unmatched'][] = '/' . $rasb_path . '/: ' . $rasb_um . ( isset( $rasb_r['retired'][ $rasb_um ] ) ? ' (' . ( '' !== $rasb_r['retired'][ $rasb_um ] ? __( 'old photo:', 'rasb' ) . ' ' . $rasb_r['retired'][ $rasb_um ] : __( 'no old photo found', 'rasb' ) ) . ( ! empty( $rasb_r['rejected'][ $rasb_um ] ) ? '; ' . __( 'not used:', 'rasb' ) . ' ' . implode( ', ', $rasb_r['rejected'][ $rasb_um ] ) : '' ) . ')' : '' );
							}
							foreach ( $rasb_r['replaced'] as $rasb_rep ) {
								$repl[] = array( '/' . $rasb_path . '/', $rasb_rep[0], $rasb_rep[1], $rasb_rep[2] );
							}
							foreach ( $rasb_r['kept'] as $rasb_k ) {
								$kept[] = array( '/' . $rasb_path . '/', $rasb_k[0], $rasb_k[1], $rasb_k[2] ?? '' );
							}
							$sum['other']  += $rasb_r['other_words'];
							$sum['extras'] += $rasb_r['extras'];
							$sum['approved'] += $rasb_r['approved_words'];
							foreach ( $rasb_r['approved_parts'] as $rasb_k => $rasb_v ) {
								$sum['parts'][ $rasb_k ] = ( $sum['parts'][ $rasb_k ] ?? 0 ) + $rasb_v;
								if ( 'replaced' === $rasb_k && $rasb_v ) {
									$sum['parts_pages'][] = '/' . $rasb_path . '/ (' . $rasb_v . ')';
								}
							}
							foreach ( $rasb_r['figures'] as $rasb_fig ) {
								$figs[] = array( '/' . $rasb_path . '/', $rasb_fig[0], $rasb_fig[1] );
							}
							if ( $rasb_r['other_words'] || 1 !== $rasb_r['h1'] || $rasb_r['visible'] || $rasb_r['empty_heads'] ) {
								$sum['bad'][] = '/' . $rasb_path . '/';
							}
							?>
							<td><?php echo esc_html( get_page_template_slug( $rasb_page ) ? get_page_template_slug( $rasb_page ) : 'default' ); ?><?php echo 'publish' !== $rasb_page->post_status ? ' · ' . esc_html( $rasb_page->post_status ) : ''; ?></td>
							<td><?php echo (int) $rasb_r['in']; ?></td>
							<td><?php echo (int) $rasb_r['shown']; ?><?php echo ! empty( $rasb_r['hidden_claims'] ) ? '<br><small>' . esc_html( sprintf( /* translators: 1: sentences, 2: words. */ __( '+ hidden claims (approved): %1$d sentences, %2$d words', 'rasb' ), count( $rasb_r['hidden_claims'] ), (int) $rasb_r['claims_words'] ) ) . '</small>' : ''; ?></td>
							<td><?php echo (int) $rasb_r['price_words']; ?></td>
							<td><?php echo $rasb_r['other_words'] ? '<strong style="color:#b32d2e">' . (int) $rasb_r['other_words'] . '</strong>' : '✔ 0'; ?></td>
							<td><?php echo 1 === $rasb_r['h1'] ? '✔ 1' : '<strong style="color:#b32d2e">' . (int) $rasb_r['h1'] . '</strong>'; ?></td>
							<td><?php echo $rasb_r['visible'] ? '<strong style="color:#b32d2e">' . (int) count( $rasb_r['visible'] ) . ': ' . esc_html( implode( ', ', array_slice( $rasb_r['visible'], 0, 4 ) ) ) . '</strong>' : '✔ 0'; ?></td>
							<td><?php echo $rasb_r['empty_heads'] ? '<strong style="color:#b32d2e">' . (int) count( $rasb_r['empty_heads'] ) . ': ' . esc_html( implode( ' · ', array_slice( $rasb_r['empty_heads'], 0, 3 ) ) ) . '</strong>' : '✔ 0'; ?></td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
	// 0.7.1: one word count for the whole site (client): pages + homepage, each
	// counted by rasb_word_partition(); the price words must equal the words
	// of the Hidden prices list below.
	$hc   = isset( $home['count'] ) ? $home['count'] : array( 'in' => 0, 'shown' => 0, 'price' => 0, 'approved' => 0, 'other' => 0 );
	$site = array(
		'in'       => $sum['in'] + $hc['in'],
		'shown'    => $sum['shown'] + $hc['shown'],
		'price'    => $sum['prices'] + $hc['price'],
		'ui'       => $sum['approved'],
		'removed'  => $hc['approved'],
		'other'    => $sum['other'] + $hc['other'],
	);
	$list_words = 0;
	foreach ( $figs as $rasb_f ) {
		$list_words += count( rasb_old_text_words( $rasb_f[2] ) );
	}
	$adds_up = $site['in'] === $site['shown'] + $site['price'] + $site['ui'] + $site['removed'] + $site['other'];
	?>
	<p class="rasb-site-count" style="font-size:15px">
		<strong><?php esc_html_e( 'Whole site:', 'rasb' ); ?></strong>
		<?php
		printf(
			/* translators: 1: old words, 2: pages, 3: homepage, 4: shown, 5: old price words hidden, 6: approved UI words, 7: approved removals, 8: other hidden. */
			esc_html__( '%1$d old words (%2$d pages + %3$d homepage) = %4$d shown + %5$d old price words hidden + %6$d approved UI words + %7$d approved removals (homepage bike list, client OK 23 Nov 2026; homepage stats band replaced, client OK 24 Nov 2026) + %8$d other hidden (must be 0)', 'rasb' ),
			(int) $site['in'],
			(int) $sum['in'],
			(int) $hc['in'],
			(int) $site['shown'],
			(int) $site['price'],
			(int) $site['ui'],
			(int) $site['removed'],
			(int) $site['other']
		);
		echo ' ' . ( $adds_up && ! $site['other'] ? '<strong style="color:#0B6E6B">✔</strong>' : '<strong style="color:#b32d2e">✘</strong>' );
		?>
		<br>
		<?php
		printf(
			/* translators: 1: old price words hidden, 2: words of the Hidden prices list. */
			esc_html__( 'Old price words hidden %1$d = Hidden prices list %2$d words', 'rasb' ),
			(int) $site['price'],
			(int) $list_words
		);
		echo ' ' . ( $site['price'] === $list_words ? '<strong style="color:#0B6E6B">✔</strong>' : '<strong style="color:#b32d2e">✘ ' . esc_html__( 'not equal: send this report to Claude', 'rasb' ) . '</strong>' );
		$rasb_parts = $sum['parts'] ?? array();
		echo '<br>' . esc_html(
			sprintf(
				/* translators: 1: approved words, 2: counter start numbers, 3: carousel labels, 4: approved e-mail replacements, 5: pages. */
				__( 'Approved UI words %1$d = old counter start numbers %2$d + carousel "Previous" / "Next" and lone builder labels ("Divider", "Next") %3$d + approved e-mail replacements %4$d (%5$s); a word is approved at most as often as the page has it.', 'rasb' ),
				(int) $site['ui'],
				(int) ( $rasb_parts['counters'] ?? 0 ),
				(int) ( $rasb_parts['ui'] ?? 0 ),
				(int) ( $rasb_parts['replaced'] ?? 0 ),
				implode( ', ', $sum['parts_pages'] ?? array() )
			)
		);
		?>
	</p>
	<p class="rasb-cp3-summary" style="font-size:14px">
		<strong><?php esc_html_e( 'Checkpoint 3 summary (pages without the homepage):', 'rasb' ); ?></strong>
		<?php
		printf(
			/* translators: 1: pages, 2: old words, 3: shown, 4: old price words hidden, 5: other words hidden, 6: words only in the Elementor data, shown. */
			esc_html__( '%1$d pages checked · %2$d old words · %3$d shown · %4$d old price words hidden (approved exception) · %5$d other words hidden · %6$d words from sliders / carousels shown', 'rasb' ),
			(int) $sum['pages'],
			(int) $sum['in'],
			(int) $sum['shown'],
			(int) $sum['prices'],
			(int) $sum['other'],
			(int) $sum['extras']
		);
		echo ' · ' . esc_html( sprintf( /* translators: %d: words. */ __( '%d approved UI words (old counter start numbers replaced by the real number, carousel "Previous" / "Next")', 'rasb' ), (int) $sum['approved'] ) );
		echo ' · ';
		echo $sum['bad'] ? '<strong style="color:#b32d2e">' . esc_html( sprintf( /* translators: %s: pages. */ __( 'To fix (hidden words, H1 ≠ 1, prices visible or empty headings): %s', 'rasb' ), implode( ', ', $sum['bad'] ) ) ) . '</strong>' : '<strong style="color:#0B6E6B">✔ ' . esc_html__( 'Every page: 0 other words hidden, 1 H1, 0 prices visible, 0 empty headings.', 'rasb' ) . '</strong>';
		?>
	</p>
	<?php rasb_hidden_prices_table( $figs, $sum, $kept ); ?>
	<?php rasb_replacements_list( $repl ); ?>
	<?php if ( ! empty( $sum['labels'] ) ) : ?>
		<p><strong><?php esc_html_e( 'Page builder labels left as text, not shown (approved UI words):', 'rasb' ); ?></strong> <?php echo esc_html( implode( ' · ', $sum['labels'] ) ); ?></p>
	<?php endif; ?>
	<?php if ( ! empty( $sum['off'] ) ) : ?>
		<p><strong><?php esc_html_e( '"Not available" bike pages, photo (greyed out):', 'rasb' ); ?></strong> <?php echo esc_html( implode( ' · ', $sum['off'] ) ); ?></p>
	<?php endif; ?>
	<?php if ( ! empty( $sum['claims'] ) ) : ?>
		<p><strong><?php echo esc_html( sprintf( /* translators: 1: sentences, 2: words. */ __( 'Hidden claims (approved, client 27 Nov): %1$d sentences, %2$d words', 'rasb' ), count( $sum['claims'] ), (int) ( $sum['claims_words'] ?? 0 ) ) ); ?></strong> <?php esc_html_e( '(counted in the approved words of the whole-site line; "other hidden" must still be 0)', 'rasb' ); ?></p>
		<ul class="ul-disc"><?php foreach ( $sum['claims'] as $rasb_line ) : ?><li><?php echo esc_html( $rasb_line ); ?></li><?php endforeach; ?></ul>
	<?php endif; ?>
	<?php if ( ! empty( $sum['missing_imgs'] ) ) : ?>
		<p><strong><?php esc_html_e( 'Old image files missing in uploads (404, not shown; no words):', 'rasb' ); ?></strong> <?php echo esc_html( (int) $sum['missing_total'] . ' — ' . implode( ' · ', $sum['missing_imgs'] ) ); ?></p>
	<?php endif; ?>
	<?php if ( ! empty( $sum['lazy'] ) ) : ?>
		<p><strong><?php esc_html_e( 'Old lazy-load images repaired (empty src, real file in data-src):', 'rasb' ); ?></strong> <?php echo esc_html( (int) $sum['lazy_total'] . ' — ' . implode( ' · ', $sum['lazy'] ) ); ?></p>
	<?php endif; ?>
	<?php if ( ! empty( $sum['unmatched'] ) ) : ?>
		<p><strong><?php esc_html_e( 'Old bike list cards not matched to a fleet bike (kept as old text cards):', 'rasb' ); ?></strong> <?php echo esc_html( implode( ' · ', $sum['unmatched'] ) ); ?></p>
	<?php endif; ?>
	<?php
}

/**
 * Detail of one page: hidden lines and missing words.
 *
 * @param string $path Page path.
 */
function rasb_page_word_check_detail( $path ) {
	$page = rasb_wc_page( $path );
	if ( ! $page ) {
		echo '<p><strong>✘ ' . esc_html__( 'Page not found (published, draft or private).', 'rasb' ) . '</strong></p>';
		return;
	}
	$r = rasb_page_word_check( $page );
	?>
	<h3><?php echo esc_html( get_the_title( $page ) ); ?> <code>/<?php echo esc_html( get_page_uri( $page ) ); ?>/</code></h3>
	<p>
		<?php
		printf(
			/* translators: 1: old words, 2: shown, 3: in the Specs table, 4: old price words hidden, 5: other words hidden. */
			esc_html__( '%1$d old words · %2$d shown (%3$d in the Specs table) · %4$d old price words hidden · %5$d other words hidden', 'rasb' ) . ' · H1: ' . (int) $r['h1'],
			(int) $r['in'],
			(int) $r['shown'],
			(int) $r['specs'],
			(int) $r['price_words'],
			(int) $r['other_words']
		);
		?>
	</p>
	<?php if ( $r['extras'] || $r['extra_imgs'] ) : ?>
		<p>
			<?php
			printf(
				/* translators: 1: words, 2: photos. */
				esc_html__( 'From the Elementor data, not in the page text (sliders, carousels…), shown under the old text: %1$d words, %2$d photos (gallery).', 'rasb' ),
				(int) $r['extras'],
				(int) $r['extra_imgs']
			);
			?>
		</p>
	<?php endif; ?>
	<?php
	if ( $r['figures'] || $r['kept'] ) {
		$rasb_rows = array();
		foreach ( $r['figures'] as $rasb_fig ) {
			$rasb_rows[] = array( '/' . get_page_uri( $page ) . '/', $rasb_fig[0], $rasb_fig[1] );
		}
		$rasb_kept = array();
		foreach ( $r['kept'] as $rasb_k ) {
			$rasb_kept[] = array( '/' . get_page_uri( $page ) . '/', $rasb_k[0], $rasb_k[1], $rasb_k[2] ?? '' );
		}
		rasb_hidden_prices_table( $rasb_rows, null, $rasb_kept );
	}
	?>
	<?php if ( $r['visible'] ) : ?>
		<p><strong style="color:#b32d2e"><?php esc_html_e( 'Prices still visible on the page (must be 0):', 'rasb' ); ?> <?php echo esc_html( implode( ' · ', $r['visible'] ) ); ?></strong></p>
	<?php endif; ?>
	<?php rasb_replacements_list( $r['replaced'], '/' . get_page_uri( $page ) . '/' ); ?>
	<?php if ( $r['empty_heads'] ) : ?>
		<p><strong style="color:#b32d2e"><?php esc_html_e( 'Headings with nothing under them (must be 0):', 'rasb' ); ?> <?php echo esc_html( implode( ' · ', $r['empty_heads'] ) ); ?></strong></p>
	<?php endif; ?>
	<?php if ( $r['comparison'] ) : ?>
		<p><?php echo esc_html( sprintf( /* translators: %d: words. */ __( 'Comparison table (from image, client OK 24 Nov 2026): %d new page words (the old ones were in the two screenshots; not old words, outside the count). Staging only until client approves the claims.', 'rasb' ), $r['comparison'] ) ); ?></p>
	<?php endif; ?>
	<?php if ( $r['ui_labels'] ) : ?>
		<p><?php esc_html_e( 'Page builder labels left as text, not shown (approved UI words; "Divider" is a line now):', 'rasb' ); ?> <?php echo esc_html( implode( ' · ', $r['ui_labels'] ) ); ?></p>
	<?php endif; ?>
	<?php if ( ! empty( $r['hidden_claims'] ) ) : ?>
		<p><strong><?php echo esc_html( sprintf( /* translators: 1: sentences, 2: words. */ __( 'Hidden claims (approved, client 27 Nov): %1$d sentences, %2$d words', 'rasb' ), count( $r['hidden_claims'] ), (int) ( $r['claims_words'] ?? 0 ) ) ); ?></strong></p>
		<ul class="ul-disc"><?php foreach ( $r['hidden_claims'] as $rasb_hc ) : ?><li><?php echo esc_html( '"' . $rasb_hc[0] . '" (' . $rasb_hc[1] . ')' ); ?></li><?php endforeach; ?></ul>
	<?php endif; ?>
	<?php if ( ! empty( $r['missing_imgs'] ) ) : ?>
		<p><?php echo esc_html( __( 'Old image files missing in uploads (404, not shown):', 'rasb' ) . ' ' . implode( ', ', $r['missing_imgs'] ) ); ?></p>
	<?php endif; ?>
	<?php if ( ! empty( $r['lazy_fixed'] ) ) : ?>
		<p><?php echo esc_html( sprintf( /* translators: %d: number of images. */ __( 'Old lazy-load images repaired on this page: %d', 'rasb' ), (int) $r['lazy_fixed'] ) ); ?></p>
	<?php endif; ?>
	<?php if ( $r['unmatched'] ) : ?>
		<p><?php esc_html_e( 'Old bike list cards not matched to a fleet bike (kept as old text cards):', 'rasb' ); ?> <?php echo esc_html( implode( ' · ', $r['unmatched'] ) ); ?></p>
	<?php endif; ?>
	<?php if ( $r['layouts'] ) : ?>
		<p>
			<?php esc_html_e( 'Layouts used (inc/layouts.php):', 'rasb' ); ?>
			<?php
			$rasb_parts = array();
			foreach ( $r['layouts'] as $rasb_k => $rasb_n ) {
				$rasb_parts[] = $rasb_k . ( $rasb_n > 1 ? ' ×' . $rasb_n : '' );
			}
			echo esc_html( implode( ' · ', $rasb_parts ) );
			?>
		</p>
	<?php endif; ?>
	<details>
		<summary><?php esc_html_e( 'Sample for Claude: the old text as saved, and as shown (copy both)', 'rasb' ); ?></summary>
		<p><label><?php esc_html_e( 'Old text as saved (post_content):', 'rasb' ); ?><br><textarea class="large-text code" rows="6" readonly onclick="this.select()"><?php echo esc_textarea( (string) $page->post_content ); ?></textarea></label></p>
		<p><label><?php esc_html_e( 'As shown (cleaned + layouts):', 'rasb' ); ?><br><textarea class="large-text code" rows="6" readonly onclick="this.select()"><?php echo esc_textarea( $r['clean_html'] ); ?></textarea></label></p>
	</details>
	<?php if ( $r['counters'] ) : ?>
		<p>
			<?php esc_html_e( 'Old Elementor counters (the page text held the start number; Elementor counted up to the end number): now the real number.', 'rasb' ); ?>
			<?php
			foreach ( $r['counters'] as $rasb_c ) {
				echo ' <code>' . esc_html( $rasb_c[2] . ': ' . $rasb_c[0] . ' → ' . $rasb_c[1] ) . '</code>';
			}
			?>
		</p>
	<?php endif; ?>
	<?php if ( $r['ui'] ) : ?>
		<p>
			<?php esc_html_e( 'Approved UI words hidden (Elementor carousel buttons, not page content):', 'rasb' ); ?>
			<code><?php echo esc_html( implode( ', ', $r['ui'] ) ); ?></code>
		</p>
	<?php endif; ?>
	<?php if ( $r['hidden'] ) : ?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Why', 'rasb' ); ?></th><th><?php esc_html_e( 'Cleaner rule', 'rasb' ); ?></th><th><?php esc_html_e( 'Hidden line', 'rasb' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $r['hidden'] as $rasb_line ) : ?>
					<tr><td><?php echo esc_html( $rasb_line['why'] ); ?></td><td><code><?php echo esc_html( $rasb_line['rule'] ); ?></code></td><td><?php echo esc_html( $rasb_line['text'] ); ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<?php if ( $r['missing'] ) : ?>
		<p><strong><?php esc_html_e( 'Words not shown (word × times):', 'rasb' ); ?></strong>
			<?php
			$rasb_parts = array();
			foreach ( $r['missing'] as $rasb_w => $rasb_n ) {
				$rasb_parts[] = $rasb_w . ( $rasb_n > 1 ? ' ×' . $rasb_n : '' );
			}
			echo esc_html( implode( ' · ', $rasb_parts ) );
			?>
		</p>
	<?php else : ?>
		<p><strong style="color:#0B6E6B">✔ <?php esc_html_e( 'Every word of the old page text is shown.', 'rasb' ); ?></strong></p>
	<?php endif; ?>
	<?php
}

/**
 * The "Hidden prices" table: page, old line with the figure marked, figure,
 * words (0.6.9, B3: how many words the figure is, so lines and words can be
 * matched with the summary), CSV / text export for client. Under it: "N lines
 * = M words (lines hiding 2 words: K)", where the summary's number comes
 * from, and the current deposits kept visible (client, 24 Nov 2026).
 *
 * @param array<int,array{0:string,1:string,2:string}> $rows Page, line, figure.
 * @param array|null                                   $sum  Summary sums of rasb_page_word_check_table() (null: one page).
 * @param array<int,array{0:string,1:string,2:string}> $kept Current deposits kept visible: page, line, figure.
 */
function rasb_hidden_prices_table( $rows, $sum = null, $kept = array() ) {
	?>
	<h3 id="rasb-hidden-prices"><?php esc_html_e( 'Hidden prices', 'rasb' ); ?> (<?php echo (int) count( $rows ); ?>)</h3>
	<p><?php esc_html_e( 'Old price figures hidden on the new pages (client, 23 Nov 2026: only the figures, the rest of each line stays visible).', 'rasb' ); ?></p>
	<?php
	if ( $rows ) :
		$mark  = static function ( $line, $figure ) {
			$pos = mb_strpos( $line, $figure );
			return false === $pos ? $line . ' [' . $figure . ']' : mb_substr( $line, 0, $pos ) . '[' . $figure . ']' . mb_substr( $line, $pos + mb_strlen( $figure ) );
		};
		$words = 0;
		$by    = array(); // Words per line => lines.
		$home  = 0;       // Words of the homepage rows ("/": not in the pages' summary).
		$csv   = '"Page","Old line (figure in [ ])","Figure hidden","Words"' . "\n";
		foreach ( $rows as $i => $row ) {
			$n            = count( rasb_old_text_words( $row[2] ) );
			$rows[ $i ][3] = $n;
			$words       += $n;
			$by[ $n ]     = ( $by[ $n ] ?? 0 ) + 1;
			if ( '/' === $row[0] ) {
				$home += $n;
			}
			$cells = array( $row[0], $mark( $row[1], $row[2] ), $row[2], (string) $n );
			$csv  .= implode( ',', array_map( static function ( $c ) { return '"' . str_replace( '"', '""', $c ) . '"'; }, $cells ) ) . "\n";
		}
		ksort( $by );
		?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Page', 'rasb' ); ?></th><th><?php esc_html_e( 'Old line (figure in [ ])', 'rasb' ); ?></th><th><?php esc_html_e( 'Figure hidden', 'rasb' ); ?></th><th><?php esc_html_e( 'Words', 'rasb' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr><td><code><?php echo esc_html( $row[0] ); ?></code></td><td><?php echo esc_html( $mark( $row[1], $row[2] ) ); ?></td><td><strong><?php echo esc_html( $row[2] ); ?></strong></td><td><?php echo (int) $row[3]; ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="rasb-hidden-prices-count">
			<strong>
				<?php
				/* translators: 1: lines, 2: words, 3: lines hiding 2 words. */
				echo esc_html( sprintf( __( '%1$d lines = %2$d words (lines hiding 2 words: %3$d)', 'rasb' ), count( $rows ), $words, $by[2] ?? 0 ) );
				?>
			</strong>
			<?php
			$parts = array();
			foreach ( $by as $n => $lines ) {
				/* translators: 1: words hidden per line, 2: lines. */
				$parts[] = sprintf( __( 'hiding %1$d word(s): %2$d lines', 'rasb' ), $n, $lines );
			}
			echo esc_html( ' · ' . implode( ' · ', $parts ) );
			?>
		</p>
		<?php if ( is_array( $sum ) ) : ?>
			<p class="description">
				<?php
				printf(
					/* translators: 1: pages' price words, 2: homepage price words. */
					esc_html__( 'Of these: %1$d words on the checked pages + %2$d on the homepage (rows "/"). Every figure counts the same way everywhere: the words of the figure ("350THB/Day" = 2 words). Old price lines the cleaner hid whole are rows here too.', 'rasb' ),
					(int) $sum['list'],
					(int) $home
				);
				?>
			</p>
		<?php endif; ?>
		<p>
			<a class="button" download="rasb-hidden-prices.csv" href="<?php echo esc_attr( 'data:text/csv;charset=utf-8,' . rawurlencode( "\xEF\xBB\xBF" . $csv ) ); ?>"><?php esc_html_e( 'Download CSV', 'rasb' ); ?></a>
		</p>
		<p><label for="rasb-hidden-prices-text"><?php esc_html_e( 'Or copy this text:', 'rasb' ); ?></label></p>
		<textarea id="rasb-hidden-prices-text" class="large-text code" rows="8" readonly onclick="this.select()"><?php echo esc_textarea( $csv ); ?></textarea>
	<?php else : ?>
		<p><?php esc_html_e( 'None.', 'rasb' ); ?></p>
	<?php endif; ?>
	<?php if ( $kept ) : ?>
		<h4><?php esc_html_e( 'Figures kept visible (current prices, not old prices: client, 24 Nov 2026)', 'rasb' ); ?> (<?php echo (int) count( $kept ); ?>)</h4>
		<ul>
			<?php foreach ( $kept as $row ) : ?>
				<li><code><?php echo esc_html( $row[0] ); ?></code> <?php echo esc_html( wp_trim_words( $row[1], 30 ) ); ?> → <strong><?php echo esc_html( $row[2] ); ?></strong><?php echo ! empty( $row[3] ) ? ' (' . esc_html( $row[3] ) . ')' : ''; ?></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php
}

/**
 * Price figures still visible in some HTML (the same detection as the
 * cleaner, block by block, on a copy: nothing is changed).
 *
 * @param string $html HTML.
 * @return string[] Figures.
 */
function rasb_visible_price_figures( $html ) {
	if ( '' === trim( (string) $html ) || ! class_exists( 'DOMDocument' ) || ! function_exists( 'rasb_dom_hide_price_figures' ) ) {
		return array();
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-visible">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp   = new DOMXPath( $dom );
	$root = $xp->query( '//div[@id="rasb-visible"]' )->item( 0 );
	// 0.8.4: today's prices printed by the theme in the old text (Rental
	// options card, theme bike cards) are not old prices; 0.9.24: nor the
	// approved comparison table ("from ฿300 scooters", theme text, top
	// motorcycle page). Only the old page text is checked.
	if ( $root ) {
		$theme = array( 'rental-options__price', 'bike-card', 'cmp-wrap' );
		$cond  = implode( ' or ', array_map( static function ( $c ) { return 'contains(concat(" ", normalize-space(@class), " "), " ' . $c . ' ")'; }, $theme ) );
		foreach ( iterator_to_array( $xp->query( './/*[' . $cond . ']', $root ) ) as $now ) {
			$now->parentNode->removeChild( $now );
		}
	}
	return $root ? array_column( rasb_dom_hide_price_figures( $xp, $root ), 1 ) : array();
}

/**
 * "Approved replacements" list (the client's written OK, display time only; the
 * old words count as approved, not as other hidden).
 *
 * @param array  $rows [path, old, new, label] or [old, new, label] with $path.
 * @param string $path Page path when the rows have none.
 */
function rasb_replacements_list( $rows, $path = '' ) {
	if ( ! $rows ) {
		return;
	}
	?>
	<h4><?php esc_html_e( 'Approved replacements (display only, page text unchanged)', 'rasb' ); ?> (<?php echo (int) count( $rows ); ?>)</h4>
	<ul>
		<?php foreach ( $rows as $rasb_row ) : ?>
			<?php $rasb_row = '' !== $path ? array_merge( array( $path ), $rasb_row ) : $rasb_row; ?>
			<li><code><?php echo esc_html( $rasb_row[0] ); ?></code> <?php echo esc_html( wp_strip_all_tags( $rasb_row[1] ) ); ?> → <strong><?php echo esc_html( wp_strip_all_tags( $rasb_row[2] ) ); ?></strong> (<?php echo esc_html( $rasb_row[3] ); ?>)</li>
		<?php endforeach; ?>
	</ul>
	<?php
}
