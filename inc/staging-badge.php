<?php
/**
 * Staging admin bar (client, 11 Dec 2026): WooCommerce's site badge says
 * "Live" on every copy of the site. On any address other than the live one
 * (RASB_LIVE_HOST) it says "Staging", in orange, so nobody mixes up staging
 * and live. On the live site nothing changes. Display only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'RASB_LIVE_HOST' ) ) {
	/** The live site's host. */
	define( 'RASB_LIVE_HOST', 'rentascooterbangkok.com' );
}

/**
 * Is this the staging site (any host but the live one)?
 *
 * @return bool
 */
function rasb_is_staging() {
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return '' !== $host && RASB_LIVE_HOST !== $host && 'www.' . RASB_LIVE_HOST !== $host;
}

add_action( 'admin_bar_menu', 'rasb_staging_badge', 9999 );
/**
 * Renames the "Live" badge to "Staging" on staging.
 *
 * @param WP_Admin_Bar $bar Admin bar.
 */
function rasb_staging_badge( $bar ) {
	if ( ! rasb_is_staging() ) {
		return;
	}
	$node = $bar->get_node( 'woocommerce-site-visibility-badge' );
	if ( ! $node ) {
		return;
	}
	$node->title = __( 'Staging', 'rasb' );
	$meta        = (array) $node->meta;
	$meta['class'] = trim( ( isset( $meta['class'] ) ? str_replace( 'woocommerce-site-status-badge-live', '', (string) $meta['class'] ) : '' ) . ' rasb-staging-badge' );
	$meta['title'] = __( 'This is the staging site, not the live site.', 'rasb' );
	$node->meta    = $meta;
	$bar->add_node( (array) $node );
}

add_action( 'wp_head', 'rasb_staging_badge_css', 99 );
add_action( 'admin_head', 'rasb_staging_badge_css', 99 );
/**
 * Orange badge on staging.
 */
function rasb_staging_badge_css() {
	if ( ! rasb_is_staging() || ! is_admin_bar_showing() ) {
		return;
	}
	echo '<style>#wpadminbar .rasb-staging-badge>.ab-item{background:#B45309!important;color:#fff!important;border-radius:2px;font-weight:600}</style>' . "\n";
}
