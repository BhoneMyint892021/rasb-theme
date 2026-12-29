<?php
/**
 * Hidden claims (approved exception to rule 2, client 27 Nov 2026): on a
 * page of the map, the EXACT sentences of the list are not shown (only
 * them; every other sentence and word stays, 0.9.23). The headings of the
 * list are hidden, and a heading left with nothing under it too. EN + TH
 * (the Thai page shows the same cleaned text).
 *
 * Undo: remove a row (or the page) from rasb_hidden_claims().
 * Every hidden sentence is logged word for word ($GLOBALS
 * ['rasb_hidden_claims_log']): Tools → RASB tools → Page word check lists
 * them as "Hidden claims (approved)" and counts their words as approved.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Page slug => EXACT sentences and headings to hide (0.9.23, developer from the
 * page's stored text, client 27 Nov 2026). Only these: every other sentence
 * stays, even next to a hidden one. Compared without case, spaces, quotes
 * or punctuation (rasb_claim_key()).
 *
 * @return array<string,array{sentences:string[],headings:string[]}>
 */
function rasb_hidden_claims() {
	return array(); // RASB: no hidden claims (MCRB's list is MCRB-only, the project rules 1).
}

/**
 * Comparison key of a sentence: lower case, letters and digits only.
 *
 * @param string $text Text.
 * @return string
 */
function rasb_claim_key( $text ) {
	$text = html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
	return (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', mb_strtolower( $text, 'UTF-8' ) );
}

/**
 * Keys of the current page's hidden sentences / headings.
 *
 * @param string $kind sentences|headings.
 * @param string $page Page slug ('' = current, rasb_price_page()).
 * @return array<string,string> key => text.
 */
function rasb_hidden_claim_keys( $kind, $page = '' ) {
	$page = '' !== $page ? $page : ( function_exists( 'rasb_price_page' ) ? rasb_price_page() : '' );
	$keys = array();
	foreach ( (array) ( rasb_hidden_claims()[ $page ][ $kind ] ?? array() ) as $text ) {
		$keys[ rasb_claim_key( $text ) ] = $text;
	}
	return $keys;
}

/**
 * Logs a hidden claim (sentence or heading) for the word check.
 *
 * @param string $text  Hidden text.
 * @param string $label Claim.
 */
function rasb_hidden_claims_log( $text, $label ) {
	$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	if ( '' !== $text ) {
		$GLOBALS['rasb_hidden_claims_log'][] = array( $text, $label );
	}
}

/**
 * Hides the claim sentences of the current page (rasb_price_page(), set by
 * the content filter and the word check) in a DOM.
 *
 * @param DOMDocument $dom  Document.
 * @param DOMNode     $root Root.
 */
function rasb_hide_claims( $dom, $root ) {
	$rules    = rasb_hidden_claim_keys( 'sentences' );
	$heads    = rasb_hidden_claim_keys( 'headings' );
	if ( ! $rules && ! $heads ) {
		return;
	}
	$xp       = new DOMXPath( $dom );
	$headings = static function () use ( $xp, $root ) {
		$empty = array();
		foreach ( $xp->query( './/h2|.//h3|.//h4|.//h5|.//h6', $root ) as $h ) {
			$empty[ spl_object_id( $h ) ] = rasb_hidden_claims_heading_empty( $h, $root );
		}
		return $empty;
	};
	$before = $headings();
	// Leaf text blocks (no block inside).
	$blocks = './/p|.//li|.//td|.//th|.//figcaption|.//blockquote|.//dd|.//dt|.//div[not(.//p|.//li|.//div|.//ul|.//ol|.//table|.//h2|.//h3|.//h4|.//h5|.//h6|.//blockquote)]';
	foreach ( iterator_to_array( $xp->query( $blocks, $root ) ) as $block ) {
		if ( ! $block->parentNode || $xp->query( './/p|.//li|.//ul|.//ol|.//table|.//blockquote', $block )->length ) {
			continue;
		}
		rasb_hide_claims_block( $block, $rules );
	}
	// Headings of the list (the CSR heading), then headings left with
	// nothing under them (sub-headings of the CSR section).
	foreach ( iterator_to_array( $xp->query( './/h1|.//h2|.//h3|.//h4|.//h5|.//h6', $root ) ) as $h ) {
		if ( $h->parentNode && isset( $heads[ rasb_claim_key( $h->textContent ) ] ) ) {
			rasb_hidden_claims_log( $h->textContent, 'Heading (CSR section)' );
			$h->parentNode->removeChild( $h );
		}
	}
	foreach ( iterator_to_array( $xp->query( './/h2|.//h3|.//h4|.//h5|.//h6', $root ) ) as $h ) {
		$id = spl_object_id( $h );
		if ( isset( $before[ $id ] ) && ! $before[ $id ] && $h->parentNode && rasb_hidden_claims_heading_empty( $h, $root ) ) {
			rasb_hidden_claims_log( $h->textContent, 'Heading left empty' );
			$h->parentNode->removeChild( $h );
		}
	}
}

/**
 * Removes the claim sentences from one text block (across its inline
 * tags); the block goes when nothing is left.
 *
 * @param DOMElement $block Block.
 * @param array      $rules Claims.
 */
function rasb_hide_claims_block( $block, $rules ) {
	$texts = array();
	$all   = '';
	$walk  = static function ( $node ) use ( &$walk, &$texts, &$all ) {
		foreach ( $node->childNodes as $c ) {
			if ( $c instanceof DOMText ) {
				$texts[] = array( $c, strlen( $all ) );
				$all    .= $c->nodeValue;
			} elseif ( $c instanceof DOMElement ) {
				if ( 'br' === $c->nodeName ) {
					continue;
				}
				$walk( $c );
			}
		}
	};
	$walk( $block );
	if ( '' === trim( $all ) || ! preg_match_all( '/[^.!?]+(?:[.!?]+["”’)]*|$)\s*/u', $all, $m, PREG_OFFSET_CAPTURE ) ) {
		return;
	}
	$cuts = array();
	foreach ( $m[0] as $s ) {
		$sentence = $s[0];
		if ( '' === trim( $sentence ) ) {
			continue;
		}
		if ( isset( $rules[ rasb_claim_key( $sentence ) ] ) ) {
			$cuts[] = array( $s[1], $s[1] + strlen( $sentence ) );
			rasb_hidden_claims_log( $sentence, 'Claim (exact list)' );
		}
	}
	if ( ! $cuts ) {
		return;
	}
	// Cut the ranges out of the text nodes (from the end).
	foreach ( array_reverse( $texts ) as $t ) {
		list( $node, $start ) = $t;
		$value = $node->nodeValue;
		$end   = $start + strlen( $value );
		foreach ( array_reverse( $cuts ) as $cut ) {
			$from = max( $cut[0], $start );
			$to   = min( $cut[1], $end );
			if ( $from < $to ) {
				$value = substr( $value, 0, $from - $start ) . substr( $value, $to - $start );
				$end   = $start + strlen( $value ); // Only this node's later cuts are applied first, so offsets before stay valid.
			}
		}
		$node->nodeValue = $value;
	}
	// Inline tags left empty, then the block when nothing is left.
	$xp = new DOMXPath( $block->ownerDocument );
	foreach ( iterator_to_array( $xp->query( './/*[not(self::img) and not(self::br) and not(.//img)]', $block ) ) as $el ) {
		if ( $el->parentNode && '' === trim( $el->textContent ) ) {
			$el->parentNode->removeChild( $el );
		}
	}
	if ( '' === trim( preg_replace( '/[\s\x{00A0}]+/u', '', $block->textContent ) ) && ! $block->getElementsByTagName( 'img' )->length && $block->parentNode ) {
		$block->parentNode->removeChild( $block );
	}
}

/**
 * Has a heading nothing under it (the next content is another heading of
 * the same or a higher level, or nothing)?
 *
 * @param DOMElement $h    Heading.
 * @param DOMNode    $root Root.
 * @return bool
 */
function rasb_hidden_claims_heading_empty( $h, $root ) {
	$level = (int) substr( $h->nodeName, 1 );
	for ( $n = $h; $n && $n !== $root; $n = $n->parentNode ) {
		for ( $s = $n->nextSibling; $s; $s = $s->nextSibling ) {
			if ( $s instanceof DOMText ) {
				if ( '' !== trim( $s->nodeValue ) ) {
					return false;
				}
				continue;
			}
			if ( ! $s instanceof DOMElement ) {
				continue;
			}
			if ( preg_match( '/^h([1-6])$/', $s->nodeName, $hm ) ) {
				return (int) $hm[1] <= $level;
			}
			$first = ( new DOMXPath( $s->ownerDocument ) )->query( './/h1|.//h2|.//h3|.//h4|.//h5|.//h6', $s )->item( 0 );
			$text  = trim( $s->textContent );
			if ( $first && '' === trim( rasb_hidden_claims_text_before( $s, $first ) ) && ! rasb_hidden_claims_has_media_before( $s, $first ) ) {
				return (int) substr( $first->nodeName, 1 ) <= $level;
			}
			if ( '' !== $text || $s->getElementsByTagName( 'img' )->length || in_array( $s->nodeName, array( 'img', 'iframe', 'table' ), true ) ) {
				return false;
			}
		}
	}
	return true;
}

/**
 * Text of a container before one of its descendants.
 *
 * @param DOMElement $container Container.
 * @param DOMElement $stop      Descendant.
 * @return string
 */
function rasb_hidden_claims_text_before( $container, $stop ) {
	$out  = '';
	$done = false;
	$walk = static function ( $node ) use ( &$walk, &$out, &$done, $stop ) {
		foreach ( $node->childNodes as $c ) {
			if ( $done || $c === $stop ) {
				$done = true;
				return;
			}
			if ( $c instanceof DOMText ) {
				$out .= $c->nodeValue;
			} elseif ( $c instanceof DOMElement ) {
				$walk( $c );
			}
		}
	};
	$walk( $container );
	return $out;
}

/**
 * Is there an image in a container before one of its descendants?
 *
 * @param DOMElement $container Container.
 * @param DOMElement $stop      Descendant.
 * @return bool
 */
function rasb_hidden_claims_has_media_before( $container, $stop ) {
	$found = null;
	$walk  = static function ( $node ) use ( &$walk, &$found, $stop ) {
		foreach ( $node->childNodes as $c ) {
			if ( null !== $found ) {
				return;
			}
			if ( $c === $stop ) {
				$found = false;
				return;
			}
			if ( $c instanceof DOMElement ) {
				if ( 'img' === $c->nodeName ) {
					$found = true;
					return;
				}
				$walk( $c );
			}
		}
	};
	$walk( $container );
	return true === $found;
}
