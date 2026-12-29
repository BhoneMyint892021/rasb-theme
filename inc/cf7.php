<?php
/**
 * Contact Form 7 and Google reCAPTCHA only where a CF7 form is used.
 *
 * The theme's own forms (inc/contact-form.php, inc/jobs.php) do not use
 * CF7, but the plugin loads its scripts, its style and reCAPTCHA (Google's
 * api.js + CF7's recaptcha/index.js) on every page: 28 Google cookies and
 * "ReferenceError: grecaptcha is not defined" in the console (Lighthouse
 * Best Practices). On the site, they now load only on a page whose content
 * holds a CF7 form (the [contact-form-7] / [contact-form] shortcode, the
 * CF7 block, or a CF7 widget in the page's Elementor data), and everywhere
 * when a published Popup Maker popup holds one (popups can open on any
 * page). Everywhere else every CF7 / reCAPTCHA handle is dequeued together,
 * never the reCAPTCHA helper without Google's api.js.
 *
 * Handles (CF7 5.x source): scripts contact-form-7, swv,
 * contact-form-7-html5-fallback, wpcf7-recaptcha, google-recaptcha; styles
 * contact-form-7, contact-form-7-rtl, jquery-ui-smoothness.
 *
 * rasb_cf7_pages() lists the pages still using CF7 (Pages audit).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Does this text hold a CF7 form (shortcode or block)?
 *
 * @param string $content Post content.
 * @return bool
 */
function rasb_cf7_in_content( $content ) {
	$content = (string) $content;
	if ( '' === $content ) {
		return false;
	}
	return has_shortcode( $content, 'contact-form-7' )
		|| has_shortcode( $content, 'contact-form' )
		|| false !== strpos( $content, '<!-- wp:contact-form-7/' );
}

/**
 * Does this post show a CF7 form (content or Elementor data)?
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function rasb_cf7_in_post( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return false;
	}
	if ( rasb_cf7_in_content( $post->post_content ) ) {
		return true;
	}
	$elementor = (string) get_post_meta( $post->ID, '_elementor_data', true );
	return '' !== $elementor && ( false !== strpos( $elementor, 'contact-form-7' ) || false !== strpos( $elementor, 'wpcf7' ) );
}

/**
 * Published Popup Maker popups holding a CF7 form (their IDs).
 *
 * @return int[]
 */
function rasb_cf7_popups() {
	static $ids = null;
	if ( null === $ids ) {
		global $wpdb;
		$ids = array_map( 'intval', (array) $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'popup' AND post_status = 'publish' AND ( post_content LIKE '%[contact-form%' OR post_content LIKE '%wp:contact-form-7/%' )" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
	return $ids;
}

/**
 * Is CF7 needed on the page being shown?
 *
 * @return bool
 */
function rasb_cf7_needed() {
	static $needed = null;
	if ( null === $needed ) {
		$needed = rasb_cf7_popups() || ( is_singular() && rasb_cf7_in_post( get_queried_object_id() ) );
		/**
		 * Filters whether Contact Form 7 and reCAPTCHA load on this page.
		 *
		 * @param bool $needed True on a page with a CF7 form.
		 */
		$needed = (bool) apply_filters( 'rasb_cf7_needed', $needed );
	}
	return $needed;
}

/**
 * CF7 and reCAPTCHA script handles.
 *
 * @return string[]
 */
function rasb_cf7_script_handles() {
	return array( 'wpcf7-recaptcha', 'google-recaptcha', 'contact-form-7', 'contact-form-7-html5-fallback', 'swv' );
}

/**
 * CF7 style handles.
 *
 * @return string[]
 */
function rasb_cf7_style_handles() {
	return array( 'contact-form-7-rtl', 'contact-form-7', 'jquery-ui-smoothness' );
}

/**
 * Dequeues every CF7 / reCAPTCHA script and style, together.
 */
function rasb_cf7_dequeue() {
	if ( is_admin() || rasb_cf7_needed() ) {
		return;
	}
	foreach ( rasb_cf7_script_handles() as $handle ) {
		wp_dequeue_script( $handle );
	}
	foreach ( rasb_cf7_style_handles() as $handle ) {
		wp_dequeue_style( $handle );
	}
}

if ( ! is_admin() ) {
	// CF7's own switches (read when it enqueues, wp_enqueue_scripts 10).
	add_filter(
		'wpcf7_load_js',
		static function ( $load ) {
			return rasb_cf7_needed() ? $load : false;
		}
	);
	add_filter(
		'wpcf7_load_css',
		static function ( $load ) {
			return rasb_cf7_needed() ? $load : false;
		}
	);
	// reCAPTCHA is enqueued at priority 20 without a switch: dequeue after
	// it, and once more before the footer scripts print.
	add_action( 'wp_enqueue_scripts', 'rasb_cf7_dequeue', 100 );
	add_action( 'wp_print_footer_scripts', 'rasb_cf7_dequeue', 1 );
}

/**
 * Published pages, posts and popups still using CF7 (Pages audit).
 *
 * @return WP_Post[]
 */
function rasb_cf7_pages() {
	global $wpdb;
	$ids = (array) $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT DISTINCT p.ID FROM {$wpdb->posts} p
		LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_elementor_data'
		WHERE p.post_status = 'publish' AND p.post_type IN ('page','post','popup')
		AND ( p.post_content LIKE '%[contact-form%' OR p.post_content LIKE '%wp:contact-form-7/%'
			OR m.meta_value LIKE '%contact-form-7%' OR m.meta_value LIKE '%wpcf7%' )
		ORDER BY p.post_type, p.post_title"
	);
	$posts = array();
	foreach ( $ids as $id ) {
		if ( rasb_cf7_in_post( (int) $id ) ) {
			$posts[] = get_post( (int) $id );
		}
	}
	return $posts;
}
