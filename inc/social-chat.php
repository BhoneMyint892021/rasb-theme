<?php
/**
 * Social Chat (plugin wp-whatsapp-chat by QuadLayers): the floating
 * "Contact Us" button and its box in Thai on Thai pages (0.6.7).
 *
 * The plugin builds its button with JavaScript from its settings (options
 * qlwapp_button, qlwapp_box, qlwapp_contacts, read with get_option()), so
 * TranslatePress never sees the texts. On Thai pages (not in the admin),
 * the theme filters those options (option_{name}) before the plugin reads
 * them: the button text, the box header / footer / response, and each
 * contact's label get their Thai. No flash of English.
 * Thai: rasb_qlwapp_thai_map() (checked wording, e.g. MRB's live
 * "ติดต่อเรา"), else TranslatePress's own translation of the text
 * (trp_translate(), when TranslatePress has it), else the text as it is.
 * Not changed: names, phone numbers, and the pre-filled WhatsApp message
 * (the team reads English, like the theme's own WhatsApp messages).
 *
 * Fallback (a plugin version that loads its settings another way): the
 * same English → Thai list is printed on Thai pages (window.RASB_CHAT_TH)
 * and main.js part 12 swaps exactly those strings inside .qlwapp.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checked Thai of Social Chat texts: English => Thai.
 *
 * @return array<string,string>
 */
function rasb_qlwapp_thai_map() {
	return array(
		'Contact Us' => 'ติดต่อเรา', // MRB live /th/ (developer, 23 Nov 2026).
		'Contact us' => 'ติดต่อเรา',
	);
}

/**
 * Should the Social Chat texts be Thai now?
 *
 * @return bool
 */
function rasb_qlwapp_on() {
	return ! is_admin() && function_exists( 'rasb_is_thai' ) && rasb_is_thai();
}

/**
 * Thai of one Social Chat text ('' and unknown texts stay as they are).
 * Every English → Thai pair used is kept for the JS fallback.
 *
 * @param string $text Text (plain or HTML).
 * @return string
 */
function rasb_qlwapp_t( $text ) {
	static $cache = array();
	$text = (string) $text;
	$key  = trim( wp_strip_all_tags( $text ) );
	if ( '' === $key ) {
		return $text;
	}
	if ( isset( $cache[ $text ] ) ) {
		return $cache[ $text ];
	}
	$map = rasb_qlwapp_thai_map();
	$out = $text;
	if ( isset( $map[ $key ] ) ) {
		$out = $text === $key ? $map[ $key ] : str_replace( $key, $map[ $key ], $text );
	} elseif ( function_exists( 'trp_translate' ) ) {
		global $TRP_LANGUAGE; // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- TranslatePress global.
		try {
			$t = trp_translate( $text, $TRP_LANGUAGE, false ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
			if ( is_string( $t ) && '' !== trim( $t ) ) {
				$out = $t;
			}
		} catch ( \Throwable $e ) {
			$out = $text; // TranslatePress changed: keep the text.
		}
	}
	$cache[ $text ] = $out;
	if ( $out !== $text ) {
		$GLOBALS['rasb_qlwapp_used'][ trim( wp_strip_all_tags( $text ) ) ] = trim( wp_strip_all_tags( $out ) );
	}
	return $out;
}

/**
 * Translates some keys of a settings array.
 *
 * @param mixed    $value Option value.
 * @param string[] $keys  Keys to translate.
 * @return mixed
 */
function rasb_qlwapp_keys( $value, $keys ) {
	if ( ! is_array( $value ) || ! rasb_qlwapp_on() ) {
		return $value;
	}
	foreach ( $keys as $key ) {
		if ( isset( $value[ $key ] ) && is_string( $value[ $key ] ) ) {
			$value[ $key ] = rasb_qlwapp_t( $value[ $key ] );
		}
	}
	return $value;
}

add_filter( 'option_qlwapp_button', 'rasb_qlwapp_button_option' );
/**
 * Button: its text (not the phone, not the pre-filled message).
 *
 * @param mixed $value Option value.
 * @return mixed
 */
function rasb_qlwapp_button_option( $value ) {
	return rasb_qlwapp_keys( $value, array( 'text' ) );
}

add_filter( 'option_qlwapp_box', 'rasb_qlwapp_box_option' );
/**
 * Box: header, footer, response placeholder.
 *
 * @param mixed $value Option value.
 * @return mixed
 */
function rasb_qlwapp_box_option( $value ) {
	return rasb_qlwapp_keys( $value, array( 'header', 'footer', 'response' ) );
}

add_filter( 'option_qlwapp_contacts', 'rasb_qlwapp_contacts_option' );
/**
 * Contacts: each one's label (role), not names or phones.
 *
 * @param mixed $value Option value.
 * @return mixed
 */
function rasb_qlwapp_contacts_option( $value ) {
	if ( ! is_array( $value ) || ! rasb_qlwapp_on() ) {
		return $value;
	}
	foreach ( $value as $i => $contact ) {
		$value[ $i ] = rasb_qlwapp_keys( $contact, array( 'label' ) );
	}
	return $value;
}

add_action( 'wp_footer', 'rasb_qlwapp_js_map', 1 );
/**
 * JS fallback list on Thai pages: the English → Thai of every Social Chat
 * text (read from the plugin's options; the filters above make the pairs).
 */
function rasb_qlwapp_js_map() {
	if ( ! rasb_qlwapp_on() || ! get_option( 'qlwapp_button' ) ) {
		return;
	}
	// Reading the options runs the filters, which fill the list.
	get_option( 'qlwapp_button' );
	get_option( 'qlwapp_box' );
	get_option( 'qlwapp_contacts' );
	$pairs = (array) ( $GLOBALS['rasb_qlwapp_used'] ?? array() );
	foreach ( rasb_qlwapp_thai_map() as $en => $th ) {
		$pairs[ $en ] = $th;
	}
	printf( '<script>window.RASB_CHAT_TH=%s;</script>' . "\n", wp_json_encode( $pairs, JSON_UNESCAPED_UNICODE ) );
}
