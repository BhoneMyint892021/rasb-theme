<?php
/**
 * Old page text layouts (0.8.0, client 24 Nov 2026: "launch waits until the
 * old page content is properly designed"). Every word stays (rule 2): the
 * patterns below only re-arrange and style the old text, once for every
 * page and post (EN + TH: TranslatePress translates the same strings).
 * Run at the end of rasb_clean_content() (args 'layouts'), so the page word
 * check measures exactly what visitors see; switch: Customizer → RASB
 * contact & shop → "Old text layouts" (on by default).
 *
 * Patterns (in this order):
 * e. Emojis inside headings go (not words).
 * b. "Specifications" heading left alone (its specs are in the theme's
 *    spec table): it becomes the title of that table (result 'spec_title').
 * f. Contact details as plain text ("working hours … Address … Phone &
 *    Email …") → an info card with icons.
 * a. Old Elementor price tables (Daily / Weekly / Monthly, each with the
 *    same bike facts and a "Book now" link; figures hidden) → ONE "Rental
 *    options" card: 3 columns, facts as small chips, the old "Book now"
 *    links small, ONE Book on WhatsApp button.
 * d. A whole sentence as a big heading ("Reserve your Honda ADV 350
 *    today! …") → a call-to-action box (same text, normal size + Book
 *    button); other long sentence headings → a bold lead paragraph.
 * b. "Key features" / "Who is it for" → their own blocks (list with icons)
 *    under their heading (the cleaner no longer moves their items into the
 *    spec table: rasb_dom_extract_specs()).
 * c. Headings with nothing under them ("#1 Motorcycle rental in Bangkok
 *    since 2013", "Our Motorcycles", the bike name) → ONE small intro block:
 *    small label + heading + the one line after it. A heading may never
 *    stand alone (page word check: "Empty headings", must be 0).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Are the layouts on (Customizer switch, on by default)?
 *
 * @return bool
 */
function rasb_layouts_on() {
	return (bool) get_theme_mod( 'rasb_old_layouts', true );
}

add_action( 'customize_register', 'rasb_layouts_customize', 30 );
/**
 * Customizer switch (in the RASB contact & shop section when it exists).
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function rasb_layouts_customize( $wp_customize ) {
	$section = $wp_customize->get_section( 'rasb_contact' ) ? 'rasb_contact' : 'title_tagline';
	$wp_customize->add_setting(
		'rasb_old_layouts',
		array(
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'rasb_old_layouts',
		array(
			'type'        => 'checkbox',
			'section'     => $section,
			'label'       => __( 'Old text layouts (cards, intro blocks, rental options)', 'rasb' ),
			'description' => __( 'Re-arranges and styles the old page text; every word stays. Untick to compare with the plain old text.', 'rasb' ),
		)
	);
}

/**
 * Heading element?
 *
 * @param DOMNode $n Node.
 * @return bool
 */
function rasb_lay_is_heading( $n ) {
	return $n instanceof DOMElement && in_array( $n->nodeName, array( 'h2', 'h3', 'h4', 'h5', 'h6' ), true );
}

/**
 * Plain text of a node.
 *
 * @param DOMNode $n Node.
 * @return string
 */
function rasb_lay_text( $n ) {
	return rasb_norm_text( (string) $n->textContent );
}

/**
 * The page text as a flat list of blocks in reading order: headings and
 * content blocks (paragraphs, lists, tables, figures, images, links,
 * loose text). Wrappers (div, section, span…) are walked through.
 *
 * @param DOMNode $root Root.
 * @return DOMNode[]
 */
function rasb_lay_items( $root ) {
	$items  = array();
	$blocks = array( 'p', 'ul', 'ol', 'dl', 'table', 'blockquote', 'figure', 'img', 'iframe', 'video', 'details', 'pre', 'a', 'form', 'hr' );
	$walk   = static function ( $node ) use ( &$walk, &$items, $blocks ) {
		foreach ( iterator_to_array( $node->childNodes ) as $child ) {
			if ( $child instanceof DOMText ) {
				if ( '' !== rasb_norm_text( $child->nodeValue ) ) {
					$items[] = $child;
				}
				continue;
			}
			if ( ! $child instanceof DOMElement ) {
				continue;
			}
			if ( rasb_lay_is_heading( $child ) || in_array( $child->nodeName, $blocks, true ) ) {
				if ( 'hr' !== $child->nodeName && ( '' !== rasb_lay_text( $child ) || in_array( $child->nodeName, array( 'img', 'figure', 'iframe', 'video', 'table' ), true ) || $child->getElementsByTagName( 'img' )->length ) ) {
					$items[] = $child;
				}
				continue;
			}
			if ( $child->hasAttribute( 'class' ) && preg_match( '/\b(?:prose-gallery|old-extras__gallery|rental-options|old-card|old-cta|old-intro|old-stats|old-cards|old-buttons|cmp-wrap|old-reviews|old-figs|old-models)\b/', $child->getAttribute( 'class' ) ) ) {
				$items[] = $child; // A block built here or a gallery: one item.
				continue;
			}
			$walk( $child );
		}
	};
	$walk( $root );
	return $items;
}

/**
 * HTML fragment → nodes of $dom.
 *
 * @param DOMDocument $dom  Document.
 * @param string      $html HTML.
 * @return DOMDocumentFragment
 */
function rasb_lay_fragment( $dom, $html ) {
	$tmp      = new DOMDocument();
	$internal = libxml_use_internal_errors( true );
	$tmp->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="f">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$frag = $dom->createDocumentFragment();
	$box  = $tmp->getElementById( 'f' );
	if ( $box ) {
		foreach ( iterator_to_array( $box->childNodes ) as $child ) {
			$frag->appendChild( $dom->importNode( $child, true ) );
		}
	}
	return $frag;
}

/**
 * A new element holding the children of $from (moved, not copied).
 *
 * @param DOMDocument $dom   Document.
 * @param string      $tag   Tag.
 * @param string      $class Class.
 * @param DOMNode     $from  Node whose content moves in.
 * @return DOMElement
 */
function rasb_lay_wrap_children( $dom, $tag, $class, $from ) {
	$el = $dom->createElement( $tag );
	if ( '' !== $class ) {
		$el->setAttribute( 'class', $class );
	}
	if ( $from instanceof DOMText ) {
		$el->appendChild( $dom->createTextNode( $from->nodeValue ) );
		return $el;
	}
	while ( $from->firstChild ) {
		$el->appendChild( $from->firstChild );
	}
	return $el;
}

/**
 * Removes a node and the wrappers it leaves empty.
 *
 * @param DOMNode $node Node.
 * @param DOMNode $root Root (never removed).
 */
function rasb_lay_remove( $node, $root ) {
	$parent = $node->parentNode;
	if ( $parent ) {
		$parent->removeChild( $node );
	}
	while ( $parent && $parent !== $root && $parent instanceof DOMElement && '' === trim( $parent->textContent ) && ! $parent->getElementsByTagName( 'img' )->length && $parent->parentNode ) {
		$up = $parent->parentNode;
		$up->removeChild( $parent );
		$parent = $up;
	}
}

/**
 * The WhatsApp booking button.
 *
 * @param array  $args     Clean args ('book_url', 'book_name').
 * @param string $location data-rasb-location (tracking).
 * @return string HTML.
 */
function rasb_lay_book_button( $args, $location ) {
	$url = ! empty( $args['book_url'] ) ? $args['book_url'] : ( function_exists( 'rasb_whatsapp_url' ) ? rasb_whatsapp_url( rasb_bike_whatsapp_message() ) : '#' );
	return '<a class="btn btn--wa" data-rasb-location="' . esc_attr( $location ) . '" href="' . esc_attr( $url ) . '" target="_blank" rel="noopener">' . ( function_exists( 'rasb_icon' ) ? rasb_icon( 'whatsapp' ) : '' ) . ' ' . esc_html__( 'Book on WhatsApp', 'rasb' ) . '</a>';
}

/**
 * Applies the layouts to the cleaned page text.
 *
 * @param DOMDocument $dom    Document.
 * @param DOMXPath    $xp     XPath.
 * @param DOMNode     $root   Root.
 * @param array       $args   Clean args.
 * @param array       $result Clean result (spec_title, layouts log).
 */
function rasb_layouts( $dom, $xp, $root, $args, &$result ) {
	// 0.9.1: a layout error never kills the page. The text is copied first;
	// on any error the copy comes back (the page shows its cleaned text
	// without layouts) and the error is logged once per page and day.
	$copy = $root->cloneNode( true );
	try {
		rasb_layouts_run( $dom, $xp, $root, $args, $result );
	} catch ( Throwable $e ) {
		while ( $root->firstChild ) {
			$root->removeChild( $root->firstChild );
		}
		while ( $copy->firstChild ) {
			$root->appendChild( $copy->firstChild );
		}
		$result['layouts']      = array();
		$result['layout_error'] = $e->getMessage();
		$key = 'rasb_lay_err_' . md5( ( function_exists( 'get_the_ID' ) ? get_the_ID() : '' ) . $e->getMessage() );
		if ( ! function_exists( 'get_transient' ) || ! get_transient( $key ) ) {
			error_log( 'RASB layouts skipped on post ' . ( function_exists( 'get_the_ID' ) ? get_the_ID() : '?' ) . ': ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			if ( function_exists( 'set_transient' ) ) {
				set_transient( $key, 1, DAY_IN_SECONDS );
			}
		}
	}
}

/**
 * Inserts $new before $ref in $ref's parent (0.9.1). $new already being
 * $ref, or an empty fragment, is nothing to do. A $ref without a parent, or
 * a $new that holds $ref, throws a clear error: rasb_layouts() then puts the
 * whole text back (a silent skip could lose the words moved afterwards).
 *
 * @param DOMNode $new New node or fragment.
 * @param DOMNode $ref Reference node.
 * @return bool Inserted.
 * @throws RuntimeException Impossible insert.
 */
function rasb_lay_before( $new, $ref ) {
	if ( $new === $ref || ( $new instanceof DOMDocumentFragment && ! $new->firstChild ) ) {
		return false;
	}
	if ( ! $new || ! $ref || ! $ref->parentNode ) {
		throw new RuntimeException( 'layout insert: reference node has no parent' );
	}
	for ( $n = $ref; $n; $n = $n->parentNode ) {
		if ( $n === $new ) {
			throw new RuntimeException( 'layout insert: new node holds the reference node' );
		}
	}
	$ref->parentNode->insertBefore( $new, $ref );
	return true;
}

/**
 * The layout passes, in order (called by rasb_layouts()).
 *
 * @param DOMDocument $dom    Document.
 * @param DOMXPath    $xp     XPath.
 * @param DOMNode     $root   Root.
 * @param array       $args   Clean args.
 * @param array       $result Clean result.
 */
function rasb_layouts_run( $dom, $xp, $root, $args, &$result ) {
	$result['layouts'] = array();
	rasb_lay_list_flow( $dom, $root ); // 0.9.9: before any theme list is built.
	if ( function_exists( 'rasb_dom_fix_lazy_images' ) ) {
		rasb_dom_fix_lazy_images( $root ); // 0.9.11: also Elementor-only texts (rasb_layouts_html()).
	}
	rasb_lay_drop_missing_images( $root ); // 0.9.13: no broken images (file missing in uploads).
	// 0.8.5: the comparison table instead of its two old screenshots (inc/comparison.php).
	if ( function_exists( 'rasb_comparison_place' ) ) {
		$cmp = rasb_comparison_place( $dom, $xp, $root );
		if ( $cmp ) {
			$result['comparison_words'] = $cmp;
			$result['layouts'][]        = 'comparison_table';
		}
	}
	rasb_lay_builder_labels( $dom, $root, $result );
	rasb_lay_emojis( $xp, $root, $result );
	if ( ! empty( $args['specs'] ) ) {
		rasb_lay_spec_title( $root, $result );
	}
	rasb_lay_split_phone_email( $dom, $root ); // 0.9.13: "+66…contact@…" glued → 2 links.
	rasb_lay_contact_card( $dom, $root, $result );
	rasb_lay_counters( $dom, $root, $result );
	rasb_lay_rental_options( $dom, $root, $args, $result );
	rasb_lay_cite_reviews( $dom, $root, $result ); // 0.9.10: <cite>Name</cite> + text reviews first.
	rasb_lay_review_paragraphs( $dom, $root, $result );
	rasb_lay_figure_grids( $dom, $root, $result );
	rasb_lay_card_grids( $dom, $root, $result );
	rasb_lay_model_cards( $dom, $root, $result );
	rasb_lay_sentence_headings( $dom, $root, $args, $result );
	rasb_lay_feature_blocks( $dom, $root, $result );
	rasb_lay_intro_runs( $dom, $root, $result );
	rasb_lay_lone_links( $dom, $root, $result );
	rasb_lay_gallery_fleet_photos( $dom, $xp, $root, $result );
	// 0.8.9: an image without caption right after a photo grid → banner.
	foreach ( iterator_to_array( $xp->query( './/*[contains(@class, "old-figs") or contains(@class, "old-cards--photos")]/following-sibling::*[1]', $root ) ) as $next ) {
		if ( '' === rasb_lay_text( $next ) && ( 'img' === $next->nodeName || $next->getElementsByTagName( 'img' )->length ) ) {
			$next->setAttribute( 'class', trim( $next->getAttribute( 'class' ) . ' old-banner' ) );
		}
	}
	// Wrappers the moves left empty go (no text, no media).
	foreach ( iterator_to_array( $xp->query( './/div|.//section', $root ) ) as $el ) {
		if ( $el->parentNode && '' === trim( $el->textContent ) && 0 === $xp->query( './/img|.//iframe|.//video|.//svg', $el )->length ) {
			$el->parentNode->removeChild( $el );
		}
	}
	// 0.9.22: hidden claims of this page (approved exception, client 27 Nov 2026).
	if ( function_exists( 'rasb_hide_claims' ) ) {
		rasb_hide_claims( $dom, $root );
	}
}

/**
 * 4c. Page builder widget labels left as text, alone in their block
 * ("Divider" at the end of blog posts, a lone "Next" of an old carousel):
 * not content (live shows no such text). "Divider" becomes a line (<hr>),
 * the others go; the page word check counts them as approved UI words
 * (result 'ui_labels'), like the carousel "Previous" / "Next".
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $result Result.
 */
function rasb_lay_builder_labels( $dom, $root, &$result ) {
	foreach ( rasb_lay_items( $root ) as $item ) {
		$text = rasb_lay_text( $item );
		if ( ! preg_match( '/^(divider|spacer|next|previous|prev|image|button|icon|text editor)$/iu', $text ) || ( $item instanceof DOMElement && $item->getElementsByTagName( 'img' )->length ) ) {
			continue;
		}
		$result['ui_labels'][] = $text;
		if ( 'divider' === strtolower( $text ) ) {
			$hr = $dom->createElement( 'hr' );
			$hr->setAttribute( 'class', 'old-divider' );
			rasb_lay_before( $hr, $item );
			$item->parentNode->removeChild( $item );
		} else {
			rasb_lay_remove( $item, $root );
		}
		$result['layouts'][] = 'builder_label';
	}
}

/**
 * e. Emojis inside headings go (they are not words).
 *
 * @param DOMXPath $xp     XPath.
 * @param DOMNode  $root   Root.
 * @param array    $result Result.
 */
function rasb_lay_emojis( $xp, $root, &$result ) {
	$re = '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B50}\x{2B55}\x{2B06}\x{2B07}\x{2B05}\x{2934}\x{2935}\x{3030}\x{303D}\x{FE0F}\x{200D}\x{20E3}\x{E0020}-\x{E007F}]+/u';
	foreach ( $xp->query( './/h2//text()|.//h3//text()|.//h4//text()|.//h5//text()|.//h6//text()', $root ) as $t ) {
		$new = preg_replace( $re, '', (string) $t->nodeValue );
		if ( null !== $new && $new !== $t->nodeValue ) {
			$new = preg_replace( '/\s{2,}/u', ' ', $new );
			if ( ! $t->nextSibling ) {
				$new = rtrim( $new ); // "since 2013 🏍️" → "since 2013".
			}
			if ( ! $t->previousSibling ) {
				$new = ltrim( $new );
			}
			$t->nodeValue      = $new;
			$result['layouts'][] = 'emoji';
		}
	}
}

/**
 * b. A "Specifications" heading with nothing under it (bike pages: its
 * specs are in the theme's spec table) becomes that table's title.
 *
 * @param DOMNode $root   Root.
 * @param array   $result Result.
 */
function rasb_lay_spec_title( $root, &$result ) {
	$items = rasb_lay_items( $root );
	foreach ( $items as $i => $item ) {
		if ( ! rasb_lay_is_heading( $item ) ) {
			continue;
		}
		$text = rasb_lay_text( $item );
		if ( ! preg_match( '/^(?:[\p{L}\p{N} .-]{0,40}\s)?(?:specifications?|specs|technical specifications?|tech specs)\s*:?$/iu', $text ) ) {
			continue;
		}
		$next = $items[ $i + 1 ] ?? null;
		if ( $next && ! rasb_lay_is_heading( $next ) ) {
			continue; // It has its own text: it stays.
		}
		$result['spec_title'] = $text;
		rasb_lay_remove( $item, $root );
		$result['layouts'][] = 'spec_title';
		return;
	}
}

/**
 * f. Contact details as plain text → an info card with icons: hours,
 * address, phone and e-mail (links). Either one paragraph with <br> lines
 * ("working hours<br>Sun - Sat: 10:00-18:00<br>Open Daily<br>Address<br>…
 * <br>Phone & Email<br>contact@…com+66905423035", the real markup of Big
 * Bike Rental, 0.8.2) or a run of blocks with the same lines.
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $result Result.
 */
function rasb_lay_contact_card( $dom, $root, &$result ) {
	if ( ! defined( 'RASB_LAY_CONTACT_START' ) ) {
		// A contact block starts with one of its labels (0.9.1: any of the three).
		define( 'RASB_LAY_CONTACT_START', '/^\s*(?:(?:working|opening|business)\s*hours?|(?:our\s+|shop\s+)?address|phone\s*(?:&|and|\/)\s*e-?mail|contact(?:\s+us)?)/iu' );
	}
	// 1. One block whose <br> lines hold the three labels.
	foreach ( iterator_to_array( ( new DOMXPath( $dom ) )->query( './/p|.//div', $root ) ) as $p ) {
		if ( ! $p->parentNode || ! preg_match( RASB_LAY_CONTACT_START, rasb_lay_text( $p ) ) ) {
			continue;
		}
		$rows = rasb_lay_contact_rows( rasb_lay_br_lines( $p ) );
		if ( $rows ) {
			$p->parentNode->replaceChild( rasb_lay_fragment( $dom, rasb_lay_contact_html( $rows ) ), $p );
			$result['layouts'][] = 'contact_card';
		}
	}
	// 2. A run of blocks, one line each.
	$items = rasb_lay_items( $root );
	$n     = count( $items );
	for ( $i = 0; $i < $n; $i++ ) {
		if ( ! preg_match( RASB_LAY_CONTACT_START, rasb_lay_text( $items[ $i ] ) ) ) {
			continue;
		}
		for ( $j = $i + 1; $j < min( $n, $i + 20 ); $j++ ) {
			$lines = array();
			for ( $k = $i; $k <= $j; $k++ ) {
				$lines = array_merge( $lines, $items[ $k ] instanceof DOMElement ? rasb_lay_br_lines( $items[ $k ] ) : array( rasb_lay_text( $items[ $k ] ) ) );
			}
			$rows = rasb_lay_contact_rows( $lines );
			if ( ! $rows ) {
				continue;
			}
			rasb_lay_before( rasb_lay_fragment( $dom, rasb_lay_contact_html( $rows ) ), $items[ $i ] );
			for ( $k = $i; $k <= $j; $k++ ) {
				rasb_lay_remove( $items[ $k ], $root );
			}
			$result['layouts'][] = 'contact_card';
			$items = rasb_lay_items( $root );
			$n     = count( $items );
			break;
		}
	}
}

/**
 * The lines of a block, split at <br> (and block children).
 *
 * @param DOMNode $node Node.
 * @return string[]
 */
function rasb_lay_br_lines( $node ) {
	$html = $node->ownerDocument->saveHTML( $node );
	$html = preg_replace( '#<br\s*/?>|</(?:p|div|li|h[2-6])>#i', "\n", (string) $html );
	$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
	return array_values( array_filter( array_map( 'rasb_norm_text', explode( "\n", $text ) ), 'strlen' ) );
}

/**
 * Contact rows from lines: working hours / Address / Phone & Email, each
 * label then its value lines. Null when the three are not there.
 *
 * @param string[] $lines Lines.
 * @return array|null [hours label, hours lines, address label, address lines, contact label, email, phone].
 */
function rasb_lay_contact_rows( $lines ) {
	// 0.9.1: line by line and in any order (the block may start with the
	// address or the phone), each label once; the first line must be a
	// label (nothing before the card is swallowed), every other line is the
	// value of the label above it (all words kept).
	$labels = array(
		'hours'   => '/^((?:working|opening|business)\s*hours?)\s*:?\s*(.*)$/iu',
		'address' => '/^((?:our\s+|shop\s+)?address)\s*:?\s*(.*)$/iu',
		'contact' => '/^(phone\s*(?:&|and|\/)\s*e-?mail|contact(?:\s+us)?)\s*:?\s*(.*)$/iu',
	);
	$rows = array();
	$cur  = null;
	foreach ( array_values( $lines ) as $k => $line ) {
		$line = trim( $line );
		$hit  = null;
		foreach ( $labels as $key => $re ) {
			if ( ! isset( $rows[ $key ] ) && preg_match( $re, $line, $m ) && ( 'contact' !== $key || mb_strlen( $line ) <= 60 ) ) {
				$hit = $key;
				break;
			}
		}
		if ( $hit ) {
			$rows[ $hit ] = array( trim( $m[1] ), '' !== trim( $m[2] ) ? array( trim( $m[2] ) ) : array() );
			$cur          = $hit;
			continue;
		}
		if ( null === $cur ) {
			return null; // Text before the first label: not a contact block.
		}
		$rows[ $cur ][1][] = $line;
	}
	// All three rows; or (0.9.13, Contact page) a "Phone & Email" row alone
	// or with one other row (never a lone "Contact us": a common sentence start).
	if ( empty( $rows['contact'][1] ) || ( 3 !== count( $rows ) && ! preg_match( '/phone/i', $rows['contact'][0] ) ) ) {
		return null;
	}
	foreach ( $rows as $row ) {
		if ( ! $row[1] ) {
			return null;
		}
	}
	// Short values only (a card, not a page): else a smaller block is tried.
	foreach ( array( 'hours' => 5, 'address' => 6, 'contact' => 4 ) as $key => $max ) {
		if ( isset( $rows[ $key ] ) && ( count( $rows[ $key ][1] ) > $max || max( array_map( 'mb_strlen', $rows[ $key ][1] ) ) > 120 ) ) {
			return null;
		}
	}
	$contact = rasb_norm_text( implode( ' ', $rows['contact'][1] ) );
	// 0.9.13: phone glued to the e-mail ("+66905423035contact@…"): apart.
	$contact = (string) preg_replace( '/(\d)(?=[a-z][\w.+-]*\s*(?:@|\[at\]|\(at\)))/i', '$1 ', $contact );
	$email   = '';
	$phone   = $contact;
	if ( preg_match( '/([\w.+-]+\s*(?:@|\[at\]|\(at\))\s*[\w-]+(?:\.[\w-]+)*\.[a-z]{2,}?)(?=\+|\s|$|\d)\s*(\+?\d[\d\s-]{6,})?/iu', $contact, $c ) ) {
		$email = trim( $c[1] );
		$phone = trim( str_replace( $c[0], ' ', $contact ) . ' ' . ( $c[2] ?? '' ) );
	}
	return array(
		'hours_label'   => $rows['hours'][0] ?? '',
		'hours'         => $rows['hours'][1] ?? array(),
		'address_label' => $rows['address'][0] ?? '',
		'address'       => $rows['address'][1] ?? array(),
		'contact_label' => $rows['contact'][0],
		'email'         => $email,
		'phone'         => trim( $phone ),
	);
}

/**
 * The info card.
 *
 * @param array $r Rows (rasb_lay_contact_rows()).
 * @return string HTML.
 */
function rasb_lay_contact_html( $r ) {
	$icon = static function ( $name ) {
		return '<span class="old-card__icon" aria-hidden="true">' . ( function_exists( 'rasb_icon' ) ? rasb_icon( $name ) : '' ) . '</span>';
	};
	$html  = '<div class="old-card old-card--contact"><ul class="old-card__list" role="list">';
	if ( $r['hours'] ) {
		$html .= '<li>' . $icon( 'clock' ) . '<span><b>' . esc_html( $r['hours_label'] ) . '</b><br>' . esc_html( implode( ' · ', $r['hours'] ) ) . '</span></li>';
	}
	if ( $r['address'] ) {
		$html .= '<li>' . $icon( 'pin' ) . '<span><b>' . esc_html( $r['address_label'] ) . '</b><br>' . esc_html( implode( ', ', $r['address'] ) ) . '</span></li>';
	}
	$html .= '<li>' . $icon( 'phone' ) . '<span><b>' . esc_html( $r['contact_label'] ) . '</b>';
	if ( '' !== $r['phone'] ) {
		$tel   = preg_replace( '/[^\d+]/', '', $r['phone'] );
		$html .= '<br><a href="tel:' . esc_attr( $tel ) . '" data-no-translation>' . esc_html( $r['phone'] ) . '</a>';
	}
	if ( '' !== $r['email'] ) {
		$mail  = preg_replace( '/\s*(?:\[at\]|\(at\))\s*/i', '@', $r['email'] );
		$html .= '<br><a href="mailto:' . esc_attr( $mail ) . '" data-no-translation>' . esc_html( $r['email'] ) . '</a>'; // <wbr> after @: added at the end (rasb_clean_content()).
	}
	return $html . '</span></li></ul></div>';
}

/**
 * Rate heading of an old price table ("Daily", "Weekly rate", "Monthly")?
 *
 * @param DOMNode $n Node.
 * @return bool
 */
function rasb_lay_is_period( $n ) {
	$text = rasb_lay_text( $n );
	return '' !== $text && mb_strlen( $text ) <= 30 && (bool) preg_match( '/^(?:daily|weekly|monthly|per (?:day|week|month)|1 (?:day|week|month)|(?:day|week|month)ly)(?: (?:rate|rental|price|plan))?\s*:?$/iu', $text );
}

/**
 * a. Old Elementor price tables → ONE "Rental options" card.
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $args   Clean args.
 * @param array       $result Result.
 */
function rasb_lay_rental_options( $dom, $root, $args, &$result ) {
	$items = rasb_lay_items( $root );
	$n     = count( $items );
	for ( $i = 0; $i < $n; $i++ ) {
		if ( ! rasb_lay_is_period( $items[ $i ] ) ) {
			continue;
		}
		// Columns: a period, then short items (facts, a "Book now" link)
		// until the next period; ends at a long text or another heading.
		$cols = array();
		$j    = $i;
		while ( $j < $n ) {
			if ( ! rasb_lay_is_period( $items[ $j ] ) ) {
				break;
			}
			$col = array(
				'period' => $items[ $j ],
				'items'  => array(),
			);
			++$j;
			while ( $j < $n && ! rasb_lay_is_period( $items[ $j ] ) && ! rasb_lay_is_heading( $items[ $j ] ) && mb_strlen( rasb_lay_text( $items[ $j ] ) ) <= 120 && ! in_array( $items[ $j ]->nodeName, array( 'img', 'figure', 'table', 'iframe' ), true ) ) {
				$col['items'][] = $items[ $j ];
				++$j;
				if ( count( $col['items'] ) > 12 ) {
					break;
				}
			}
			$cols[] = $col;
		}
		if ( count( $cols ) < 2 ) {
			continue;
		}
		$html = '<section class="rental-options"><p class="rental-options__title">' . esc_html__( 'Rental options', 'rasb' ) . '</p><div class="rental-options__cols">';
		foreach ( $cols as $col ) {
			$facts = array();
			$links = array();
			foreach ( $col['items'] as $item ) {
				$text = rasb_lay_text( $item );
				if ( ( 'a' === $item->nodeName || ( $item instanceof DOMElement && $item->getElementsByTagName( 'a' )->length ) ) && preg_match( '/^(?:book|reserve|rent|order)\b/iu', $text ) ) {
					$links[] = $text;
				} elseif ( $item instanceof DOMElement && in_array( $item->nodeName, array( 'ul', 'ol' ), true ) ) {
					foreach ( $item->getElementsByTagName( 'li' ) as $li ) {
						if ( '' !== rasb_lay_text( $li ) ) {
							$facts[] = rasb_lay_text( $li );
						}
					}
				} else {
					foreach ( preg_split( '/\s*[·•|✓✔]\s*/u', $text ) as $part ) {
						if ( '' !== trim( $part ) ) {
							$facts[] = trim( $part );
						}
					}
				}
			}
			$period = rasb_lay_text( $col['period'] );
			$html  .= '<div class="rental-options__col"><p class="rental-options__period">' . esc_html( $period ) . '</p>' . rasb_lay_period_price( $period, $args );
			if ( $facts ) {
				$html .= '<ul class="rental-options__chips" role="list"><li>' . implode( '</li><li>', array_map( 'esc_html', $facts ) ) . '</li></ul>';
			}
			// Each old "Book now" is this column's button: WhatsApp with the bike
			// and the period (same words).
			foreach ( $links as $link ) {
				$html .= '<p class="rental-options__book"><a class="btn btn--wa btn--sm" data-rasb-location="rental_options" href="' . esc_attr( rasb_lay_period_book_url( $period, $args ) ) . '" target="_blank" rel="noopener">' . esc_html( $link ) . '</a></p>';
			}
			$html .= '</div>';
		}
		$html .= '</div></section>'; // 0.8.4: no extra big button (each column has its own).
		$first = $cols[0]['period'];
		rasb_lay_before( rasb_lay_fragment( $dom, $html ), $first );
		foreach ( $cols as $col ) {
			rasb_lay_remove( $col['period'], $root );
			foreach ( $col['items'] as $item ) {
				rasb_lay_remove( $item, $root );
			}
		}
		$result['layouts'][] = 'rental_options';
		$items = rasb_lay_items( $root );
		$n     = count( $items );
		$i     = -1;
	}
}

/**
 * Period key of a column label ("Daily" → day).
 *
 * @param string $period Label.
 * @return string day|week|month|''
 */
function rasb_lay_period_key( $period ) {
	$p = strtolower( (string) $period );
	return preg_match( '/day|daily/', $p ) ? 'day' : ( preg_match( '/week/', $p ) ? 'week' : ( preg_match( '/month/', $p ) ? 'month' : '' ) );
}

/**
 * Today's MRB price of the bike for a column (0.8.4, client 24 Nov 2026):
 * the bike data (price_day / price_week / price_month, MRB's import list),
 * "฿900 / day"; no weekly or monthly price → "Ask us for the … price".
 * Marked so the old-price check never counts it (rental-options__price).
 *
 * @param string $period Column label.
 * @param array  $args   Clean args (bike).
 * @return string HTML ('' when not a bike page).
 */
function rasb_lay_period_price( $period, $args ) {
	$bike = $args['bike'] ?? null;
	$key  = rasb_lay_period_key( $period );
	if ( ! is_array( $bike ) || '' === $key ) {
		return '';
	}
	$price = (float) ( $bike[ 'price_' . $key ] ?? 0 );
	$per   = array(
		'day'   => __( '/ day', 'rasb' ),
		'week'  => __( '/ week', 'rasb' ),
		'month' => __( '/ month', 'rasb' ),
	);
	if ( $price > 0 ) {
		return '<p class="rental-options__price"><b data-no-translation>' . esc_html( rasb_price( $price ) ) . '</b> <span>' . esc_html( $per[ $key ] ) . '</span></p>';
	}
	if ( 'day' === $key ) {
		return '<p class="rental-options__price rental-options__price--ask">' . esc_html__( 'On request', 'rasb' ) . '</p>';
	}
	return '<p class="rental-options__price rental-options__price--ask">' . esc_html( 'week' === $key ? __( 'Ask us for the weekly price', 'rasb' ) : __( 'Ask us for the monthly price', 'rasb' ) ) . '</p>';
}

/**
 * WhatsApp link of a column's Book button: the bike and the period.
 *
 * @param string $period Column label.
 * @param array  $args   Clean args (bike, book_url).
 * @return string
 */
function rasb_lay_period_book_url( $period, $args ) {
	$bike = $args['bike'] ?? null;
	if ( ! is_array( $bike ) || ! function_exists( 'rasb_whatsapp_url' ) ) {
		return ! empty( $args['book_url'] ) ? $args['book_url'] : '#';
	}
	$label = array(
		'day'   => 'Daily rental',
		'week'  => 'Weekly rental',
		'month' => 'Monthly rental',
	);
	$key = rasb_lay_period_key( $period );
	// The team reads English: plain text, like rasb_bike_whatsapp_message().
	return rasb_whatsapp_url( rasb_bike_whatsapp_message( $bike ) . ( '' !== $key ? "
" . $label[ $key ] . '.' : '' ) );
}

/**
 * d. A whole sentence as a big heading → a call-to-action box: the text,
 * the short line after it, then a row of buttons (Book on WhatsApp + the
 * old link that follows, e.g. "Contact us", as a secondary button). Other
 * long sentence headings → a bold lead paragraph.
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $args   Clean args.
 * @param array       $result Result.
 */
function rasb_lay_sentence_headings( $dom, $root, $args, &$result ) {
	$items = rasb_lay_items( $root );
	foreach ( $items as $i => $item ) {
		if ( ! rasb_lay_is_heading( $item ) || ! $item->parentNode ) {
			continue;
		}
		$text  = rasb_lay_text( $item );
		$words = str_word_count( $text );
		$cta   = (bool) preg_match( '/\b(?:book|reserve|rent|contact|call|message|whatsapp|today|now)\b/iu', $text );
		if ( ! ( ( $cta && $words >= 6 && preg_match( '/[.!]/u', $text ) ) || $words >= 14 ) ) {
			continue;
		}
		if ( ! $cta ) {
			$p = rasb_lay_wrap_children( $dom, 'p', 'old-lead', $item );
			$item->parentNode->replaceChild( $p, $item );
			$result['layouts'][] = 'lead';
			continue;
		}
		$box = $dom->createElement( 'div' );
		$box->setAttribute( 'class', 'old-cta' );
		rasb_lay_before( $box, $item );
		$box->appendChild( rasb_lay_wrap_children( $dom, 'p', 'old-cta__text', $item ) );
		$item->parentNode->removeChild( $item );
		$actions = rasb_lay_fragment( $dom, '<div class="old-cta__actions">' . rasb_lay_book_button( $args, 'old_cta' ) . '</div>' )->firstChild;
		// The short line and the old link(s) right after it join the box.
		for ( $k = $i + 1, $taken = 0; isset( $items[ $k ] ) && $taken < 3; $k++, $taken++ ) {
			$next = $items[ $k ];
			if ( ! $next->parentNode || rasb_lay_is_heading( $next ) ) {
				break;
			}
			$link = rasb_lay_lone_link( $next );
			if ( $link ) {
				$link->setAttribute( 'class', 'btn btn--line' );
				$actions->appendChild( $link );
				rasb_lay_remove( $next, $root );
				continue;
			}
			if ( 'p' === $next->nodeName && mb_strlen( rasb_lay_text( $next ) ) <= 260 && 0 === $taken ) {
				$p = rasb_lay_wrap_children( $dom, 'p', '', $next );
				rasb_lay_remove( $next, $root );
				$box->appendChild( $p );
				continue;
			}
			break;
		}
		$box->appendChild( $actions );
		$result['layouts'][] = 'cta';
	}
}

/**
 * The one link of a "lone link" block (a paragraph, or a link alone, whose
 * only text is one short link: "Learn More", "Rent Big Bike", "Contact
 * us"), else null.
 *
 * @param DOMNode $node Node.
 * @return DOMElement|null
 */
function rasb_lay_lone_link( $node ) {
	if ( ! $node instanceof DOMElement ) {
		return null;
	}
	if ( 'a' === $node->nodeName ) {
		$a = $node;
	} else {
		if ( 'p' !== $node->nodeName && 'div' !== $node->nodeName ) {
			return null;
		}
		$links = $node->getElementsByTagName( 'a' );
		if ( 1 !== $links->length ) {
			return null;
		}
		$a = $links->item( 0 );
		if ( rasb_lay_text( $node ) !== rasb_lay_text( $a ) ) {
			return null;
		}
	}
	$text = rasb_lay_text( $a );
	if ( '' === $text || mb_strlen( $text ) > 40 || $a->getElementsByTagName( 'img' )->length ) {
		return null;
	}
	// "<a><br>Rent Big Bike<br></a>": the line breaks go.
	foreach ( iterator_to_array( $a->getElementsByTagName( 'br' ) ) as $br ) {
		$br->parentNode->removeChild( $br );
	}
	foreach ( $a->childNodes as $child ) {
		if ( $child instanceof DOMText ) {
			$child->nodeValue = preg_replace( '/\s+/u', ' ', $child->nodeValue );
		}
	}
	return $a;
}

/**
 * b. "Key features" / "Who is it for" → their own blocks under their
 * heading (list with check icons; lines as a list when there is no list).
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $result Result.
 */
function rasb_lay_feature_blocks( $dom, $root, &$result ) {
	$items = rasb_lay_items( $root );
	$n     = count( $items );
	foreach ( $items as $i => $item ) {
		if ( ! rasb_lay_is_heading( $item ) || ! $item->parentNode ) {
			continue;
		}
		$text = rasb_lay_text( $item );
		$kind = preg_match( rasb_feature_heading_regex(), $text ) ? 'features' : ( preg_match( rasb_audience_heading_regex(), $text ) ? 'audience' : '' );
		if ( '' === $kind ) {
			continue;
		}
		$body = array();
		for ( $j = $i + 1; $j < $n && ! rasb_lay_is_heading( $items[ $j ] ) && count( $body ) < 12; $j++ ) {
			$body[] = $items[ $j ];
			if ( in_array( $items[ $j ]->nodeName, array( 'ul', 'ol' ), true ) ) {
				break; // The list is the block.
			}
		}
		if ( ! $body ) {
			continue;
		}
		$box = $dom->createElement( 'div' );
		$box->setAttribute( 'class', 'old-block old-block--' . $kind );
		rasb_lay_before( $box, $item );
		$box->appendChild( $item );
		// "Who Is It For? The Honda ADV 350 is perfect for:" → the question
		// stays the heading, the rest is a lead line under it (same words).
		if ( preg_match( '/^(.+?\?)\s*(\p{Lu}.*|\S.{8,})$/u', $text, $qm ) ) {
			while ( $item->firstChild ) {
				$item->removeChild( $item->firstChild );
			}
			$item->appendChild( $dom->createTextNode( $qm[1] ) );
			$lead = $dom->createElement( 'p' );
			$lead->setAttribute( 'class', 'old-block__lead' );
			$lead->appendChild( $dom->createTextNode( $qm[2] ) );
			$box->appendChild( $lead );
		}
		$list = null;
		foreach ( $body as $b ) {
			if ( $b instanceof DOMElement && in_array( $b->nodeName, array( 'ul', 'ol' ), true ) ) {
				$b->setAttribute( 'class', trim( $b->getAttribute( 'class' ) . ' old-block__list' ) );
				$parent = $b->parentNode;
				$box->appendChild( $b );
				if ( $parent && $parent !== $root && '' === trim( $parent->textContent ) && $parent->parentNode ) {
					rasb_lay_remove( $parent, $root );
				}
				continue;
			}
			if ( 'p' === $b->nodeName && mb_strlen( rasb_lay_text( $b ) ) <= 160 && count( $body ) > 1 ) {
				if ( ! $list ) {
					$list = $dom->createElement( 'ul' );
					$list->setAttribute( 'class', 'old-block__list' );
					$box->appendChild( $list );
				}
				$list->appendChild( rasb_lay_wrap_children( $dom, 'li', '', $b ) );
				rasb_lay_remove( $b, $root );
				continue;
			}
			$moved = $b instanceof DOMText ? rasb_lay_wrap_children( $dom, 'p', '', $b ) : $b;
			if ( $b instanceof DOMText ) {
				rasb_lay_remove( $b, $root );
			}
			$box->appendChild( $moved );
		}
		$result['layouts'][] = $kind;
	}
}

/**
 * Heading of a "Key features" section.
 *
 * @return string Regex.
 */
function rasb_feature_heading_regex() {
	return '/^(?:[\p{L}\p{N} .-]{0,40}\s)?(?:key\s+features?|main\s+features?|features?|highlights?)\s*:?$/iu';
}

/**
 * Heading of a "Who is it for" section.
 *
 * @return string Regex.
 */
function rasb_audience_heading_regex() {
	return '/\b(?:who\s+is\s+it\s+for|who\s+should|perfect\s+for|ideal\s+for|suitable\s+for|great\s+for|best\s+for)\b/iu';
}

/**
 * c. Headings with nothing under them → ONE intro block (0.8.2 look):
 * small label = the first heading ("#1 Motorcycle rental in Bangkok since
 * 2013"); a small crumb line = the short headings in between ("Our
 * Motorcycles · Honda ADV 350"); the heading = the last heading of the run
 * ("Rent Honda ADV 350 in Bangkok", H2 size); sentences in between ("We
 * offer professional motor rental services…") = body text under it; then
 * the one short line after it. A heading never stands alone.
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $result Result.
 */
function rasb_lay_intro_runs( $dom, $root, &$result ) {
	$items = rasb_lay_items( $root );
	$n     = count( $items );
	$i     = 0;
	while ( $i < $n ) {
		if ( ! rasb_lay_is_heading( $items[ $i ] ) ) {
			++$i;
			continue;
		}
		$run = array();
		$j   = $i;
		while ( $j < $n && rasb_lay_is_heading( $items[ $j ] ) ) {
			$run[] = $items[ $j ];
			++$j;
		}
		$next = $items[ $j ] ?? null;
		if ( 1 === count( $run ) && $next ) {
			$i = $j; // A heading with its own text: fine.
			continue;
		}
		// Sentences ("We offer professional motor rental services…") are body
		// text; the title is the last short heading (0.8.3: on the category
		// page, "Automatic Scooters" is the heading, the filler line its text).
		$is_sentence = static function ( $h ) {
			$t = rasb_lay_text( $h );
			return (bool) preg_match( '/[.!?]$/u', $t ) || str_word_count( $t ) > 10;
		};
		$shorts = array_values( array_filter( $run, static function ( $h ) use ( $is_sentence ) { return ! $is_sentence( $h ); } ) );
		if ( ! $shorts ) {
			// Only sentences: all body text, no heading.
			$box = $dom->createElement( 'div' );
			$box->setAttribute( 'class', 'old-intro old-intro--text' );
			rasb_lay_before( $box, $run[0] );
			foreach ( $run as $h ) {
				$el = rasb_lay_wrap_children( $dom, 'p', 'old-intro__line', $h );
				$box->appendChild( $el );
				rasb_lay_remove( $h, $root );
			}
			$result['layouts'][] = 'intro';
			$items = rasb_lay_items( $root );
			$n     = count( $items );
			$i     = 0;
			continue;
		}
		$head  = array_pop( $shorts );
		$label = $shorts ? array_shift( $shorts ) : null;
		$run   = array_values( array_filter( $run, static function ( $h ) use ( $head, $label ) { return $h !== $head && $h !== $label; } ) );
		$box   = $dom->createElement( 'div' );
		$box->setAttribute( 'class', 'old-intro' );
		$anchor = $label ? $label : ( $run && $run[0] === $items[ $i ] ? $run[0] : $head );
		rasb_lay_before( $box, $anchor );
		$move = static function ( $h, $tag, $class ) use ( $dom, $box, $root ) {
			$el = rasb_lay_wrap_children( $dom, $tag, $class, $h );
			$box->appendChild( $el ); // First, so the wrapper is never "empty".
			rasb_lay_remove( $h, $root );
			return $el;
		};
		if ( $label ) {
			$el = $move( $label, 'p', 'old-intro__label' );
			// An all-capitals label ("#1 MOTORCYCLE RENTAL…") in normal case (same words).
			$t = $el->textContent;
			if ( preg_match( '/\p{L}/u', $t ) && mb_strtoupper( $t, 'UTF-8' ) === $t ) {
				$el->nodeValue = mb_convert_case( mb_strtolower( $t, 'UTF-8' ), MB_CASE_TITLE, 'UTF-8' );
			}
		}
		$crumbs = array();
		$body   = array();
		foreach ( $run as $h ) {
			if ( $is_sentence( $h ) ) {
				$body[] = $h;
			} else {
				$crumbs[] = $h;
			}
		}
		if ( $crumbs ) {
			$crumb = $dom->createElement( 'p' );
			$crumb->setAttribute( 'class', 'old-intro__crumbs' );
			$box->appendChild( $crumb );
			foreach ( $crumbs as $k => $h ) {
				if ( $k ) {
					$crumb->appendChild( $dom->createTextNode( ' · ' ) );
				}
				while ( $h->firstChild ) {
					$crumb->appendChild( $h->firstChild );
				}
				rasb_lay_remove( $h, $root );
			}
		}
		$head->setAttribute( 'class', trim( $head->getAttribute( 'class' ) . ' old-intro__title' ) );
		$box->appendChild( $head );
		foreach ( $body as $h ) {
			$move( $h, 'p', 'old-intro__line' );
		}
		// The one short line after it joins the block.
		if ( $next && $next->parentNode && 'p' === $next->nodeName && mb_strlen( rasb_lay_text( $next ) ) <= 200 && ! rasb_lay_lone_link( $next ) ) {
			$p = rasb_lay_wrap_children( $dom, 'p', 'old-intro__line', $next );
			rasb_lay_remove( $next, $root );
			$box->appendChild( $p );
		}
		$result['layouts'][] = 'intro';
		$items = rasb_lay_items( $root );
		$n     = count( $items );
		$i     = 0;
	}
}

/**
 * 2. Old counters as plain text ("Big Bikes<br>5<br>Automatic Scooters<br>
 * 70…", or one block per line) → one small muted line (client, 24 Nov 2026:
 * no headline stats; same words, same numbers).
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $result Result.
 */
function rasb_lay_counters( $dom, $root, &$result ) {
	$is_num = static function ( $t ) {
		return (bool) preg_match( '/^\+?\d[\d,.]*\s*\+?%?$/u', $t );
	};
	$pairs = static function ( $lines ) use ( $is_num ) {
		if ( count( $lines ) < 4 || count( $lines ) % 2 ) {
			return null;
		}
		$out = array();
		for ( $k = 0; $k < count( $lines ); $k += 2 ) {
			if ( $is_num( $lines[ $k ] ) || ! $is_num( $lines[ $k + 1 ] ) || mb_strlen( $lines[ $k ] ) > 40 ) {
				return null;
			}
			$out[] = array( $lines[ $k ], $lines[ $k + 1 ] );
		}
		return $out;
	};
	// client, 24 Nov 2026 15:31: no big stat tiles; one small muted line in
	// the text, same words and numbers ("Big Bikes 5 · Automatic Scooters 70 · …").
	$tiles = static function ( $list ) {
		$parts = array();
		foreach ( $list as $pair ) {
			$parts[] = '<span class="old-stats__item">' . esc_html( $pair[0] ) . ' <b data-no-translation>' . esc_html( $pair[1] ) . '</b></span>';
		}
		return '<p class="old-stats">' . implode( ' · ', $parts ) . '</p>';
	};

	// One block with <br> lines.
	foreach ( iterator_to_array( ( new DOMXPath( $dom ) )->query( './/p', $root ) ) as $p ) {
		$list = $p->parentNode && $p->getElementsByTagName( 'br' )->length ? $pairs( rasb_lay_br_lines( $p ) ) : null;
		if ( $list ) {
			$p->parentNode->replaceChild( rasb_lay_fragment( $dom, $tiles( $list ) ), $p );
			$result['layouts'][] = 'counters';
		}
	}
	// A run of blocks: label, number, label, number…
	$items = rasb_lay_items( $root );
	$n     = count( $items );
	for ( $i = 0; $i < $n - 3; $i++ ) {
		$lines = array();
		for ( $j = $i; $j < $n && mb_strlen( rasb_lay_text( $items[ $j ] ) ) <= 40 && ! rasb_lay_is_heading( $items[ $j ] ) && count( $lines ) < 16; $j++ ) {
			$lines[] = rasb_lay_text( $items[ $j ] );
		}
		if ( count( $lines ) % 2 ) {
			array_pop( $lines );
		}
		$list = $pairs( $lines );
		if ( ! $list ) {
			continue;
		}
		rasb_lay_before( rasb_lay_fragment( $dom, $tiles( $list ) ), $items[ $i ] );
		for ( $k = $i; $k < $i + count( $lines ); $k++ ) {
			rasb_lay_remove( $items[ $k ], $root );
		}
		$result['layouts'][] = 'counters';
		$items = rasb_lay_items( $root );
		$n     = count( $items );
	}
}

/**
 * 7. Repeated "title + photo + short text (+ link)" groups (the category
 * page's classes, the old bike list "Honda Click / Best bike for beginners
 * / Learn More") → a grid of cards: photo 16:9, title, text, button.
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $result Result.
 */
function rasb_lay_card_grids( $dom, $root, &$result ) {
	$is_media = static function ( $n ) {
		if ( ! $n instanceof DOMElement ) {
			return false;
		}
		if ( in_array( $n->nodeName, array( 'img', 'figure' ), true ) ) {
			return true;
		}
		return in_array( $n->nodeName, array( 'p', 'a' ), true ) && $n->getElementsByTagName( 'img' )->length && '' === rasb_lay_text( $n );
	};
	$is_short = static function ( $n, $max ) {
		return ( $n instanceof DOMText || 'p' === $n->nodeName ) && '' !== rasb_lay_text( $n ) && mb_strlen( rasb_lay_text( $n ) ) <= $max;
	};
	// A group from item $i: [media?, title, media?, text?, link?], or null.
	$group = static function ( $items, $i ) use ( $is_media, $is_short ) {
		$g = array(
			'media' => null,
			'title' => null,
			'text'  => null,
			'link'  => null,
			'end'   => $i,
		);
		$k = $i;
		if ( isset( $items[ $k ] ) && $is_media( $items[ $k ] ) ) {
			$g['media'] = $items[ $k++ ];
		}
		if ( ! isset( $items[ $k ] ) ) {
			return null;
		}
		$t = $items[ $k ];
		if ( rasb_lay_is_heading( $t ) || ( $is_short( $t, 50 ) && str_word_count( rasb_lay_text( $t ) ) <= 7 && ! rasb_lay_lone_link( $t ) ) ) {
			$g['title'] = $t;
			++$k;
		} else {
			return null;
		}
		if ( ! $g['media'] && isset( $items[ $k ] ) && $is_media( $items[ $k ] ) ) {
			$g['media'] = $items[ $k++ ];
		}
		// A person's name as title (old testimonials): the review may be longer.
		$g['person'] = rasb_lay_is_person( rasb_lay_text( $g['title'] ) );
		if ( isset( $items[ $k ] ) && $is_short( $items[ $k ], ( $g['media'] && $g['person'] ) ? 900 : 300 ) && ! rasb_lay_lone_link( $items[ $k ] ) ) {
			$g['text'] = $items[ $k++ ];
		}
		if ( isset( $items[ $k ] ) && rasb_lay_lone_link( $items[ $k ] ) ) {
			$g['link'] = $items[ $k++ ];
		}
		$ok = ( rasb_lay_is_heading( $g['title'] ) && $g['media'] && $g['text'] ) || ( $g['link'] && ( $g['text'] || $g['media'] ) )
			// 0.8.8: photo + short caption (old accessories gallery), photo + name + review (old testimonials).
			|| ( $g['media'] && ! $g['text'] && ! $g['link'] && ! rasb_lay_is_heading( $g['title'] ) )
			|| ( $g['media'] && $g['person'] && $g['text'] && mb_strlen( rasb_lay_text( $g['text'] ) ) > 60 && rasb_lay_quote_words( array( array( $g['text'] ) ) ) >= 4 );
		if ( ! $ok ) {
			return null;
		}
		$g['end'] = $k;
		return $g;
	};
	$items = rasb_lay_items( $root );
	$n     = count( $items );
	for ( $i = 0; $i < $n; $i++ ) {
		$groups = array();
		$k      = $i;
		while ( $k < $n ) {
			$g = $group( $items, $k );
			// One grid = one kind of card (with or without photo, same heading level).
			if ( ! $g || ( $groups && ( (bool) $g['media'] !== (bool) $groups[0]['media'] || (bool) $g['text'] !== (bool) $groups[0]['text'] || rasb_lay_is_heading( $g['title'] ) !== rasb_lay_is_heading( $groups[0]['title'] ) ) ) ) {
				break;
			}
			$groups[] = $g;
			$k        = $g['end'];
		}
		// 0.8.9: ONE old bike card right after a bike grid ("BMW GS 1250
		// Adventure" under Big Touring Bikes) joins that grid.
		if ( 1 === count( $groups ) && ! $groups[0]['media'] && $groups[0]['link'] && $i > 0 && $items[ $i - 1 ] instanceof DOMElement && false !== strpos( (string) $items[ $i - 1 ]->getAttribute( 'class' ), 'old-bike-grid' ) ) {
			$g    = $groups[0];
			$bike = rasb_lay_match_bike( rasb_lay_text( $g['title'] ), (string) rasb_lay_lone_link( $g['link'] )->getAttribute( 'href' ) );
			if ( $bike ) {
				$title = rasb_lay_text( $g['title'] );
				ob_start();
				get_template_part( 'template-parts/bike-card', null, array( 'bike' => $bike, 'compact' => true, 'old_name' => array_diff( array_map( 'strtolower', rasb_old_text_words( $title ) ), array_map( 'strtolower', rasb_old_text_words( $bike['name'] ) ) ) ? $title : '', 'tagline' => $g['text'] ? rasb_lay_text( $g['text'] ) : '', 'more_label' => rasb_lay_text( $g['link'] ) ) );
				$items[ $i - 1 ]->appendChild( rasb_lay_fragment( $dom, (string) ob_get_clean() ) );
				foreach ( array( 'title', 'text', 'link' ) as $part ) {
					if ( $g[ $part ] && $g[ $part ]->parentNode ) {
						rasb_lay_remove( $g[ $part ], $root );
					}
				}
			} else {
				$result['unmatched_cards'][] = rasb_lay_text( $g['title'] );
				rasb_lay_gone_line( $dom, $root, $items[ $i - 1 ], array( $g ) ); // 0.9.14: a line under the grid, no card.
			}
			$result['layouts'][] = 'bike_cards';
			$items = rasb_lay_items( $root );
			$n     = count( $items );
			continue;
		}
		if ( count( $groups ) < 2 ) {
			continue;
		}
		// 0.8.4 (client): an old bike list card ("Honda Click / Best bike for
		// beginners / Learn More") of a fleet bike is the site's bike card
		// (photo, price, Book), with the old tagline as card text and the old
		// link words as its link. Unmatched ones stay old text cards (listed).
		$bike_cards = array();
		$rest       = array();
		foreach ( $groups as $g ) {
			$bike = ( ! $g['media'] && $g['link'] ) ? rasb_lay_match_bike( rasb_lay_text( $g['title'] ), (string) rasb_lay_lone_link( $g['link'] )->getAttribute( 'href' ) ) : null;
			if ( $bike ) {
				$bike_cards[] = array( $g, $bike );
			} elseif ( ! $g['media'] && $g['link'] ) {
				// 0.8.8: an unmatched old card joins the same grid (same frame).
				$result['unmatched_cards'][] = rasb_lay_text( $g['title'] );
				$bike_cards[]                = array( $g, null );
			} else {
				$rest[] = $g;
			}
		}
		if ( ! array_filter( array_column( $bike_cards, 1 ) ) ) {
			// No fleet bike among them: the old text cards stay as they were.
			$rest       = $groups;
			$bike_cards = array();
		}
		if ( $bike_cards ) {
			$ul = $dom->createElement( 'ul' );
			$ul->setAttribute( 'class', 'bike-grid old-bike-grid' );
			$ul->setAttribute( 'role', 'list' );
			rasb_lay_before( $ul, $items[ $i ] );
			$gone = array();
			foreach ( $bike_cards as $pair ) {
				list( $g, $bike ) = $pair;
				if ( ! $bike ) {
					if ( rasb_retired_cards_on() ) {
						$ul->appendChild( rasb_lay_old_bike_card( $dom, $root, $g ) ); // Old 0.9.0 photo card (switch on).
					} else {
						$gone[] = $g; // 0.9.14 (client, 27 Nov 2026): one line under the grid.
					}
					continue;
				}
				$title = rasb_lay_text( $g['title'] );
				// The old title words are shown by the bike name, else as a line.
				$name_words = array_map( 'strtolower', rasb_old_text_words( $bike['name'] ) );
				$missing    = array_diff( array_map( 'strtolower', rasb_old_text_words( $title ) ), $name_words );
				ob_start();
				get_template_part(
					'template-parts/bike-card',
					null,
					array(
						'bike'       => $bike,
						'compact'    => true,
						'old_name'   => $missing ? $title : '',
						'tagline'    => $g['text'] ? rasb_lay_text( $g['text'] ) : '',
						'more_label' => rasb_lay_text( $g['link'] ),
					)
				);
				$ul->appendChild( rasb_lay_fragment( $dom, (string) ob_get_clean() ) );
				foreach ( array( 'title', 'text', 'link', 'media' ) as $part ) {
					if ( $g[ $part ] && $g[ $part ]->parentNode ) {
						rasb_lay_remove( $g[ $part ], $root );
					}
				}
			}
			if ( $gone ) {
				rasb_lay_gone_line( $dom, $root, $ul, $gone );
			}
			$result['layouts'][] = 'bike_cards';
			$groups = $rest;
			if ( count( $groups ) < 1 ) {
				$items = rasb_lay_items( $root );
				$n     = count( $items );
				continue;
			}
		}
		$review = $groups[0]['media'] && $groups[0]['person'] && $groups[0]['text'];
		$photos = $groups[0]['media'] && ! $groups[0]['text'] && ! $groups[0]['link'];
		if ( $review ) {
			rasb_lay_review_cards( $dom, $root, $groups );
			$result['layouts'][] = 'reviews';
			$items = rasb_lay_items( $root );
			$n     = count( $items );
			continue;
		}
		$grid = $dom->createElement( 'div' );
		$grid->setAttribute( 'class', 'old-cards' . ( $groups[0]['media'] ? '' : ' old-cards--text' ) . ( $photos ? ' old-cards--photos' : '' ) );
		$anchor = $groups[0]['media'] ? $groups[0]['media'] : $groups[0]['title'];
		rasb_lay_before( $grid, $anchor );
		foreach ( $groups as $g ) {
			$card = $dom->createElement( 'div' );
			$card->setAttribute( 'class', 'old-cards__card' );
			$grid->appendChild( $card );
			if ( $g['media'] ) {
				$media = $dom->createElement( 'div' );
				$media->setAttribute( 'class', 'old-cards__media' );
				$card->appendChild( $media );
				// 0.8.5 (client): a card of a fleet bike shows the fleet card's
				// photo (whole bike, white background); else the old photo.
				$fleet = function_exists( 'wp_get_attachment_image' ) ? rasb_lay_match_bike( rasb_lay_text( $g['title'] ), '' ) : null;
				$photo = ( $fleet && ! empty( $fleet['photo_id'] ) ) ? wp_get_attachment_image( (int) $fleet['photo_id'], 'medium_large', false, array( 'alt' => $fleet['name'], 'data-no-translation' => '', 'loading' => 'lazy', 'decoding' => 'async' ) ) : '';
				if ( '' !== $photo ) {
					$media->setAttribute( 'class', 'old-cards__media old-cards__media--fleet' );
					$media->appendChild( rasb_lay_fragment( $dom, $photo ) );
					rasb_lay_remove( $g['media'], $root );
				} else {
					$media->appendChild( $g['media'] );
				}
			}
			if ( rasb_lay_is_heading( $g['title'] ) ) {
				$g['title']->setAttribute( 'class', trim( $g['title']->getAttribute( 'class' ) . ' old-cards__title' ) );
				$card->appendChild( $g['title'] );
			} else {
				$card->appendChild( rasb_lay_wrap_children( $dom, 'p', 'old-cards__title', $g['title'] ) );
				rasb_lay_remove( $g['title'], $root );
			}
			if ( $g['text'] ) {
				$card->appendChild( rasb_lay_wrap_children( $dom, 'p', 'old-cards__text', $g['text'] ) );
				rasb_lay_remove( $g['text'], $root );
			}
			if ( $g['link'] ) {
				$a = rasb_lay_lone_link( $g['link'] );
				$a->setAttribute( 'class', 'btn btn--line btn--sm' );
				$row = $dom->createElement( 'p' );
				$row->setAttribute( 'class', 'old-cards__more' );
				$card->appendChild( $row );
				$row->appendChild( $a );
				if ( $g['link']->parentNode && $g['link'] !== $a ) {
					rasb_lay_remove( $g['link'], $root );
				}
			}
		}
		$result['layouts'][] = 'cards';
		$items = rasb_lay_items( $root );
		$n     = count( $items );
	}
}

/**
 * The fleet bike of an old bike list card: by its link (same page path),
 * else by name ("Honda Click" → Honda Click 125), or null.
 *
 * @param string $title Old title.
 * @param string $href  Old link.
 * @return array|null Bike data.
 */
function rasb_lay_match_bike( $title, $href ) {
	if ( ! function_exists( 'rasb_get_bikes' ) ) {
		return null;
	}
	$path = trim( (string) wp_parse_url( $href, PHP_URL_PATH ), '/' );
	$key  = rasb_text_key( $title );
	// A link to an old bike page (old Yamaha Mio, Fino, TTX, KSR, ZL 250,
	// electric scooters) is that page, never a fleet bike of the same name.
	if ( '' !== $path && function_exists( 'rasb_unavailable_pages' ) && isset( rasb_unavailable_pages()[ basename( $path ) ] ) ) {
		return null;
	}
	$best = null;
	foreach ( rasb_get_bikes() as $bike ) {
		if ( '' !== $path && trim( (string) wp_parse_url( $bike['url'], PHP_URL_PATH ), '/' ) === $path ) {
			return $bike;
		}
		$name = rasb_text_key( preg_replace( '/\(.*?\)/', '', $bike['name'] ) );
		if ( '' !== $key && ( $key === $name || ( strlen( $key ) >= 6 && 0 === strpos( $name, $key ) ) ) ) {
			$best = $best ? $best : $bike;
		}
	}
	if ( $best ) {
		return $best;
	}
	// 0.8.5: the same words in another order, "R" and "Adventure" ignored
	// ("BMW GS 1200" = BMW R 1200 GS; never the GSA: "GS" ≠ "GSA"). The
	// bike with the fewest other words wins.
	$words = static function ( $text ) {
		$w = array_map( 'strtolower', rasb_old_text_words( preg_replace( '/\(.*?\)/', '', (string) $text ) ) );
		return array_values( array_diff( $w, array( 'r', 'adventure' ) ) );
	};
	$want = $words( $title );
	// "BMW GS 1200 Adventure" is the GSA (Adventure).
	if ( preg_match( '/\badventure\b/i', $title ) ) {
		$want = array_map( static function ( $w ) { return 'gs' === $w ? 'gsa' : $w; }, $want );
	}
	if ( count( $want ) < 2 ) {
		return null;
	}
	$extra = PHP_INT_MAX;
	foreach ( rasb_get_bikes() as $bike ) {
		$have = $words( $bike['name'] );
		if ( ! array_diff( $want, $have ) && count( $have ) - count( $want ) < $extra ) {
			$extra = count( $have ) - count( $want );
			$best  = $bike;
		}
	}
	return $best;
}

/**
 * Retired bikes in the bike grids (0.9.0, the developer's review): on by default;
 * Customizer → RASB contact & shop → "Retired bikes in the bike grids"
 * off = their old cards stay plain old text cards (never removed: rule 2).
 *
 * @return bool
 */
function rasb_retired_cards_on() {
	return (bool) get_theme_mod( 'rasb_retired_cards_photo', false ); // 0.9.14: off = one line under the grid (client, 27 Nov 2026).
}

add_action( 'customize_register', 'rasb_retired_cards_customize', 32 );
/**
 * Customizer switch.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function rasb_retired_cards_customize( $wp_customize ) {
	$section = $wp_customize->get_section( 'rasb_contact' ) ? 'rasb_contact' : 'title_tagline';
	$wp_customize->add_setting( 'rasb_retired_cards_photo', array( 'default' => false, 'sanitize_callback' => 'wp_validate_boolean' ) );
	$wp_customize->add_control(
		'rasb_retired_cards_photo',
		array(
			'type'        => 'checkbox',
			'section'     => $section,
			'label'       => __( 'Retired bikes as photo cards', 'rasb' ),
			'description' => __( 'Off (client, 27 Nov 2026): bikes no longer in the fleet are one small line under the bike grid ("No longer in our fleet: Yamaha Fino – … (Learn More)"; NIU: "Not available right now: … See our automatic scooters →"), their old words kept. On: the 0.9.0 photo cards.', 'rasb' ),
		)
	);
}

/**
 * The closest fleet bike to a retired one (0.9.0): Fino / TTX / Mio / NIU →
 * Honda Click 125; KSR → Honda MSX 125; ZL / Z250 → Kawasaki Z250 SL;
 * GS 1250 → BMW R 1200 GS; else the cheapest fleet bike of the same class
 * (the old bike page's class), else the cheapest automatic scooter.
 *
 * @param string $title Old card title.
 * @param string $href  Old card link.
 * @return array|null Fleet bike.
 */
function rasb_retired_similar_bike( $title, $href ) {
	$map  = array(
		'/\b(?:fino|ttx|mio|niu|mqi|nqi)\b/i' => 'rent-honda-click-in-bangkok',
		'/\bksr\b/i'                          => 'rent-honda-msx-in-bangkok',
		'/\b(?:zl|z\s?250)\b/i'               => 'kawasaki-z-250',
		'/\b(?:gs\s*1250|1250\s*gs)\b/i'      => 'rent-bmw-gs-1200-in-bangkok-2',
	);
	$bikes = function_exists( 'rasb_get_bikes' ) ? rasb_get_bikes() : array();
	$slug  = static function ( $bike ) {
		return trim( (string) wp_parse_url( $bike['url'], PHP_URL_PATH ), '/' );
	};
	foreach ( $map as $re => $want ) {
		if ( preg_match( $re, $title . ' ' . $href ) ) {
			foreach ( $bikes as $bike ) {
				if ( $slug( $bike ) === $want ) {
					return $bike;
				}
			}
		}
	}
	$page  = function_exists( 'rasb_page_by_slug' ) ? rasb_page_by_slug( basename( (string) wp_parse_url( $href, PHP_URL_PATH ) ) ) : null;
	$class = 'scooter';
	if ( $page && function_exists( 'rasb_unavailable_pages' ) && isset( rasb_unavailable_pages()[ $page->post_name ]['class'] ) ) {
		$class = rasb_unavailable_pages()[ $page->post_name ]['class'];
	}
	$best = null;
	foreach ( $bikes as $bike ) {
		if ( $class === $bike['class'] && $bike['price_day'] > 0 && ( ! $best || $bike['price_day'] < $best['price_day'] ) ) {
			$best = $bike;
		}
	}
	return $best;
}

/**
 * The old photo of a retired bike (0.9.0): the photo of its old bike page
 * (bike data or featured image), else a Media Library image whose title or
 * file name holds its model word ("fino", "ksr", "zl-250" / "z250",
 * "gs-1250", "niu"…); 0 = none.
 *
 * @param string $title Old card title.
 * @param string $href  Old card link.
 * @return int Attachment ID.
 */
function rasb_retired_bike_photo( $title, $href ) {
	static $cache = array();
	$key = $title . '|' . $href;
	if ( isset( $cache[ $key ] ) ) {
		$GLOBALS['rasb_retired_rejected'][ $title ] = $cache[ $key ][1];
		return $cache[ $key ][0];
	}
	// The model words a photo's file name, title or alt must hold.
	if ( preg_match( '/\b(?:zl|z\s?250)\b/i', $title ) ) {
		$model = '(?:zl|z)[\s_-]?250';
		$terms = array( 'zl-250', 'zl250', 'z250', 'zl 250' );
	} elseif ( preg_match( '/\bgs\s*1250|1250\s*gs/i', $title ) ) {
		$model = '(?:gs[\s_-]?1250|1250[\s_-]?gs)';
		$terms = array( 'gs-1250', '1250-gs', 'gs1250', 'gs 1250' );
	} elseif ( preg_match( '/\b(niu|mqi|nqi)\b/i', $title, $m ) ) {
		$model = '(?:niu|mqi|nqi)';
		$terms = array( strtolower( $m[1] ), 'niu' );
	} else {
		$words = array_values( array_diff( array_map( 'strtolower', rasb_old_text_words( $title ) ), array( 'honda', 'yamaha', 'kawasaki', 'bmw', 'adventure', 'electric', 'scooter', 'the', '125', '150' ) ) );
		$model = $words ? preg_quote( $words[0], '/' ) : '';
		$terms = $words ? array( $words[0] ) : array();
	}
	$candidates = array();
	// 0.9.3: hand-picked whole-bike photos first (developer, Media Library).
	foreach ( rasb_retired_photo_overrides() as $re => $files ) {
		if ( preg_match( $re, $title . ' ' . $href ) ) {
			foreach ( array_keys( $files ) as $file ) {
				$candidates[] = rasb_attachment_by_file( $file );
			}
		}
	}
	$page = '' !== (string) $href && function_exists( 'rasb_page_by_slug' ) ? rasb_page_by_slug( basename( (string) wp_parse_url( $href, PHP_URL_PATH ) ) ) : null;
	if ( $page ) {
		$bike         = function_exists( 'rasb_get_bike' ) ? rasb_get_bike( $page ) : null;
		$candidates[] = (int) ( $bike['photo_id'] ?? 0 );
		$candidates[] = (int) get_post_thumbnail_id( $page );
	}
	global $wpdb;
	foreach ( array_unique( array_filter( $terms, static function ( $t ) { return strlen( $t ) >= 3; } ) ) as $term ) {
		$like       = '%' . $wpdb->esc_like( $term ) . '%';
		$candidates = array_merge( $candidates, array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%%' AND ( post_title LIKE %s OR guid LIKE %s ) ORDER BY ID DESC LIMIT 20", $like, $like ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	$id       = 0;
	$rejected = array();
	foreach ( array_unique( array_filter( $candidates ) ) as $cand ) {
		$why = rasb_retired_photo_reject( $cand, $model );
		if ( '' === $why ) {
			$id = $cand;
			break;
		}
		$rejected[] = wp_basename( (string) get_attached_file( $cand ) ) . ' (' . $why . ')';
	}
	$cache[ $key ]                               = array( $id, $rejected );
	$GLOBALS['rasb_retired_rejected'][ $title ] = $rejected;
	return $id;
}

/**
 * Hand-picked whole-bike photos of retired bikes (0.9.3, developer, Media
 * Library), in order of preference: model regex => upload path => flags.
 * 'flip' (0.9.6): mirrored so the bike faces right (front wheel on the
 * right) like every fleet photo; only for photos without text.
 *
 * @return array<string,array<string,array>>
 */
function rasb_retired_photo_overrides() {
	return array(
		'/\bfino\b/i' => array(
			'2021/05/fino-2-1.jpg'                          => array( 'flip' => true ), // Faces left (developer, 0.9.6).
			'2021/05/aa926e9355133e1036b5c9a5c2f76969.jpg' => array(),
			'2021/05/fino-1.jpg'                            => array(),
			'2021/05/fino-2.jpg'                            => array(),
		),
		// 0.9.33 (client, 30 Nov 2026): the Thai pages found no photo by the
		// search; hand-picked like Fino, so EN and TH show the same photo.
		'/\bttx\b/i' => array(
			'2021/05/ge5579582373962042833.jpg' => array(), // Media 4778.
		),
		'/\bksr\b/i' => array(
			'2021/05/unnamed-1.jpg' => array(), // Media 4297.
		),
		// Only the OLD Mio page (its address), never the fleet /yamaha-mio-125/.
		'#/rent-yamaha-mio-in-bangkok(?:/|\?|\s|$)#i' => array(
			'2026/11/yamaha-mio-125-side.jpg' => array(), // Media 8440.
		),
	);
}

/**
 * Is this retired-card photo mirrored (override flag 'flip')?
 *
 * @param int $id Attachment ID.
 * @return bool
 */
function rasb_retired_photo_flipped( $id ) {
	$file = (string) get_post_meta( $id, '_wp_attached_file', true );
	foreach ( rasb_retired_photo_overrides() as $files ) {
		if ( ! empty( $files[ $file ]['flip'] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Old photos never used on a retired bike card (close-ups the automatic
 * rule cannot see): upload paths.
 *
 * @return string[]
 */
function rasb_retired_photo_blocked() {
	return array( '2021/05/1-82.jpg' ); // Fino speedometer close-up ("rent Yamaha Fino").
}

/**
 * Attachment ID of an upload path ("2021/05/fino-2-1.jpg"), 0 = none.
 *
 * @param string $file Path under uploads.
 * @return int
 */
function rasb_attachment_by_file( $file ) {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s LIMIT 1", $file ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Why an old photo is not used on a retired bike card (0.9.1, developer: the
 * Fino card showed a dashboard close-up), '' = fine. Only a whole bike:
 * landscape (wider than high), the model in its file name, title or alt,
 * and no close-up word (dashboard, speedometer, engine, seat, wheel…).
 *
 * @param int    $id    Attachment ID.
 * @param string $model Model regex part ('' = no model check).
 * @return string Reason, or ''.
 */
function rasb_retired_photo_reject( $id, $model ) {
	if ( function_exists( 'wp_attachment_is_image' ) && ! wp_attachment_is_image( $id ) ) {
		return 'not an image';
	}
	$path = (string) get_attached_file( $id );
	if ( '' !== $path && ! is_file( $path ) ) {
		return 'file missing (404)'; // 0.9.13.
	}
	$file = (string) get_post_meta( $id, '_wp_attached_file', true );
	if ( in_array( $file, rasb_retired_photo_blocked(), true ) ) {
		return 'not a whole bike (blocked)';
	}
	foreach ( rasb_retired_photo_overrides() as $files ) {
		if ( isset( $files[ $file ] ) ) {
			return ''; // Hand-picked: used as it is.
		}
	}
	$meta = function_exists( 'wp_get_attachment_metadata' ) ? (array) wp_get_attachment_metadata( $id ) : array();
	$w    = (int) ( $meta['width'] ?? 0 );
	$h    = (int) ( $meta['height'] ?? 0 );
	if ( ! $w || ! $h || $w <= $h ) {
		return 'not landscape';
	}
	$text = strtolower( wp_basename( (string) get_attached_file( $id ) ) . ' ' . get_the_title( $id ) . ' ' . get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	$text = preg_replace( '/[-_.]+/', ' ', $text );
	if ( '' !== $model && ! preg_match( '/' . $model . '/i', $text ) ) {
		return 'model name not in file name, title or alt';
	}
	if ( preg_match( '/\b(?:dash(?:board)?|speedo(?:meter)?|meter|gauge|display|console|cockpit|engine|motor\s?detail|seat|wheel|tyre|tire|brake|mirror|headlight|lamp|key|helmet|detail|close\s?up|closeup|interior|storage|trunk|handle(?:bar)?s?|logo|badge|exhaust|charger|battery|plug)\b/i', $text, $m ) ) {
		return 'close-up: ' . $m[0];
	}
	return '';
}

/**
 * Retired bikes of an old bike list as ONE small line under the grid
 * (0.9.14, client 27 Nov 2026), instead of cards. Each: the old name linking
 * to its old page, " – " the old tagline, "(Learn More)" (the old link
 * words, same link). Labels: Fino, KSR, ZL 250, TTX and the old Mio → "No
 * longer in our fleet:"; NIU (they may come back) → "Not available right
 * now:" … "See our automatic scooters →"; any other → "See also:". All old
 * words stay (word check + 0 other).
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param DOMElement  $after  The grid the line goes under.
 * @param array       $groups Card groups (title, text, link).
 */
function rasb_lay_gone_line( $dom, $root, $after, $groups ) {
	$kinds = array();
	foreach ( $groups as $g ) {
		$a    = rasb_lay_lone_link( $g['link'] );
		$href = $a ? (string) $a->getAttribute( 'href' ) : '';
		$key  = rasb_lay_text( $g['title'] ) . ' ' . $href;
		$kind = preg_match( '/\b(?:niu|mqi|nqi)\b/i', $key ) ? 'niu' : ( preg_match( '/\b(?:fino|ksr|zl|z\s?-?250|ttx|mio)\b/i', $key ) ? 'gone' : 'other' );
		$kinds[ $kind ][] = array( $g, $href );
	}
	$labels = array(
		'gone'  => __( 'No longer in our fleet:', 'rasb' ),
		'niu'   => __( 'Not available right now:', 'rasb' ),
		'other' => __( 'See also:', 'rasb' ),
	);
	$anchor = $after;
	// 0.9.22 (client, 27 Nov 2026): any other unmatched card (BMW GS 1250
	// Adventure) is not shown at all: a hidden claim (word check).
	foreach ( $kinds['other'] ?? array() as $pair ) {
		$g    = $pair[0];
		$text = implode( ' – ', array_filter( array( rasb_lay_text( $g['title'] ), $g['text'] ? rasb_lay_text( $g['text'] ) : '', $g['link'] ? rasb_lay_text( $g['link'] ) : '' ) ) );
		if ( function_exists( 'rasb_hidden_claims_log' ) ) {
			rasb_hidden_claims_log( $text, 'Old bike card not in the fleet (BMW GS 1250 Adventure)' );
		}
		foreach ( array( 'title', 'text', 'link' ) as $part ) {
			if ( $g[ $part ] && $g[ $part ]->parentNode ) {
				rasb_lay_remove( $g[ $part ], $root );
			}
		}
	}
	unset( $kinds['other'] );
	foreach ( array( 'gone', 'niu', 'other' ) as $kind ) {
		if ( empty( $kinds[ $kind ] ) ) {
			continue;
		}
		$p = $dom->createElement( 'p' );
		$p->setAttribute( 'class', 'fleet-gone fleet-gone--old fleet-gone--' . $kind );
		$anchor->parentNode->insertBefore( $p, $anchor->nextSibling );
		$anchor = $p;
		$label  = $dom->createElement( 'span' );
		$label->setAttribute( 'class', 'fleet-gone__label' );
		$label->appendChild( $dom->createTextNode( $labels[ $kind ] ) );
		$p->appendChild( $label );
		foreach ( $kinds[ $kind ] as $n => $pair ) {
			list( $g, $href ) = $pair;
			$p->appendChild( $dom->createTextNode( $n ? ' · ' : ' ' ) );
			$name = $dom->createElement( 'a' );
			$name->setAttribute( 'href', $href );
			$name->setAttribute( 'data-no-translation', '' ); // Bike names stay English.
			foreach ( iterator_to_array( $g['title']->childNodes ) as $c ) {
				$name->appendChild( $c );
			}
			$p->appendChild( $name );
			if ( $g['text'] ) {
				$p->appendChild( $dom->createTextNode( ' – ' ) );
				$tag = $dom->createElement( 'span' );
				$tag->setAttribute( 'class', 'fleet-gone__tagline' );
				foreach ( iterator_to_array( $g['text']->childNodes ) as $c ) {
					$tag->appendChild( $c );
				}
				$p->appendChild( $tag );
			}
			$a = rasb_lay_lone_link( $g['link'] );
			if ( $a ) {
				$a->removeAttribute( 'class' );
				$p->appendChild( $dom->createTextNode( ' (' ) );
				$p->appendChild( $a );
				$p->appendChild( $dom->createTextNode( ')' ) );
			}
			foreach ( array( 'title', 'text', 'link' ) as $part ) {
				if ( $g[ $part ] && $g[ $part ]->parentNode ) {
					rasb_lay_remove( $g[ $part ], $root );
				}
			}
		}
		if ( 'niu' === $kind ) {
			$p->appendChild( $dom->createTextNode( '. ' ) );
			$more = $dom->createElement( 'a' );
			$more->setAttribute( 'class', 'fleet-gone__more' );
			$more->setAttribute( 'href', function_exists( 'rasb_category_page_url' ) ? rasb_category_page_url( 'scooter' ) : '/' );
			$more->appendChild( $dom->createTextNode( __( 'See our automatic scooters', 'rasb' ) . ' →' ) );
			$p->appendChild( $more );
		}
	}
}

/**
 * An unmatched old bike list card in the bike grid (0.8.8; 0.9.0: photo,
 * "No longer in our fleet" badge, similar fleet bike): same frame as the
 * fleet cards; the old name, tagline and link stay.
 *
 * @param DOMDocument $dom  Document.
 * @param DOMNode     $root Root.
 * @param array       $g    Group (title, text, link).
 * @return DOMElement li.
 */
function rasb_lay_old_bike_card( $dom, $root, $g ) {
	$title = rasb_lay_text( $g['title'] );
	$a     = rasb_lay_lone_link( $g['link'] );
	$href  = $a ? (string) $a->getAttribute( 'href' ) : '';
	$li    = $dom->createElement( 'li' );
	$li->setAttribute( 'class', 'bike-card bike-card--compact bike-card--old' );
	$photo = function_exists( 'wp_get_attachment_image' ) ? rasb_retired_bike_photo( $title, $href ) : 0;
	if ( $photo ) {
		$li->appendChild( rasb_lay_fragment( $dom, '<span class="bike-card__media bike-card__media--old"><span class="bike-card__floor"></span><span class="bike-card__photo">' . wp_get_attachment_image( $photo, 'medium_large', false, array_merge( array( 'alt' => $title, 'loading' => 'lazy', 'decoding' => 'async', 'data-no-translation' => '' ), rasb_retired_photo_flipped( $photo ) ? array( 'class' => 'attachment-medium_large size-medium_large is-flipped' ) : array() ) ) . '</span></span>' ) );
		$GLOBALS['rasb_retired_photos'][ $title ] = wp_basename( (string) get_attached_file( $photo ) ) . ( rasb_retired_photo_flipped( $photo ) ? ' (mirrored)' : '' );
	} else {
		$li->appendChild( rasb_lay_fragment( $dom, '<span class="bike-card__media bike-card__media--none" aria-hidden="true">' . ( function_exists( 'rasb_icon' ) ? rasb_icon( 'bike' ) : '' ) . '</span>' ) );
		$GLOBALS['rasb_retired_photos'][ $title ] = '';
	}
	$body = $dom->createElement( 'div' );
	$body->setAttribute( 'class', 'bike-card__body' );
	$li->appendChild( $body );
	$body->appendChild( rasb_lay_wrap_children( $dom, 'h3', 'bike-card__name', $g['title'] ) );
	rasb_lay_remove( $g['title'], $root );
	if ( $g['text'] ) {
		$body->appendChild( rasb_lay_wrap_children( $dom, 'p', 'bike-card__tagline', $g['text'] ) );
		rasb_lay_remove( $g['text'], $root );
	}
	// Instead of a price: the badge and the closest fleet bike.
	$similar = rasb_retired_similar_bike( $title, $href );
	$html    = '<p class="bike-card__retired"><span class="bike-card__badge">' . esc_html__( 'No longer in our fleet', 'rasb' ) . '</span></p>';
	if ( $similar ) {
		/* translators: 1: bike name (link), 2: price per day. */
		$html .= '<p class="bike-card__similar">' . sprintf( esc_html__( 'Similar: %1$s %2$s / day', 'rasb' ), '<a href="' . esc_url( $similar['url'] ) . '" data-no-translation>' . esc_html( $similar['name'] ) . '</a>', '<b data-no-translation>' . esc_html( rasb_price( $similar['price_day'] ) ) . '</b>' ) . '</p>';
	}
	$frag = rasb_lay_fragment( $dom, $html );
	while ( $frag->firstChild ) {
		$body->appendChild( $frag->firstChild );
	}
	$a->setAttribute( 'class', 'btn btn--soft btn--sm' );
	$actions = $dom->createElement( 'div' );
	$actions->setAttribute( 'class', 'bike-card__actions' );
	$body->appendChild( $actions );
	$link = $g['link'];
	$actions->appendChild( $a );
	if ( $link !== $a && $link->parentNode ) {
		rasb_lay_remove( $link, $root );
	}
	return $li;
}

/**
 * Old testimonials (photo + name + review) → review cards, 2 columns:
 * a round avatar, the name and the review text (0.8.8).
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $groups Groups.
 */
function rasb_lay_review_cards( $dom, $root, $groups ) {
	$grid = $dom->createElement( 'div' );
	$grid->setAttribute( 'class', 'old-reviews' );
	rasb_lay_before( $grid, $groups[0]['media'] );
	foreach ( $groups as $g ) {
		$card = $dom->createElement( 'figure' );
		$card->setAttribute( 'class', 'old-review' );
		$grid->appendChild( $card );
		$quote = rasb_lay_wrap_children( $dom, 'blockquote', 'old-review__text', $g['text'] );
		rasb_lay_remove( $g['text'], $root );
		$card->appendChild( $quote );
		$cap = $dom->createElement( 'figcaption' );
		$cap->setAttribute( 'class', 'old-review__who' );
		$card->appendChild( $cap );
		$img = 'img' === $g['media']->nodeName ? $g['media'] : $g['media']->getElementsByTagName( 'img' )->item( 0 );
		if ( $img ) {
			$img->setAttribute( 'class', trim( $img->getAttribute( 'class' ) . ' old-review__avatar' ) );
			$cap->appendChild( $img );
			$card->setAttribute( 'class', 'old-review old-review--photo' ); // 0.9.6: square photo + name beside it.
		} else {
			$cap->appendChild( rasb_lay_review_initials( $dom, rasb_lay_text( $g['title'] ) ) );
		}
		if ( $g['media']->parentNode && $g['media'] !== $img ) {
			rasb_lay_remove( $g['media'], $root );
		}
		$name = rasb_lay_wrap_children( $dom, 'b', 'old-review__name', $g['title'] );
		$name->setAttribute( 'data-no-translation', '' ); // Customers' names are never translated.
		$cap->appendChild( $name );
		rasb_lay_remove( $g['title'], $root );
	}
}

/**
 * A person's name ("Rayan Varghese"): 1–4 capitalised words, none of them
 * a rental / bike word ("Automatic Scooters" is a class, not a person).
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_lay_is_person( $text ) {
	$text = trim( (string) $text );
	if ( ! preg_match( '/^\p{Lu}[\p{L}\'’.-]+(?:\s+\p{Lu}[\p{L}\'’.-]+){0,3}$/u', $text ) ) {
		return false;
	}
	return ! preg_match( '/\b(?:scooters?|bikes?|motor\w*|touring|manual|automatic|city|big|rentals?|bangkok|thailand|honda|yamaha|kawasaki|bmw|niu|our|services?|shop|lessons?|driving|riding|helmets?|gloves|holder|charger|location|insurance|faq|contact|about|why|what|how|the|book|booking|now|call|today|whatsapp|click|here|more|learn|read|reserve|rent|price|prices|visit|us|info|home|page|view|all|see|get|quote|free|best|top|online|email|message|chat|order|start|join|go)\b/iu', $text );
}

/**
 * Reviews written as <cite>Name + star icons</cite> followed by their text
 * (0.9.10, Riding Lessons page): every <cite> starts a review card. The
 * name is the cite's text, its <i> icons are the stars (drawn by CSS, never
 * page text), the text up to the next cite is the quote. A link before the
 * first cite ("Book your driving lesson") is no review: it becomes the
 * primary button above the reviews. Photos: one directly before a cite is
 * that review's; any other is the photo of the review it sits in; a second
 * photo for the same review is not guessed (kept under the reviews).
 * Consecutive blocks with cites make one list. Same words.
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $result Result.
 */
function rasb_lay_cite_reviews( $dom, $root, &$result ) {
	$blocks = array( 'p', 'div', 'blockquote', 'li', 'figure', 'section', 'td' );
	$xp     = new DOMXPath( $dom );
	// The deepest blocks holding a cite.
	$holders = array();
	foreach ( iterator_to_array( $xp->query( './/cite', $root ) ) as $cite ) {
		for ( $b = $cite->parentNode; $b && $b !== $root && ! ( $b instanceof DOMElement && in_array( $b->nodeName, $blocks, true ) ); $b = $b->parentNode ) {
			continue;
		}
		if ( $b && $b !== $root && ! in_array( $b, $holders, true ) ) {
			$holders[] = $b;
		}
	}
	$done = array();
	foreach ( $holders as $start ) {
		if ( in_array( $start, $done, true ) || ! $start->parentNode ) {
			continue;
		}
		// The run: this block, then next sibling blocks with a cite, or the
		// quote paragraph(s) of a cite standing alone, or a photo between.
		$run = array( $start );
		for ( $n = rasb_lay_next_el( $start ); $n; $n = rasb_lay_next_el( $n ) ) {
			$has_cite = (bool) $n->getElementsByTagName( 'cite' )->length;
			$is_text  = in_array( $n->nodeName, array( 'p', 'blockquote' ), true ) && '' !== rasb_norm_text( $n->textContent );
			$is_photo = '' === rasb_norm_text( $n->textContent ) && ( 'img' === $n->nodeName || $n->getElementsByTagName( 'img' )->length );
			$after    = rasb_lay_next_el( $n );
			if ( $has_cite || ( $is_text && rasb_lay_cite_needs_quote( $run ) ) || ( $is_photo && $after && $after->getElementsByTagName( 'cite' )->length ) ) {
				$run[] = $n;
				continue;
			}
			break;
		}
		$atoms = array();
		$seps  = array(); // Line breaks standing for a block edge.
		foreach ( $run as $i => $blk ) {
			if ( $i ) {
				$seps[]  = $dom->createElement( 'br' );
				$atoms[] = end( $seps );
			}
			if ( 'img' === $blk->nodeName ) {
				$atoms[] = $blk;
			} else {
				rasb_lay_cite_atoms( $blk, $atoms );
			}
		}
		// Segments: lead (before the first cite), then one per cite.
		$lead    = array();
		$reviews = array();
		foreach ( $atoms as $a ) {
			if ( $a instanceof DOMElement && 'cite' === $a->nodeName ) {
				$reviews[] = array( 'cite' => $a, 'atoms' => array(), 'img' => null );
				continue;
			}
			if ( $reviews ) {
				$reviews[ count( $reviews ) - 1 ]['atoms'][] = $a;
			} else {
				$lead[] = $a;
			}
		}
		$ok = (bool) $reviews;
		foreach ( $reviews as $r ) {
			$name = rasb_norm_text( $r['cite']->textContent );
			if ( '' === $name || mb_strlen( $name ) > 60 || rasb_lay_quote_words( array( array_filter( $r['atoms'], 'rasb_lay_atom_is_text' ) ) ) < 4 ) {
				$ok = false;
			}
		}
		if ( ! $ok ) {
			continue;
		}
		$done = array_merge( $done, $run );
		// Photos.
		$spare = array();
		$seq   = array_merge( array( array( -1, $lead ) ), array_map( null, array_keys( $reviews ), array_column( $reviews, 'atoms' ) ) );
		foreach ( $seq as $pair ) {
			list( $k, $list ) = $pair;
			foreach ( $list as $j => $a ) {
				if ( ! rasb_lay_atom_is_photo( $a ) ) {
					continue;
				}
				// Text after it, up to the next cite or the block's edge?
				$text_after = false;
				$edge_after = false;
				foreach ( array_slice( $list, $j + 1 ) as $b ) {
					if ( in_array( $b, $seps, true ) ) {
						$edge_after = true;
						break;
					}
					if ( rasb_lay_atom_is_text( $b ) && '' !== rasb_norm_text( $b->textContent ) ) {
						$text_after = true;
						break;
					}
				}
				// Text before it in its own block?
				$text_before = false;
				for ( $b = $j - 1; $b >= 0; $b-- ) {
					if ( in_array( $list[ $b ], $seps, true ) ) {
						break;
					}
					if ( rasb_lay_atom_is_text( $list[ $b ] ) && '' !== rasb_norm_text( $list[ $b ]->textContent ) ) {
						$text_before = true;
						break;
					}
				}
				// 0.9.11: the photo's alt names its reviewer ("Koko Maung"): that review's, first.
				$img_el = 'img' === $a->nodeName ? $a : $a->getElementsByTagName( 'img' )->item( 0 );
				$alt    = $img_el ? rasb_text_key( (string) $img_el->getAttribute( 'alt' ) ) : '';
				$by_alt = null;
				if ( '' !== $alt ) {
					foreach ( $reviews as $ri => $rv ) {
						$nm = rasb_text_key( $rv['cite']->textContent );
						if ( '' !== $nm && ( $alt === $nm || false !== strpos( ' ' . $alt . ' ', ' ' . $nm . ' ' ) ) ) {
							$by_alt = $ri;
							break;
						}
					}
				}
				if ( null !== $by_alt ) {
					$target = $by_alt;
				} elseif ( ! $text_after && ! $edge_after ) {
					$target = isset( $reviews[ $k + 1 ] ) ? $k + 1 : $k; // Right before a cite (same block): that cite's.
				} elseif ( $edge_after && ! $text_before ) {
					$target = isset( $reviews[ $k + 1 ] ) ? $k + 1 : $k; // A photo block of its own: the next cite's.
				} else {
					$target = $k; // At the end of / inside a review's text: that review's.
				}
				if ( $target >= 0 && ! $reviews[ $target ]['img'] ) {
					$reviews[ $target ]['img'] = $a;
				} else {
					$spare[] = $a;
				}
			}
		}
		// Build: CTA button(s), the cards, then spare photos and lead text.
		$grid = $dom->createElement( 'div' );
		$grid->setAttribute( 'class', 'old-reviews old-reviews--cite' );
		$prev = rasb_lay_prev_el( $start );
		if ( $prev && 'div' === $prev->nodeName && false !== strpos( ' ' . $prev->getAttribute( 'class' ) . ' ', ' old-reviews ' ) ) {
			$grid = $prev; // Joins the reviews just before (one list).
		} else {
			rasb_lay_before( $grid, $start );
		}
		$links = array();
		$rest  = array();
		foreach ( $lead as $a ) {
			if ( $a instanceof DOMElement && 'a' === $a->nodeName && ! rasb_lay_atom_is_photo( $a ) ) {
				$links[] = $a;
			} elseif ( ! rasb_lay_atom_is_photo( $a ) ) {
				$rest[] = $a;
			}
		}
		// A link alone in the block just before the reviews: the same button.
		$before = rasb_lay_prev_el( $grid );
		if ( $before && ! $before->getElementsByTagName( 'cite' )->length && rasb_lay_lone_link( $before ) && ! preg_match( '/^(?:mailto|tel):/i', rasb_lay_lone_link( $before )->getAttribute( 'href' ) ) ) {
			$links[] = rasb_lay_lone_link( $before );
			if ( $before !== end( $links ) ) {
				rasb_lay_remove( $before, $root );
			}
		}
		if ( $links ) {
			$row = $dom->createElement( 'p' );
			$row->setAttribute( 'class', 'old-buttons old-buttons--cta' );
			// Above the reviews' heading, when there is one right before.
			$anchor = $grid;
			$h      = rasb_lay_prev_el( $grid );
			if ( $h && rasb_lay_is_heading( $h ) ) {
				$anchor = $h;
			}
			rasb_lay_before( $row, $anchor );
			foreach ( $links as $a ) {
				foreach ( iterator_to_array( $a->getElementsByTagName( 'br' ) ) as $br ) {
					$br->parentNode->removeChild( $br );
				}
				foreach ( iterator_to_array( $a->childNodes ) as $c ) {
					if ( $c instanceof DOMText ) {
						$c->nodeValue = trim( preg_replace( '/\s+/u', ' ', $c->nodeValue ) );
					}
				}
				$a->setAttribute( 'class', 'btn btn--primary' );
				$row->appendChild( $a );
			}
		}
		if ( '' !== rasb_norm_text( implode( ' ', array_map( static function ( $n ) { return $n->textContent; }, $rest ) ) ) ) {
			$p = $dom->createElement( 'p' );
			rasb_lay_before( $p, $grid );
			foreach ( $rest as $a ) {
				$p->appendChild( $a );
			}
		}
		foreach ( $reviews as $r ) {
			$card = $dom->createElement( 'figure' );
			$card->setAttribute( 'class', 'old-review' . ( $r['img'] ? ' old-review--photo' : '' ) );
			$grid->appendChild( $card );
			$stars = $r['cite']->getElementsByTagName( 'i' )->length;
			if ( $stars ) {
				$st = $dom->createElement( 'span' );
				$st->setAttribute( 'class', 'old-review__stars' );
				$st->setAttribute( 'aria-hidden', 'true' );
				$st->setAttribute( 'data-stars', (string) min( 5, $stars ) );
				$card->appendChild( $st );
			}
			$quote = $dom->createElement( 'blockquote' );
			$quote->setAttribute( 'class', 'old-review__text' );
			$card->appendChild( $quote );
			$parts = array_values( array_filter( $r['atoms'], 'rasb_lay_atom_is_text' ) );
			// No line breaks at the start or end of a quote.
			while ( $parts && rasb_lay_atom_blank( $parts[0] ) ) {
				array_shift( $parts );
			}
			while ( $parts && rasb_lay_atom_blank( end( $parts ) ) ) {
				array_pop( $parts );
			}
			foreach ( $parts as $a ) {
				$quote->appendChild( $a );
			}
			$cap = $dom->createElement( 'figcaption' );
			$cap->setAttribute( 'class', 'old-review__who' );
			$card->appendChild( $cap );
			if ( $r['img'] ) {
				$img = 'img' === $r['img']->nodeName ? $r['img'] : $r['img']->getElementsByTagName( 'img' )->item( 0 );
				$img->setAttribute( 'class', trim( $img->getAttribute( 'class' ) . ' old-review__avatar' ) );
				$cap->appendChild( $img );
			} else {
				$cap->appendChild( rasb_lay_review_initials( $dom, rasb_norm_text( $r['cite']->textContent ) ) );
			}
			$name = $dom->createElement( 'b' );
			$name->setAttribute( 'class', 'old-review__name' );
			$name->setAttribute( 'data-no-translation', '' );
			foreach ( iterator_to_array( $r['cite']->childNodes ) as $c ) {
				if ( ! ( $c instanceof DOMElement && 'i' === $c->nodeName && '' === trim( $c->textContent ) ) ) {
					$name->appendChild( $c );
				}
			}
			$cap->appendChild( $name );
		}
		if ( $spare ) {
			$p = $dom->createElement( 'p' );
			// 0.9.12: big photos (full column width; 2 columns when several),
			// sizes so the browser takes a large file from srcset.
			$p->setAttribute( 'class', 'old-reviews__photos' . ( count( $spare ) > 1 ? ' old-reviews__photos--grid' : '' ) );
			$grid->parentNode->insertBefore( $p, $grid->nextSibling );
			foreach ( $spare as $a ) {
				$p->appendChild( $a );
				$im = 'img' === $a->nodeName ? $a : $a->getElementsByTagName( 'img' )->item( 0 );
				if ( $im ) {
					$im->setAttribute( 'sizes', count( $spare ) > 1 ? '(max-width: 599px) 100vw, 400px' : '(max-width: 899px) 100vw, 800px' );
					$im->setAttribute( 'decoding', 'async' );
				}
			}
		}
		foreach ( $run as $blk ) {
			if ( $blk->parentNode ) {
				rasb_lay_remove( $blk, $root );
			}
		}
		$result['layouts'][] = 'cite_reviews';
	}
}

/**
 * Does the last cite of a run still need its quote (fewer than 4 words after it)?
 *
 * @param DOMElement[] $run Blocks.
 * @return bool
 */
function rasb_lay_cite_needs_quote( $run ) {
	$atoms = array();
	foreach ( $run as $blk ) {
		rasb_lay_cite_atoms( $blk, $atoms );
	}
	$after = array();
	foreach ( $atoms as $a ) {
		if ( $a instanceof DOMElement && 'cite' === $a->nodeName ) {
			$after = array();
			continue;
		}
		$after[] = $a;
	}
	return rasb_lay_quote_words( array( array_filter( $after, 'rasb_lay_atom_is_text' ) ) ) < 4;
}

/**
 * A block's content as a flat list: text, <br>, <a>, <img>, <cite> and
 * blocks; inline wrappers holding a cite or a photo are opened.
 *
 * @param DOMNode $node  Node.
 * @param array   $atoms Atoms (by reference).
 */
function rasb_lay_cite_atoms( $node, &$atoms ) {
	foreach ( iterator_to_array( $node->childNodes ) as $c ) {
		if ( $c instanceof DOMElement && in_array( $c->nodeName, array( 'span', 'strong', 'b', 'em', 'u', 'small', 'font', 'label', 'div', 'p' ), true ) && ( $c->getElementsByTagName( 'cite' )->length || ( 'div' === $c->nodeName || 'p' === $c->nodeName ) ) ) {
			if ( in_array( $c->nodeName, array( 'div', 'p' ), true ) && $atoms ) {
				$atoms[] = $node->ownerDocument->createElement( 'br' );
			}
			rasb_lay_cite_atoms( $c, $atoms );
			continue;
		}
		if ( $c instanceof DOMText || $c instanceof DOMElement ) {
			$atoms[] = $c;
		}
	}
}

/**
 * Is an atom a photo (an <img>, or an element holding only an image)?
 *
 * @param DOMNode $a Atom.
 * @return bool
 */
function rasb_lay_atom_is_photo( $a ) {
	return $a instanceof DOMElement && ( 'img' === $a->nodeName || ( '' === rasb_norm_text( $a->textContent ) && $a->getElementsByTagName( 'img' )->length ) );
}

/**
 * Is an atom quote content (text, inline tags, line breaks; not a photo)?
 *
 * @param DOMNode $a Atom.
 * @return bool
 */
function rasb_lay_atom_is_text( $a ) {
	return ! rasb_lay_atom_is_photo( $a ) && ( $a instanceof DOMText || $a instanceof DOMElement );
}

/**
 * Is an atom a line break or blank text?
 *
 * @param DOMNode $a Atom.
 * @return bool
 */
function rasb_lay_atom_blank( $a ) {
	return ( $a instanceof DOMElement && 'br' === $a->nodeName ) || ( $a instanceof DOMText && '' === trim( $a->nodeValue ) );
}

/**
 * Next / previous element sibling (whitespace skipped).
 *
 * @param DOMNode $n Node.
 * @return DOMElement|null
 */
function rasb_lay_next_el( $n ) {
	for ( $s = $n->nextSibling; $s; $s = $s->nextSibling ) {
		if ( $s instanceof DOMElement ) {
			return $s;
		}
		if ( $s instanceof DOMText && '' !== trim( $s->nodeValue ) ) {
			return null;
		}
	}
	return null;
}

/**
 * Previous element sibling (whitespace skipped).
 *
 * @param DOMNode $n Node.
 * @return DOMElement|null
 */
function rasb_lay_prev_el( $n ) {
	for ( $s = $n->previousSibling; $s; $s = $s->previousSibling ) {
		if ( $s instanceof DOMElement ) {
			return $s;
		}
		if ( $s instanceof DOMText && '' !== trim( $s->nodeValue ) ) {
			return null;
		}
	}
	return null;
}

/**
 * Old images whose file is missing in this site's uploads (404) are not
 * shown (0.9.13), with their link / figure when that holds nothing else.
 * Listed in $GLOBALS['rasb_missing_images'] (Tools → Page word check).
 * Images have no counted words.
 *
 * @param DOMNode $root Root.
 */
function rasb_lay_drop_missing_images( $root ) {
	if ( ! function_exists( 'rasb_upload_url_exists' ) ) {
		return;
	}
	foreach ( iterator_to_array( $root->getElementsByTagName( 'img' ) ) as $img ) {
		$src = trim( (string) $img->getAttribute( 'src' ) );
		if ( '' === $src || 0 === stripos( $src, 'data:' ) || rasb_upload_url_exists( $src ) ) {
			continue;
		}
		$GLOBALS['rasb_missing_images'][] = $src;
		$box = $img;
		while ( $box->parentNode && $box->parentNode !== $root && in_array( $box->parentNode->nodeName, array( 'a', 'figure', 'picture', 'span' ), true ) && '' === rasb_norm_text( $box->parentNode->textContent ) && 1 === $box->parentNode->getElementsByTagName( 'img' )->length ) {
			$box = $box->parentNode;
		}
		if ( $box->parentNode ) {
			$box->parentNode->removeChild( $box );
		}
	}
}

/**
 * A phone number glued to an e-mail ("+66905423035contact@rentascooter
 * bangkok.com", one link or plain text, 0.9.13 Contact page: it made the
 * phone page scroll sideways) → a tel: link and a mailto: link, each on
 * its own line. Two such links with nothing between them get a line break.
 * Same words.
 *
 * @param DOMDocument $dom  Document.
 * @param DOMNode     $root Root.
 */
function rasb_lay_split_phone_email( $dom, $root ) {
	$re = '/(\+?\d[\d\s().-]{6,}\d)\s*([\w.+-]*[a-z][\w.+-]*@[\w-]+(?:\.[\w-]+)+)|([\w.+-]+@[\w-]+(?:\.[\w-]+)*\.[a-z]{2,})(\+?\d[\d\s().-]{6,}\d)/i';
	$links = static function ( $phone, $email ) use ( $dom ) {
		$frag = $dom->createDocumentFragment();
		$tel  = $dom->createElement( 'a', htmlspecialchars( $phone, ENT_QUOTES ) );
		$tel->setAttribute( 'href', 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) );
		$tel->setAttribute( 'data-no-translation', '' );
		$mail = $dom->createElement( 'a', htmlspecialchars( $email, ENT_QUOTES ) );
		$mail->setAttribute( 'href', 'mailto:' . $email );
		$mail->setAttribute( 'data-no-translation', '' );
		$frag->appendChild( $tel );
		$frag->appendChild( $dom->createElement( 'br' ) );
		$frag->appendChild( $mail );
		return $frag;
	};
	// 1. One link holding both.
	foreach ( iterator_to_array( $root->getElementsByTagName( 'a' ) ) as $a ) {
		$t = rasb_norm_text( $a->textContent );
		if ( $a->parentNode && preg_match( '/^' . trim( $re, '/i' ) . '$/i', $t, $m ) ) {
			$phone = '' !== ( $m[1] ?? '' ) ? $m[1] : $m[4];
			$email = '' !== ( $m[2] ?? '' ) ? $m[2] : $m[3];
			$a->parentNode->replaceChild( $links( trim( $phone ), trim( $email ) ), $a );
		}
	}
	// 2. Plain text.
	foreach ( iterator_to_array( ( new DOMXPath( $dom ) )->query( './/text()[not(ancestor::a)]', $root ) ) as $text ) {
		$v = $text->nodeValue;
		if ( ! preg_match( $re, $v, $m, PREG_OFFSET_CAPTURE ) ) {
			continue;
		}
		$phone = '' !== ( $m[1][0] ?? '' ) ? $m[1][0] : $m[4][0];
		$email = '' !== ( $m[2][0] ?? '' ) ? $m[2][0] : $m[3][0];
		$frag  = $dom->createDocumentFragment();
		$frag->appendChild( $dom->createTextNode( substr( $v, 0, $m[0][1] ) ) );
		$frag->appendChild( $links( trim( $phone ), trim( $email ) ) );
		$frag->appendChild( $dom->createTextNode( substr( $v, $m[0][1] + strlen( $m[0][0] ) ) ) );
		$text->parentNode->replaceChild( $frag, $text );
	}
	// 3. tel: and mailto: links side by side with nothing between.
	foreach ( iterator_to_array( $root->getElementsByTagName( 'a' ) ) as $a ) {
		$next = $a->nextSibling;
		if ( $next instanceof DOMElement && 'a' === $next->nodeName && preg_match( '/^(?:tel|mailto):/i', $a->getAttribute( 'href' ) ) && preg_match( '/^(?:tel|mailto):/i', $next->getAttribute( 'href' ) ) ) {
			$a->parentNode->insertBefore( $dom->createElement( 'br' ), $next );
		}
	}
}

/**
 * Words of review text lines that are not inside a link (0.9.9: a review
 * needs real quote text; "Book your driving lesson" alone is a link, not a
 * review).
 *
 * @param array $lines Lines (arrays of nodes).
 * @return int
 */
function rasb_lay_quote_words( $lines ) {
	$text = '';
	foreach ( $lines as $line ) {
		foreach ( $line as $n ) {
			if ( $n instanceof DOMElement && 'a' === $n->nodeName ) {
				continue;
			}
			$copy = $n->cloneNode( true );
			if ( $copy instanceof DOMElement ) {
				foreach ( iterator_to_array( $copy->getElementsByTagName( 'a' ) ) as $a ) {
					$a->parentNode->removeChild( $a );
				}
			}
			$text .= ' ' . $copy->textContent;
		}
	}
	return count( preg_split( '/\s+/u', trim( rasb_norm_text( $text ) ), -1, PREG_SPLIT_NO_EMPTY ) );
}

/**
 * Does a line (array of nodes) hold a link?
 *
 * @param array $line Nodes.
 * @return bool
 */
function rasb_lay_line_has_link( $line ) {
	foreach ( $line as $n ) {
		if ( $n instanceof DOMElement && ( 'a' === $n->nodeName || $n->getElementsByTagName( 'a' )->length ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Old list items flow as one paragraph (0.9.9, developer): a list item is a
 * flex row (check icon + text), so "<strong>Label:</strong> sentence" made
 * two columns. The item's content (text and inline tags, no blocks) is
 * wrapped in one span: icon | "Label: sentence". Runs first, before the
 * theme builds its own lists. Same words.
 *
 * @param DOMDocument $dom  Document.
 * @param DOMNode     $root Root.
 */
function rasb_lay_list_flow( $dom, $root ) {
	foreach ( iterator_to_array( ( new DOMXPath( $dom ) )->query( './/ul/li', $root ) ) as $li ) {
		$kids = array();
		foreach ( $li->childNodes as $c ) {
			if ( $c instanceof DOMText && '' === trim( $c->nodeValue ) ) {
				continue;
			}
			$kids[] = $c;
		}
		if ( count( $kids ) < 2 ) {
			continue;
		}
		foreach ( $kids as $c ) {
			if ( $c instanceof DOMElement && ! in_array( $c->nodeName, array( 'strong', 'b', 'a', 'em', 'i', 'span', 'code', 'u', 'small', 'mark', 'abbr', 'br', 'sup', 'sub' ), true ) ) {
				continue 2; // Blocks inside: left as they are.
			}
		}
		$span = $dom->createElement( 'span' );
		$span->setAttribute( 'class', 'li-text' );
		while ( $li->firstChild ) {
			$span->appendChild( $li->firstChild );
		}
		$li->appendChild( $span );
	}
}

/**
 * Initials avatar of a review without a photo (0.9.8, developer): a teal
 * circle; the letters come from CSS (data-initials), so they are never page
 * text (aria-hidden, word check unchanged).
 *
 * @param DOMDocument $dom  Document.
 * @param string      $name Reviewer name.
 * @return DOMElement
 */
function rasb_lay_review_initials( $dom, $name ) {
	$letters = '';
	foreach ( preg_split( '/\s+/u', trim( (string) $name ) ) as $word ) {
		if ( '' !== $word && mb_strlen( $letters ) < 2 ) {
			$letters .= mb_strtoupper( mb_substr( $word, 0, 1 ) );
		}
	}
	$span = $dom->createElement( 'span' );
	$span->setAttribute( 'class', 'old-review__initials' );
	$span->setAttribute( 'aria-hidden', 'true' );
	$span->setAttribute( 'data-initials', $letters );
	return $span;
}

/**
 * Order of the old review cards (0.9.3, developer): the names of
 * rasb_review_card_order() first, in that order, then the others with a
 * customer photo, then the rest (old order). Only the order changes.
 *
 * @param array $reviews [text lines, name line, photo] items.
 * @return array
 */
function rasb_lay_review_order( $reviews ) {
	$order = array_map( 'rasb_text_key', rasb_review_card_order() );
	$rank  = static function ( $rev, $i ) use ( $order ) {
		$name = rasb_text_key( implode( ' ', array_map( static function ( $n ) { return $n->textContent; }, $rev[1] ) ) );
		$pos  = array_search( $name, $order, true );
		return false !== $pos ? array( 0, $pos, $i ) : array( $rev[2] ? 1 : 2, 0, $i );
	};
	$keys = array();
	foreach ( array_values( $reviews ) as $i => $rev ) {
		$keys[] = array( $rank( $rev, $i ), $rev );
	}
	usort(
		$keys,
		static function ( $a, $b ) {
			return $a[0] <=> $b[0];
		}
	);
	return array_column( $keys, 1 );
}

/**
 * Review cards shown first, in this order (developer, 0.9.3: the review with
 * the customer photo first).
 *
 * @return string[] Reviewer names.
 */
function rasb_review_card_order() {
	return array( 'Abubakar Ahmadzai', 'Henry Sanford', 'Rayan Varghese' );
}

/**
 * Old testimonials written as ONE paragraph (0.8.9, the real markup of
 * Our Motorcycles): "review text<br><br>Name<br>next review…<br><img>
 * <br>Name": each name FOLLOWS its review; a photo right before a name is
 * that person's avatar. → review cards (2 columns), every word kept.
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $result Result.
 */
function rasb_lay_review_paragraphs( $dom, $root, &$result ) {
	foreach ( iterator_to_array( ( new DOMXPath( $dom ) )->query( './/p', $root ) ) as $p ) {
		if ( ! $p->parentNode || $p->getElementsByTagName( 'br' )->length < 2 || ( function_exists( 'rasb_dom_closest_class' ) && rasb_dom_closest_class( $p, array( 'old-reviews' ), $root ) ) ) {
			continue;
		}
		// The paragraph's lines (split at <br>): text nodes / inline elements, or a photo.
		$lines = array( array() );
		foreach ( iterator_to_array( $p->childNodes ) as $child ) {
			if ( $child instanceof DOMElement && 'br' === $child->nodeName ) {
				$lines[] = array();
				continue;
			}
			$lines[ count( $lines ) - 1 ][] = $child;
		}
		$reviews = array();
		$text    = array();
		$avatar  = null;
		foreach ( $lines as $line ) {
			$plain = rasb_norm_text( implode( ' ', array_map( static function ( $n ) { return $n->textContent; }, $line ) ) );
			$img   = null;
			foreach ( $line as $n ) {
				if ( $n instanceof DOMElement && ( 'img' === $n->nodeName || $n->getElementsByTagName( 'img' )->length ) ) {
					$img = $n;
				}
			}
			if ( '' === $plain ) {
				if ( $img ) {
					$avatar = $img;
				}
				continue;
			}
			if ( $text && rasb_lay_is_person( $plain ) && mb_strlen( $plain ) <= 40 && ! rasb_lay_line_has_link( $line ) && rasb_lay_quote_words( $text ) >= 4 ) {
				$reviews[] = array( $text, $line, $avatar );
				$text      = array();
				$avatar    = null;
				continue;
			}
			$text[] = $line;
		}
		if ( count( $reviews ) < 2 ) {
			continue;
		}
		$reviews = rasb_lay_review_order( $reviews );
		$grid    = $dom->createElement( 'div' );
		$grid->setAttribute( 'class', 'old-reviews' );
		rasb_lay_before( $grid, $p );
		foreach ( $reviews as $rev ) {
			list( $text_lines, $name_line, $img ) = $rev;
			$card = $dom->createElement( 'figure' );
			$card->setAttribute( 'class', 'old-review' );
			$grid->appendChild( $card );
			$quote = $dom->createElement( 'blockquote' );
			$quote->setAttribute( 'class', 'old-review__text' );
			$card->appendChild( $quote );
			foreach ( $text_lines as $k => $line ) {
				if ( $k ) {
					$quote->appendChild( $dom->createElement( 'br' ) );
				}
				foreach ( $line as $n ) {
					$quote->appendChild( $n );
				}
			}
			$cap = $dom->createElement( 'figcaption' );
			$cap->setAttribute( 'class', 'old-review__who' );
			$card->appendChild( $cap );
			if ( $img ) {
				$photo = 'img' === $img->nodeName ? $img : $img->getElementsByTagName( 'img' )->item( 0 );
			}
			if ( $img && $photo ) {
				$photo->setAttribute( 'class', trim( $photo->getAttribute( 'class' ) . ' old-review__avatar' ) );
				$cap->appendChild( $photo );
				$card->setAttribute( 'class', 'old-review old-review--photo' ); // 0.9.6: square photo + name beside it.
			} else {
				$cap->appendChild( rasb_lay_review_initials( $dom, implode( ' ', array_map( static function ( $n ) { return $n->textContent; }, $name_line ) ) ) );
			}
			$name = $dom->createElement( 'b' );
			$name->setAttribute( 'class', 'old-review__name' );
			$name->setAttribute( 'data-no-translation', '' ); // Customers' names are never translated.
			foreach ( $name_line as $n ) {
				$name->appendChild( $n );
			}
			$cap->appendChild( $name );
		}
		// What is left of the paragraph (a line after the last name) stays as text.
		$rest = rasb_norm_text( $p->textContent );
		if ( '' === $rest && ! $p->getElementsByTagName( 'img' )->length ) {
			$p->parentNode->removeChild( $p );
		} else {
			// 0.9.9: no empty lines left where the reviews were (leading /
			// trailing <br> and blank text only; words untouched).
			foreach ( array( 'firstChild', 'lastChild' ) as $end ) {
				while ( $p->$end && ( ( $p->$end instanceof DOMElement && 'br' === $p->$end->nodeName ) || ( $p->$end instanceof DOMText && '' === trim( $p->$end->nodeValue ) ) ) ) {
					$p->removeChild( $p->$end );
				}
			}
			// A link alone on the first line ("Book your driving lesson")
			// gets its own paragraph: the button pass then makes it a button.
			$first = $p->firstChild;
			if ( $first instanceof DOMElement && 'a' === $first->nodeName && $first->nextSibling instanceof DOMElement && 'br' === $first->nextSibling->nodeName ) {
				$own = $dom->createElement( 'p' );
				rasb_lay_before( $own, $p );
				$p->removeChild( $first->nextSibling );
				$own->appendChild( $first );
			}
		}
		// Else the rest stays where it is: the grid was inserted right before
		// $p, so $p already follows it (0.9.1: moving $p "before its own next
		// sibling", i.e. before itself, was the fatal error on Riding Lessons).
		$result['layouts'][] = 'reviews';
	}
}

/**
 * Old photos with a caption (figure + figcaption, 2 or more in a row) →
 * a grid of equal cards (0.8.8): photo in a 4:3 white frame (landscape
 * photos cover the frame), caption as the card title.
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $result Result.
 */
function rasb_lay_figure_grids( $dom, $root, &$result ) {
	$is_fig = static function ( $n ) {
		return $n instanceof DOMElement && ( 'figure' === $n->nodeName || ( 'div' === $n->nodeName && false !== strpos( (string) $n->getAttribute( 'class' ), 'wp-caption' ) ) ) && $n->getElementsByTagName( 'img' )->length;
	};
	$items = rasb_lay_items( $root );
	$n     = count( $items );
	for ( $i = 0; $i < $n; $i++ ) {
		$run = array();
		for ( $k = $i; $k < $n && $is_fig( $items[ $k ] ); $k++ ) {
			$run[] = $items[ $k ];
		}
		if ( count( $run ) < 2 ) {
			continue;
		}
		$grid = $dom->createElement( 'div' );
		$grid->setAttribute( 'class', 'old-figs' );
		rasb_lay_before( $grid, $run[0] );
		foreach ( $run as $fig ) {
			$img = $fig->getElementsByTagName( 'img' )->item( 0 );
			$w   = (int) $img->getAttribute( 'width' );
			$h   = (int) $img->getAttribute( 'height' );
			$fig->setAttribute( 'class', trim( $fig->getAttribute( 'class' ) . ' old-figs__card' . ( $w && $h && $w / $h >= 1.6 ? ' is-wide' : '' ) ) );
			$grid->appendChild( $fig );
		}
		// 0.8.9: an image without caption right after it (the road photo):
		// a smaller rounded banner, not a huge full-width photo.
		$next = $items[ $k ] ?? null;
		if ( $next instanceof DOMElement && '' === rasb_lay_text( $next ) && ( 'img' === $next->nodeName || $next->getElementsByTagName( 'img' )->length ) ) {
			$next->setAttribute( 'class', trim( $next->getAttribute( 'class' ) . ' old-banner' ) );
		}
		$result['layouts'][] = 'figure_grid';
		$items = rasb_lay_items( $root );
		$n     = count( $items );
	}
}

/**
 * Old bike descriptions (a run of 3+ bike model headings, each with its
 * paragraphs: "HONDA CLICK", "YAMAHA FINO"…) → model cards, 2 columns.
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $result Result.
 */
function rasb_lay_model_cards( $dom, $root, &$result ) {
	$is_model = static function ( $n ) {
		return rasb_lay_is_heading( $n ) && mb_strlen( rasb_lay_text( $n ) ) <= 40 && preg_match( '/\b(?:honda|yamaha|kawasaki|bmw|niu|vespa|suzuki|triumph|ducati)\b/iu', rasb_lay_text( $n ) );
	};
	$items = rasb_lay_items( $root );
	$n     = count( $items );
	for ( $i = 0; $i < $n; $i++ ) {
		$cards = array();
		$k     = $i;
		while ( $k < $n && $is_model( $items[ $k ] ) ) {
			$body = array();
			for ( $j = $k + 1; $j < $n && ! rasb_lay_is_heading( $items[ $j ] ) && 'p' === $items[ $j ]->nodeName && count( $body ) < 4; $j++ ) {
				$body[] = $items[ $j ];
			}
			if ( ! $body ) {
				break;
			}
			$cards[] = array( $items[ $k ], $body );
			$k       = $j;
		}
		if ( count( $cards ) < 3 ) {
			continue;
		}
		$grid = $dom->createElement( 'div' );
		$grid->setAttribute( 'class', 'old-models' );
		rasb_lay_before( $grid, $cards[0][0] );
		foreach ( $cards as $c ) {
			$card = $dom->createElement( 'div' );
			$card->setAttribute( 'class', 'old-models__card' );
			$grid->appendChild( $card );
			$card->appendChild( $c[0] );
			foreach ( $c[1] as $p ) {
				$card->appendChild( rasb_lay_wrap_children( $dom, 'p', '', $p ) );
				rasb_lay_remove( $p, $root );
			}
		}
		$result['layouts'][] = 'model_cards';
		$items = rasb_lay_items( $root );
		$n     = count( $items );
	}
}

/**
 * 3. Lone old link paragraphs ("Rent Big Bike", "Learn More") → buttons
 * (secondary style); a run of them = one row.
 *
 * @param DOMDocument $dom    Document.
 * @param DOMNode     $root   Root.
 * @param array       $result Result.
 */
function rasb_lay_lone_links( $dom, $root, &$result ) {
	$items = rasb_lay_items( $root );
	$row   = null;
	$last  = null;
	foreach ( $items as $item ) {
		$a = rasb_lay_lone_link( $item );
		if ( ! $a || ( $item instanceof DOMElement && preg_match( '/\bbtn\b/', $a->getAttribute( 'class' ) ) ) || preg_match( '/^(?:mailto|tel):/i', $a->getAttribute( 'href' ) ) ) {
			$row = null;
			continue;
		}
		// 0.9.9: a booking call to action ("Book your driving lesson") is the primary button.
		$a->setAttribute( 'class', preg_match( '/\b(?:book|booking|reserve|rent now)\b/iu', rasb_norm_text( $a->textContent ) ) ? 'btn btn--primary' : 'btn btn--line' );
		if ( ! $row || $last !== $item->previousSibling ) {
			$row = $dom->createElement( 'p' );
			$row->setAttribute( 'class', 'old-buttons' );
			rasb_lay_before( $row, $item );
		}
		$row->appendChild( $a );
		if ( $item !== $a && $item->parentNode ) {
			rasb_lay_remove( $item, $root );
		}
		$last = $row;
		$result['layouts'][] = 'button';
	}
}

/**
 * Empty headings of some HTML: a heading followed by another heading or by
 * nothing (page word check: must be 0).
 *
 * @param string $html HTML.
 * @return string[] Their texts.
 */
function rasb_empty_headings( $html ) {
	if ( '' === trim( (string) $html ) || ! class_exists( 'DOMDocument' ) ) {
		return array();
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-eh">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$root = ( new DOMXPath( $dom ) )->query( '//div[@id="rasb-eh"]' )->item( 0 );
	if ( ! $root ) {
		return array();
	}
	$items = rasb_lay_items( $root );
	$out   = array();
	foreach ( $items as $i => $item ) {
		if ( rasb_lay_is_heading( $item ) && ( ! isset( $items[ $i + 1 ] ) || rasb_lay_is_heading( $items[ $i + 1 ] ) ) ) {
			$out[] = rasb_lay_text( $item );
		}
	}
	return $out;
}

/**
 * Layouts on an HTML string (the homepage's leftover old text, "About our
 * shop"): same patterns, same words.
 *
 * @param string $html HTML.
 * @param array  $args Clean args (book_url…).
 * @return string
 */
function rasb_layouts_html( $html, $args = array() ) {
	if ( '' === trim( (string) $html ) || ! class_exists( 'DOMDocument' ) || ! rasb_layouts_on() ) {
		return (string) $html;
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-lay">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp   = new DOMXPath( $dom );
	$root = $xp->query( '//div[@id="rasb-lay"]' )->item( 0 );
	if ( ! $root ) {
		return (string) $html;
	}
	$result = array();
	rasb_layouts( $dom, $xp, $root, $args, $result );
	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return $out;
}

/**
 * The fleet bike an old photo shows, read from its alt text, attachment
 * title and file name ("BMW-R1200GSA-…jpg" → BMW R 1200 GSA), or null. The
 * longest matching bike key wins (GSA before GS).
 *
 * @param string $text Alt, title, file name.
 * @return array|null Bike data.
 */
function rasb_photo_fleet_bike( $text ) {
	if ( ! function_exists( 'rasb_get_bikes' ) ) {
		return null;
	}
	$key  = rasb_text_key( preg_replace( '/[-_.]+/', ' ', (string) $text ) );
	$best = null;
	$len  = 0;
	// 0.8.7: file names without the brand ("GS-1200-2-600x288.jpg" = BMW R
	// 1200 GS): every model word of the bike (no brand, "R", "Adventure" or
	// year) is a word of the text; image sizes ("600x288") are not words.
	$words = array_map( 'strtolower', rasb_old_text_words( preg_replace( array( '/\d+x\d+/i', '/[-_.]+/' ), ' ', (string) $text ) ) );
	$model = static function ( $name ) {
		$w = array_map( 'strtolower', rasb_old_text_words( preg_replace( '/\(.*?\)/', '', $name ) ) );
		return array_values( array_diff( $w, array( 'honda', 'yamaha', 'kawasaki', 'bmw', 'r', 'adventure' ) ) );
	};
	foreach ( rasb_get_bikes() as $bike ) {
		$name  = preg_replace( '/\(.*?\)/', '', $bike['name'] );
		$cands = array( $name, preg_replace( '/\badventure\b/i', '', $name ), preg_replace( '/\bR\s+(?=\d)/', '', $name ), preg_replace( array( '/\bR\s+(?=\d)/', '/\badventure\b/i' ), '', $name ) );
		foreach ( $cands as $cand ) {
			$c = rasb_text_key( $cand );
			if ( strlen( $c ) >= 6 && false !== strpos( $key, $c ) && strlen( $c ) > $len ) {
				$len  = strlen( $c );
				$best = $bike;
			}
		}
	}
	if ( $best ) {
		return $best;
	}
	$most = 0;
	foreach ( rasb_get_bikes() as $bike ) {
		$m = $model( $bike['name'] );
		// At least 2 words, one of them a number (not "Click" alone).
		if ( count( $m ) >= 2 && preg_grep( '/\d/', $m ) && ! array_diff( $m, $words ) && count( $m ) > $most ) {
			$most = count( $m );
			$best = $bike;
		}
	}
	return $best;
}

/**
 * 0.8.6 (client): an old gallery photo of a fleet bike shows the fleet card's
 * photo instead (whole bike, white background, no reflection); else ''.
 *
 * @param int    $id  Attachment ID (0 = unknown).
 * @param string $src Image URL.
 * @param string $alt Alt text.
 * @return string HTML ('' = keep the old photo).
 */
function rasb_fleet_photo_html( $id, $src = '', $alt = '' ) {
	if ( ! function_exists( 'wp_get_attachment_image' ) ) {
		return '';
	}
	$text = $alt . ' ' . wp_basename( (string) strtok( (string) $src, '?' ) ) . ' ' . ( $id ? get_the_title( $id ) . ' ' . wp_basename( (string) get_attached_file( $id ) ) : '' );
	$bike = rasb_photo_fleet_bike( $text );
	if ( ! $bike && '' !== trim( (string) $alt ) ) {
		$bike = rasb_lay_match_bike( $alt, '' ); // "BMW GSA 1200": same words, another order.
	}
	if ( ! $bike || empty( $bike['photo_id'] ) || (int) $bike['photo_id'] === (int) $id ) {
		return '';
	}
	// Not on a bike page (its own old photos stay: no copies of its main photo).
	$page = function_exists( 'rasb_price_page' ) ? rasb_price_page() : '';
	if ( '' !== $page ) {
		foreach ( rasb_get_bikes() as $b ) {
			if ( trim( (string) wp_parse_url( $b['url'], PHP_URL_PATH ), '/' ) === $page || basename( (string) wp_parse_url( $b['url'], PHP_URL_PATH ) ) === $page ) {
				return '';
			}
		}
	}
	return wp_get_attachment_image( (int) $bike['photo_id'], 'medium_large', false, array( 'class' => 'old-fleet-photo', 'alt' => $bike['name'], 'data-no-translation' => '', 'loading' => 'lazy', 'decoding' => 'async' ) );
}

/**
 * Old gallery photos of fleet bikes → the fleet photos (cleaned text).
 *
 * @param DOMDocument $dom    Document.
 * @param DOMXPath    $xp     XPath.
 * @param DOMNode     $root   Root.
 * @param array       $result Result.
 */
function rasb_lay_gallery_fleet_photos( $dom, $xp, $root, &$result ) {
	foreach ( iterator_to_array( $xp->query( './/*[contains(concat(" ", normalize-space(@class), " "), " prose-gallery ")]//img', $root ) ) as $img ) {
		$id   = preg_match( '/\bwp-image-(\d+)\b/', (string) $img->getAttribute( 'class' ), $m ) ? (int) $m[1] : 0;
		$html = rasb_fleet_photo_html( $id, (string) $img->getAttribute( 'src' ), (string) $img->getAttribute( 'alt' ) );
		if ( '' !== $html ) {
			$img->parentNode->replaceChild( rasb_lay_fragment( $dom, $html )->firstChild, $img );
			$result['layouts'][] = 'fleet_photo';
		}
	}
}

