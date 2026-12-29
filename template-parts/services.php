<?php
/**
 * Homepage services (0.4.0): "Services · Rent, learn and ride" (the eyebrow
 * is the old h3 "Services"), four photo
 * cards with the old homepage texts, word for word (inc/old-text.php):
 * Motorcycle Rental, Big Bike Rentals, Driving License (the client's decision:
 * kept word for word), Secondhand Motorcycles. Each card: photo (4:3), H3,
 * the old text, "Learn More →" to the old link target.
 *
 * Photos: Media Library (inc/home-sections.php) or the theme's shop photo.
 * A card whose old text is not found falls back to the design text. The
 * front page "Services" field ("Title | text | link" per line) replaces the
 * cards only when the old text has none of them (rule 2).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_cards = array(
	'svc_rental'  => array( __( 'Motorcycle Rental', 'rasb' ), '', rasb_fleet_page_url(), 'pcx_row' ),
	'svc_bigbike' => array( __( 'Big Bike Rental', 'rasb' ), __( 'Big scooters and touring bikes. Bikes of 250cc and above can leave Bangkok.', 'rasb' ), rasb_page_url( 'bangkok-big-bike-rental' ), 'bmw_gs' ),
	'svc_licence' => array( __( 'Riding Lessons & Test Prep', 'rasb' ), __( 'Learn on an automatic or a manual bike and prepare for the riding test.', 'rasb' ), rasb_page_url( RASB_LESSON_SLUG ), 'licence' ),
	'secondhand'  => array( __( 'Secondhand Motorcycles', 'rasb' ), __( 'Buy a well-kept bike from our rental fleet.', 'rasb' ), rasb_page_url( 'secondhand-motorcycles' ), '' ),
);
$rasb_found = false;
foreach ( array_keys( $rasb_cards ) as $rasb_key ) {
	$rasb_found = $rasb_found || (bool) rasb_old_text_move( $rasb_key );
}

$rasb_services = array();
if ( ! $rasb_found && '' !== trim( rasb_home_field( 'rasb_home_services', '' ) ) ) {
	foreach ( rasb_home_services_list() as $rasb_item ) {
		$rasb_services[] = array(
			'title' => $rasb_item['title'],
			'body'  => '' !== $rasb_item['text'] ? array( esc_html( $rasb_item['text'] ) ) : array(),
			'link'  => (string) ( $rasb_item['link'] ?? '' ),
			'photo' => '',
			'more'  => __( 'Learn more →', 'rasb' ),
		);
	}
} else {
	foreach ( $rasb_cards as $rasb_key => $rasb_card ) {
		$rasb_old = rasb_old_text_move( $rasb_key );
		if ( 'svc_rental' === $rasb_key && ! $rasb_old ) {
			/* translators: %s: fleet size ("60+"). */
			$rasb_card[1] = sprintf( __( '%s bikes by the day, week or month. Longer rentals cost less per day.', 'rasb' ), rasb_fleet_size( rasb_is_thai() ) );
		}
		$rasb_body = array();
		if ( $rasb_old ) {
			foreach ( $rasb_old['body'] as $rasb_block ) {
				$rasb_body[] = wp_kses_post( $rasb_block['html'] );
			}
		} elseif ( '' !== $rasb_card[1] ) {
			$rasb_body[] = esc_html( $rasb_card[1] );
		}
		$rasb_services[] = array(
			'title' => $rasb_old ? $rasb_old['title'] : $rasb_card[0],
			'body'  => $rasb_body,
			'link'  => $rasb_old && '' !== $rasb_old['more_href'] ? $rasb_old['more_href'] : $rasb_card[2],
			'photo' => $rasb_card[3],
			'more'  => __( 'Learn More', 'rasb' ) . ' →',
		);
	}
}
if ( ! $rasb_services ) {
	return;
}
?>
<section class="section home-services" id="services" aria-labelledby="services-title">
	<div class="container">
		<div class="section-head">
			<div>
				<p class="eyebrow"><?php echo esc_html( rasb_old_text_moved( 'svc_eyebrow', 'title', __( 'Services', 'rasb' ) ) ); ?></p>
				<h2 class="section-title" id="services-title"><?php esc_html_e( 'Rent, learn and ride', 'rasb' ); ?></h2>
			</div>
		</div>
		<ul class="svc-grid" role="list">
			<?php foreach ( $rasb_services as $rasb_service ) : ?>
				<li class="svc-card">
					<div class="svc-card__media">
						<?php
						$rasb_img = '' !== $rasb_service['photo'] ? rasb_home_photo( $rasb_service['photo'], 'medium_large', array( 'sizes' => '(max-width: 599px) 92vw, (max-width: 1099px) 46vw, 290px' ) ) : '';
						if ( '' === $rasb_img ) {
							// Secondhand (and any missing photo): the theme photo of the shop front.
							$rasb_img = rasb_theme_img(
								'assets/images/shop/shop-front-nmax-155.jpg',
								1200,
								900,
								array(
									'alt'      => __( 'Yamaha NMAX 155 in front of our shop on Sukhumvit 26', 'rasb' ),
									'sizes'    => '(max-width: 599px) 92vw, (max-width: 1099px) 46vw, 290px',
									'loading'  => 'lazy',
									'decoding' => 'async',
								)
							);
						}
						echo $rasb_img; // phpcs:ignore WordPress.Security.EscapeOutput -- built by WordPress / rasb_theme_img().
						?>
					</div>
					<div class="svc-card__body">
						<h3 class="svc-card__title"><?php echo esc_html( $rasb_service['title'] ); ?></h3>
						<?php foreach ( $rasb_service['body'] as $rasb_para ) : ?>
							<p class="svc-card__text"><?php echo $rasb_para; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></p>
						<?php endforeach; ?>
						<?php if ( '' !== $rasb_service['link'] ) : ?>
							<a class="svc-card__more" href="<?php echo esc_url( $rasb_service['link'] ); ?>"><?php echo esc_html( $rasb_service['more'] ); ?></a>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
