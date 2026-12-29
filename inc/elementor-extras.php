<?php
/**
 * Old Elementor text and photos that are NOT in the page text (step 5).
 *
 * Without Elementor, a page shows its post_content: the copy Elementor
 * saved. Some widgets are missing from that copy, or only half there:
 * sliders, image / media / testimonial carousels, galleries (the project rules
 * section 3: Big Bike Rental, Motorcycle Rental, Rent a Bike BKK). Google
 * saw their text, so rule 2 needs it on the page.
 *
 * rasb_extras() reads the page's Elementor data (_elementor_data,
 * global widgets and templates followed, like bth-theme's converter, read
 * only), and keeps every widget text and photo that the page text does not
 * already hold. They are printed under the old text, word for word: the
 * photos as a gallery (like a WordPress gallery), the texts as paragraphs.
 * Nothing is saved or changed in the database.
 *
 * The page word check (inc/page-word-check.php) counts these words too.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Elementor setting keys that hold visible text (bth-theme's list).
 *
 * @return string[]
 */
function rasb_extras_text_keys() {
	return array( 'title', 'editor', 'title_text', 'description_text', 'text', 'tab_title', 'tab_content', 'testimonial_content', 'testimonial_name', 'testimonial_job', 'caption', 'heading', 'description', 'button_text', 'inner_text', 'content' );
}

/**
 * The Elementor elements of a post or library template.
 *
 * @param int $post_id Post ID.
 * @return array
 */
function rasb_extras_elements( $post_id ) {
	$data = get_post_meta( (int) $post_id, '_elementor_data', true );
	if ( is_string( $data ) ) {
		$data = json_decode( $data, true );
	}
	return is_array( $data ) ? $data : array();
}

/**
 * Walks an element tree: every widget's texts (in order, each with the
 * text before it in the same widget or repeater row: its "anchor"), its
 * photos, and its counters.
 *
 * @param array $elements Elements.
 * @param array $out      Result by reference: texts[], items[ [text, anchor] ], images[ [id, url, alt] ], counters[ [title, start, end, prefix, suffix] ].
 * @param int   $depth    Template depth (no endless loops).
 */
function rasb_extras_walk( $elements, &$out, $depth = 0 ) {
	$keys = rasb_extras_text_keys();
	$walk = static function ( $settings ) use ( &$walk, $keys, &$out ) {
		$anchor = '';
		foreach ( (array) $settings as $key => $value ) {
			if ( is_array( $value ) ) {
				// A photo setting ({id, url}) or a repeater (rows).
				if ( isset( $value['url'] ) && is_string( $value['url'] ) && preg_match( '/\.(?:jpe?g|png|webp|gif)(?:\?|$)/i', $value['url'] ) ) {
					$out['images'][] = array( (int) ( $value['id'] ?? 0 ), (string) $value['url'], (string) ( $value['alt'] ?? '' ) );
				} elseif ( isset( $value[0] ) && is_array( $value[0] ) ) {
					foreach ( $value as $row ) {
						if ( isset( $row['url'] ) && is_string( $row['url'] ) && preg_match( '/\.(?:jpe?g|png|webp|gif)(?:\?|$)/i', $row['url'] ) ) {
							$out['images'][] = array( (int) ( $row['id'] ?? 0 ), (string) $row['url'], (string) ( $row['alt'] ?? '' ) );
						} else {
							$walk( $row );
						}
					}
				}
				continue;
			}
			if ( is_string( $value ) && in_array( $key, $keys, true ) && '' !== trim( wp_strip_all_tags( $value ) ) ) {
				$out['texts'][] = $value;
				$out['items'][] = array( $value, $anchor );
				$anchor         = $value;
			}
		}
	};
	foreach ( (array) $elements as $el ) {
		if ( ! is_array( $el ) ) {
			continue;
		}
		$type     = (string) ( $el['widgetType'] ?? '' );
		$settings = (array) ( $el['settings'] ?? array() );
		if ( 'widget' === ( $el['elType'] ?? '' ) ) {
			$library = 'global' === $type ? (int) ( $el['templateID'] ?? 0 ) : ( 'template' === $type ? (int) ( $settings['template_id'] ?? 0 ) : 0 );
			if ( $library && $depth < 3 ) {
				rasb_extras_walk( rasb_extras_elements( $library ), $out, $depth + 1 );
				continue;
			}
			if ( 'counter' === $type ) {
				$out['counters'][] = array(
					trim( wp_strip_all_tags( (string) ( $settings['title'] ?? '' ) ) ),
					(string) ( $settings['starting_number'] ?? '0' ),
					(string) ( $settings['ending_number'] ?? '100' ), // Elementor's default.
					(string) ( $settings['prefix'] ?? '' ),
					(string) ( $settings['suffix'] ?? '' ),
				);
			}
			if ( ! in_array( $type, array( 'form', 'google_maps', 'nav-menu', 'search-form', 'html', 'shortcode' ), true ) ) {
				$walk( $settings );
			}
		}
		if ( ! empty( $el['elements'] ) ) {
			rasb_extras_walk( $el['elements'], $out, $depth );
		}
	}
}

/**
 * Team roles of the old pages (About us team: "Managing Director",
 * "Customer Service", "Business Development Manager"…), as a regex.
 *
 * @return string
 */
function rasb_extras_role_regex() {
	return '(?:(?:Managing|Business Development|General|Operations|Sales|Marketing|Shop|Office|Rental|Customer Service|Service)\s+)?(?:Director|Manager|Owner|Founder|Co-?founder|Mechanic|Assistant|Accountant|Supervisor)|Customer Service|Mechanic';
}

/**
 * Is the text node in a block holding a team (2+ roles)?
 *
 * @param DOMNode $node Text node.
 * @return bool
 */
function rasb_extras_is_team_block( $node ) {
	for ( $b = $node->parentNode; $b && ! in_array( $b->nodeName, array( 'p', 'div', 'li', 'td', 'figcaption', 'body' ), true ); $b = $b->parentNode ) {
		continue;
	}
	if ( ! $b || 'body' === $b->nodeName || ( 'div' === $b->nodeName && 'rasb-prep' === $b->getAttribute( 'id' ) ) ) {
		$b = $node->parentNode;
	}
	return $b && preg_match_all( '/' . rasb_extras_role_regex() . '/u', (string) $b->textContent ) >= 2;
}

/**
 * Text of an element with a line break at each <br> and block boundary.
 *
 * @param DOMElement $el Element.
 * @return string
 */
function rasb_extras_lines( $el ) {
	$out = '';
	foreach ( $el->childNodes as $c ) {
		if ( $c instanceof DOMText ) {
			$out .= $c->nodeValue;
		} elseif ( $c instanceof DOMElement ) {
			$block = in_array( $c->nodeName, array( 'br', 'p', 'div', 'li', 'h2', 'h3', 'h4', 'h5', 'h6' ), true );
			$out  .= ( $block ? "\n" : '' ) . rasb_extras_lines( $c ) . ( $block ? "\n" : '' );
		}
	}
	return $out;
}

/**
 * Everything the Elementor data of a post holds (cached per request).
 *
 * @param int $post_id Post ID.
 * @return array{texts:array,items:array,images:array,counters:array}
 */
function rasb_extras_data( $post_id ) {
	static $cache = array();
	$post_id = (int) $post_id;
	if ( ! isset( $cache[ $post_id ] ) ) {
		$found = array(
			'texts'    => array(),
			'items'    => array(),
			'images'   => array(),
			'counters' => array(),
		);
		rasb_extras_walk( rasb_extras_elements( $post_id ), $found );
		$cache[ $post_id ] = $found;
	}
	return $cache[ $post_id ];
}

/**
 * Old-page UI words of Elementor carousels / sliders ("Previous", "Next"):
 * button labels the widget printed, not page content. Hidden only when no
 * widget text of the page holds them; the page word check lists them as
 * approved UI words (developer, 23 Nov 2026).
 *
 * @return string[] Lower case.
 */
function rasb_extras_ui_words() {
	return array( 'previous', 'next', 'prev', 'previousnext', 'nextprevious', 'previous next', 'next previous' );
}

/**
 * Prepares the old page text of a post with its Elementor data, before the
 * cleaner. Without Elementor, the saved copy (post_content) glues the
 * widgets together ("working hoursSun – Sat: 10:00-18:00Open Daily",
 * "Managing DirectorNobCustomer Service"): every widget text found glued to
 * a letter or digit gets a line break on that side, so each widget reads
 * on its own line. No word is added, removed or changed.
 *
 * $full also:
 * - Elementor counters: the start number the page held ("0", Elementor
 *   counted up to the end with JavaScript) becomes the end number with its
 *   prefix / suffix ("15+");
 * - carousel button labels ("Previous", "Next") that are no widget text go
 *   (rasb_extras_ui_words()).
 * $info gets what was changed: counters[ [old, new, title] ], ui[ words ].
 *
 * @param string $html    HTML.
 * @param int    $post_id Post ID.
 * @param bool   $full    Also counters and UI words.
 * @param array  $info    Result by reference.
 * @return string
 */
function rasb_extras_prep( $html, $post_id, $full = true, &$info = null ) {
	$info = array(
		'counters' => array(),
		'ui'       => array(),
	);
	$data = rasb_extras_data( $post_id );
	if ( '' === trim( (string) $html ) || ! class_exists( 'DOMDocument' ) ) {
		return (string) $html;
	}
	// Widget texts, plain, one space between words, longest first.
	$plain = array();
	foreach ( $data['texts'] as $text ) {
		$t = trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', $text ) ), ENT_QUOTES, 'UTF-8' ) ) );
		if ( mb_strlen( $t ) >= 3 ) {
			$plain[ $t ] = true;
		}
	}
	foreach ( $data['counters'] as $c ) {
		if ( mb_strlen( $c[0] ) >= 3 ) {
			$plain[ $c[0] ] = true;
		}
	}
	$plain = array_keys( $plain );
	usort(
		$plain,
		static function ( $a, $b ) {
			return mb_strlen( $b ) - mb_strlen( $a );
		}
	);

	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-prep">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp   = new DOMXPath( $dom );
	$root = $xp->query( '//div[@id="rasb-prep"]' )->item( 0 );
	if ( ! $root ) {
		return (string) $html;
	}
	$glue = static function ( $char ) {
		return '' !== $char && (bool) preg_match( '/[\p{L}\p{N}]/u', $char );
	};

	// 1. Line breaks where a widget text is glued to a letter or digit.
	foreach ( iterator_to_array( $xp->query( './/text()', $root ) ) as $node ) {
		$v = (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $node->nodeValue );
		if ( mb_strlen( trim( $v ) ) < 4 ) {
			continue;
		}
		$cuts = array();
		foreach ( $plain as $t ) {
			$len   = mb_strlen( $t );
			$multi = false !== strpos( $t, ' ' );
			$from  = 0;
			while ( false !== ( $pos = mb_strpos( $v, $t, $from ) ) ) {
				$before = $pos > 0 ? mb_substr( $v, $pos - 1, 1 ) : '';
				$after  = mb_substr( $v, $pos + $len, 1 );
				$first  = mb_substr( $t, 0, 1 );
				// Before: a multi-word text, or one starting with a capital or digit.
				if ( $glue( $before ) && ( $multi || preg_match( '/[\p{Lu}\p{N}]/u', $first ) ) ) {
					$cuts[ $pos ] = true;
				}
				// After: a multi-word text, or the next letter is a capital or digit.
				if ( $glue( $after ) && ( $multi || preg_match( '/[\p{Lu}\p{N}]/u', $after ) ) ) {
					$cuts[ $pos + $len ] = true;
				}
				// Two widget texts with only a space between ("Open Daily Address").
				if ( ' ' === $after ) {
					$rest = mb_substr( $v, $pos + $len + 1 );
					foreach ( $plain as $t2 ) {
						if ( 0 === mb_strpos( $rest, $t2 ) && ( mb_strlen( $rest ) === mb_strlen( $t2 ) || ! $glue( mb_substr( $rest, mb_strlen( $t2 ), 1 ) ) || $multi ) ) {
							$cuts[ $pos + $len + 1 ] = true;
							break;
						}
					}
				}
				$from = $pos + $len;
			}
		}
		// A time glued to the next word ("10:00-18:00Open Daily").
		if ( preg_match_all( '/\d{1,2}[:.]\d{2}(?=\p{Lu}\p{Ll})/u', $v, $tm, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $tm[0] as $t ) {
				$cuts[ mb_strlen( substr( $v, 0, $t[1] ) ) + mb_strlen( $t[0] ) ] = true;
			}
		}
		// Team lines ("NobCustomer Service", "TannyBusiness Development
		// Manager"): inside a block that holds team roles only, a lowercase
		// letter glued to a capital.
		if ( rasb_extras_is_team_block( $node ) && preg_match_all( '/\p{Ll}(?=\p{Lu}\p{Ll})/u', $v, $cm, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $cm[0] as $c ) {
				$cuts[ mb_strlen( substr( $v, 0, $c[1] ) ) + 1 ] = true;
			}
		}
		if ( ! $cuts ) {
			continue;
		}
		ksort( $cuts );
		$frag = $dom->createDocumentFragment();
		$last = 0;
		foreach ( array_keys( $cuts ) as $cut ) {
			$frag->appendChild( $dom->createTextNode( mb_substr( $v, $last, $cut - $last ) ) );
			$frag->appendChild( $dom->createElement( 'br' ) );
			$last = $cut;
		}
		$frag->appendChild( $dom->createTextNode( mb_substr( $v, $last ) ) );
		$node->parentNode->replaceChild( $frag, $node );
	}

	if ( $full ) {
		// 2. Counters: the start number next to its title → the end number.
		// The text next to a node: its sibling, else (a number alone in its
		// paragraph) the block before / after its parent.
		$next_text = static function ( $node, $dir ) use ( $root ) {
			for ( $level = 0; $node && $node !== $root && $level < 3; $level++, $node = $node->parentNode ) {
				for ( $n = 'prev' === $dir ? $node->previousSibling : $node->nextSibling; $n; $n = 'prev' === $dir ? $n->previousSibling : $n->nextSibling ) {
					if ( $n instanceof DOMText && '' === trim( $n->nodeValue ) ) {
						continue;
					}
					if ( $n instanceof DOMElement && 'br' === $n->nodeName ) {
						continue;
					}
					$text = trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $n->textContent ) );
					// The nearest line of a multi-line block.
					$lines = preg_split( '/\R/u', trim( (string) preg_replace( '/[ \t\x{00A0}]+/u', ' ', ( $n instanceof DOMElement ? rasb_extras_lines( $n ) : $text ) ) ) );
					return trim( 'prev' === $dir ? (string) end( $lines ) : (string) reset( $lines ) );
				}
				if ( '' !== trim( (string) preg_replace( '/[\s\x{00A0}]+/u', '', (string) $node->parentNode->textContent ) ) && trim( $node->parentNode->textContent ) !== trim( $node->textContent ) ) {
					return ''; // The parent holds more than this node: stop here.
				}
			}
			return '';
		};
		$used = array();
		foreach ( iterator_to_array( $xp->query( './/text()', $root ) ) as $node ) {
			$v = trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $node->nodeValue ) );
			foreach ( $data['counters'] as $i => $c ) {
				if ( isset( $used[ $i ] ) || '' === $c[0] ) {
					continue;
				}
				$start = trim( $c[3] . $c[1] . $c[4] );
				$new   = $c[3] . number_format_i18n( (float) $c[2], false !== strpos( $c[2], '.' ) ? 1 : 0 ) . $c[4];
				$q     = preg_quote( $c[0], '/' );
				$n     = '(?:' . preg_quote( $start, '/' ) . '|' . preg_quote( $c[1], '/' ) . ')';
				$hit   = '';
				if ( preg_match( '/^' . $q . '\s*' . $n . '$/u', $v ) || preg_match( '/^' . $n . '\s*' . $q . '$/u', $v ) ) {
					$hit = (string) preg_replace( '/' . $n . '/u', $new, $v, 1 );
				} elseif ( ( $v === $start || $v === $c[1] ) && ( $next_text( $node, 'prev' ) === $c[0] || $next_text( $node, 'next' ) === $c[0] ) ) {
					$hit = $new;
				}
				if ( '' !== $hit ) {
					$info['counters'][] = array( $v === $start || $v === $c[1] ? $v : $c[1], $new, $c[0] );
					$node->nodeValue    = $hit;
					$used[ $i ]         = true;
					break;
				}
			}
		}

		// 3. Carousel button labels that are no widget text of the page.
		$texts = ' ' . mb_strtolower( implode( ' | ', $plain ), 'UTF-8' ) . ' ';
		foreach ( iterator_to_array( $xp->query( './/text()', $root ) ) as $node ) {
			$v = mb_strtolower( trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $node->nodeValue ) ), 'UTF-8' );
			if ( '' === $v || ! in_array( $v, rasb_extras_ui_words(), true ) || false !== strpos( $texts, ' ' . $v . ' ' ) ) {
				continue;
			}
			$info['ui'][] = trim( $node->nodeValue );
			$node->nodeValue = '';
		}
	}

	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return $out;
}

/**
 * Comparable form of a text: its words, lower case, one space between.
 *
 * @param string $html Text or HTML.
 * @return string
 */
function rasb_extras_key( $html ) {
	// 0.7.5: curly and straight quotes are the same ("that’s" = "that's"):
	// the FAQ answer "Our rent motorcycle Bangkok must be paid upon
	// arrival… that's also possible" was in the page text with "'" and in
	// the Elementor data with "’", so it was added a second time.
	$text = str_replace( array( "\u{2019}", "\u{2018}", "\u{201C}", "\u{201D}", "\u{00A0}" ), array( "'", "'", '"', '"', ' ' ), html_entity_decode( rasb_old_text_plain( (string) $html ), ENT_QUOTES, 'UTF-8' ) );
	return ' ' . mb_strtolower( implode( ' ', rasb_old_text_words( $text ) ), 'UTF-8' ) . ' ';
}

/**
 * The Elementor texts and photos of a page that its page text does not
 * hold.
 *
 * @param WP_Post|int|null $post Page.
 * @return array{texts:string[],anchors:string[],images:array,html:string,plain:string}
 */
function rasb_extras( $post = null ) {
	static $cache = array();
	$post  = get_post( $post );
	$empty = array(
		'texts'   => array(),
		'anchors' => array(),
		'images'  => array(),
		'html'    => '',
		'plain'   => '', // What the page shows (old price figures hidden).
		'old'     => '', // The old words (before the price figures went).
		'figures' => array(), // Old price figures hidden: [line, figure].
	);
	if ( ! $post || (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
		return $empty; // The homepage has its own word check (inc/old-text.php).
	}
	if ( isset( $cache[ $post->ID ] ) ) {
		return $cache[ $post->ID ];
	}
	$found   = rasb_extras_data( $post->ID );
	$content = (string) $post->post_content;
	// Compared with the page text once its glued widgets are apart.
	$have    = rasb_extras_key( rasb_extras_prep( wpautop( strip_shortcodes( $content ) ), $post->ID, false ) );
	$result  = $empty;
	foreach ( $found['items'] as $item ) {
		$text = $item[0];
		$key  = rasb_extras_key( $text );
		if ( '  ' !== $key && false === strpos( $have, $key ) && ! in_array( $text, $result['texts'], true ) ) {
			$result['texts'][]   = $text;
			$result['anchors'][] = $item[1]; // Shown right after this text when the page has it (FAQ answers).
			$have               .= $key; // Shown once.
		}
	}
	$seen = array();
	foreach ( $found['images'] as $img ) {
		$file = strtolower( preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', wp_basename( strtok( $img[1], '?' ) ) ) );
		$stem = preg_replace( '/\.\w+$/', '', $file );
		if ( '' === $stem || isset( $seen[ $file ] ) || false !== stripos( $content, $stem ) ) {
			continue;
		}
		$seen[ $file ]       = true;
		$result['images'][] = $img;
	}
	// Old price figures go here too (client, 23 Nov 2026), and are listed.
	$result['old'] = implode( ' ', array_map( 'rasb_old_text_plain', $result['texts'] ) );
	// Page-bound price exceptions (lesson prices) and the figures kept
	// visible (current deposit / lesson prices: client, 24 Nov 2026).
	$prev_page                     = function_exists( 'rasb_price_page' ) ? rasb_price_page() : '';
	$prev_kept                     = $GLOBALS['rasb_kept_deposits'] ?? null;
	$GLOBALS['rasb_kept_deposits'] = array();
	if ( function_exists( 'rasb_price_page' ) ) {
		rasb_price_page( $post );
	}
	foreach ( $result['texts'] as $i => $text ) {
		list( $result['texts'][ $i ], $figs ) = rasb_extras_hide_figures( $text );
		$result['figures']                    = array_merge( $result['figures'], $figs );
	}
	$result['kept']                = (array) $GLOBALS['rasb_kept_deposits'];
	// Approved display-time replacements (client, 24 Nov 2026: old e-mail).
	$result['replaced'] = array();
	foreach ( $result['texts'] as $i => $text ) {
		$result['texts'][ $i ] = rasb_approved_replace( $text, $result['replaced'] );
	}
	$GLOBALS['rasb_kept_deposits'] = $prev_kept;
	$GLOBALS['rasb_price_page']    = $prev_page;
	if ( $result['texts'] || $result['images'] ) {
		$html = '';
		if ( $result['images'] ) {
			$gallery = '';
			foreach ( $result['images'] as $img ) {
				$id    = $img[0] ? $img[0] : (int) attachment_url_to_postid( $img[1] );
				if ( ! rasb_extras_image_exists( $img, $id ) ) {
					continue; // 0.9.13: file missing in uploads (404): no broken image.
				}
				$fleet = function_exists( 'rasb_fleet_photo_html' ) ? rasb_fleet_photo_html( (int) $id, (string) $img[1], (string) $img[2] ) : ''; // 0.8.6: fleet photo of the same bike.
				$gallery .= '' !== $fleet ? $fleet : ( $id && wp_attachment_is_image( $id )
					? wp_get_attachment_image( $id, 'medium_large', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) )
					: '<img src="' . esc_url( $img[1] ) . '" alt="' . esc_attr( $img[2] ) . '" loading="lazy" decoding="async">' );
			}
			if ( '' !== $gallery ) { // No gallery box when every photo is missing.
				$html .= '<div class="prose-gallery old-extras__gallery">' . $gallery . '</div>';
			}
		}
		foreach ( $result['texts'] as $text ) {
			$clean = wp_kses_post( preg_replace( '#<(/?)h1\b#i', '<$1h2', $text ) ); // Rule 4: never an H1.
			$html .= preg_match( '#<(?:p|ul|ol|h[2-6]|table|blockquote|div)\b#i', $clean ) ? $clean : '<p>' . $clean . '</p>';
		}
		$result['html']  = '<div class="old-extras">' . $html . '</div>';
		$result['plain'] = implode( ' ', array_map( 'rasb_old_text_plain', $result['texts'] ) );
	}
	$cache[ $post->ID ] = $result;
	return $result;
}

/**
 * An old text without its price figures: [html, figures].
 *
 * @param string $html HTML.
 * @return array{0:string,1:array}
 */
function rasb_extras_hide_figures( $html ) {
	if ( ! function_exists( 'rasb_dom_hide_price_figures' ) || ! preg_match( '/\d/', (string) $html ) || ! class_exists( 'DOMDocument' ) ) {
		return array( (string) $html, array() );
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-fig">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp   = new DOMXPath( $dom );
	$root = $xp->query( '//div[@id="rasb-fig"]' )->item( 0 );
	if ( ! $root ) {
		return array( (string) $html, array() );
	}
	$figs = rasb_dom_hide_price_figures( $xp, $root );
	if ( ! $figs ) {
		return array( (string) $html, array() );
	}
	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return array( $out, $figs );
}

add_filter( 'the_content', 'rasb_extras_content', 21 ); // After the cleaner (20).
/**
 * Prints the extras under the old text of the page being viewed.
 *
 * @param string $content HTML.
 * @return string
 */
function rasb_extras_content( $content ) {
	$post_id = get_the_ID();
	if ( is_admin() || ! $post_id || ! is_singular() || (int) get_queried_object_id() !== (int) $post_id || ( function_exists( 'rasb_is_raw_view' ) && rasb_is_raw_view() ) ) {
		return $content;
	}
	$extras = rasb_extras( $post_id );
	if ( '' === $extras['html'] ) {
		return $content;
	}
	return rasb_extras_place( $content, $extras );
}

/**
 * Puts each extra text right after the text it follows in its widget (its
 * anchor: an FAQ question for its answer, a slide title for its text) when
 * the page shows that anchor; the rest, and the photos, go under the old
 * text.
 *
 * @param string $content Cleaned HTML.
 * @param array  $extras  rasb_extras().
 * @return string
 */
function rasb_extras_place( $content, $extras ) {
	$rest = array();
	if ( class_exists( 'DOMDocument' ) && '' !== trim( (string) $content ) ) {
		$internal = libxml_use_internal_errors( true );
		$dom      = new DOMDocument();
		$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-place">' . $content . '</div></body></html>', LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $internal );
		$xp     = new DOMXPath( $dom );
		$root   = $xp->query( '//div[@id="rasb-place"]' )->item( 0 );
		$placed = 0;
		foreach ( $extras['texts'] as $i => $text ) {
			$anchor = (string) ( $extras['anchors'][ $i ] ?? '' );
			$target = null;
			if ( $root && '' !== $anchor ) {
				$want = rasb_extras_key( $anchor );
				foreach ( $xp->query( './/h2|.//h3|.//h4|.//h5|.//h6|.//p|.//a|.//li|.//div|.//strong|.//b', $root ) as $el ) {
					if ( rasb_extras_key( $el->textContent ) === $want ) {
						$target = $el; // The innermost match wins (document order: the outer one first).
					}
				}
			}
			if ( ! $target ) {
				$rest[] = $text;
				continue;
			}
			// After the block holding the anchor (the question heading / title).
			while ( $target->parentNode && $target->parentNode !== $root && in_array( $target->nodeName, array( 'a', 'strong', 'b' ), true ) ) {
				$target = $target->parentNode;
			}
			$clean = wp_kses_post( preg_replace( '#<(/?)h1\b#i', '<$1h2', $text ) );
			$clean = preg_match( '#<(?:p|ul|ol|h[2-6]|table|blockquote|div)\b#i', $clean ) ? $clean : '<p>' . $clean . '</p>';
			// 0.8.9: the old text layouts on Elementor-only texts too (reviews
			// in one paragraph, contact block…); same words.
			$clean = function_exists( 'rasb_layouts_html' ) ? rasb_layouts_html( $clean ) : $clean;
			$frag  = $dom->createDocumentFragment();
			$frag->appendXML( rasb_extras_xml( $clean ) );
			if ( $frag->hasChildNodes() ) {
				if ( $target->nextSibling ) {
					$target->parentNode->insertBefore( $frag, $target->nextSibling );
				} else {
					$target->parentNode->appendChild( $frag );
				}
				++$placed;
			} else {
				$rest[] = $text;
			}
		}
		// 0.9.1: the contact card once more on the whole text, now that the
		// Elementor-only texts are in place (its labels can be split between
		// the page text and those widgets).
		if ( $placed && $root && function_exists( 'rasb_lay_contact_card' ) && function_exists( 'rasb_layouts_on' ) && rasb_layouts_on() && ! $xp->query( './/*[contains(@class,"old-card--contact")]', $root )->length ) {
			$copy = $root->cloneNode( true );
			try {
				$lay = array();
				rasb_lay_contact_card( $dom, $root, $lay );
			} catch ( Throwable $e ) {
				while ( $root->firstChild ) {
					$root->removeChild( $root->firstChild );
				}
				while ( $copy->firstChild ) {
					$root->appendChild( $copy->firstChild );
				}
			}
		}
		if ( $placed && $root ) {
			$content = '';
			foreach ( $root->childNodes as $child ) {
				$content .= $dom->saveHTML( $child );
			}
		}
	} else {
		$rest = $extras['texts'];
	}
	$html = '';
	if ( $extras['images'] ) {
		$gallery = '';
		foreach ( $extras['images'] as $img ) {
			$id    = $img[0] ? $img[0] : (int) attachment_url_to_postid( $img[1] );
			if ( ! rasb_extras_image_exists( $img, $id ) ) {
				continue; // 0.9.13: file missing in uploads (404): no broken image.
			}
			$fleet = function_exists( 'rasb_fleet_photo_html' ) ? rasb_fleet_photo_html( (int) $id, (string) $img[1], (string) $img[2] ) : ''; // 0.8.6: fleet photo of the same bike.
			$gallery .= '' !== $fleet ? $fleet : ( $id && wp_attachment_is_image( $id )
				? wp_get_attachment_image( $id, 'medium_large', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) )
				: '<img src="' . esc_url( $img[1] ) . '" alt="' . esc_attr( $img[2] ) . '" loading="lazy" decoding="async">' );
		}
		if ( '' !== $gallery ) { // No gallery box when every photo is missing.
			$html .= '<div class="prose-gallery old-extras__gallery">' . $gallery . '</div>';
		}
	}
	$texts = '';
	foreach ( $rest as $text ) {
		$clean  = wp_kses_post( preg_replace( '#<(/?)h1\b#i', '<$1h2', $text ) ); // Rule 4: never an H1.
		$texts .= preg_match( '#<(?:p|ul|ol|h[2-6]|table|blockquote|div)\b#i', $clean ) ? $clean : '<p>' . $clean . '</p>';
	}
	// 0.8.9: the old text layouts on the Elementor-only texts too (all of
	// them together: a contact block can be several widgets); same words.
	$html .= function_exists( 'rasb_layouts_html' ) ? rasb_layouts_html( $texts ) : $texts;
	return '' !== $html ? $content . "\n" . '<div class="old-extras">' . $html . '</div>' : $content;
}

/**
 * HTML as XML for DOMDocumentFragment::appendXML() (entities decoded,
 * void tags closed).
 *
 * @param string $html HTML.
 * @return string
 */
function rasb_extras_xml( $html ) {
	$doc      = new DOMDocument();
	$internal = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?><div id="x">' . $html . '</div>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$box = $doc->getElementById( 'x' );
	$xml = '';
	if ( $box ) {
		foreach ( $box->childNodes as $child ) {
			$xml .= $doc->saveXML( $child );
		}
	}
	return $xml;
}

add_filter( 'the_content', 'rasb_team_grid_content', 22 ); // After the cleaner (20) and the extras (21).
/**
 * About us team (0.6.3, display only): the team line ("Benjamin Managing
 * Director / Nob / Customer Service / Tanny / Business Development
 * Manager") and its photos become a grid of cards, photo + name + role
 * (3 columns, 2 on tablets, 1 on phones). Same words, same photos; done
 * only when every line of the block is a name or a role and the number of
 * photos next to it is the number of people, else the page is left as it
 * is.
 *
 * @param string $content HTML.
 * @return string
 */
function rasb_team_grid_content( $content ) {
	if ( is_admin() || ! is_singular() || false === stripos( (string) $content, '<img' ) || ! class_exists( 'DOMDocument' ) ) {
		return $content;
	}
	return rasb_team_grid( $content );
}

/**
 * The people of a team block: [name, role] list, or null when a line is
 * neither (then nothing is changed).
 *
 * @param string[] $lines Lines of the block.
 * @return array<int,array{0:string,1:string}>|null
 */
function rasb_team_people( $lines ) {
	$role    = rasb_extras_role_regex();
	$people  = array();
	$pending = '';
	foreach ( $lines as $line ) {
		if ( preg_match( '/^(' . $role . ')$/u', $line ) ) {
			if ( '' === $pending ) {
				return null;
			}
			$people[] = array( $pending, $line );
			$pending  = '';
		} elseif ( preg_match( '/^(.+?)\s+(' . $role . ')$/u', $line, $m ) && '' === $pending ) {
			$people[] = array( trim( $m[1] ), $m[2] );
		} elseif ( '' === $pending && count( preg_split( '/\s+/u', $line ) ) <= 4 ) {
			$pending = $line;
		} else {
			return null;
		}
	}
	return ( '' === $pending && count( $people ) >= 2 ) ? $people : null;
}

/**
 * People of a block holding photos inline, each photo followed by its
 * person's text, starting with the photo's alt (the name): [img, name,
 * role] list, or null when the block does not read exactly like that
 * (text before the first photo, a text not starting with the alt, an
 * empty role). Links are read as their text (the old "#" link on a name
 * goes, its text stays).
 *
 * @param DOMElement $block Block.
 * @return array<int,array{0:DOMElement,1:string,2:string}>|null
 */
function rasb_team_inline_people( $block ) {
	$segments = array();
	$current  = null;
	$walk     = static function ( $node ) use ( &$walk, &$segments, &$current ) {
		foreach ( iterator_to_array( $node->childNodes ) as $c ) {
			if ( $c instanceof DOMElement && 'img' === $c->nodeName ) {
				if ( null !== $current ) {
					$segments[] = $current;
				}
				$current = array( $c, '' );
			} elseif ( $c instanceof DOMText ) {
				if ( null === $current ) {
					if ( '' !== trim( str_replace( "\xC2\xA0", ' ', $c->nodeValue ) ) ) {
						$segments = null;
						return;
					}
					continue;
				}
				$current[1] .= $c->nodeValue;
			} elseif ( $c instanceof DOMElement && 'br' === $c->nodeName ) {
				if ( null !== $current ) {
					$current[1] .= "\n";
				}
			} elseif ( $c instanceof DOMElement ) {
				if ( null === $current && '' !== trim( $c->textContent ) ) {
					$segments = null;
					return;
				}
				if ( null !== $current ) {
					$current[1] .= "\n";
				}
				$walk( $c );
				if ( null === $segments ) {
					return;
				}
				if ( null !== $current ) {
					$current[1] .= "\n";
				}
			}
		}
	};
	$walk( $block );
	if ( null === $segments ) {
		return null;
	}
	if ( null !== $current ) {
		$segments[] = $current;
	}
	if ( count( $segments ) < 2 ) {
		return null;
	}
	$people = array();
	foreach ( $segments as $seg ) {
		$alt  = trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $seg[0]->getAttribute( 'alt' ) ) );
		$text = trim( (string) preg_replace( '/[ \t\x{00A0}]+/u', ' ', $seg[1] ) );
		$flat = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		if ( '' === $alt || 0 !== mb_stripos( $flat, $alt ) ) {
			return null;
		}
		$name = mb_substr( $flat, 0, mb_strlen( $alt ) );
		$role = trim( mb_substr( $flat, mb_strlen( $alt ) ) );
		if ( '' === $role ) {
			return null;
		}
		$people[] = array( $seg[0], $name, $role );
	}
	foreach ( $people as $person ) {
		$person[0]->parentNode->removeChild( $person[0] ); // Moved into its card.
	}
	return $people;
}

/**
 * The grid element: one card (photo, name, role) per person.
 *
 * @param DOMDocument $dom   Document.
 * @param array       $cards [img, name, role] list.
 * @return DOMElement
 */
function rasb_team_grid_element( $dom, $cards ) {
	$grid = $dom->createElement( 'div' );
	$grid->setAttribute( 'class', 'team-grid' );
	foreach ( $cards as $card ) {
		$fig = $dom->createElement( 'figure' );
		$fig->setAttribute( 'class', 'team-card' );
		$fig->appendChild( $card[0] );
		$cap  = $dom->createElement( 'figcaption' );
		$name = $dom->createElement( 'b' );
		$name->setAttribute( 'class', 'team-card__name' );
		$name->appendChild( $dom->createTextNode( $card[1] ) );
		$role = $dom->createElement( 'span' );
		$role->setAttribute( 'class', 'team-card__role' );
		$role->appendChild( $dom->createTextNode( $card[2] ) );
		$cap->appendChild( $name );
		$cap->appendChild( $role );
		$fig->appendChild( $cap );
		$grid->appendChild( $fig );
	}
	return $grid;
}

/**
 * Builds the team grid in some HTML (see rasb_team_grid_content()).
 *
 * @param string $content HTML.
 * @return string
 */
function rasb_team_grid( $content ) {
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-team">' . $content . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp   = new DOMXPath( $dom );
	$root = $xp->query( '//div[@id="rasb-team"]' )->item( 0 );
	if ( ! $root ) {
		return $content;
	}
	// Pattern 1 (the real About us page): one block holding the photos
	// inline, each followed by its person's text, the photo's alt being
	// the name ("<img alt=Nob>Nob<br>Customer Service<img alt=Tanny>…").
	foreach ( $xp->query( './/p|.//div[not(.//p)]', $root ) as $el ) {
		if ( $xp->query( './/img', $el )->length < 2 ) {
			continue;
		}
		$cards = rasb_team_inline_people( $el );
		if ( $cards ) {
			$grid = rasb_team_grid_element( $dom, $cards );
			$el->parentNode->replaceChild( $grid, $el );
			$out = '';
			foreach ( $root->childNodes as $child ) {
				$out .= $dom->saveHTML( $child );
			}
			return $out;
		}
	}

	// Pattern 2: a block of "Name Role" lines, the photos before / after it.
	$block  = null;
	$people = null;
	foreach ( $xp->query( './/p|.//li|.//div[not(.//p)]', $root ) as $el ) {
		if ( $xp->query( './/img', $el )->length || preg_match_all( '/' . rasb_extras_role_regex() . '/u', (string) $el->textContent ) < 2 ) {
			continue;
		}
		$lines  = array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', preg_replace( '/[ \t\x{00A0}]+/u', ' ', rasb_extras_lines( $el ) ) ) ), 'strlen' ) );
		$people = rasb_team_people( $lines );
		if ( $people ) {
			$block = $el;
			break;
		}
	}
	if ( ! $block ) {
		return $content;
	}
	$n    = count( $people );
	$imgs = iterator_to_array( $xp->query( 'preceding::img', $block ) );
	$imgs = array_values( array_filter( $imgs, static function ( $img ) use ( $root ) { return rasb_dom_contains( $root, $img ); } ) );
	$imgs = count( $imgs ) >= $n ? array_slice( $imgs, -$n ) : array_slice( iterator_to_array( $xp->query( 'following::img', $block ) ), 0, $n );
	if ( count( $imgs ) !== $n ) {
		return $content;
	}
	$cards = array();
	foreach ( $people as $i => $person ) {
		$img = $imgs[ $i ];
		$box = $img->parentNode;
		$img->parentNode->removeChild( $img ); // Moved, not copied.
		// Containers left empty by the move go.
		while ( $box && $box !== $root && '' === trim( $box->textContent ) && ! $xp->query( './/img', $box )->length ) {
			$up = $box->parentNode;
			$up->removeChild( $box );
			$box = $up;
		}
		$cards[] = array( $img, $person[0], $person[1] );
	}
	$block->parentNode->replaceChild( rasb_team_grid_element( $dom, $cards ), $block );
	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return $out;
}

/**
 * Does an old gallery image's file exist (0.9.13: PCX gallery photos 404 on
 * staging and live)? Its attachment's file when known, else the uploads
 * path of its URL (rasb_upload_url_exists(), cached). A missing one is
 * listed in $GLOBALS['rasb_missing_images'] (Tools → Page word check).
 *
 * @param array $img [id, url, alt].
 * @param int   $id  Attachment ID (0 = unknown).
 * @return bool
 */
function rasb_extras_image_exists( $img, $id ) {
	$url = (string) ( $img[1] ?? '' );
	$ok  = true;
	if ( $id && function_exists( 'get_attached_file' ) && '' !== (string) get_attached_file( $id ) ) {
		$ok = is_file( (string) get_attached_file( $id ) );
	} elseif ( '' !== $url && function_exists( 'rasb_upload_url_exists' ) ) {
		$ok = rasb_upload_url_exists( $url );
	}
	if ( ! $ok ) {
		$GLOBALS['rasb_missing_images'][] = '' !== $url ? $url : (string) get_attached_file( $id );
	}
	return $ok;
}

