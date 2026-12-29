<?php
/**
 * RASB theme bootstrap (base from MCRB, step 2).
 *
 * Only loads the files in /inc. Each file has one job, see README.md.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

define( 'RASB_DIR', get_template_directory() );
define( 'RASB_URI', get_template_directory_uri() );

/** Page template used by every bike page (relative to the theme folder). */
define( 'RASB_BIKE_TEMPLATE', 'templates/template-bike.php' );

/** Contact page slug (/contact-us-rent-a-scooter/) and its template. */
define( 'RASB_CONTACT_SLUG', 'contact-us-rent-a-scooter' ); // RASB Contact-Us page.
define( 'RASB_CONTACT_TEMPLATE', 'templates/template-contact.php' );

/** Slug of the big scooter category page (created as a draft if missing). */
define( 'RASB_BIG_SCOOTER_SLUG', 'big-scooter' ); // /motorcycle-rental-in-bangkok/big-scooter/

/** Page template of the FAQ page. */
define( 'RASB_FAQ_TEMPLATE', 'templates/template-faq.php' );
define( 'RASB_BLOG_SLUG', 'blog' );

/** RASB pages of the menu (old URLs, rule 1). */
define( 'RASB_FLEET_SLUG', 'best-scooters-available-rent-bangkok' ); // Our Scooters (WooCommerce shop page).
define( 'RASB_POLICY_SLUG', 'privacy-policy' );
define( 'RASB_INTERNS_URL', 'https://www.internships-thailand.com/apply-now/' ); // Old menu: About › We Hire › For Scooter Interns.

/** Page template of the bike category pages. */
define( 'RASB_CATEGORY_TEMPLATE', 'templates/template-category.php' );

/** Page template of the "Work with us" page, and that page's slug (kept). */
define( 'RASB_JOBS_TEMPLATE', 'templates/template-jobs.php' );
define( 'RASB_JOBS_SLUG', 'for-freelancers' ); // RASB: /for-freelancers/ (decided in step 5).

/** Templates of the Services page and the Second-hand page. */
define( 'RASB_SERVICES_TEMPLATE', 'templates/template-services.php' );
define( 'RASB_SECOND_HAND_TEMPLATE', 'templates/template-second-hand.php' );

require RASB_DIR . '/inc/gettext-guard.php'; // First: translations with broken placeholders never reach sprintf().
require RASB_DIR . '/inc/setup.php';
require RASB_DIR . '/inc/assets.php';
require RASB_DIR . '/inc/contact-settings.php';
require RASB_DIR . '/inc/helpers.php';
require RASB_DIR . '/inc/bikes.php';
require RASB_DIR . '/inc/content-cleaner.php';
require RASB_DIR . '/inc/keyword-alt.php'; // 0.9.31: main photo alt = Media Library alt only when it holds the focus keyword.
require RASB_DIR . '/inc/comparison.php'; // 0.8.5: comparison table (Why choose us / top motorcycle), staging only until client OKs.
require RASB_DIR . '/inc/hidden-claims.php'; // 0.9.22: hidden claims (approved exception, client 27 Nov 2026).
require RASB_DIR . '/inc/layouts.php'; // 0.8.0: old text layouts (cards, intro blocks, rental options), every word kept.
require RASB_DIR . '/inc/faq.php';
require RASB_DIR . '/inc/faq-board.php'; // FAQ page list: MRB + old RASB questions (client, 8 Dec 2026).
require RASB_DIR . '/inc/blog.php';
require RASB_DIR . '/inc/about.php';
require RASB_DIR . '/inc/services.php';
require RASB_DIR . '/inc/second-hand.php';
require RASB_DIR . '/inc/internal-links.php';
require RASB_DIR . '/inc/languages.php';
require RASB_DIR . '/inc/acf-fields.php';
require RASB_DIR . '/inc/contact-form.php';
require RASB_DIR . '/inc/jobs.php';
require RASB_DIR . '/inc/cf7.php'; // Contact Form 7 + reCAPTCHA only on pages with a CF7 form.
require RASB_DIR . '/inc/shop-photos.php';
require RASB_DIR . '/inc/speed.php'; // Speed clean-up: unused plugin files not loaded (Customizer switch).
require RASB_DIR . '/inc/lessons.php'; // Riding lesson prices (Customizer "Riding lessons").
require RASB_DIR . '/inc/rank-math.php';
require RASB_DIR . '/inc/old-text.php'; // Homepage: every word of the old homepage text.
require RASB_DIR . '/inc/home-sections.php'; // Homepage: Media Library photos by upload path, homepage map.
require RASB_DIR . '/inc/elementor-extras.php'; // Step 5: old Elementor text and photos missing from the page text (sliders, carousels), shown under the old text.
require RASB_DIR . '/inc/social-chat.php'; // Social Chat plugin (floating WhatsApp "Contact Us" button) in Thai on Thai pages.
require RASB_DIR . '/inc/svg.php';
require RASB_DIR . '/inc/board-bikes.php';
require RASB_DIR . '/inc/board-bikes-brand.php'; // Bike brand for the brand pages.
require RASB_DIR . '/inc/lonely-headings.php'; // Step 5: no old heading alone.
require RASB_DIR . '/inc/special-pages.php'; // Language copies + party pages (client, 11 Dec 2026).
require RASB_DIR . '/inc/home-ru.php'; // /home-ru/: homepage layout with its Russian text.
require RASB_DIR . '/inc/lcp.php'; // Speed round 2: the first photo loads first (bike pages, Our Scooters).
require RASB_DIR . '/inc/staging-badge.php'; // Admin bar badge says "Staging" on staging (client, 11 Dec 2026).
require RASB_DIR . '/inc/rtl.php'; // Arabic pages right to left (languages step 9, client 15 Dec 2026).
require RASB_DIR . '/inc/trp-bike-names.php'; // Step 11: bike names never machine-translated (client, 16 Dec 2026).
require RASB_DIR . '/inc/trp-arabic-fixes.php'; // Step 11: Arabic word fixes (client, 16 Dec 2026).
require RASB_DIR . '/inc/trp-word-fixes.php'; // Step 11: word fixes in the 6 other languages (client, 16 Dec 2026).
require RASB_DIR . '/inc/trp-reviews-count.php'; // "%s Google reviews" in 7 languages, number as a free slot (client, 21 Dec 2026).
require RASB_DIR . '/inc/trp-seo-revert.php'; // Titles / descriptions back to live (rule 3, client 16 Dec 2026).
require RASB_DIR . '/inc/hreflang.php'; // One clean set of hreflang lines (languages step 10, client 15 Dec 2026).
require RASB_DIR . '/inc/rasb-design.php'; // RASB design: board links, logo, menu, EN | TH, design styles and scripts. // SVG uploads for admins (logos), cleaned on upload.

if ( is_admin() ) {
	// RASB 0.2.0: only the read-only Checkpoint 1 tools. The MCRB tools that
	// change content come back one by one in their step, adapted to RASB,
	// with Preview → Apply → Undo (rule 5).
	require RASB_DIR . '/inc/elementor-check.php';
	require RASB_DIR . '/inc/woo-urls.php';
	require RASB_DIR . '/inc/plugins-list.php';
	require RASB_DIR . '/inc/board-word-check.php';
	require RASB_DIR . '/inc/thai-glossary.php'; // Checkpoint 3 part 2 (Thai check): Thai glossary, Thai fixes, Thai leftovers (Apply → Undo, backup first).
	require RASB_DIR . '/inc/pages-audit.php'; // Step 6: pages audit + tracking check (read-only).
	require RASB_DIR . '/inc/tracking-check.php';
	require RASB_DIR . '/inc/url-check.php'; // Step 6: URL check, live vs staging (read-only).
	require RASB_DIR . '/inc/find-text.php'; // Step 6: Find text (read-only).
	require RASB_DIR . '/inc/trp-tables.php'; // Languages version A: TranslatePress table row counts (read-only, client 15 Dec 2026).
	require RASB_DIR . '/inc/admin-tools.php';
}
