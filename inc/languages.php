<?php
/**
 * Languages (TranslatePress, free: English + Thai).
 *
 * - "EN | TH" switcher next to the Book button (desktop) and at the top of
 *   the phone menu. The links come from TranslatePress itself
 *   (trp_custom_language_switcher(): the same page in the other language),
 *   else its [language-switcher] shortcode. Marked data-no-translation, so
 *   TranslatePress does not rewrite them. Current language highlighted
 *   (aria-current), plain links (keyboard accessible), aria-label
 *   "Language". Nothing is shown without TranslatePress or with only one
 *   language.
 * - Words never machine-translated (rasb_never_translate_words()), and for
 *   Thai the English words that Google got wrong, put back as the right
 *   Thai word (rasb_thai_mt_words(): bike → มอเตอร์ไซค์, deposit → มัดจำ…).
 * - rasb_is_thai(), rasb_por_ror_bor() (พ.ร.บ. on Thai pages).
 * - TranslatePress's floating language box is hidden (CSS: it covered the
 *   Call button of the phone bar).
 *
 * <html lang> and the hreflang links come from WordPress / TranslatePress
 * (the theme uses language_attributes() and wp_head()).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Languages for the switcher, from TranslatePress.
 *
 * @return array<int,array{code:string,label:string,lang:string,name:string,url:string,current:bool}>
 */
function rasb_languages() {
	static $list = null;
	if ( null !== $list ) {
		return $list;
	}
	$list = array();
	if ( ! function_exists( 'trp_custom_language_switcher' ) ) {
		return $list;
	}
	global $TRP_LANGUAGE; // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- TranslatePress global.
	foreach ( (array) trp_custom_language_switcher() as $code => $language ) {
		// RASB: English + Thai only in the switcher (the old site's other
		// languages stay published, the project rules section 6, but are not offered).
		$short = strtolower( substr( (string) ( $language['language_code'] ?? $code ), 0, 2 ) );
		if ( ! in_array( $short, array( 'en', 'th' ), true ) ) {
			continue;
		}
		$list[] = array(
			'code'    => (string) ( $language['language_code'] ?? $code ),
			'label'   => strtoupper( $short ),
			'lang'    => strtolower( $short ),
			'name'    => (string) ( $language['language_name'] ?? $short ),
			'url'     => (string) ( $language['current_page_url'] ?? '' ),
			'current' => (string) ( $language['language_code'] ?? $code ) === (string) $TRP_LANGUAGE, // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		);
	}
	return $list;
}

/**
 * Prints the "EN | TH" switcher.
 */
function rasb_language_switcher() {
	$languages = rasb_languages();
	if ( count( $languages ) >= 2 ) {
		echo '<div class="lang-switch" role="group" aria-label="' . esc_attr__( 'Language', 'rasb' ) . '" data-no-translation>';
		foreach ( $languages as $i => $language ) {
			if ( $i > 0 ) {
				echo '<span class="lang-switch__sep" aria-hidden="true">|</span>';
			}
			printf(
				'<a class="lang-switch__link%1$s" href="%2$s" hreflang="%3$s" lang="%3$s" title="%4$s"%5$s>%6$s</a>',
				$language['current'] ? ' is-current' : '',
				esc_url( $language['url'] ),
				esc_attr( $language['lang'] ),
				esc_attr( $language['name'] ),
				$language['current'] ? ' aria-current="true"' : '',
				esc_html( $language['label'] )
			);
		}
		echo '</div>';
		return;
	}
	// Older TranslatePress without the function: its own shortcode.
	if ( ! $languages && shortcode_exists( 'language-switcher' ) ) {
		echo '<div class="lang-switch lang-switch--trp" role="group" aria-label="' . esc_attr__( 'Language', 'rasb' ) . '">' . do_shortcode( '[language-switcher]' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- TranslatePress output.
	}
}

/**
 * Words TranslatePress never machine-translates, also inside sentences
 * (its "Exclude strings from automatic translation" list, through its
 * filter): payment and insurance names, brands, bike model names, the phone
 * number and the email. Whole sentences stay one string; only these words
 * are kept as they are.
 *
 * @return string[]
 */
function rasb_never_translate_words() {
	// Longer, more specific words first: TranslatePress replaces them in
	// this order, so a domain or the shop name is protected before the
	// Thai word replacements below see "motorbike" or "scooter" in it.
	$hosts = array_filter(
		array(
			(string) wp_parse_url( home_url(), PHP_URL_HOST ),
			(string) wp_parse_url( rasb_contact( 'rasb_shop_url' ), PHP_URL_HOST ),
		)
	);
	$words = array_merge( array( rasb_email() ), $hosts, array( rasb_contact( 'rasb_shop_name' ), get_bloginfo( 'name' ) ) );
	foreach ( rasb_get_bikes() as $bike ) {
		$words[] = trim( preg_replace( '/\s*\([^)]*\)/', '', (string) $bike['name'] ) );
	}
	// Step 11 (client, 16 Dec 2026): the 22 bikes of the cards too, in every language.
	if ( function_exists( 'rasb_bike_name_list' ) ) {
		$words = array_merge( $words, rasb_bike_name_list() );
	}
	// Prices never machine-translated ("฿300" stays "฿300", not "300 Baht"; client, 16 Dec 2026).
	if ( function_exists( 'rasb_price_words' ) ) {
		$words = array_merge( $words, rasb_price_words() );
	}
	$words = array_merge( $words, array( 'Visa', 'Mastercard', 'Wise', 'Revolut', 'Por Ror Bor', 'WhatsApp', 'Google', 'Gasohol 95', 'BMW', 'Honda', 'Yamaha', 'Kawasaki', rasb_phone_display() ) );
	return array_values( array_unique( array_filter( array_map( 'trim', $words ) ) ) );
}

/**
 * Is the page being shown in Thai (TranslatePress)?
 *
 * @return bool
 */
function rasb_is_thai() {
	global $TRP_LANGUAGE; // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- TranslatePress global.
	return 0 === strpos( strtolower( (string) $TRP_LANGUAGE ), 'th' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
}

/**
 * The compulsory insurance name: "Por Ror Bor" in English, "พ.ร.บ." on Thai
 * pages (it goes into theme sentences as a placeholder).
 *
 * @return string
 */
function rasb_por_ror_bor() {
	return rasb_is_thai() ? 'พ.ร.บ.' : 'Por Ror Bor';
}

/**
 * Thai words for Google's machine translations: Google made "bike"
 * จักรยาน (bicycle) and "deposit" ฝากเงิน (a bank deposit). These English
 * words are taken out before a Thai machine translation and put back as
 * the Thai word (TranslatePress filters below), so new translations (a new
 * blog post, a new sentence) use มอเตอร์ไซค์, สกู๊ตเตอร์, มัดจำ, พาสปอร์ต,
 * พ.ร.บ. Longer words first ("motorbikes" before "bike").
 *
 * @return array<string,string> English => Thai.
 */
function rasb_thai_mt_words() {
	$words = array(
		'Por Ror Bor' => 'พ.ร.บ.',
		'motorcycles' => 'มอเตอร์ไซค์',
		'motorcycle'  => 'มอเตอร์ไซค์',
		'motorbikes'  => 'มอเตอร์ไซค์',
		'motorbike'   => 'มอเตอร์ไซค์',
		'bikers'      => 'นักขี่มอเตอร์ไซค์',
		'biker'       => 'นักขี่มอเตอร์ไซค์',
		'bikes'       => 'มอเตอร์ไซค์',
		'bike'        => 'มอเตอร์ไซค์',
		'scooters'    => 'สกู๊ตเตอร์',
		'scooter'     => 'สกู๊ตเตอร์',
		'passports'   => 'พาสปอร์ต',
		'passport'    => 'พาสปอร์ต',
		'deposits'    => 'มัดจำ',
		'deposit'     => 'มัดจำ',
	);
	$out = array();
	foreach ( $words as $en => $th ) {
		$out[ $en ] = $th;
		$out[ ucfirst( $en ) ] = $th; // "Bike", "Scooters"…
	}
	return $out;
}

/**
 * Regular expression: spaces between a Thai character and มอเตอร์ไซค์ (on
 * either side). Google puts spaces around the placeholder of an excluded
 * word ("bike" in "second-hand bikes"), so a Thai machine translation came
 * back as "มือสอง มอเตอร์ไซค์" or "ดูรุ่น มอเตอร์ไซค์ ได้ที่ร้าน".
 *
 * @return string
 */
function rasb_thai_word_space_pattern() {
	return '/(?<=[\x{0E00}-\x{0E7F}])[ \x{00A0}\x{2009}\x{200B}]+(?=มอเตอร์ไซค์)|(?<=มอเตอร์ไซค์)[ \x{00A0}\x{2009}\x{200B}]+(?=[\x{0E00}-\x{0E7F}])/u';
}

/**
 * Thai text without the spaces of rasb_thai_word_space_pattern().
 *
 * @param string $text Text or HTML.
 * @return string
 */
function rasb_thai_tight_words( $text ) {
	$text = (string) $text;
	if ( false === strpos( $text, 'มอเตอร์ไซค์' ) ) {
		return $text;
	}
	$fixed = preg_replace( rasb_thai_word_space_pattern(), '', $text );
	return null === $fixed ? $text : $fixed;
}

add_filter( 'trp_translated_html', 'rasb_trp_tight_thai_html', 20, 2 );
/**
 * Thai pages: the page as TranslatePress sends it, without the spaces
 * around มอเตอร์ไซค์ (translations already saved with them; "Fix Thai
 * words" removes them from the saved translations too).
 *
 * @param string $html HTML.
 * @param string $lang Language code.
 * @return string
 */
function rasb_trp_tight_thai_html( $html, $lang = '' ) {
	if ( ! is_string( $html ) || 0 !== strpos( strtolower( (string) $lang ), 'th' ) ) {
		return $html;
	}
	return rasb_thai_tight_words( $html );
}

add_filter( 'trp_exclude_words_from_automatic_translation', 'rasb_trp_exclude_words', 10, 3 );
/**
 * Adds rasb_never_translate_words() to TranslatePress's excluded words, and
 * for Thai the words of rasb_thai_mt_words() (put back in Thai below).
 *
 * @param array  $words   Words.
 * @param string $strings Strings being translated.
 * @param string $target  Target language code.
 * @return array
 */
function rasb_trp_exclude_words( $words, $strings = '', $target = '' ) {
	$words = array_merge( (array) $words, rasb_never_translate_words() );
	if ( 0 === strpos( strtolower( (string) $target ), 'th' ) ) {
		$words = array_merge( $words, array_keys( rasb_thai_mt_words() ) );
	}
	return array_values( array_unique( $words ) );
}

add_filter( 'trp_replace_placeholders_with', 'rasb_trp_thai_words', 10, 6 );
/**
 * Thai machine translations: an excluded word of rasb_thai_mt_words() comes
 * back as its Thai word ("Por Ror Bor" → พ.ร.บ., "bike" → มอเตอร์ไซค์);
 * the other excluded words come back as they are.
 *
 * @param array  $replace_with Replacements, in the order of the excluded words.
 * @param array  $excluded     Excluded words.
 * @param array  $placeholders Placeholders.
 * @param string $machine      Machine translation.
 * @param string $original     Original.
 * @param string $target       Target language code.
 * @return array
 */
function rasb_trp_thai_words( $replace_with, $excluded, $placeholders, $machine, $original, $target ) {
	if ( 0 !== strpos( strtolower( (string) $target ), 'th' ) || ! is_array( $replace_with ) ) {
		return $replace_with;
	}
	$thai = rasb_thai_mt_words();
	foreach ( array_values( (array) $excluded ) as $i => $word ) {
		if ( isset( $thai[ $word ] ) && array_key_exists( $i, $replace_with ) ) {
			$replace_with[ $i ] = $thai[ $word ];
		}
	}
	return $replace_with;
}
