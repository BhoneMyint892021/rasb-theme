<?php
/**
 * Safety net for translations with broken printf placeholders.
 *
 * A machine translation can break a placeholder ("%s" → "% ส", "%1$s" →
 * "%1 $ s"); PHP 8 then stops the page with "ValueError: Unknown format
 * specifier" when the string goes through sprintf() (this happened on the
 * Thai pages, in Popup Maker). On the site (not in the admin), every
 * translated string (gettext, ngettext and their _with_context forms, any
 * plugin or theme) is checked last (priority 9999): if its placeholders
 * are not the same as the English ones (same count and types, including
 * "%%" and stray "%"), the English string is used instead.
 *
 * rasb_placeholders_match() is also used by the Thai glossary and "Fix Thai
 * words" (inc/thai-glossary.php), so they never save a broken placeholder.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Placeholder signature of a string: the printf conversions it holds
 * (%s, %d, %1$s, %05.2f, %%…) sorted, plus the number of stray "%" that
 * start no valid conversion.
 *
 * @param string $text Text.
 * @return string
 */
function rasb_placeholder_signature( $text ) {
	$text = (string) $text;
	if ( false === strpos( $text, '%' ) ) {
		return '';
	}
	$specs = array();
	$clean = preg_replace_callback(
		'/%(?:%|(\d+\$)?[-+ 0]*(?:\'.)?\d*(?:\.\d+)?([bcdeEfFgGosuxX]))/',
		static function ( $m ) use ( &$specs ) {
			$specs[] = '%%' === $m[0] ? '%%' : ( ( $m[1] ?? '' ) . $m[2] );
			return '';
		},
		$text
	);
	sort( $specs );
	return implode( ',', $specs ) . '|' . substr_count( (string) $clean, '%' );
}

/**
 * Do the translation's placeholders match the English ones?
 *
 * @param string $original    English.
 * @param string $translation Translation.
 * @return bool
 */
function rasb_placeholders_match( $original, $translation ) {
	if ( false === strpos( (string) $original, '%' ) && false === strpos( (string) $translation, '%' ) ) {
		return true; // Fast path: no placeholder at all.
	}
	return rasb_placeholder_signature( $original ) === rasb_placeholder_signature( $translation );
}

/**
 * The translation, or the English when its placeholders are broken.
 *
 * @param string $translation Translation.
 * @param string $original    English.
 * @return string
 */
function rasb_guard_translation( $translation, $original ) {
	if ( $translation === $original || ! is_string( $translation ) ) {
		return $translation;
	}
	return rasb_placeholders_match( $original, $translation ) ? $translation : $original;
}

if ( ! is_admin() ) {
	add_filter(
		'gettext',
		static function ( $translation, $text ) {
			return rasb_guard_translation( $translation, $text );
		},
		9999,
		2
	);
	add_filter(
		'gettext_with_context',
		static function ( $translation, $text ) {
			return rasb_guard_translation( $translation, $text );
		},
		9999,
		2
	);
	add_filter(
		'ngettext',
		static function ( $translation, $single, $plural, $number ) {
			return rasb_guard_translation( $translation, 1 === (int) $number ? $single : $plural );
		},
		9999,
		4
	);
	add_filter(
		'ngettext_with_context',
		static function ( $translation, $single, $plural, $number ) {
			return rasb_guard_translation( $translation, 1 === (int) $number ? $single : $plural );
		},
		9999,
		4
	);
}
