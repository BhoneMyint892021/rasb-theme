<?php
/**
 * Contact form without a plugin ("Send us a request", approved design).
 *
 * Fields: interests (checkbox pills), name, email, WhatsApp / phone with a
 * country code, bike type, pick-up and return dates, message (optional).
 * The form posts to admin-post.php, the request is sent with wp_mail() to
 * the contact email (Customizer), then the visitor is sent back to the page
 * with ?rasb_contact=sent (or =error) to show the result.
 *
 * Anti-spam: hidden honeypot field, minimum fill time and one message per
 * 30 seconds per visitor. There is no WordPress nonce on purpose: pages are
 * cached (Varnish, Breeze, Cloudflare), so a cached nonce would expire after
 * 12-24 h and every message would fail.
 *
 * Use it anywhere with the shortcode [rasb_contact_form]. A link with
 * ?interest=licence (class, buy-used, rent) ticks that "I'm interested in"
 * box instead of "Renting a bike".
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

add_shortcode(
	'rasb_contact_form',
	static function () {
		ob_start();
		rasb_contact_form();
		return ob_get_clean();
	}
);

/**
 * "I'm interested in" choices: value => label.
 *
 * @return array<string,string>
 */
function rasb_contact_interests() {
	return array(
		'rent'     => __( 'Renting a bike', 'rasb' ),
		'class'    => __( 'Riding lesson / test prep', 'rasb' ),
		'buy-used' => __( 'Buying a second-hand bike', 'rasb' ),
	);
}

/**
 * Names of the "I'm interested in" choices in the tracking events.
 *
 * @return array<string,string> Choice => event name.
 */
function rasb_contact_track_interests() {
	return array(
		'rent'     => 'rent',
		'class'    => 'lesson',
		'buy-used' => 'second_hand',
	);
}

/**
 * Tracking data of a sent request, from the redirect after sending
 * (?rasb_ci=rent,class&rasb_cb=scooter): interests ("rent,lesson") and the
 * bike class key ("scooter", "unsure"). Only known values; no personal data.
 *
 * @return array{interest:string,bike:string}
 */
function rasb_contact_track_data() {
	// phpcs:disable WordPress.Security.NonceVerification -- read-only, validated below.
	$names     = rasb_contact_track_interests();
	$interests = array();
	foreach ( explode( ',', sanitize_text_field( wp_unslash( $_GET['rasb_ci'] ?? '' ) ) ) as $key ) {
		$key = sanitize_key( $key );
		if ( isset( $names[ $key ] ) ) {
			$interests[] = $names[ $key ];
		}
	}
	$bike = sanitize_key( wp_unslash( $_GET['rasb_cb'] ?? '' ) );
	// phpcs:enable
	$bike = ( isset( rasb_bike_classes()[ $bike ] ) || 'unsure' === $bike ) ? $bike : '';
	return array(
		'interest' => implode( ',', array_unique( $interests ) ),
		'bike'     => $bike,
	);
}

/**
 * Country codes of the phone field (Thailand first).
 *
 * @return string[]
 */
function rasb_contact_country_codes() {
	return array( '+66', '+44', '+33', '+49', '+1', '+61', '+7', '+31', '+32', '+34', '+39', '+41', '+45', '+46', '+47', '+48', '+81', '+82', '+86', '+91', '+65', '+60', '+852', '+353', '+971', '+972' );
}

/**
 * Prints the contact form.
 */
function rasb_contact_form() {
	$status = isset( $_GET['rasb_contact'] ) ? sanitize_key( wp_unslash( $_GET['rasb_contact'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	// ?interest=licence (service links) ticks that box instead of "Renting a bike".
	$ticked = isset( $_GET['interest'] ) ? sanitize_key( wp_unslash( $_GET['interest'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$ticked = 'licence' === $ticked ? 'class' : $ticked; // Old links.
	$ticked = isset( rasb_contact_interests()[ $ticked ] ) ? $ticked : 'rent';
	?>
	<form class="contact-form" id="contact-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<div class="contact-form__head">
			<h2 class="contact-form__title"><?php esc_html_e( 'Send us a request', 'rasb' ); ?></h2>
			<p><?php esc_html_e( 'We confirm availability and price by WhatsApp or email. * required', 'rasb' ); ?></p>
		</div>

		<?php if ( 'sent' === $status ) : ?>
			<?php
			// For Google Tag Manager (main.js part 10): what was asked, never
			// who asked (no name, email, phone or message).
			$rasb_track = rasb_contact_track_data();
			?>
			<p class="notice notice--ok" id="rasb-contact-success" role="status" data-rasb-event="generate_lead_contact_form" data-rasb-interest="<?php echo esc_attr( $rasb_track['interest'] ); ?>" data-rasb-bike="<?php echo esc_attr( $rasb_track['bike'] ); ?>"><?php esc_html_e( 'Thank you! Your request has been sent. We usually answer within a few hours.', 'rasb' ); ?></p>
		<?php elseif ( 'error' === $status ) : ?>
			<p class="notice notice--error" role="alert"><?php esc_html_e( 'Sorry, the request could not be sent. Please check the fields or contact us on WhatsApp.', 'rasb' ); ?></p>
		<?php endif; ?>

		<input type="hidden" name="action" value="rasb_contact">
		<input type="hidden" name="rasb_ts" value="<?php echo esc_attr( time() ); ?>">
		<input type="hidden" name="rasb_back" value="<?php echo esc_url( get_permalink() ?: home_url( '/' ) ); ?>">

		<div class="field--hp" aria-hidden="true">
			<label for="rasb-website"><?php esc_html_e( 'Leave this empty', 'rasb' ); ?></label>
			<input type="text" id="rasb-website" name="rasb_website" tabindex="-1" autocomplete="off">
		</div>

		<fieldset class="chips">
			<legend><?php esc_html_e( 'I’m interested in', 'rasb' ); ?></legend>
			<div class="chips__list">
				<?php foreach ( rasb_contact_interests() as $rasb_value => $rasb_label ) : ?>
					<label class="chip">
						<input type="checkbox" name="rasb_interests[]" value="<?php echo esc_attr( $rasb_value ); ?>"<?php checked( $ticked, $rasb_value ); ?>>
						<?php echo esc_html( $rasb_label ); ?>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>

		<div class="form-grid">
			<div class="field">
				<label for="rasb-name"><?php esc_html_e( 'Name *', 'rasb' ); ?></label>
				<input type="text" id="rasb-name" name="rasb_name" required maxlength="100" autocomplete="name">
			</div>
			<div class="field">
				<label for="rasb-email"><?php esc_html_e( 'Email *', 'rasb' ); ?></label>
				<input type="email" id="rasb-email" name="rasb_email" required maxlength="150" autocomplete="email">
			</div>
			<div class="field">
				<label for="rasb-phone"><?php esc_html_e( 'WhatsApp / phone *', 'rasb' ); ?></label>
				<div class="field__phone">
					<select name="rasb_code" aria-label="<?php esc_attr_e( 'Country code', 'rasb' ); ?>">
						<?php foreach ( rasb_contact_country_codes() as $rasb_code ) : ?>
							<option value="<?php echo esc_attr( $rasb_code ); ?>"><?php echo esc_html( $rasb_code ); ?></option>
						<?php endforeach; ?>
					</select>
					<input type="tel" id="rasb-phone" name="rasb_phone" required maxlength="30" autocomplete="tel-national">
				</div>
			</div>
			<div class="field">
				<label for="rasb-bike"><?php esc_html_e( 'Bike', 'rasb' ); ?></label>
				<select id="rasb-bike" name="rasb_bike">
					<option value=""><?php esc_html_e( 'Not sure — recommend one', 'rasb' ); ?></option>
					<?php foreach ( array_keys( rasb_bike_classes() ) as $rasb_class ) : ?>
						<?php $rasb_from = rasb_bikes_from_price( 'day', $rasb_class ); ?>
						<option value="<?php echo esc_attr( $rasb_class ); ?>">
							<?php
							echo esc_html( rasb_bike_class_label( $rasb_class, 'one' ) );
							if ( $rasb_from ) {
								/* translators: %s: price. */
								echo esc_html( ' · ' . sprintf( __( 'from %s/day', 'rasb' ), rasb_price( $rasb_from ) ) );
							}
							?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label for="rasb-from"><?php esc_html_e( 'Pick-up date', 'rasb' ); ?></label>
				<input type="date" id="rasb-from" name="rasb_from">
			</div>
			<div class="field">
				<label for="rasb-to"><?php esc_html_e( 'Return date', 'rasb' ); ?></label>
				<input type="date" id="rasb-to" name="rasb_to">
			</div>
		</div>

		<div class="field">
			<label for="rasb-message"><?php esc_html_e( 'Message', 'rasb' ); ?> <span class="field__optional"><?php esc_html_e( '(optional)', 'rasb' ); ?></span></label>
			<textarea id="rasb-message" name="rasb_message" rows="4" maxlength="3000"></textarea>
		</div>

		<button type="submit" class="btn btn--primary btn--block btn--lg"><?php esc_html_e( 'Send request', 'rasb' ); ?></button>
	</form>
	<?php
}

/**
 * Visitor IP: Cloudflare's CF-Connecting-IP header first (the site is behind
 * Cloudflare, so REMOTE_ADDR is a Cloudflare server), then REMOTE_ADDR.
 *
 * @return string Valid IP, or '' if none.
 */
function rasb_visitor_ip() {
	foreach ( array( 'HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR' ) as $header ) {
		if ( empty( $_SERVER[ $header ] ) ) {
			continue;
		}
		$ip = filter_var( trim( wp_unslash( $_SERVER[ $header ] ) ), FILTER_VALIDATE_IP ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( $ip ) {
			return $ip;
		}
	}
	return '';
}

/**
 * A Y-m-d date from the form, or '' if missing / invalid.
 *
 * @param string $key POST key.
 * @return string
 */
function rasb_contact_date( $key ) {
	$value = sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
}

add_action( 'admin_post_nopriv_rasb_contact', 'rasb_handle_contact' );
add_action( 'admin_post_rasb_contact', 'rasb_handle_contact' );
/**
 * Validates and sends the contact form, then redirects back.
 */
function rasb_handle_contact() {
	// phpcs:disable WordPress.Security.NonceVerification -- no nonce on purpose, see file header.
	$back = isset( $_POST['rasb_back'] ) ? esc_url_raw( wp_unslash( $_POST['rasb_back'] ) ) : home_url( '/' );
	$back = wp_validate_redirect( $back, home_url( '/' ) );

	// $track: interest keys and bike class for the tracking event (no personal data).
	$redirect = static function ( $status, $track = array() ) use ( $back ) {
		wp_safe_redirect( add_query_arg( array_merge( array( 'rasb_contact' => $status ), array_map( 'rawurlencode', $track ) ), $back ) . '#contact-form' );
		exit;
	};

	// Bots fill the honeypot or submit in under 3 seconds: pretend it worked.
	$ts = isset( $_POST['rasb_ts'] ) ? (int) $_POST['rasb_ts'] : 0;
	if ( ! empty( $_POST['rasb_website'] ) || ( time() - $ts ) < 3 ) {
		$redirect( 'sent' );
	}

	$name    = sanitize_text_field( wp_unslash( $_POST['rasb_name'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['rasb_email'] ?? '' ) );
	$code    = sanitize_text_field( wp_unslash( $_POST['rasb_code'] ?? '' ) );
	$phone   = sanitize_text_field( wp_unslash( $_POST['rasb_phone'] ?? '' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['rasb_message'] ?? '' ) );
	$from    = rasb_contact_date( 'rasb_from' );
	$to_date = rasb_contact_date( 'rasb_to' );

	$bike     = sanitize_key( wp_unslash( $_POST['rasb_bike'] ?? '' ) );
	$classes  = rasb_bike_classes();
	$bike_key = isset( $classes[ $bike ] ) ? $bike : 'unsure';
	$bike     = isset( $classes[ $bike ] ) ? rasb_bike_class_label( $bike, 'one' ) : __( 'Not sure — recommend one', 'rasb' );

	$choices   = rasb_contact_interests();
	$interests = array();
	$keys      = array();
	foreach ( (array) wp_unslash( $_POST['rasb_interests'] ?? array() ) as $value ) {
		$value = sanitize_key( $value );
		if ( isset( $choices[ $value ] ) ) {
			$interests[] = $choices[ $value ];
			$keys[]      = $value;
		}
	}
	// phpcs:enable

	if ( '' === $name || ! is_email( $email ) || '' === $phone ) {
		$redirect( 'error' );
	}
	// The board contact form has a free country-code field (+66, +33, ...).
	if ( ! in_array( $code, rasb_contact_country_codes(), true ) && ! preg_match( '/^\+\d{1,4}$/', $code ) ) {
		$code = '';
	}

	// One message per 30 s per visitor (IP is hashed, never stored as-is).
	$key = 'rasb_cf_' . md5( rasb_visitor_ip() . wp_salt() );
	if ( get_transient( $key ) ) {
		$redirect( 'error' );
	}
	set_transient( $key, 1, 30 );

	/* translators: %s: visitor name. */
	$subject = sprintf( __( 'Rent A Scooter Bangkok Enquiry – %s', 'rasb' ), $name );
	$body    = implode(
		"\n",
		array(
			__( 'Interested in:', 'rasb' ) . ' ' . ( $interests ? implode( ', ', $interests ) : '-' ),
			__( 'Name:', 'rasb' ) . ' ' . $name,
			__( 'Email:', 'rasb' ) . ' ' . $email,
			__( 'WhatsApp / phone:', 'rasb' ) . ' ' . trim( $code . ' ' . $phone ),
			__( 'Bike:', 'rasb' ) . ' ' . $bike,
			__( 'Pick-up date:', 'rasb' ) . ' ' . ( '' !== $from ? $from : '-' ),
			__( 'Return date:', 'rasb' ) . ' ' . ( '' !== $to_date ? $to_date : '-' ),
			__( 'Page:', 'rasb' ) . ' ' . $back,
			'',
			'' !== $message ? $message : __( '(no message)', 'rasb' ),
		)
	);
	$headers = array( 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>' ), '', $name ) . ' <' . $email . '>' );

	if ( wp_mail( rasb_email(), $subject, $body, $headers ) ) {
		$redirect(
			'sent',
			array(
				'rasb_ci' => implode( ',', $keys ),
				'rasb_cb' => $bike_key,
			)
		);
	}
	$redirect( 'error' );
}
