<?php
/**
 * Cleans the old (Elementor) page text on every page and post.
 *
 * Pages keep their old text for SEO, but it holds old prices, old buttons
 * and Elementor leftovers. the_content of the page being viewed is
 * filtered (bike pages, category pages, standard pages, posts, contact).
 * It works on the full Elementor output (Elementor on) and on the stripped
 * copy Elementor saved in post_content (Elementor off: no div / span, and
 * loose text like "350 ฿ ฿ 300").
 *
 * Removed:
 * - prices: every <p>, <li>, <tr>, <td>/<th> (whole row) and <h2>-<h6>
 *   whose text holds a number next to ฿, THB, baht or บาท (also split by
 *   <br> or line breaks: "฿<br>300"); Elementor price table / list widgets;
 * - lone values: elements or loose text that are only a currency sign, only
 *   a number, or a price fragment ("/ day"). An inline span / b only goes
 *   when its block is a fragment, so "Engine: <b>125</b> cc" stays. Table
 *   cells: see rasb_clean_content();
 * - old hero lines: "#1 motorbike rental in Bangkok", "since 2013",
 *   "From … THB / day only";
 * - old buttons and links: "E-MAIL", "CALL", "BOOK NOW", "Get it",
 *   "Read more", "Click here…" (when they stand alone, never a link inside
 *   a sentence);
 * - "BE THE FIRST", "AMAZING RIDE", short ALL-CAPS "… RATES" lines (also
 *   in lists and cells), lists that are only "MOST POPULAR / CONVENIENT /
 *   CITY SAVVY", old forms, Google Maps iframes, lone [shortcodes];
 * - short leftover lines: any standalone block, link or button of 3 words
 *   or fewer (5 in ALL CAPS), linked or not (see step 8b for what is kept);
 * - old price boxes: a button link next to a short slogan ("Get it" /
 *   "BE THE FIRST", "E-MAIL US" / "AMAZING RIDE") with the box's title
 *   heading(s), photo and feature list (step 7b);
 * - blocks, lists and photos that are on the page 2+ times: the repeats,
 *   or all of them when under 12 words (step 9b);
 * - old reviews: star glyphs, testimonial / star-rating widgets, small
 *   avatars next to a short text; broken icon-font glyphs;
 * - any heading with RATES / PRICES / PRICE LIST (with its block), and
 *   short headings left with nothing under them;
 * - category pages: old teasers (short heading + photo + tagline, like the
 *   old bike list or "AUTOMATIC SCOOTERS" + photo), which repeat the bike
 *   cards and "Other classes", and the "OUR MOTORBIKES" line over them;
 * - rate headings ("Rates", "Honda Click 125cc rates", "Daily", "Weekly",
 *   "Monthly"…) left with nothing under them, a heading repeating the page
 *   H1, the same heading twice in a row, emptied tables / lists /
 *   paragraphs / Elementor widgets, columns and sections.
 *
 * On bike pages, spec pairs ("Wheel" / "Cast Wheel" accordion items,
 * "Torque: 11.2 Nm" lines, a heading / bold line / div label such as
 * "Engine" or "Bore:" followed by a short value) are taken out of the text
 * and returned, so the template puts them in the Specs table. Front Tire =
 * Front Tyre (merged). This runs first, before any short-line removal. On
 * other pages (old bike pages outside the fleet), 3+ known spec labels
 * become a table in the text. Images are returned too (bike gallery).
 *
 * Presentation: 2+ images in a row become a 2-column gallery, "Tip:" /
 * "Note:" paragraphs become the yellow box, and on standard pages the first
 * paragraph gets the "lead" class.
 *
 * All other text and headings are kept. Editors see "X old lines hidden on
 * this page" under the content (rasb_editor_note()).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'the_content', 'rasb_filter_content', 20 ); // After shortcodes (11), so Elementor output is included.
/**
 * the_content filter: cleans the content of the page being viewed.
 *
 * @param string $content HTML.
 * @return string
 */
function rasb_filter_content( $content ) {
	$post_id = get_the_ID();
	if ( is_admin() || ! $post_id || ! is_singular() || (int) get_queried_object_id() !== (int) $post_id ) {
		return $content;
	}
	if ( rasb_is_raw_view() ) {
		// Samples for tests/fetch-samples.php: the text as it is, marked.
		return "\n<!--rasb-raw-start-->\n" . $content . "\n<!--rasb-raw-end-->\n";
	}
	// Glued Elementor widgets apart, counters' real numbers, carousel
	// button labels out (inc/elementor-extras.php).
	if ( function_exists( 'rasb_extras_prep' ) ) {
		$content = rasb_extras_prep( $content, $post_id, true );
	}
	rasb_price_page( $post_id ); // Page-bound price exceptions (lesson prices).
	// 0.9.1: an error in the cleaner never shows "critical error": retry
	// without the layouts, else the page text as it is (logged).
	$args = rasb_content_clean_args( get_post( $post_id ) );
	if ( function_exists( 'rasb_special_page_group' ) && in_array( rasb_special_page_group( $post_id ), array( 'lang', 'party', 'tours' ), true ) ) {
		$args['layouts'] = false; // Plain page layout (client, 11 Dec 2026): no cards, no Book buttons.
	}
	try {
		$result = rasb_clean_content( $content, $args );
	} catch ( Throwable $e ) {
		error_log( 'RASB cleaner error on post ' . $post_id . ': ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		try {
			$result = rasb_clean_content( $content, array_merge( $args, array( 'layouts' => false ) ) );
		} catch ( Throwable $e2 ) {
			return $content;
		}
	}
	rasb_content_result( $post_id, $result );
	return $result['html'];
}

/**
 * ?rasb_raw=1 shows the page text without the cleaner, for the leftover
 * report (tests/fetch-samples.php). Only on the staging server: the site
 * address must end in "cloudwaysapps.com", so it never works on the live
 * domain.
 *
 * @return bool
 */
function rasb_is_raw_view() {
	static $raw = null;
	if ( null === $raw ) {
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$raw  = isset( $_GET['rasb_raw'] ) && '1' === $_GET['rasb_raw'] // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
			&& '.cloudwaysapps.com' === substr( '.' . $host, -18 );
	}
	return $raw;
}

add_action( 'template_redirect', 'rasb_raw_view_headers' );
/**
 * Raw view: not indexed, not cached.
 */
function rasb_raw_view_headers() {
	if ( rasb_is_raw_view() ) {
		header( 'X-Robots-Tag: noindex, nofollow' );
		nocache_headers();
	}
}

/**
 * Cleaning options for a post.
 *
 * @param WP_Post $post Post.
 * @return array{titles:string[],specs:bool,lead:bool,teasers:?string[]}
 */
function rasb_content_clean_args( $post ) {
	$template = get_page_template_slug( $post );
	if ( rasb_is_bike_page( $post ) ) {
		$bike = rasb_get_bike( $post );
		return array(
			'titles'      => array( $bike['name'] ), // The H1 of bike pages is the bike name.
			'specs'       => true,
			'lead'        => false,
			// "Photos from the old page text": Hide = no images in the text either.
			'drop_images' => isset( $bike['old_photos'] ) && ! $bike['old_photos'],
			// Rule 2: every old word stays, except the old price lines
			// (client, 23 Nov 2026: hidden, they contradict the real prices).
			'keep_words'  => true,
			'h1_to_h2'    => true,
			'layouts'     => function_exists( 'rasb_layouts_on' ) && rasb_layouts_on(),
			'book_url'    => function_exists( 'rasb_whatsapp_url' ) ? rasb_whatsapp_url( rasb_bike_whatsapp_message( $bike ) ) : '',
			'bike'        => $bike, // 0.8.4: prices of the Rental options card.
			'post_id'     => (int) $post->ID, // 0.9.31: keyword alts.
		);
	}
	$titles = array( get_the_title( $post ), (string) rasb_field( 'rasb_page_title', $post->ID ) );
	if ( RASB_CATEGORY_TEMPLATE === $template ) {
		$titles[] = function_exists( 'rasb_category_page_texts' ) ? rasb_category_page_texts( $post->ID, rasb_category_class( $post->ID ) )['title'] : rasb_category_texts( (string) get_post_meta( $post->ID, 'rasb_category_class', true ) )['title'];
	}
	return array(
		'titles'  => array_filter( $titles ),
		'specs'   => false,
		'lead'    => ! in_array( $template, array( RASB_CATEGORY_TEMPLATE, RASB_CONTACT_TEMPLATE, RASB_FAQ_TEMPLATE ), true ),
		// FAQ page: only rental prices go (per day / week / month), so an
		// answer like "passport and a deposit of 2000 THB" stays.
		'rental_prices_only' => RASB_FAQ_TEMPLATE === $template,
		// Category pages: the old bike list (photo + model heading + tagline)
		// repeats the bike cards above it.
		'teasers' => RASB_CATEGORY_TEMPLATE === $template ? wp_list_pluck( rasb_get_bikes(), 'name' ) : null,
		// Rule 2 (steps 4–5): every page and post keeps every old word (old
		// buttons, short lines, repeats and prices included: the price
		// exception is for the homepage and the bike pages only). Only the
		// old form and the old Google map go (step 1).
		'keep_words' => true,
		// Rule 4: every template prints the one H1 of the page; old H1s
		// become H2.
		'h1_to_h2'   => true,
		'layouts'    => function_exists( 'rasb_layouts_on' ) && rasb_layouts_on(),
		'post_id'    => (int) $post->ID, // 0.9.31: keyword alts.
	);
}

/**
 * Stores / reads the cleaning result of a post (per request).
 *
 * @param int        $post_id Post ID.
 * @param array|null $result  Result to store, or null to read.
 * @return array{html:string,removed:int,specs:array,images:array}
 */
function rasb_content_result( $post_id, $result = null ) {
	static $results = array();
	if ( null !== $result ) {
		$results[ $post_id ] = $result;
	}
	return $results[ $post_id ] ?? array(
		'html'    => '',
		'removed' => 0,
		'specs'   => array(),
		'images'  => array(),
		'first'   => null,
	);
}

/**
 * Number of old lines hidden on a post (0 before the content is rendered).
 *
 * @param int $post_id Post ID.
 * @return int
 */
function rasb_hidden_lines( $post_id ) {
	return (int) rasb_content_result( $post_id )['removed'];
}

/**
 * Prints the editors-only note under the content: "X old lines hidden".
 *
 * @param int  $post_id Post ID.
 * @param bool $hidden  True when "Hide old page text" is on.
 */
function rasb_editor_note( $post_id, $hidden = false ) {
	if ( ! is_user_logged_in() || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$count = rasb_hidden_lines( $post_id );
	if ( $hidden ) {
		$note = __( 'Old page text hidden on this page ("Hide old page text" is on).', 'rasb' );
	} elseif ( $count ) {
		/* translators: %d: number of hidden lines. */
		$note = sprintf( _n( '%d old line hidden on this page', '%d old lines hidden on this page', $count, 'rasb' ), $count );
	} else {
		return;
	}
	printf(
		'<p class="editor-note">%1$s <span>%2$s</span></p>',
		esc_html( $note ),
		esc_html__( '(only editors see this)', 'rasb' )
	);
}

/* -------------------------------------------------------------------------
 * Text tests
 * ---------------------------------------------------------------------- */

/**
 * Text with every kind of space / line break collapsed to one space.
 *
 * @param string $text Text.
 * @return string Trimmed.
 */
function rasb_norm_text( $text ) {
	$text = preg_replace( '/[\p{Zs}\s]+/u', ' ', (string) $text );
	return null === $text ? '' : trim( $text );
}

/**
 * Comparison key of a heading: lower case letters and digits only, and a
 * trailing "cc" dropped ("HONDA CLICK 125CC" = "Honda Click 125").
 *
 * @param string $text Text.
 * @return string
 */
function rasb_text_key( $text ) {
	$text = rasb_norm_text( $text );
	$key  = preg_replace( '/[^\p{L}\p{N}]+/u', '', function_exists( 'mb_strtolower' ) ? mb_strtolower( $text ) : strtolower( $text ) );
	return preg_replace( '/(\d)cc$/', '$1', (string) $key );
}

/**
 * Comparison key of a heading, with plurals ignored ("MOTORBIKES RENTALS
 * NEAR ME" = "Motorbike rentals near me").
 *
 * @param string $text Text.
 * @return string
 */
function rasb_heading_key( $text ) {
	return rasb_text_key( preg_replace( '/(?<=\p{L})s\b/iu', '', rasb_norm_text( $text ) ) );
}

/**
 * Does this text contain a price? Matches "฿250", "฿ 1,500", "THB 2 000",
 * "250 baht", "1.500 บาท", "2,000-3,000 THB", "250.- baht"... Line breaks
 * count as spaces and <br> adds nothing, so "฿<br>300" matches too.
 *
 * @param string $text Plain text.
 * @return bool
 */
function rasb_has_price( $text ) {
	$text = rasb_norm_text( $text );
	if ( '' === $text ) {
		return false;
	}
	$cur = '(?:฿|(?<![a-z])(?:thb|bahts?)(?![a-z])|บาท)';
	$num = '(?:\d{1,3}(?:[,. ]\d{3})+|\d+)(?:\.\d+)?';
	return (bool) preg_match( '/' . $cur . ' ?[:.\-]? ?' . $num . '|' . $num . ' ?(?:\.-|-|–)? ?' . $cur . '/iu', $text );
}

/**
 * A rental price: a price about a day, week, month, night or hour ("300
 * THB / day", "1,400 baht per week"). A deposit amount is not one.
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_is_rental_price( $text ) {
	return rasb_has_price( $text ) && (bool) preg_match( '/\b(?:day|days|daily|week|weeks|weekly|month|months|monthly|night|nights|hour|hours|per)\b|\//iu', rasb_norm_text( $text ) );
}

/**
 * Is the whole text only a currency sign?
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_is_lone_currency( $text ) {
	return (bool) preg_match( '/^(?:฿|thb|baht|บาท)$/iu', rasb_norm_text( $text ) );
}

/**
 * Is the whole text only a number ("300", "1,400", "250.-")?
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_is_lone_number( $text ) {
	return (bool) preg_match( '/^(?:\d{1,3}(?:[,. ]\d{3})+|\d+)(?:\.\d+)?(?:\.-)?$/u', rasb_norm_text( $text ) );
}

/**
 * Is the whole text a price fragment ("฿ 300 / day", "/ day", "1,400 per
 * week")? It must hold a digit, a currency or a "/".
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_is_price_fragment( $text ) {
	$text = rasb_norm_text( $text );
	if ( '' === $text || ! preg_match( '/[\d฿\/]|thb|bahts?|บาท/iu', $text ) ) {
		return false;
	}
	$rest = preg_replace( '/฿|บาท|(?<![a-z])(?:thb|baht|from|only|per|days?|daily|weeks?|weekly|months?|monthly)(?![a-z])|[\d\s,.:\/\-–!]+/iu', '', $text );
	return null !== $rest && '' === trim( $rest );
}

/**
 * Old hero lines: "#1 motorbike rental in Bangkok", short lines with
 * "since 2013", "From 300 THB / day only!!!!".
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_is_old_hero_line( $text ) {
	$text = rasb_norm_text( $text );
	if ( '' === $text || strlen( $text ) > 120 ) {
		return false;
	}
	if ( preg_match( '/#\s*1\s+(?:motorbike|motorcycle|scooter|bike)s?\s+rentals?\s+in\s+bangkok/iu', $text ) ) {
		return true;
	}
	if ( strlen( $text ) <= 40 && preg_match( '/\bsince\s+2013\b/iu', $text ) ) {
		return true;
	}
	return strlen( $text ) <= 60 && (bool) preg_match( '/^from\b.{0,40}?(?:\/|\bper\b)\s*(?:day|week|month)\b/iu', $text );
}

/**
 * Regex of an old price figure (client, 23 Nov 2026: on every page only the
 * figures are hidden, the rest of the line stays): a number with its
 * currency, either side ("300 THB", "฿1,500", "1500 baht", "350THB",
 * "1,000-1,500 ฿"), with its period when it is glued to it ("/ day",
 * "per week", "a month", "/Day", "/ วัน").
 *
 * @return string
 */
function rasb_price_figure_regex() {
	$sp   = '[\s\x{00A0}\x{2009}\x{202F}]*'; // Spaces, line breaks, non-breaking spaces (price tables: "฿ 350").
	$num  = '(?:\d{1,3}(?:[,.\x{00A0} ]\d{3})+|\d+)(?:\.\d+)?';
	$numr = $num . '(?:' . $sp . '[-–]' . $sp . $num . ')?';
	$cur  = '(?:฿|(?<![\p{L}])(?:thb|bahts?)(?![\p{L}])|บาท)'; // 0.14.5: "bahts" (French copies).
	$unit = '(?:' . $sp . '(?:\/|per|a)' . $sp . '(?:days?|nights?|weeks?|months?|hours?|hrs?|วัน|คืน|สัปดาห์|เดือน|ชั่วโมง)(?![\p{L}]))?';
	// 0.14.5: a letter may stand right before (Japanese "から฿47,000"); not a digit.
	return '/(?<![\p{N}.,])(?:' . $cur . $sp . '[:.]?' . $sp . $numr . '(?:\.-)?|' . $numr . $sp . '(?:\.-|-)?' . $sp . $cur . ')' . $unit . '/iu';
}

/**
 * Is this figure a current deposit, kept visible (client, 24 Nov 2026,
 * /rent-motorcycle-bangkok/ FAQ: "deposit of 2000THB")? Yes when "deposit"
 * (or มัดจำ) comes right before it ("deposit of", "deposit is", "deposit:",
 * "deposit from") and its amount is one of today's deposits (the bikes'
 * deposits, MRB's data). Any other figure stays hidden.
 *
 * @param string $before Text before the figure.
 * @param string $figure The figure ("2000THB").
 * @param string $after  Text after the figure.
 * @return bool
 */
function rasb_is_current_deposit_figure( $before, $figure, $after = '' ) {
	$before = mb_substr( (string) $before, -60 );
	$after  = mb_substr( (string) $after, 0, 40 );
	// 0.13.1: the same rule in the old French / Russian copies ("une caution
	// de 2000 thb", "2000 thb de dépôt de garantie", "Депозит – … 2000 батов").
	$word_before = preg_match( '/(?:\bdeposits?|มัดจำ|\bcaution|\bdépôt(?:[\s\x{00A0}]+de[\s\x{00A0}]+garantie)?|депозит)(?:[\s\x{00A0}]+(?:of|is|from|about|only|de|du))?[\s\x{00A0}:–—-]*$/iu', $before );
	$word_after  = preg_match( '/^[\s\x{00A0}]*(?:de|of)?[\s\x{00A0}]*(?:dépôt|caution|deposit)/iu', $after );
	if ( ! $word_before && ! $word_after ) {
		return false;
	}
	if ( ! preg_match( '/\d[\d,.\x{00A0} ]*/u', (string) $figure, $m ) ) {
		return false;
	}
	$amount = (float) preg_replace( '/[^\d.]/', '', preg_replace( '/[.,](?=\d{3}\b)/', '', $m[0] ) );
	return $amount > 0 && in_array( $amount, rasb_current_deposits(), true );
}

/**
 * The page whose text is being cleaned (slug), for page-bound price
 * exceptions: set by the content filter, rasb_extras() and the page word
 * check; '' = unknown (no page-bound exception applies).
 *
 * @param WP_Post|int|string|null $post Page to set; null = only read.
 * @return string Slug of the page now set.
 */
function rasb_price_page( $post = null ) {
	if ( null !== $post ) {
		$post                     = $post ? get_post( $post ) : null;
		$GLOBALS['rasb_price_page'] = $post ? (string) $post->post_name : '';
	}
	return (string) ( $GLOBALS['rasb_price_page'] ?? '' );
}

/**
 * Is this figure one of today's riding lesson prices on the riding lesson
 * page (client, 24 Nov 2026: "Automatic 1500 Baht · Manual 1800 Baht" show,
 * they match MRB today)? Only the two 1-hour prices of the Customizer, only
 * on /motorcycle-driving-lesson-in-bangkok/.
 *
 * @param string $figure The figure ("1500 Baht").
 * @return bool
 */
function rasb_is_current_lesson_figure( $figure ) {
	if ( ! defined( 'RASB_LESSON_SLUG' ) || RASB_LESSON_SLUG !== rasb_price_page() || ! function_exists( 'rasb_lesson_price' ) ) {
		return false;
	}
	if ( preg_match( '/(?:\/|per|a)\s*(?:days?|weeks?|months?)/iu', (string) $figure ) || ! preg_match( '/\d[\d,.\x{00A0} ]*/u', (string) $figure, $m ) ) {
		return false;
	}
	$amount = (float) preg_replace( '/[^\d.]/', '', preg_replace( '/[.,](?=\d{3}\b)/', '', $m[0] ) );
	return $amount > 0 && in_array( $amount, array( rasb_lesson_price( 'auto', '1h' ), rasb_lesson_price( 'manual', '1h' ) ), true );
}

/**
 * Today's deposits (the bikes' deposits, plus the "from" deposit).
 *
 * @return float[]
 */
function rasb_current_deposits() {
	static $list = null;
	if ( null === $list ) {
		$list = array();
		if ( function_exists( 'rasb_get_bikes' ) ) {
			foreach ( rasb_get_bikes() as $bike ) {
				if ( ! empty( $bike['deposit'] ) ) {
					$list[] = (float) $bike['deposit'];
				}
			}
		}
		if ( ! $list ) {
			$list[] = 2000.0; // the project rules section 4: "from ฿2,000".
		}
		$list = array_values( array_unique( $list ) );
	}
	return $list;
}

/**
 * The old price figures in a text.
 *
 * @param string $text Text.
 * @return string[]
 */
function rasb_price_figures( $text ) {
	preg_match_all( rasb_price_figure_regex(), (string) $text, $m );
	return array_values( array_filter( array_map( 'trim', $m[0] ), 'strlen' ) );
}

/**
 * Removes the old price figures of every text node under $root (the rest
 * of each line stays) and returns what was hidden: [line, figure] list,
 * the line being the text of the figure's block before the change.
 *
 * @param DOMXPath $xp   XPath.
 * @param DOMNode  $root Root.
 * @return array<int,array{0:string,1:string}>
 */
function rasb_dom_hide_price_figures( $xp, $root ) {
	$hidden = array();
	$re     = rasb_price_figure_regex();
	$blocks = array( 'p', 'li', 'td', 'th', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'section', 'article', 'dd', 'dt', 'figcaption', 'blockquote', 'table', 'tr', 'ul', 'ol' );
	$block  = static function ( $node ) use ( $root, $blocks ) {
		for ( $b = $node->parentNode; $b && $b !== $root; $b = $b->parentNode ) {
			if ( in_array( $b->nodeName, $blocks, true ) ) {
				return $b;
			}
		}
		return $root;
	};
	// Runs of consecutive text nodes of the same block: a figure split
	// across tags ("<span>฿</span><span>350</span>", "฿<br>350") is one text.
	$runs = array();
	$last = null;
	foreach ( iterator_to_array( $xp->query( './/text()', $root ) ) as $node ) {
		$b = $block( $node );
		if ( $last !== $b || ! $runs ) {
			$runs[] = array();
			$last   = $b;
		}
		$runs[ count( $runs ) - 1 ][] = $node;
	}
	foreach ( $runs as $run ) {
		$text = '';
		$map  = array(); // [start, end, node] (bytes).
		foreach ( $run as $node ) {
			if ( '' !== $text ) {
				$text .= ' ';
			}
			$start = strlen( $text );
			$text .= (string) $node->nodeValue;
			$map[] = array( $start, strlen( $text ), $node );
		}
		if ( ! preg_match( '/\d/', $text ) || ! preg_match_all( $re, $text, $m, PREG_OFFSET_CAPTURE ) ) {
			continue;
		}
		$cut  = array(); // spl_object_id => [node, [[from, to] (node bytes)]].
		foreach ( $m[0] as $hit ) {
			if ( '' === trim( $hit[0] ) ) {
				continue;
			}
			$from = $hit[1];
			$to   = $hit[1] + strlen( $hit[0] );
			// Approved exception (client, 24 Nov 2026): a current deposit
			// ("deposit of 2000THB") is not an old price: it stays visible.
			if ( rasb_is_current_deposit_figure( substr( $text, 0, $from ), $hit[0], substr( $text, $to ) ) ) {
				$GLOBALS['rasb_kept_deposits'][] = array( rasb_norm_text( $text ), rasb_norm_text( $hit[0] ), __( 'current deposit', 'rasb' ) );
				continue;
			}
			// Approved exception (client, 24 Nov 2026): the riding lesson page's
			// 1-hour prices (automatic ฿1,500, manual ฿1,800) are today's prices.
			if ( rasb_is_current_lesson_figure( $hit[0] ) ) {
				$GLOBALS['rasb_kept_deposits'][] = array( rasb_norm_text( $text ), rasb_norm_text( $hit[0] ), __( 'current riding lesson price (1 hour)', 'rasb' ) );
				continue;
			}
			// The old line: the block's text, or about 80 characters around
			// the figure when the block is long (stripped Elementor text).
			$line = rasb_norm_text( $text );
			if ( mb_strlen( $line ) > 200 ) {
				$before = rasb_norm_text( substr( $text, 0, $from ) );
				$after  = rasb_norm_text( substr( $text, $to ) );
				$line   = ( mb_strlen( $before ) > 80 ? '… ' . mb_substr( $before, -80 ) : $before ) . ' ' . rasb_norm_text( $hit[0] ) . ' ' . ( mb_strlen( $after ) > 80 ? mb_substr( $after, 0, 80 ) . ' …' : $after );
			}
			$hidden[] = array( trim( $line ), rasb_norm_text( $hit[0] ) );
			foreach ( $map as $part ) {
				$a = max( $from, $part[0] );
				$z = min( $to, $part[1] );
				if ( $a < $z ) {
					$id = spl_object_id( $part[2] );
					if ( ! isset( $cut[ $id ] ) ) {
						$cut[ $id ] = array( $part[2], array() );
					}
					$cut[ $id ][1][] = array( $a - $part[0], $z - $part[0] );
				}
			}
		}
		foreach ( $cut as $item ) {
			$v = (string) $item[0]->nodeValue;
			usort(
				$item[1],
				static function ( $x, $y ) {
					return $y[0] - $x[0];
				}
			);
			foreach ( $item[1] as $range ) {
				$v = substr( $v, 0, $range[0] ) . substr( $v, $range[1] );
			}
			$v = (string) preg_replace( '/[ \t]+(?=[,.;:!?)])/u', '', $v ); // "from , deposit ." → "from, deposit."
			$item[0]->nodeValue = (string) preg_replace( '/[ \t]{2,}/u', ' ', $v );
		}
	}
	return $hidden;
}

/**
 * A bit of an old price line, hidden on bike pages (client, 23 Nov 2026,
 * rule 2 exception: they contradict the real prices): a short line with a
 * price ("Daily: 300 THB", "1,400 THB / week", up to 8 words), a lone
 * number or currency, a price fragment, or a rate heading ("Daily",
 * "Rates"). A sentence that only mentions a price is not one.
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_is_old_price_bit( $text ) {
	$text = rasb_norm_text( $text );
	if ( '' === $text ) {
		return false;
	}
	return ( rasb_has_price( $text ) && rasb_word_count( $text ) <= 8 )
		|| rasb_is_lone_number( $text ) || rasb_is_lone_currency( $text ) || rasb_is_price_fragment( $text ) || rasb_is_rate_heading( $text );
}

/**
 * Rate headings: "Rates", "Prices", "Daily", "Weekly rate", "Per month",
 * "Honda Click 125cc rates"...
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_is_rate_heading( $text ) {
	$text = rasb_norm_text( $text );
	return (bool) preg_match( '/^(?:our |the )?(?:rental )?(?:rates?|prices?|pricing|price list|daily|weekly|monthly|per (?:day|week|month)|day|week|month)(?: (?:rates?|prices?|rental|price list))?\s*:?$/iu', $text )
		|| ( strlen( $text ) <= 60 && (bool) preg_match( '/\b(?:rental )?(?:rates|prices|price list)\s*:?$/iu', $text ) );
}

/**
 * Old button / link texts: "E-MAIL", "CALL", "BOOK NOW", "Get it",
 * "Read more", "Click here…".
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_is_junk_link( $text ) {
	return (bool) preg_match(
		'/^(?:e-?mail(?: us)?|call(?: us| now)?|(?:book|reserve|rent)(?: (?:it|this bike|your bike))? now(?: (?:on|via) (?:whatsapp|line))?|get it|read more|click here.*)[^\p{L}\p{N}]*$/iu',
		rasb_norm_text( $text )
	);
}

/**
 * Other old Elementor texts: "BE THE FIRST", "AMAZING RIDE" (price box
 * ribbons), a short ALL-CAPS "… RATES" / "… PRICES" line that is not a
 * heading ("SECOND-HAND MOTORBIKES RATES" in a list or a cell), a lone
 * [shortcode].
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_is_junk_text( $text ) {
	$text = rasb_norm_text( $text );
	return (bool) preg_match( '/^(?:be the first|amazing ride)[!.]*$/iu', $text )
		|| (bool) preg_match( '/^\[\/?[a-z][a-z0-9_-]*(?:\s[^\]]*)?\]$/i', $text )
		|| ( rasb_word_count( $text ) <= 6 && rasb_is_caps( $text ) && (bool) preg_match( '/\b(?:rates|prices)\s*:?$/iu', $text ) );
}

/**
 * "Label: value" spec line ("Torque: 11.2 Nm", "Fuel tank: 5.5 L").
 *
 * @param string $text Text.
 * @return array{0:string,1:string}|null
 */
function rasb_spec_line( $text ) {
	$text = rasb_norm_text( $text );
	if ( strlen( $text ) > 110 || ! preg_match( '/^([\p{L}][\p{L}\p{N} .\/()&-]{0,28}?)\s*:\s*(\S.{0,90})$/u', $text, $m ) ) {
		return null;
	}
	$label = trim( $m[1] );
	$stop  = '/^(?:tip|note|warning|important|please|ps|p\.s|update|address|e-?mail|phone|tel|telephone|whatsapp|line|open|opening hours|hours|price|prices|deposit|location|website|facebook|instagram|q|a|question|answer)$/i';
	if ( preg_match( $stop, $label ) || str_word_count( $label ) > 4 ) {
		return null;
	}
	return array( $label, trim( $m[2] ) );
}

/**
 * Number of words in a text ("E-MAIL US" = 2).
 *
 * @param string $text Text.
 * @return int
 */
function rasb_word_count( $text ) {
	$text = rasb_norm_text( $text );
	return '' === $text ? 0 : count( preg_split( '/\s+/u', $text ) );
}

/**
 * Heading about rates or prices ("HONDA CLICK 125CC RATES", "DRIVING
 * LICENSE CLASSES RATES", "Our prices", "Price list").
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_is_price_heading( $text ) {
	return (bool) preg_match( '/\b(?:rates|prices|price\s*list)\b/iu', rasb_norm_text( $text ) );
}

/**
 * Known spec label ("Engine", "Fuel System", "Front Tyre", "Seat height"...).
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_is_spec_label( $text ) {
	$text = trim( rasb_norm_text( $text ), " :\t" );
	if ( '' === $text || strlen( $text ) > 40 || rasb_word_count( $text ) > 5 ) {
		return false;
	}
	return (bool) preg_match(
		'/^(?:engine(?: type| description| capacity)?|displacement|capacity|cylinders?|valves?|fuel(?: system| tank(?: capacity)?| capacity| consumption| control| use| economy)?|compression(?: ratio)?|cooling(?: system)?|bore(?: x stroke| and stroke)?|stroke|(?:front |rear )?brakes?|(?:front |rear )?(?:disc|rim)s?|(?:front |rear |rare )?(?:tyres?|tires?)|wheels?(?: size)?|(?:max(?:imum)? )?torque|(?:max(?:imum)? )?power(?: output)?|horsepower|(?:dry |curb |kerb |wet )?weight|seat height|wheelbase|ground clearance|transmission|gearbox|gear ratios?|(?:primary |final )?(?:reduction|drive)(?: ratio)?|(?:number of )?gears|g?clutch|starter|starting system|ignition|spark plug(?: type)?|lubrication|(?:engine )?oil capacity|(?:front |rear )?suspension|frame|chassis|dimensions|(?:overall )?(?:length|width|height)|(?:top|max(?:imum)?) speed|battery|headlight|lighting|tail ?light|air filter|carburett?or|rake|trail)$/iu',
		$text
	);
}

/**
 * Splits a spec value that holds another "Label: value" pair with a known
 * spec label: "Final drive: Belt" → ['', 'Final drive', 'Belt'],
 * "Automatic Final drive: Belt" → ['Automatic', 'Final drive', 'Belt'].
 * "8.8:1" or "Paper wet" are not split.
 *
 * @param string $value Value.
 * @return array{0:string,1:string,2:string}|null [rest of the value, label, value].
 */
function rasb_spec_split( $value ) {
	if ( ! preg_match( '/^(.*?\p{L})\s*:\s*(\S.*)$/u', (string) $value, $m ) ) {
		return null;
	}
	$words = preg_split( '/\s+/u', trim( $m[1] ) );
	for ( $n = min( 4, count( $words ) ); $n >= 1; $n-- ) {
		$label = implode( ' ', array_slice( $words, -$n ) );
		if ( rasb_is_spec_label( $label ) ) {
			return array( trim( implode( ' ', array_slice( $words, 0, -$n ) ), " ,;-–" ), $label, trim( $m[2] ) );
		}
	}
	return null;
}

/**
 * Comparison key of a spec label: "Front Tire" = "Front Tyre", the old
 * "Rare Tire" typo = "Rear Tyre".
 *
 * @param string $label Label.
 * @return string
 */
function rasb_spec_key( $label ) {
	$key = rasb_text_key( trim( rasb_norm_text( $label ), " :\t" ) );
	return str_replace( array( 'tires', 'tire', 'tyres', 'rare', 'glutch' ), array( 'tyre', 'tyre', 'tyre', 'rear', 'clutch' ), $key );
}

/**
 * Review marker: star glyphs (★ ☆ ⭐) or 3+ broken icon-font glyphs.
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_has_review_stars( $text ) {
	return (bool) preg_match( '/[★☆⭐✩✪✫✭✮✯]/u', (string) $text ) || preg_match_all( '/[\x{E000}-\x{F8FF}]/u', (string) $text ) >= 3;
}

/* -------------------------------------------------------------------------
 * Cleaning
 * ---------------------------------------------------------------------- */

/**
 * Cleans some HTML (see the file header).
 *
 * @param string $html HTML.
 * @param array  $args { titles: H1 texts, specs: extract specs, lead: mark the first paragraph }.
 * @return array{html:string,removed:int,specs:array,images:array}
 */
function rasb_clean_content( $html, $args = array() ) {
	$args   = wp_parse_args(
		$args,
		array(
			'titles' => array(),
			'specs'   => false,
			'lead'    => false,
			'teasers' => null,
			'rental_prices_only' => false,
			'drop_images' => false,
			'keep_words'  => false,
			'hide_prices' => false, // Legacy (0.5.5–0.6.4): whole old price bits went with keep_words. Not used since 0.6.5.
			'hide_figures' => true, // client, 23 Nov 2026: old price figures hidden on every page, the rest of the line stays.
			'h1_to_h2'    => false, // Rule 4: the template prints the page's one H1; old H1s become H2.
			'layouts'     => false, // 0.8.0: old text layouts (inc/layouts.php).
			'book_url'    => '',    // Book buttons of the layouts (bike pages: this bike).
			'bike'        => null,  // Bike data (bike pages).
			'post_id'     => 0,     // 0.9.31: page of the text (keyword alts, inc/keyword-alt.php); 0 = off.
		)
	);
	$result = array(
		'html'           => (string) $html,
		'removed'        => 0,
		'specs'          => array(),
		'images'         => array(),
		'first'          => null,
		'dropped_images' => array(),
		'figures'        => array(), // Old price figures hidden: [line, figure].
		'alts'           => array(), // 0.9.31: every image of the text, alt before / after (keyword alts).
	);
	if ( '' === trim( (string) $html ) ) {
		return $result;
	}
	if ( ! class_exists( 'DOMDocument' ) ) {
		$result['html'] = rasb_clean_content_regex( $html, $result['removed'] );
		return $result;
	}

	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$loaded   = $dom->loadHTML(
		'<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-root">' . $html . '</div></body></html>',
		LIBXML_NONET
	);
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );

	$xp   = new DOMXPath( $dom );
	$root = $loaded ? $xp->query( '//div[@id="rasb-root"]' )->item( 0 ) : null;
	if ( ! $root ) {
		$result['html'] = rasb_clean_content_regex( $html, $result['removed'] );
		return $result;
	}

	$removed = 0;
	$tables  = array(); // Tables that lost rows.
	// keep_words (rule 2, RASB step 4: bike pages): after step 1 (old forms,
	// Google Maps iframes), nothing that holds a word is removed: old
	// prices, buttons, short lines and repeats stay. Only empty leftovers,
	// glyphs and lone currency signs go; specs still move to the table.
	$keep    = false;
	$remove  = static function ( $node ) use ( $root, &$tables, &$removed, &$keep ) {
		if ( ! $node || ! rasb_dom_attached( $node, $root ) ) {
			return;
		}
		if ( $keep && preg_match( '/[\p{L}\p{N}]/u', (string) $node->textContent ) ) {
			return;
		}
		$table = 'table' === $node->nodeName ? null : rasb_dom_closest( $node, array( 'table' ), $root );
		if ( $table ) {
			$tables[ spl_object_id( $table ) ] = $table;
		}
		if ( isset( $GLOBALS['rasb_clean_trace'] ) ) { // tests/report-leftovers.php --why, Tools → Page word check.
			$caller                       = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 2 );
			$GLOBALS['rasb_clean_trace'][] = array( ( $caller[1]['function'] ?? '' ) . ':' . ( $caller[0]['line'] ?? '' ), $node->nodeName, mb_substr( rasb_norm_text( $node->textContent ), 0, 90 ), rasb_norm_text( $node->textContent ) ); // [3]: full text (Tools → Page word check).
		}
		$node->parentNode->removeChild( $node );
		++$removed;
	};
	$blocks = './/p|.//li|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//span|.//strong|.//b|.//em|.//div|.//figcaption';

	// 0. Old lazy-load images (0.9.11): the real file is in data-src, src is
	// empty or a placeholder and the old lazy-load script no longer runs.
	$result['lazy_fixed'] = rasb_dom_fix_lazy_images( $root );

	// 1. Old forms, Google Maps iframes, inline SVG icons / dividers (they
	// have no size without Elementor's CSS and stretch the page).
	foreach ( iterator_to_array( $xp->query( './/svg', $root ) ) as $svg ) {
		if ( rasb_dom_attached( $svg, $root ) ) {
			$svg->parentNode->removeChild( $svg );
		}
	}
	foreach ( iterator_to_array( $xp->query( './/form', $root ) ) as $form ) {
		$remove( rasb_dom_closest_class( $form, array( 'elementor-widget-form' ), $root ) ?: $form );
	}
	foreach ( iterator_to_array( $xp->query( './/iframe', $root ) ) as $frame ) {
		if ( preg_match( '#google\.[a-z.]+/maps|maps\.google\.#i', (string) $frame->getAttribute( 'src' ) ) ) {
			$remove( rasb_dom_closest_class( $frame, array( 'elementor-widget-google_maps' ), $root ) ?: $frame );
		}
	}
	$keep = (bool) $args['keep_words'];
	// Old price figures (client, 23 Nov 2026): with keep_words, only the
	// figures go, on every page; each one is listed (page word check,
	// "Hidden prices").
	if ( $keep && $args['hide_figures'] ) {
		$result['figures'] = rasb_dom_hide_price_figures( $xp, $root );
	}

	// 1a. Spec pairs, before any short-line removal (which would drop a label
	// like "Bore" and leave "52.4 mm" alone, or the other way round). Bike
	// pages: they go to the Specs table. Other pages (old bike pages that are
	// not in the fleet): 3+ known spec labels become a table in the text,
	// where the specs were; fewer, and the text is left as it was.
	$backup = $args['specs'] ? null : $root->cloneNode( true );
	$specs  = rasb_dom_extract_specs( $xp, $root, (bool) $args['keep_words'] );
	$mark   = $xp->query( './/comment()[.="rasb-specs"]', $root )->item( 0 );
	if ( $args['specs'] ) {
		foreach ( $specs as $spec ) {
			$result['specs'][] = array( $spec[0], $spec[1] );
		}
	} elseif ( count( array_filter( array_column( $specs, 2 ) ) ) >= 3 && $mark ) {
		$table = $dom->createElement( 'table' );
		$body  = $dom->createElement( 'tbody' );
		$table->setAttribute( 'class', 'prose-specs' );
		$table->appendChild( $body );
		foreach ( $specs as $spec ) {
			$row = $dom->createElement( 'tr' );
			$row->appendChild( $dom->createElement( 'th' ) )->appendChild( $dom->createTextNode( $spec[0] ) );
			$row->appendChild( $dom->createElement( 'td' ) )->appendChild( $dom->createTextNode( $spec[1] ) );
			$body->appendChild( $row );
		}
		$mark->parentNode->insertBefore( $table, $mark );
	} elseif ( $specs ) {
		while ( $root->firstChild ) {
			$root->removeChild( $root->firstChild );
		}
		while ( $backup->firstChild ) {
			$root->appendChild( $backup->firstChild );
		}
	}
	foreach ( iterator_to_array( $xp->query( './/comment()[.="rasb-specs"]', $root ) ) as $mark ) {
		$mark->parentNode->removeChild( $mark );
	}

	// 1b. Old review blocks: star ratings, testimonial widgets, small
	// avatars next to a short text. Broken icon-font glyphs are dropped.
	$review_classes = array( 'elementor-widget-testimonial', 'elementor-testimonial', 'elementor-widget-reviews', 'elementor-star-rating', 'elementor-widget-star-rating', 'star-rating', 'e-rating', 'testimonial', 'testimonials', 'fa-star', 'fa-star-o', 'fa-star-half-o' );
	// 0.9.11: with the old text layouts on, review photos are the review
	// cards' author photos (rasb_lay_cite_reviews() …): never removed here
	// (their src used to be empty, lazy-load, so this step never saw them).
	$keep_photos = ! empty( $args['layouts'] );
	foreach ( iterator_to_array( $xp->query( rasb_xpath_classes( $review_classes ), $root ) ) as $el ) {
		if ( rasb_dom_attached( $el, $root ) ) {
			$block = rasb_dom_review_block( $el, $root );
			if ( $keep_photos && $block instanceof DOMElement && ( 'img' === $block->nodeName || $block->getElementsByTagName( 'img' )->length ) ) {
				continue;
			}
			$remove( $block );
		}
	}
	foreach ( iterator_to_array( $xp->query( './/text()', $root ) ) as $text ) {
		if ( ! rasb_dom_attached( $text, $root ) ) {
			continue;
		}
		if ( rasb_has_review_stars( $text->textContent ) ) {
			$remove( rasb_dom_review_block( $text, $root ) );
			continue;
		}
		$clean = preg_replace( '/[\x{E000}-\x{F8FF}]/u', '', $text->textContent );
		if ( null !== $clean && $clean !== $text->textContent ) {
			$text->nodeValue = $clean; // Broken icon glyphs (tofu boxes).
		}
	}
	foreach ( $keep_photos ? array() : iterator_to_array( $xp->query( './/img', $root ) ) as $img ) {
		if ( ! rasb_dom_attached( $img, $root ) || ! rasb_dom_is_avatar( $img ) ) {
			continue;
		}
		$box = $img;
		while ( $box->parentNode && $box->parentNode !== $root && rasb_word_count( $box->parentNode->textContent ) <= 60 && 1 === $box->parentNode->getElementsByTagName( 'img' )->length ) {
			$box = $box->parentNode;
		}
		$words = rasb_word_count( $box->textContent );
		if ( $words > 0 && $words <= 60 ) {
			$remove( $box ); // Avatar + short text: an old review.
		} elseif ( 0 === $words ) {
			// Avatar alone (Elementor off: the reviewer name <cite> and the
			// review text follow it as loose text). Up to 2 such pieces go
			// with it: loose text or inline elements only, never a block
			// like a paragraph, a heading or an image.
			for ( $i = 0; $i < 2; $i++ ) {
				$next   = rasb_dom_next_content( $box );
				$inline = $next instanceof DOMText || ( $next instanceof DOMElement && in_array( $next->nodeName, array( 'cite', 'span', 'strong', 'b', 'em', 'small', 'i', 'q' ), true ) && ! rasb_dom_has_media( $xp, $next ) );
				if ( ! $inline || rasb_word_count( $next->textContent ) > 150 ) {
					break;
				}
				$remove( $next );
			}
			$remove( $box );
		}
	}

	// 2. Elementor price table / price list widgets that show a price.
	foreach ( iterator_to_array( $xp->query( rasb_xpath_classes( array( 'elementor-widget-price-table', 'elementor-widget-price-list', 'elementor-price-table', 'elementor-price-list' ) ), $root ) ) as $el ) {
		if ( rasb_dom_attached( $el, $root ) && rasb_has_price( $el->textContent ) ) {
			$remove( $el );
		}
	}

	// 3. Text lines with a price (a cell goes with its whole row), old hero lines.
	rasb_dom_remove_innermost( $xp, $root, './/p|.//li|.//tr|.//td|.//th|.//h2|.//h3|.//h4|.//h5|.//h6', $args['rental_prices_only'] ? 'rasb_is_rental_price' : 'rasb_has_price', $remove, true );
	rasb_dom_remove_innermost( $xp, $root, $blocks, 'rasb_is_old_hero_line', $remove, false );

	// 4. "MOST POPULAR / CONVENIENT / CITY SAVVY" lists, "BE THE FIRST", lone [shortcodes].
	$tags = array( 'most popular', 'convenient', 'city savvy' );
	foreach ( iterator_to_array( $xp->query( './/ul|.//ol', $root ) ) as $list ) {
		$items = array();
		foreach ( $xp->query( './li', $list ) as $li ) {
			$items[] = strtolower( rasb_norm_text( $li->textContent ) );
		}
		// Also any list of short ALL-CAPS tags ("PRIVATE CLASSES / GREAT
		// TEACHERS / RIGHT GUIDANCE"): old price-table feature lists.
		$caps = count( $items ) >= 2;
		foreach ( $xp->query( './li', $list ) as $li ) {
			$text = rasb_norm_text( $li->textContent );
			$caps = $caps && rasb_word_count( $text ) <= 5 && rasb_is_caps( $text );
		}
		if ( $items && ( ! array_diff( $items, $tags ) || $caps ) ) {
			$remove( $list );
		}
	}
	rasb_dom_remove_innermost( $xp, $root, $blocks, 'rasb_is_junk_text', $remove, false );

	// 6. Elements that are only a currency sign, a number or a price fragment.
	$inline = array( 'span', 'strong', 'b', 'em' );
	foreach ( iterator_to_array( $xp->query( $blocks . '|.//td|.//th', $root ) ) as $el ) {
		if ( ! rasb_dom_attached( $el, $root ) || rasb_dom_has_media( $xp, $el ) ) {
			continue;
		}
		$text     = $el->textContent;
		$currency = rasb_is_lone_currency( $text );
		if ( ! $currency && ! rasb_is_lone_number( $text ) && ! rasb_is_price_fragment( $text ) ) {
			continue;
		}
		if ( in_array( $el->nodeName, array( 'td', 'th' ), true ) ) {
			// A currency-only cell removes its row; a number-only cell only
			// when the row talks about rates ("Seats | 2" stays).
			$row = rasb_dom_closest( $el, array( 'tr' ), $root );
			if ( $row && ( $currency || preg_match( '/\b(?:day|daily|week|weekly|month|monthly|price|prices|rate|rates|per|hour|hours)\b/iu', rasb_dom_row_text( $xp, $row ) ) ) ) {
				$remove( $row );
			}
			continue;
		}
		if ( in_array( $el->nodeName, $inline, true ) ) {
			$block = rasb_dom_closest( $el, array( 'p', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'td', 'th', 'figcaption' ), $root );
			if ( ! $block || ! rasb_is_price_fragment( $block->textContent ) ) {
				continue; // "Engine: <b>125</b> cc" stays.
			}
		}
		$remove( $el );
	}

	// 7. Loose text (Elementor off: "350", "฿", "BE THE FIRST" straight in the page).
	foreach ( iterator_to_array( $xp->query( './/text()', $root ) ) as $text ) {
		$parent = $text->parentNode;
		if ( ! $parent || ! rasb_dom_attached( $text, $root ) || ! in_array( $parent->nodeName, array( 'div', 'section', 'article' ), true ) ) {
			continue;
		}
		$value = $text->textContent;
		if ( '' !== rasb_norm_text( $value ) && ( rasb_has_price( $value ) || rasb_is_lone_currency( $value ) || rasb_is_price_fragment( $value ) || rasb_is_old_hero_line( $value ) || rasb_is_junk_text( $value ) ) ) {
			$remove( $text );
		}
	}

	// 7b. Old Elementor price boxes: a button link ("Get it", "E-MAIL US",
	// "BIG BIKES") next to a short slogan ("BE THE FIRST", "AMAZING RIDE",
	// "CHOOSE ME"). The whole box goes: its title heading(s) ("DRIVING
	// CLASS", "DAILY"), feature list, link and slogan.
	rasb_dom_remove_price_boxes( $xp, $root, $remove );

	// 8. Old buttons and links, only when they stand alone.
	foreach ( iterator_to_array( $xp->query( './/a|.//button', $root ) ) as $el ) {
		if ( ! rasb_dom_attached( $el, $root ) ) {
			continue;
		}
		$text   = $el->textContent;
		$button = rasb_dom_closest_class( $el, array( 'elementor-widget-button', 'elementor-button-wrapper', 'wp-block-button', 'wp-block-buttons' ), $root );
		if ( ! rasb_is_junk_link( $text ) ) {
			continue;
		}
		if ( $button ) {
			$remove( rasb_dom_closest_class( $el, array( 'elementor-widget-button', 'wp-block-buttons' ), $root ) ?: $button );
			continue;
		}
		$target = $el;
		$key    = rasb_norm_text( $text );
		while ( $target->parentNode && $target->parentNode !== $root && rasb_norm_text( $target->parentNode->textContent ) === $key ) {
			$target = $target->parentNode;
		}
		if ( $target->parentNode === $root || $target !== $el || rasb_norm_text( $target->parentNode->textContent ) === $key ) {
			$remove( $target ); // Alone in its block. A link inside a sentence stays.
		}
	}

	// 8b. Short leftover lines: any standalone block, link or button of 3
	// words or fewer ("Get it", "BE THE FIRST", "Click here", "E-MAIL US",
	// "CALL"), linked or not, nested in span / strong / i or not. Kept: text
	// inside a sentence, list, table, caption, quote or FAQ answer, a line
	// ending with "?", and the answer right after a question. Headings are
	// handled in step 9.
	$keep_inside = array( 'li', 'td', 'th', 'dt', 'dd', 'figcaption', 'blockquote', 'label', 'option', 'table', 'ul', 'ol', 'nav', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' );
	$containers  = array( 'div', 'section', 'article', 'main', 'aside', 'header', 'footer', 'body' );
	$candidates  = './/p|.//div|.//span|.//strong|.//b|.//em|.//i|.//a|.//button|.//small|.//text()';
	foreach ( iterator_to_array( $xp->query( $candidates, $root ) ) as $el ) {
		if ( ! rasb_dom_attached( $el, $root ) ) {
			continue;
		}
		$text = rasb_norm_text( $el->textContent );
		// Up to 3 words, or up to 5 in ALL CAPS ("TOURING AVAILABLE ON DEMAND").
		if ( '' === $text || rasb_word_count( $text ) > ( rasb_is_caps( $text ) ? 5 : 3 ) || '?' === substr( $text, -1 ) ) {
			continue;
		}
		if ( $el instanceof DOMElement && ( rasb_dom_has_media( $xp, $el ) || $xp->query( './/h1|.//h2|.//h3|.//h4|.//h5|.//h6', $el )->length ) ) {
			continue;
		}
		if ( rasb_dom_closest( $el, $keep_inside, $root ) || rasb_dom_closest_class( $el, array( 'elementor-tab-content', 'elementor-toggle-content', 'faq-answer', 'prose-gallery' ), $root ) ) {
			continue;
		}
		$target = $el;
		while ( $target->parentNode && $target->parentNode !== $root && rasb_norm_text( $target->parentNode->textContent ) === $text ) {
			$target = $target->parentNode;
		}
		$parent = $target->parentNode;
		if ( ! $parent || ( $parent !== $root && ! in_array( $parent->nodeName, $containers, true ) ) ) {
			continue; // Inside a sentence (p, h, li...).
		}
		if ( $target instanceof DOMElement && $xp->query( './/h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//img|.//iframe|.//video', $target )->length ) {
			continue;
		}
		$prev = rasb_dom_prev_content( $target );
		if ( $prev && '?' === substr( rasb_norm_text( $prev->textContent ), -1 ) ) {
			continue; // Short answer to a question ("Yes.").
		}
		$remove( $target );
	}

	// 9a. Category pages: old bike teasers (photo + model heading such as
	// "HONDA CLICK 125CC" or a bike name + short tagline), repeated by the
	// cards above. Other headings and paragraphs stay.
	if ( is_array( $args['teasers'] ) ) {
		rasb_dom_remove_teasers( $xp, $root, $args['teasers'], $remove );
	}

	// 9b. A block, list or image that is on the page 2+ times: the repeats
	// go, and all of them when short (under 12 words). Not on the FAQ page
	// (answers like "Yes." repeat).
	if ( ! $args['rental_prices_only'] ) {
		rasb_dom_remove_repeats( $xp, $root, $remove );
	}

	// 8c. Images: a broken one always goes (no src, or a file of this site's
	// uploads that does not exist: a broken image and a 404 in the console),
	// srcset files that do not exist are left out, and on a bike page whose
	// "Photos from the old page text" is Hide every image of the text goes
	// (the gallery above shows the bike). Each with its figure / link /
	// gallery box when that holds nothing else. Listed in the result.
	foreach ( iterator_to_array( $xp->query( './/img', $root ) ) as $img ) {
		if ( ! rasb_dom_attached( $img, $root ) ) {
			continue;
		}
		$src = rasb_dom_img_src( $img );
		$why = '';
		if ( '' === $src ) {
			$why = 'no src';
		} elseif ( ! rasb_upload_url_exists( $src ) ) {
			$why = 'missing file';
		} elseif ( ! empty( $args['drop_images'] ) ) {
			$why = 'hidden';
		}
		if ( '' !== $why ) {
			$result['dropped_images'][] = array(
				'src' => $src,
				'why' => $why,
			);
			$remove( rasb_dom_image_box( $img, $root ) );
			continue;
		}
		$srcset = trim( (string) $img->getAttribute( 'srcset' ) );
		if ( '' !== $srcset ) {
			$keep = array();
			foreach ( preg_split( '/,\s+(?=\S)/', $srcset ) as $candidate ) {
				$url = strtok( trim( $candidate ), ' ' );
				if ( false !== $url && rasb_upload_url_exists( $url ) ) {
					$keep[] = trim( $candidate );
				} elseif ( false !== $url ) {
					$result['dropped_images'][] = array(
						'src' => $url,
						'why' => 'missing srcset file',
					);
				}
			}
			if ( $keep ) {
				$img->setAttribute( 'srcset', implode( ', ', $keep ) );
			} else {
				$img->removeAttribute( 'srcset' );
				$img->removeAttribute( 'sizes' );
			}
		}
	}

	// 9. Emptied tables, then empty leftovers and heading clean-up (repeated,
	// as removing "Daily" can leave "Rates" with nothing under it).
	foreach ( $tables as $table ) {
		if ( ! rasb_dom_attached( $table, $root ) ) {
			continue;
		}
		$filled = false;
		foreach ( $xp->query( './/td', $table ) as $cell ) {
			if ( '' !== rasb_norm_text( $cell->textContent ) ) {
				$filled = true;
				break;
			}
		}
		if ( ! $filled ) {
			$remove( rasb_dom_closest( $table, array( 'figure' ), $root ) ?: $table );
		}
	}
	$keys = array_filter( array_map( 'rasb_text_key', (array) $args['titles'] ) );
	for ( $pass = 0; $pass < 5; $pass++ ) {
		rasb_dom_remove_empty( $xp, $root );
		$before = $removed;
		foreach ( iterator_to_array( $xp->query( './/h1|.//h2|.//h3|.//h4|.//h5|.//h6', $root ) ) as $heading ) {
			if ( ! rasb_dom_attached( $heading, $root ) ) {
				continue;
			}
			$block = rasb_dom_heading_block( $heading, $root );
			if ( in_array( rasb_text_key( $heading->textContent ), $keys, true ) ) {
				$remove( $block ); // Repeats the H1.
				continue;
			}
			$next  = rasb_dom_next_content( $block );
			$first = $next ? rasb_dom_first_heading( $xp, $next ) : null;
			if ( $first && rasb_heading_key( $first->textContent ) === rasb_heading_key( $heading->textContent ) ) {
				// Same heading twice in a row ("MOTORBIKES RENTALS NEAR ME" then
				// "Motorbike rentals near me"): the ALL-CAPS one goes, else the second.
				$remove( rasb_is_caps( $heading->textContent ) && ! rasb_is_caps( $first->textContent ) ? $block : rasb_dom_heading_block( $first, $root ) );
				continue;
			}
			if ( rasb_is_price_heading( $heading->textContent ) || rasb_is_rate_heading( $heading->textContent ) ) {
				$remove( $block ); // "HONDA CLICK 125CC RATES", "DAILY": always, even without a price.
				continue;
			}
			$empty = ! $next || ( $first && (int) substr( $first->nodeName, 1 ) <= (int) substr( $heading->nodeName, 1 ) );
			if ( $empty && rasb_word_count( $heading->textContent ) <= 8 ) {
				$remove( $block ); // Heading with nothing under it.
			}
		}
		if ( $removed === $before ) {
			break;
		}
	}
	rasb_dom_remove_empty( $xp, $root );

	// 10. Presentation: image galleries, tip boxes, lead paragraph.
	rasb_dom_group_images( $xp, $root, $dom );
	// Old images carry Elementor's small size hint ("(max-width: 300px) 100vw,
	// 300px"); in the prose a photo is full column width (or a gallery
	// column), so the browser picks a large enough file from the srcset.
	foreach ( $xp->query( './/img[@srcset]', $root ) as $img ) {
		$img->setAttribute( 'sizes', rasb_dom_closest_class( $img, array( 'prose-gallery' ), $root ) ? '(min-width: 900px) 380px, 50vw' : '(min-width: 900px) 760px, 100vw' );
	}
	foreach ( iterator_to_array( $xp->query( './/p', $root ) ) as $p ) {
		if ( preg_match( '/^(?:tip|note)\s*:/iu', rasb_norm_text( $p->textContent ) ) ) {
			$box  = $dom->createElement( 'div' );
			$mark = $dom->createElement( 'b', '!' );
			$box->setAttribute( 'class', 'tip-box' );
			$mark->setAttribute( 'class', 'tip-box__mark' );
			$mark->setAttribute( 'aria-hidden', 'true' );
			$p->parentNode->replaceChild( $box, $p );
			$box->appendChild( $mark );
			$box->appendChild( $p );
		}
	}
	if ( $args['lead'] ) {
		foreach ( $xp->query( './/p', $root ) as $p ) {
			if ( '' !== rasb_norm_text( $p->textContent ) && ! rasb_dom_closest_class( $p, array( 'tip-box' ), $root ) ) {
				$p->setAttribute( 'class', trim( $p->getAttribute( 'class' ) . ' lead' ) );
				break;
			}
		}
	}

	// 11. Images (bike gallery), without duplicates.
	$result['images'] = rasb_dom_images( $xp, $root );

	// 12. First real sentence (8+ words, not all caps, not an old line): a
	// hero lead when the page has no "Hero text" field (rasb_hero_lead()).
	foreach ( $xp->query( './/p', $root ) as $p ) {
		$text = rasb_norm_text( $p->textContent );
		if ( rasb_word_count( $text ) >= 8 && preg_match( '/\p{Ll}/u', $text ) && ! rasb_is_old_hero_line( $text ) && ! rasb_has_price( $text )
			&& ! rasb_dom_closest( $p, array( 'li', 'blockquote', 'td', 'figcaption' ), $root ) && ! rasb_dom_closest_class( $p, array( 'tip-box', 'elementor-tab-content', 'elementor-toggle-content' ), $root ) ) {
			$result['first'] = array(
				'text' => $text,
				'html' => $dom->saveHTML( $p ),
			);
			break;
		}
	}

	// 13. One H1 per page (rule 4): an H1 of the old text becomes an H2,
	// same text and inline markup (the template prints the page's H1).
	if ( $args['h1_to_h2'] ) {
		foreach ( iterator_to_array( $xp->query( './/h1', $root ) ) as $h1 ) {
			$h2 = $dom->createElement( 'h2' );
			while ( $h1->firstChild ) {
				$h2->appendChild( $h1->firstChild );
			}
			$h2->setAttribute( 'class', trim( $h1->getAttribute( 'class' ) . ' old-h1' ) );
			$h1->parentNode->replaceChild( $h2, $h1 );
		}
	}

	// 14. Old text layouts (0.8.0, inc/layouts.php): re-arranged and
	// styled, every word kept (Customizer switch "Old text layouts").
	if ( $args['layouts'] && function_exists( 'rasb_layouts' ) ) {
		rasb_layouts( $dom, $xp, $root, $args, $result );
	} elseif ( function_exists( 'rasb_hide_claims' ) ) {
		rasb_hide_claims( $dom, $root ); // 0.9.22: hidden claims also without the layouts.
	}

	// 15. Keyword alts (0.9.31, inc/keyword-alt.php): a Media Library photo
	// uses its Media Library alt only when it starts with this page's Rank Math
	// focus keyword; otherwise the page-text alt stays.
	if ( $args['post_id'] && function_exists( 'rasb_dom_keyword_alts' ) ) {
		$result['alts'] = rasb_dom_keyword_alts( $xp, $root, (int) $args['post_id'] );
	}

	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	$result['replaced'] = array();
	$result['html']     = rasb_approved_replace( $out, $result['replaced'] );
	// 0.8.4: a long e-mail in the contact card breaks only after the "@".
	$result['html'] = (string) preg_replace( '#(<a href="mailto:[^"]*"[^>]*>(?:<span data-no-translation>)?[^<@]*@)(?!<wbr>)#', '$1<wbr>', $result['html'] );
	$result['removed']  = $removed;
	return $result;
}

/**
 * Words replaced at display time with the client's written OK (the page text is
 * not rewritten): [regex, replacement, label]. client, 24 Nov 2026: the old
 * e-mail in the FAQ "How to contact us" line (1-word exception to rule 2).
 *
 * @return array<int,array{0:string,1:string,2:string}>
 */
function rasb_approved_replacements() {
	// 0.9.37 (client, 30 Nov 2026): today's e-mail is the Customizer's
	// (rasb_email(), contact@rentascooterbangkok.com), never typed here;
	// the [at] form of the old line is kept. 'nt': shown with
	// data-no-translation (TranslatePress never keeps an old Thai copy).
	$mail   = function_exists( 'rasb_email' ) ? rasb_email() : '';
	$mail   = is_email( $mail ) ? $mail : 'contact@rentascooterbangkok.com';
	$at     = strrpos( $mail, '@' );
	$quote  = static function ( $s ) {
		return str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), $s );
	};
	$to_new = $quote( substr( $mail, 0, $at ) ) . '$1$2$3' . $quote( substr( $mail, $at + 1 ) );
	return array(
		array(
			'/benjamin\.conrazier(\s*)(@|&#0?64;|\[at\]|\(at\)|\{at\})(\s*)gmail\.com/i',
			$to_new,
			__( 'Old e-mail → today\'s e-mail (client, 24 Nov 2026, 1-word exception)', 'rasb' ),
			'nt' => true,
		),
		// 0.8.0 (client, 24 Nov 2026, same exception): the old contact block of
		// Big Bike Rental and Motorcycle rental in Bangkok.
		array(
			'/tanny\.bkkfrenchtouch(\s*)(@|&#0?64;|\[at\]|\(at\)|\{at\})(\s*)gmail\.com/i',
			$to_new,
			__( 'Old e-mail → today\'s e-mail (client, 24 Nov 2026, 1-word exception)', 'rasb' ),
			'nt' => true,
		),
		// 0.9.37 (client, 30 Nov 2026): the shop's former address in the old
		// page texts (also [at] / (at) forms, glued to a phone, mailto: links)
		// → today's (Customizer). Off when the Customizer still has the old one.
		array(
			'rentascooterbangkok.com' === strtolower( substr( $mail, $at + 1 ) ) ? '/(?!)/' : '/contact(\s*)(@|&#0?64;|\[at\]|\(at\)|\{at\})(\s*)rentascooterbangkok\.com\b/i',
			$to_new,
			__( 'Former shop e-mail → today\'s e-mail (client, 30 Nov 2026)', 'rasb' ),
			'nt' => true,
		),
		// 0.8.5 (client, 24 Nov 2026): Nob's title on the team cards, only right
		// after "Nob" (tags / spaces between); "customer service" anywhere
		// else stays. 4th item: the old words listed (not "Nob").
		array(
			'/(\bNob\b(?:\s|&nbsp;|<[^>]*>)*)Customer\s+Service\b/',
			'$1Scooter Rental Manager',
			__( 'Nob\'s title: Customer Service → Scooter Rental Manager (client, 24 Nov 2026)', 'rasb' ),
			'Customer Service',
			'Scooter Rental Manager',
		),
		// 0.9.14 (client, 27 Nov 2026): the shop is open Monday–Saturday,
		// closed on Sunday. Big Bike Rental's info card said "Sun – Sat:
		// 10:00-18:00 · Open Daily" (only that time followed by "Open Daily").
		array(
			'/\bSun(\s*[-–]\s*)Sat(\s*:\s*10[:.]00\s*[-–]\s*18[:.]00)((?:\s|&nbsp;|·|&middot;|<[^>]*>)*)Open\s+Daily\b/iu',
			'Mon$1Sat$2$3Sunday closed',
			__( 'Big Bike Rental hours corrected: Sun – Sat · Open Daily → Mon – Sat · Sunday closed (client, 27 Nov 2026)', 'rasb' ),
			'Sun Open Daily',
			'Mon Sunday closed',
		),
		// 0.9.15 (client, 27 Nov 2026: "anywhere else that says 7 days"): the
		// homepage and Contact page "working hours Mon - Sun (Open All Day) :
		// 10:00-18:00" (hyphen or en dash) → "Mon – Sat: 10:00-18:00 (Sunday
		// closed)". On /th/ the theme prints the Thai line itself (no
		// translation: TranslatePress kept its old 7-day Thai).
		array(
			'/\bMon(?:\s|&nbsp;)*[-–](?:\s|&nbsp;)*Sun(?:\s|&nbsp;|<[^>]*>)*\((?:\s|&nbsp;)*Open(?:\s|&nbsp;)+All(?:\s|&nbsp;)+Day(?:\s|&nbsp;)*\)(?:\s|&nbsp;|<[^>]*>)*:(?:\s|&nbsp;|<[^>]*>)*(10[:.]00(?:\s|&nbsp;)*[-–](?:\s|&nbsp;)*18[:.]00)/iu',
			( function_exists( 'rasb_is_thai' ) && rasb_is_thai() ) ? '<span data-no-translation>จันทร์ – เสาร์: $1 (หยุดวันอาทิตย์)</span>' : 'Mon – Sat: $1 (Sunday closed)',
			__( 'Homepage / Contact hours corrected: Mon – Sun (Open All Day) → Mon – Sat (Sunday closed) (client, 27 Nov 2026)', 'rasb' ),
			'Sun Open All Day',
			'Sat Sunday closed',
		),
		// 0.9.22 (client, 27 Nov 2026): KSR page "available 24/7" → "available
		// Mon–Sat 10:00–18:00" (hours from the Customizer); Thai printed on /th/.
		array(
			'rent-kawasaki-ksr-in-bangkok' === ( function_exists( 'rasb_price_page' ) ? rasb_price_page() : '' ) ? '/\\bavailable(\\s|&nbsp;)+24(?:\\s|&nbsp;)*\\/(?:\\s|&nbsp;)*7\\b/iu' : '/(?!)/',
			( function_exists( 'rasb_is_thai' ) && rasb_is_thai() ) ? 'available$1<span data-no-translation>จันทร์–เสาร์ ' . ( function_exists( 'rasb_contact' ) ? rasb_contact( 'rasb_hours' ) : '10:00–18:00' ) . '</span>' : 'available$1Mon–Sat ' . ( function_exists( 'rasb_contact' ) ? rasb_contact( 'rasb_hours' ) : '10:00–18:00' ),
			__( 'KSR page: available 24/7 → available Mon–Sat 10:00–18:00 (client, 27 Nov 2026)', 'rasb' ),
			'24/7',
			'Mon–Sat 10:00–18:00',
		),
		// The theme's own "24/7" sentence (Tools → Text fixes, if applied to
		// a page before 0.9.14) said "every day".
		array(
			'/We answer on WhatsApp every day (\d{1,2}[:.]\d{2}\s*[–-]\s*\d{1,2}[:.]\d{2}), and our night bot takes bookings after hours\./u',
			'We answer on WhatsApp Mon–Sat $1, and our night bot takes bookings evenings and Sundays.',
			__( 'Hours corrected in the Text fixes sentence (client, 27 Nov 2026)', 'rasb' ),
			'every day after hours',
			'Mon–Sat evenings and Sundays',
		),
	);
}

/**
 * Is an offset of an HTML string inside a tag (an attribute value), not
 * in the text? The last "<" before it comes after the last ">".
 *
 * @param string $html   HTML.
 * @param int    $offset Byte offset.
 * @return bool
 */
function rasb_in_attribute( $html, $offset ) {
	$before = substr( (string) $html, 0, (int) $offset );
	$lt     = strrpos( $before, '<' );
	$gt     = strrpos( $before, '>' );
	return false !== $lt && ( false === $gt || $lt > $gt );
}

/**
 * Applies rasb_approved_replacements() to HTML (text and links).
 *
 * @param string $html HTML.
 * @param array  $done Filled with [old, new, label] per replacement.
 * @param bool   $wrap 0.9.38: false for plain text printed escaped (no
 *                     <span data-no-translation> around e-mails).
 * @return string
 */
function rasb_approved_replace( $html, &$done = array(), $wrap = true ) {
	foreach ( rasb_approved_replacements() as $rule ) {
		$text = (string) $html;
		$html = (string) preg_replace_callback(
			$rule[0],
			static function ( $m ) use ( $rule, &$done, $text, $wrap ) {
				$new = preg_replace( $rule[0], $rule[1], $m[0][0] );
				// A link's "mailto:" is not page text: replaced, not listed.
				if ( 'mailto:' !== strtolower( substr( $text, max( 0, $m[0][1] - 7 ), 7 ) ) ) {
					// Rules with a 4th / 5th item list only the replaced words.
					$done[] = isset( $rule[3] ) ? array( $rule[3], $rule[4] ?? $new, $rule[2] ) : array( $m[0][0], $new, $rule[2] );
					// 0.9.37: e-mails in the text are never translated (Thai).
					if ( $wrap && ! empty( $rule['nt'] ) && ! rasb_in_attribute( $text, $m[0][1] ) ) {
						$new = '<span data-no-translation>' . $new . '</span>';
					}
				}
				return $new;
			},
			$text,
			-1,
			$count,
			PREG_OFFSET_CAPTURE
		);
	}
	return $html;
}

/**
 * Is the text in capitals ("BE THE FIRST", "160 CC")?
 *
 * @param string $text Text.
 * @return bool
 */
function rasb_is_caps( $text ) {
	return (bool) preg_match( '/\p{Lu}.*\p{Lu}/u', (string) $text ) && ! preg_match( '/\p{Ll}/u', (string) $text );
}

/**
 * Does an element hold a real sentence: a paragraph, list item or loose
 * text of $limit words or more?
 *
 * @param DOMXPath $xp    XPath.
 * @param DOMNode  $el    Element.
 * @param int      $limit Words.
 * @return bool
 */
function rasb_dom_has_long_text( $xp, $el, $limit = 12 ) {
	if ( $el instanceof DOMText ) {
		return rasb_word_count( $el->textContent ) >= $limit;
	}
	if ( rasb_word_count( $el->textContent ) < $limit ) {
		return false;
	}
	foreach ( $xp->query( './/p|.//li|.//blockquote|.//td|.//dd|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//text()[parent::div or parent::section or parent::article]', $el ) as $part ) {
		if ( rasb_word_count( $part->textContent ) >= $limit ) {
			return true;
		}
	}
	return in_array( $el->nodeName, array( 'p', 'li', 'blockquote', 'td', 'dd' ), true );
}

/**
 * The next / previous piece of text in reading order (not inside $node),
 * as the largest element holding only that text.
 *
 * @param DOMNode $node Node.
 * @param DOMNode $root Root.
 * @param bool    $next Next (true) or previous (false).
 * @return DOMNode|null
 */
function rasb_dom_near_text( $node, $root, $next ) {
	$n = $node;
	while ( $n && $n !== $root ) {
		$sib = $next ? $n->nextSibling : $n->previousSibling;
		while ( $sib ) {
			if ( '' !== rasb_norm_text( $sib->textContent ) ) {
				// Go down to the first / last text inside it.
				$texts = array();
				if ( $sib instanceof DOMText ) {
					$texts[] = $sib;
				} else {
					foreach ( ( new DOMXPath( $sib->ownerDocument ) )->query( './/text()[normalize-space()]', $sib ) as $t ) {
						$texts[] = $t;
					}
				}
				$text = $next ? $texts[0] : $texts[ count( $texts ) - 1 ];
				$key  = rasb_norm_text( $text->textContent );
				$unit = $text;
				while ( $unit->parentNode && $unit->parentNode !== $root && rasb_norm_text( $unit->parentNode->textContent ) === $key ) {
					$unit = $unit->parentNode;
				}
				// A line broken by <br> is one line: its whole block.
				$block = rasb_dom_closest( $unit, array( 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'blockquote' ), $root );
				return $block ? $block : $unit;
			}
			$sib = $next ? $sib->nextSibling : $sib->previousSibling;
		}
		$n = $n->parentNode;
	}
	return null;
}

/**
 * Removes old Elementor price boxes (see step 7b of rasb_clean_content()).
 *
 * A box is found by its button: a standalone link or button of 1–3 words
 * with a real link (or an old button text), with a short slogan (1–4
 * words, not a heading, not a link, not a sentence) just before or after
 * it. The box is the largest element around the button without a real
 * sentence, plus the short blocks and headings right before it (its
 * title, feature list: stopped by a sentence, a photo or a long heading)
 * and the slogan right after it.
 *
 * @param DOMXPath $xp     XPath.
 * @param DOMNode  $root   Root.
 * @param callable $remove Removes one node (and counts it).
 */
function rasb_dom_remove_price_boxes( $xp, $root, $remove ) {
	$containers = array( 'div', 'section', 'article', 'main', 'aside', 'header', 'footer', 'figure' );
	$slogan     = static function ( $unit ) use ( $xp ) {
		if ( ! $unit ) {
			return false;
		}
		$text = rasb_norm_text( $unit->textContent );
		if ( '' === $text || rasb_word_count( $text ) > 4 || preg_match( '/[.?:!,;]$/u', $text ) || rasb_has_price( $text ) ) {
			return false;
		}
		if ( $unit instanceof DOMElement && ( preg_match( '/^(?:h[1-6]|a|button|li|ul|ol|td|th)$/', $unit->nodeName ) || $xp->query( './/a|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//li', $unit )->length ) ) {
			return false;
		}
		return ! ( $unit->parentNode && in_array( $unit->parentNode->nodeName, array( 'a', 'button', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) );
	};
	foreach ( iterator_to_array( $xp->query( './/a|.//button', $root ) ) as $cta ) {
		if ( ! rasb_dom_attached( $cta, $root ) ) {
			continue;
		}
		$text = rasb_norm_text( $cta->textContent );
		$href = 'a' === $cta->nodeName ? trim( (string) $cta->getAttribute( 'href' ) ) : 'button';
		if ( '' === $text || rasb_word_count( $text ) > 3 || '?' === substr( $text, -1 ) || ( ( '' === $href || '#' === $href ) && ! rasb_is_junk_link( $text ) ) ) {
			continue;
		}
		// Standalone: the largest element holding only the button text.
		$line = $cta;
		while ( $line->parentNode && $line->parentNode !== $root && rasb_norm_text( $line->parentNode->textContent ) === $text ) {
			$line = $line->parentNode;
		}
		if ( $line->parentNode !== $root && ! in_array( $line->parentNode->nodeName, $containers, true ) ) {
			continue; // A link inside a sentence, list or heading.
		}
		$after  = rasb_dom_near_text( $line, $root, true );
		$before = rasb_dom_near_text( $line, $root, false );
		if ( ! $slogan( $after ) && ! $slogan( $before ) ) {
			continue;
		}

		$box = $line;
		while ( $box->parentNode && $box->parentNode !== $root && ! rasb_dom_has_long_text( $xp, $box->parentNode ) ) {
			$box = $box->parentNode;
		}
		$drop   = array( $box );
		$titled = $box instanceof DOMElement && rasb_dom_first_heading( $xp, $box );
		// Title, feature list… just before the box.
		for ( $n = $box->previousSibling; $n; $n = $n->previousSibling ) {
			$words = rasb_word_count( $n->textContent );
			$media = $n instanceof DOMElement && rasb_dom_has_media( $xp, $n );
			if ( 0 === $words && ! $media ) {
				continue;
			}
			$heading = $n instanceof DOMElement ? rasb_dom_first_heading( $xp, $n ) : null;
			if ( $media && 0 === $words && $titled ) {
				$drop[] = $n; // The box photo, just above its title.
				break;
			}
			if ( $media || $words > 30 || rasb_dom_has_long_text( $xp, $n ) || ( $heading && rasb_word_count( $heading->textContent ) > 6 ) || '?' === substr( rasb_norm_text( $n->textContent ), -1 ) ) {
				break;
			}
			$drop[] = $n;
			$titled = (bool) $heading;
		}
		// The slogan just after it.
		$count = 0;
		for ( $n = $box->nextSibling; $n && $count < 2; $n = $n->nextSibling ) {
			$words = rasb_word_count( $n->textContent );
			if ( 0 === $words && ! ( $n instanceof DOMElement && rasb_dom_has_media( $xp, $n ) ) ) {
				continue;
			}
			if ( ! $slogan( $n ) ) {
				break;
			}
			$drop[] = $n;
			++$count;
		}
		foreach ( $drop as $n ) {
			$remove( $n );
		}
	}
}

/**
 * Removes blocks, lists and images that are on the page 2+ times: the
 * repeats, or all of them when short (under 12 words). Text inside a list
 * item, table, caption, tab or toggle, and questions, are not compared one
 * by one.
 *
 * @param DOMXPath $xp     XPath.
 * @param DOMNode  $root   Root.
 * @param callable $remove Removes one node (and counts it).
 */
function rasb_dom_remove_repeats( $xp, $root, $remove ) {
	$handle = static function ( $groups ) use ( $remove ) {
		foreach ( $groups as $nodes ) {
			if ( count( $nodes ) < 2 ) {
				continue;
			}
			// A heading keeps its first copy (it may have text under it).
			$short = rasb_word_count( $nodes[0]->textContent ) < 12 && ! preg_match( '/^h[1-6]$/', $nodes[0]->nodeName );
			foreach ( $nodes as $i => $node ) {
				if ( $short || $i > 0 ) {
					$remove( $node );
				}
			}
		}
	};
	$skip = static function ( $node ) use ( $root ) {
		return ! rasb_dom_attached( $node, $root ) || rasb_dom_closest( $node, array( 'li', 'td', 'th', 'figcaption', 'table', 'nav' ), $root )
			|| rasb_dom_closest_class( $node, array( 'elementor-tab-content', 'elementor-toggle-content', 'faq-answer' ), $root );
	};

	// Whole lists, and the same item twice in one list.
	$groups = array();
	foreach ( iterator_to_array( $xp->query( './/ul|.//ol', $root ) ) as $list ) {
		if ( $skip( $list ) ) {
			continue;
		}
		$seen = array();
		foreach ( iterator_to_array( $xp->query( './li', $list ) ) as $li ) {
			$key = rasb_text_key( $li->textContent );
			if ( '' !== $key && isset( $seen[ $key ] ) ) {
				$remove( $li );
			}
			$seen[ $key ] = true;
		}
		$key = rasb_text_key( $list->textContent );
		if ( strlen( $key ) >= 4 ) {
			$groups[ $key ][] = $list;
		}
	}
	$handle( $groups );

	// Paragraphs, headings, quotes, loose text.
	$groups = array();
	foreach ( iterator_to_array( $xp->query( './/p|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//blockquote|.//text()[parent::div or parent::section or parent::article]', $root ) ) as $node ) {
		if ( $skip( $node ) || ( $node instanceof DOMElement && 'p' === $node->nodeName && rasb_dom_closest( $node, array( 'blockquote' ), $root ) ) ) {
			continue;
		}
		$text = rasb_norm_text( $node->textContent );
		$key  = rasb_text_key( $text );
		if ( strlen( $key ) < 4 || in_array( substr( $text, -1 ), array( '?', ':' ), true ) ) {
			continue; // Questions, and labels like "PROS:" / "CONS:" of each section.
		}
		$groups[ $key ][] = $node;
	}
	$handle( $groups );

	// The same photo again (any size of it): the repeats go.
	$seen = array();
	foreach ( iterator_to_array( $xp->query( './/img', $root ) ) as $img ) {
		if ( ! rasb_dom_attached( $img, $root ) ) {
			continue;
		}
		$src = '';
		foreach ( array( 'data-src', 'data-lazy-src', 'src' ) as $attr ) {
			$value = trim( (string) $img->getAttribute( $attr ) );
			if ( '' !== $value && 0 !== strpos( $value, 'data:' ) ) {
				$src = $value;
				break;
			}
		}
		$key = preg_replace( '/-\d+x\d+(?=\.[a-z0-9]+$)/i', '', strtok( $src, '?' ) );
		if ( '' === $src ) {
			continue;
		}
		if ( isset( $seen[ $key ] ) ) {
			$box = $img;
			while ( $box->parentNode && $box->parentNode !== $root && '' === rasb_norm_text( $box->parentNode->textContent ) && 1 === $box->parentNode->getElementsByTagName( 'img' )->length ) {
				$box = $box->parentNode;
			}
			$remove( $box );
		}
		$seen[ $key ] = true;
	}
}

/**
 * Removes old teasers (category pages): a short heading (5 words or fewer,
 * or a bike model like "YAMAHA FINO 125CC" / a fleet bike name) with a
 * photo next to it and a short tagline ("KAWASAKI KSR" + photo + "Best
 * bike for beginners", "AUTOMATIC SCOOTERS" + photo + one line). The bike
 * cards and "Other classes" show them already. The line and heading that
 * introduce a row of teasers ("OUR MOTORBIKES" / "FROM AUTOMATIC SCOOTERS
 * TO MOTORBIKES, WE GOT YOU COVERED.") go with them.
 *
 * @param DOMXPath $xp     XPath.
 * @param DOMNode  $root   Root.
 * @param string[] $names  Bike names of the fleet.
 * @param callable $remove Removes one node (and counts it).
 */
function rasb_dom_remove_teasers( $xp, $root, $names, $remove ) {
	$keys    = array_filter( array_map( 'rasb_text_key', $names ) );
	$is_img  = static function ( $n ) {
		return $n instanceof DOMElement && '' === rasb_norm_text( $n->textContent ) && ( 'img' === $n->nodeName || $n->getElementsByTagName( 'img' )->length );
	};
	$has_h   = static function ( $n ) use ( $xp ) {
		return $n instanceof DOMElement && ( preg_match( '/^h[1-6]$/', $n->nodeName ) || $xp->query( './/h1|.//h2|.//h3|.//h4|.//h5|.//h6', $n )->length );
	};
	$tagline = static function ( $n ) use ( $has_h, $is_img ) {
		return $n && ! $has_h( $n ) && ! $is_img( $n ) && rasb_word_count( $n->textContent ) <= 30 && ! ( $n instanceof DOMElement && in_array( $n->nodeName, array( 'ul', 'ol', 'table' ), true ) );
	};
	$befores = array();
	foreach ( iterator_to_array( $xp->query( './/h2|.//h3|.//h4|.//h5|.//h6', $root ) ) as $heading ) {
		if ( ! rasb_dom_attached( $heading, $root ) ) {
			continue;
		}
		$text = rasb_norm_text( $heading->textContent );
		$key  = rasb_text_key( $text );
		$bike = (bool) preg_match( '/\b\d{2,4}\s?cc$/i', $text );
		foreach ( $keys as $name ) {
			if ( ! $bike && strlen( $key ) >= 6 && ( 0 === strpos( $name, $key ) || 0 === strpos( $key, $name ) ) ) {
				$bike = true;
			}
		}
		// A short heading that starts with a brand is a bike model too ("BMW
		// GS 1200": the fleet name is "BMW R 1200 GS").
		if ( ! $bike && rasb_word_count( $text ) <= 5 && preg_match( '/^(?:honda|yamaha|kawasaki|bmw|suzuki|vespa|ducati|triumph|ktm|harley|royal enfield|gpx|benelli|lambretta)\b/i', $text ) ) {
			$bike = true;
		}
		if ( ! $bike && rasb_word_count( $text ) > 5 ) {
			continue;
		}
		// Old teaser headings are ALL CAPS or bike models; a sentence-case
		// heading ("Ride in style") only with a very short text.
		$strict = ! $bike && ! rasb_is_caps( $text );
		$block  = rasb_dom_heading_block( $heading, $root );

		// Elementor: the largest box around it with this one heading, one
		// photo and a short text.
		$group = 1 === $block->getElementsByTagName( 'img' )->length ? $block : null;
		for ( $n = $block; $n->parentNode && $n->parentNode !== $root; $n = $n->parentNode ) {
			$p = $n->parentNode;
			if ( $xp->query( './/h1|.//h2|.//h3|.//h4|.//h5|.//h6', $p )->length > 1 || $p->getElementsByTagName( 'img' )->length > 1 || rasb_word_count( $p->textContent ) > 45 ) {
				break;
			}
			if ( 1 === $p->getElementsByTagName( 'img' )->length ) {
				$group = $p;
			}
		}
		if ( $group && $strict && rasb_word_count( $group->textContent ) - rasb_word_count( $text ) > 12 ) {
			$group = null;
		}
		if ( $group ) {
			$befores[] = rasb_dom_near_text( $group, $root, false );
			$remove( $group );
			continue;
		}

		// Flat text (Elementor off): photo before (or else after) the heading,
		// then a short tagline. A heading followed by real text is a section.
		$prev = rasb_dom_prev_content( $block );
		$next = rasb_dom_next_content( $block );
		$drop = array( $block );
		if ( $is_img( $prev ) ) {
			$drop[] = $prev;
		} elseif ( $is_img( $next ) ) {
			$drop[] = $next;
			$next   = rasb_dom_next_content( $next );
		} elseif ( ! $bike ) {
			continue;
		}
		if ( $next && ! $has_h( $next ) && ! $is_img( $next ) ) {
			if ( ! $tagline( $next ) ) {
				continue; // Real text under it.
			}
			$after = rasb_dom_next_content( $next );
			if ( $strict && ( rasb_word_count( $next->textContent ) > 12 || ( $after && ! $has_h( $after ) && ! $is_img( $after ) ) ) ) {
				continue; // A section: more text follows.
			}
			$drop[] = $next;
		}
		$befores[] = rasb_dom_near_text( $is_img( $prev ) ? $prev : $block, $root, false );
		foreach ( $drop as $n ) {
			$remove( $n );
		}
	}

	// Lone old buttons of the teasers ("Read More", "Book Now"), wherever
	// they are left (category pages only: this function runs only there).
	foreach ( iterator_to_array( $xp->query( './/a|.//button|.//p|.//div|.//span', $root ) ) as $el ) {
		if ( ! rasb_dom_attached( $el, $root ) ) {
			continue;
		}
		$text = trim( preg_replace( '/[\s›→»>]+$/u', '', rasb_norm_text( $el->textContent ) ) );
		if ( ! preg_match( '/^(?:read more|book now|learn more|more info|rent now|book it now)$/i', $text ) || rasb_dom_has_media( $xp, $el ) || rasb_dom_closest( $el, array( 'li', 'td', 'th', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'nav' ), $root ) ) {
			continue;
		}
		$target = $el;
		while ( $target->parentNode && $target->parentNode !== $root && rasb_norm_text( $target->parentNode->textContent ) === rasb_norm_text( $el->textContent ) ) {
			$target = $target->parentNode;
		}
		$remove( $target );
	}

	// The intro of the teaser row: an ALL-CAPS line (or sub-heading), then a
	// short heading ("OUR MOTORBIKES").
	foreach ( $befores as $n ) {
		$intro = false;
		for ( $k = 0; $k < 3 && $n && rasb_dom_attached( $n, $root ); $k++ ) {
			$words = rasb_word_count( $n->textContent );
			$prev  = rasb_dom_near_text( $n, $root, false );
			if ( rasb_is_caps( $n->textContent ) && $words > 5 && $words <= 16 ) {
				$intro = true; // "FROM AUTOMATIC SCOOTERS TO MOTORBIKES, WE GOT YOU COVERED."
			} elseif ( $has_h( $n ) && $words <= 5 ) {
				$next = rasb_dom_near_text( $n, $root, true );
				if ( ! $intro && $next && ! $has_h( $next ) ) {
					break; // A section heading with its own text.
				}
			} else {
				break;
			}
			$remove( $n );
			$n = $prev;
		}
	}
}

/**
 * Nodes inside a "Key features" / "Who is it for" section (after such a
 * heading, before the next heading), by spl_object_id.
 *
 * @param DOMXPath $xp   XPath.
 * @param DOMNode  $root Root.
 * @return array<int,true>
 */
function rasb_dom_feature_section_nodes( $xp, $root ) {
	$skip = array();
	if ( ! function_exists( 'rasb_feature_heading_regex' ) ) {
		return $skip;
	}
	$in = false;
	foreach ( $xp->query( './/*', $root ) as $el ) {
		if ( in_array( $el->nodeName, array( 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ) {
			$text = rasb_norm_text( $el->textContent );
			$in   = (bool) ( preg_match( rasb_feature_heading_regex(), $text ) || preg_match( rasb_audience_heading_regex(), $text ) );
			continue;
		}
		// A wrapper holding a later heading is not part of the section.
		if ( $in && 0 === $xp->query( './/h2|.//h3|.//h4|.//h5|.//h6', $el )->length ) {
			$skip[ spl_object_id( $el ) ] = true;
		}
	}
	return $skip;
}

/**
 * Takes spec pairs out of the text: accordion / toggle items ("Wheel" then
 * "Cast Wheel"), "Label: value" paragraphs and lists made only of
 * "Label: value" items. A comment <!--rasb-specs--> is left where the first
 * pair was (for the in-text table of pages that are not bike pages).
 *
 * @param DOMXPath $xp   XPath.
 * @param DOMNode  $root Root.
 * @return array<int,array{0:string,1:string,2:bool}> Label, value, known spec label.
 */
function rasb_dom_extract_specs( $xp, $root, $keep = false ) {
	$specs = array();
	// 0.8.0 (client, 24 Nov 2026): "Key features" and "Who is it for" items
	// stay under their own heading (inc/layouts.php), never in the spec table.
	$skip = rasb_dom_feature_section_nodes( $xp, $root );
	$in_skip = static function ( $node ) use ( $skip, $root ) {
		for ( $n = $node; $n && $n !== $root; $n = $n->parentNode ) {
			if ( isset( $skip[ spl_object_id( $n ) ] ) ) {
				return true;
			}
		}
		return false;
	};
	// keep (rule 2, keep_words): a line is only taken out when it really is
	// a spec; a rate or price line ("Daily: 300 THB") stays in the text.
	$accept = static function ( $label, $value ) use ( $keep ) {
		if ( ! $keep ) {
			return true;
		}
		$label = trim( rasb_norm_text( $label ), " :\t" );
		$value = trim( rasb_norm_text( $value ), " :\t" );
		return '' !== $label && '' !== $value && '?' !== substr( $label, -1 ) && ! rasb_has_price( $value ) && ! rasb_is_rate_heading( $label );
	};
	$mark  = null;
	$add   = static function ( $label, $value ) use ( &$specs, &$add ) {
		$label = trim( rasb_norm_text( $label ), " :\t" );
		$label = preg_replace( array( '/^glutch\b/i', '/^rare\b/i' ), array( 'Clutch', 'Rear' ), $label );
		$value = trim( rasb_norm_text( $value ), " :\t" );
		// A value holding its own "Label: value" (Transmission = "Final drive:
		// Belt"): that part becomes its own row.
		$split = rasb_spec_split( $value );
		if ( $split ) {
			$add( $split[1], $split[2] );
			$value = $split[0];
		}
		// Rates ("Daily" / "฿300") are not specs: step 3 removes them.
		if ( '' !== $label && '' !== $value && '?' !== substr( $label, -1 ) && ! rasb_has_price( $value ) && ! rasb_is_rate_heading( $label ) ) {
			$key = rasb_spec_key( $label );
			if ( ! isset( $specs[ $key ] ) ) { // "Front Tire" after "Front Tyre": merged.
				$specs[ $key ] = array( $label, $value, rasb_is_spec_label( $label ) );
			}
		}
	};
	// Removes a node; the first one leaves the mark.
	$drop = static function ( $node ) use ( &$mark ) {
		if ( ! $mark ) {
			$mark = $node->ownerDocument->createComment( 'rasb-specs' );
			$node->parentNode->insertBefore( $mark, $node );
		}
		$node->parentNode->removeChild( $node );
	};

	// Accordion / toggle titles: a link without a real href, followed by its value.
	foreach ( iterator_to_array( $xp->query( './/a', $root ) ) as $a ) {
		$href = trim( (string) $a->getAttribute( 'href' ) );
		if ( ! rasb_dom_attached( $a, $root ) || ( '' !== $href && '#' !== $href ) || $in_skip( $a ) ) {
			continue;
		}
		$label = rasb_norm_text( $a->textContent );
		if ( '' === $label || strlen( $label ) > 40 || str_word_count( $label ) > 6 || '?' === substr( $label, -1 ) ) {
			continue;
		}
		$title =rasb_dom_closest_class( $a, array( 'elementor-tab-title', 'elementor-toggle-title' ), $root ) ?: $a;
		$value = null;
		for ( $n = $title->nextSibling; $n; $n = $n->nextSibling ) {
			if ( '' !== rasb_norm_text( $n->textContent ) ) {
				$value = $n;
				break;
			}
		}
		if ( ! $value || strlen( rasb_norm_text( $value->textContent ) ) > 200 || ! $accept( $label, $value->textContent ) ) {
			continue;
		}
		$add( $label, $value->textContent );
		$drop( $title );
		$value->parentNode->removeChild( $value );
	}

	// Label as its own element: a heading, a paragraph that is only bold
	// text, or a text-only div, ending with ":" or a known spec word
	// ("Engine", "Front Tyre", "Torque"…); the next short element (under
	// 120 characters) is the value.
	foreach ( iterator_to_array( $xp->query( './/h2|.//h3|.//h4|.//h5|.//h6|.//p|.//div|.//dt', $root ) ) as $el ) {
		if ( ! rasb_dom_attached( $el, $root ) || rasb_dom_has_media( $xp, $el ) || $in_skip( $el ) ) {
			continue;
		}
		$label = rasb_norm_text( $el->textContent );
		if ( '' === $label || strlen( $label ) > 40 ) {
			continue;
		}
		if ( 'p' === $el->nodeName && ! rasb_dom_is_bold_only( $el ) ) {
			continue;
		}
		if ( 'div' === $el->nodeName && $xp->query( './*[normalize-space()]', $el )->length > 0 && ! rasb_dom_is_bold_only( $el ) ) {
			continue; // Only text-only divs.
		}
		if ( ':' !== substr( $label, -1 ) && ! rasb_is_spec_label( $label ) ) {
			continue;
		}
		$block = rasb_dom_heading_block( $el, $root );
		$value = rasb_dom_next_content( $block );
		if ( ! $value ) {
			continue;
		}
		$text = rasb_norm_text( $value->textContent );
		if ( '' === $text || strlen( $text ) >= 120 || '?' === substr( $text, -1 ) || rasb_is_spec_label( $text ) || ( $value instanceof DOMElement && rasb_dom_has_media( $xp, $value ) ) || ! $accept( $label, $text ) ) {
			continue;
		}
		$add( $label, $text );
		$drop( $block );
		$value->parentNode->removeChild( $value );
	}

	// "Label: value" paragraphs.
	foreach ( iterator_to_array( $xp->query( './/p', $root ) ) as $p ) {
		$pair = rasb_spec_line( $p->textContent );
		if ( $pair && rasb_dom_attached( $p, $root ) && ! rasb_dom_has_media( $xp, $p ) && ! $in_skip( $p ) && $accept( $pair[0], $pair[1] ) ) {
			$add( $pair[0], $pair[1] );
			$drop( $p );
		}
	}

	// Lists made only of "Label: value" items.
	foreach ( iterator_to_array( $xp->query( './/ul|.//ol', $root ) ) as $list ) {
		if ( $in_skip( $list ) ) {
			continue;
		}
		$pairs = array();
		foreach ( $xp->query( './li', $list ) as $li ) {
			$pair = rasb_spec_line( $li->textContent );
			if ( ! $pair || ! $accept( $pair[0], $pair[1] ) ) {
				$pairs = array();
				break;
			}
			$pairs[] = $pair;
		}
		if ( count( $pairs ) >= 2 && rasb_dom_attached( $list, $root ) ) {
			foreach ( $pairs as $pair ) {
				$add( $pair[0], $pair[1] );
			}
			$drop( $list );
		}
	}

	return array_values( $specs );
}

/**
 * Wraps 2+ image-only blocks in a row in <div class="prose-gallery
 * prose-gallery--2"> (2 or 4 photos) or "prose-gallery--3" (3, 5 or more).
 *
 * @param DOMXPath    $xp   XPath.
 * @param DOMNode     $root Root.
 * @param DOMDocument $dom  Document.
 */
function rasb_dom_group_images( $xp, $root, $dom ) {
	$parents = array( $root );
	foreach ( $xp->query( './/*', $root ) as $el ) {
		$parents[] = $el;
	}
	foreach ( $parents as $parent ) {
		if ( ! rasb_dom_attached( $parent, $root ) || ( $parent instanceof DOMElement && preg_match( '/\bprose-gallery\b/', $parent->getAttribute( 'class' ) ) ) ) {
			continue;
		}
		$run = array();
		$children = iterator_to_array( $parent->childNodes );
		$children[] = null; // End marker.
		foreach ( $children as $child ) {
			if ( $child instanceof DOMText && '' === rasb_norm_text( $child->textContent ) ) {
				continue;
			}
			if ( $child instanceof DOMElement && '' === rasb_norm_text( $child->textContent ) && ( 'img' === $child->nodeName || $child->getElementsByTagName( 'img' )->length ) ) {
				$run[] = $child;
				continue;
			}
			if ( count( $run ) >= 2 ) {
				// 2 or 4 photos: 2 columns; 3, 5 or more: 3 columns.
				$wrap = $dom->createElement( 'div' );
				$wrap->setAttribute( 'class', 'prose-gallery prose-gallery--' . ( in_array( count( $run ), array( 2, 4 ), true ) ? 2 : 3 ) );
				$parent->insertBefore( $wrap, $run[0] );
				foreach ( $run as $item ) {
					$wrap->appendChild( $item );
				}
			}
			$run = array();
		}
	}
}

/**
 * The file an image shows: data-src / data-lazy-src (lazy-load plugins),
 * else src; never a data: placeholder. '' when there is none.
 *
 * @param DOMElement $img Image.
 * @return string
 */
function rasb_dom_img_src( $img ) {
	foreach ( array( 'data-src', 'data-lazy-src', 'src' ) as $attr ) {
		$value = trim( (string) $img->getAttribute( $attr ) );
		if ( '' !== $value && 0 !== strpos( $value, 'data:' ) ) {
			return $value;
		}
	}
	return '';
}

/**
 * Does an image URL work? A file of this site's uploads folder must exist
 * on disk; other URLs (another domain, the theme) are trusted. Cached per
 * request.
 *
 * @param string $url URL (absolute, protocol-relative or /wp-content/…).
 * @return bool
 */
function rasb_upload_url_exists( $url ) {
	static $cache = array();
	$url = html_entity_decode( trim( (string) $url ), ENT_QUOTES );
	if ( isset( $cache[ $url ] ) ) {
		return $cache[ $url ];
	}
	$host  = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$site  = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
	$ok    = true;
	$local = '' === $host || preg_replace( '/^www\./', '', $host ) === preg_replace( '/^www\./', '', $site );
	if ( $local && false !== ( $at = strpos( $path, '/wp-content/uploads/' ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.Found
		$uploads = wp_get_upload_dir();
		$file    = trailingslashit( $uploads['basedir'] ) . rawurldecode( substr( $path, $at + strlen( '/wp-content/uploads/' ) ) );
		$ok      = '' !== $uploads['basedir'] && is_file( $file );
	}
	$cache[ $url ] = $ok;
	return $ok;
}

/**
 * What goes with an image: its figure, link, picture or gallery box when
 * that holds no text and no other image, else the image.
 *
 * @param DOMElement $img  Image.
 * @param DOMNode    $root Root.
 * @return DOMNode
 */
function rasb_dom_image_box( $img, $root ) {
	$figure = rasb_dom_closest( $img, array( 'figure' ), $root );
	if ( $figure && 1 === $figure->getElementsByTagName( 'img' )->length ) {
		$img = $figure; // With its caption.
	}
	$box = $img;
	while ( $box->parentNode && $box->parentNode !== $root && '' === rasb_norm_text( $box->parentNode->textContent ) && 1 >= $box->parentNode->getElementsByTagName( 'img' )->length ) {
		$box = $box->parentNode;
	}
	return $box;
}

/**
 * Images of the content, without duplicates (same attachment, or the same
 * file in another size like "-300x200").
 *
 * @param DOMXPath $xp   XPath.
 * @param DOMNode  $root Root.
 * @return array<int,array{id:int,src:string,alt:string}>
 */
function rasb_dom_images( $xp, $root ) {
	$images = array();
	foreach ( $xp->query( './/img', $root ) as $img ) {
		$src = '';
		foreach ( array( 'data-src', 'data-lazy-src', 'src' ) as $attr ) {
			$value = trim( (string) $img->getAttribute( $attr ) );
			if ( '' !== $value && 0 !== strpos( $value, 'data:' ) ) {
				$src = $value;
				break;
			}
		}
		if ( '' === $src || preg_match( '/\.svg(\?|$)/i', $src ) ) {
			continue;
		}
		$id  = preg_match( '/\bwp-image-(\d+)\b/', (string) $img->getAttribute( 'class' ), $m ) ? (int) $m[1] : 0;
		$key = $id ? 'id' . $id : preg_replace( '/-\d+x\d+(?=\.[a-z0-9]+$)/i', '', strtok( $src, '?' ) );
		if ( ! isset( $images[ $key ] ) ) {
			$images[ $key ] = array(
				'id'  => $id,
				'src' => $src,
				'alt' => (string) $img->getAttribute( 'alt' ),
			);
		}
	}
	return array_values( $images );
}

/**
 * The block of an old review: its Elementor widget, else the closest
 * paragraph / list item / quote / figure, else a small div around it.
 *
 * @param DOMNode $node Node with a review marker.
 * @param DOMNode $root Root.
 * @return DOMNode
 */
function rasb_dom_review_block( $node, $root ) {
	$widget = rasb_dom_closest_class( $node, array( 'elementor-widget', 'elementor-testimonial-wrapper', 'testimonial', 'testimonials' ), $root );
	if ( $widget ) {
		return $widget;
	}
	$block = rasb_dom_closest( $node, array( 'p', 'li', 'blockquote', 'figure' ), $root );
	if ( $block ) {
		return $block;
	}
	$div = rasb_dom_closest( $node, array( 'div' ), $root );
	return ( $div && rasb_word_count( $div->textContent ) <= 80 ) ? $div : $node;
}

/**
 * A small, roughly square image (≤ 120 px) or one marked as an avatar.
 *
 * @param DOMElement $img Image.
 * @return bool
 */
function rasb_dom_is_avatar( $img ) {
	$class = strtolower( (string) $img->getAttribute( 'class' ) . ' ' . ( $img->parentNode instanceof DOMElement ? $img->parentNode->getAttribute( 'class' ) : '' ) );
	if ( false !== strpos( $class, 'avatar' ) || false !== strpos( $class, 'testimonial' ) ) {
		return true;
	}
	// Google review avatars are saved as "unnamed.png"; also avatar / profile files.
	$file = basename( (string) strtok( (string) $img->getAttribute( 'src' ), '?' ) );
	if ( preg_match( '/^(?:unnamed(?:-\d+)?|avatar[^.]*|profile[^.]*|gravatar[^.]*)\.(?:png|jpe?g|webp|gif)$/i', $file ) ) {
		return true;
	}
	$w = (int) $img->getAttribute( 'width' );
	$h = (int) $img->getAttribute( 'height' );
	return $w > 0 && $h > 0 && $w <= 120 && $h <= 120 && abs( $w - $h ) <= 0.2 * max( $w, $h );
}

/**
 * Previous sibling with text or media, or null.
 *
 * @param DOMNode $node Node.
 * @return DOMNode|null
 */
function rasb_dom_prev_content( $node ) {
	for ( $n = $node->previousSibling; $n; $n = $n->previousSibling ) {
		if ( '' !== rasb_norm_text( $n->textContent ) || ( $n instanceof DOMElement && ( 'img' === $n->nodeName || $n->getElementsByTagName( 'img' )->length ) ) ) {
			return $n;
		}
	}
	return null;
}

/**
 * Is the element only bold text ("<p><strong>Engine:</strong></p>")?
 *
 * @param DOMElement $el Element.
 * @return bool
 */
function rasb_dom_is_bold_only( $el ) {
	$bold = '';
	foreach ( $el->childNodes as $child ) {
		if ( $child instanceof DOMText ) {
			if ( '' !== rasb_norm_text( $child->textContent ) ) {
				return false;
			}
		} elseif ( $child instanceof DOMElement && in_array( $child->nodeName, array( 'strong', 'b' ), true ) ) {
			$bold .= $child->textContent;
		} elseif ( $child instanceof DOMElement && '' !== rasb_norm_text( $child->textContent ) ) {
			return false;
		}
	}
	return '' !== rasb_norm_text( $bold );
}

/**
 * Removes the innermost elements (of $query) whose text passes $test: an
 * element is skipped when one of its $query descendants also passes, so a
 * list keeps its other items. Repeated until nothing matches.
 *
 * @param DOMXPath $xp        XPath.
 * @param DOMNode  $root      Root.
 * @param string   $query     Relative XPath of the candidates.
 * @param callable $test      Text test.
 * @param callable $remove    Removes one element (and counts it).
 * @param bool     $cell_rows True: a td / th is replaced by its row.
 */
function rasb_dom_remove_innermost( $xp, $root, $query, $test, $remove, $cell_rows ) {
	for ( $pass = 0; $pass < 5; $pass++ ) {
		$targets = array();
		foreach ( $xp->query( $query, $root ) as $el ) {
			if ( ! $test( $el->textContent ) ) {
				continue;
			}
			foreach ( $xp->query( $query, $el ) as $child ) {
				if ( $test( $child->textContent ) ) {
					continue 2; // A smaller element matches: that one goes.
				}
			}
			if ( $cell_rows && in_array( $el->nodeName, array( 'td', 'th' ), true ) ) {
				$el = rasb_dom_closest( $el, array( 'tr' ), $root ) ?: $el;
			}
			$targets[ spl_object_id( $el ) ] = $el;
		}
		if ( ! $targets ) {
			return;
		}
		foreach ( $targets as $el ) {
			$remove( $el );
		}
	}
}

/**
 * Removes lists, paragraphs, table parts, headings and Elementor widgets /
 * accordions / columns / sections left without text or media.
 *
 * @param DOMXPath $xp   XPath.
 * @param DOMNode  $root Root.
 */
function rasb_dom_remove_empty( $xp, $root ) {
	$query = './/ul|.//ol|.//li|.//p|.//tbody|.//thead|.//tr|.//table|.//h1|.//h2|.//h3|.//h4|.//h5|.//h6|.//a|.//strong|.//b|' . rasb_xpath_classes(
		array( 'elementor-widget', 'elementor-widget-wrap', 'elementor-column', 'elementor-container', 'elementor-section', 'elementor-accordion', 'elementor-accordion-item', 'elementor-toggle', 'elementor-toggle-item', 'elementor-divider', 'e-con', 'e-con-inner' )
	);
	for ( $pass = 0; $pass < 4; $pass++ ) {
		$gone = 0;
		foreach ( iterator_to_array( $xp->query( $query, $root ) ) as $el ) {
			if ( rasb_dom_attached( $el, $root ) && '' === rasb_norm_text( $el->textContent ) && ! rasb_dom_has_media( $xp, $el ) ) {
				$el->parentNode->removeChild( $el );
				++$gone;
			}
		}
		if ( ! $gone ) {
			return;
		}
	}
}

/**
 * Relative XPath matching elements that have one of the classes.
 *
 * @param string[] $classes Class names.
 * @return string
 */
function rasb_xpath_classes( $classes ) {
	$parts = array();
	foreach ( $classes as $class ) {
		$parts[] = './/*[contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")]';
	}
	return implode( '|', $parts );
}

/**
 * Does the element contain an image, video, iframe, form...?
 *
 * @param DOMXPath $xp XPath.
 * @param DOMNode  $el Element.
 * @return bool
 */
function rasb_dom_has_media( $xp, $el ) {
	if ( in_array( $el->nodeName, array( 'img', 'picture', 'iframe', 'video', 'svg', 'input', 'form', 'hr' ), true ) ) {
		return true;
	}
	return (bool) $xp->query( './/img|.//picture|.//iframe|.//video|.//svg|.//input|.//form', $el )->length;
}

/**
 * The outermost wrapper of a heading that holds nothing else (Elementor
 * puts headings in widget / container divs).
 *
 * @param DOMElement $heading Heading.
 * @param DOMNode    $root    Root.
 * @return DOMNode
 */
function rasb_dom_heading_block( $heading, $root ) {
	$text  = rasb_norm_text( $heading->textContent );
	$block = $heading;
	while ( $block->parentNode && $block->parentNode !== $root && rasb_norm_text( $block->parentNode->textContent ) === $text ) {
		$block = $block->parentNode;
	}
	return $block;
}

/**
 * Next sibling with text or media, or null.
 *
 * @param DOMNode $node Node.
 * @return DOMNode|null
 */
function rasb_dom_next_content( $node ) {
	for ( $n = $node->nextSibling; $n; $n = $n->nextSibling ) {
		if ( $n instanceof DOMText && '' !== rasb_norm_text( $n->textContent ) ) {
			return $n;
		}
		if ( $n instanceof DOMElement && ( '' !== rasb_norm_text( $n->textContent ) || in_array( $n->nodeName, array( 'img', 'picture', 'iframe', 'video', 'figure' ), true ) || $n->getElementsByTagName( 'img' )->length ) ) {
			return $n;
		}
	}
	return null;
}

/**
 * The heading a node starts with (its first non-empty text is inside a
 * heading), or null.
 *
 * @param DOMXPath $xp   XPath.
 * @param DOMNode  $node Node.
 * @return DOMElement|null
 */
function rasb_dom_first_heading( $xp, $node ) {
	if ( ! $node instanceof DOMElement ) {
		return null;
	}
	if ( preg_match( '/^h[1-6]$/', $node->nodeName ) ) {
		return $node;
	}
	$first = null;
	foreach ( $xp->query( './/text()', $node ) as $text ) {
		if ( '' !== rasb_norm_text( $text->textContent ) ) {
			$first = $text;
			break;
		}
	}
	for ( $n = $first ? $first->parentNode : null; $n; $n = $n->parentNode ) {
		if ( preg_match( '/^h[1-6]$/', $n->nodeName ) ) {
			return $n;
		}
		if ( $n === $node ) {
			break;
		}
	}
	return null;
}

/**
 * Text of a table row with its cells separated by spaces.
 *
 * @param DOMXPath $xp  XPath.
 * @param DOMNode  $row Row.
 * @return string
 */
function rasb_dom_row_text( $xp, $row ) {
	$cells = array();
	foreach ( $xp->query( './/td|.//th', $row ) as $cell ) {
		$cells[] = $cell->textContent;
	}
	return rasb_norm_text( implode( ' ', $cells ) );
}

/**
 * Fallback without the PHP DOM extension: removes simple (not nested)
 * <p>, <li>, <tr> and <h2>-<h6> elements with a price, an old hero line,
 * a price fragment or an old text.
 *
 * @param string $html    HTML.
 * @param int    $removed Set to the number of removed lines.
 * @return string
 */
function rasb_clean_content_regex( $html, &$removed = 0 ) {
	$removed = 0;
	$out     = preg_replace_callback(
		'#<(p|li|tr|h[2-6])\b[^>]*>(?:(?!<\1\b).)*?</\1>#is',
		static function ( $m ) use ( &$removed ) {
			$text = html_entity_decode( wp_strip_all_tags( $m[0] ), ENT_QUOTES, 'UTF-8' );
			if ( rasb_has_price( $text ) || rasb_is_old_hero_line( $text ) || rasb_is_junk_text( $text ) || ( 'tr' !== strtolower( $m[1] ) && rasb_is_price_fragment( $text ) ) ) {
				++$removed;
				return '';
			}
			return $m[0];
		},
		$html
	);
	return null === $out ? $html : $out;
}

/**
 * Is the node still inside $root (not removed with one of its parents)?
 *
 * @param DOMNode $node Node.
 * @param DOMNode $root Root.
 * @return bool
 */
function rasb_dom_attached( $node, $root ) {
	for ( $n = $node; $n; $n = $n->parentNode ) {
		if ( $n === $root ) {
			return true;
		}
	}
	return false;
}

/**
 * Closest ancestor (not the node itself) with one of the tag names, below $root.
 *
 * @param DOMNode  $node  Node.
 * @param string[] $names Tag names.
 * @param DOMNode  $root  Root.
 * @return DOMElement|null
 */
function rasb_dom_closest( $node, $names, $root ) {
	for ( $n = $node->parentNode; $n && $n !== $root; $n = $n->parentNode ) {
		if ( in_array( $n->nodeName, $names, true ) ) {
			return $n;
		}
	}
	return null;
}

/**
 * Closest ancestor (not the node itself) with one of the classes, below $root.
 *
 * @param DOMNode  $node    Node.
 * @param string[] $classes Class names.
 * @param DOMNode  $root    Root.
 * @return DOMElement|null
 */
function rasb_dom_closest_class( $node, $classes, $root ) {
	for ( $n = $node->parentNode; $n && $n !== $root; $n = $n->parentNode ) {
		if ( $n instanceof DOMElement ) {
			$has = preg_split( '/\s+/', (string) $n->getAttribute( 'class' ) );
			if ( array_intersect( $classes, $has ) ) {
				return $n;
			}
		}
	}
	return null;
}

/**
 * Repairs old lazy-load images (0.9.11, developer: review photos showed an
 * empty square): when src is empty or a placeholder (data: URI, blank /
 * placeholder / spacer / lazy image), src comes from data-src,
 * data-lazy-src, data-original or data-orig-file, srcset / sizes from
 * data-srcset / data-lazy-srcset / data-sizes (also on <picture><source>).
 * The lazy classes and data- attributes go (their script no longer runs);
 * loading="lazy" stays (added when missing). Counted in
 * $GLOBALS['rasb_lazy_fixed'] when set (Tools → Page word check).
 *
 * @param DOMNode $root Root.
 * @return int Images repaired.
 */
function rasb_dom_fix_lazy_images( $root ) {
	if ( ! $root instanceof DOMNode || ! $root->ownerDocument && ! $root instanceof DOMDocument ) {
		return 0;
	}
	$doc   = $root instanceof DOMDocument ? $root : $root->ownerDocument;
	$xp    = new DOMXPath( $doc );
	$fixed = 0;
	$placeholder = static function ( $src ) {
		$src = trim( (string) $src );
		return '' === $src || 0 === stripos( $src, 'data:' ) || (bool) preg_match( '#(?:placeholder|lazy[_-]?(?:load|placeholder)?|blank|spacer|transparent|pixel|grey|gray|loading)[^/]*\.(?:gif|png|svg|jpe?g|webp)(?:\?|$)#i', $src );
	};
	foreach ( iterator_to_array( $xp->query( './/img|.//source', $root ) ) as $img ) {
		$is_img  = 'img' === $img->nodeName;
		$changed = false;
		if ( $is_img && $placeholder( $img->getAttribute( 'src' ) ) ) {
			foreach ( array( 'data-src', 'data-lazy-src', 'data-original', 'data-orig-file' ) as $attr ) {
				$v = trim( (string) $img->getAttribute( $attr ) );
				if ( '' !== $v && ! $placeholder( $v ) ) {
					$img->setAttribute( 'src', $v );
					$changed = true;
					break;
				}
			}
		}
		$set = trim( (string) $img->getAttribute( 'srcset' ) );
		if ( '' === $set || 0 === stripos( $set, 'data:' ) ) {
			foreach ( array( 'data-srcset', 'data-lazy-srcset' ) as $attr ) {
				$v = trim( (string) $img->getAttribute( $attr ) );
				if ( '' !== $v ) {
					$img->setAttribute( 'srcset', $v );
					$changed = true;
					break;
				}
			}
			if ( '' !== $set && 0 === stripos( $set, 'data:' ) && ! $img->hasAttribute( 'data-srcset' ) && ! $img->hasAttribute( 'data-lazy-srcset' ) ) {
				$img->removeAttribute( 'srcset' ); // A placeholder srcset would win over src.
			}
		}
		$sizes = trim( (string) $img->getAttribute( 'data-sizes' ) );
		if ( '' !== $sizes && 'auto' !== strtolower( $sizes ) && ! $img->hasAttribute( 'sizes' ) ) {
			$img->setAttribute( 'sizes', $sizes );
		}
		$lazy = false;
		foreach ( array( 'data-src', 'data-lazy-src', 'data-original', 'data-srcset', 'data-lazy-srcset', 'data-sizes', 'data-lazy-type' ) as $attr ) {
			if ( $img->hasAttribute( $attr ) ) {
				$img->removeAttribute( $attr );
				$lazy = true;
			}
		}
		$class = (string) $img->getAttribute( 'class' );
		if ( '' !== $class && preg_match( '/lazy/i', $class ) ) {
			$keep = array_filter(
				preg_split( '/\s+/', $class ),
				static function ( $c ) {
					return '' !== $c && ! preg_match( '/lazy/i', $c );
				}
			);
			if ( $keep ) {
				$img->setAttribute( 'class', implode( ' ', $keep ) );
			} else {
				$img->removeAttribute( 'class' );
			}
			$lazy = true;
		}
		if ( $is_img && ( $changed || $lazy ) && ! $img->hasAttribute( 'loading' ) ) {
			$img->setAttribute( 'loading', 'lazy' );
		}
		if ( $changed && $is_img ) {
			++$fixed;
		}
	}
	if ( $fixed && isset( $GLOBALS['rasb_lazy_fixed'] ) ) {
		$GLOBALS['rasb_lazy_fixed'] += $fixed;
	}
	return $fixed;
}

