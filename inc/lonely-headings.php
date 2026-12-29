<?php
/**
 * Step 5 (11 Dec 2026): an old heading may never stand alone. On blog posts
 * and standard pages, an old heading followed directly by another heading of
 * the same or a higher level (the old post title repeated as "Bike for Hire
 * Bangkok" right above "Rental Rates") becomes a bold kicker line: same
 * words, no longer an empty heading. Display only; the post text in the
 * database is not changed.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'the_content', 'rasb_lonely_headings', 23 ); // After the cleaner (20) and the extras (21, 22).

/**
 * @param string $html Post content.
 * @return string
 */
function rasb_lonely_headings( $html ) {
	if ( is_admin() || ! is_singular( array( 'post', 'page' ) ) || is_front_page() ) {
		return $html;
	}
	return rasb_lonely_headings_html( $html );
}

/**
 * The fix on an HTML string (also called by template-parts/standard-page.php
 * on the final page text, after the hero lead is taken out).
 *
 * @param string $html HTML.
 * @return string
 */
function rasb_lonely_headings_html( $html ) {
	if ( false === stripos( (string) $html, '<h' ) ) {
		return (string) $html;
	}
	return (string) preg_replace_callback(
		'~<h([2-4])([^>]*)>(.*?)</h\1>((?:\s*</div>)*)(?=\s*<h([2-6])[\s>])~is',
		static function ( $m ) {
			if ( (int) $m[5] > (int) $m[1] ) {
				return $m[0]; // A sub-heading follows: a real section title.
			}
			// Also the closing of an intro block ("old-intro": label + heading, nothing after).
			return '<p class="old-kicker">' . $m[3] . '</p>' . $m[4];
		},
		$html
	);
}
