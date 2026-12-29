<?php
/**
 * Business details and the orange numbers strip, editable in
 * Appearance > Customize > "RASB contact & shop" and "RASB numbers strip".
 *
 * The defaults below are the current business details, so the site works
 * right after activation without touching the Customizer.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings of the "RASB contact & shop" section: key => [default, label, type].
 * Type is text, email, url or textarea.
 *
 * @return array<string,array{0:string,1:string,2:string}>
 */
function rasb_contact_fields() {
	return array(
		'rasb_phone'         => array( '+66 90 542 3035', __( 'Phone (shown on the site)', 'rasb' ), 'text' ),
		'rasb_whatsapp'      => array( '+66 90 542 3035', __( 'WhatsApp number (with country code)', 'rasb' ), 'text' ),
		'rasb_email'         => array( 'contact@rentascooterbangkok.com', __( 'Email (also receives the contact form)', 'rasb' ), 'email' ),
		'rasb_jobs_email'    => array( 'contact@rentascooterbangkok.com', __( 'Job applications email ("Work with us" form, also shown there for CVs). Empty = the email above.', 'rasb' ), 'email' ),
		'rasb_since'         => array( '2013', __( 'Renting since (year)', 'rasb' ), 'text' ),
		'rasb_hours'         => array( '10:00–18:00', __( 'Opening hours, Monday to Saturday (Sunday closed)', 'rasb' ), 'text' ),
		'rasb_notice'        => array( '', __( 'Temporary notice, shown after the hours when "Show notice" is ticked (e.g. "Temporarily closed on Sundays")', 'rasb' ), 'text' ),
		'rasb_address'       => array( 'Sukhumvit 26 Road, 39/4 Soi Atthakrawi 1, Khlong Tan, Khlong Toei, Bangkok 10110', __( 'Shop address', 'rasb' ), 'text' ),
		'rasb_map_query'     => array( 'Sukhumvit 26, Bangkok', __( 'Map search: area after the shop name ("Rent A Scooter Bangkok, Sukhumvit 26, Bangkok"). Without a shop name the address is used.', 'rasb' ), 'text' ),
		'rasb_directions'    => array( "BTS Sukhumvit Line to <b>Phrom Phong</b>\nMotorbike taxi to Sukhumvit 26 (about 5 min, ~฿20), or walk about 25 min", __( 'How to get here (one step per line, <b> allowed)', 'rasb' ), 'textarea' ),
		'rasb_payment'       => array( 'Cash · bank transfer · Visa · Mastercard · Wise · Revolut · crypto', __( 'Ways to pay (separated by ·). Used everywhere: booking box, How it works, FAQ, footer, contact page.', 'rasb' ), 'text' ),
		'rasb_deposit_note'  => array( 'deposit from ฿2,000 + passport copy', __( 'Deposit note (contact page)', 'rasb' ), 'text' ),
		'rasb_deposit_pay'   => array( 'Cash, bank transfer, Wise or Revolut', __( 'Deposit payment (contact page "Ways to pay": "Deposit: …")', 'rasb' ), 'text' ),
		'rasb_fleet_size'    => array( '60+', __( 'Fleet size: bikes in the shop, e.g. "60+" (the number of models is counted from the bike pages)', 'rasb' ), 'text' ),
		'rasb_reviews_count' => array( '761', __( 'Number of Google reviews', 'rasb' ), 'text' ),
		'rasb_rating'        => array( '4.8', __( 'Google rating (e.g. 4.8)', 'rasb' ), 'text' ),
		'rasb_facebook'      => array( 'https://www.facebook.com/profile.php?id=61556748085390', __( 'Facebook page link', 'rasb' ), 'url' ),
		'rasb_youtube'       => array( 'https://youtube.com/@rentascooterbangkok1344', __( 'YouTube channel link', 'rasb' ), 'url' ),
		'rasb_instagram'     => array( 'https://www.instagram.com/rentscooter_bangkok/', __( 'Instagram link', 'rasb' ), 'url' ),
		'rasb_tiktok'        => array( 'https://www.tiktok.com/@rent.a.scooter.ba', __( 'TikTok link', 'rasb' ), 'url' ),
		'rasb_leave_review'  => array( 'https://g.page/r/CW57uVNsYI0rEBM/review', __( 'Google "Leave a review" link (footer)', 'rasb' ), 'url' ),
		// Section "Our shop on Google" (rasb_shop). The "Show shop name" box is
		// separate: see rasb_shop_named().
		'rasb_shop_name'     => array( 'Rent A Scooter Bangkok', __( 'Shop name (as on Google)', 'rasb' ), 'text', 'rasb_shop' ),
		'rasb_shop_url'      => array( 'https://rentascooterbangkok.com', __( 'Shop website', 'rasb' ), 'url', 'rasb_shop' ),
		'rasb_google_profile' => array( 'https://www.google.com/maps/dir/?api=1&destination=Rent+A+Scooter+Bangkok&destination_place_id=ChIJjYBL3wef4jARbnu5U2xgjSs', __( 'Google profile link (the Maps "Share" link). Used by Directions / Open in Google Maps.', 'rasb' ), 'url', 'rasb_shop' ),
		'rasb_reviews_url'   => array( 'https://share.google/EEYRWqhdoRA47kM9b', __( 'Google reviews link ("Read all reviews on Google", footer shop name)', 'rasb' ), 'url', 'rasb_shop' ),
	);
}

/**
 * Old defaults that were saved in the Customizer, and their new value. A
 * saved value that still equals the old default is updated once
 * (rasb_upgrade_defaults()); a value someone typed is never touched.
 *
 * @return array<string,array{0:string|string[],1:string}> key => [old (or several olds), new].
 */
function rasb_old_defaults() {
	return array(
		'rasb_reviews_count' => array( array( '703', '741' ), '761' ), // Google profile 4.8 · 761 (developer, 8 Dec 2026).
		'rasb_address'       => array( 'Sukhumvit 26 Road, Soi Atthakrawi 1, Bangkok', 'Sukhumvit 26 Road, 39/4 Soi Atthakrawi 1, Khlong Tan, Khlong Toei, Bangkok 10110' ),
		'rasb_payment'       => array( array( 'Cash · bank transfer', 'Cash · bank transfer · Visa · Mastercard · Wise · crypto' ), 'Cash · bank transfer · Visa · Mastercard · Wise · Revolut · crypto' ),
		'rasb_map_query'     => array( 'Sukhumvit 26 Soi Atthakrawi 1 Bangkok', 'Sukhumvit 26, Bangkok' ),
		'rasb_deposit_note'  => array( 'deposit from ฿2,000 + passport', 'deposit from ฿2,000 + passport copy' ),
		'rasb_stat_3_value'  => array( '703', '{rating} ★' ),
		'rasb_stat_3_label'  => array( 'Google reviews ★★★★★', '{reviews} Google reviews' ),
		'rasb_stat_3_short'  => array( 'Google reviews', '{reviews} reviews' ),
		// Part 21: the fleet is "60+ bikes" (70 read like the whole shop).
		'rasb_fleet_size'    => array( '70', '60+' ),
		'rasb_stat_2_value'  => array( '70', '{fleet}' ),
		'rasb_stat_2_label'  => array( 'motorbikes in the fleet', 'bikes' ),
		'rasb_stat_2_short'  => array( 'motorbikes', 'bikes' ),
	);
}

add_action( 'init', 'rasb_upgrade_defaults' );
/**
 * One-time upgrade of saved old defaults (see rasb_old_defaults()).
 */
function rasb_upgrade_defaults() {
	if ( (int) get_option( 'rasb_defaults_version' ) >= 15 ) {
		return;
	}
	foreach ( rasb_old_defaults() as $key => $values ) {
		// $values[0]: one old default, or a list of them.
		if ( in_array( (string) get_theme_mod( $key, "\0" ), (array) $values[0], true ) ) {
			set_theme_mod( $key, $values[1] );
		}
	}
	rasb_upgrade_home_texts();
	update_option( 'rasb_defaults_version', 15 );
}

/**
 * Homepage fields saved with old default lines (Services, FAQ): the old
 * lines are replaced by the new ones once; anything typed is kept.
 */
function rasb_upgrade_home_texts() {
	$front = (int) get_option( 'page_on_front' );
	if ( ! $front ) {
		return;
	}
	$swaps = array(
		'rasb_home_services' => array(
			'Licence assistance | We help with the paperwork and steps to get your Thai motorbike licence.' => 'Riding test prep | We teach you to ride, automatic or manual, and help you prepare for the practical riding test. We don’t help with licence applications or documents.',
			'Driving classes | Learn to ride safely with an instructor before you hit Bangkok traffic.'     => 'Driving classes | Automatic and manual riding lessons. Bike and helmet provided.',
			'Delivery | We bring the bike to your door, for repeat customers.'                           => 'Delivery | Free delivery within 2 km of the shop, for repeat customers.',
			'Riding test prep | We teach you to ride, automatic or manual, and help you prepare for the riding test.' => 'Riding test prep | We teach you to ride, automatic or manual, and help you prepare for the practical riding test. We don’t help with licence applications or documents.',
			// One card "Riding lessons & test prep" (applied in this order: the
			// class line becomes the new card, the test prep line goes).
			'Driving classes | Automatic and manual riding lessons. Bike and helmet provided.' => 'Riding lessons & test prep | Automatic and manual lessons, bike and helmet provided. We also help you prepare for the practical riding test.',
			"Riding test prep | We teach you to ride, automatic or manual, and help you prepare for the practical riding test. We don’t help with licence applications or documents.\n" => '',
			"\nRiding test prep | We teach you to ride, automatic or manual, and help you prepare for the practical riding test. We don’t help with licence applications or documents." => '',
			'Riding test prep | We teach you to ride, automatic or manual, and help you prepare for the practical riding test. We don’t help with licence applications or documents.' => '',
		),
		'rasb_home_faq'      => array(
			"Do I need a motorbike licence?\nThe insurance only covers riders with a valid Thai or international driving licence, so we recommend an international licence. No licence yet? Ask about our licence assistance.\n\n" => '',
			'Bring your passport too.'                                                                      => 'Bring your passport too: we only take a copy.',
			'Two free helmets (children’s helmets on request), a free phone holder, and rider + third-party insurance. Fill up with Gasohol 95.' => 'Two free helmets, a free phone holder and the standard compulsory insurance (Por Ror Bor). Kids’ helmets and raincoats on request. Fill up with Gasohol 95.',
			'Yes, for repeat customers. Message us on WhatsApp with your address.'                           => 'Yes: free delivery within 2 km of the shop, for repeat customers. Message us on WhatsApp with your address.',
		),
	);
	foreach ( $swaps as $key => $pairs ) {
		$value = str_replace( array( "\r\n", "\r" ), "\n", (string) get_post_meta( $front, $key, true ) );
		if ( '' === $value ) {
			continue;
		}
		$new = str_replace( array_keys( $pairs ), array_values( $pairs ), $value );
		if ( $new !== $value ) {
			update_post_meta( $front, $key, wp_slash( $new ) );
		}
	}
}

/**
 * WhatsApp night bot hours (0.9.41, client 2 Dec 2026): the ONE place for
 * them. The night bot answers from 18:00 to 09:30 Bangkok time and all day
 * Sunday (shop closed). Used by the page texts (Visit the shop, Contact
 * hours card) and passed to main.js part 9 (RASB.night), which opens the
 * Night Bot popup only in these hours.
 *
 * @return array{start:string,end:string}
 */
function rasb_night_bot_hours() {
	return array(
		'start' => '18:00',
		'end'   => '09:30',
	);
}

/**
 * The temporary notice (Customize → RASB contact & shop), '' when "Show
 * notice" is off or the notice is empty.
 *
 * @return string
 */
function rasb_notice() {
	return get_theme_mod( 'rasb_notice_show', false ) ? trim( (string) get_theme_mod( 'rasb_notice', '' ) ) : '';
}

/**
 * The notice to print after the hours: " · Temporarily closed on Sundays"
 * (escaped HTML), or ''.
 *
 * @param string $sep Separator before it.
 * @return string
 */
function rasb_notice_html( $sep = ' · ' ) {
	$notice = rasb_notice();
	return '' !== $notice ? esc_html( $sep ) . '<span class="hours-notice">' . esc_html( $notice ) . '</span>' : '';
}

/**
 * Is the shop's Google name shown ("Show shop name", default on)?
 *
 * @return bool
 */
function rasb_shop_named() {
	return (bool) get_theme_mod( 'rasb_shop_show', true ) && '' !== trim( rasb_contact( 'rasb_shop_name' ) );
}

/**
 * The shop's Google name when it is shown, else ''.
 *
 * @return string
 */
function rasb_shop_name() {
	return rasb_shop_named() ? trim( rasb_contact( 'rasb_shop_name' ) ) : '';
}

/**
 * Google reviews link, only while the shop name is shown (the profile
 * carries that name). '' when none.
 *
 * @return string
 */
function rasb_reviews_link() {
	return rasb_shop_named() ? rasb_contact( 'rasb_reviews_url' ) : '';
}

/**
 * "4.8 ★ · 741 Google reviews" (or "741 Google reviews" without a rating).
 *
 * @param bool $short "4.8 ★ · 741 reviews".
 * @return string
 */
function rasb_reviews_text( $short = false ) {
	$rating = trim( rasb_contact( 'rasb_rating' ) );
	/* translators: %s: number of reviews. */
	$count = sprintf( $short ? __( '%s reviews', 'rasb' ) : __( '%s Google reviews', 'rasb' ), rasb_contact( 'rasb_reviews_count' ) );
	return '' !== $rating ? $rating . ' ★ · ' . $count : $count;
}

/**
 * Ways to pay, from the one Customizer field ("Cash · bank transfer · Visa ·
 * Mastercard · Wise · Revolut · crypto"). Every list on the site is built
 * from it, so a new way to pay is typed in one place.
 *
 * @param string $form full: as typed;
 *                     short: "Cash · transfer · card · Wise · Revolut · crypto"
 *                     (booking box; 0.6.9: · like the Thai);
 *                     sentence: "cash, bank transfer, Visa, Mastercard, Wise,
 *                     Revolut or crypto"; and: the same with "and" (FAQ);
 *                     short-or: "cash, transfer, card, Wise, Revolut or
 *                     crypto" (Why choose us);
 *                     sentence / and / short-or give the Thai list on Thai
 *                     pages;
 *                     thai: "เงินสด โอนเงิน Visa Mastercard Wise Revolut
 *                     หรือคริปโต"; thai-short: "เงินสด โอนเงิน บัตร Wise
 *                     Revolut หรือคริปโต"; thai-list: "เงินสด · โอนเงิน · บัตร ·
 *                     Wise · Revolut · คริปโต" (0.6.9, client); thai-full: "เงินสด · โอนเงิน · Visa ·
 *                     Mastercard · Wise · Revolut · คริปโต" (brand names stay
 *                     English).
 * @return string
 */
function rasb_payment( $form = 'full' ) {
	$full  = rasb_contact( 'rasb_payment' );
	$items = array_values( array_filter( array_map( 'trim', preg_split( '/\s*[·,;|]\s*/u', $full ) ) ) );
	if ( 'full' === $form || ! $items ) {
		return $full;
	}
	$out = rasb_payment_items( $items, in_array( $form, array( 'short', 'short-or', 'thai-short', 'thai-list' ), true ) );
	switch ( $form ) {
		case 'short':
			return ucfirst( implode( ' · ', $out ) );
		case 'thai':
		case 'thai-short':
			return rasb_payment_thai( $out );
		case 'thai-list':
			return implode( ' · ', rasb_payment_thai_items( $out ) );
		case 'thai-full':
			return implode( ' · ', rasb_payment_thai_items( $out ) );
	}
	if ( function_exists( 'rasb_is_thai' ) && rasb_is_thai() ) {
		return rasb_payment_thai( $out ); // Thai pages: "เงินสด โอนเงิน Visa Mastercard Wise Revolut หรือคริปโต".
	}
	$last = array_pop( $out );
	if ( ! $out ) {
		return $last;
	}
	if ( 'and' === $form ) {
		/* translators: 1: list of ways to pay, 2: the last one. */
		return sprintf( __( '%1$s and %2$s', 'rasb' ), implode( ', ', $out ), $last );
	}
	/* translators: 1: list of ways to pay, 2: the last one. */
	return sprintf( __( '%1$s or %2$s', 'rasb' ), implode( ', ', $out ), $last );
}

/**
 * The ways to pay as words for a sentence: common words lower case
 * ("cash", "bank transfer", "crypto"), names as typed ("Visa", "Wise",
 * "Revolut"); short: bank transfer → "transfer", card brands → one "card".
 *
 * @param string[] $items Items of the Customizer field.
 * @param bool     $short Short words.
 * @return string[]
 */
function rasb_payment_items( $items, $short = false ) {
	$common = array( 'cash', 'bank transfer', 'transfer', 'crypto', 'card', 'cards', 'credit card', 'debit card', 'qr code', 'qr' );
	$out    = array();
	foreach ( $items as $item ) {
		$lower = strtolower( $item );
		if ( $short && preg_match( '/transfer/', $lower ) ) {
			$item = 'transfer';
		} elseif ( $short && preg_match( '/^(?:visa|mastercard|master card|amex|american express|jcb|unionpay|credit card|debit card|cards?)$/', $lower ) ) {
			$item = 'card';
		} elseif ( in_array( $lower, $common, true ) ) {
			$item = $lower;
		}
		if ( ! in_array( $item, $out, true ) ) {
			$out[] = $item;
		}
	}
	return $out;
}

/**
 * A "·" list of ways to pay as HTML (0.7.0): each item in a nowrap span, so
 * a line only breaks at a " · " separator ("คริ / ปโต" never happens). The
 * list is already in the page's language (the theme builds the Thai), so it
 * is marked data-no-translation (TranslatePress must not translate "Wise").
 *
 * @param string $list Plain list ("Cash · transfer · card").
 * @return string Escaped HTML.
 */
function rasb_payment_html( $list ) {
	$items = array_values( array_filter( array_map( 'trim', preg_split( '/\s*·\s*/u', (string) $list ) ), 'strlen' ) );
	$html  = array();
	foreach ( $items as $item ) {
		$html[] = '<span class="pay-item">' . esc_html( $item ) . '</span>';
	}
	return '<span class="pay-list" data-no-translation>' . implode( ' · ', $html ) . '</span>';
}

/**
 * The ways to pay in Thai, one by one (brand names stay as they are).
 *
 * @param string[] $items Ways to pay (common words lower case).
 * @return string[]
 */
function rasb_payment_thai_items( $items ) {
	$thai = array(
		'cash'          => 'เงินสด',
		'bank transfer' => 'โอนเงิน',
		'transfer'      => 'โอนเงิน',
		'crypto'        => 'คริปโต',
		'card'          => 'บัตร',
		'cards'         => 'บัตร',
		'credit card'   => 'บัตรเครดิต',
		'debit card'    => 'บัตรเดบิต',
		'qr code'       => 'QR code',
		'qr'            => 'QR code',
	);
	$out = array();
	foreach ( $items as $item ) {
		$item = $thai[ strtolower( $item ) ] ?? $item;
		if ( ! in_array( $item, $out, true ) ) {
			$out[] = $item;
		}
	}
	return $out;
}

/**
 * Ways to pay in a Thai sentence: "เงินสด โอนเงิน Visa Mastercard Wise
 * Revolut หรือคริปโต" (Thai lists use spaces, and หรือ before the last one).
 * The sentence around it ("Pay by %s.") is translated by TranslatePress;
 * the list is not machine-translated.
 *
 * @param string[] $items Ways to pay (common words lower case).
 * @return string
 */
function rasb_payment_thai( $items ) {
	$out  = rasb_payment_thai_items( $items );
	$last = array_pop( $out );
	if ( ! $out ) {
		return (string) $last;
	}
	// No space between หรือ and a Thai word ("หรือคริปโต"), a space before a name ("หรือ Wise").
	return implode( ' ', $out ) . ' หรือ' . ( preg_match( '/^[\x{0E00}-\x{0E7F}]/u', (string) $last ) ? '' : ' ' ) . $last;
}

/**
 * Numbers strip under the hero: 6 slots. Each slot has a value, a label,
 * a short label for phones, and where it shows (both / desktop / mobile).
 * The defaults match the approved design (4 numbers, desktop and phones).
 *
 * @return array<int,array{value:string,label:string,short:string,show:string}>
 */
function rasb_stat_defaults() {
	// The approved design: four numbers, on phones too.
	return array(
		1 => array( 'value' => '{fleet}', 'label' => 'bikes in the shop', 'short' => '', 'show' => 'both' ),
		2 => array( 'value' => 'Since {since}', 'label' => 'in Bangkok', 'short' => '', 'show' => 'both' ),
		3 => array( 'value' => '{rating} ★', 'label' => '{reviews} Google reviews', 'short' => '', 'show' => 'both' ),
		4 => array( 'value' => '฿300', 'label' => 'per day, from', 'short' => '', 'show' => 'both' ),
		5 => array( 'value' => '', 'label' => '', 'short' => '', 'show' => 'desktop' ),
		6 => array( 'value' => '', 'label' => '', 'short' => '', 'show' => 'mobile' ),
	);
}

/**
 * The fleet size of the Customizer ("60+"). On Thai pages without the "+"
 * when $plain (the Thai sentence already says "more than": รถกว่า 60 คัน).
 *
 * @param bool $plain Number only ("60"), for "More than %s bikes".
 * @return string
 */
function rasb_fleet_size( $plain = false ) {
	$size = trim( rasb_contact( 'rasb_fleet_size' ) );
	return $plain ? (string) preg_replace( '/\s*\+\s*$/', '', $size ) : $size;
}

/**
 * Number of bike models: the published bike pages (of a class, or all).
 *
 * @param string $class Class key, '' = all.
 * @return int
 */
function rasb_model_count( $class = '' ) {
	if ( '' === $class ) {
		return count( rasb_get_bikes() );
	}
	return count( rasb_get_bikes_by_class()[ $class ] ?? array() );
}

/**
 * "60+ bikes · 22 models" (Thai pages: "รถกว่า 60 คัน · 22 รุ่น" from the glossary).
 *
 * @return string
 */
function rasb_fleet_line() {
	$thai = function_exists( 'rasb_is_thai' ) && rasb_is_thai();
	/* translators: 1: bikes in the shop ("60+"), 2: number of models. */
	return sprintf( __( '%1$s bikes · %2$s models', 'rasb' ), rasb_fleet_size( $thai ), rasb_model_count() );
}

/**
 * Reads one contact / shop value (Customizer value or default).
 *
 * @param string $key A key of rasb_contact_fields().
 * @return string
 */
function rasb_contact( $key ) {
	$fields  = rasb_contact_fields();
	$default = $fields[ $key ][0] ?? '';
	$value   = get_theme_mod( $key, $default );
	return '' !== trim( (string) $value ) ? (string) $value : (string) $default;
}

/**
 * The numbers strip, with Customizer values.
 *
 * @return array<int,array{value:string,label:string,short:string,show:string}>
 */
function rasb_stats() {
	$stats = array();
	// {rating} and {reviews} come from the "Google rating" and "Number of
	// Google reviews" fields, so the numbers are typed in one place.
	$tokens = array(
		'{rating}'  => rasb_contact( 'rasb_rating' ),
		'{reviews}' => rasb_contact( 'rasb_reviews_count' ),
		'{fleet}'   => rasb_fleet_size(),
		'{since}'   => rasb_contact( 'rasb_since' ),
	);
	foreach ( rasb_stat_defaults() as $i => $default ) {
		$stat = array( 'reviews' => false );
		foreach ( $default as $part => $value ) {
			$text            = (string) get_theme_mod( "rasb_stat_{$i}_{$part}", $value );
			$stat['reviews'] = $stat['reviews'] || false !== strpos( $text, '{reviews}' );
			$stat[ $part ]   = strtr( $text, $tokens );
		}
		if ( '' !== trim( $stat['value'] ) ) {
			$stats[ $i ] = $stat;
		}
	}
	return $stats;
}

/**
 * Phone number as shown to people, e.g. "+66 90 542 3035".
 *
 * @return string
 */
function rasb_phone_display() {
	return rasb_contact( 'rasb_phone' );
}

/**
 * Phone number for tel: links, e.g. "+66905423035".
 *
 * @return string
 */
function rasb_phone_link() {
	return 'tel:+' . preg_replace( '/\D+/', '', rasb_contact( 'rasb_phone' ) );
}

/**
 * WhatsApp number in the digits-only format wa.me expects, e.g. "66905423035".
 *
 * @return string
 */
function rasb_whatsapp_number() {
	return preg_replace( '/\D+/', '', rasb_contact( 'rasb_whatsapp' ) );
}

/**
 * Contact email address.
 *
 * @return string
 */
function rasb_email() {
	return sanitize_email( rasb_contact( 'rasb_email' ) );
}

/**
 * An email address for display: escaped, and it can only wrap right after
 * the @ (<wbr>), never in the middle of a word. Pair with the .email class
 * (overflow-wrap: normal) where the box is narrow.
 *
 * @param string $email Email address.
 * @return string HTML.
 */
function rasb_email_html( $email ) {
	return rasb_nt( str_replace( '@', '@<wbr>', esc_html( $email ) ) );
}

/**
 * wa.me link with an optional pre-filled message.
 *
 * Print it with esc_attr(), not esc_url(): esc_url() removes the encoded
 * line breaks (%0A) from the message. The URL is safe as built here.
 *
 * @param string $message Text to pre-fill in WhatsApp.
 * @return string
 */
function rasb_whatsapp_url( $message = '' ) {
	// (Messages start with rasb_whatsapp_greeting(): the team answers for
	// several websites on this number and sees where the customer came from.)
	$url = 'https://wa.me/' . rasb_whatsapp_number();
	if ( '' !== $message ) {
		$url .= '?text=' . rawurlencode( $message );
	}
	return $url;
}

/**
 * First words of every WhatsApp message: where the customer found the shop
 * (the team answers for several websites on the Rent A Scooter Bangkok
 * number). A plain string, never __(): it goes into the wa.me link, where a
 * TranslatePress translation would break the URL; Thai pages get the Thai
 * line here instead (also in the Thai glossary, for reference).
 *
 * @return string
 */
function rasb_whatsapp_greeting() {
	if ( function_exists( 'rasb_is_thai' ) && rasb_is_thai() ) {
		return 'สวัสดีครับ/ค่ะ เจอร้านจาก rentascooterbangkok.com';
	}
	return 'Hi! I found you on rentascooterbangkok.com.';
}

/**
 * What the map looks for: "Rent A Scooter Bangkok, Sukhumvit 26, Bangkok"
 * (shop name + map area), or the address when the name is not shown.
 *
 * @return string
 */
function rasb_map_query() {
	return rasb_shop_named() ? rasb_shop_name() . ', ' . rasb_contact( 'rasb_map_query' ) : rasb_contact( 'rasb_address' );
}

/**
 * Link of the Directions / "Open in Google Maps" buttons: the Google
 * profile link when it is filled, else a Maps search.
 *
 * @return string
 */
function rasb_map_url() {
	$profile = trim( (string) get_theme_mod( 'rasb_google_profile', '' ) );
	return '' !== $profile ? $profile : 'https://maps.google.com/?q=' . rawurlencode( rasb_map_query() );
}

/**
 * Google Maps embed URL (no API key needed).
 *
 * @return string
 */
function rasb_map_embed_url() {
	return 'https://www.google.com/maps?q=' . rawurlencode( rasb_map_query() ) . '&output=embed';
}

/**
 * "How to get here" steps (small <b> markup allowed).
 *
 * @return string[] Sanitized HTML lines.
 */
function rasb_directions() {
	return array_map(
		static function ( $line ) {
			return wp_kses( $line, array( 'b' => array(), 'strong' => array() ) );
		},
		rasb_lines( rasb_contact( 'rasb_directions' ) )
	);
}

add_action( 'customize_register', 'rasb_customize_register' );
/**
 * Adds the "RASB contact & shop" and "RASB numbers strip" Customizer sections.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function rasb_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'rasb_contact',
		array(
			'title'    => __( 'RASB contact & shop', 'rasb' ),
			'priority' => 30,
		)
	);

	$sanitize = array(
		'text'     => 'sanitize_text_field',
		'email'    => 'sanitize_email',
		'url'      => 'esc_url_raw',
		'textarea' => 'wp_kses_post',
	);

	$wp_customize->add_section(
		'rasb_shop',
		array(
			'title'       => __( 'Our shop on Google', 'rasb' ),
			'description' => __( 'The shop’s name on Google Maps and its reviews. When "Show shop name" is on: the footer line "… is run by the Rent A Scooter Bangkok team", the line under the reviews, the contact page shop card title, "Follow us on …", and the links to the Google reviews. When off, the rating and number of reviews still show, without a name or link.', 'rasb' ),
			'priority'    => 32,
		)
	);
	$wp_customize->add_setting(
		'rasb_shop_show',
		array(
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'rasb_shop_show',
		array(
			'label'   => __( 'Show shop name', 'rasb' ),
			'section' => 'rasb_shop',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'rasb_notice_show',
		array(
			'default'           => false,
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'rasb_notice_show',
		array(
			'label'       => __( 'Show notice', 'rasb' ),
			'description' => __( 'Shows the temporary notice after the opening hours: top bar, contact page, Visit the shop, footer.', 'rasb' ),
			'section'     => 'rasb_contact',
			'type'        => 'checkbox',
			'priority'    => 5,
		)
	);

	// Footer logo (white): uploaded to the Media Library, not in the theme.
	$wp_customize->add_setting(
		'rasb_footer_logo',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'rasb_footer_logo',
			array(
				'label'       => __( 'Footer logo (white)', 'rasb' ),
				'description' => __( 'rasb-logo-white.svg. The colour logo is in Site Identity → Logo.', 'rasb' ),
				'section'     => 'rasb_contact',
				'mime_type'   => 'image',
				'priority'    => 4,
			)
		)
	);

	foreach ( rasb_contact_fields() as $key => $field ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $field[0],
				'sanitize_callback' => $sanitize[ $field[2] ],
			)
		);
		$wp_customize->add_control(
			$key,
			array(
				'label'   => $field[1],
				'section' => $field[3] ?? 'rasb_contact',
				'type'    => $field[2],
			)
		);
	}

	$wp_customize->add_section(
		'rasb_stats',
		array(
			'title'       => __( 'RASB numbers strip', 'rasb' ),
			'description' => __( 'The teal strip under the hero. Empty value = slot hidden.', 'rasb' ),
			'priority'    => 31,
		)
	);

	$parts = array(
		'value' => __( 'value', 'rasb' ),
		'label' => __( 'label', 'rasb' ),
		'short' => __( 'short label on phones (empty = label)', 'rasb' ),
		'show'  => __( 'show on', 'rasb' ),
	);
	foreach ( rasb_stat_defaults() as $i => $default ) {
		foreach ( $parts as $part => $label ) {
			$id = "rasb_stat_{$i}_{$part}";
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => $default[ $part ],
					'sanitize_callback' => 'show' === $part ? 'rasb_sanitize_stat_show' : 'sanitize_text_field',
				)
			);
			$control = array(
				/* translators: 1: slot number, 2: field name. */
				'label'   => sprintf( __( 'Number %1$d: %2$s', 'rasb' ), $i, $label ),
				'section' => 'rasb_stats',
				'type'    => 'text',
			);
			if ( 'show' === $part ) {
				$control['type']    = 'select';
				$control['choices'] = array(
					'both'    => __( 'Desktop and phones', 'rasb' ),
					'desktop' => __( 'Desktop only', 'rasb' ),
					'mobile'  => __( 'Phones only', 'rasb' ),
				);
			}
			$wp_customize->add_control( $id, $control );
		}
	}
}

/**
 * Sanitizes the "show on" select of a stat.
 *
 * @param string $value Value.
 * @return string
 */
function rasb_sanitize_stat_show( $value ) {
	return in_array( $value, array( 'both', 'desktop', 'mobile' ), true ) ? $value : 'both';
}

/**
 * Night bot test link ?nightbot=1 at any time of day, like MCRB (developer, 15 Dec 2026).
 *
 * RASB's old WPCode snippet 27357 deletes the Night Shift Bot popup (27355)
 * while it thinks the shop is open (09:30–18:30). MCRB's snippet has a test
 * line (client OK, 30 Nov 2026); RASB's snippet is not changed (no plugin
 * change without client). Instead, ONLY on a ?nightbot=1 address, this tiny
 * script (first thing in <head>) makes that one popup ignore .remove(), so
 * the theme's ?nightbot=1 test (main.js part 9) can show it. Normal visits:
 * nothing printed, nothing changed.
 */
function rasb_night_bot_test_guard() {
	if ( is_admin() || ! isset( $_GET['nightbot'] ) || '1' !== $_GET['nightbot'] ) { // phpcs:ignore WordPress.Security.NonceVerification -- read-only test flag.
		return;
	}
	echo "<script>(function(){var r=Element.prototype.remove;Element.prototype.remove=function(){if(this&&this.id==='pum-27355'){return;}return r.apply(this,arguments);};})();</script>\n";
}
add_action( 'wp_head', 'rasb_night_bot_test_guard', 0 );
