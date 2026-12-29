<?php
/**
 * Rank Math content analysis in the page editor: Rank Math scores the raw
 * editor text, which still starts with old lines the theme hides ("#1
 * motorbike rental…", "From 200THB…", "BOOK NOW"). On the edit screen of a
 * saved page or post, Rank Math is given the text visitors see instead
 * (wp.hooks filter "rank_math_content"): the H1, the intro / hero lead,
 * the cleaned text (rasb_clean_content()) and, on bike pages, a line with
 * the prices and specs (category pages: the bikes and their day prices).
 *
 * 0.9.28 (RASB): also the Elementor-only texts and gallery, the page-bound
 * rules (hidden claims not counted, KSR hours, lesson prices), the FAQ
 * page's MRB answers, and the notice (no prices) on "not available" bike
 * pages: the same text as the site.
 *
 * 0.9.29: + the main column's links (breadcrumb, notice link, category,
 * similar bikes, bike cards) and photos (bike gallery or the greyed retired
 * photo, category bike photos, hero / featured or a post's first photo),
 * with the alt text visitors get. Header, footer and sidebar are not added.
 *
 * Only the analysis in the editor changes; nothing is saved. The text is
 * the saved version: after editing, Update and reload to score the change.
 * The homepage is left alone (its text is not shown; it is built from the
 * homepage fields).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Version of the inline analysis script. */
define( 'RASB_VERSION_ANALYSIS', '1' );

add_action( 'admin_enqueue_scripts', 'rasb_rank_math_analysis_script' );
/**
 * Adds the filter script on the edit screen of a saved page or post.
 *
 * @param string $hook Admin page.
 */
function rasb_rank_math_analysis_script( $hook ) {
	if ( 'post.php' !== $hook || ! defined( 'RANK_MATH_VERSION' ) ) {
		return;
	}
	$post = get_post();
	if ( ! $post || ! in_array( $post->post_type, array( 'page', 'post' ), true ) || (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
		return;
	}
	$content = rasb_analysis_html( $post );
	if ( '' === trim( wp_strip_all_tags( $content ) ) ) {
		return;
	}
	wp_register_script( 'rasb-rank-math', false, array( 'wp-hooks' ), RASB_VERSION_ANALYSIS, true );
	wp_enqueue_script( 'rasb-rank-math' );
	wp_add_inline_script( 'rasb-rank-math', 'window.rasbRankMath = ' . wp_json_encode( array( 'content' => $content ) ) . ';', 'before' );
	wp_add_inline_script(
		'rasb-rank-math',
		"(function () {
	var data = window.rasbRankMath;
	if (!data || !window.wp || !wp.hooks) { return; }
	// Rank Math analyses the text visitors see (theme-cleaned), not the raw editor text.
	wp.hooks.addFilter('rank_math_content', 'rasb', function () { return data.content; });
	var refresh = function () {
		if (window.rankMathEditor && typeof window.rankMathEditor.refresh === 'function') {
			window.rankMathEditor.refresh('content');
		}
	};
	window.addEventListener('load', function () { setTimeout(refresh, 1500); });
})();"
	);
}

/**
 * The page as visitors see it, for the analysis: H1, intro, cleaned text,
 * prices / specs (bike pages) or bikes (category pages).
 *
 * @param WP_Post $post Page or post.
 * @return string HTML.
 */
function rasb_analysis_html( $post ) {
	$template  = get_page_template_slug( $post );
	$show_text = true;
	$extra     = array();
	// 0.9.29: the main column's links and photos as visitors see them
	// (breadcrumb, notice / category / related-bike links, gallery, hero
	// photo): [label, url] and [attachment ID or URL, alt]. Analysis only.
	$links  = array( array( __( 'Home', 'rasb' ), home_url( '/' ) ) );
	$images = array();

	// Cleaned text, as on the site (the site filter is off in the admin).
	// 0.9.28: the same steps as the site's content filters
	// (rasb_filter_content() + rasb_extras_content()): the page slug for the
	// page-bound rules (hidden claims, KSR hours, lesson prices), the glued
	// Elementor widgets apart, then the Elementor-only texts and gallery.
	if ( function_exists( 'rasb_price_page' ) ) {
		rasb_price_page( $post );
	}
	$html = apply_filters( 'the_content', (string) $post->post_content );
	if ( function_exists( 'rasb_extras_prep' ) ) {
		$html = rasb_extras_prep( $html, $post->ID, true );
	}
	$result = rasb_clean_content( $html, rasb_content_clean_args( $post ) );
	if ( function_exists( 'rasb_extras' ) && function_exists( 'rasb_extras_place' ) ) {
		$extras = rasb_extras( $post );
		if ( '' !== $extras['html'] ) {
			$result['html'] = rasb_extras_place( $result['html'], $extras );
		}
	}

	if ( 'page' === $post->post_type && rasb_is_bike_page( $post ) ) {
		$bike      = rasb_get_bike( $post );
		$title     = $bike['name'];
		$lead      = rasb_bike_intro( $bike );
		$show_text = ! $bike['hide_text'];
		$prices    = array();
		foreach ( array(
			'price_day'   => __( 'per day', 'rasb' ),
			'price_week'  => __( 'per week', 'rasb' ),
			'price_month' => __( 'per month', 'rasb' ),
		) as $key => $label ) {
			if ( $bike[ $key ] > 0 ) {
				$prices[] = rasb_price( $bike[ $key ] ) . ' ' . $label;
			}
		}
		$off = function_exists( 'rasb_unavailable_page' ) ? rasb_unavailable_page( $post ) : null;
		// Breadcrumb, notice link, similar bikes and the gallery (templates/template-bike.php).
		$group   = $off ? $off['class'] : $bike['class'];
		$links[] = array( __( 'Our Motorcycles', 'rasb' ), rasb_category_page_url( 'all' ) );
		$links[] = array( rasb_bike_classes()[ $group ] ?? '', rasb_category_page_url( $group ) );
		if ( $off ) {
			$links[] = array( $off['link_label'], rasb_unavailable_link( $off ) );
		} else {
			$n = 0;
			foreach ( rasb_get_bikes() as $item ) {
				if ( $item['class'] === $bike['class'] && $item['id'] !== $bike['id'] && $n++ < 4 ) {
					$links[] = array( $item['name'], $item['url'] );
				}
			}
		}
		$photos = rasb_bike_gallery( $bike, $result['images'] );
		if ( $off && function_exists( 'rasb_off_page_photos' ) ) {
			$photos = rasb_off_page_photos( $post, $bike, $photos );
		}
		if ( function_exists( 'rasb_keyword_first_photo' ) ) {
			$photos = rasb_keyword_first_photo( $photos, $post->ID ); // 0.9.31: same main photo alt as the page.
		}
		foreach ( $photos as $photo ) {
			$images[] = array( $photo['id'] ? $photo['id'] : $photo['src'], $photo['alt'] );
		}
		if ( $off ) {
			// 0.9.28: a "not available" page shows its notice, no prices.
			$extra[] = __( 'Not available right now.', 'rasb' ) . ' ' . $off['link_label'] . '.';
		} else {
			$line = $bike['name'] . ' ' . __( 'rental in Bangkok', 'rasb' ) . ( $prices ? ': ' . implode( ', ', $prices ) . '.' : '.' );
			if ( $bike['deposit'] > 0 ) {
				/* translators: %s: deposit. */
				$line .= ' ' . sprintf( __( 'Deposit %s.', 'rasb' ), rasb_price( $bike['deposit'] ) );
			}
			$extra[] = $line;
		}
		$specs   = array();
		foreach ( rasb_bike_specs( $bike, $result['specs'] ) as $spec ) {
			$specs[] = $spec[0] . ': ' . $spec[1];
		}
		if ( $specs ) {
			/* translators: %s: bike name. */
			$extra[] = sprintf( __( '%s specs', 'rasb' ), $bike['name'] ) . ': ' . implode( '; ', $specs ) . '.';
		}
	} elseif ( RASB_CATEGORY_TEMPLATE === $template ) {
		$class  = rasb_category_class( $post->ID );
		$texts  = rasb_category_page_texts( $post->ID, $class );
		$header = rasb_page_header(
			$post->ID,
			array(
				'title' => $texts['title'],
				'lead'  => $texts['lead'],
			)
		);
		$title  = $header['title'];
		$lead   = $header['lead'];
		$bikes  = 'all' === $class ? rasb_get_bikes() : ( rasb_get_bikes_by_class()[ $class ] ?? array() );
		$names  = array();
		$links[] = array( __( 'Our Motorcycles', 'rasb' ), rasb_category_page_url( 'all' ) );
		foreach ( $bikes as $bike ) {
			$names[] = $bike['name'] . ( $bike['price_day'] > 0 ? ' ' . rasb_price( $bike['price_day'] ) . ' ' . __( 'per day', 'rasb' ) : '' );
			$links[] = array( $bike['name'], $bike['url'] ); // The bike cards.
			if ( ! empty( $bike['photo_id'] ) ) {
				$images[] = array( (int) $bike['photo_id'], $bike['name'] );
			}
		}
		if ( $names ) {
			$extra[] = implode( ', ', $names ) . '.';
		}
	} elseif ( RASB_CONTACT_TEMPLATE === $template ) {
		list( $title, $lead ) = rasb_contact_header( $post->ID );
	} elseif ( in_array( $template, array( RASB_SERVICES_TEMPLATE, RASB_SECOND_HAND_TEMPLATE, RASB_JOBS_TEMPLATE ), true ) ) {
		$header    = rasb_page_header( $post->ID, rasb_template_header_defaults( $template ) );
		$title     = $header['title'];
		$lead      = $header['lead'];
		$show_text = RASB_JOBS_TEMPLATE !== $template; // Work with us: roles and form, no old text.
		if ( RASB_SERVICES_TEMPLATE === $template ) {
			foreach ( rasb_home_services_list() as $service ) {
				$extra[] = $service['title'] . ( '' !== $service['text'] ? ': ' . $service['text'] : '' );
			}
		}
	} else {
		// Standard pages and posts: the lead is the first paragraph of the text
		// (already in it) unless the "Hero text" field is filled.
		$header = rasb_page_header( $post->ID );
		$title  = $header['title'];
		if ( '' === trim( (string) rasb_field( 'rasb_page_title', $post->ID ) ) && isset( rasb_display_titles()[ $post->post_name ] ) ) {
			$title = rasb_display_titles()[ $post->post_name ]; // "Why choose us?", as on the site.
		}
		$lead   = $header['lead'];
		// 0.9.29: breadcrumb (parents; the blog page for posts) and the hero /
		// card photo (featured image, else the first photo of a post's text).
		if ( 'post' === $post->post_type && function_exists( 'rasb_blog_page_id' ) && rasb_blog_page_id() ) {
			$links[] = array( get_the_title( rasb_blog_page_id() ), get_permalink( rasb_blog_page_id() ) );
		}
		if ( function_exists( 'rasb_page_crumbs' ) ) {
			foreach ( rasb_page_crumbs( $post->ID ) as $crumb ) {
				if ( '' !== $crumb[1] ) {
					$links[] = array( $crumb[0], $crumb[1] );
				}
			}
		}
		$thumb = (int) get_post_thumbnail_id( $post );
		if ( $thumb ) {
			$images[] = array( $thumb, (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) );
		} elseif ( 'post' === $post->post_type && function_exists( 'rasb_post_content_image' ) && false === stripos( (string) $result['html'], '<img' ) ) {
			// 0.9.31: only when the text has no photo (else that photo is
			// already in the feed, with the alt the page shows).
			$first = rasb_post_content_image( $post );
			if ( $first['id'] || '' !== $first['url'] ) {
				$images[] = array( $first['id'] ? $first['id'] : $first['url'], $first['id'] ? (string) get_post_meta( $first['id'], '_wp_attachment_image_alt', true ) : '' );
			}
		}
		// 0.9.28: FAQ page: MRB's current answers (shown first in each answer).
		if ( defined( 'RASB_FAQ_TEMPLATE' ) && RASB_FAQ_TEMPLATE === $template && function_exists( 'rasb_faq_new_answers_saved' ) ) {
			foreach ( rasb_faq_new_answers_saved( $post->ID ) as $answer ) {
				if ( '' !== trim( (string) $answer ) ) {
					$extra[] = function_exists( 'rasb_faq_hours_fix' ) ? rasb_faq_hours_fix( (string) $answer ) : (string) $answer;
				}
			}
		}
	}

	$out = '<h1>' . esc_html( wp_strip_all_tags( (string) $title ) ) . '</h1>';
	if ( '' !== trim( (string) $lead ) ) {
		$out .= '<p>' . esc_html( $lead ) . '</p>';
	}
	foreach ( $extra as $line ) {
		$out .= '<p>' . esc_html( $line ) . '</p>';
	}
	if ( $show_text ) {
		$out .= $result['html'];
	}
	// 0.9.29: links and photos of the main column (same site, real alt text).
	$a = array();
	foreach ( $links as $link ) {
		if ( '' !== (string) $link[1] && '' !== trim( (string) $link[0] ) ) {
			$a[ $link[1] ] = '<a href="' . esc_url( $link[1] ) . '">' . esc_html( wp_strip_all_tags( (string) $link[0] ) ) . '</a>';
		}
	}
	if ( $a ) {
		$out .= '<p>' . implode( ' · ', $a ) . '</p>';
	}
	foreach ( $images as $img ) {
		$src = ( is_numeric( $img[0] ) && (int) $img[0] > 0 ) ? (string) wp_get_attachment_image_url( (int) $img[0], 'large' ) : (string) $img[0];
		if ( '' !== $src ) {
			$out .= '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( (string) $img[1] ) . '">';
		}
	}
	return $out;
}
