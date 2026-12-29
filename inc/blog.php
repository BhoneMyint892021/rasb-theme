<?php
/**
 * Blog helpers (design blog-page): post cards, clean excerpts, reading
 * time, numbered pagination, and the number of posts per page.
 *
 * - Blog page (home.php): the newest post is the big featured card, the
 *   grid shows 6 others per page (the newest is never repeated in it).
 * - Category / archive pages (archive.php): 9 posts per page.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Posts per page of the blog list (0.9.16). */
define( 'RASB_BLOG_PER_PAGE', 12 );

add_action( 'pre_get_posts', 'rasb_blog_query' );

add_filter( 'rank_math/frontend/canonical', 'rasb_blog_fallback_canonical' );
/**
 * Canonical of an old blog page number that now shows page 1 (0.9.16):
 * the blog page.
 *
 * @param string $canonical Canonical URL.
 * @return string
 */
function rasb_blog_fallback_canonical( $canonical ) {
	if ( ! empty( $GLOBALS['rasb_blog_page_fallback'] ) ) {
		$blog = rasb_blog_page_id();
		return $blog ? get_permalink( $blog ) : home_url( '/' );
	}
	return $canonical;
}
/**
 * Posts per page of the blog and archive listings.
 *
 * @param WP_Query $query Query.
 */
function rasb_blog_query( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( $query->is_home() ) {
		// 0.9.18 (developer): 12 posts per page in the 4-column grid; the newest
		// post is the featured card (as in 0.9.15), never repeated in the
		// grid. Settings → Reading is not changed.
		$query->set( 'posts_per_page', RASB_BLOG_PER_PAGE );
		$newest = rasb_newest_post_id();
		if ( $newest ) {
			$query->set( 'post__not_in', array( $newest ) );
		}
		// /blog/page/2/ (an old URL, rule 1) with no posts left: page 1's list
		// there (200, no redirect), canonical to the blog page.
		$paged = max( 1, (int) $query->get( 'paged' ) );
		if ( $paged > 1 ) {
			$count = max( 0, (int) wp_count_posts( 'post' )->publish - ( $newest ? 1 : 0 ) ); // The newest is the featured card.
			if ( ( $paged - 1 ) * RASB_BLOG_PER_PAGE >= $count ) {
				// offset 0, page number kept: WordPress's canonical redirect
				// would send /page/2/ to /blog/ (301) if paged were reset to 1.
				$query->set( 'offset', 0 );
				$GLOBALS['rasb_blog_page_fallback'] = true;
			}
		}
	} elseif ( $query->is_category() || $query->is_tag() || $query->is_date() || $query->is_author() ) {
		$query->set( 'posts_per_page', 9 );
	}
}

/**
 * The blog page: the published page with slug "blogs" (/blogs/), else the
 * Posts page of Settings → Reading. 0 when none. "All posts" and the
 * breadcrumbs link here, never to an old page like /blog-2/.
 *
 * @return int
 */
function rasb_blog_page_id() {
	static $id = null;
	if ( null === $id ) {
		$page = get_page_by_path( RASB_BLOG_SLUG );
		$id   = $page && 'publish' === $page->post_status ? (int) $page->ID : (int) get_option( 'page_for_posts' );
	}
	return $id;
}

/**
 * ID of the newest published post (the featured card), or 0.
 *
 * @return int
 */
function rasb_newest_post_id() {
	static $id = null;
	if ( null === $id ) {
		$posts = get_posts(
			array(
				'numberposts'      => 1,
				'fields'           => 'ids',
				'post_status'      => 'publish',
				'suppress_filters' => false,
			)
		);
		$id    = $posts ? (int) $posts[0] : 0;
	}
	return $id;
}

/**
 * Reading time in minutes (200 words a minute, at least 1).
 *
 * @param int|WP_Post $post Post.
 * @return int
 */
function rasb_read_minutes( $post ) {
	$words = str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', $post ) ) );
	return max( 1, (int) ceil( $words / 200 ) );
}

/**
 * Card excerpt (~20 words): the post's own excerpt, else the first real
 * sentence of its cleaned text (never old lines like "#1 motorbike rental
 * in Bangkok"). Cached per post version.
 *
 * @param int|WP_Post $post  Post.
 * @param int         $words Words.
 * @return string
 */
function rasb_post_excerpt( $post, $words = 20 ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( '' !== trim( $post->post_excerpt ) ) {
		return wp_trim_words( $post->post_excerpt, $words );
	}
	$key  = 'rasb_exc_' . $post->ID . '_' . md5( $post->post_modified );
	$text = get_transient( $key );
	if ( false === $text ) {
		$clean = rasb_clean_content( wpautop( strip_shortcodes( $post->post_content ) ), array( 'titles' => array( get_the_title( $post ) ) ) );
		$text  = $clean['first'] ? $clean['first']['text'] : '';
		set_transient( $key, $text, WEEK_IN_SECONDS );
	}
	return wp_trim_words( $text, $words );
}

/**
 * First category of a post (not "Uncategorized"), or null.
 *
 * @param int|WP_Post $post Post.
 * @return WP_Term|null
 */
function rasb_post_category( $post ) {
	foreach ( get_the_category( is_object( $post ) ? $post->ID : $post ) as $cat ) {
		if ( 'uncategorized' !== $cat->slug ) {
			return $cat;
		}
	}
	return null;
}

/**
 * "8 Aug 2024 · 5 min read".
 *
 * @param int|WP_Post $post Post.
 * @return string
 */
function rasb_post_meta_line( $post ) {
	/* translators: %d: minutes. */
	return get_the_date( 'j M Y', $post ) . ' · ' . sprintf( __( '%d min read', 'rasb' ), rasb_read_minutes( $post ) );
}

/**
 * Prints the photo of a post card: featured image, else a neutral striped
 * placeholder with the logo mark.
 *
 * @param int|WP_Post $post  Post.
 * @param string      $sizes Sizes attribute.
 * @param bool        $eager Load now (featured card).
 */
function rasb_post_image( $post, $sizes, $eager = false ) {
	$id = (int) get_post_thumbnail_id( $post );
	if ( $id ) {
		echo wp_get_attachment_image(
			$id,
			'large',
			false,
			array(
				'alt'     => '',
				'sizes'   => $sizes,
				'loading' => $eager ? 'eager' : 'lazy',
			)
		);
		return;
	}
	// 0.9.15 (developer): no featured image → the first real photo of the post
	// text (display only, nothing saved in the database).
	$first = rasb_post_content_image( $post );
	if ( $first['id'] ) {
		echo wp_get_attachment_image(
			$first['id'],
			'large',
			false,
			array(
				'alt'     => '',
				'sizes'   => $sizes,
				'loading' => $eager ? 'eager' : 'lazy',
			)
		);
		return;
	}
	if ( '' !== $first['url'] ) {
		printf( '<img src="%1$s" alt="" loading="%2$s" decoding="async">', esc_url( $first['url'] ), $eager ? 'eager' : 'lazy' );
		return;
	}
	$logo = rasb_logo_url( 'color' );
	if ( '' === $logo ) {
		echo '<span class="post-ph" aria-hidden="true"></span>';
		return;
	}
	printf(
		'<span class="post-ph" aria-hidden="true"><img src="%s" width="120" height="34" alt=""></span>',
		esc_url( $logo )
	);
}

/**
 * Blog topics (0.9.16, developer): display only, the real categories
 * ("Motobike", "Uncategorized") and every post URL stay as they are. Post
 * slug => topic; a post not in the map has no badge.
 *
 * @return array<string,array{label:string,slugs:string[]}>
 */
function rasb_blog_topics() {
	return array(
		'renting' => array(
			'label' => __( 'Renting a bike', 'rasb' ),
			'slugs' => array( 'payment-methods', 'bike-for-rent-in-bangkok', 'hire-a-bike-in-bangkok', 'bike-rental-bangkok' ),
		),
		'riding'  => array(
			'label' => __( 'Riding & safety', 'rasb' ),
			'slugs' => array( 'riding-a-motorcycle-in-bangkok', 'motorcycle-safety' ),
		),
		'bangkok' => array(
			'label' => __( 'Bangkok by bike', 'rasb' ),
			'slugs' => array( 'bangkok-tour-on-motorbike', 'best-bangkok-motorcycle-rental' ),
		),
	);
}

/**
 * Topic key of a post ('' = none).
 *
 * @param int|WP_Post $post Post.
 * @return string
 */
function rasb_post_topic( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	foreach ( rasb_blog_topics() as $key => $topic ) {
		if ( in_array( $post->post_name, $topic['slugs'], true ) ) {
			return $key;
		}
	}
	return '';
}

/**
 * Topic chips: "All posts" + the topics of the posts listed, filtering the
 * cards on the page (main.js part 14; no new URLs). Shown only with JS:
 * without it every post shows.
 *
 * @param int $current Unused (0.9.16: topics instead of category links).
 */
function rasb_blog_chips( $current = 0 ) {
	global $wp_query;
	$have = array();
	foreach ( (array) ( $wp_query->posts ?? array() ) as $post ) {
		$key = rasb_post_topic( $post );
		if ( '' !== $key ) {
			$have[ $key ] = true;
		}
	}
	if ( ! $have ) {
		return;
	}
	echo '<div class="blog-chips js-only" role="group" aria-label="' . esc_attr__( 'Blog topics', 'rasb' ) . '" data-topic-chips>';
	echo '<button type="button" class="cat-pill is-active" data-topic="" aria-pressed="true">' . esc_html__( 'All posts', 'rasb' ) . '</button>';
	foreach ( rasb_blog_topics() as $key => $topic ) {
		if ( isset( $have[ $key ] ) ) {
			echo '<button type="button" class="cat-pill" data-topic="' . esc_attr( $key ) . '" aria-pressed="false">' . esc_html( $topic['label'] ) . '</button>';
		}
	}
	echo '</div>';
}

/**
 * Numbered pagination: 1 2 3 … Next →.
 */
function rasb_pagination() {
	$links = paginate_links(
		array(
			'type'      => 'array',
			'prev_next' => true,
			'prev_text' => __( '← Previous', 'rasb' ),
			'next_text' => __( 'Next →', 'rasb' ),
			'mid_size'  => 1,
		)
	);
	if ( ! $links ) {
		return;
	}
	echo '<nav class="pager" aria-label="' . esc_attr__( 'Pages', 'rasb' ) . '">' . implode( '', $links ) . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput -- paginate_links output.
}

/**
 * Up to 3 other posts for "More guides": same category first, then the
 * newest.
 *
 * @param int $post_id Current post.
 * @return WP_Post[]
 */
function rasb_more_guides( $post_id ) {
	$base  = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'suppress_filters'    => false,
	);
	$posts = array();
	$cat   = rasb_post_category( $post_id );
	if ( $cat ) {
		$posts = get_posts(
			$base + array(
				'numberposts'  => 3,
				'cat'          => $cat->term_id,
				'post__not_in' => array( $post_id ),
			)
		);
	}
	if ( count( $posts ) < 3 ) {
		$posts = array_merge(
			$posts,
			get_posts(
				$base + array(
					'numberposts'  => 3 - count( $posts ),
					'post__not_in' => array_merge( array( $post_id ), wp_list_pluck( $posts, 'ID' ) ),
				)
			)
		);
	}
	return $posts;
}

/**
 * The first real photo of a post's text (0.9.15: post cards of posts with
 * no featured image showed the placeholder): src, else data-src /
 * data-lazy-src / data-original (old lazy-load); no data: URIs, no icons,
 * nothing under 300px wide, only a file that exists. A Media Library image
 * (wp-image-ID class, or its URL without the -1024x683 / -scaled size)
 * gives its attachment ID (printed at the large size). Cached per post
 * version. Display only: the featured image is never set.
 *
 * @param int|WP_Post $post Post.
 * @return array{id:int,url:string}
 */
function rasb_post_content_image( $post ) {
	$post = get_post( $post );
	$none = array( 'id' => 0, 'url' => '' );
	if ( ! $post ) {
		return $none;
	}
	$key    = 'rasb_first_img_' . $post->ID . '_' . md5( (string) $post->post_modified_gmt );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$found = $none;
	if ( preg_match_all( '/<img\b[^>]*>/i', (string) $post->post_content, $tags ) ) {
		foreach ( $tags[0] as $tag ) {
			$attr = static function ( $name ) use ( $tag ) {
				return preg_match( '/\s' . preg_quote( $name, '/' ) . '\s*=\s*(["\'])(.*?)\1/i', $tag, $m ) ? html_entity_decode( trim( $m[2] ), ENT_QUOTES ) : '';
			};
			$url = '';
			foreach ( array( 'src', 'data-src', 'data-lazy-src', 'data-original' ) as $name ) {
				$v = $attr( $name );
				if ( '' !== $v && 0 !== stripos( $v, 'data:' ) && ! preg_match( '#(?:placeholder|lazy|blank|spacer)[^/]*\.(?:gif|png|svg)#i', $v ) ) {
					$url = $v;
					break;
				}
			}
			if ( '' === $url || preg_match( '#\.svg(?:\?|$)|(?:icon|logo|emoji|avatar|badge|star)[^/]*\.\w+(?:\?|$)#i', $url ) ) {
				continue;
			}
			$w = (int) $attr( 'width' );
			if ( $w && $w < 300 ) {
				continue;
			}
			$id = preg_match( '/\bwp-image-(\d+)\b/', $attr( 'class' ), $m ) ? (int) $m[1] : 0;
			if ( ! $id ) {
				$id = (int) attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.\w+(?:\?|$))/', '', strtok( $url, '?' ) ) );
			}
			if ( $id && wp_attachment_is_image( $id ) && is_file( (string) get_attached_file( $id ) ) ) {
				$meta = wp_get_attachment_metadata( $id );
				if ( empty( $meta['width'] ) || (int) $meta['width'] >= 300 ) {
					$found = array( 'id' => $id, 'url' => '' );
					break;
				}
				continue;
			}
			$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
			$own  = '' === $host || preg_replace( '/^www\./', '', $host ) === preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
			if ( $own && false !== strpos( $url, '/wp-content/uploads/' ) && function_exists( 'rasb_upload_url_exists' ) && rasb_upload_url_exists( $url ) ) {
				$found = array( 'id' => 0, 'url' => $url );
				break;
			}
		}
	}
	set_transient( $key, $found, WEEK_IN_SECONDS );
	return $found;
}

