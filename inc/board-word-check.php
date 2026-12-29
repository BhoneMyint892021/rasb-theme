<?php
/**
 * Tools → RASB tools → "Board pages word check" (rule 2, read-only).
 *
 * The new-design pages (homepage + board pages) are theme templates, so the
 * old page text is not printed from the database: this check proves that
 * every old word is still shown. For each page:
 * - old words: the old Elementor texts (_elementor_data, every text setting,
 *   incl. accordion / tab / list items), else the page text;
 * - shown words: the page as visitors see it (the browser loads it, same
 *   address, the <main> part: header and footer not counted);
 * - missing: old words not shown (each word counted as often as it was old).
 * Same word rule as every other check (rasb_old_text_words()). Changes nothing.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Text settings of Elementor widgets that visitors see. */
function rasb_bwc_text_keys() {
	return array( 'title', 'editor', 'description_text', 'title_text', 'text', 'tab_title', 'tab_content', 'testimonial_content', 'testimonial_name', 'testimonial_job', 'heading', 'sub_heading', 'description', 'content', 'button_text', 'inner_text', 'alert_title', 'alert_description', 'prefix', 'suffix', 'ending_number', 'before_text', 'highlighted_text', 'after_text', 'rotating_text', 'link_text', 'item_title', 'item_description', 'field_label', 'placeholder', 'acceptance_text', 'html' );
}

/**
 * Collects visible texts from Elementor elements.
 *
 * @param array    $node  Elements / settings.
 * @param string[] $out   Texts.
 * @param bool     $in_settings Inside a settings array.
 */
function rasb_bwc_walk( $node, &$out, $in_settings = false ) {
	if ( ! is_array( $node ) ) {
		return;
	}
	$keys = rasb_bwc_text_keys();
	if ( isset( $node['widgetType'] ) && in_array( $node['widgetType'], array( 'divider', 'spacer' ), true ) ) {
		return; // Builder labels ("Divider"), never shown (approved UI words, like MCRB).
	}
	foreach ( $node as $k => $v ) {
		if ( is_array( $v ) ) {
			rasb_bwc_walk( $v, $out, $in_settings || 'settings' === $k );
		} elseif ( $in_settings && is_string( $k ) && is_string( $v ) && in_array( $k, $keys, true ) && '' !== trim( $v ) ) {
			$out[] = $v;
		}
	}
}

/**
 * Old words of a page.
 *
 * @param WP_Post $post Page.
 * @return string[]
 */
function rasb_bwc_old_words( $post ) {
	$data  = json_decode( (string) get_post_meta( $post->ID, '_elementor_data', true ), true );
	$texts = array();
	if ( is_array( $data ) ) {
		rasb_bwc_walk( $data, $texts );
	}
	$html = $texts ? implode( ' ', $texts ) : (string) $post->post_content;
	if ( ! $texts && 'product' === $post->post_type ) {
		$html = $post->post_excerpt . ' ' . $html; // Short description + description.
	}
	// The staging clone wrote its own address into the old text: count the live one.
	$html = str_replace( (string) wp_parse_url( home_url(), PHP_URL_HOST ), 'rentascooterbangkok.com', $html );
	return rasb_old_text_words( rasb_old_text_plain( $html ) );
}

/**
 * Approved changes (client, in writing): page label => [words, reason].
 *
 * @return array<string,array{0:string[],1:string}>
 */
function rasb_bwc_approved() {
	return array(
		'Contact-Us' => array( array( 'name', 'phone', 'country', 'code', 'country', 'code', 'message' ), 'Old Elementor form labels: the form is now the theme form, the same as MRB / MCRB (client, 8 Dec 2026).' ),
		'FAQ' => array( array( 'if', 'you', 'have', 'an', 'international', 'driving', 'license', 'it\'s', 'recommended', 'to', 'bring', 'it', 'so', 'you', 'get', 'third', 'party', 'insurance' ), 'Old sentence "If you have an international driving license, it\'s recommended to bring it, so you get third party insurance." removed (approved by client, 23 Dec 2026).' ),
		'Home' => array( array( 'for', 'more', 'than', '4', 'years', 'semi-automatic', 'kawasaki', 'ksr' ), '"for more than 4 years" is now "since 2013", "semi-automatic Kawasaki KSR" is now "Honda MSX 125" (client, 24 Dec 2026).' ),
		// Old price figures hidden (rule: old prices hidden on every page; client OK for these, 11 Dec 2026).
		'Party page: vintage-limousine-renting-bangkok'    => array( array( '47,000' ), 'Old price figure hidden (client OK, 11 Dec 2026).' ),
		'Party page: vintage-limousine-renting-bangkok-fr' => array( array( '47,000', 'qu' ), 'Old price figure hidden (client OK, 11 Dec 2026); "qu" is shown ("qu’elle" / "qu’élégante": apostrophe counted apart).' ),
		'Party page: vintage-limo-ru'                      => array( array( '47,000' ), 'Old price figure hidden (client OK, 11 Dec 2026).' ),
		'Tours page: tours-tourism-bangkok'                => array( array( '20', 'baht' ), 'Old price figure hidden (client OK, 11 Dec 2026).' ),
		'Language copy: contact-us-rent-a-scooter-fr'      => array( array( '20', 'บาท', '20', 'bahts' ), 'Old price figures hidden (client OK, 11 Dec 2026).' ),
		'Language copy: home-fr'                           => array( array( '3000', 'bahts', '900', 'bahts' ), 'Old price figures in an old review hidden, like /home-ru/ (client OK, 11 Dec 2026).' ),
		'Party page: vintage-limousine-renting-bangkok-jp' => array( array( '価格は', '47,000から' ), 'Old price figure "฿47,000" hidden (client OK, 11 Dec 2026); "価格は" and "から" are shown (Japanese has no spaces, so the check read them glued to the figure).' ),
		'Language copy: contact-us-rent-a-scooter-jp'      => array( array( '20', 'บาท' ), 'Old price figure hidden (client OK, 11 Dec 2026).' ),
		'Language copy: contact-us-rent-a-scooter-ru'      => array( array( '20', 'บาท' ), 'Old price figure hidden (client OK, 11 Dec 2026).' ),
		'Bike: Yamaha XMAX 300'                            => array( array( 'maxi' ), 'Shown as "maxi-scooter" (in the old text "scooter" was a link, so the old words read "maxi-" + "scooter").' ),
		'Blog: Comparing Rates and Services: Bikes for Hire in Bangkok 2024' => array( array( '200-300', 'thb', 'thb', 'thb', '350-500', 'per', 'per', '1,500', 'day' ), 'Old price figures hidden (rule: old prices hidden on every page, like MCRB).' ),
		'Russian homepage' => array( array_merge( function_exists( 'rasb_home_ru_hidden_price_words' ) ? rasb_home_ru_hidden_price_words() : array(), array( 'на', 'протижении', '4', 'доkawasakiksr' ) ), 'Old price figures in an old review hidden ("3000 baht", "900 baht"), the rest of the line kept (rule: old prices hidden on every page). "4 года" is now "с 2013 года", "KawasakiKSR" is now "Honda MSX 125" (client, 24 Dec 2026).' ),
	);
}

/** Pages of the new design: label => WP_Post. */
function rasb_bwc_pages() {
	$pages = array();
	$front = (int) get_option( 'page_on_front' );
	if ( $front ) {
		$pages['Home'] = get_post( $front );
	}
	$slugs = array(
		'About'               => RASB_ABOUT_SLUG,
		'Scooter Driving Lessons' => RASB_LESSON_SLUG,
		'FAQ'                 => RASB_FAQ_SLUG,
		'Policy'              => RASB_POLICY_SLUG,
		'Contact-Us'          => RASB_CONTACT_SLUG,
		'Our Scooters'        => RASB_FLEET_SLUG,
		'For Freelancers'     => RASB_JOBS_SLUG,
	);
	foreach ( $slugs as $label => $slug ) {
		$p = get_page_by_path( $slug );
		if ( $p ) {
			$pages[ $label ] = $p;
		}
	}
	// Language copies and party pages (client, 11 Dec 2026, inc/special-pages.php).
	if ( function_exists( 'rasb_special_pages' ) ) {
		$kinds = array( 'home-ru' => 'Russian homepage', 'lang' => 'Language copy', 'party' => 'Party page', 'tours' => 'Tours page' );
		foreach ( rasb_special_pages() as $key => $group ) {
			foreach ( $group['pages'] as $p ) {
				if ( 'publish' === $p->post_status ) {
					$pages[ 'home-ru' === $key ? $kinds[ $key ] : $kinds[ $key ] . ': ' . $p->post_name ] = $p;
				}
			}
		}
	}
	// Step 5 (11 Dec 2026): every other published page (standard page design).
	// Left out: the blog page (post list), the WooCommerce pages (cart,
	// checkout, account, shop) and the French WooCommerce pages (client, 11 Dec
	// 2026: kept as they are until the languages decision).
	$done = array();
	foreach ( $pages as $p ) {
		$done[ (int) $p->ID ] = true;
	}
	$keep = array( RASB_BLOG_SLUG, 'shop', 'cart', 'checkout', 'my-account', 'boutique', 'mon-compte', 'commande', 'shop-2', 'shop-3', 'my-account-2', 'my-account-3' );
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true, 'lang' => '' ) ) as $p ) {
		if ( isset( $done[ (int) $p->ID ] ) || (int) get_option( 'page_for_posts' ) === (int) $p->ID || in_array( $p->post_name, $keep, true ) ) {
			continue;
		}
		$pages[ 'Page: ' . get_page_uri( $p ) ] = $p;
	}
	// Bike pages (/product/…) and blog posts (developer, 8 Dec 2026); 'lang' => '': every
	// Polylang language too (0.14.11: the /ja/ posts were left out).
	foreach ( array( 'product' => 'Bike', 'post' => 'Blog' ) as $type => $kind ) {
		if ( ! post_type_exists( $type ) ) {
			continue;
		}
		$ids = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true, 'lang' => '' ) );
		foreach ( $ids as $id ) {
			$label = $kind . ': ' . get_the_title( $id );
			if ( isset( $pages[ $label ] ) ) {
				$label .= ' (' . get_post_field( 'post_name', $id ) . ')'; // Two posts with the same title: both checked (0.14.10).
			}
			$pages[ $label ] = get_post( $id );
		}
	}
	return array_filter( $pages );
}

/** The tools-page section (the browser does the counting). */
function rasb_board_word_check_section() {
	$rows = array();
	foreach ( rasb_bwc_pages() as $label => $post ) {
		$rows[] = array(
			'label' => $label,
			'url'   => get_permalink( $post ),
			'old'   => rasb_bwc_old_words( $post ),
			'ok'    => rasb_bwc_approved()[ $label ] ?? array( array(), '' ),
		);
		// /ja/elementor-6987/: WordPress shows the old "..." as "…", so one long Japanese
		// token reads differently; the same words are shown (checked 11 Dec 2026).
		if ( 'elementor-6987' === $post->post_name ) {
			$rows[ count( $rows ) - 1 ]['ok'] = array( array( 'カンボジアなどの国境の国に行くこともできます...アジアには美しくユニークな風景がたくさんあるので' ), 'Shown: WordPress prints the old "..." as "…" inside one Japanese sentence (same words).' );
		}
		// Checkout copies: their old WooCommerce form labels stay removed (client, 11 Dec 2026).
		if ( preg_match( '/^Language copy: checkout-(fr|jp|ru)$/', $label ) ) {
			$rows[ count( $rows ) - 1 ]['ok'] = array( rasb_bwc_old_words( $post ), 'Old WooCommerce checkout form labels, removed (no checkout on the new site; client, 11 Dec 2026).' );
		}
	}
	?>
	<h2><?php esc_html_e( 'Board pages word check (rule 2, read-only)', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Old words of each new-design page (old Elementor texts) against the words visitors see now (the page part, without header and footer). "Missing" must be 0, or listed as an approved change.', 'rasb' ); ?></p>
	<p><button type="button" class="button button-primary" id="rasb-bwc-run"><?php esc_html_e( 'Run the check', 'rasb' ); ?></button></p>
	<div id="rasb-bwc-out"></div>
	<script>
	(function(){
		var rows = <?php echo wp_json_encode( $rows ); ?>;
		var re = /[\p{L}\p{N}][\p{L}\p{N}\p{M}'’.,-]*[\p{L}\p{N}]|[\p{L}\p{N}]/gu;
		function norm(w){ return w.toLowerCase().replace(/’/g, "'"); }
		function esc(s){ var d=document.createElement('div'); d.textContent=s; return d.innerHTML; }
		document.getElementById('rasb-bwc-run').addEventListener('click', async function(){
			var out = document.getElementById('rasb-bwc-out'), html = '<table class="widefat striped"><thead><tr><th>Page</th><th>Old words</th><th>Shown</th><th>Approved changes</th><th>Missing</th><th>Missing words</th></tr></thead><tbody>', total = 0;
			out.textContent = 'Checking…';
			for (var i = 0; i < rows.length; i++) {
				var r = rows[i], text = '';
				try {
					var res = await fetch(r.url + (r.url.indexOf('?') < 0 ? '?' : '&') + 'rasb_wc=' + Date.now(), {credentials: 'same-origin'});
					var doc = new DOMParser().parseFromString(await res.text(), 'text/html');
					var main = doc.querySelector('main') || doc.body;
					main.querySelectorAll('script,style,noscript').forEach(function(n){ n.remove(); });
					main.querySelectorAll('*').forEach(function(n){ n.insertAdjacentText('afterend', ' '); });
					text = main.textContent + ' ' + [].map.call(main.querySelectorAll('[alt],[title],[aria-label],input[placeholder],textarea[placeholder]'), function(n){ return (n.getAttribute('alt')||'') + ' ' + (n.getAttribute('placeholder')||''); }).join(' ');
				} catch (e) { text = ''; }
				text = text.split(location.host).join('rentascooterbangkok.com'); // Staging shows its own address where live shows rentascooterbangkok.com.
				var have = {};
				(text.match(re) || []).forEach(function(w){ w = norm(w); have[w] = (have[w] || 0) + 1; });
				var miss = {}, n = 0;
				r.old.forEach(function(w){ w = norm(w); if (have[w] > 0) { have[w]--; } else { miss[w] = (miss[w] || 0) + 1; n++; } });
				var ok = 0;
				r.ok[0].forEach(function(w){ w = norm(w); if (miss[w] > 0) { miss[w]--; if (!miss[w]) { delete miss[w]; } n--; ok++; } });
				total += n;
				var list = Object.keys(miss).map(function(w){ return esc(w) + (miss[w] > 1 ? ' ×' + miss[w] : ''); }).join(', ');
				html += '<tr><td><a href="' + esc(r.url) + '" target="_blank">' + esc(r.label) + '</a></td><td>' + r.old.length + '</td><td>' + (r.old.length - n - ok) + '</td><td>' + (ok ? ok + ' words: ' + esc(r.ok[1]) : '—') + '</td><td style="font-weight:700;color:' + (n ? '#b32d2e' : '#008a20') + '">' + n + '</td><td>' + (list || '—') + '</td></tr>';
			}
			out.innerHTML = html + '</tbody></table><p><strong>Total missing: ' + total + '</strong></p>';
		});
	})();
	</script>
	<?php
}
