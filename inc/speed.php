<?php
/**
 * Speed clean-up (Customize > RASB contact & shop > "Speed clean-up",
 * default on): on the site only (never in wp-admin, the Customizer
 * preview, the login page, AJAX / REST, the TranslatePress editor or the
 * Elementor preview), assets of plugins the theme does not use are not
 * loaded, and a few kept scripts load later. No plugin is changed or
 * deactivated: turn the switch off and everything loads as before.
 *
 * 0.15.10 (speed round 2, client 11 Dec 2026): on by default; bike pages and
 * brand pages are no longer treated as WooCommerce pages (theme templates);
 * the old booking plugin's files (Bookings and Appointments For WooCommerce)
 * are removed outside the shop / cart / checkout / account.
 *
 * Removed (handles checked in the plugins' source and on the live page):
 * - WooCommerce (no shop in the theme): all its styles
 *   (woocommerce_enqueue_styles → none, woocommerce-inline, wc-blocks-*)
 *   and scripts (woocommerce, wc-add-to-cart, wc-cart-fragments,
 *   wc-order-attribution, sourcebuster-js, wc-jquery-blockui, wc-js-cookie…:
 *   every file of plugins/woocommerce/). Kept on WooCommerce's own pages
 *   (shop, cart, checkout, account) if any is still published.
 * - Delivery & Pickup Date Time for WooCommerce (woo-delivery, CodeRockz):
 *   coderockz-woo-delivery-block (block/assets/css/frontend.css 1.3.89).
 * - Categories Images (categories-images): categories-images-styles
 *   (zci-styles.css 3.3.3); the theme shows no category images.
 * - Starter Templates (astra-sites): starter-templates-zip-preview
 *   (template-preview/main.js, for its template preview) and so its
 *   dependency wp-dom-ready (dom-ready.min.js) when nothing else needs it.
 * - OvaTheme CRS (ova-crs, the old booking form): ovacrs_front
 *   (ovacrs-front.js) and every other file of plugins/ova-crs/, plus the
 *   jQuery UI core / datepicker it queues and any jQuery UI stylesheet.
 *   A kept script that needs jQuery UI still gets it (only the queue is
 *   cleaned, dependencies are always printed).
 * - Google Fonts stylesheets (fonts.googleapis.com, e.g. "Montserrat:100"
 *   from Popup Maker's popup theme): the theme's fonts are self-hosted and
 *   the popups use them (main.css, section 25).
 * - TranslatePress switcher assets when the theme's own EN | TH switcher is
 *   used (plain links, no script): trp-frontend-compatibility (only clears
 *   WooCommerce cart data on language switch), trp-language-switcher-js-v2,
 *   trp-language-switcher-v2, trp-language-switcher-style,
 *   trp-floater-language-switcher-style (the floater is hidden by main.css).
 *
 * Pixel Cat: with no pixel ID (or all paused) its front-end files
 * fca_pc_client_js (pixel-cat.min.js) and fca_pc_video_js (video.js) are not
 * loaded at all; with one they load later (defer; PageView is sent after
 * jQuery ready, as before).
 *
 * Kept as they are: Popup Maker, TranslatePress (translation itself),
 * Pixel Cat, Redirection, Rank Math, jQuery and jquery-migrate (still in
 * the <head>: plugins can print inline jQuery code in the page).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is the speed clean-up on for this request?
 *
 * @return bool
 */
function rasb_speed_active() {
	static $active = null;
	if ( null !== $active ) {
		return $active;
	}
	$login  = isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'];
	$editor = isset( $_GET['trp-edit-translation'] ) || isset( $_GET['elementor-preview'] ) || isset( $_GET['fl_builder'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only switch.
	$active = ! is_admin() && ! $login && ! $editor && ! wp_doing_ajax() && ! wp_doing_cron()
		&& ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ! is_customize_preview()
		&& (bool) get_theme_mod( 'rasb_speed_cleanup', true ); // On by default since 0.15.10 (speed round 2, client 11 Dec 2026).
	/**
	 * Filters whether the theme's speed clean-up runs on this page.
	 *
	 * @param bool $active True on the site with the switch on.
	 */
	$active = (bool) apply_filters( 'rasb_speed_cleanup', $active );
	return $active;
}

/**
 * Is this one of WooCommerce's own pages (its assets are kept there)?
 *
 * @return bool
 */
function rasb_speed_woo_page() {
	// 0.15.10: bike pages (/product/…) and brand pages (/product-category/…) use the theme's own templates
	// (WooCommerce Option A): no WooCommerce file is needed there. Only the shop, cart, checkout and account keep them.
	return ( function_exists( 'is_shop' ) && is_shop() )
		|| ( function_exists( 'is_cart' ) && is_cart() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() )
		|| ( function_exists( 'is_account_page' ) && is_account_page() );
}

/**
 * Does the theme print its own EN | TH switcher (TranslatePress's switcher
 * assets are then not needed)?
 *
 * @return bool
 */
function rasb_speed_own_switcher() {
	return function_exists( 'trp_custom_language_switcher' );
}

/**
 * What to remove: handles and parts of file URLs.
 *
 * @return array{scripts:string[],styles:string[],script_src:string[],style_src:string[]}
 */
function rasb_speed_rules() {
	$woo   = ! rasb_speed_woo_page();
	$rules = array(
		'scripts'    => array( 'ovacrs_front', 'jquery-ui-datepicker', 'jquery-ui-core', 'starter-templates-zip-preview' ),
		'styles'     => array( 'categories-images-styles', 'coderockz-woo-delivery-block' ),
		'script_src' => array( '/plugins/ova-crs/', '/plugins/astra-sites/', '/plugins/woo-delivery/' ),
		'style_src'  => array( '/plugins/ova-crs/', '/plugins/categories-images/', '/plugins/woo-delivery/', '/plugins/astra-sites/', 'fonts.googleapis.com', 'jquery-ui' ),
	);
	if ( $woo ) {
		// 0.15.10 (speed round 2): the old WooCommerce booking plugin (the theme books on WhatsApp) loaded
		// 3 style sheets and 2 scripts in the <head> of every page.
		$rules['script_src'][] = '/plugins/bookings-and-appointments-for-woocommerce/';
		$rules['style_src'][]  = '/plugins/bookings-and-appointments-for-woocommerce/';
	}
	if ( $woo ) {
		$rules['scripts']    = array_merge( $rules['scripts'], array( 'woocommerce', 'wc-add-to-cart', 'wc-cart-fragments', 'wc-order-attribution', 'sourcebuster-js', 'wc-jquery-blockui', 'wc-js-cookie', 'jquery-blockui', 'js-cookie' ) );
		$rules['styles']     = array_merge( $rules['styles'], array( 'woocommerce-inline', 'woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-general', 'wc-blocks-style', 'wc-blocks-vendors-style' ) );
		$rules['script_src'] = array_merge( $rules['script_src'], array( '/plugins/woocommerce/' ) );
		$rules['style_src']  = array_merge( $rules['style_src'], array( '/plugins/woocommerce/' ) );
	}
	if ( rasb_speed_own_switcher() ) {
		$rules['scripts'] = array_merge( $rules['scripts'], array( 'trp-frontend-compatibility', 'trp-language-switcher-js-v2' ) );
		$rules['styles']  = array_merge( $rules['styles'], array( 'trp-language-switcher-v2', 'trp-language-switcher-style', 'trp-floater-language-switcher-style' ) );
	}
	return $rules;
}

/**
 * Does a URL hold one of the parts?
 *
 * @param string   $src   URL.
 * @param string[] $parts Parts.
 * @return bool
 */
function rasb_speed_src_matches( $src, $parts ) {
	foreach ( $parts as $part ) {
		if ( '' !== (string) $src && false !== stripos( (string) $src, $part ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Handles removed on this page (for the HTML note).
 *
 * @param string|null $add Handle to add.
 * @return string[]
 */
function rasb_speed_removed( $add = null ) {
	static $removed = array();
	if ( null !== $add && ! in_array( $add, $removed, true ) ) {
		$removed[] = $add;
	}
	return $removed;
}

/**
 * Takes the unused assets out of the queue (dependencies of kept scripts
 * are still printed by WordPress) and defers Pixel Cat.
 */
function rasb_speed_dequeue() {
	if ( ! rasb_speed_active() ) {
		return;
	}
	$rules   = rasb_speed_rules();
	$scripts = wp_scripts();
	foreach ( (array) $scripts->queue as $handle ) {
		$src = isset( $scripts->registered[ $handle ] ) ? (string) $scripts->registered[ $handle ]->src : '';
		if ( in_array( $handle, $rules['scripts'], true ) || rasb_speed_src_matches( $src, $rules['script_src'] ) ) {
			wp_dequeue_script( $handle );
			rasb_speed_removed( $handle );
		}
	}
	$styles = wp_styles();
	foreach ( (array) $styles->queue as $handle ) {
		$src = isset( $styles->registered[ $handle ] ) ? (string) $styles->registered[ $handle ]->src : '';
		$wc_block = 0 === strpos( $handle, 'wc-blocks-' ) && in_array( 'wc-blocks-style', $rules['styles'], true );
		if ( $wc_block || in_array( $handle, $rules['styles'], true ) || rasb_speed_src_matches( $src, $rules['style_src'] ) ) {
			wp_dequeue_style( $handle );
			rasb_speed_removed( $handle );
		}
	}
	// Pixel Cat: with no pixel ID its files have nothing to do (not loaded);
	// with one, they load later (the Meta Pixel still fires PageView).
	$pixel = rasb_speed_pixelcat_has_pixel();
	foreach ( array( 'fca_pc_client_js', 'fca_pc_video_js' ) as $handle ) {
		if ( ! $pixel ) {
			if ( in_array( $handle, (array) $scripts->queue, true ) ) {
				wp_dequeue_script( $handle );
				rasb_speed_removed( $handle );
			}
		} elseif ( isset( $scripts->registered[ $handle ] ) ) {
			wp_script_add_data( $handle, 'strategy', 'defer' );
		}
	}
}

/**
 * Does Pixel Cat have a pixel ID that is not paused (its option "fca_pc":
 * "pixels" = JSON entries with "pixel" and "paused")? True when Pixel Cat
 * is not installed the old way (an "id" / "ids" option).
 *
 * @return bool
 */
function rasb_speed_pixelcat_has_pixel() {
	$options = get_option( 'fca_pc', array() );
	if ( ! is_array( $options ) ) {
		return false;
	}
	if ( ! empty( $options['id'] ) || ! empty( $options['ids'] ) ) {
		return true; // Settings from before Pixel Cat 2.6.
	}
	foreach ( (array) ( $options['pixels'] ?? array() ) as $pixel ) {
		$pixel = is_string( $pixel ) ? json_decode( $pixel, true ) : (array) $pixel;
		if ( is_array( $pixel ) && '' !== trim( (string) ( $pixel['pixel'] ?? '' ) ) && empty( $pixel['paused'] ) ) {
			return true;
		}
	}
	return false;
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( rasb_speed_active() && ! rasb_speed_woo_page() ) {
			add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
		}
	},
	1
);
add_action( 'wp_enqueue_scripts', 'rasb_speed_dequeue', 9999 );
// Assets queued while the page is built (blocks, shortcodes) print in the
// footer: clean the queue once more before they print.
add_action( 'wp_print_footer_scripts', 'rasb_speed_dequeue', 1 );

add_filter( 'script_loader_tag', 'rasb_speed_defer_tag', 10, 2 );
/**
 * Adds "defer" to Pixel Cat's script tags when WordPress did not (WordPress
 * older than 6.3 has no loading strategy). Their data script comes before
 * them, so it still runs first.
 *
 * @param string $tag    Script tag.
 * @param string $handle Handle.
 * @return string
 */
function rasb_speed_defer_tag( $tag, $handle ) {
	if ( ! in_array( $handle, array( 'fca_pc_client_js', 'fca_pc_video_js' ), true ) || ! rasb_speed_active() ) {
		return $tag;
	}
	return preg_replace( '/<script(?![^>]*\b(?:defer|async)\b)([^>]*\bsrc=)/i', '<script defer$1', $tag, 1 );
}

add_action( 'wp_footer', 'rasb_speed_note', 9999 );
/**
 * For admins: an HTML comment listing what the clean-up removed on this
 * page (view the page source to check).
 */
function rasb_speed_note() {
	if ( rasb_speed_active() && current_user_can( 'manage_options' ) ) {
		echo "\n<!-- RASB speed clean-up removed: " . esc_html( implode( ', ', rasb_speed_removed() ) ?: 'nothing' ) . " -->\n";
	}
}

add_action( 'customize_register', 'rasb_speed_customize', 20 );
/**
 * The "Speed clean-up" switch (section RASB contact & shop).
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function rasb_speed_customize( $wp_customize ) {
	$wp_customize->add_setting(
		'rasb_speed_cleanup',
		array(
			'default'           => true,
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'rasb_speed_cleanup',
		array(
			'label'       => __( 'Speed clean-up', 'rasb' ),
			'description' => __( 'On: the site does not load files of plugins the theme does not use (WooCommerce, OvaTheme CRS, Starter Templates, Categories Images, Delivery & Pickup, Google Fonts, TranslatePress’s own switcher) and loads Pixel Cat later. Plugins are not changed. Off: everything loads as before.', 'rasb' ),
			'section'     => 'rasb_contact',
			'type'        => 'checkbox',
			'priority'    => 6,
		)
	);
}
