<?php
/**
 * One clean set of hreflang lines (languages step 10, client 15–16 Dec 2026).
 *
 * Before: the homepage and every page with a Polylang copy printed 2 sets:
 * Polylang's (en, fr, ja, ru) and TranslatePress's, which itself printed each
 * language twice ("fr-FR" and "fr"): up to 17 lines on staging, 21 on live,
 * with en, fr and ja twice.
 *
 * Now (client, 16 Dec 2026):
 * - Polylang copies (/home-ru/ and the -fr / -jp / -ru pages, the Q&A copies;
 *   list in inc/special-pages.php): none of the 8 TranslatePress lines, so no
 *   copy says it is the English page. Polylang marks these copies "English"
 *   with no linked translations, so it prints no lines for them (checked on
 *   live and staging, 16 Dec 2026); a "ru" line waits for the client's decision.
 * - Every other page: the theme prints one line per TranslatePress language
 *   (en, th, fr, de, ar, it, es, ja), with the same addresses as the language
 *   switcher, and Polylang prints none.
 * - Lines that would point to an address that redirects are left out: French
 *   and Japanese text pages, which Polylang sends to the English page (it also
 *   uses /fr/ and /ja/, same as live). French and Japanese lines stay only on
 *   the homepage, bike pages (/product/…) and brand pages (/product-category/…),
 *   which open in French and Japanese.
 *
 * Display only: no setting, URL or page is changed. Remove this file (and its
 * require) to go back to the plugins' own lines.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Polylang language slug of the page being shown ("ru", "fr", "ja", "en"…), or ''.
 *
 * @return string
 */
function rasb_pll_page_language() {
	if ( ! function_exists( 'pll_get_post_language' ) || ! is_singular() ) {
		return '';
	}
	return (string) pll_get_post_language( get_queried_object_id(), 'slug' );
}

/**
 * True on a Polylang copy: a page Polylang marks ru, fr or ja, or a page of
 * the theme's copies list (Polylang marks them all English): /home-ru/, the
 * "Other language copies" group, and the -fr / -jp / -ru party and tours pages.
 *
 * @return bool
 */
function rasb_is_pll_copy() {
	if ( in_array( rasb_pll_page_language(), array( 'ru', 'fr', 'ja' ), true ) ) {
		return true;
	}
	if ( ! function_exists( 'rasb_special_page_group' ) || ! is_page() ) {
		return false;
	}
	$group = rasb_special_page_group();
	if ( in_array( $group, array( 'home-ru', 'lang' ), true ) ) {
		return true;
	}
	$slug = (string) get_post_field( 'post_name', get_queried_object_id() );
	return in_array( $group, array( 'party', 'tours' ), true ) && (bool) preg_match( '/-(fr|jp|ja|ru)$/', $slug );
}

/**
 * True when /fr/ and /ja/ addresses of this page open in French / Japanese
 * (homepage, bike pages, brand pages). Other pages: Polylang sends them to English.
 *
 * @return bool
 */
function rasb_hreflang_fr_ja_ok() {
	return is_front_page() || is_singular( 'product' ) || is_tax( array( 'product_cat', 'product_tag' ) );
}

add_filter( 'pll_rel_hreflang_attributes', 'rasb_pll_hreflang', 99 );
/**
 * Polylang: its own lines only on its copies.
 *
 * @param array $hreflangs Polylang's lines (code => URL).
 * @return array
 */
function rasb_pll_hreflang( $hreflangs ) {
	return rasb_is_pll_copy() ? $hreflangs : array();
}

add_action( 'wp_head', 'rasb_remove_trp_hreflang', 0 );
/**
 * Takes TranslatePress's own hreflang lines out of wp_head (the theme prints
 * the clean set below, or none on Polylang copies).
 */
function rasb_remove_trp_hreflang() {
	global $wp_filter;
	if ( empty( $wp_filter['wp_head'] ) ) {
		return;
	}
	foreach ( $wp_filter['wp_head']->callbacks as $priority => $callbacks ) {
		foreach ( $callbacks as $callback ) {
			$fn = $callback['function'];
			if ( is_array( $fn ) && is_object( $fn[0] ) && 0 === strpos( get_class( $fn[0] ), 'TRP_' ) && false !== stripos( (string) $fn[1], 'hreflang' ) ) {
				remove_action( 'wp_head', $fn, $priority );
			}
		}
	}
}

add_action( 'wp_head', 'rasb_print_hreflang', 1 );
/**
 * Prints one line per TranslatePress language (not on Polylang copies).
 */
function rasb_print_hreflang() {
	if ( is_admin() || is_404() || rasb_is_pll_copy() || ! function_exists( 'trp_custom_language_switcher' ) ) {
		return;
	}
	$fr_ja = rasb_hreflang_fr_ja_ok();
	$seen  = array();
	foreach ( (array) trp_custom_language_switcher() as $code => $language ) {
		$short = strtolower( substr( (string) ( $language['language_code'] ?? $code ), 0, 2 ) );
		$url   = strtok( (string) ( $language['current_page_url'] ?? '' ), '?#' ); // Never a query (?utm…) in hreflang.
		if ( '' === $short || '' === $url || isset( $seen[ $short ] ) ) {
			continue;
		}
		if ( ! $fr_ja && in_array( $short, array( 'fr', 'ja' ), true ) ) {
			continue;
		}
		$seen[ $short ] = true;
		printf( '<link rel="alternate" hreflang="%1$s" href="%2$s"/>' . "\n", esc_attr( $short ), esc_url( $url ) );
	}
}
