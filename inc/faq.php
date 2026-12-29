<?php
/**
 * FAQ: reads the questions and answers of the FAQ page's own text and
 * groups them by topic (templates/template-faq.php, contact page).
 *
 * A question is an accordion / toggle title (with Elementor off: a link
 * without an address), or a heading that ends with "?" or starts with a
 * question word. Its answer is everything after it until the next question.
 * What is left is split: the text above the questions (intro, shown above
 * the groups) and the text after them (outro, shown below).
 *
 * No FAQ schema is printed: Rank Math handles SEO.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Slug of the FAQ page (URL kept). */
const RASB_FAQ_SLUG = 'questions-and-answers'; // RASB: FAQ.

/**
 * FAQ topics, in page order: key => label. "other" only shows when used.
 *
 * @return array<string,string>
 */
function rasb_faq_topics() {
	return array(
		'before'  => __( 'Before you rent', 'rasb' ),
		'payment' => __( 'Payment & deposit', 'rasb' ),
		'safety'  => __( 'Safety & insurance', 'rasb' ),
		'riding'  => __( 'Riding & fuel', 'rasb' ),
		'pickup'  => __( 'Pick-up & contact', 'rasb' ),
		'other'   => __( 'Other', 'rasb' ),
	);
}

/**
 * Topic of a question, by keywords (checked in this order).
 *
 * @param string $question Question.
 * @return string Topic key.
 */
function rasb_faq_topic( $question ) {
	$q     = strtolower( rasb_norm_text( $question ) );
	$rules = array(
		'payment' => '/\b(?:pay|paid|payment|deposit|extend|extension|price|prices|cost|costs|cash|transfer|refund)\b/',
		'safety'  => '/\b(?:helmets?|safe|safety|insurance|insured|licen[cs]es?|accident|police)\b/',
		'riding'  => '/\b(?:fuel|gasohol|petrol|gas|outside|allowed|take the|province|provinces|distance|ride to|drive to)\b/',
		'pickup'  => '/\b(?:pick ?up|collect|hotel|deliver|delivery|contact|address|shop|open|opening|hours|location|find you)\b/',
		'before'  => '/\b(?:need|rent|rental|minimum|who can|how many|for me|age|old|documents?|passport|book|reserve|people)\b/',
	);
	foreach ( $rules as $topic => $regex ) {
		if ( preg_match( $regex, $q ) ) {
			return $topic;
		}
	}
	return 'other';
}

/**
 * Does this heading text read as a question?
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_faq_is_question( $text ) {
	$text = rasb_norm_text( $text );
	if ( '' === $text || strlen( $text ) > 200 ) {
		return false;
	}
	return '?' === substr( $text, -1 )
		|| (bool) preg_match( '/^(?:what|when|where|who|whom|whose|why|how|can|could|do|does|did|is|are|was|were|will|would|should|shall|which|may|might|have|has|it[\'’]s possible)\b/i', $text );
}

/**
 * Splits cleaned FAQ HTML into intro + questions.
 *
 * @param string $html Cleaned HTML (inc/content-cleaner.php).
 * @return array{intro:string,outro:string,items:array<int,array{q:string,a:string,topic:string}>}
 */
function rasb_faq_parse( $html ) {
	$out = array(
		'intro' => '',
		'outro' => '',
		'items' => array(),
	);
	if ( '' === trim( (string) $html ) || ! class_exists( 'DOMDocument' ) ) {
		$out['intro'] = (string) $html;
		return $out;
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-root">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp   = new DOMXPath( $dom );
	$root = $xp->query( '//div[@id="rasb-root"]' )->item( 0 );
	if ( ! $root ) {
		$out['intro'] = (string) $html;
		return $out;
	}

	// 1. Question nodes, in page order.
	$questions = array();
	foreach ( $xp->query( './/a|.//h2|.//h3|.//h4|.//h5|.//h6|.//p|' . rasb_xpath_classes( array( 'elementor-tab-title', 'elementor-toggle-title' ) ), $root ) as $el ) {
		$text = rasb_norm_text( $el->textContent );
		if ( '' === $text || rasb_word_count( $text ) < 2 ) {
			continue;
		}
		$class = ' ' . $el->getAttribute( 'class' ) . ' ';
		$title = false !== strpos( $class, ' elementor-tab-title ' ) || false !== strpos( $class, ' elementor-toggle-title ' );
		if ( 'a' === $el->nodeName ) {
			$href  = trim( (string) $el->getAttribute( 'href' ) );
			$title = ( '' === $href || '#' === $href ) && strlen( $text ) <= 200; // Accordion title, Elementor off.
			if ( $title && rasb_dom_closest_class( $el, array( 'elementor-tab-title', 'elementor-toggle-title' ), $root ) ) {
				continue; // The title div is taken instead.
			}
		} elseif ( 'p' === $el->nodeName ) {
			$title = rasb_dom_is_bold_only( $el ) && rasb_faq_is_question( $text ); // "<p><strong>Question?</strong></p>".
		} elseif ( ! $title ) {
			$title = rasb_faq_is_question( $text ); // Heading.
		}
		if ( $title ) {
			$questions[] = $el;
		}
	}
	$is_question = static function ( $node ) use ( $questions ) {
		foreach ( $questions as $q ) {
			if ( $q === $node || ( $node instanceof DOMElement && rasb_dom_contains( $node, $q ) ) ) {
				return true;
			}
		}
		return false;
	};

	// Marker where the questions start: text before it is the intro (above
	// the groups), text after the questions is the outro (below them).
	$marker = $dom->createElement( 'rasb-faq-marker' );
	if ( $questions ) {
		$start = rasb_dom_heading_block( $questions[0], $root );
		$start->parentNode->insertBefore( $marker, $start );
	}

	// 2. Each question takes the siblings after it, until the next question.
	foreach ( $questions as $q ) {
		if ( ! rasb_dom_attached( $q, $root ) ) {
			continue;
		}
		$block  = rasb_dom_heading_block( $q, $root );
		$answer = '';
		$take   = array();
		for ( $n = $block->nextSibling; $n; $n = $n->nextSibling ) {
			// Stop at the next question, and at an image (Elementor off: the
			// text after the accordion starts with its image).
			if ( $is_question( $n ) || ( $n instanceof DOMElement && ( 'img' === $n->nodeName || rasb_dom_has_media( $xp, $n ) ) ) ) {
				break;
			}
			$take[] = $n;
		}
		foreach ( $take as $n ) {
			if ( $n instanceof DOMText ) {
				$text    = rasb_norm_text( $n->textContent );
				$answer .= '' !== $text ? '<p>' . esc_html( $text ) . '</p>' : '';
			} elseif ( $n instanceof DOMElement && rasb_dom_has_class( $n, array( 'elementor-tab-content', 'elementor-toggle-content' ) ) ) {
				foreach ( $n->childNodes as $c ) {
					$answer .= $dom->saveHTML( $c );
				}
			} else {
				$answer .= $dom->saveHTML( $n );
			}
			$n->parentNode->removeChild( $n );
		}
		$question           = trim( rasb_norm_text( $q->textContent ) );
		$out['items'][]     = array(
			'q'     => $question,
			'a'     => trim( $answer ),
			'topic' => rasb_faq_topic( $question ),
		);
		$block->parentNode->removeChild( $block );
	}

	// 3. The rest is the intro. RASB (rule 2): a lone "FAQ" heading stays
	// (MRB removed it).
	if ( ! $marker->parentNode ) {
		rasb_dom_remove_empty( $xp, $root );
		foreach ( $root->childNodes as $c ) {
			$out['intro'] .= $dom->saveHTML( $c );
		}
		$out['intro'] = trim( $out['intro'] );
		return $out;
	}
	// Split at the marker: one copy keeps what comes before it, the other
	// what comes after (the ancestors of the marker stay in both).
	foreach ( array( 'intro' => 'following', 'outro' => 'preceding' ) as $part => $axis ) {
		$copy = $root->cloneNode( true );
		$body = $dom->getElementsByTagName( 'body' )->item( 0 );
		$body->appendChild( $copy );
		$mark = $xp->query( './/rasb-faq-marker', $copy )->item( 0 );
		foreach ( iterator_to_array( $xp->query( $axis . '::node()', $mark ) ) as $n ) {
			if ( $n->parentNode && rasb_dom_contains( $copy, $n ) ) {
				$n->parentNode->removeChild( $n );
			}
		}
		$mark->parentNode->removeChild( $mark );
		rasb_dom_remove_empty( $xp, $copy );
		foreach ( $copy->childNodes as $c ) {
			$out[ $part ] .= $dom->saveHTML( $c );
		}
		$out[ $part ] = trim( $out[ $part ] );
		$body->removeChild( $copy );
	}
	return $out;
}

/**
 * Does $parent contain $node?
 *
 * @param DOMNode $parent Parent.
 * @param DOMNode $node   Node.
 * @return bool
 */
function rasb_dom_contains( $parent, $node ) {
	for ( $n = $node->parentNode; $n; $n = $n->parentNode ) {
		if ( $n === $parent ) {
			return true;
		}
	}
	return false;
}

/**
 * Has the element one of the classes?
 *
 * @param DOMElement $el      Element.
 * @param string[]   $classes Classes.
 * @return bool
 */
function rasb_dom_has_class( $el, $classes ) {
	return (bool) array_intersect( $classes, preg_split( '/\s+/', (string) $el->getAttribute( 'class' ) ) );
}

/**
 * Items grouped by topic, in topic order (empty topics left out).
 *
 * @param array $items Items of rasb_faq_parse().
 * @return array<string,array> Topic key => items.
 */
function rasb_faq_group( $items ) {
	$groups = array_fill_keys( array_keys( rasb_faq_topics() ), array() );
	foreach ( $items as $item ) {
		$groups[ $item['topic'] ][] = $item;
	}
	return array_filter( $groups );
}

/**
 * The FAQ page: the page with the FAQ template, else the slug
 * rent-motorbike-in-bangkok.
 *
 * @return WP_Post|null
 */
function rasb_faq_page() {
	static $page = false;
	if ( false !== $page ) {
		return $page;
	}
	$pages = get_pages(
		array(
			'meta_key'   => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => RASB_FAQ_TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery
			'number'     => 1,
		)
	);
	$page = $pages ? $pages[0] : get_page_by_path( RASB_FAQ_SLUG );
	return $page ?: null;
}

/**
 * Questions of the FAQ page (cleaned and parsed), for other pages such as
 * the contact page. Cached for 12 hours, per page version.
 *
 * @return array<int,array{q:string,a:string,topic:string}>
 */
function rasb_faq_page_items() {
	$page = rasb_faq_page();
	if ( ! $page ) {
		return array();
	}
	$key   = 'rasb_faq_' . $page->ID . '_' . md5( $page->post_modified . RASB_FAQ_SLUG . 'v3' );
	$items = get_transient( $key );
	if ( false === $items ) {
		$clean = rasb_clean_content( wpautop( $page->post_content ), array( 'titles' => array( get_the_title( $page ) ), 'rental_prices_only' => true ) );
		$items = rasb_faq_parse( $clean['html'] )['items'];
		set_transient( $key, $items, 12 * HOUR_IN_SECONDS );
	}
	return rasb_faq_add_new_answers( $items, (int) $page->ID ); // MRB answer first (0.7.4).
}

// FAQ answers (step 6, client 24 Nov 2026; tool: inc/faq-answers.php): MRB's
// answer first, the old answer right after it, in the same answer block.

/** Page field: the MRB answers shown first (page question key => answer). */
define( 'RASB_FAQ_NEW_META', '_rasb_faq_new_answers' );
/** Page field: its value before the last Apply (Undo). */
define( 'RASB_FAQ_NEW_BACKUP', '_rasb_faq_new_answers_old' );

/**
 * The MRB answers saved for the FAQ page (page question key => answer).
 *
 * @param int $page_id Page ID (default: the FAQ page).
 * @return array<string,string>
 */
function rasb_faq_new_answers_saved( $page_id = 0 ) {
	if ( ! $page_id ) {
		$page    = function_exists( 'rasb_faq_page' ) ? rasb_faq_page() : null;
		$page_id = $page ? (int) $page->ID : 0;
	}
	$saved = $page_id ? get_post_meta( $page_id, RASB_FAQ_NEW_META, true ) : array();
	return is_array( $saved ) ? $saved : array();
}

/**
 * Parsed FAQ items with MRB's answer first in each answer block (old
 * answer right after it, unchanged).
 *
 * @param array $items   Items of rasb_faq_parse().
 * @param int   $page_id FAQ page ID.
 * @return array
 */
function rasb_faq_add_new_answers( $items, $page_id = 0 ) {
	// 0.7.5: each old paragraph once per answer (an Elementor-only copy of
	// the same text, other quotes or spaces, was printed twice).
	foreach ( $items as $i => $item ) {
		$items[ $i ]['a'] = rasb_faq_dedupe_answer( (string) $item['a'] );
	}
	$saved = rasb_faq_new_answers_saved( $page_id );
	if ( ! $saved ) {
		return $items;
	}
	foreach ( $items as $i => $item ) {
		$key = rasb_text_key( $item['q'] );
		if ( isset( $saved[ $key ] ) && '' !== trim( (string) $saved[ $key ] ) ) {
			$items[ $i ]['a'] = '<p class="faq-answer__now">' . esc_html( rasb_faq_hours_fix( (string) $saved[ $key ] ) ) . '</p>' . "\n" . $item['a'];
		}
	}
	return $items;
}

/**
 * Normalised text of a block, to find the same paragraph twice: lower
 * case, curly = straight quotes, letters and digits only.
 *
 * @param string $text Text.
 * @return string
 */
function rasb_faq_block_key( $text ) {
	$text = str_replace( array( "\u{2019}", "\u{2018}", "\u{201C}", "\u{201D}" ), array( "'", "'", '"', '"' ), html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) );
	return (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', mb_strtolower( $text, 'UTF-8' ) );
}

/**
 * An answer with each block (paragraph, list, div…) once: a block whose
 * text is already in an earlier block of the same answer is left out.
 *
 * @param string $html Answer HTML.
 * @return string
 */
function rasb_faq_dedupe_answer( $html ) {
	if ( '' === trim( $html ) || ! class_exists( 'DOMDocument' ) || substr_count( strtolower( $html ), '<p' ) + substr_count( strtolower( $html ), '<div' ) + substr_count( strtolower( $html ), '<ul' ) < 2 ) {
		return $html;
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-faq-a">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$root = ( new DOMXPath( $dom ) )->query( '//div[@id="rasb-faq-a"]' )->item( 0 );
	if ( ! $root ) {
		return $html;
	}
	$seen    = '';
	$dropped = false;
	foreach ( iterator_to_array( $root->childNodes ) as $node ) {
		$key = rasb_faq_block_key( $node->textContent );
		if ( strlen( $key ) >= 30 && false !== strpos( $seen, $key ) ) {
			$root->removeChild( $node );
			$dropped = true;
			continue;
		}
		$seen .= '|' . $key;
	}
	if ( ! $dropped ) {
		return $html;
	}
	$out = '';
	foreach ( $root->childNodes as $node ) {
		$out .= $dom->saveHTML( $node );
	}
	return $out;
}

/**
 * Today's opening days in a saved MRB answer (0.9.14, client 27 Nov 2026:
 * Monday–Saturday, Sunday closed). The answers were copied into the page
 * field by "FAQ answers" (Apply) with "Open daily …": shown corrected.
 *
 * @param string $text Saved answer.
 * @return string
 */
function rasb_faq_hours_fix( $text ) {
	return (string) preg_replace( '/\bOpen daily (\d{1,2}[:.]\d{2}\s*[–-]\s*\d{1,2}[:.]\d{2})\./u', 'Open Mon–Sat $1, closed on Sunday.', $text );
}

