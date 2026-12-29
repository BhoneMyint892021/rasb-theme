<?php
/**
 * Small reusable helpers: ACF-safe field reading, prices, logo, icons.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads a custom field. Uses ACF when it is active, plain post meta when it
 * is not, so the theme never breaks if ACF is switched off.
 *
 * @param string   $name    Field name.
 * @param int|null $post_id Post ID (defaults to the current post).
 * @return mixed
 */
function rasb_field( $name, $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : get_the_ID();
	if ( function_exists( 'get_field' ) ) {
		return get_field( $name, $post_id );
	}
	return get_post_meta( $post_id, $name, true );
}

/**
 * Turns whatever an ACF image field returns (ID, array or URL) into an
 * attachment ID.
 *
 * @param mixed $value Field value.
 * @return int
 */
function rasb_image_id( $value ) {
	if ( is_array( $value ) ) {
		return (int) ( $value['ID'] ?? $value['id'] ?? 0 );
	}
	if ( is_numeric( $value ) ) {
		return (int) $value;
	}
	if ( is_string( $value ) && '' !== $value ) {
		return (int) attachment_url_to_postid( $value );
	}
	return 0;
}

/**
 * Cleans a price typed as "1,500" / "1500 THB" / 1500 into a number.
 *
 * @param mixed $value Raw value.
 * @return float 0 when empty.
 */
function rasb_number( $value ) {
	if ( is_numeric( $value ) ) {
		return (float) $value;
	}
	$clean = preg_replace( '/[^\d.]/', '', (string) $value );
	return '' === $clean ? 0.0 : (float) $clean;
}

/**
 * Formats a price in Thai baht, e.g. "฿1,500".
 *
 * @param float $amount Amount.
 * @return string Empty string when the amount is 0.
 */
function rasb_price( $amount ) {
	if ( $amount <= 0 ) {
		return '';
	}
	return '฿' . number_format_i18n( $amount, floor( $amount ) == $amount ? 0 : 2 ); // phpcs:ignore Universal.Operators.StrictComparisons
}

/**
 * Splits a textarea into non-empty trimmed lines.
 *
 * @param string $text Text.
 * @return string[]
 */
function rasb_lines( $text ) {
	$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
	return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
}

/**
 * Splits a textarea into blocks separated by an empty line.
 *
 * @param string $text Text.
 * @return string[][] Each block is a list of lines.
 */
function rasb_blocks( $text ) {
	// WordPress saves textareas with Windows line breaks (\r\n). Make them \n
	// first: else one \r\n can be read as \r + \n = an empty line, and every
	// line becomes its own block (same fix as MRB 1.0.4, 22 Dec 2026).
	$text   = str_replace( array( "\r\n", "\r" ), "\n", trim( (string) $text ) );
	$chunks = preg_split( '/\n\s*\n/', $text );
	$blocks = array();
	foreach ( $chunks as $chunk ) {
		$lines = rasb_lines( $chunk );
		if ( $lines ) {
			$blocks[] = $lines;
		}
	}
	return $blocks;
}

/**
 * Reads a homepage field (on the page set as front page), with a default.
 *
 * @param string $name    Field name.
 * @param string $default Value used when the field is empty.
 * @return string
 */
function rasb_home_field( $name, $default = '' ) {
	$front_id = (int) get_option( 'page_on_front' );
	$value    = $front_id ? rasb_field( $name, $front_id ) : '';
	return ( is_string( $value ) && '' !== trim( $value ) ) ? $value : $default;
}

/**
 * Logo. The files are not in the theme (the project rules): the colour logo is the
 * Site Identity logo (Customizer → Site Identity → Logo, custom_logo), the
 * white one is Customizer → RASB contact & shop → Footer logo
 * (rasb_footer_logo). Until they are set, the site name shows as text.
 *
 * @param string $variant 'color' (header) or 'white' (footer).
 * @param bool   $link    Wrap in a link to the homepage.
 */
function rasb_logo( $variant = 'color', $link = true ) {
	$variant = 'white' === $variant ? 'white' : 'color';
	$label   = 'Rent A Scooter Bangkok'; // 0.9.5: the logo's name (link label, img alt); never translated.
	$id      = 'white' === $variant ? (int) get_theme_mod( 'rasb_footer_logo', 0 ) : (int) get_theme_mod( 'custom_logo', 0 );
	$split   = ''; // RASB: the logo is shown whole (MCRB's split cut boxes are MCRB's SVG).
	if ( '' !== $split ) {
		$inner = $split; // 0.9.5: small icon + big wordmark, from the same SVG.
	} elseif ( $id && wp_get_attachment_url( $id ) ) {
		$meta  = wp_get_attachment_metadata( $id );
		$w     = ! empty( $meta['width'] ) ? (int) $meta['width'] : 1085;
		$h     = ! empty( $meta['height'] ) ? (int) $meta['height'] : 310;
		$inner = sprintf(
			'<img class="logo__img" src="%1$s" width="%2$d" height="%3$d" alt="%4$s" data-no-translation>',
			esc_url( wp_get_attachment_url( $id ) ),
			$w,
			$h,
			esc_attr( $label )
		);
	} else {
		// Never translated: plain strings, not __().
		$inner = '<span class="logo__text" data-no-translation><span class="logo__name">' . esc_html( 'Rent A Scooter' ) . '</span><span class="logo__sub"><span class="logo__city">' . esc_html( 'Bangkok' ) . '</span></span></span>';
	}
	if ( $link ) {
		printf(
			'<a class="logo logo--%1$s" href="%2$s" rel="home" aria-label="%3$s">%4$s</a>',
			esc_attr( $variant ),
			esc_url( home_url( '/' ) ),
			esc_attr( $label ),
			$inner // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		);
	} else {
		printf( '<span class="logo logo--%1$s" role="img" aria-label="%3$s">%2$s</span>', esc_attr( $variant ), $inner, esc_attr( $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * Crop boxes of the logo SVG (viewBox units of rasb-logo.svg, 1085×310;
 * measured on staging, 0.9.5): the icon and the wordmark ("MOTORCYCLE
 * RENTAL" + "BANGKOK"). Same artwork, same paths and colours, only cropped.
 *
 * @return array{icon:string,word:string,icon_ids:string[]}
 */
function rasb_logo_split_boxes() {
	return array(
		'icon'     => '9 2 435 304',
		'word'     => '470 86 610 137',
		'icon_ids' => array( 'scooter-emblem' ), // <use> of these symbols → icon; the others → wordmark.
	);
}

/**
 * The logo as two inline SVGs (0.9.5, developer: small icon, big wordmark, like
 * the sister site): the uploaded SVG's <defs> once (hidden sprite, ids
 * prefixed rasb-color- / rasb-white-), then an icon SVG and a wordmark SVG
 * with the original <use> lines and fills, cropped by viewBox. The file is
 * never changed. '' (→ the <img>) when it cannot be read or does not have
 * the expected symbols.
 *
 * @param int    $id      Attachment ID.
 * @param string $variant color|white.
 * @return string HTML.
 */
function rasb_logo_split_html( $id, $variant ) {
	$parts = rasb_logo_svg_parts( $id, $variant );
	if ( ! $parts ) {
		return '';
	}
	static $printed = array();
	$boxes = rasb_logo_split_boxes();
	$html  = '';
	if ( empty( $printed[ $variant ] ) ) {
		$html                .= '<svg class="logo__sprite" width="0" height="0" aria-hidden="true" focusable="false"><defs>' . $parts['defs'] . '</defs></svg>';
		$printed[ $variant ] = true;
	}
	$html .= '<svg class="logo__icon" viewBox="' . esc_attr( $boxes['icon'] ) . '" aria-hidden="true" focusable="false">' . $parts['icon'] . '</svg>';
	$html .= '<svg class="logo__word" viewBox="' . esc_attr( $boxes['word'] ) . '" aria-hidden="true" focusable="false">' . $parts['word'] . '</svg>';
	return $html;
}

/**
 * Reads and cleans the logo SVG (cached a day per file version): <defs>
 * (ids prefixed), icon <use> lines, wordmark <use> lines. Only defs and use
 * are kept; scripts, foreignObject and on* / javascript: attributes go.
 *
 * @param int    $id      Attachment ID.
 * @param string $variant color|white (id prefix).
 * @return array{defs:string,icon:string,word:string}|null
 */
function rasb_logo_svg_parts( $id, $variant ) {
	$file = (string) get_attached_file( $id );
	if ( '' === $file || ! preg_match( '/\.svg$/i', $file ) || ! is_readable( $file ) || ! class_exists( 'DOMDocument' ) ) {
		return null;
	}
	$key    = 'rasb_logo_split_' . $variant . '_' . md5( $file . '|' . filemtime( $file ) . '|' . wp_json_encode( rasb_logo_split_boxes() ) );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached ? $cached : null;
	}
	$parts = rasb_logo_svg_parse( (string) file_get_contents( $file ), 'rasb-' . $variant . '-' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	set_transient( $key, $parts ? $parts : array(), DAY_IN_SECONDS );
	return $parts;
}

/**
 * Splits an SVG string (see rasb_logo_svg_parts()).
 *
 * @param string $svg    SVG markup.
 * @param string $prefix Id prefix.
 * @return array|null
 */
function rasb_logo_svg_parse( $svg, $prefix ) {
	if ( '' === trim( $svg ) || false !== stripos( $svg, '<!ENTITY' ) ) {
		return null;
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$ok       = $dom->loadXML( $svg, LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	if ( ! $ok ) {
		return null;
	}
	$xlink = 'http://www.w3.org/1999/xlink';
	$xp    = new DOMXPath( $dom );
	// Clean: no scripts, no foreign content, no event or javascript: attributes.
	foreach ( iterator_to_array( $xp->query( '//*[local-name()="script" or local-name()="foreignObject" or local-name()="style"]' ) ) as $bad ) {
		$bad->parentNode->removeChild( $bad );
	}
	foreach ( iterator_to_array( $xp->query( '//@*' ) ) as $attr ) {
		if ( 0 === stripos( $attr->nodeName, 'on' ) || preg_match( '/^\s*javascript:/i', $attr->nodeValue ) ) {
			$attr->ownerElement->removeAttributeNode( $attr );
		}
	}
	$defs = $xp->query( '//*[local-name()="defs"]' )->item( 0 );
	$uses = $xp->query( '/*/*[local-name()="use"]' );
	if ( ! $defs || ! $uses->length ) {
		return null;
	}
	// Prefix the ids and the references to them.
	foreach ( iterator_to_array( $xp->query( './/*[@id]', $defs ) ) as $el ) {
		$el->setAttribute( 'id', $prefix . $el->getAttribute( 'id' ) );
	}
	$boxes = rasb_logo_split_boxes();
	$icon  = '';
	$word  = '';
	$found = 0;
	foreach ( $uses as $use ) {
		$ref = $use->getAttributeNS( $xlink, 'href' );
		$ref = '' !== $ref ? $ref : $use->getAttribute( 'href' );
		$sym = ltrim( $ref, '#' );
		if ( '' === $sym || ! $xp->query( './/*[@id="' . $prefix . $sym . '"]', $defs )->length ) {
			return null; // Not the expected structure: the <img> instead.
		}
		$attrs = '';
		foreach ( array( 'x', 'y', 'width', 'height', 'fill', 'transform', 'opacity', 'stroke' ) as $name ) {
			if ( $use->hasAttribute( $name ) ) {
				$attrs .= ' ' . $name . '="' . esc_attr( $use->getAttribute( $name ) ) . '"';
			}
		}
		$line = '<use href="#' . esc_attr( $prefix . $sym ) . '" xlink:href="#' . esc_attr( $prefix . $sym ) . '"' . $attrs . '/>';
		if ( in_array( $sym, $boxes['icon_ids'], true ) ) {
			$icon .= $line;
			++$found;
		} else {
			$word .= $line;
		}
	}
	if ( ! $found || '' === $word ) {
		return null;
	}
	$inner = '';
	foreach ( $defs->childNodes as $child ) {
		$inner .= $dom->saveXML( $child );
	}
	// Inline in HTML: no XML namespace prefixes left on the defs content.
	$inner = preg_replace( '/\s+xmlns(?::\w+)?="[^"]*"/', '', $inner );
	$inner = preg_replace( '/((?:xlink:)?href=")#(?!' . preg_quote( $prefix, '/' ) . ')/', '$1#' . $prefix, $inner );
	$inner = preg_replace( '/url\(#(?!' . preg_quote( $prefix, '/' ) . ')/', 'url(#' . $prefix, $inner );
	return array(
		'defs' => $inner,
		'icon' => $icon,
		'word' => $word,
	);
}

/**
 * URL of a logo from the Media Library ('' when not set yet).
 *
 * @param string $variant 'color' or 'white'.
 * @return string
 */
function rasb_logo_url( $variant = 'color' ) {
	$id = 'white' === $variant ? (int) get_theme_mod( 'rasb_footer_logo', 0 ) : (int) get_theme_mod( 'custom_logo', 0 );
	return $id ? (string) wp_get_attachment_url( $id ) : '';
}

/**
 * Inline SVG icon (tiny, no icon font). Line icons from the approved design.
 *
 * @param string $name whatsapp|phone|mail|check|arrow|pin|menu|chevron|search|calendar|clock|bike|road|card|tag|truck|passport|wallet.
 * @return string SVG markup.
 */
function rasb_icon( $name ) {
	$paths = array(
		'whatsapp' => 'M21 11.5a8.4 8.4 0 0 1-12.6 7.3L3 20l1.3-5.1A8.4 8.4 0 1 1 21 11.5z',
		'phone'    => 'M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z',
		'mail'     => 'M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Zm18 2-10 7L2 6',
		'check'    => 'm5 12 5 5L20 7',
		'arrow'    => 'M5 12h14m-6-6 6 6-6 6',
		'pin'      => 'M12 22s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12Zm0-9a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
		'menu'     => 'M4 7h16M4 12h16M4 17h16',
		'chevron'  => 'm6 9 6 6 6-6',
		'search'   => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zm9 2-3.5-3.5',
		'calendar' => 'M8 7V3m8 4V3M4 11h16M5 5h14v16H5z',
		'clock'    => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-13v4.5l3 2',
		'star'     => 'm12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9Z',
		'bike'     => 'M3 17a3 3 0 1 0 6 0 3 3 0 0 0-6 0zm12 0a3 3 0 1 0 6 0 3 3 0 0 0-6 0zM9 17h6l-3-7h4',
		'road'     => 'M4 19l4-14h8l4 14M9 12h6',
		'card'     => 'M4 5h16v14H4zM8 10h8M8 14h5',
		'tag'      => 'M20 12l-8 8-8-8V4h8z',
		'truck'    => 'M3 7h11v9H3zM14 10h4l3 3v3h-7M7 19a2 2 0 1 0 0-.1M17 19a2 2 0 1 0 0-.1',
		'passport' => 'M6 3h12v18H6zM12 13a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM9.5 17h5',
		'wallet'   => 'M4 7h15a1 1 0 0 1 1 1v11H4zM4 7l11-3v3M16 13h.01',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="icon icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . $paths[ $name ] . '"/></svg>';
}

/**
 * URL of the contact page: the first page using the "Contact page"
 * template, else a page with the slug "contact", else the WhatsApp link.
 *
 * @return string
 */
function rasb_contact_page_url() {
	static $url = null;
	if ( null !== $url ) {
		return $url;
	}
	$pages = get_pages(
		array(
			'meta_key'   => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => RASB_CONTACT_TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery
			'number'     => 1,
		)
	);
	$page = $pages ? $pages[0] : get_page_by_path( RASB_CONTACT_SLUG ); // RASB: /contact-us-rent-a-scooter/
	$url  = $page ? get_permalink( $page ) : rasb_whatsapp_url( rasb_bike_whatsapp_message() );
	return $url;
}

/**
 * A text typed in the Customizer (ways to pay, deposit payment…) passed
 * through gettext at run time, so TranslatePress lists it with the theme
 * strings and translates it, also inside a theme sentence ("Deposit: %s").
 * The Thai glossary sets its Thai (Tools → RASB tools).
 *
 * @param string $text Text.
 * @return string
 */
function rasb_t( $text ) {
	return '' === (string) $text ? '' : __( $text, 'rasb' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- Customizer value, translated by TranslatePress.
}

/**
 * Marks HTML as never translated by TranslatePress (data-no-translation):
 * phone numbers, email addresses, bike names, cc badges, prices, "WhatsApp"
 * as a name, the logo text, the rating number.
 *
 * @param string $html Escaped HTML.
 * @return string
 */
function rasb_nt( $html ) {
	return '<span data-no-translation>' . $html . '</span>';
}

/**
 * "Call +66 90 542 3035": "Call" translated, the number never.
 *
 * @return string HTML.
 */
function rasb_call_label() {
	/* translators: %s: phone number. */
	return sprintf( esc_html__( 'Call %s', 'rasb' ), rasb_nt( esc_html( rasb_phone_display() ) ) );
}

/**
 * The site name: Settings → General → Site Title, or "Motorcycle Rental
 * Bangkok" while it is empty (the old site left it empty; the setting is
 * not changed, Rank Math titles use it).
 *
 * @return string
 */
function rasb_site_name() {
	$name = trim( (string) get_bloginfo( 'name' ) );
	return '' !== $name ? $name : 'Rent A Scooter Bangkok';
}

/**
 * Google rating from the Customizer ("4.8"), 0 when empty or not a number.
 *
 * @return float
 */
function rasb_rating_value() {
	$value = str_replace( ',', '.', trim( rasb_contact( 'rasb_rating' ) ) );
	return is_numeric( $value ) ? max( 0, min( 5, (float) $value ) ) : 0.0;
}

/**
 * Five stars filled to the rating (4.8 = four full stars, the fifth 80%),
 * decorative: the rating is always written next to them.
 *
 * @param float  $rating Rating (0–5).
 * @param string $class  Extra class.
 * @return string HTML.
 */
function rasb_rating_stars( $rating, $class = '' ) {
	$html = '';
	for ( $i = 0; $i < 5; $i++ ) {
		$fill  = (int) round( max( 0, min( 1, $rating - $i ) ) * 100 );
		$html .= '<span class="rating-star" style="--fill:' . $fill . '%">★</span>';
	}
	return '<span class="rating-stars ' . esc_attr( $class ) . '" aria-hidden="true">' . $html . '</span>';
}

/**
 * "761 Google reviews" through the theme's translation (gettext "%s Google
 * reviews", domain rasb): the number is a free slot, so the translation in
 * th / fr / de / ar / it / es / ja stays when the count changes (0.15.53,
 * client 21 Dec 2026). Used by every place that shows the count.
 *
 * @return string Plain text (escape it).
 */
function rasb_reviews_count_text() {
	/* translators: %s: number of Google reviews. */
	return sprintf( __( '%s Google reviews', 'rasb' ), rasb_contact( 'rasb_reviews_count' ) );
}

/**
 * One line "★★★★★ 4.8 · 741 Google reviews" (or one star), linked to the
 * Google reviews when the link is set. Numbers from the Customizer.
 *
 * @param string $class Class of the line.
 * @param bool   $one   One star instead of five.
 */
function rasb_rating_line( $class, $one = false ) {
	$rating = rasb_rating_value();
	/* translators: %s: number of reviews. */
	$count = sprintf( __( '%s Google reviews', 'rasb' ), rasb_contact( 'rasb_reviews_count' ) );
	$text  = $rating ? number_format_i18n( $rating, 1 ) . ' · ' . $count : $count;
	$stars = $one ? '<span class="rating-line__star" aria-hidden="true">★</span>' : rasb_rating_stars( $rating ? $rating : 5 );
	$html  = $stars . ' <span>' . esc_html( $text ) . '</span>';
	$url   = rasb_reviews_link();
	if ( '' !== $url ) {
		printf( '<a class="rating-line %1$s" href="%2$s" target="_blank" rel="noopener">%3$s</a>', esc_attr( $class ), esc_url( $url ), $html ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	} else {
		printf( '<p class="rating-line %1$s">%2$s</p>', esc_attr( $class ), $html ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}
}

/**
 * Prints "4.8 ★ · 741 Google reviews", linked to the Google reviews when
 * the link is set and the shop name is shown (Customize > Our shop on
 * Google). Top bar.
 *
 * @param string $class Class of the link / span.
 */
function rasb_reviews_badge( $class ) {
	$html = str_replace( '★', '<span class="stars" aria-hidden="true">★</span>', esc_html( rasb_reviews_text() ) );
	$url  = rasb_reviews_link();
	if ( '' !== $url ) {
		printf( '<a class="%1$s" href="%2$s" target="_blank" rel="noopener">%3$s</a>', esc_attr( $class ), esc_url( $url ), $html ); // phpcs:ignore WordPress.Security.EscapeOutput
	} else {
		printf( '<span class="%1$s">%2$s</span>', esc_attr( $class ), $html ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * Delivery is only for repeat customers: "for repeat customers and expats
 * (living in Bangkok)" → "for repeat customers", "for expats" → "for repeat
 * customers" (also in texts saved earlier in the homepage fields).
 *
 * @param string $text Text.
 * @return string
 */
function rasb_no_expats( $text ) {
	$text = preg_replace( '/\s+(?:and|&|or)\s+expats(?:\s+living\s+in\s+Bangkok)?/iu', '', (string) $text );
	return preg_replace( '/\bfor\s+expats(?:\s+living\s+in\s+Bangkok)?/iu', 'for repeat customers', $text );
}

/**
 * Parses the services text: one per line, "Title | Short text | link".
 * No link = the default link of that kind of service (inc/services.php,
 * pages found by slug; none when the page does not exist); "-" = no link.
 * A link like "/city-bikes/" is made absolute.
 *
 * @param string $text Textarea value.
 * @return array<int,array{title:string,text:string,link:string,kind:string}>
 */
function rasb_services( $text ) {
	$services = array();
	foreach ( rasb_lines( $text ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 3 ) );
		$kind  = rasb_service_kind( $parts[0] );
		$link  = $parts[2] ?? '';
		if ( '-' === $link ) {
			$link = '';
		} elseif ( '' === $link ) {
			$link = rasb_service_default_link( $kind );
		} elseif ( 0 === strpos( $link, '/' ) && 0 !== strpos( $link, '//' ) ) {
			$link = home_url( $link );
		}
		$services[] = array(
			'title' => $parts[0],
			'text'  => rasb_no_expats( $parts[1] ?? '' ),
			'link'  => $link,
			'kind'  => $kind,
		);
	}
	return $services;
}

/**
 * Services for the footer column (3rd to 6th, like the design).
 *
 * @return array<int,array{title:string,text:string,link:string}>
 */
function rasb_footer_services() {
	return array_slice( rasb_home_services_list(), 2, 4 );
}

/**
 * FAQ items: the "FAQ" field of the front page (one question per block:
 * first line = question, next lines = answer), else the design texts.
 * Used by the homepage FAQ and the category pages' "Quick answers".
 *
 * The default questions and answers are separate translatable strings (a
 * question with its answer in one string came back from TranslatePress as
 * one line, so the Thai question header showed the answer too).
 *
 * @return string[][] Each item: [question, answer lines...].
 */
function rasb_home_faq_items() {
	$field = rasb_home_field( 'rasb_home_faq', '' );
	if ( '' !== trim( $field ) ) {
		$blocks = rasb_blocks( $field );
	} else {
		$blocks = array(
			array( __( 'How much is the deposit?', 'rasb' ), __( 'It depends on the bike: ฿2,000 for most scooters, up to ฿50,000 for the BMW GS. Each bike shows its deposit. Bring your passport too: we only take a copy. You get the deposit back when you return the bike.', 'rasb' ) ),
			array( __( 'How can I pay?', 'rasb' ), ucfirst( rasb_payment( 'sentence' ) ) . '.' ),
			array( __( 'Are weekly and monthly rentals cheaper?', 'rasb' ), __( 'Yes. For example, a Honda Click is ฿300 a day, ฿1,400 a week or ฿3,000 a month.', 'rasb' ) ),
			/* translators: %s: "Por Ror Bor" (never translated). */
			array( __( 'What comes with the bike?', 'rasb' ), sprintf( __( 'Two free helmets, a free phone holder and the standard compulsory insurance (%s). Kids’ helmets and raincoats on request. Fill up with Gasohol 95.', 'rasb' ), rasb_por_ror_bor() ) ),
			array( __( 'Can you deliver the bike?', 'rasb' ), __( 'Yes: free delivery within 2 km of the shop, for repeat customers. Message us on WhatsApp with your address.', 'rasb' ) ),
		);
	}
	foreach ( $blocks as $i => $block ) {
		$blocks[ $i ] = array_map( 'rasb_no_expats', $block );
		if ( preg_match( '/\bhow (?:can|do) i pay\b/i', $block[0] ) ) {
			// One source for the ways to pay: Customize > RASB contact & shop.
			$blocks[ $i ] = array( $block[0], ucfirst( rasb_payment( 'sentence' ) ) . '.' );
		}
	}
	return $blocks;
}

/**
 * Comparison words of a question: lower case, no small words, plurals and
 * places ("What do I need to rent a motorbike in Bangkok?" = "What do I
 * need to rent a motorbike?").
 *
 * @param string $question Question.
 * @return string[]
 */
function rasb_question_words( $question ) {
	$stop  = array( 'a', 'an', 'the', 'in', 'on', 'at', 'to', 'do', 'does', 'i', 'you', 'we', 'my', 'your', 'our', 'for', 'of', 'is', 'are', 'can', 'it', 'be', 'with', 'and', 'or', 'bangkok', 'thailand', 'here', 'there' );
	$words = preg_split( '/[^\p{L}\p{N}]+/u', function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $question ) : strtolower( (string) $question ), -1, PREG_SPLIT_NO_EMPTY );
	$out   = array();
	foreach ( $words as $word ) {
		if ( ! in_array( $word, $stop, true ) ) {
			$out[] = strlen( $word ) > 3 ? preg_replace( '/s$/', '', $word ) : $word;
		}
	}
	return array_values( array_unique( $out ) );
}

/**
 * The first $limit questions of a list, skipping near-duplicates (same
 * words, or all the words of a shorter one, or 80% the same).
 *
 * @param array    $items Items.
 * @param callable $get   Returns the question of an item.
 * @param int      $limit Number wanted.
 * @return array
 */
function rasb_unique_questions( $items, $get, $limit ) {
	$out  = array();
	$seen = array();
	foreach ( $items as $item ) {
		$words = rasb_question_words( call_user_func( $get, $item ) );
		foreach ( $seen as $other ) {
			$common = count( array_intersect( $words, $other ) );
			$small  = min( count( $words ), count( $other ) );
			$all    = count( array_unique( array_merge( $words, $other ) ) );
			if ( ( $small >= 2 && $common === $small ) || ( $all && $common / $all >= 0.8 ) ) {
				continue 2; // Near-duplicate.
			}
		}
		$seen[] = $words;
		$out[]  = $item;
		if ( count( $out ) >= $limit ) {
			break;
		}
	}
	return $out;
}

/**
 * Page header texts from the "Page header" fields, with defaults.
 *
 * @param int   $post_id  Post ID.
 * @param array $defaults title, pill, lead, chips (array).
 * @return array{title:string,pill:string,lead:string,chips:string[]}
 */
function rasb_page_header( $post_id, $defaults = array() ) {
	$defaults = wp_parse_args(
		$defaults,
		array(
			'title' => get_the_title( $post_id ),
			'pill'  => '',
			'lead'  => '',
			'chips' => array(),
		)
	);
	$field    = static function ( $name ) use ( $post_id ) {
		return trim( (string) rasb_field( $name, $post_id ) );
	};
	$chips    = rasb_lines( $field( 'rasb_page_chips' ) );
	return array(
		'title' => '' !== $field( 'rasb_page_title' ) ? $field( 'rasb_page_title' ) : $defaults['title'],
		'pill'  => '' !== $field( 'rasb_page_eyebrow' ) ? $field( 'rasb_page_eyebrow' ) : $defaults['pill'],
		'lead'  => '' !== $field( 'rasb_page_lead' ) ? $field( 'rasb_page_lead' ) : $defaults['lead'],
		'chips' => $chips ? $chips : $defaults['chips'],
	);
}

/**
 * Default H1, pill and lead of the Services, Second-hand and Work with us
 * templates (the "Page header" fields override them). Also used by the
 * Rank Math editor analysis (inc/rank-math-analysis.php).
 *
 * @param string $template Template file.
 * @return array{title?:string,pill?:string,lead?:string} [] for other templates.
 */
function rasb_template_header_defaults( $template ) {
	switch ( $template ) {
		case RASB_SERVICES_TEMPLATE:
			return array(
				'title' => __( 'Our services', 'rasb' ),
				'pill'  => __( 'More than rentals', 'rasb' ),
				'lead'  => __( 'Scooters to big touring bikes, riding lessons, riding test prep and second-hand bikes. All from our shop on Sukhumvit 26.', 'rasb' ),
			);
		case RASB_SECOND_HAND_TEMPLATE:
			return array(
				'title' => __( 'Second-hand motorbikes', 'rasb' ),
				'pill'  => __( 'From our rental fleet', 'rasb' ),
				'lead'  => __( 'Buy a well-kept bike from our rental fleet. Contact us to see what’s available.', 'rasb' ),
			);
		case RASB_JOBS_TEMPLATE:
			return array(
				'title' => __( 'Work with us', 'rasb' ),
				'pill'  => __( 'We’re hiring', 'rasb' ),
				'lead'  => __( 'We’re open to freelance scooter driving instructors in Bangkok. Tell us about yourself and we’ll get back to you.', 'rasb' ),
			);
	}
	return array();
}

/**
 * H1 and intro of the contact page: its "Contact page" fields, else the
 * defaults.
 *
 * @param int $post_id Page ID.
 * @return array{0:string,1:string} [title, intro].
 */
function rasb_contact_header( $post_id ) {
	$title = trim( (string) rasb_field( 'rasb_contact_title', $post_id ) );
	$intro = trim( (string) rasb_field( 'rasb_contact_intro', $post_id ) );
	return array(
		'' !== $title ? $title : __( 'Talk to us before you ride', 'rasb' ),
		'' !== $intro ? $intro : __( 'Book a bike, ask about riding lessons and test prep, or come see the fleet on Sukhumvit 26. WhatsApp is the fastest way to reach us.', 'rasb' ),
	);
}

/**
 * Hero lead of a page, never an old line ("#1 Motorbike rentals…",
 * "since 2013", "From 200THB / day"): the page's own "Hero text" field,
 * else the first clean paragraph that is a real sentence (8+ words, found
 * by the cleaner), else nothing. The paragraph used is never shown twice:
 * it is taken out of the page text; a long one (45+ words) gives its first
 * whole sentences (about 40 words) to the hero and keeps only the rest.
 *
 * @param int    $post_id Post ID (the content must be cleaned already).
 * @param string $field   Value of the "Hero text" field.
 * @param string $content Cleaned content HTML.
 * @return array{0:string,1:string} [lead, content without that text].
 */
function rasb_hero_lead( $post_id, $field, $content ) {
	$field = trim( (string) $field );
	if ( '' !== $field ) {
		return array( $field, $content );
	}
	$first = function_exists( 'rasb_content_result' ) ? rasb_content_result( $post_id )['first'] : null;
	if ( ! $first ) {
		return array( '', $content );
	}
	$lead = $first['text'];
	if ( count( preg_split( '/\s+/u', $lead ) ) > 45 ) {
		$lead = '';
		foreach ( preg_split( '/(?<=[.!?])\s+/u', $first['text'] ) as $sentence ) {
			$next = trim( $lead . ' ' . $sentence );
			if ( '' !== $lead && count( preg_split( '/\s+/u', $next ) ) > 40 ) {
				break;
			}
			$lead = $next;
		}
		if ( count( preg_split( '/\s+/u', $lead ) ) > 40 ) {
			// One very long sentence: the hero shows its start, the text stays.
			return array( implode( ' ', array_slice( preg_split( '/\s+/u', $lead ), 0, 30 ) ) . '…', $content );
		}
	}
	return array( $lead, rasb_html_drop_lead( $content, $first['text'], $lead ) );
}

/**
 * Drops the heading the text starts with (its first words are in a
 * heading, whatever wrappers are around it), so a section title placed
 * above the text is not followed by a second big heading.
 *
 * @param string $html Content HTML.
 * @return string
 */
function rasb_html_drop_first_heading( $html ) {
	if ( ! class_exists( 'DOMDocument' ) || '' === trim( (string) $html ) ) {
		return $html;
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-root">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp    = new DOMXPath( $dom );
	$root  = $xp->query( '//div[@id="rasb-root"]' )->item( 0 );
	$first = $root ? $xp->query( './/text()[normalize-space()]|.//img', $root )->item( 0 ) : null;
	$head  = $first ? rasb_dom_closest( $first, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), $root ) : null;
	if ( ! $head ) {
		return $html;
	}
	$head->parentNode->removeChild( $head );
	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return $out;
}

/**
 * Takes a hero lead out of the page text: finds the paragraph whose text is
 * $text (whatever later filters did to its markup) and removes it, or only
 * its first sentences when the lead is shorter (links and bold words of the
 * rest are kept).
 *
 * @param string $html Content HTML.
 * @param string $text Normalised text of the paragraph.
 * @param string $lead Lead shown in the hero (the whole text or its start).
 * @return string
 */
function rasb_html_drop_lead( $html, $text, $lead ) {
	if ( ! class_exists( 'DOMDocument' ) || '' === trim( (string) $html ) ) {
		return $html;
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-root">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp   = new DOMXPath( $dom );
	$root = $xp->query( '//div[@id="rasb-root"]' )->item( 0 );
	if ( ! $root ) {
		return $html;
	}
	$para = null;
	foreach ( $xp->query( './/p', $root ) as $p ) {
		if ( rasb_norm_text( $p->textContent ) === $text ) {
			$para = $p;
			break;
		}
	}
	if ( ! $para ) {
		return $html;
	}
	if ( rasb_norm_text( $lead ) === $text ) {
		$para->parentNode->removeChild( $para );
	} else {
		// Remove as many characters (spaces not counted) as the lead has.
		$left = mb_strlen( preg_replace( '/\s+/u', '', rasb_norm_text( $lead ) ) );
		foreach ( iterator_to_array( $xp->query( './/text()', $para ) ) as $node ) {
			if ( $left <= 0 ) {
				break;
			}
			$chars = preg_split( '//u', $node->nodeValue, -1, PREG_SPLIT_NO_EMPTY );
			$count = count( $chars );
			$i     = 0;
			while ( $i < $count && $left > 0 ) {
				if ( ! preg_match( '/^[\s\x{00A0}]$/u', $chars[ $i ] ) ) {
					--$left;
				}
				++$i;
			}
			$node->nodeValue = preg_replace( '/^[\s\x{00A0}]+/u', '', implode( '', array_slice( $chars, $i ) ) );
		}
		// Inline elements emptied by this (a link that was in the lead).
		foreach ( iterator_to_array( $xp->query( './/*[not(self::img) and not(self::br)]', $para ) ) as $el ) {
			if ( $el->parentNode && '' === trim( $el->textContent ) && ! $xp->query( './/img', $el )->length ) {
				$el->parentNode->removeChild( $el );
			}
		}
		if ( '' === trim( $para->textContent ) && ! $xp->query( './/img', $para )->length ) {
			$para->parentNode->removeChild( $para );
		}
	}
	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return $out;
}

/**
 * Services: the "Services" field of the front page ("Title | text | link"
 * per line), else the default services. Used by the homepage and the
 * "Our other services" section of standard pages.
 *
 * @return array<int,array{title:string,text:string,link:string}>
 */
function rasb_home_services_list() {
	$field = rasb_home_field( 'rasb_home_services', '' );
	if ( '' !== trim( $field ) ) {
		// Typed lines: the kind and link come from the English title, then
		// title and text go through gettext so TranslatePress translates
		// them on Thai pages (Thai glossary).
		$services = rasb_services( $field );
		foreach ( $services as $i => $service ) {
			$services[ $i ]['title'] = rasb_t( $service['title'] );
			$services[ $i ]['text']  = rasb_t( $service['text'] );
		}
		return $services;
	}
	// Defaults: title and text are separate strings, and the kind is given
	// (not read from the title: on Thai pages the title is already Thai, so
	// the link and the icon would be lost).
	$defaults = array(
		array( 'rental', __( 'Day, week & month rental', 'rasb' ), __( 'Scooters to big scooters. The longer you ride, the less you pay per day.', 'rasb' ) ),
		array( 'touring', __( 'Big touring bikes', 'rasb' ), __( 'Kawasaki Versys 650 and BMW GS 1200 / GSA 1200 for trips across Thailand.', 'rasb' ) ),
		array( 'class', __( 'Riding lessons & test prep', 'rasb' ), __( 'Automatic and manual lessons, bike and helmet provided. We also help you prepare for the practical riding test.', 'rasb' ) ),
		array( 'second-hand', __( 'Second-hand motorbikes', 'rasb' ), __( 'Buy a well-kept bike from our rental fleet.', 'rasb' ) ),
		array( 'delivery', __( 'Delivery', 'rasb' ), __( 'Free delivery within 2 km of the shop, for repeat customers.', 'rasb' ) ),
	);
	$services = array();
	foreach ( $defaults as $service ) {
		$services[] = array(
			'title' => $service[1],
			'text'  => $service[2],
			'link'  => rasb_service_default_link( $service[0] ),
			'kind'  => $service[0],
		);
	}
	return $services;
}


/**
 * Takes the first image out of some HTML (with its figure / paragraph /
 * Elementor image widget when it holds nothing else).
 *
 * @param string $html HTML.
 * @return array{0:string,1:string} [image HTML or '', HTML without it].
 */
function rasb_html_take_first_image( $html ) {
	if ( false === stripos( (string) $html, '<img' ) || ! class_exists( 'DOMDocument' ) ) {
		return array( '', (string) $html );
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-root">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp   = new DOMXPath( $dom );
	$root = $xp->query( '//div[@id="rasb-root"]' )->item( 0 );
	$img  = $root ? $xp->query( './/img', $root )->item( 0 ) : null;
	if ( ! $img ) {
		return array( '', (string) $html );
	}
	$image = $dom->saveHTML( $img );
	$box   = $img;
	while ( $box->parentNode && $box->parentNode !== $root && '' === trim( $box->parentNode->textContent ) && 1 === $box->parentNode->getElementsByTagName( 'img' )->length ) {
		$box = $box->parentNode;
	}
	$box->parentNode->removeChild( $box );
	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return array( $image, $out );
}

/**
 * Before a tool saves a page with wp_update_post(): a page template that no
 * longer exists (an old Elementor / Ireca template) makes WordPress refuse
 * the save ("Invalid page template"). Such a template is set to "default"
 * (the theme's standard page design); the old value is returned so the
 * tool can put it back on Undo. '' when nothing was changed.
 *
 * @param int $post_id Post ID.
 * @return string The old template, or ''.
 */
function rasb_reset_bad_page_template( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return '';
	}
	$template = (string) get_post_meta( $post->ID, '_wp_page_template', true );
	if ( '' === $template || 'default' === $template ) {
		return '';
	}
	$templates = wp_get_theme()->get_page_templates( $post, $post->post_type );
	if ( isset( $templates[ $template ] ) ) {
		return '';
	}
	update_post_meta( $post->ID, '_wp_page_template', 'default' );
	clean_post_cache( $post->ID );
	return $template;
}
