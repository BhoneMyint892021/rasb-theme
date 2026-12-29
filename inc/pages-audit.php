<?php
/**
 * Tools > "RASB tools" > "Pages audit": one table of every published
 * page with title, URL, template, word count (cleaned text), Rank Math
 * title and flags:
 * - "Old bike (not in the import)": a page about a bike that is not one of
 *   the bikes of the import list (rasb_is_old_bike_page());
 * - "Duplicate of …": same bike name as a bike page (rasb_bike_duplicate_of());
 * - "No links from menu / footer / cards": no menu (any menu), no footer
 *   link and no card (bike cards, service cards, category links, "More
 *   about us") points to it.
 * Nothing is changed. Admins only, loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * IDs of the pages the menus, the footer and the cards link to.
 *
 * @return array<int,true>
 */
function rasb_audit_linked_pages() {
	$ids = array();
	$add = static function ( $url ) use ( &$ids ) {
		$page = '' !== (string) $url ? rasb_link_page( $url ) : null;
		if ( $page ) {
			$ids[ (int) $page->ID ] = true;
		}
	};
	// Every menu (header, footer, others), with their sub-items.
	foreach ( wp_get_nav_menus() as $menu ) {
		foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $item ) {
			if ( 'post_type' === $item->type && 'page' === $item->object ) {
				$ids[ (int) $item->object_id ] = true;
			} else {
				$add( $item->url );
			}
		}
	}
	// Footer: Motorbikes (category pages), Services, Why choose us, contact.
	foreach ( array_merge( array_keys( rasb_bike_classes() ), array( 'all' ) ) as $class ) {
		$add( rasb_category_page_url( $class ) );
	}
	foreach ( rasb_home_services_list() as $service ) {
		$add( $service['link'] );
	}
	$why = rasb_page_by_slug( RASB_WHY_SLUG );
	if ( $why ) {
		$ids[ (int) $why->ID ] = true;
	}
	$add( rasb_contact_page_url() );
	// Cards: bike cards, "More about us".
	foreach ( rasb_get_bikes() as $bike ) {
		$ids[ (int) $bike['id'] ] = true;
	}
	$about = rasb_page_by_slug( RASB_ABOUT_SLUG );
	if ( $about ) {
		foreach ( get_pages( array( 'parent' => $about->ID, 'hierarchical' => false ) ) as $child ) {
			$ids[ (int) $child->ID ] = true;
		}
	}
	// Old bike pages: "No longer in our fleet" line on their group page (0.7.4).
	foreach ( rasb_old_bike_pages() as $slug => $class ) {
		$old = rasb_page_by_slug( $slug );
		if ( $old ) {
			$ids[ (int) $old->ID ] = true;
		}
	}
	// Blog page (All posts, breadcrumbs, More guides).
	if ( function_exists( 'rasb_blog_page_id' ) && rasb_blog_page_id() ) {
		$ids[ (int) rasb_blog_page_id() ] = true;
	}
	return $ids;
}

/**
 * Runs the audit.
 *
 * @return array<int,array{id:int,template:string,words:int,rank_math:string,flags:string[]}>
 */
function rasb_pages_audit() {
	$pages   = get_pages(
		array(
			'post_status' => 'publish',
			'sort_column' => 'post_title',
			'lang'        => '', // Polylang: every copy (-fr, -jp, -ru).
		)
	);
	$import  = function_exists( 'rasb_import_rows' ) ? array_keys( rasb_import_rows() ) : array();
	$linked  = rasb_audit_linked_pages();
	$front   = (int) get_option( 'page_on_front' );
	$rows    = array();
	foreach ( $pages as $page ) {
		$flags = array();
		$bike  = rasb_bike_duplicate_of( $page );
		if ( $bike ) {
			/* translators: 1: bike name, 2: URL of the bike page. */
			$flags[] = sprintf( __( 'Duplicate of %1$s (%2$s)', 'rasb' ), $bike['name'], wp_make_link_relative( $bike['url'] ) );
		} elseif ( rasb_is_old_bike_page( $page ) && ! in_array( $page->post_name, $import, true ) ) {
			$flags[] = __( 'Old bike (not in the import)', 'rasb' );
		}
		if ( in_array( $page->post_name, $import, true ) && ! rasb_is_bike_page( $page ) ) {
			$flags[] = __( 'In the import but not a Bike page yet: run the import', 'rasb' );
		}
		if ( (int) $page->ID !== $front && ! isset( $linked[ (int) $page->ID ] ) ) {
			$flags[] = __( 'No links from menu / footer / cards', 'rasb' );
		}
		// Rank Math meta description: 70–160 characters (empty = Rank Math's default, not flagged).
		$desc = trim( (string) get_post_meta( $page->ID, 'rank_math_description', true ) );
		$len  = function_exists( 'mb_strlen' ) ? mb_strlen( $desc ) : strlen( $desc );
		if ( '' !== $desc && $len > 160 ) {
			/* translators: %d: characters. */
			$flags[] = sprintf( __( 'Meta description too long (%d characters, max 160)', 'rasb' ), $len );
		} elseif ( '' !== $desc && $len < 70 ) {
			/* translators: %d: characters. */
			$flags[] = sprintf( __( 'Meta description too short (%d characters, min 70)', 'rasb' ), $len );
		}
		$rows[] = array(
			'id'        => (int) $page->ID,
			'template'  => rasb_audit_template( $page ),
			'words'     => rasb_elementor_words( $page ),
			'rank_math' => trim( (string) get_post_meta( $page->ID, 'rank_math_title', true ) ),
			'flags'     => $flags,
		);
	}
	return $rows;
}

/**
 * Template shown in the audit ("Bike page", "Standard page", or the old
 * template saved in the page, e.g. Elementor's "elementor_header_footer",
 * which falls back to the standard page).
 *
 * @param WP_Post $page Page.
 * @return string
 */
function rasb_audit_template( $page ) {
	$file  = get_page_template_slug( $page );
	$group = function_exists( 'rasb_special_page_group' ) ? rasb_special_page_group( $page ) : '';
	if ( 'home-ru' === $group ) {
		return __( 'Russian homepage (homepage layout)', 'rasb' );
	}
	if ( 'lang' === $group ) {
		return __( 'Language copy (plain page)', 'rasb' );
	}
	if ( 'party' === $group ) {
		return __( 'Party page (plain page, no scooter booking)', 'rasb' );
	}
	if ( 'tours' === $group ) {
		return __( 'Tours page (plain page, normal WhatsApp buttons)', 'rasb' );
	}
	if ( (int) get_option( 'page_on_front' ) === (int) $page->ID ) {
		return __( 'Homepage', 'rasb' );
	}
	if ( (int) get_option( 'page_for_posts' ) === (int) $page->ID ) {
		return __( 'Blog (Posts page)', 'rasb' );
	}
	// RASB (0.15.6): pages shown with a board template of the RASB design (by slug, rasb_board_page_key()).
	$boards = array(
		RASB_ABOUT_SLUG   => __( 'About (RASB design)', 'rasb' ),
		RASB_LESSON_SLUG  => __( 'Scooter Driving Lessons (RASB design)', 'rasb' ),
		RASB_FAQ_SLUG     => __( 'FAQ (RASB design)', 'rasb' ),
		RASB_POLICY_SLUG  => __( 'Policy (RASB design)', 'rasb' ),
		RASB_CONTACT_SLUG => __( 'Contact-Us (RASB design)', 'rasb' ),
		RASB_FLEET_SLUG   => __( 'Our Scooters (RASB design)', 'rasb' ),
		RASB_JOBS_SLUG    => __( 'For Freelancers (RASB design)', 'rasb' ),
		RASB_BLOG_SLUG    => __( 'Blog (RASB design)', 'rasb' ),
	);
	if ( isset( $boards[ $page->post_name ] ) ) {
		return $boards[ $page->post_name ];
	}
	if ( '' === $file || 'default' === $file ) {
		return __( 'Standard page', 'rasb' );
	}
	if ( RASB_CATEGORY_TEMPLATE === $file ) {
		return ( function_exists( 'rasb_template_label' ) ? rasb_template_label( $file ) : $file ) . ' (' . rasb_category_class( $page->ID ) . ')'; // The class it shows.
	}
	if ( 0 === strpos( $file, 'templates/' ) ) {
		return function_exists( 'rasb_template_label' ) ? rasb_template_label( $file ) : $file;
	}
	/* translators: %s: template saved in the page. */
	return sprintf( __( 'Standard page (saved: %s)', 'rasb' ), $file );
}

/**
 * Images the cleaner takes out of each bike page's text: all of them when
 * "Photos from the old page text" is Hide, and broken ones always (no src,
 * missing file; srcset files that do not exist).
 *
 * @return array<int,array{id:int,name:string,hidden:bool,images:array}>
 */
function rasb_bike_images_report() {
	$rows = array();
	foreach ( rasb_get_bikes() as $bike ) {
		$post = get_post( $bike['id'] );
		if ( ! $post ) {
			continue;
		}
		// The page text as the site shows it: Elementor's layout when the
		// page is built with it, else the saved text, with WordPress's own
		// image markup (srcset).
		$html = '';
		if ( class_exists( '\Elementor\Plugin' ) && 'builder' === get_post_meta( $post->ID, '_elementor_edit_mode', true ) ) {
			try {
				$html = (string) \Elementor\Plugin::$instance->frontend->get_builder_content( $post->ID );
			} catch ( \Throwable $e ) {
				$html = '';
			}
		}
		if ( '' === trim( $html ) ) {
			$html = do_shortcode( wpautop( $post->post_content ) );
		}
		$html   = function_exists( 'wp_filter_content_tags' ) ? wp_filter_content_tags( $html ) : $html;
		$result = rasb_clean_content( $html, rasb_content_clean_args( $post ) );
		$rows[] = array(
			'id'     => (int) $post->ID,
			'name'   => $bike['name'],
			'hidden' => isset( $bike['old_photos'] ) && ! $bike['old_photos'],
			'images' => $result['dropped_images'],
		);
	}
	return $rows;
}

/**
 * The "Bike page images" table (Pages audit).
 */
function rasb_bike_images_section() {
	$rows = rasb_bike_images_report();
	$with = array_filter(
		$rows,
		static function ( $row ) {
			return (bool) $row['images'];
		}
	);
	?>
	<h3 id="rasb-bike-images"><?php esc_html_e( 'Bike page images', 'rasb' ); ?></h3>
	<p class="description"><?php esc_html_e( 'Images taken out of the bike page text (from the saved page text): every image when "Photos from the old page text" is Hide, broken ones always (no src, missing file: a broken image and a 404 in the console), and srcset files that do not exist. Nothing is changed in the pages.', 'rasb' ); ?></p>
	<?php if ( ! $with ) : ?>
		<p><?php esc_html_e( 'No bike page text has images to take out.', 'rasb' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Bike page', 'rasb' ); ?></th><th><?php esc_html_e( 'Photos from the old page text', 'rasb' ); ?></th><th><?php esc_html_e( 'Taken out', 'rasb' ); ?></th><th><?php esc_html_e( 'Edit', 'rasb' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $with as $rasb_row ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $rasb_row['name'] ); ?></strong><br><a href="<?php echo esc_url( get_permalink( $rasb_row['id'] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( wp_make_link_relative( get_permalink( $rasb_row['id'] ) ) ); ?></a></td>
						<td><?php echo $rasb_row['hidden'] ? esc_html__( 'Hide', 'rasb' ) : esc_html__( 'Show', 'rasb' ); ?></td>
						<td>
							<?php foreach ( $rasb_row['images'] as $rasb_img ) : ?>
								<code><?php echo esc_html( $rasb_img['why'] ); ?></code> <?php echo esc_html( '' !== $rasb_img['src'] ? wp_make_link_relative( $rasb_img['src'] ) : '—' ); ?><br>
							<?php endforeach; ?>
						</td>
						<td><a class="button button-small" href="<?php echo esc_url( get_edit_post_link( $rasb_row['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'rasb' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<?php
}

/**
 * The section on the Tools page.
 *
 * @param array|null $rows Result of rasb_pages_audit(), null = not run.
 */
function rasb_pages_audit_section( $rows ) {
	?>
	<hr>
	<h2 id="rasb-pages-audit"><?php esc_html_e( 'Pages audit', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Every published page: template, words of the cleaned text, Rank Math title, and flags: old bike (not in the import), duplicate of a bike page (same bike name), no links from the menus, the footer or the cards. Nothing is changed.', 'rasb' ); ?></p>
	<form method="post" action="#rasb-pages-audit">
		<?php wp_nonce_field( 'rasb_pages_audit', 'rasb_audit_nonce' ); ?>
		<?php submit_button( __( 'Run pages audit', 'rasb' ), 'secondary', 'rasb_audit_run', false ); ?>
	</form>
	<?php rasb_special_pages_section(); ?>
	<?php
	// Menu items to the internship site (the right page is /apply-now/).
	$rasb_intern_items = array();
	foreach ( wp_get_nav_menus() as $rasb_menu ) {
		foreach ( (array) wp_get_nav_menu_items( $rasb_menu->term_id ) as $rasb_item ) {
			if ( false !== stripos( (string) $rasb_item->url, 'internships-thailand.com' ) ) {
				$rasb_intern_items[] = array( $rasb_menu->name, $rasb_item->title, (string) $rasb_item->url );
			}
		}
	}
	?>
	<h3 id="rasb-intern-links"><?php esc_html_e( 'Menu links to the internship site', 'rasb' ); ?></h3>
	<?php if ( ! $rasb_intern_items ) : ?>
		<p><?php esc_html_e( 'No menu item links to internships-thailand.com.', 'rasb' ); ?></p>
	<?php else : ?>
		<ul class="ul-disc">
			<?php foreach ( $rasb_intern_items as $rasb_item ) : ?>
				<li>
					<?php echo esc_html( $rasb_item[0] . ' → "' . $rasb_item[1] . '": ' . $rasb_item[2] ); ?>
					<?php if ( false === stripos( $rasb_item[2], '/apply-now' ) ) : ?>
						<strong><?php esc_html_e( '(not /apply-now/: change the link in Appearance → Menus)', 'rasb' ); ?></strong>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php $rasb_cf7 = function_exists( 'rasb_cf7_pages' ) ? rasb_cf7_pages() : array(); ?>
	<h3 id="rasb-cf7-pages"><?php esc_html_e( 'Pages still using Contact Form 7', 'rasb' ); ?></h3>
	<?php if ( ! $rasb_cf7 ) : ?>
		<p><?php esc_html_e( 'No page uses Contact Form 7 — it can be deactivated after launch.', 'rasb' ); ?></p>
	<?php else : ?>
		<p class="description"><?php esc_html_e( 'Published pages, posts and popups with a Contact Form 7 shortcode, block or Elementor widget. CF7 and Google reCAPTCHA load only on these (on every page when a popup is listed); the theme’s Contact and Work with us forms do not use CF7.', 'rasb' ); ?></p>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Title', 'rasb' ); ?></th><th><?php esc_html_e( 'Type', 'rasb' ); ?></th><th><?php esc_html_e( 'URL', 'rasb' ); ?></th><th><?php esc_html_e( 'Edit', 'rasb' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $rasb_cf7 as $rasb_item ) : ?>
					<tr>
						<td><strong><?php echo esc_html( get_the_title( $rasb_item ) ?: __( '(no title)', 'rasb' ) ); ?></strong></td>
						<td><?php echo esc_html( $rasb_item->post_type ); ?></td>
						<td><?php echo 'popup' === $rasb_item->post_type ? '—' : '<a href="' . esc_url( get_permalink( $rasb_item ) ) . '" target="_blank" rel="noopener">' . esc_html( wp_make_link_relative( get_permalink( $rasb_item ) ) ) . '</a>'; ?></td>
						<td><a class="button button-small" href="<?php echo esc_url( get_edit_post_link( $rasb_item->ID ) ); ?>"><?php esc_html_e( 'Edit', 'rasb' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<?php
	if ( null === $rows ) {
		return;
	}
	rasb_bike_images_section();
	if ( function_exists( 'rasb_tracking_section' ) ) {
		rasb_tracking_section();
	}
	$flagged = count(
		array_filter(
			$rows,
			static function ( $row ) {
				return (bool) $row['flags'];
			}
		)
	);
	?>
	<p>
		<?php
		/* translators: 1: pages, 2: flagged pages. */
		echo esc_html( sprintf( __( '%1$d published pages · %2$d with a flag', 'rasb' ), count( $rows ), $flagged ) );
		?>
	</p>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Title', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'URL', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Template', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Words', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Rank Math title', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Flags', 'rasb' ); ?></th>
				<th><?php esc_html_e( 'Edit', 'rasb' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $rows as $rasb_row ) : ?>
				<?php $rasb_url = get_permalink( $rasb_row['id'] ); ?>
				<tr>
					<td><strong><?php echo esc_html( get_the_title( $rasb_row['id'] ) ?: __( '(no title)', 'rasb' ) ); ?></strong></td>
					<td><a href="<?php echo esc_url( $rasb_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( wp_make_link_relative( $rasb_url ) ); ?></a></td>
					<td><?php echo esc_html( $rasb_row['template'] ); ?></td>
					<td><?php echo $rasb_row['words'] < RASB_SHORT_PAGE_WORDS ? '<strong>' . esc_html( $rasb_row['words'] ) . '</strong>' : esc_html( $rasb_row['words'] ); ?></td>
					<td><?php echo '' !== $rasb_row['rank_math'] ? esc_html( $rasb_row['rank_math'] ) : '<span class="description">' . esc_html__( '(default)', 'rasb' ) . '</span>'; ?></td>
					<td><?php echo $rasb_row['flags'] ? '<strong>' . implode( '</strong><br><strong>', array_map( 'esc_html', $rasb_row['flags'] ) ) . '</strong>' : '—'; ?></td>
					<td><a class="button button-small" href="<?php echo esc_url( get_edit_post_link( $rasb_row['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'rasb' ); ?></a></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Pages audit: the language copies and party pages, grouped (client, 11 Dec
 * 2026, inc/special-pages.php). Read-only.
 */
function rasb_special_pages_section() {
	if ( ! function_exists( 'rasb_special_pages' ) ) {
		return;
	}
	$notes = array(
		'home-ru' => __( 'New homepage layout with its Russian text word for word (165 Google clicks in 3 months).', 'rasb' ),
		'lang'    => __( 'Plain page layout, words kept, no menu links, no design work. After launch: decided with the other languages (then Polylang and WPML to Polylang are removed).', 'rasb' ),
		'party'   => __( 'Plain page layout, words kept; no scooter booking bar, booking box, WhatsApp buttons or night bot; party team line to bachelorbangkok.com at the top. After launch: redirected to bachelorbangkok.com (separate task, with client’s OK).', 'rasb' ),
		'tours'   => __( 'Plain page layout, words kept; normal WhatsApp buttons, sticky bar and night bot; no party team line. We still offer these tours: they stay on RASB (client, 23 Dec 2026).', 'rasb' ),
	);
	?>
	<h3 id="rasb-special-pages"><?php esc_html_e( 'Russian homepage, other language copies, party pages, tours pages', 'rasb' ); ?></h3>
	<p class="description"><?php esc_html_e( 'At launch every URL stays: nothing deleted or redirected (client, 11 Dec 2026).', 'rasb' ); ?></p>
	<?php foreach ( rasb_special_pages() as $key => $group ) : ?>
		<h4><?php echo esc_html( $group['label'] . ' (' . count( $group['pages'] ) . ')' ); ?></h4>
		<p><?php echo esc_html( $notes[ $key ] ?? '' ); ?></p>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Title', 'rasb' ); ?></th><th><?php esc_html_e( 'URL', 'rasb' ); ?></th><th><?php esc_html_e( 'Status', 'rasb' ); ?></th><th><?php esc_html_e( 'Words', 'rasb' ); ?></th></tr></thead>
			<tbody>
				<?php foreach ( $group['pages'] as $page ) : ?>
					<tr>
						<td><?php echo esc_html( get_the_title( $page ) ); ?></td>
						<td><a href="<?php echo esc_url( get_permalink( $page ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( wp_make_link_relative( get_permalink( $page ) ) ); ?></a></td>
						<td><?php echo esc_html( $page->post_status ); ?></td>
						<td><?php echo function_exists( 'rasb_elementor_words' ) ? (int) rasb_elementor_words( $page ) : '—'; ?></td>
					</tr>
				<?php endforeach; ?>
				<?php foreach ( $group['missing'] as $slug ) : ?>
					<tr><td colspan="4"><strong><?php echo esc_html( sprintf( /* translators: %s: page slug. */ __( 'Missing: no page with the slug "%s"', 'rasb' ), $slug ) ); ?></strong></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endforeach; ?>
	<?php
}
