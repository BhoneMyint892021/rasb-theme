<?php
/**
 * Rank Math compatibility.
 *
 * Rank Math does the SEO: <title>, meta description, canonical, Open Graph,
 * schema and sitemaps. The theme only has to:
 * - call wp_head() / wp_footer() (header.php / footer.php),
 * - let WordPress build the title (add_theme_support( 'title-tag' )),
 * - never print its own meta description, canonical or schema.
 *
 * This file adds Rank Math breadcrumbs support (for its schema) and the
 * theme's visible breadcrumb trail.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		// Enables Rank Math > General Settings > Breadcrumbs for this theme.
		add_theme_support( 'rank-math-breadcrumbs' );
	}
);

/**
 * Prints the breadcrumb of the design: "Home · Automatic scooters · Honda
 * Click 125". Rank Math still prints its own BreadcrumbList schema (when
 * enabled in its settings); this is only the visible trail.
 *
 * 0.6.9: an item [label, url, true] is never translated (data-no-translation):
 * bike names stay English on /th/ like the H1 (client, 24 Nov 2026).
 *
 * @param array<int,array{0:string,1:string,2?:bool}> $trail Items after "Home": [label, url, no-translate]. The last one is the current page (no link).
 * @param string                               $class Extra CSS class (e.g. "breadcrumbs--dark").
 */
function rasb_breadcrumbs( $trail = array(), $class = '' ) {
	$items = array( array( __( 'Home', 'rasb' ), home_url( '/' ) ) );
	foreach ( $trail as $item ) {
		$items[] = $item;
	}
	$last  = count( $items ) - 1;
	$parts = array();
	foreach ( $items as $i => $item ) {
		$nt      = empty( $item[2] ) ? '' : ' data-no-translation';
		$parts[] = ( $i < $last && ! empty( $item[1] ) )
			? sprintf( '<a href="%s"%s>%s</a>', esc_url( $item[1] ), $nt, esc_html( $item[0] ) )
			: sprintf( '<span aria-current="page"%s>%s</span>', $nt, esc_html( $item[0] ) );
	}
	printf(
		'<nav class="breadcrumbs %1$s" aria-label="%2$s">%3$s</nav>',
		esc_attr( $class ),
		esc_attr__( 'Breadcrumb', 'rasb' ),
		implode( ' <span aria-hidden="true">·</span> ', $parts ) // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	);
}

/**
 * /shop/ meta description as on live (0.12.11).
 *
 * Rank Math builds the shop description from its archive pattern
 * ("%pt_plural% Archive - site"). On live the old WooCommerce shop gives
 * "Products Archive - Rent a scooter Bangkok"; the theme's shop page made
 * Rank Math print "Pages Archive" instead. Rule 3 (never change SEO meta):
 * put the live text back, display only, /shop/ only. Rank Math settings
 * are not changed.
 */
function rasb_is_shop_page() {
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return true;
	}
	return function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 && is_page( wc_get_page_id( 'shop' ) );
}

/**
 * @param string $text Description from Rank Math.
 * @return string
 */
function rasb_shop_live_description( $text ) {
	if ( is_string( $text ) && rasb_is_shop_page() ) {
		$text = str_replace( 'Pages Archive', 'Products Archive', $text );
		// 0.15.7: on /th/ the post type names arrive already in Thai (gettext): live shows
		// "สินค้า Archive" (Products), staging printed "หน้า Archive" (Pages). URL check, 11 Dec 2026.
		$text = str_replace( 'หน้า Archive', 'สินค้า Archive', $text );
		// 16 Dec 2026 (client, rule 3): the same for the 6 other languages, as live shows them.
		$text = str_replace(
			array( 'Páginas Archive', 'Seiten Archive', 'Pagine Archive', 'صفحات Archive', 'Pages Archive', 'ページ Archive' ),
			array( 'Productos Archive', 'Produkte Archive', 'Prodotti Archive', 'المنتجات Archive', 'Products Archive', '商品 Archive' ),
			$text
		);
	}
	return $text;
}
foreach ( array( 'rank_math/frontend/description', 'rank_math/opengraph/facebook/og_description', 'rank_math/opengraph/twitter/twitter_description' ) as $rasb_rm_filter ) {
	add_filter( $rasb_rm_filter, 'rasb_shop_live_description', 99 );
}
unset( $rasb_rm_filter );
