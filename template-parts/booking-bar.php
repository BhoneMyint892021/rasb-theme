<?php
/**
 * Homepage booking bar (one row on desktop): bike type, pick-up, return,
 * "Check availability". main.js builds the WhatsApp message (bike type,
 * dates, number of days) exactly like the bike page booking box.
 *
 * Without JavaScript the form still opens WhatsApp with a general message:
 * only the hidden "text" input has a name.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_groups = rasb_get_bikes_by_class();
if ( ! $rasb_groups ) { // No bikes yet: offer every class.
	$rasb_groups = array_fill_keys( array_keys( rasb_bike_classes() ), array() );
}
?>
<form class="booking-bar" id="book" data-rasb-location="hero" action="<?php echo esc_attr( 'https://wa.me/' . rasb_whatsapp_number() ); ?>" method="get" target="_blank" data-booking>
	<input type="hidden" name="text" value="<?php echo esc_attr( rasb_bike_whatsapp_message() ); ?>" data-text>

	<div class="field field--type">
		<label for="book-bike"><?php esc_html_e( 'Bike type', 'rasb' ); ?></label>
		<select id="book-bike" data-field="bike">
			<?php foreach ( array_keys( $rasb_groups ) as $rasb_class ) : ?>
				<?php
				$rasb_one  = rasb_bike_class_label( $rasb_class, 'one' );
				$rasb_from = rasb_bikes_from_price( 'day', $rasb_class );
				?>
				<option value="<?php echo esc_attr( $rasb_class ); ?>" data-name="<?php echo esc_attr( $rasb_one ); ?>">
					<?php
					echo esc_html( $rasb_one );
					if ( $rasb_from ) {
						/* translators: %s: price. */
						echo esc_html( ' — ' . sprintf( __( 'from %s', 'rasb' ), rasb_price( $rasb_from ) ) );
					}
					?>
				</option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="booking-bar__dates">
		<div class="field">
			<label for="book-from"><?php esc_html_e( 'Pick-up', 'rasb' ); ?></label>
			<input type="date" id="book-from" data-field="from" required>
		</div>
		<div class="field">
			<label for="book-to"><?php esc_html_e( 'Return', 'rasb' ); ?></label>
			<input type="date" id="book-to" data-field="to" required>
		</div>
	</div>

	<button type="submit" class="btn btn--primary booking-bar__submit"><?php esc_html_e( 'Check availability', 'rasb' ); ?></button>
	<p class="booking__error" data-error role="alert" hidden></p>
	<p class="booking-bar__note">
		<?php
		/* translators: %s: opening hours. */
		echo esc_html( sprintf( __( 'Opens WhatsApp with your bike and dates. Our team answers Mon–Sat %s, the night bot takes bookings evenings and Sundays.', 'rasb' ), rasb_contact( 'rasb_hours' ) ) );
		?>
	</p>
</form>
