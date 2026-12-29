<?php
/**
 * Tools > "RASB tools" > "Elementor leftovers check".
 *
 * Lists (nothing is changed):
 * 1. every published page and post whose Elementor data (_elementor_data)
 *    holds widgets that show nothing once Elementor is off: form, posts /
 *    loop grid / archive posts, gallery / image carousel / media carousel,
 *    slides, testimonial carousel, nav menu, video playlist, shortcode,
 *    template. The basic "Image gallery" widget is not listed: Elementor
 *    saves it as a WordPress [gallery], which still works;
 * 2. published pages whose text is under 40 words.
 *
 * Words are counted on the text saved in the page (post_content: what shows
 * once Elementor is off), as plain text (0.1.0: MCRB's cleaner comes with the
 * theme base in step 2).
 *
 * Admins only, loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Pages under this many words (plain text) are listed. */
define( 'RASB_SHORT_PAGE_WORDS', 40 );

/**
 * Elementor widgets that show nothing without Elementor: type => label.
 *
 * @return array<string,string>
 */
function rasb_elementor_empty_widgets() {
	return array(
		'form'                 => __( 'Form', 'rasb' ),
		'posts'                => __( 'Posts', 'rasb' ),
		'loop-grid'            => __( 'Loop grid', 'rasb' ),
		'loop-carousel'        => __( 'Loop carousel', 'rasb' ),
		'archive-posts'        => __( 'Archive posts', 'rasb' ),
		'gallery'              => __( 'Gallery', 'rasb' ),
		'image-carousel'       => __( 'Image carousel', 'rasb' ),
		'media-carousel'       => __( 'Media carousel', 'rasb' ),
		'slides'               => __( 'Slides', 'rasb' ),
		'testimonial-carousel' => __( 'Testimonial carousel', 'rasb' ),
		'nav-menu'             => __( 'Nav menu', 'rasb' ),
		'video-playlist'       => __( 'Video playlist', 'rasb' ),
		'shortcode'            => __( 'Shortcode', 'rasb' ),
		'template'             => __( 'Template', 'rasb' ),
	);
}

/**
 * Counts the listed widgets in a post's Elementor data.
 *
 * @param int $post_id Post ID.
 * @return array<string,int> Widget type => count (only listed types).
 */
function rasb_elementor_widgets_of( $post_id ) {
	$data = get_post_meta( $post_id, '_elementor_data', true );
	if ( is_string( $data ) && '' !== $data ) {
		$data = json_decode( $data, true );
	}
	$found = array();
	if ( is_array( $data ) ) {
		rasb_elementor_walk( $data, rasb_elementor_empty_widgets(), $found );
	}
	return $found;
}

/**
 * Walks Elementor elements (sections, columns, containers, widgets).
 *
 * @param array              $elements Elements.
 * @param array              $types    Types to count.
 * @param array<string,int>  $found    Counts, by reference.
 */
function rasb_elementor_walk( $elements, $types, &$found ) {
	foreach ( $elements as $element ) {
		if ( ! is_array( $element ) ) {
			continue;
		}
		$type = (string) ( $element['widgetType'] ?? '' );
		if ( 'widget' === ( $element['elType'] ?? '' ) && isset( $types[ $type ] ) ) {
			$found[ $type ] = ( $found[ $type ] ?? 0 ) + 1;
		}
		if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
			rasb_elementor_walk( $element['elements'], $types, $found );
		}
	}
}

/**
 * Words of a post's cleaned text (post_content, as without Elementor).
 *
 * @param WP_Post $post Post.
 * @return int
 */
function rasb_elementor_words( $post ) {
	$html = (string) $post->post_content;
	$html = preg_replace( '#<(script|style)\b.*?</\1>#is', ' ', $html );
	$html = strip_shortcodes( $html );
	$text = html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', $html ) ), ENT_QUOTES, 'UTF-8' );
	return count( preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) );
}

/**
 * What the page's template does with the text, when it is not shown.
 *
 * @param WP_Post $post Page.
 * @return string '' when the text is shown.
 */
function rasb_elementor_note( $post ) {
	if ( (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
		return __( 'Homepage: its old text will be shown in full on the new homepage (homepage word check, step 3).', 'rasb' );
	}
	if ( (int) get_option( 'page_for_posts' ) === (int) $post->ID ) {
		return __( 'Blog page: its text is not shown (list of posts).', 'rasb' );
	}
	if ( function_exists( 'wc_get_page_id' ) && (int) wc_get_page_id( 'shop' ) === (int) $post->ID ) {
		return __( 'WooCommerce shop page (Our Scooters): see the WooCommerce URL list.', 'rasb' );
	}
	return '';
}

/**
 * Runs the check.
 *
 * @return array{checked:int,elementor:int,widgets:array,short:array}
 */
function rasb_elementor_check() {
	$ids    = get_posts(
		array(
			'post_type'              => array( 'page', 'post' ),
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'orderby'                => array(
				'type'  => 'ASC',
				'title' => 'ASC',
			),
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	$result = array(
		'checked'   => count( $ids ),
		'elementor' => 0,
		'widgets'   => array(),
		'short'     => array(),
	);
	foreach ( $ids as $id ) {
		$post = get_post( $id );
		if ( ! $post ) {
			continue;
		}
		if ( '' !== (string) get_post_meta( $id, '_elementor_edit_mode', true ) || metadata_exists( 'post', $id, '_elementor_data' ) ) {
			++$result['elementor'];
		}
		$widgets = rasb_elementor_widgets_of( $id );
		$page    = 'page' === $post->post_type;
		if ( ! $widgets && ! $page ) {
			continue;
		}
		$row = array(
			'id'       => (int) $id,
			'type'     => $page ? __( 'Page', 'rasb' ) : __( 'Post', 'rasb' ),
			'template' => $page ? rasb_elementor_template_name( $post ) : '',
			'widgets'  => $widgets,
			'words'    => rasb_elementor_words( $post ),
			'note'     => $page ? rasb_elementor_note( $post ) : '',
		);
		if ( $widgets ) {
			$result['widgets'][] = $row;
		}
		if ( $page && $row['words'] < RASB_SHORT_PAGE_WORDS ) {
			$result['short'][] = $row;
		}
	}
	return $result;
}

/**
 * Template name of a page.
 *
 * @param WP_Post $post Page.
 * @return string
 */
function rasb_elementor_template_name( $post ) {
	$file = get_page_template_slug( $post );
	if ( (int) get_option( 'page_on_front' ) === (int) $post->ID ) {
		return __( 'Homepage', 'rasb' );
	}
	if ( '' === $file || 'default' === $file ) {
		return __( 'Standard page', 'rasb' );
	}
	return $file;
}

/**
 * "form ×2, slides" for a row.
 *
 * @param array<string,int> $widgets Counts.
 * @return string
 */
function rasb_elementor_widget_list( $widgets ) {
	$labels = rasb_elementor_empty_widgets();
	$out    = array();
	foreach ( $widgets as $type => $count ) {
		$out[] = ( $labels[ $type ] ?? $type ) . ( $count > 1 ? ' ×' . $count : '' );
	}
	return implode( ', ', $out );
}

/**
 * Prints the title / URL / edit cells shared by both tables.
 *
 * @param array $row Row.
 */
function rasb_elementor_row_start( $row ) {
	$url = get_permalink( $row['id'] );
	?>
	<td>
		<strong><?php echo esc_html( get_the_title( $row['id'] ) ?: __( '(no title)', 'rasb' ) ); ?></strong><br>
		<span class="description"><?php echo esc_html( $row['type'] . ( '' !== $row['template'] ? ' · ' . $row['template'] : '' ) ); ?></span>
	</td>
	<td><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( wp_make_link_relative( $url ) ); ?></a></td>
	<?php
}

/**
 * Prints the "Edit" cell (plus "Edit with Elementor" when it is active).
 *
 * @param array $row Row.
 */
function rasb_elementor_edit_cell( $row ) {
	?>
	<td>
		<a class="button button-small" href="<?php echo esc_url( get_edit_post_link( $row['id'] ) ); ?>"><?php esc_html_e( 'Edit', 'rasb' ); ?></a>
		<?php if ( did_action( 'elementor/loaded' ) && $row['widgets'] ) : ?>
			<a class="button button-small" href="<?php echo esc_url( admin_url( 'post.php?post=' . $row['id'] . '&action=elementor' ) ); ?>"><?php esc_html_e( 'Edit with Elementor', 'rasb' ); ?></a>
		<?php endif; ?>
	</td>
	<?php
}

/**
 * The section on the Tools page: explanation, button, the two tables.
 *
 * @param array|null $result Result of rasb_elementor_check(), null = not run.
 */
function rasb_elementor_check_section( $result ) {
	?>
	<hr>
	<h2 id="rasb-elementor-check"><?php esc_html_e( 'Elementor leftovers check', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Lists every published page and post with Elementor widgets that show nothing without Elementor (form, posts / loop grid / archive posts, gallery / image carousel / media carousel, slides, testimonial carousel, nav menu, video playlist, shortcode, template), and the published pages whose text is under 40 words. Words are counted on the text saved in the page (what shows once Elementor is off), as plain text (before any clean-up). Nothing is changed.', 'rasb' ); ?></p>
	<form method="post" action="#rasb-elementor-check">
		<?php wp_nonce_field( 'rasb_elementor_check', 'rasb_elementor_nonce' ); ?>
		<?php submit_button( __( 'Run Elementor check', 'rasb' ), 'secondary', 'rasb_elementor_run', false ); ?>
	</form>
	<?php
	if ( null === $result ) {
		return;
	}
	?>
	<p>
		<?php
		printf(
			/* translators: 1: pages and posts checked, 2: with Elementor data, 3: with widgets, 4: short pages. */
			esc_html__( '%1$d published pages and posts checked · %2$d built with Elementor · %3$d with widgets that show nothing · %4$d pages under 40 words', 'rasb' ),
			(int) $result['checked'],
			(int) $result['elementor'],
			count( $result['widgets'] ),
			count( $result['short'] )
		);
		?>
	</p>

	<h3><?php esc_html_e( '1. Widgets that show nothing without Elementor', 'rasb' ); ?></h3>
	<?php if ( ! $result['widgets'] ) : ?>
		<p><?php esc_html_e( 'None found.', 'rasb' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Title', 'rasb' ); ?></th>
					<th><?php esc_html_e( 'URL', 'rasb' ); ?></th>
					<th><?php esc_html_e( 'Widgets found', 'rasb' ); ?></th>
					<th><?php esc_html_e( 'Words', 'rasb' ); ?></th>
					<th><?php esc_html_e( 'Edit', 'rasb' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $result['widgets'] as $rasb_row ) : ?>
					<tr>
						<?php rasb_elementor_row_start( $rasb_row ); ?>
						<td>
							<?php echo esc_html( rasb_elementor_widget_list( $rasb_row['widgets'] ) ); ?>
							<?php if ( '' !== $rasb_row['note'] ) : ?>
								<br><span class="description"><?php echo esc_html( $rasb_row['note'] ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo $rasb_row['words'] < RASB_SHORT_PAGE_WORDS ? '<strong>' . esc_html( $rasb_row['words'] ) . '</strong>' : esc_html( $rasb_row['words'] ); ?></td>
						<?php rasb_elementor_edit_cell( $rasb_row ); ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<h3>
		<?php
		/* translators: %d: number of words. */
		echo esc_html( sprintf( __( '2. Pages under %d words (plain text)', 'rasb' ), RASB_SHORT_PAGE_WORDS ) );
		?>
	</h3>
	<?php if ( ! $result['short'] ) : ?>
		<p><?php esc_html_e( 'None found.', 'rasb' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Title', 'rasb' ); ?></th>
					<th><?php esc_html_e( 'URL', 'rasb' ); ?></th>
					<th><?php esc_html_e( 'Widgets found', 'rasb' ); ?></th>
					<th><?php esc_html_e( 'Words', 'rasb' ); ?></th>
					<th><?php esc_html_e( 'Edit', 'rasb' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $result['short'] as $rasb_row ) : ?>
					<tr>
						<?php rasb_elementor_row_start( $rasb_row ); ?>
						<td>
							<?php echo esc_html( $rasb_row['widgets'] ? rasb_elementor_widget_list( $rasb_row['widgets'] ) : '—' ); ?>
							<?php if ( '' !== $rasb_row['note'] ) : ?>
								<br><span class="description"><?php echo esc_html( $rasb_row['note'] ); ?></span>
							<?php endif; ?>
						</td>
						<td><strong><?php echo esc_html( $rasb_row['words'] ); ?></strong></td>
						<?php rasb_elementor_edit_cell( $rasb_row ); ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<?php
}
