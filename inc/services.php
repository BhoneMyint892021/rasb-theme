<?php
/**
 * Services: one source for the whole site.
 *
 * The "Services" field of the front page ("Title | text | link", one per
 * line, parsed by rasb_services()) feeds the homepage "More than rentals",
 * "Our other services" on standard pages, the footer Services column and
 * the Services page (template "Services"). A line without a link gets the
 * default link of its kind (rasb_service_default_link()); "-" as the link
 * means no link.
 *
 * Default links (pages found by slug, never by ID; no page = no link):
 * - Day, week & month rental → /best-motorbikes-rentals-in-bangkok/
 * - Big touring bikes        → /bangkok-big-bike-rentals/
 * - Riding lessons & test prep (was Driving classes + Riding test prep /
 *   Licence assistance) → /motorbike-driving-class-in-bangkok/
 * - Second-hand motorbikes   → /second-hand-motorbikes/
 * - Delivery                 → the contact form (?interest=rent)
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Kind of a service, from its title.
 *
 * @param string $title Service title.
 * @return string rental|touring|class|licence|second-hand|delivery, or ''.
 */
function rasb_service_kind( $title ) {
	$title = rasb_norm_text( wp_strip_all_tags( (string) $title ) );
	$kinds = array(
		'second-hand' => '/\b(?:second[\s-]*hand|used (?:motor)?bikes?|pre-?owned)\b/iu',
		// Classes before licence: "Riding lessons & test prep" is a class.
		'class'       => '/\b(?:driving|riding) (?:class|lesson|course|school)|\b(?:class|lesson)e?s?\b/iu',
		'licence'     => '/\b(?:licen[cs]e|test prep|riding test)/iu',
		'touring'     => '/\b(?:touring|big bikes?)\b/iu',
		'delivery'    => '/\bdeliver/iu',
		'rental'      => '/\b(?:rent(?:al|ing)?s?|hire)\b/iu',
	);
	foreach ( $kinds as $kind => $pattern ) {
		if ( preg_match( $pattern, $title ) ) {
			return $kind;
		}
	}
	return '';
}

/**
 * URL of a published page found by slug, or ''.
 *
 * @param string $slug Slug.
 * @return string
 */
function rasb_page_url( $slug ) {
	$page = rasb_page_by_slug( $slug );
	return $page ? (string) get_permalink( $page ) : '';
}

/**
 * URL of the contact page form with one "I'm interested in" box ticked
 * (…/rent-a-motorcycle-now/?interest=licence#contact-form).
 *
 * @param string $interest A key of rasb_contact_interests().
 * @return string '' when there is no contact page.
 */
function rasb_contact_form_url( $interest = '' ) {
	$url = rasb_page_url( RASB_CONTACT_SLUG );
	if ( '' === $url ) {
		$url = rasb_contact_page_url();
		if ( 0 === strpos( $url, 'https://wa.me/' ) ) {
			return '';
		}
	}
	if ( '' !== $interest ) {
		$url = add_query_arg( 'interest', $interest, $url );
	}
	return $url . '#contact-form';
}

/**
 * Default link of a kind of service.
 *
 * @param string $kind Kind (rasb_service_kind()).
 * @return string '' when the page does not exist.
 */
function rasb_service_default_link( $kind ) {
	switch ( $kind ) {
		case 'rental':
			$url = rasb_page_url( 'motorcycle-rental-in-bangkok' );
			break;
		case 'touring':
			$url = rasb_page_url( 'bangkok-big-bike-rental' );
			break;
		case 'class':
			$url = rasb_page_url( RASB_LESSON_SLUG );
			break;
		case 'licence': // "Riding test prep": the driving class page.
			$url = rasb_page_url( RASB_LESSON_SLUG );
			break;
		case 'second-hand':
			$url = rasb_page_url( 'secondhand-motorcycles' );
			break;
		case 'delivery':
			$url = rasb_contact_form_url( 'rent' );
			break;
		default:
			$url = '';
	}
	/**
	 * Filters the default link of a service.
	 *
	 * @param string $url  Link ('' = none).
	 * @param string $kind Kind of service.
	 */
	return (string) apply_filters( 'rasb_service_link', $url, $kind );
}

/**
 * Icon of a service card.
 *
 * @param string $kind Kind.
 * @param int    $i    Position (fallback).
 * @return string Icon name for rasb_icon().
 */
function rasb_service_icon( $kind, $i = 0 ) {
	$icons = array(
		'rental'      => 'calendar',
		'touring'     => 'bike',
		'class'       => 'road',
		'licence'     => 'card',
		'second-hand' => 'tag',
		'delivery'    => 'truck',
	);
	return $icons[ $kind ] ?? array_values( $icons )[ $i % count( $icons ) ];
}

/**
 * "from ฿300 / day" for rentals (lowest scooter day price) and touring
 * bikes (lowest touring day price), from the bike data. '' otherwise.
 *
 * @param string $kind Kind.
 * @return string
 */
function rasb_service_from( $kind ) {
	// Riding lessons: the 1-hour automatic lesson (Customizer "Riding lessons").
	if ( 'class' === $kind && function_exists( 'rasb_lesson_price' ) ) {
		$hour = rasb_lesson_price( 'auto', '1h' );
		/* translators: %s: price. */
		return $hour ? sprintf( __( 'from %s / hour', 'rasb' ), rasb_price( $hour ) ) : '';
	}
	$classes = array(
		'rental'  => 'scooter',
		'touring' => 'touring',
	);
	if ( ! isset( $classes[ $kind ] ) ) {
		return '';
	}
	$from = rasb_bikes_from_price( 'day', $classes[ $kind ] );
	/* translators: %s: price. */
	return $from ? sprintf( __( 'from %s / day', 'rasb' ), rasb_price( $from ) ) : '';
}

/**
 * Old page text: under a heading that names a service ("DRIVING CLASSES",
 * "Licence assistance"), a small "See Driving classes →" link. Once per
 * service, never to the page itself.
 *
 * @param string $html     Cleaned content HTML.
 * @param array  $services Services (rasb_home_services_list()).
 * @param string $here     URL of the page.
 * @return string
 */
function rasb_service_heading_links( $html, $services, $here ) {
	if ( '' === trim( (string) $html ) || ! class_exists( 'DOMDocument' ) ) {
		return $html;
	}
	$by_kind = array();
	foreach ( $services as $service ) {
		if ( '' !== $service['kind'] && '' !== $service['link'] && ! isset( $by_kind[ $service['kind'] ] )
			&& untrailingslashit( strtok( $service['link'], '?#' ) ) !== untrailingslashit( $here ) ) {
			$by_kind[ $service['kind'] ] = $service;
		}
	}
	if ( ! $by_kind ) {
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
	foreach ( iterator_to_array( $xp->query( './/h2|.//h3|.//h4', $root ) ) as $heading ) {
		$text = rasb_norm_text( $heading->textContent );
		$kind = rasb_word_count( $text ) <= 8 ? rasb_service_kind( $text ) : '';
		if ( '' === $kind || ! isset( $by_kind[ $kind ] ) ) {
			continue;
		}
		$service = $by_kind[ $kind ];
		unset( $by_kind[ $kind ] );
		$p = $dom->createElement( 'p' );
		$p->setAttribute( 'class', 'see-link' );
		$a = $dom->createElement( 'a' );
		$a->setAttribute( 'href', esc_url_raw( $service['link'] ) );
		/* translators: %s: service name. */
		$a->appendChild( $dom->createTextNode( sprintf( __( 'See %s →', 'rasb' ), $service['title'] ) ) );
		$p->appendChild( $a );
		$heading->parentNode->insertBefore( $p, $heading->nextSibling );
	}
	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return $out;
}
