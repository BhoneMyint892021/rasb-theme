<?php
/**
 * Internal links in the page text (every page and post, after the
 * cleaner, inc/content-cleaner.php).
 *
 * 1. Old links are fixed first:
 *    - a link to /product/… or /vehicle/… (old WooCommerce / rental plugin
 *      URLs) or to a bike we don't rent (an old bike page, see
 *      rasb_is_old_bike_page()) is removed, its words are kept;
 *    - a link to a duplicate of a bike page ("Honda ADV 350" at
 *      /honda-adv-350/ when the bike page is /honda-adv-350cc/) points to
 *      the bike page.
 * 2. Keywords get a link (rasb_internal_link_map(), filter
 *    "rasb_internal_links"): automatic scooters, city bikes, big (touring)
 *    bikes, touring bikes, driving classes, second-hand motorbikes, FAQ,
 *    contact us, and each bike name → its page. Only the first mention of
 *    each target, at most 8 links a page, never inside a heading, a link, a
 *    button, an FAQ question or answer (accordions, <details>, the FAQ
 *    page: TranslatePress would split the sentence around the link), never
 *    to the page itself or to a page the
 *    text already links to. The hero is not part of the text.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** At most this many keyword links are added to a page. */
define( 'RASB_MAX_AUTO_LINKS', 8 );

// RASB: off until the link map uses RASB slugs (the project rules, step 5).
// add_filter( 'the_content', 'rasb_internal_links_filter', 25 );
/**
 * the_content filter: links in the text of the page being viewed.
 *
 * @param string $content HTML.
 * @return string
 */
function rasb_internal_links_filter( $content ) {
	$post_id = get_the_ID();
	if ( is_admin() || is_feed() || ! $post_id || ! is_singular() || (int) get_queried_object_id() !== (int) $post_id || is_front_page() ) {
		return $content;
	}
	if ( RASB_FAQ_TEMPLATE === get_page_template_slug( $post_id ) ) {
		return $content; // FAQ answers: no added links (TranslatePress would split the sentence).
	}
	if ( function_exists( 'rasb_is_raw_view' ) && rasb_is_raw_view() ) {
		return $content;
	}
	return rasb_internal_links( $content, (string) get_permalink( $post_id ) );
}

/**
 * Keyword → URL. Pages found by slug; a missing page is left out.
 *
 * @return array<string,string> Lower-case phrase => URL.
 */
function rasb_internal_link_map() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$pages = array(
		'automatic-scooters'                 => array( 'automatic scooters', 'automatic scooter', 'scooter rentals', 'scooter rental' ),
		'city-bikes'                         => array( 'manual motorbikes', 'manual motorbike', 'manual bikes', 'city bikes', 'city bike' ), // Not "manual bike": lesson texts say "an automatic or a manual bike".
		// The one touring / big bike page (touring-bikes redirects to it).
		'bangkok-big-bike-rentals'           => array( 'big touring bikes', 'big touring bike', 'touring bikes', 'touring bike', 'big bikes', 'big bike' ),
		'motorbike-driving-class-in-bangkok' => array( 'driving classes', 'driving class' ),
		'second-hand-motorbikes'             => array( 'second-hand motorbikes', 'second hand motorbikes', 'second-hand motorbike', 'second hand motorbike' ),
		'rent-motorbike-in-bangkok'          => array( 'faq' ),
	);
	$map = array();
	foreach ( $pages as $slug => $phrases ) {
		$url = rasb_page_url( $slug );
		foreach ( '' !== $url ? $phrases : array() as $phrase ) {
			$map[ $phrase ] = $url;
		}
	}
	$contact = rasb_contact_page_url();
	if ( 0 !== strpos( $contact, 'https://wa.me/' ) ) {
		$map['contact us'] = $contact;
	}
	foreach ( rasb_get_bikes() as $bike ) {
		$name = trim( preg_replace( '/\s*\([^)]*\)/', '', (string) $bike['name'] ) ); // "Honda PCX 160 (keyless)" → "Honda PCX 160".
		if ( rasb_word_count( $name ) >= 2 && ! empty( $bike['url'] ) ) {
			$map[ function_exists( 'mb_strtolower' ) ? mb_strtolower( $name ) : strtolower( $name ) ] = $bike['url'];
		}
	}
	/**
	 * Filters the keyword links of the page text.
	 *
	 * @param array<string,string> $map Lower-case phrase => URL.
	 */
	$map = array_filter( (array) apply_filters( 'rasb_internal_links', $map ) );
	// Longest first: "big touring bikes" before "touring bikes".
	uksort(
		$map,
		static function ( $a, $b ) {
			return strlen( $b ) - strlen( $a );
		}
	);
	return $map;
}

/**
 * Comparison form of a URL: no scheme, query, fragment or end slash.
 *
 * @param string $url URL.
 * @return string
 */
function rasb_link_key( $url ) {
	$url = strtok( (string) $url, '?#' );
	return untrailingslashit( preg_replace( '#^https?://(?:www\.)?#i', '', (string) $url ) );
}

/**
 * Bike name key: "Honda PCX 160 (keyless)" = "HONDA PCX 160CC".
 *
 * @param string $name Name or title.
 * @return string
 */
function rasb_bike_name_key( $name ) {
	return rasb_text_key( preg_replace( '/\([^)]*\)/', '', wp_strip_all_tags( (string) $name ) ) );
}

/**
 * The bike page a page duplicates (same bike name, not the bike page).
 *
 * @param WP_Post $post Page.
 * @return array|null Bike (rasb_get_bike()) or null.
 */
function rasb_bike_duplicate_of( $post ) {
	if ( ! $post || 'page' !== $post->post_type || rasb_is_bike_page( $post ) ) {
		return null;
	}
	$key = rasb_bike_name_key( $post->post_title );
	if ( '' === $key ) {
		return null;
	}
	foreach ( rasb_get_bikes() as $bike ) {
		if ( (int) $bike['id'] !== (int) $post->ID && rasb_bike_name_key( $bike['name'] ) === $key ) {
			return $bike;
		}
	}
	return null;
}

/**
 * Old bike page: a page about a bike that is not a bike page of the fleet
 * (template "Bike page"): slug "rent-…-in-bangkok", or a short title with a
 * brand name ("YAMAHA FINO 125CC", "NIU MQI GT"). Pages with another theme
 * template are never old bikes.
 *
 * @param WP_Post $post Page.
 * @return bool
 */
function rasb_is_old_bike_page( $post ) {
	if ( ! $post || 'page' !== $post->post_type || rasb_is_bike_page( $post ) ) {
		return false;
	}
	$template = get_page_template_slug( $post );
	if ( '' !== $template && 0 === strpos( $template, 'templates/' ) ) {
		return false;
	}
	if ( preg_match( '/^rent-[a-z0-9-]+-in-bangkok$/', $post->post_name ) ) {
		return true;
	}
	$title = rasb_norm_text( wp_strip_all_tags( $post->post_title ) );
	return rasb_word_count( $title ) <= 6 && (bool) preg_match( '/\b(?:honda|yamaha|kawasaki|bmw|niu|suzuki|vespa|ktm|ducati|triumph|harley|benelli|gpx|lambretta)\b/iu', $title );
}

/**
 * The page a link on this site points to, or null.
 *
 * @param string $href Link.
 * @return WP_Post|null
 */
function rasb_link_page( $href ) {
	static $cache = array();
	$path = (string) wp_parse_url( $href, PHP_URL_PATH );
	$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	$path = trim( $path, '/' );
	if ( '' !== $home && 0 === strpos( $path, $home ) ) {
		$path = trim( substr( $path, strlen( $home ) ), '/' );
	}
	if ( '' === $path ) {
		return null;
	}
	if ( ! array_key_exists( $path, $cache ) ) {
		$page           = get_page_by_path( $path );
		$cache[ $path ] = ( $page && 'publish' === $page->post_status ) ? $page : null;
	}
	return $cache[ $path ];
}

/**
 * Fixes the old links, then adds the keyword links.
 *
 * @param string $html HTML.
 * @param string $here URL of the page.
 * @return string
 */
function rasb_internal_links( $html, $here ) {
	if ( '' === trim( (string) $html ) || ! class_exists( 'DOMDocument' ) ) {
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
	$host  = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$used  = array( rasb_link_key( $here ) => true );
	$unwrap = static function ( $a ) {
		while ( $a->firstChild ) {
			$a->parentNode->insertBefore( $a->firstChild, $a );
		}
		$a->parentNode->removeChild( $a );
	};

	// 1. Old links.
	foreach ( iterator_to_array( $xp->query( './/a[@href]', $root ) ) as $a ) {
		$href      = trim( $a->getAttribute( 'href' ) );
		$link_host = strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) );
		$ours      = '' === $link_host ? ( 0 === strpos( $href, '/' ) && 0 !== strpos( $href, '//' ) ) : preg_replace( '/^www\./', '', $link_host ) === preg_replace( '/^www\./', '', $host );
		if ( $ours ) {
			$path = (string) wp_parse_url( $href, PHP_URL_PATH );
			$page = rasb_link_page( $href );
			if ( preg_match( '#/(?:products?|vehicles?)/#i', $path ) ) {
				$unwrap( $a );
				continue;
			}
			$bike = $page ? rasb_bike_duplicate_of( $page ) : null;
			if ( $bike ) {
				$a->setAttribute( 'href', esc_url_raw( $bike['url'] ) );
				$href = $bike['url'];
			} elseif ( ( $page && rasb_is_old_bike_page( $page ) ) || ( ! $page && preg_match( '#^/?rent-[a-z0-9-]+-in-bangkok/?$#i', trim( $path ) ) ) ) {
				$unwrap( $a );
				continue;
			}
		}
		$used[ rasb_link_key( $href ) ] = true; // Never add a second link to it.
	}

	// 2. Keyword links.
	$map = rasb_internal_link_map();
	if ( $map ) {
		$quoted = array();
		foreach ( array_keys( $map ) as $phrase ) {
			$quoted[] = str_replace( array( '\ ', ' ' ), '\s+', preg_quote( $phrase, '/' ) );
		}
		$regex = '/(?<![\p{L}\p{N}-])(?:' . implode( '|', $quoted ) . ')(?![\p{L}\p{N}-])/iu';
		$skip  = array( 'a', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'button', 'summary', 'label', 'option', 'textarea', 'script', 'style', 'figcaption', 'select' );
		$added = 0;
		$queue = iterator_to_array( $xp->query( './/text()[normalize-space()]', $root ) );
		while ( $queue && $added < RASB_MAX_AUTO_LINKS ) {
			$node = array_shift( $queue );
			if ( ! $node->parentNode || rasb_dom_closest( $node, $skip, $root ) || rasb_dom_closest_class( $node, array( 'btn', 'button', 'elementor-button', 'wp-block-button', 'see-link', 'faq-q', 'elementor-tab-content', 'elementor-toggle-content', 'elementor-accordion', 'elementor-toggle' ), $root ) || rasb_dom_closest( $node, array( 'details' ), $root ) ) {
				continue;
			}
			if ( ! preg_match_all( $regex, $node->nodeValue, $matches, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			foreach ( $matches[0] as $match ) {
				$phrase = preg_replace( '/\s+/u', ' ', function_exists( 'mb_strtolower' ) ? mb_strtolower( $match[0] ) : strtolower( $match[0] ) );
				$url    = $map[ $phrase ] ?? '';
				if ( '' === $url || isset( $used[ rasb_link_key( $url ) ] ) ) {
					continue;
				}
				// Split the text node: before | link | after (byte offsets).
				$text   = $node->nodeValue;
				$before = substr( $text, 0, $match[1] );
				$after  = substr( $text, $match[1] + strlen( $match[0] ) );
				$a      = $dom->createElement( 'a' );
				$a->setAttribute( 'href', esc_url_raw( $url ) );
				$a->setAttribute( 'class', 'auto-link' );
				$a->appendChild( $dom->createTextNode( $match[0] ) );
				$rest = $dom->createTextNode( $after );
				$node->nodeValue = $before;
				$node->parentNode->insertBefore( $rest, $node->nextSibling );
				$node->parentNode->insertBefore( $a, $rest );
				$used[ rasb_link_key( $url ) ] = true;
				++$added;
				array_unshift( $queue, $rest ); // The rest of this text may hold another keyword.
				break;
			}
		}
	}

	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return $out;
}
