<?php
/**
 * Tools > "RASB tools" > "Update Why choose us": the shop's new text
 * for the Why choose us page (slug top-motorbike-rental, child of About us,
 * URL kept). Preview (old text | new text), "Apply" saves it with
 * wp_update_post() (WordPress keeps a revision) and gives the page the
 * standard page design; "Undo" puts the old text, Elementor mode and
 * template back. The old comparison-table image goes with the old text.
 *
 * Admins only, nonce-protected, loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Post meta: the page before "Apply" (text, Elementor mode, template). */
define( 'RASB_WHY_BACKUP', '_rasb_why_old' );

/**
 * The new text of the Why choose us page.
 *
 * @return string HTML.
 */
function rasb_why_text() {
	$lists = array(
		'A warm welcome'                   => array(
			'A fresh towel and cold water when you arrive',
			'Fruit candies and a lucky game while you wait',
			'A comfortable waiting area at our shop on Sukhumvit 26',
		),
		'Easy from start to finish'        => array(
			'Book in minutes on WhatsApp',
			'We only take a copy of your passport',
			'Pay by ' . rasb_payment( 'short-or' ), // From the Customizer "Ways to pay".
			'Two free helmets and a phone holder with every bike; kids’ helmets and raincoats on request',
			'Free delivery within 2 km for repeat customers',
		),
		'Help when you need it'            => array(
			'Our team answers Mon–Sat from 10:00 to 18:00',
			'In the evening and on Sundays, our Night Bot takes your booking',
			'If something goes wrong with the bike during your rental, we can come to help you on site',
		),
		'Well-kept bikes'                  => array(
			sprintf( 'More than %s bikes, from ฿300 scooters to BMW GS touring bikes', rasb_fleet_size( true ) ), // Fleet size from the Customizer.
			'Regular maintenance and a check before every rental',
			'Standard compulsory insurance (Por Ror Bor) on every bike',
		),
	);
	$html = '<p>We have been renting motorbikes in Bangkok since 2013. Here is what you can expect when you rent with us.</p>' . "\n";
	foreach ( $lists as $heading => $items ) {
		$html .= '<h2>' . esc_html( $heading ) . '</h2>' . "\n" . '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $items ) ) . '</li></ul>' . "\n";
	}
	$html .= '<h2>Better prices for longer rentals</h2>' . "\n" . '<p>The longer you ride, the less you pay per day. Weekly and monthly rentals come with special discounted rates. Ask us on WhatsApp for a quote.</p>';
	return $html;
}

/**
 * The Why choose us page (any status but trash), or null.
 *
 * @return WP_Post|null
 */
function rasb_why_page() {
	return function_exists( 'rasb_import_find_page' ) ? rasb_import_find_page( RASB_WHY_SLUG ) : null;
}

/**
 * Handles "Apply" and "Undo" (called by the Tools page).
 *
 * @return string[] Result lines.
 */
function rasb_why_handle() {
	if ( ! isset( $_POST['rasb_why_apply'] ) && ! isset( $_POST['rasb_why_undo'] ) ) {
		return array();
	}
	check_admin_referer( 'rasb_why_page', 'rasb_why_nonce' );
	$page = rasb_why_page();
	if ( ! $page ) {
		return array( __( 'Why choose us page (top-motorbike-rental) not found.', 'rasb' ) );
	}
	if ( isset( $_POST['rasb_why_undo'] ) ) {
		$old = get_post_meta( $page->ID, RASB_WHY_BACKUP, true );
		if ( ! is_array( $old ) ) {
			return array( __( 'Nothing to undo.', 'rasb' ) );
		}
		wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => (string) $old['content'] ) ) );
		if ( 'builder' === ( $old['elementor'] ?? '' ) ) {
			update_post_meta( $page->ID, '_elementor_edit_mode', 'builder' );
		}
		update_post_meta( $page->ID, '_wp_page_template', '' !== (string) ( $old['template'] ?? '' ) ? $old['template'] : 'default' );
		delete_post_meta( $page->ID, RASB_WHY_BACKUP );
		return array( __( 'The old Why choose us text is back.', 'rasb' ) );
	}
	if ( ! metadata_exists( 'post', $page->ID, RASB_WHY_BACKUP ) ) {
		update_post_meta(
			$page->ID,
			RASB_WHY_BACKUP,
			wp_slash(
				array(
					'content'   => $page->post_content,
					'elementor' => (string) get_post_meta( $page->ID, '_elementor_edit_mode', true ),
					'template'  => get_page_template_slug( $page ),
				)
			)
		);
	}
	$result = wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => rasb_why_text() ) ), true );
	if ( is_wp_error( $result ) ) {
		return array( $result->get_error_message() );
	}
	delete_post_meta( $page->ID, '_elementor_edit_mode' ); // Show the new text, not an Elementor layout.
	update_post_meta( $page->ID, '_wp_page_template', 'default' ); // Standard page design.
	return array( __( 'Why choose us: new text saved (a revision was kept), standard page design.', 'rasb' ) );
}

/**
 * The section on the Tools page.
 *
 * @param string[] $lines Result lines of the last action.
 */
function rasb_why_section( $lines ) {
	$page = rasb_why_page();
	$show = $lines || isset( $_POST['rasb_why_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
	?>
	<hr>
	<h2 id="rasb-why"><?php esc_html_e( 'Update Why choose us', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'The shop’s new text for the Why choose us page (top-motorbike-rental, URL kept): a warm welcome, easy from start to finish, help when you need it, well-kept bikes, better prices for longer rentals. The old text (with the comparison-table image) is replaced; WordPress keeps a revision and Undo puts it back.', 'rasb' ); ?></p>
	<?php if ( ! $page ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'Why choose us page (top-motorbike-rental) not found.', 'rasb' ); ?></p></div>
		<?php
		return;
	endif;
	?>
	<?php if ( $lines ) : ?>
		<div class="notice notice-info inline">
			<?php foreach ( $lines as $rasb_line ) : ?>
				<p><?php echo esc_html( $rasb_line ); ?></p>
			<?php endforeach; ?>
			<p><strong><?php esc_html_e( 'Purge Breeze + Varnish + Object Cache now.', 'rasb' ); ?></strong></p>
		</div>
	<?php endif; ?>
	<form method="post" action="#rasb-why">
		<?php wp_nonce_field( 'rasb_why_page', 'rasb_why_nonce' ); ?>
		<?php if ( ! $show ) : ?>
			<?php submit_button( __( 'Show Why choose us preview', 'rasb' ), 'secondary', 'rasb_why_preview', false ); ?>
		<?php else : ?>
			<table class="widefat striped">
				<thead><tr><th style="width:50%"><?php esc_html_e( 'Old text', 'rasb' ); ?></th><th><?php esc_html_e( 'New text', 'rasb' ); ?></th></tr></thead>
				<tbody>
					<tr>
						<td><?php echo esc_html( wp_trim_words( wp_strip_all_tags( str_replace( '<', ' <', $page->post_content ) ), 150 ) ); ?></td>
						<td><?php echo wp_kses_post( rasb_why_text() ); ?></td>
					</tr>
				</tbody>
			</table>
			<p>
				<?php submit_button( __( 'Apply', 'rasb' ), 'primary', 'rasb_why_apply', false ); ?>
				<?php if ( metadata_exists( 'post', $page->ID, RASB_WHY_BACKUP ) ) : ?>
					<?php submit_button( __( 'Undo (back to the old text)', 'rasb' ), 'secondary', 'rasb_why_undo', false ); ?>
				<?php endif; ?>
			</p>
		<?php endif; ?>
	</form>
	<?php
}
