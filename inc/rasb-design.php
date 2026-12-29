<?php
/**
 * The RASB design (the project rules 2): the approved boards made by developer, finalized
 * with client on 8 Dec 2026. The markup of the header, footer and homepage is
 * generated from the boards by tools/board-to-theme.py (template-parts/
 * rasb-header.php, rasb-footer.php, home-board.php); this file gives them
 * their links, logo, menu and language switch, and loads the design styles
 * (assets/css/rasb-design.css + rasb-site.css) and scripts (assets/js/rasb-home.js).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL of a page the boards link to.
 *
 * @param string $key home|th|fleet|lessons|about|faq|jobs|blog|policy|contact.
 * @return string
 */
function rasb_board_url( $key ) {
	switch ( $key ) {
		case 'th':
			return home_url( '/th/' );
		case 'fleet':
			$url = rasb_page_url( RASB_FLEET_SLUG );
			break;
		case 'lessons':
			$url = rasb_page_url( RASB_LESSON_SLUG );
			break;
		case 'about':
			$url = rasb_page_url( RASB_ABOUT_SLUG );
			break;
		case 'faq':
			$url = rasb_page_url( RASB_FAQ_SLUG );
			break;
		case 'jobs':
			// Footer "We hire" (developer, 17 Dec 2026): For Freelancers, not About.
			$url = rasb_page_url( RASB_JOBS_SLUG );
			break;
		case 'blog':
			$url = rasb_page_url( RASB_BLOG_SLUG );
			break;
		case 'policy':
			$url = rasb_page_url( RASB_POLICY_SLUG );
			break;
		case 'contact':
			$url = rasb_contact_page_url();
			break;
		default:
			$url = '';
	}
	return '' !== $url ? $url : home_url( '/' );
}

/**
 * The logo of the boards: the Customizer logo (Site Identity, or the footer
 * logo field for the white version), else the site name in the heading font.
 *
 * @param string $where header|footer.
 */
function rasb_board_logo( $where = 'header' ) {
	$id    = 'footer' === $where ? (int) get_theme_mod( 'rasb_footer_logo', 0 ) : (int) get_theme_mod( 'custom_logo', 0 );
	$url   = $id ? (string) wp_get_attachment_url( $id ) : '';
	$style = 'footer' === $where ? 'width:250px;height:auto' : 'height:46px;width:auto';
	$label = 'Rent A Scooter Bangkok';
	$img   = '' !== $url
		? '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $label ) . '" style="' . esc_attr( $style ) . '" data-no-translation>'
		: '<span class="h rasb-logo-text" data-no-translation>' . esc_html( $label ) . '</span>';
	if ( 'footer' === $where ) {
		echo $img; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
		return;
	}
	echo '<a href="' . esc_url( home_url( '/' ) ) . '" style="flex:none" rel="home" aria-label="' . esc_attr( $label ) . '">' . $img . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
}

/**
 * The old menu (header, or the footer "Navigation" column): the menu set in
 * Appearance → Menus (location "Main menu") when there is one, else the old
 * menu items (rasb_menu_fallback_items(), the project rules 3).
 *
 * @param string $where header|footer.
 */
function rasb_board_menu( $where = 'header' ) {
	$here  = untrailingslashit( (string) strtok( home_url( add_query_arg( array() ) ), '?' ) );
	$items = rasb_menu_fallback_items();
	foreach ( $items as $item ) {
		if ( '' === $item[0] ) {
			continue;
		}
		$current = untrailingslashit( $item[0] ) === $here ? ' aria-current="page"' : '';
		$subs    = 'header' === $where && ! empty( $item[2] ) ? $item[2] : array();
		if ( $subs ) {
			// data-no-dynamic-translation: rasb-home.js adds the arrow after the page loads; without it TranslatePress empties "About" for 1 to 2 seconds. The page itself is still translated.
			echo '<span class="nav__dd" data-no-dynamic-translation><a href="' . esc_url( $item[0] ) . '"' . $current . '>' . esc_html( $item[1] ) . ' ▾</a><span class="nav__sub">'; // phpcs:ignore WordPress.Security.EscapeOutput
			foreach ( $subs as $sub ) {
				if ( '' !== $sub[0] ) {
					echo '<a href="' . esc_url( $sub[0] ) . '">' . esc_html( $sub[1] ) . '</a>';
				}
			}
			echo '</span></span>';
			continue;
		}
		echo '<a href="' . esc_url( $item[0] ) . '"' . $current . '>' . esc_html( $item[1] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * The 8 languages of the switcher, in TranslatePress's order (step 12, client
 * 15 Dec 2026): code, name in its own language, URL of this page in that
 * language, current or not. On pages whose /fr/ and /ja/ address goes to the
 * English page (Polylang, same as live), FR and JA link to the French and
 * Japanese homepage instead.
 *
 * @return array<int,array{code:string,name:string,url:string,current:bool}>
 */
function rasb_board_languages() {
	static $list = null;
	if ( null !== $list ) {
		return $list;
	}
	$list  = array();
	$names = array(
		'en' => 'English',
		'th' => 'ไทย',
		'fr' => 'Français',
		'de' => 'Deutsch',
		'ar' => 'العربية',
		'it' => 'Italiano',
		'es' => 'Español',
		'ja' => '日本語',
	);
	if ( ! function_exists( 'trp_custom_language_switcher' ) ) {
		return $list;
	}
	global $TRP_LANGUAGE; // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- TranslatePress global.
	$fr_ja = function_exists( 'rasb_hreflang_fr_ja_ok' ) ? rasb_hreflang_fr_ja_ok() : true;
	foreach ( (array) trp_custom_language_switcher() as $code => $language ) {
		$full  = (string) ( $language['language_code'] ?? $code );
		$short = strtolower( substr( $full, 0, 2 ) );
		if ( ! isset( $names[ $short ] ) ) {
			continue;
		}
		$url = strtok( (string) ( $language['current_page_url'] ?? '' ), '?#' );
		if ( ! $fr_ja && in_array( $short, array( 'fr', 'ja' ), true ) ) {
			$url = home_url( '/' . $short . '/' );
		}
		$list[] = array(
			'code'    => $short,
			'name'    => $names[ $short ],
			'url'     => (string) $url,
			'current' => $full === (string) $TRP_LANGUAGE, // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		);
	}
	return $list;
}

/**
 * Language switcher of the design header (step 12): in the top bar a small
 * "EN ▾" menu with the 8 languages (code + name); in the phone menu the 8
 * codes as buttons. Never translated (data-no-translation). Falls back to
 * EN | TH without TranslatePress.
 *
 * @param string $where 'top' (top bar) or 'menu' (phone menu).
 */
function rasb_board_lang( $where = 'menu' ) {
	$languages = rasb_board_languages();
	if ( count( $languages ) < 2 ) {
		printf( '<span aria-label="Language" data-no-translation><a href="%1$s" style="font-weight:700">EN</a> | <a href="%2$s" style="color:#A9B4BF">TH</a></span>', esc_url( home_url( '/' ) ), esc_url( home_url( '/th/' ) ) );
		return;
	}
	$current = 'en';
	foreach ( $languages as $l ) {
		if ( $l['current'] ) {
			$current = $l['code'];
		}
	}
	if ( 'top' === $where ) {
		echo '<details class="lang-dd" data-no-translation><summary aria-label="Language: ' . esc_attr( strtoupper( $current ) ) . '">' . esc_html( strtoupper( $current ) ) . '</summary><div class="lang-dd__list" role="list">';
		foreach ( $languages as $l ) {
			printf(
				'<a role="listitem" href="%1$s" hreflang="%2$s" lang="%2$s"%3$s><span>%4$s</span><b>%5$s</b></a>',
				esc_url( $l['url'] ),
				esc_attr( $l['code'] ),
				$l['current'] ? ' aria-current="true"' : '',
				esc_html( $l['name'] ),
				esc_html( strtoupper( $l['code'] ) )
			);
		}
		echo '</div></details>';
		return;
	}
	echo '<span aria-label="Language" data-no-translation>';
	foreach ( $languages as $l ) { // No " | " between them: each one took a place in the row (3 per line instead of 4, 0.15.54).
		printf(
			'<a href="%1$s" hreflang="%2$s" lang="%2$s" title="%3$s" style="%4$s"%5$s>%6$s</a>',
			esc_url( $l['url'] ),
			esc_attr( $l['code'] ),
			esc_attr( $l['name'] ),
			$l['current'] ? 'font-weight:700' : 'color:#A9B4BF',
			$l['current'] ? ' aria-current="true"' : '',
			esc_html( strtoupper( $l['code'] ) )
		);
	}
	echo '</span>';
}

add_action( 'wp_enqueue_scripts', 'rasb_design_assets', 20 );
/**
 * The design styles and scripts. On the homepage the board styles alone
 * (MCRB's main.css is not loaded there: the page is the board); elsewhere
 * after main.css, for the header and footer.
 */
function rasb_design_assets() {
	$home_ru = function_exists( 'rasb_special_page_group' ) && 'home-ru' === rasb_special_page_group();
	if ( is_front_page() || $home_ru || '' !== rasb_board_page_key() ) {
		wp_dequeue_style( 'rasb-main' );
	}
	$names = array( 'rasb-design', 'rasb-site' );
	if ( in_array( rasb_board_page_key(), array( 'jobs', 'blog', 'bike' ), true ) ) {
		array_splice( $names, 1, 0, 'rasb-pages' );
	}
	if ( '' !== rasb_board_page_key() ) {
		// WooCommerce's shop styles are not used by the board pages (no cart, Option A).
		foreach ( array( 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'wc-blocks-style' ) as $wc ) {
			wp_dequeue_style( $wc );
		}
	}
	foreach ( $names as $name ) {
		$file = 'assets/css/' . $name . '.css';
		wp_enqueue_style( $name, rasb_asset_url( $file ), array(), rasb_asset_version( $file ) );
	}
	wp_enqueue_script(
		'rasb-home',
		rasb_asset_url( 'assets/js/rasb-home.js' ),
		array(),
		rasb_asset_version( 'assets/js/rasb-home.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'rasb-home',
		'RASB_HOME',
		array(
			'home'    => home_url( '/' ),
			'uploads' => content_url( '/uploads/' ),
			'wa'      => rasb_whatsapp_number(),
		)
	);
}

/**
 * Inner page drawn from a board (template-parts/board-<key>.php), or ''.
 * About, Lessons, FAQ, Policy, Contact and Our Scooters (the project rules 2), and
 * For Freelancers (no board: the boards' page style + the old form).
 * Same page, same URL, same title and SEO meta: only the template changes.
 *
 * @return string about|lessons|faq|policy|contact|fleet|jobs|blog|bike or ''.
 */
function rasb_board_page_key() {
	if ( is_singular( 'product' ) ) {
		return 'bike'; // WooCommerce Option A: the theme's bike page on /product/<bike>/.
	}
	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		return 'brand'; // WooCommerce Option A: the theme's brand page on /product-category/<brand>/ (step 4).
	}
	if ( ! is_page() ) {
		return '';
	}
	$slug = (string) get_post_field( 'post_name', get_queried_object_id() );
	$map  = array(
		RASB_ABOUT_SLUG   => 'about',
		RASB_LESSON_SLUG  => 'lessons',
		RASB_FAQ_SLUG     => 'faq',
		RASB_POLICY_SLUG  => 'policy',
		RASB_CONTACT_SLUG => 'contact',
		RASB_FLEET_SLUG   => 'fleet',
		RASB_JOBS_SLUG    => 'jobs',
		RASB_BLOG_SLUG    => 'blog',
	);
	$key  = $map[ $slug ] ?? '';
	return ( '' !== $key && locate_template( 'template-parts/board-' . $key . '.php' ) ) ? $key : '';
}

add_filter( 'template_include', 'rasb_board_template', 99 );
/**
 * Board pages use board-page.php (header + board body + footer).
 *
 * @param string $template Template path.
 * @return string
 */
function rasb_board_template( $template ) {
	if ( '' !== rasb_board_page_key() ) {
		$board = locate_template( 'board-page.php' );
		if ( $board ) {
			return $board;
		}
	}
	return $template;
}

/**
 * Hidden fields of the board contact form (same handler as MCRB's form:
 * admin-post.php?action=rasb_contact, honeypot, 3-second minimum) and the
 * sent / error notice.
 */
function rasb_board_form_fields() {
	$status = isset( $_GET['rasb_contact'] ) ? sanitize_key( wp_unslash( $_GET['rasb_contact'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( 'sent' === $status ) {
		$track = rasb_contact_track_data();
		printf(
			'<p class="board-notice board-notice--ok" id="rasb-contact-success" role="status" data-rasb-event="generate_lead_contact_form" data-rasb-interest="%1$s" data-rasb-bike="%2$s">%3$s</p>',
			esc_attr( $track['interest'] ),
			esc_attr( $track['bike'] ),
			esc_html__( 'Thank you! Your request has been sent. We usually answer within a few hours.', 'rasb' )
		);
	} elseif ( 'error' === $status ) {
		printf( '<p class="board-notice board-notice--error" role="alert">%s</p>', esc_html__( 'Sorry, the request could not be sent. Please check the fields or contact us on WhatsApp.', 'rasb' ) );
	}
	?>
	<input type="hidden" name="action" value="rasb_contact">
	<input type="hidden" name="rasb_ts" value="<?php echo esc_attr( time() ); ?>">
	<input type="hidden" name="rasb_back" value="<?php echo esc_url( get_permalink() ?: home_url( '/' ) ); ?>">
	<input type="hidden" name="rasb_interests[]" value="rent">
	<div class="field--hp" aria-hidden="true"><label for="rasb-website"><?php esc_html_e( 'Leave this empty', 'rasb' ); ?></label><input type="text" id="rasb-website" name="rasb_website" tabindex="-1" autocomplete="off"></div>
	<?php
}
