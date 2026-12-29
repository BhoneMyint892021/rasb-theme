<?php
/**
 * Tools > "RASB tools" (0.1.0, setup): the read-only reports of Checkpoint 1.
 *
 * 1. Elementor leftovers check (inc/elementor-check.php).
 * 2. WooCommerce URL list (inc/woo-urls.php).
 * 3. Plugins list for client (inc/plugins-list.php).
 *
 * Nothing on this page changes content. The tools that change content come
 * later, each with Preview → Apply → Undo (rule 5).
 *
 * Admins only, nonce-protected, loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_management_page(
			__( 'RASB tools', 'rasb' ),
			__( 'RASB tools', 'rasb' ),
			'manage_options',
			'rasb-tools',
			'rasb_tools_page'
		);
	}
);

/**
 * The page.
 */
function rasb_tools_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'rasb' ) );
	}
	$elementor = null;
	if ( isset( $_POST['rasb_elementor_run'] ) ) {
		check_admin_referer( 'rasb_elementor_check', 'rasb_elementor_nonce' );
		$elementor = rasb_elementor_check();
	}
	// Thai check (Checkpoint 3 part 2, 11 Dec 2026): Thai glossary Apply / Undo, Thai fixes.
	$glossary = null;
	if ( isset( $_POST['rasb_glossary_run'] ) ) {
		check_admin_referer( 'rasb_thai_glossary', 'rasb_glossary_nonce' );
		$glossary = rasb_apply_thai_glossary();
	} elseif ( isset( $_POST['rasb_glossary_undo'] ) ) {
		check_admin_referer( 'rasb_thai_glossary', 'rasb_glossary_nonce' );
		$glossary = rasb_undo_thai_glossary();
	}
	$thai_fix_lines = rasb_thai_fix_handle();
	$bike_names_lines = function_exists( 'rasb_bike_names_handle' ) ? rasb_bike_names_handle() : array();
	$ar_fix_lines     = function_exists( 'rasb_ar_fix_handle' ) ? rasb_ar_fix_handle() : array();
	$word_fix_lines   = function_exists( 'rasb_word_fix_handle' ) ? rasb_word_fix_handle() : array();
	$reviews_tr_lines = function_exists( 'rasb_reviews_count_handle' ) ? rasb_reviews_count_handle() : array();
	$seo_revert_lines = function_exists( 'rasb_seo_revert_handle' ) ? rasb_seo_revert_handle() : array();
	// Step 6 (the client's OK, 11 Dec 2026): pages audit (with the tracking check), read-only.
	$audit = null;
	if ( isset( $_POST['rasb_audit_run'] ) ) {
		check_admin_referer( 'rasb_pages_audit', 'rasb_audit_nonce' );
		$audit = rasb_pages_audit();
	}
	$theme = wp_get_theme();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'RASB tools', 'rasb' ); ?></h1>
		<p>
			<?php
			printf(
				/* translators: 1: theme version, 2: site address. */
				esc_html__( 'Theme version %1$s · %2$s · Reports; the Thai glossary and Thai fixes write TranslatePress rows (backup + Undo).', 'rasb' ),
				esc_html( $theme->get( 'Version' ) ),
				esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) )
			);
			?>
		</p>
		<?php
		rasb_elementor_check_section( $elementor );
		rasb_woo_urls_section();
		rasb_plugins_list_section();
		rasb_board_word_check_section();
		rasb_thai_glossary_section( $glossary );
		rasb_thai_fix_section( $thai_fix_lines );
		if ( function_exists( 'rasb_bike_names_section' ) ) {
			rasb_bike_names_section( $bike_names_lines );
		}
		if ( function_exists( 'rasb_ar_fix_section' ) ) {
			rasb_ar_fix_section( $ar_fix_lines );
		}
		if ( function_exists( 'rasb_word_fix_section' ) ) {
			rasb_word_fix_section( $word_fix_lines );
		}
		if ( function_exists( 'rasb_reviews_count_section' ) ) {
			rasb_reviews_count_section( $reviews_tr_lines );
		}
		if ( function_exists( 'rasb_seo_revert_section' ) ) {
			rasb_seo_revert_section( $seo_revert_lines );
		}
		rasb_thai_leftovers_section();
		// Step 6: read-only checks.
		rasb_pages_audit_section( $audit );
		rasb_url_check_section();
		rasb_find_text_section();
		rasb_trp_tables_section();
		?>
	</div>
	<?php
}
