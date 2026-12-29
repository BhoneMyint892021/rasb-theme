<?php
/**
 * About us and its child pages.
 *
 * - "More about us": the About us page (slug RASB_ABOUT_SLUG) lists its
 *   published child pages as cards at the bottom (title, first sentence,
 *   "Read more →"), in the page Order, then by title. Any child page added
 *   later shows up by itself.
 * - Scooter intern (a page with "intern" in its slug, rasb_intern_page()):
 *   a "More about us" card and a footer link after "Why choose us", when
 *   it is published.
 * - "Who we are" card on the About us page, after the first paragraph of
 *   its text: the site is the website of the Rent A Scooter Bangkok shop
 *   (link to rentascooterbangkok.com, Google rating). About us only.
 * - "Why choose us" (slug RASB_WHY_SLUG, a child of About us): found by its
 *   slug for the footer link (inc/setup.php); no link when the page does
 *   not exist or is not published.
 * - Display titles: a space before "?" or "!" is removed from every title
 *   shown on the site ("WHY CHOOSE US ?" → "WHY CHOOSE US?"), and a few
 *   old ALL-CAPS titles get a clean display title (rasb_display_titles()).
 *   Only the display changes: the title saved in the page, the admin and
 *   Rank Math's <title> are not touched.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Slug of the About us page (/bangkok-best-motorbike-rental/). */
define( 'RASB_ABOUT_SLUG', 'scooter-renting-service-bangkok' ); // RASB: About us.

/** Slug of the "Why choose us" page, a child of About us. */
define( 'RASB_WHY_SLUG', 'top-motorcycle' );

/**
 * Display titles by page slug. Used only while the page title is still the
 * saved one (a menu item with its own label keeps it).
 *
 * @return array<string,string>
 */
function rasb_display_titles() {
	return array(
		RASB_WHY_SLUG => __( 'Why choose us?', 'rasb' ),
	);
}

add_filter( 'the_title', 'rasb_display_title', 20, 2 );
/**
 * the_title on the site (not in the admin): display title of the page, and
 * no space before "?" / "!".
 *
 * @param string $title   Title.
 * @param int    $post_id Post ID (a menu item's own ID in menus).
 * @return string
 */
function rasb_display_title( $title, $post_id = 0 ) {
	if ( is_admin() || '' === (string) $title ) {
		return $title;
	}
	$post = $post_id ? get_post( $post_id ) : null;
	if ( $post && 'page' === $post->post_type ) {
		$titles = rasb_display_titles();
		$saved  = rasb_norm_text( wp_strip_all_tags( wptexturize( $post->post_title ) ) );
		if ( isset( $titles[ $post->post_name ] ) && rasb_norm_text( wp_strip_all_tags( $title ) ) === $saved ) {
			return $titles[ $post->post_name ];
		}
	}
	return preg_replace( '/(?:\s|&nbsp;|&#160;)+([?!])/u', '$1', $title );
}

/**
 * A published page by slug (cached per request).
 *
 * @param string $slug Slug.
 * @return WP_Post|null
 */
function rasb_page_by_slug( $slug ) {
	static $pages = array();
	if ( ! array_key_exists( $slug, $pages ) ) {
		$found          = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'name'           => $slug,
				'posts_per_page' => 1,
				'no_found_rows'  => true,
			)
		);
		$pages[ $slug ] = $found ? $found[0] : null;
	}
	return $pages[ $slug ];
}

/**
 * The Scooter intern page: a published page whose slug holds "intern"
 * (not "international"), or null. Cached per request.
 *
 * @return WP_Post|null
 */
function rasb_intern_page() {
	static $page = false;
	if ( false === $page ) {
		global $wpdb;
		$id   = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_name LIKE '%intern%' AND post_name NOT LIKE '%international%' ORDER BY menu_order, ID LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$page = $id ? get_post( $id ) : null;
	}
	return $page;
}

/**
 * Is this page the About us page?
 *
 * @param int $post_id Page ID.
 * @return bool
 */
function rasb_is_about_page( $post_id ) {
	$about = rasb_page_by_slug( RASB_ABOUT_SLUG );
	return $about && (int) $about->ID === (int) $post_id;
}

/**
 * First sentence of a page (its excerpt, else the first real sentence of
 * the cleaned text), at most $words words. '' when there is none.
 *
 * @param WP_Post $post  Page.
 * @param int     $words Words.
 * @return string
 */
function rasb_first_sentence( $post, $words = 24 ) {
	$text = rasb_post_excerpt( $post, 80 );
	if ( '' === $text ) {
		return '';
	}
	$parts = preg_split( '/(?<=[.!?])\s+/u', $text );
	return wp_trim_words( $parts[0], $words );
}

/**
 * Published child pages of a page, as cards.
 *
 * @param int $post_id Parent page ID.
 * @return array<int,array{title:string,text:string,url:string}>
 */
function rasb_child_page_cards( $post_id ) {
	$children = get_pages(
		array(
			'parent'       => (int) $post_id,
			'hierarchical' => false, // Needed for "parent" to work.
			'post_status'  => 'publish',
			'sort_column'  => 'menu_order,post_title',
		)
	);
	// The Scooter intern page belongs to About us too (its URL is kept, so
	// it is added here even when it is not a child page).
	$intern = rasb_is_about_page( $post_id ) ? rasb_intern_page() : null;
	if ( $intern && ! in_array( (int) $intern->ID, wp_list_pluck( $children, 'ID' ), true ) ) {
		$children[] = $intern;
	}
	$cards    = array();
	foreach ( $children as $child ) {
		$cards[] = array(
			'title' => get_the_title( $child ),
			'text'  => rasb_first_sentence( $child ),
			'url'   => get_permalink( $child ),
		);
	}
	return $cards;
}

/**
 * Prints "More about us" (About us page only, when it has child pages).
 *
 * @param int $post_id Page ID.
 */
function rasb_more_about_us( $post_id ) {
	if ( ! rasb_is_about_page( $post_id ) ) {
		return;
	}
	$cards = rasb_child_page_cards( $post_id );
	if ( ! $cards ) {
		return;
	}
	?>
	<section class="container child-pages" aria-labelledby="child-pages-title">
		<p class="eyebrow"><?php esc_html_e( 'Keep reading', 'rasb' ); ?></p>
		<h2 class="section-title section-title--sm" id="child-pages-title"><?php esc_html_e( 'More about us', 'rasb' ); ?></h2>
		<ul class="child-pages__grid" role="list">
			<?php foreach ( $cards as $rasb_card ) : ?>
				<li>
					<a class="mini-service child-page" href="<?php echo esc_url( $rasb_card['url'] ); ?>">
						<b><?php echo esc_html( wp_strip_all_tags( $rasb_card['title'] ) ); ?></b>
						<?php if ( '' !== $rasb_card['text'] ) : ?>
							<span class="mini-service__text"><?php echo esc_html( $rasb_card['text'] ); ?></span>
						<?php endif; ?>
						<span class="mini-service__more" aria-hidden="true"><?php esc_html_e( 'Read more →', 'rasb' ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
}

/**
 * The internship programme application page (Scooter Intern).
 *
 * @return string
 */
function rasb_internship_url() {
	return 'https://www.internships-thailand.com/apply-now/';
}

/**
 * "Who we are" card of the About us page: this website is the website of
 * the Rent A Scooter Bangkok shop (link to its site, Google rating).
 *
 * @return string HTML.
 */
function rasb_about_who_card() {
	ob_start();
	rasb_rating_line( 'who-card__rating' );
	$rating = (string) ob_get_clean();
	return '<aside class="who-card" aria-labelledby="who-card-title">'
		. '<h2 class="who-card__title" id="who-card-title">' . esc_html__( 'Who we are', 'rasb' ) . '</h2>'
		. '<p class="who-card__text">' . esc_html__( 'Motorcycle Rental Bangkok is the website of the Rent A Scooter Bangkok shop on Sukhumvit 26. Same shop, same team, same Google reviews — since 2013. When you message us on WhatsApp or visit the shop, you’ll see the Rent A Scooter Bangkok name.', 'rasb' ) . '</p>'
		. $rating
		. '<a class="who-card__link" href="https://rentascooterbangkok.com/" target="_blank" rel="noopener">' . esc_html__( 'Visit Rent A Scooter Bangkok →', 'rasb' ) . '</a>'
		. '</aside>'
		// The internship programme, one line under the card.
		. '<p class="who-card__intern">' . sprintf(
			/* translators: %s: "apply here" (link to the internship application). */
			esc_html__( 'Students: we also take interns — %s', 'rasb' ),
			'<a href="' . esc_url( rasb_internship_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'apply here', 'rasb' ) . '</a>'
		) . '</p>';
}

/**
 * The About us page text with the "Who we are" card after its first
 * paragraph (a paragraph not inside a list, quote or table), else at the
 * start. The saved page text is not changed.
 *
 * @param string $html Cleaned page text.
 * @return string
 */
function rasb_about_insert_who_card( $html ) {
	$card = rasb_about_who_card();
	if ( '' === trim( (string) $html ) || ! class_exists( 'DOMDocument' ) ) {
		return $card . $html;
	}
	$internal = libxml_use_internal_errors( true );
	$dom      = new DOMDocument();
	$dom->loadHTML( '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="rasb-root">' . $html . '</div></body></html>', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $internal );
	$xp    = new DOMXPath( $dom );
	$root  = $xp->query( '//div[@id="rasb-root"]' )->item( 0 );
	$first = null;
	if ( $root ) {
		foreach ( $xp->query( './/p', $root ) as $p ) {
			if ( '' !== rasb_norm_text( $p->textContent ) && ! rasb_dom_closest( $p, array( 'li', 'blockquote', 'td', 'th', 'figcaption' ), $root ) ) {
				$first = $p;
				break;
			}
		}
	}
	if ( ! $first ) {
		return $card . $html;
	}
	$marker = $dom->createComment( 'rasb-who-card' );
	$first->parentNode->insertBefore( $marker, $first->nextSibling );
	$out = '';
	foreach ( $root->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return str_replace( '<!--rasb-who-card-->', $card, $out );
}

/**
 * Hero lead of the About us page while its "Hero text" field is empty (its
 * old first sentence, "We have an attentive to offer the Bangkok Best
 * motorbike rental…", is taken out of the text as before).
 *
 * @return string
 */
function rasb_about_lead() {
	return __( 'Motorbike rentals in Bangkok since 2013: scooters, manual bikes, big scooters and touring bikes from our shop on Sukhumvit 26.', 'rasb' );
}

/**
 * About us page text as shown: the old heading "Bangkok Best motorbike
 * rental Team" reads "Our team". The saved text is not changed.
 *
 * @param string $html Page text.
 * @return string
 */
function rasb_about_fix_text( $html ) {
	$fixed = preg_replace(
		'#(<h[1-6][^>]*>(?:\s*<[a-z][^>]*>)*\s*)Bangkok\s+Best\s+motorbike\s+rental\s+Team(\s*(?:</[a-z]+>\s*)*</h[1-6]>)#iu',
		'${1}' . esc_html__( 'Our team', 'rasb' ) . '${2}',
		(string) $html
	);
	return null === $fixed ? $html : $fixed;
}
