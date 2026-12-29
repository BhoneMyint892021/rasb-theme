<?php
/**
 * Keyword alts (0.9.31, client; rule tightened in 0.9.32): the main photo of
 * a keyword page may use its Media Library alt, but ONLY when that alt
 * STARTS with the page's Rank Math focus keyword (the first one) followed
 * right away by a colon, not case-sensitive ("Rent Honda Click in Bangkok:
 * white…"). Otherwise every alt stays exactly as before.
 *
 * - Bike pages (also the greyed photo of "not available" pages): the FIRST
 *   gallery photo (the big main photo), rasb_keyword_first_photo().
 *   Thumbnails, bike cards and other photos: unchanged.
 * - Old page photos in the text (rasb_clean_content(), arg 'post_id'): an
 *   <img> that is a Media Library item, rasb_dom_keyword_alts().
 * - Alts are only read: nothing is written to the Media Library, the page
 *   text or Rank Math (rule 3). client / developer change the alt in the Media
 *   Library; the theme only decides whether to show it.
 * - Tools → RASB tools → "Keyword alts (preview)" lists every photo with
 *   its alt today and after the change (read-only).
 *
 * @package rasb
 */

defined( 'ABSPATH' ) || exit;

/**
 * The page's Rank Math focus keyword (the first one), '' when none.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function rasb_focus_keyword( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! $post_id ) {
		return '';
	}
	$raw   = (string) get_post_meta( $post_id, 'rank_math_focus_keyword', true );
	$first = explode( ',', $raw );
	return trim( preg_replace( '/\s+/u', ' ', (string) $first[0] ) );
}

/**
 * Does an alt START with the keyword immediately followed by a colon
 * (0.9.32, client: "Rent Honda Click in Bangkok: white…")? Not
 * case-sensitive; spaces trimmed and runs of spaces read as one. An alt
 * that only contains the keyword somewhere ("Honda Forza 350 – side view")
 * does not count.
 *
 * @param string $alt     Alt text.
 * @param string $keyword Keyword.
 * @return bool
 */
function rasb_alt_starts_with_keyword( $alt, $keyword ) {
	$keyword = trim( preg_replace( '/\s+/u', ' ', (string) $keyword ) );
	if ( '' === $keyword ) {
		return false;
	}
	$alt  = trim( preg_replace( '/\s+/u', ' ', (string) $alt ) );
	$head = $keyword . ':';
	return 0 === mb_stripos( $alt, $head );
}

/**
 * The Media Library alt of an attachment when it starts with the page's
 * focus keyword + ":" (rasb_alt_starts_with_keyword()), else ''.
 *
 * @param int $attachment_id Attachment ID.
 * @param int $post_id       Page / post ID.
 * @return string
 */
function rasb_keyword_alt( $attachment_id, $post_id ) {
	$attachment_id = (int) $attachment_id;
	if ( ! $attachment_id ) {
		return '';
	}
	$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
	return rasb_alt_starts_with_keyword( $alt, rasb_focus_keyword( $post_id ) ) ? $alt : '';
}

/**
 * Bike pages: the first gallery photo (the main photo) gets its Media
 * Library alt when it starts with the focus keyword + ":". Every other photo, and the
 * first one otherwise, is returned unchanged.
 *
 * @param array $photos  Gallery photos (rasb_bike_gallery() / rasb_off_page_photos()).
 * @param int   $post_id Page ID.
 * @return array
 */
function rasb_keyword_first_photo( $photos, $post_id ) {
	if ( empty( $photos[0] ) ) {
		return $photos;
	}
	$first = $photos[0];
	$id    = ! empty( $first['id'] ) ? (int) $first['id'] : ( ! empty( $first['src'] ) && function_exists( 'rasb_attachment_id_from_url' ) ? rasb_attachment_id_from_url( $first['src'] ) : 0 );
	$alt   = rasb_keyword_alt( $id, $post_id );
	if ( '' !== $alt ) {
		$photos[0]['alt'] = $alt;
	}
	return $photos;
}

/**
 * Old page photos in the text: an <img> that is a Media Library item
 * (class wp-image-N, else its URL) gets its Media Library alt when that alt
 * starts with this page's focus keyword + ":"; else its page-text alt stays.
 *
 * @param DOMXPath $xp      XPath.
 * @param DOMNode  $root    Root.
 * @param int      $post_id Page / post ID.
 * @return array<int,array{src:string,id:int,before:string,after:string}> Every image (for the preview tool).
 */
function rasb_dom_keyword_alts( $xp, $root, $post_id ) {
	$list = array();
	if ( ! $post_id ) {
		return $list;
	}
	foreach ( $xp->query( './/img', $root ) as $img ) {
		$src = function_exists( 'rasb_dom_img_src' ) ? rasb_dom_img_src( $img ) : (string) $img->getAttribute( 'src' );
		$id  = preg_match( '/\bwp-image-(\d+)\b/', (string) $img->getAttribute( 'class' ), $m ) ? (int) $m[1] : 0;
		if ( ! $id && '' !== $src && function_exists( 'rasb_attachment_id_from_url' ) ) {
			$id = rasb_attachment_id_from_url( $src );
		}
		$before = (string) $img->getAttribute( 'alt' );
		$alt    = rasb_keyword_alt( $id, $post_id );
		if ( '' !== $alt ) {
			$img->setAttribute( 'alt', $alt );
		}
		$list[] = array(
			'src'    => $src,
			'id'     => $id,
			'before' => $before,
			'after'  => '' !== $alt ? $alt : $before,
		);
	}
	return $list;
}
