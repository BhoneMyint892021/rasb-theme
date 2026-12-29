<?php
/**
 * Language copies and party pages (client, 11 Dec 2026).
 *
 * The old site has separate Polylang pages (-fr, -jp, -ru copies) and the
 * party transport pages made for the party business. At launch every URL
 * stays: nothing is deleted or redirected (rule 1).
 *
 * 1. Russian homepage (/home-ru/, 165 Google clicks in 3 months): the new
 *    homepage layout with its Russian text word for word
 *    (template-parts/home-ru.php).
 * 2. Other language copies (-fr / -jp / -ru): plain page layout (H1 + the
 *    old text, every word kept, no design layouts), no menu links.
 * 3. Party pages (party vehicles, party bus, white limo, vintage limo,
 *    mini-van, and their -fr / -jp / -ru copies): plain page layout,
 *    words kept; no scooter booking bar, booking box, scooter WhatsApp
 *    buttons or night bot (party enquiries must not go to Nob); one line at
 *    the top: "Party vehicles are organised by our party team: see
 *    bachelorbangkok.com" (link https://bachelorbangkok.com/).
 * 4. Tours pages (tours-tourism-bangkok and its -fr / -jp / -ru copies): not
 *    party pages, we still offer these tours (client, 23 Dec 2026). Same plain
 *    page layout, words and addresses, but with the normal WhatsApp buttons,
 *    sticky bar and night bot, and no party team line. Never redirected to
 *    bachelorbangkok.com.
 *
 * After launch: language copies are decided with the other languages
 * (then Polylang and WPML to Polylang are removed); party pages are
 * redirected to bachelorbangkok.com (separate task, with the client's OK).
 *
 * Lists by slug: the pages audit (Tools → RASB tools) lists them, grouped,
 * with "missing" for any slug not found.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

const RASB_HOME_RU_SLUG = 'home-ru';
const RASB_PARTY_URL    = 'https://bachelorbangkok.com/';

/**
 * Groups of special pages: key => [label, slugs].
 *
 * @return array<string,array{0:string,1:string[]}>
 */
function rasb_special_page_groups() {
	return array(
		'home-ru' => array(
			'Russian homepage',
			array( RASB_HOME_RU_SLUG ),
		),
		'lang'    => array(
			'Other language copies',
			array(
				'home-fr', 'home-jp',
				'our-scooters-fr', 'our-scooters-jp', 'our-scooters-ru',
				'service-fr', 'service-jp', 'service-in-bangkok-ru',
				'gallery-scooter-fr', 'gallery-scooter-jp', 'gallery-scooter-ru',
				'contact-us-rent-a-scooter-fr', 'contact-us-rent-a-scooter-jp', 'contact-us-rent-a-scooter-ru',
				'q', 'q-2', 'qa-ru', // Q&A-fr, Q&A-jp, Q&A-ru.
				'cart-fr', 'cart-jp', 'cart-ru',
				'checkout-fr', 'checkout-jp', 'checkout-ru',
			),
		),
		'party'   => array(
			'Party pages',
			array(
				'party-vehicles-rent-bangkok', 'party-vehicles-fr', 'party-vehicles-jp', 'party-vehicles-ru',
				'party-bus-plans-bangkok', 'party-bus-fr', 'party-bus-jp', 'party-bus-ru',
				'exclusive-white-stretch-limo-bangkok', 'white-limo-fr', 'white-limo-jp', 'white-limo-ru',
				'vintage-limousine-renting-bangkok', 'vintage-limousine-renting-bangkok-fr', 'vintage-limousine-renting-bangkok-jp', 'vintage-limo-ru',
				'mini-van-renting-plans', 'mini-van-renting-plans-fr', 'mini-van-jp', 'mini-van-ru',
			),
		),
		'tours'   => array(
			'Tours pages',
			array(
				'tours-tourism-bangkok', 'tours-fr', 'tours-jp', 'tours-ru',
			),
		),
	);
}

/**
 * Group of a page: 'home-ru', 'lang', 'party', 'tours' or ''.
 *
 * @param int|WP_Post|null $post Page (default: the page being shown).
 * @return string
 */
function rasb_special_page_group( $post = null ) {
	if ( null === $post ) {
		if ( ! is_page() ) {
			return '';
		}
		$post = get_queried_object_id();
	}
	$post = get_post( $post );
	if ( ! $post || 'page' !== $post->post_type ) {
		return '';
	}
	foreach ( rasb_special_page_groups() as $key => $group ) {
		if ( in_array( $post->post_name, $group[1], true ) ) {
			return $key;
		}
	}
	return '';
}

/** The page being shown is a party page. */
function rasb_is_party_page() {
	return 'party' === rasb_special_page_group();
}

add_filter( 'body_class', 'rasb_special_body_class' );
/**
 * Body classes: rasb-party (hides the scooter booking buttons and the
 * sticky bar, CSS; no night bot, main.js), rasb-lang-copy, rasb-home-ru.
 *
 * @param string[] $classes Classes.
 * @return string[]
 */
function rasb_special_body_class( $classes ) {
	$map   = array(
		'home-ru' => 'rasb-home-ru',
		'lang'    => 'rasb-lang-copy',
		'party'   => 'rasb-party',
	);
	$group = rasb_special_page_group();
	if ( isset( $map[ $group ] ) ) {
		$classes[] = $map[ $group ];
	}
	return $classes;
}

/**
 * Pages of each group (published or not), for the audit and the word check.
 *
 * @return array<string,array{label:string,pages:WP_Post[],missing:string[]}>
 */
function rasb_special_pages() {
	$out = array();
	foreach ( rasb_special_page_groups() as $key => $group ) {
		$pages   = array();
		$missing = array();
		foreach ( $group[1] as $slug ) {
			$found = get_posts(
				array(
					'post_type'        => 'page',
					'name'             => $slug,
					'post_status'      => array( 'publish', 'draft', 'private', 'pending', 'future' ),
					'numberposts'      => 1,
					'suppress_filters' => true,
				)
			);
			if ( $found ) {
				$pages[] = $found[0];
			} else {
				$missing[] = $slug;
			}
		}
		$out[ $key ] = array(
			'label'   => $group[0],
			'pages'   => $pages,
			'missing' => $missing,
		);
	}
	return $out;
}

/**
 * The party line at the top of party pages.
 */
function rasb_party_notice() {
	?>
	<p class="plain-notice"><?php esc_html_e( 'Party vehicles are organised by our party team: see', 'rasb' ); ?> <a href="<?php echo esc_url( RASB_PARTY_URL ); ?>" rel="noopener">bachelorbangkok.com</a></p>
	<?php
}

/**
 * YouTube id of a YouTube URL, or ''.
 *
 * @param string $url URL.
 * @return string
 */
function rasb_youtube_id( $url ) {
	if ( preg_match( '~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/))([A-Za-z0-9_-]{11})~', (string) $url, $m ) ) {
		return $m[1];
	}
	return '';
}

/**
 * Click-to-play video block (the homepage's .video button), with the old
 * link line under it as a small caption (old words kept).
 *
 * @param string $id    YouTube id.
 * @param string $url   Old URL (caption).
 * @param string $title Video title ('' = none).
 * @return string
 */
function rasb_plain_video_html( $id, $url, $title = '' ) {
	$html  = '<figure class="plain-video">';
	$html .= '<button type="button" class="video" data-yt="' . esc_attr( $id ) . '" aria-label="' . esc_attr( '' !== $title ? $title : __( 'Play the video', 'rasb' ) ) . '" style="background-image:url(https://i.ytimg.com/vi/' . esc_attr( $id ) . '/hqdefault.jpg)">';
	$html .= '<span class="video__play"><svg width="28" height="28" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span>';
	if ( '' !== $title ) {
		$html .= '<span class="video__title">' . esc_html( $title ) . '</span>';
	}
	$html .= '</button>';
	$html .= '<figcaption><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $url ) . '</a></figcaption>';
	return $html . '</figure>';
}

/**
 * Plain pages (client, 11 Dec 2026): an old video shown as a bare link line
 * ("https://youtu.be/…" alone in a paragraph, or the old lazy-load YouTube
 * link box) becomes a click-to-play video like on the homepage. The link
 * text stays as the caption, so no old word goes.
 *
 * @param string $html Cleaned page text.
 * @return string
 */
function rasb_plain_videos( $html ) {
	if ( false === stripos( $html, 'youtu' ) || ! class_exists( 'DOMDocument' ) ) {
		return $html;
	}
	$dom  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="utf-8"?><div id="rasb-plain-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	$xp   = new DOMXPath( $dom );
	$root = $dom->getElementById( 'rasb-plain-root' );
	if ( ! $root ) {
		return $html;
	}
	$swap = static function ( $node, $markup ) use ( $dom ) {
		$frag = $dom->createDocumentFragment();
		if ( @$frag->appendXML( $markup ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$node->parentNode->replaceChild( $frag, $node );
		}
	};
	// 1. Old lazy-load YouTube boxes (a link with the video title).
	foreach ( iterator_to_array( $xp->query( './/div[contains(concat(" ", normalize-space(@class), " "), " container-youtube ")]', $root ) ) as $box ) {
		$a  = $xp->query( './/a[@href]', $box )->item( 0 );
		$id = $a ? rasb_youtube_id( $a->getAttribute( 'href' ) ) : '';
		if ( '' === $id ) {
			continue;
		}
		$title = trim( (string) $a->getAttribute( 'data-video-title' ) );
		$text  = trim( preg_replace( '/\s+/u', ' ', $box->textContent ) );
		$url   = $a->getAttribute( 'href' );
		// The box's own words (URL and title text) stay in the caption.
		$swap( $box, str_replace( esc_html( $url ) . '</a>', esc_html( $text ) . '</a>', rasb_plain_video_html( $id, $url, $title ) ) );
	}
	// 2. A paragraph or heading that is only a YouTube URL.
	foreach ( iterator_to_array( $xp->query( './/p | .//h2 | .//h3 | .//h4', $root ) ) as $p ) {
		$text = trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $p->textContent ) );
		if ( '' === $text || preg_match( '/\s/', $text ) ) {
			continue;
		}
		$id = rasb_youtube_id( $text );
		if ( '' === $id || ! preg_match( '~^https?://~i', $text ) ) {
			continue;
		}
		$swap( $p, rasb_plain_video_html( $id, $text ) );
	}
	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return $out;
}
