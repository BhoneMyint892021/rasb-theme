<?php
/**
 * Tools > "RASB tools" > "Homepage reviews": puts MRB's 3 Google reviews
 * (as shown on motorbikerentalsbangkok.com, client 23 Nov 2026) in the front
 * page "Reviews" field, the way MRB stores them ("Name | Google | 5", then
 * the review; blocks separated by an empty line). Preview (current field |
 * new field), Apply (the old value is kept in post meta first), Undo.
 *
 * The texts are the customers' own words: kept as written (no fixes) and
 * never translated (template-parts/reviews.php, data-no-translation).
 *
 * Admins only, nonce-protected, loaded in the admin only.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Post meta on the front page: the Reviews field before "Apply". */
define( 'RASB_HOME_REVIEWS_BACKUP', '_rasb_home_reviews_old' );

/**
 * The reviews, in the Reviews field format.
 *
 * @return string
 */
function rasb_home_reviews_text() {
	$reviews = array(
		array( 'Cyrus Augé', 'Excellent service ! Good prices and the scooters are in great condition.' ),
		array( 'Kani Yeganehdoust', 'Very friendly staff, and they have a great selection of bikes for everyone. Very reliable and good prices!' ),
		array( 'Shubham Garg', "The guys here are so nice and very easy to deal with. Their English is perfect and it's quite convenient to communicate!!!! Thank you so much for the services!" ),
	);
	$blocks = array();
	foreach ( $reviews as $review ) {
		$blocks[] = $review[0] . " | Google | 5\n" . $review[1];
	}
	return implode( "\n\n", $blocks );
}

/**
 * Saves the front page Reviews field (ACF when active, else post meta).
 *
 * @param int    $page_id Front page ID.
 * @param string $value   Value.
 */
function rasb_home_reviews_save( $page_id, $value ) {
	if ( function_exists( 'update_field' ) ) {
		update_field( 'field_rasb_home_reviews', $value, $page_id );
		return;
	}
	update_post_meta( $page_id, 'rasb_home_reviews', wp_slash( $value ) );
}

/**
 * Handles "Apply" and "Undo" (called by the Tools page).
 *
 * @return string[] Result lines.
 */
function rasb_home_reviews_handle() {
	if ( ! isset( $_POST['rasb_reviews_apply'] ) && ! isset( $_POST['rasb_reviews_undo'] ) ) {
		return array();
	}
	check_admin_referer( 'rasb_home_reviews', 'rasb_reviews_nonce' );
	$page_id = (int) get_option( 'page_on_front' );
	if ( ! $page_id ) {
		return array( __( 'No front page set in Settings → Reading.', 'rasb' ) );
	}
	if ( isset( $_POST['rasb_reviews_undo'] ) ) {
		if ( ! metadata_exists( 'post', $page_id, RASB_HOME_REVIEWS_BACKUP ) ) {
			return array( __( 'Nothing to undo.', 'rasb' ) );
		}
		rasb_home_reviews_save( $page_id, (string) get_post_meta( $page_id, RASB_HOME_REVIEWS_BACKUP, true ) );
		delete_post_meta( $page_id, RASB_HOME_REVIEWS_BACKUP );
		return array( __( 'Undone: the Reviews field is back to its old value.', 'rasb' ) );
	}
	if ( ! metadata_exists( 'post', $page_id, RASB_HOME_REVIEWS_BACKUP ) ) {
		update_post_meta( $page_id, RASB_HOME_REVIEWS_BACKUP, wp_slash( (string) rasb_field( 'rasb_home_reviews', $page_id ) ) );
	}
	rasb_home_reviews_save( $page_id, rasb_home_reviews_text() );
	return array( __( 'Applied: the 3 reviews are in the front page Reviews field (old value kept for Undo).', 'rasb' ) );
}

/**
 * The section on the Tools page.
 *
 * @param string[] $lines Result lines of the last action.
 */
function rasb_home_reviews_section( $lines ) {
	$page_id = (int) get_option( 'page_on_front' );
	$show    = $lines || isset( $_POST['rasb_reviews_preview'] ); // phpcs:ignore WordPress.Security.NonceVerification -- read-only view switch.
	?>
	<hr>
	<h2 id="rasb-reviews"><?php esc_html_e( 'Homepage reviews', 'rasb' ); ?></h2>
	<p><?php esc_html_e( 'MRB’s 3 Google reviews (Cyrus Augé, Kani Yeganehdoust, Shubham Garg), word for word, into the front page "Reviews" field, the way MRB stores them. The "Read all reviews on Google" link is Customizer → Our shop on Google → Google reviews link.', 'rasb' ); ?></p>
	<?php if ( ! $page_id ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'No front page set in Settings → Reading.', 'rasb' ); ?></p></div>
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
	<form method="post" action="#rasb-reviews">
		<?php wp_nonce_field( 'rasb_home_reviews', 'rasb_reviews_nonce' ); ?>
		<?php if ( ! $show ) : ?>
			<?php submit_button( __( 'Show reviews preview', 'rasb' ), 'secondary', 'rasb_reviews_preview', false ); ?>
		<?php else : ?>
			<table class="widefat striped">
				<thead><tr><th style="width:50%"><?php esc_html_e( 'Reviews field now', 'rasb' ); ?></th><th><?php esc_html_e( 'After Apply', 'rasb' ); ?></th></tr></thead>
				<tbody>
					<tr>
						<td><pre style="white-space:pre-wrap"><?php echo esc_html( (string) rasb_field( 'rasb_home_reviews', $page_id ) ); ?></pre></td>
						<td><pre style="white-space:pre-wrap"><?php echo esc_html( rasb_home_reviews_text() ); ?></pre></td>
					</tr>
				</tbody>
			</table>
			<p>
				<?php submit_button( __( 'Apply', 'rasb' ), 'primary', 'rasb_reviews_apply', false ); ?>
				<?php if ( metadata_exists( 'post', $page_id, RASB_HOME_REVIEWS_BACKUP ) ) : ?>
					<?php submit_button( __( 'Undo (back to the old value)', 'rasb' ), 'secondary', 'rasb_reviews_undo', false ); ?>
				<?php endif; ?>
			</p>
		<?php endif; ?>
	</form>
	<?php
}
