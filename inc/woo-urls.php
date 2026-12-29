<?php
/**
 * Tools > "RASB tools" > "WooCommerce URL list" (the project rules 5.1).
 *
 * Read-only. Lists every URL that WooCommerce gives the old site, so client
 * can decide how the new theme keeps them working (rule 1):
 * 1. the WooCommerce pages (Shop = Our Scooters, Cart, Checkout, My account);
 * 2. every product (bike page /product/…), any status, with its categories,
 *    its old price and its word count;
 * 3. every term of every product taxonomy (brands /product-category/…,
 *    tags, attributes…), with its product count.
 * CSV / text export for the Checkpoint 1 report. Nothing is changed.
 *
 * Admins only, loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds the list.
 *
 * @return array{active:bool,pages:array,products:array,terms:array}
 */
function rasb_woo_urls() {
	$out = array(
		'active'   => class_exists( 'WooCommerce' ),
		'pages'    => array(),
		'products' => array(),
		'terms'    => array(),
	);
	if ( function_exists( 'wc_get_page_id' ) ) {
		foreach ( array( 'shop' => 'Shop', 'cart' => 'Cart', 'checkout' => 'Checkout', 'myaccount' => 'My account' ) as $key => $label ) {
			$id = (int) wc_get_page_id( $key );
			if ( $id > 0 && get_post( $id ) ) {
				$out['pages'][] = array( $label, get_the_title( $id ), get_permalink( $id ), get_post_status( $id ) );
			}
		}
	}
	if ( ! post_type_exists( 'product' ) ) {
		return $out;
	}
	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);
	foreach ( $ids as $id ) {
		$post  = get_post( $id );
		$cats  = wp_get_post_terms( $id, 'product_cat', array( 'fields' => 'names' ) );
		$price = (string) get_post_meta( $id, '_price', true );
		$text  = html_entity_decode( wp_strip_all_tags( str_replace( '<', ' <', $post->post_content . ' ' . $post->post_excerpt ) ), ENT_QUOTES, 'UTF-8' );
		$out['products'][] = array(
			'id'       => (int) $id,
			'title'    => get_the_title( $id ),
			'url'      => get_permalink( $id ),
			'status'   => get_post_status( $id ),
			'cats'     => is_wp_error( $cats ) ? '' : implode( ', ', $cats ),
			'price'    => $price,
			'words'    => count( preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) ),
			'elem'     => metadata_exists( 'post', $id, '_elementor_data' ),
		);
	}
	foreach ( get_object_taxonomies( 'product', 'objects' ) as $tax ) {
		if ( ! $tax->public && 'product_cat' !== $tax->name ) {
			continue;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $tax->name,
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) ) {
			continue;
		}
		foreach ( $terms as $term ) {
			$link = get_term_link( $term );
			$out['terms'][] = array( $tax->labels->singular_name . ' (' . $tax->name . ')', $term->name, is_wp_error( $link ) ? '' : $link, (int) $term->count );
		}
	}
	return $out;
}

/**
 * The section on the Tools page.
 */
function rasb_woo_urls_section() {
	$show = isset( $_GET['rasb_woo'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
	?>
	<hr>
	<h2 id="rasb-woo"><?php esc_html_e( 'WooCommerce URL list (the project rules 5.1)', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'Every URL WooCommerce gives the old site: the shop pages, every product (bike page) with its categories, old price and words, and every product category / tag. Every one of these URLs must keep working (rule 1). client decides how. Read-only: nothing is changed.', 'rasb' ); ?></p>
	<?php if ( ! $show ) : ?>
		<p><a class="button" href="<?php echo esc_url( add_query_arg( 'rasb_woo', 1, admin_url( 'tools.php?page=rasb-tools' ) ) . '#rasb-woo' ); ?>"><?php esc_html_e( 'Show the WooCommerce URL list', 'rasb' ); ?></a></p>
		<?php
		return;
	endif;
	$r   = rasb_woo_urls();
	$q   = static function ( $c ) {
		return '"' . str_replace( '"', '""', (string) $c ) . '"';
	};
	$rel = static function ( $u ) {
		return '' === (string) $u ? '' : wp_make_link_relative( $u );
	};
	$csv = '"Kind","Name","URL","Status / count","Categories","Old price","Words","Elementor"' . "\n";
	foreach ( $r['pages'] as $p ) {
		$csv .= implode( ',', array_map( $q, array( 'WooCommerce page: ' . $p[0], $p[1], $rel( $p[2] ), $p[3], '', '', '', '' ) ) ) . "\n";
	}
	foreach ( $r['products'] as $p ) {
		$csv .= implode( ',', array_map( $q, array( 'Product', $p['title'], $rel( $p['url'] ), $p['status'], $p['cats'], $p['price'], $p['words'], $p['elem'] ? 'yes' : 'no' ) ) ) . "\n";
	}
	foreach ( $r['terms'] as $t ) {
		$csv .= implode( ',', array_map( $q, array( $t[0], $t[1], $rel( $t[2] ), $t[3] . ' products', '', '', '', '' ) ) ) . "\n";
	}
	$published = count( array_filter( $r['products'], static function ( $p ) { return 'publish' === $p['status']; } ) );
	?>
	<p><strong>
		<?php
		printf(
			/* translators: 1: active yes/no, 2: products, 3: published, 4: terms. */
			esc_html__( 'WooCommerce active: %1$s · %2$d products (%3$d published) · %4$d category / tag URLs', 'rasb' ),
			$r['active'] ? esc_html__( 'yes', 'rasb' ) : esc_html__( 'no', 'rasb' ),
			count( $r['products'] ),
			(int) $published,
			count( $r['terms'] )
		);
		?>
	</strong></p>

	<h3><?php esc_html_e( '1. WooCommerce pages', 'rasb' ); ?></h3>
	<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Page', 'rasb' ); ?></th><th><?php esc_html_e( 'Title', 'rasb' ); ?></th><th>URL</th><th><?php esc_html_e( 'Status', 'rasb' ); ?></th></tr></thead><tbody>
		<?php foreach ( $r['pages'] as $rasb_p ) : ?>
			<tr><td><?php echo esc_html( $rasb_p[0] ); ?></td><td><?php echo esc_html( $rasb_p[1] ); ?></td><td><a href="<?php echo esc_url( $rasb_p[2] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $rel( $rasb_p[2] ) ); ?></a></td><td><?php echo esc_html( $rasb_p[3] ); ?></td></tr>
		<?php endforeach; ?>
	</tbody></table>

	<h3><?php esc_html_e( '2. Products (bike pages)', 'rasb' ); ?> (<?php echo (int) count( $r['products'] ); ?>)</h3>
	<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Product', 'rasb' ); ?></th><th>URL</th><th><?php esc_html_e( 'Status', 'rasb' ); ?></th><th><?php esc_html_e( 'Categories', 'rasb' ); ?></th><th><?php esc_html_e( 'Old price', 'rasb' ); ?></th><th><?php esc_html_e( 'Words', 'rasb' ); ?></th><th>Elementor</th></tr></thead><tbody>
		<?php foreach ( $r['products'] as $rasb_p ) : ?>
			<tr><td><b><?php echo esc_html( $rasb_p['title'] ); ?></b></td><td><a href="<?php echo esc_url( $rasb_p['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $rel( $rasb_p['url'] ) ); ?></a></td><td><?php echo esc_html( $rasb_p['status'] ); ?></td><td><?php echo esc_html( $rasb_p['cats'] ); ?></td><td><?php echo esc_html( $rasb_p['price'] ); ?></td><td><?php echo (int) $rasb_p['words']; ?></td><td><?php echo $rasb_p['elem'] ? '✔' : '—'; ?></td></tr>
		<?php endforeach; ?>
	</tbody></table>

	<h3><?php esc_html_e( '3. Product categories, tags and other product URLs', 'rasb' ); ?> (<?php echo (int) count( $r['terms'] ); ?>)</h3>
	<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Type', 'rasb' ); ?></th><th><?php esc_html_e( 'Name', 'rasb' ); ?></th><th>URL</th><th><?php esc_html_e( 'Products', 'rasb' ); ?></th></tr></thead><tbody>
		<?php foreach ( $r['terms'] as $rasb_t ) : ?>
			<tr><td><?php echo esc_html( $rasb_t[0] ); ?></td><td><?php echo esc_html( $rasb_t[1] ); ?></td><td><?php if ( '' !== $rasb_t[2] ) : ?><a href="<?php echo esc_url( $rasb_t[2] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $rel( $rasb_t[2] ) ); ?></a><?php endif; ?></td><td><?php echo (int) $rasb_t[3]; ?></td></tr>
		<?php endforeach; ?>
	</tbody></table>

	<p><a class="button" download="rasb-woocommerce-urls.csv" href="<?php echo esc_attr( 'data:text/csv;charset=utf-8,' . rawurlencode( "\xEF\xBB\xBF" . $csv ) ); ?>"><?php esc_html_e( 'Download CSV', 'rasb' ); ?></a></p>
	<p><label for="rasb-woo-text"><?php esc_html_e( 'Or copy this text:', 'rasb' ); ?></label></p>
	<textarea id="rasb-woo-text" class="large-text code" rows="8" readonly onclick="this.select()"><?php echo esc_textarea( $csv ); ?></textarea>
	<?php
}
