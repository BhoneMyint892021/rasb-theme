<?php
/**
 * Tools > "RASB tools" > "URL check: live vs staging" (step 6, 0.7.0).
 *
 * Rules 1 and 3: every URL stays the same and loads with the same title
 * and SEO meta. For every published page and post, in English and in Thai
 * (/th/), the tool opens the URL on the live site and on staging and
 * compares: HTTP status (and a redirect), <title>, meta description,
 * canonical (path only: the host differs), meta robots, og:title, and the
 * number of H1s on staging (must be 1, rule 4).
 *
 * How it reads the pages (nothing is saved, nothing is changed anywhere):
 * - staging: fetched by your browser (same site, logged in, so it works
 *   behind the staging password);
 * - live: fetched by the staging server (a plain GET of the public page,
 *   like a visitor; only the live host RASB_LIVE_URL is allowed), and only
 *   its <head> is sent back.
 * Canonical (0.7.3): Rank Math prints no canonical on a noindex page, and
 * staging is noindex ("Discourage search engines"), so "live has one,
 * staging none" on a noindex staging page is grey "expected (staging
 * noindex)", not red. After launch, the check is run against live again
 * (docs/launch-guide.md): every page must have its canonical back.
 * Red = title, description, canonical or status differ, or H1 ≠ 1. Robots
 * is shown but never red (staging says noindex: "Discourage search
 * engines"). CSV download for the launch guide.
 *
 * Admins only, nonce-protected, loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'RASB_LIVE_URL' ) ) {
	/** The live site (read only: public pages are fetched like a visitor). */
	define( 'RASB_LIVE_URL', 'https://rentascooterbangkok.com' );
}

/**
 * Every URL to check: [label, English path, Thai path].
 *
 * @return array<int,array{label:string,type:string,en:string,th:string}>
 */
function rasb_url_check_list() {
	$lang = 'th';
	if ( function_exists( 'rasb_glossary_trp' ) ) {
		$trp = rasb_glossary_trp();
		if ( is_array( $trp ) ) {
			$lang = $trp['lang'];
		}
	}
	$rows  = array();
	$posts = get_posts(
		array(
			'post_type'      => array_values( array_filter( array( 'page', 'post', 'product' ), 'post_type_exists' ) ), // RASB: bike pages are products (rule 1).
			'post_status'    => 'publish',
			'lang'           => '', // Polylang: every language copy (-fr, -jp, -ru), not only English.
			'posts_per_page' => -1,
			'orderby'        => array(
				'type'  => 'ASC',
				'title' => 'ASC',
			),
			'no_found_rows'  => true,
		)
	);
	$front = (int) get_option( 'page_on_front' );
	foreach ( $posts as $post ) {
		$url    = (int) $post->ID === $front ? home_url( '/' ) : get_permalink( $post );
		$th     = function_exists( 'rasb_thai_url' ) ? rasb_thai_url( $url, $lang ) : '';
		$rows[] = array(
			'label' => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'type'  => $post->post_type,
			'en'    => wp_make_link_relative( $url ),
			'th'    => '' !== $th ? wp_make_link_relative( $th ) : '',
		);
	}
	// RASB (0.15.5): brand pages are WooCommerce product categories (/product-category/…).
	if ( taxonomy_exists( 'product_cat' ) ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'lang'       => '',
			)
		);
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$url = get_term_link( $term );
			if ( is_wp_error( $url ) ) {
				continue;
			}
			$th     = function_exists( 'rasb_thai_url' ) ? rasb_thai_url( $url, $lang ) : '';
			$rows[] = array(
				'label' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
				'type'  => 'product_cat',
				'en'    => wp_make_link_relative( $url ),
				'th'    => '' !== $th ? wp_make_link_relative( $th ) : '',
			);
		}
	}
	// The homepage first.
	usort(
		$rows,
		static function ( $a, $b ) {
			return ( '/' === $b['en'] ) <=> ( '/' === $a['en'] );
		}
	);
	return $rows;
}

add_action( 'wp_ajax_rasb_url_check_live', 'rasb_url_check_live_ajax' );
/**
 * AJAX: the <head> of one live page (status, final URL, head HTML).
 */
function rasb_url_check_live_ajax() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'forbidden', 403 );
	}
	check_ajax_referer( 'rasb_url_check', 'nonce' );
	$path = isset( $_POST['path'] ) ? (string) wp_unslash( $_POST['path'] ) : '';
	// A path of this site only ("/…"), never a full URL: the host is always
	// the live one.
	if ( '' === $path || '/' !== $path[0] || 0 === strpos( $path, '//' ) || preg_match( '/[\s\x00-\x1f]/', $path ) ) {
		wp_send_json_error( 'bad path', 400 );
	}
	$url      = untrailingslashit( RASB_LIVE_URL ) . $path;
	$response = wp_remote_get(
		$url,
		array(
			'timeout'     => 20,
			'redirection' => 0, // A redirect is reported, not followed (rule 1).
			'user-agent'  => 'Mozilla/5.0 (compatible; RASB URL check)',
			'headers'     => array( 'Accept-Language' => 'en' ),
		)
	);
	if ( is_wp_error( $response ) ) {
		wp_send_json_success(
			array(
				'status'   => 0,
				'error'    => $response->get_error_message(),
				'location' => '',
				'head'     => '',
				'h1'       => 0,
			)
		);
	}
	$body = (string) wp_remote_retrieve_body( $response );
	$end  = stripos( $body, '</head>' );
	wp_send_json_success(
		array(
			'status'   => (int) wp_remote_retrieve_response_code( $response ),
			'error'    => '',
			'location' => (string) wp_remote_retrieve_header( $response, 'location' ),
			'head'     => false === $end ? substr( $body, 0, 200000 ) : substr( $body, 0, $end + 7 ),
			'h1'       => (int) preg_match_all( '/<h1[\s>]/i', $body ),
		)
	);
}

/**
 * The section on the Tools page.
 */
function rasb_url_check_section() {
	$rows = rasb_url_check_list();
	?>
	<hr>
	<h2 id="rasb-url-check"><?php esc_html_e( 'URL check: live vs staging (title and meta)', 'rasb' ); ?></h2>
	<p>
		<?php
		printf(
			/* translators: 1: number of pages and posts, 2: live site. */
			esc_html__( 'Rules 1 and 3: each of the %1$d published pages and posts, in English and Thai, opened on the live site (%2$s) and on staging. Compared: status, title, meta description, canonical path, og:title; H1 count on staging (must be 1). Robots is shown only (staging is noindex). Nothing is saved or changed; the live pages are only read, like a visitor. Takes a few minutes.', 'rasb' ),
			(int) count( $rows ),
			esc_html( RASB_LIVE_URL )
		);
		?>
	</p>
	<p>
		<label><input type="checkbox" id="rasb-uc-th" checked> <?php esc_html_e( 'Thai (/th/) too', 'rasb' ); ?></label>
		&nbsp; <label><input type="checkbox" id="rasb-uc-diff"> <?php esc_html_e( 'Show only differences', 'rasb' ); ?></label>
		&nbsp; <button type="button" class="button button-primary" id="rasb-uc-run"><?php esc_html_e( 'Run the URL check', 'rasb' ); ?></button>
		<button type="button" class="button" id="rasb-uc-csv" disabled><?php esc_html_e( 'Download CSV', 'rasb' ); ?></button>
		<span id="rasb-uc-status" class="description"></span>
	</p>
	<div id="rasb-uc-out"></div>
	<script>
	(function () {
		var rows = <?php echo wp_json_encode( $rows ); ?>;
		var ajax = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
		var nonce = <?php echo wp_json_encode( wp_create_nonce( 'rasb_url_check' ) ); ?>;
		var home = <?php echo wp_json_encode( untrailingslashit( home_url() ) ); ?>;
		var homePath = <?php echo wp_json_encode( untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) ) ); ?>;
		var btn = document.getElementById('rasb-uc-run'), csvBtn = document.getElementById('rasb-uc-csv');
		var status = document.getElementById('rasb-uc-status'), out = document.getElementById('rasb-uc-out');
		var results = [];
		function norm(s) { return (s || '').replace(/\s+/g, ' ').trim(); }
		function meta(doc, sel, attr) { var el = doc.querySelector(sel); return el ? norm(el.getAttribute(attr || 'content')) : ''; }
		function canonPath(href) {
			if (!href) { return ''; }
			try { var u = new URL(href, 'https://x.invalid'); return decodeURI(u.pathname + u.search); } catch (e) { return href; }
		}
		function read(html) {
			var doc = new DOMParser().parseFromString(html || '', 'text/html');
			return {
				title: norm(doc.title),
				desc: meta(doc, 'meta[name="description"]'),
				canon: canonPath(meta(doc, 'link[rel="canonical"]', 'href')),
				robots: meta(doc, 'meta[name="robots"]'),
				og: meta(doc, 'meta[property="og:title"]'),
				h1: doc.querySelectorAll('h1').length
			};
		}
		function live(path) {
			var body = new FormData();
			body.append('action', 'rasb_url_check_live');
			body.append('nonce', nonce);
			body.append('path', path);
			return fetch(ajax, { method: 'POST', body: body, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (j) {
					if (!j || !j.success) { return { status: 0, error: 'AJAX error', page: read('') }; }
					var d = j.data, p = read(d.head);
					p.h1 = d.h1;
					return { status: d.status, error: d.error, location: d.location, page: p };
				})
				.catch(function (e) { return { status: 0, error: String(e), page: read('') }; });
		}
		function staging(path) {
			// Staging paths are the live paths after this site's home path.
			return fetch(home + path.replace(homePath, '') + (path.indexOf('?') < 0 ? '?' : '&') + 'rasb_uc=' + Date.now(), { credentials: 'same-origin', redirect: 'manual' })
				.then(function (r) {
					if (r.type === 'opaqueredirect') { return { status: '3xx', error: '', location: '(redirect)', page: read('') }; } // The browser hides a redirect's code (301 or 302): never guess it.
					return r.text().then(function (t) { return { status: r.status, error: '', location: '', page: read(t) }; });
				})
				.catch(function (e) { return { status: 0, error: String(e), page: read('') }; });
		}
		function compare(item, a, b) {
			var bad = [];
			var isRedir = function (s) { return [301, 302, 303, 307, 308].indexOf(s) > -1; };
			if (a.status !== b.status && !(b.status === '3xx' && isRedir(a.status))) { bad.push('status'); }
			if (a.status === 200 && b.status === 200) {
				if (a.page.title !== b.page.title) { bad.push('title'); }
				if (a.page.desc !== b.page.desc) { bad.push('description'); }
				item.canonExpected = false;
				if (a.page.canon.replace(homePath, '') !== b.page.canon.replace(homePath, '')) {
					// Rank Math drops the canonical on noindex pages: expected on staging.
					if (!b.page.canon && /noindex/i.test(b.page.robots)) { item.canonExpected = true; } else { bad.push('canonical'); }
				}
				if (a.page.og !== b.page.og) { bad.push('og:title'); }
				if (b.page.h1 !== 1) { bad.push('H1 = ' + b.page.h1); }
			}
			return bad;
		}
		function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
		function cell(a, b, key, expected) {
			var x = a.page[key], y = b.page[key];
			if (x === y) { return '<td>' + esc(x) + '</td>'; }
			if (expected) { return '<td style="background:#f0f0f1;color:#50575e">' + esc(x || '—') + '<br><i><?php echo esc_js( __( 'expected (staging noindex: no canonical)', 'rasb' ) ); ?></i></td>'; }
			return '<td style="background:#fcf0f1"><b><?php echo esc_js( __( 'Live:', 'rasb' ) ); ?></b> ' + esc(x || '—') + '<br><b><?php echo esc_js( __( 'Staging:', 'rasb' ) ); ?></b> ' + esc(y || '—') + '</td>';
		}
		function render() {
			var only = document.getElementById('rasb-uc-diff').checked, bad = 0;
			var html = '<table class="widefat striped"><thead><tr><th><?php echo esc_js( __( 'Page', 'rasb' ) ); ?></th><th><?php echo esc_js( __( 'Status live / staging', 'rasb' ) ); ?></th><th><?php echo esc_js( __( 'Title', 'rasb' ) ); ?></th><th><?php echo esc_js( __( 'Meta description', 'rasb' ) ); ?></th><th><?php echo esc_js( __( 'Canonical path', 'rasb' ) ); ?></th><th><?php echo esc_js( __( 'Robots live / staging', 'rasb' ) ); ?></th><th><?php echo esc_js( __( 'H1 staging', 'rasb' ) ); ?></th><th><?php echo esc_js( __( 'Result', 'rasb' ) ); ?></th></tr></thead><tbody>';
			results.forEach(function (r) {
				if (r.bad.length) { bad++; }
				if (only && !r.bad.length) { return; }
				html += '<tr><td><b>' + esc(r.label) + '</b> <code>' + esc(r.lang) + '</code><br><a href="' + esc(home + r.path.replace(homePath, '')) + '" target="_blank" rel="noopener"><code>' + esc(r.path) + '</code></a></td>'
					+ '<td' + (r.bad.indexOf('status') > -1 ? ' style="background:#fcf0f1"' : '') + '>' + esc(r.a.status) + ' / ' + esc(r.b.status) + (r.a.location ? '<br>→ ' + esc(r.a.location) : '') + (r.a.error ? '<br>' + esc(r.a.error) : '') + '</td>'
					+ cell(r.a, r.b, 'title') + cell(r.a, r.b, 'desc') + cell(r.a, r.b, 'canon', r.canonExpected)
					+ '<td>' + esc(r.a.page.robots || '—') + ' / ' + esc(r.b.page.robots || '—') + '</td>'
					+ '<td' + (r.bad.some(function (x) { return x.indexOf('H1') === 0; }) ? ' style="background:#fcf0f1"' : '') + '>' + esc(r.b.status === '3xx' ? '—' : r.b.page.h1) + '</td>'
					+ '<td>' + (r.bad.length ? '<strong style="color:#b32d2e">✘ ' + esc(r.bad.join(', ')) + '</strong>' : '✔') + '</td></tr>';
			});
			html += '</tbody></table>';
			var expected = results.filter(function (r) { return r.canonExpected; }).length;
			var line = (expected ? '<p class="description">' + expected + ' <?php echo esc_js( __( 'URLs: canonical grey = expected (staging is noindex, Rank Math prints no canonical then). After launch, run this check against live: every page must have its canonical back and be indexable.', 'rasb' ) ); ?></p>' : '') + '<p><strong>' + results.length + ' <?php echo esc_js( __( 'URLs checked', 'rasb' ) ); ?> · ' + (bad ? '<span style="color:#b32d2e">' + bad + ' <?php echo esc_js( __( 'with a difference', 'rasb' ) ); ?></span>' : '<span style="color:#0B6E6B">✔ <?php echo esc_js( __( 'every URL: same status, title, description, canonical; 1 H1', 'rasb' ) ); ?></span>') + '</strong></p>';
			out.innerHTML = line + html;
		}
		function csv() {
			var q = function (s) { return '"' + String(s == null ? '' : s).replace(/"/g, '""') + '"'; };
			var lines = ['Page,Language,Path,Status live,Status staging,Title live,Title staging,Description live,Description staging,Canonical live,Canonical staging,Robots live,Robots staging,H1 staging,Result'];
			results.forEach(function (r) {
				lines.push([r.label, r.lang, r.path, r.a.status, r.b.status, r.a.page.title, r.b.page.title, r.a.page.desc, r.b.page.desc, r.a.page.canon, r.b.page.canon, r.a.page.robots, r.b.page.robots, r.b.page.h1, r.bad.length ? r.bad.join(' / ') : (r.canonExpected ? 'OK (canonical expected: staging noindex)' : 'OK')].map(q).join(','));
			});
			var blob = new Blob(['﻿' + lines.join('\n')], { type: 'text/csv;charset=utf-8' });
			var a = document.createElement('a');
			a.href = URL.createObjectURL(blob);
			a.download = 'rasb-url-check.csv';
			document.body.appendChild(a); a.click(); a.remove();
		}
		document.getElementById('rasb-uc-diff').addEventListener('change', function () { if (results.length) { render(); } });
		csvBtn.addEventListener('click', csv);
		btn.addEventListener('click', function () {
			var withTh = document.getElementById('rasb-uc-th').checked, jobs = [];
			rows.forEach(function (r) {
				jobs.push({ label: r.label, lang: 'EN', path: r.en });
				if (withTh && r.th) { jobs.push({ label: r.label, lang: 'TH', path: r.th }); }
			});
			results = []; btn.disabled = true; csvBtn.disabled = true;
			var i = 0, done = 0;
			function next() {
				if (i >= jobs.length) { return Promise.resolve(); }
				var job = jobs[i++];
				return Promise.all([live(job.path), staging(job.path)]).then(function (pair) {
					job.a = pair[0]; job.b = pair[1]; job.bad = compare(job, pair[0], pair[1]);
					results.push(job);
					status.textContent = (++done) + ' / ' + jobs.length;
					return next();
				});
			}
			// 3 at a time: gentle on the live site.
			Promise.all([next(), next(), next()]).then(function () {
				var order = {};
				jobs.forEach(function (j, k) { order[j.lang + j.path] = k; });
				results.sort(function (x, y) { return order[x.lang + x.path] - order[y.lang + y.path]; });
				btn.disabled = false; csvBtn.disabled = false;
				status.textContent = '<?php echo esc_js( __( 'Done.', 'rasb' ) ); ?>';
				render();
			});
		});
	})();
	</script>
	<?php
}
