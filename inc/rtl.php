<?php
/**
 * Arabic pages (/ar/, TranslatePress): right to left (languages step 9, client 15 Dec 2026).
 *
 * - <html dir="rtl"> and body class "rtl" when the TranslatePress language is
 *   Arabic. WordPress only does this when its own Arabic language files are
 *   installed, so the theme does it itself (live never had it).
 * - One small extra stylesheet, assets/css/rasb-rtl.css, on Arabic pages only:
 *   local Arabic fonts (Noto Kufi Arabic for headings, Noto Sans Arabic for
 *   text, Arabic letters only via unicode-range, so Latin words keep the theme
 *   fonts), and the few things that do not flip by themselves (phone numbers
 *   and e-mails stay left to right, arrows point the other way…).
 * - English, Thai and the other languages are not touched.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * True on Arabic pages (TranslatePress language "ar").
 *
 * @return bool
 */
function rasb_is_rtl() {
	global $TRP_LANGUAGE; // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- TranslatePress global.
	return 0 === strpos( strtolower( (string) $TRP_LANGUAGE ), 'ar' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
}

add_filter( 'language_attributes', 'rasb_rtl_language_attributes', 20 );
/**
 * Adds dir="rtl" to <html> on Arabic pages (once).
 *
 * @param string $output The <html> attributes.
 * @return string
 */
function rasb_rtl_language_attributes( $output ) {
	if ( is_admin() || ! rasb_is_rtl() || false !== strpos( $output, 'dir=' ) ) {
		return $output;
	}
	return 'dir="rtl" ' . $output;
}

add_filter( 'body_class', 'rasb_rtl_body_class' );
/**
 * Adds the "rtl" body class on Arabic pages.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function rasb_rtl_body_class( $classes ) {
	if ( rasb_is_rtl() && ! in_array( 'rtl', $classes, true ) ) {
		$classes[] = 'rtl';
	}
	return $classes;
}

add_action( 'wp_enqueue_scripts', 'rasb_rtl_styles', 30 );
/**
 * The Arabic stylesheet, after the theme's own styles, on Arabic pages only.
 */
function rasb_rtl_styles() {
	if ( ! rasb_is_rtl() ) {
		return;
	}
	$file = 'assets/css/rasb-rtl.css';
	if ( is_readable( RASB_DIR . '/' . $file ) ) {
		wp_enqueue_style( 'rasb-rtl', rasb_asset_url( $file ), array(), rasb_asset_version( $file ) );
	}
}

add_action( 'wp_head', 'rasb_rtl_preload_fonts', 3 );
/**
 * Preloads the 2 Arabic fonts above the fold on Arabic pages (same URL as the
 * stylesheet asks for, no ?ver, so they are downloaded once).
 */
function rasb_rtl_preload_fonts() {
	if ( ! rasb_is_rtl() ) {
		return;
	}
	foreach ( array( 'assets/fonts/noto-kufi-arabic-800.woff2', 'assets/fonts/noto-sans-arabic-400.woff2' ) as $font ) {
		if ( is_readable( RASB_DIR . '/' . $font ) ) {
			printf(
				'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
				esc_url( rasb_asset_url( $font ) )
			);
		}
	}
}

add_action( 'wp_footer', 'rasb_rtl_numbers_script', 50 );
/**
 * Arabic pages: phone numbers, e-mails and time ranges read left to right
 * ("+66 90 542 3035", "10:00–18:00"), inside Arabic text too. Each one is
 * wrapped in a <bdi class="rasb-ltr"> (display only, the page text is not
 * changed). Runs at the end of the page, and once more when the page is ready
 * (a number that is already wrapped is skipped).
 *
 * data-cfasync="false" (client, 23 Dec 2026): Cloudflare Rocket Loader held this
 * script back, so visitors first saw "3035 542 90 66+".
 */
function rasb_rtl_numbers_script() {
	if ( ! rasb_is_rtl() ) {
		return;
	}
	?>
<script data-cfasync="false">(function(){var re=/(\d{1,2}[:.]\d{2}\s*[\u2013\u2014-]\s*\d{1,2}[:.]\d{2}|\+?\d[\d\s().-]{6,}\d|[\w.+-]+@[\w-]+\.[\w.]+)/g;function run(){var w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT,{acceptNode:function(n){var p=n.parentNode;if(!p||/^(SCRIPT|STYLE|NOSCRIPT|TEXTAREA|OPTION|BDI)$/.test(p.nodeName)||p.closest('#wpadminbar')){return NodeFilter.FILTER_REJECT;}re.lastIndex=0;return re.test(n.nodeValue)?NodeFilter.FILTER_ACCEPT:NodeFilter.FILTER_SKIP;}}),list=[],n;while((n=w.nextNode())){list.push(n);}list.forEach(function(n){var t=n.nodeValue,f=document.createDocumentFragment(),last=0,m;re.lastIndex=0;while((m=re.exec(t))){f.appendChild(document.createTextNode(t.slice(last,m.index)));var b=document.createElement('bdi');b.className='rasb-ltr';b.textContent=m[0];f.appendChild(b);last=m.index+m[0].length;}f.appendChild(document.createTextNode(t.slice(last)));n.parentNode.replaceChild(f,n);});}run();if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',run);}})();</script>
	<?php
}

/**
 * True on the 6 other languages (ar, fr, de, it, es, ja): not English, not Thai.
 *
 * @return bool
 */
function rasb_is_other_language() {
	global $TRP_LANGUAGE; // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- TranslatePress global.
	$short = strtolower( substr( (string) $TRP_LANGUAGE, 0, 2 ) ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
	return in_array( $short, array( 'ar', 'fr', 'de', 'it', 'es', 'ja' ), true );
}

add_filter( 'number_format_i18n', 'rasb_rtl_number_format', 10, 3 );
/**
 * Arabic, French, German, Italian, Spanish and Japanese pages: prices and
 * counts keep the same digits and separators as English and Thai ("฿2,000",
 * "4.8"), not "2٬000", "2.000" or "2 000" (client, 16 Dec 2026).
 *
 * @param string $formatted Formatted number.
 * @param float  $number    The number.
 * @param int    $decimals  Decimals.
 * @return string
 */
function rasb_rtl_number_format( $formatted, $number, $decimals ) {
	if ( is_admin() || ! rasb_is_other_language() ) {
		return $formatted;
	}
	return number_format( (float) $number, absint( $decimals ), '.', ',' );
}
