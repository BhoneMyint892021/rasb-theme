<?php
/**
 * Riding lesson prices (Appearance > Customize > "Riding lessons"):
 * private 1-on-1 lessons, bike and helmet included, automatic or manual:
 * 1 hour, the 3-hour package and the price per hour from the 4th hour.
 *
 * Shown on the driving class page (/motorbike-driving-class-in-bangkok/,
 * rasb_lesson_prices_block(), right after the hero), as "from ฿1,500 /
 * hour" on the Services page card "Riding lessons & test prep", and in the
 * FAQ answer "How much is a riding lesson?" (Update FAQ answers). The
 * "Book a lesson on WhatsApp" buttons send whatsapp_click with
 * click_location "lesson_prices" (data-rasb-location).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Slug of the driving class page. */
define( 'RASB_LESSON_SLUG', 'scooter-driving-lessons-in-bangkok' ); // RASB: Scooter Driving Lessons.

/**
 * The price fields: key => [default, label].
 *
 * @return array<string,array{0:int,1:string}>
 */
function rasb_lesson_fields() {
	return array(
		'rasb_lesson_auto_1h'     => array( 1500, __( 'Automatic: 1 hour (THB)', 'rasb' ) ),
		'rasb_lesson_auto_3h'     => array( 3600, __( 'Automatic: 3-hour package (THB)', 'rasb' ) ),
		'rasb_lesson_auto_more'   => array( 1200, __( 'Automatic: per hour from the 4th hour (THB)', 'rasb' ) ),
		'rasb_lesson_manual_1h'   => array( 1800, __( 'Manual: 1 hour (THB)', 'rasb' ) ),
		'rasb_lesson_manual_3h'   => array( 4500, __( 'Manual: 3-hour package (THB)', 'rasb' ) ),
		'rasb_lesson_manual_more' => array( 1500, __( 'Manual: per hour from the 4th hour (THB)', 'rasb' ) ),
	);
}

/**
 * One lesson price (Customizer value or default).
 *
 * @param string $type auto|manual.
 * @param string $what 1h|3h|more.
 * @return float
 */
function rasb_lesson_price( $type, $what ) {
	$key    = 'rasb_lesson_' . ( 'manual' === $type ? 'manual' : 'auto' ) . '_' . $what;
	$fields = rasb_lesson_fields();
	$value  = get_theme_mod( $key, $fields[ $key ][0] ?? 0 );
	$value  = is_numeric( $value ) ? (float) $value : (float) ( $fields[ $key ][0] ?? 0 );
	return max( 0, $value );
}

/**
 * FAQ answer "How much is a riding lesson?", from the prices (English: the
 * FAQ page text is English, TranslatePress translates it).
 *
 * @return string
 */
function rasb_lesson_faq_answer() {
	return sprintf(
		'Automatic: %1$s for 1 hour or %2$s for 3 hours. Manual: %3$s for 1 hour or %4$s for 3 hours. Extra hours after that cost %5$s (automatic) or %6$s (manual).',
		rasb_price( rasb_lesson_price( 'auto', '1h' ) ),
		rasb_price( rasb_lesson_price( 'auto', '3h' ) ),
		rasb_price( rasb_lesson_price( 'manual', '1h' ) ),
		rasb_price( rasb_lesson_price( 'manual', '3h' ) ),
		rasb_price( rasb_lesson_price( 'auto', 'more' ) ),
		rasb_price( rasb_lesson_price( 'manual', 'more' ) )
	);
}

/**
 * The same answer in Thai (Thai glossary).
 *
 * @return string
 */
function rasb_lesson_faq_answer_thai() {
	return sprintf(
		'เกียร์ออโต้: %1$s ต่อ 1 ชั่วโมง หรือ %2$s ต่อ 3 ชั่วโมง เกียร์ธรรมดา: %3$s ต่อ 1 ชั่วโมง หรือ %4$s ต่อ 3 ชั่วโมง ชั่วโมงต่อจากนั้น %5$s (เกียร์ออโต้) หรือ %6$s (เกียร์ธรรมดา)',
		rasb_price( rasb_lesson_price( 'auto', '1h' ) ),
		rasb_price( rasb_lesson_price( 'auto', '3h' ) ),
		rasb_price( rasb_lesson_price( 'manual', '1h' ) ),
		rasb_price( rasb_lesson_price( 'manual', '3h' ) ),
		rasb_price( rasb_lesson_price( 'auto', 'more' ) ),
		rasb_price( rasb_lesson_price( 'manual', 'more' ) )
	);
}

/**
 * Hero lead of the driving class page while its "Hero text" field is empty
 * (instead of the first sentence of the old text, "How and where can I
 * learn to drive a motorbike, sulky, bike, or cruiser?…").
 *
 * @return string
 */
function rasb_lesson_lead() {
	return __( 'Private 1-on-1 riding lessons in Bangkok, on automatic or manual bikes. Learn the basics or get ready for your practical riding test.', 'rasb' );
}

/**
 * Prints the lesson price block (driving class page).
 */
function rasb_lesson_prices_block() {
	$types = array(
		'auto'   => array( __( 'Automatic motorbike', 'rasb' ), 'automatic' ),
		'manual' => array( __( 'Manual motorbike', 'rasb' ), 'manual' ),
	);
	?>
	<section class="container lesson-prices" aria-labelledby="lesson-prices-title">
		<p class="eyebrow"><?php esc_html_e( 'Riding lessons', 'rasb' ); ?></p>
		<h2 class="section-title section-title--sm" id="lesson-prices-title"><?php esc_html_e( 'Lesson prices', 'rasb' ); ?></h2>
		<p class="lesson-prices__lead"><?php esc_html_e( 'Private 1-on-1 riding lessons, bike and helmet included.', 'rasb' ); ?></p>
		<ul class="lesson-cards" role="list">
			<?php foreach ( $types as $rasb_type => $rasb_info ) : ?>
				<?php
				$rasb_1h   = rasb_lesson_price( $rasb_type, '1h' );
				$rasb_3h   = rasb_lesson_price( $rasb_type, '3h' );
				$rasb_more = rasb_lesson_price( $rasb_type, 'more' );
				// WhatsApp message: the greeting, then English (the team reads English).
				$rasb_message = rasb_whatsapp_greeting() . "\nI'd like to book a riding lesson (" . $rasb_info[1] . ').';
				?>
				<li class="lesson-card card">
					<h3 class="lesson-card__title"><?php echo esc_html( $rasb_info[0] ); ?></h3>
					<ul class="lesson-card__rows" role="list">
						<li class="lesson-card__row">
							<span><?php esc_html_e( '1 hour', 'rasb' ); ?></span>
							<b><?php echo rasb_nt( esc_html( rasb_price( $rasb_1h ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped. ?></b>
						</li>
						<li class="lesson-card__row lesson-card__row--best">
							<span>
								<?php esc_html_e( '3-hour package', 'rasb' ); ?>
								<em class="lesson-card__badge"><?php esc_html_e( 'Best value', 'rasb' ); ?></em>
								<small>
									<?php
									/* translators: %s: price per hour. */
									echo esc_html( sprintf( __( '%s / hour', 'rasb' ), rasb_price( round( $rasb_3h / 3 ) ) ) );
									?>
								</small>
							</span>
							<b><?php echo rasb_nt( esc_html( rasb_price( $rasb_3h ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped. ?></b>
						</li>
						<li class="lesson-card__row">
							<span><?php esc_html_e( 'From the 4th hour', 'rasb' ); ?></span>
							<b><?php echo rasb_nt( esc_html( rasb_price( $rasb_more ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped. ?><span class="lesson-card__unit"><?php esc_html_e( '/ hour', 'rasb' ); ?></span></b>
						</li>
					</ul>
					<a class="btn btn--primary btn--block" data-rasb-location="lesson_prices" href="<?php echo esc_attr( rasb_whatsapp_url( $rasb_message ) ); ?>" target="_blank" rel="noopener">
						<?php echo rasb_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php esc_html_e( 'Book a lesson on WhatsApp', 'rasb' ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="lesson-prices__note"><?php esc_html_e( 'Private 1-on-1 lessons. Bike and helmet included. We help you prepare for the practical riding test; we don’t handle licence applications.', 'rasb' ); ?></p>
	</section>
	<?php
}

add_action( 'customize_register', 'rasb_lesson_customize' );
/**
 * Customizer section "Riding lessons".
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function rasb_lesson_customize( $wp_customize ) {
	$wp_customize->add_section(
		'rasb_lessons',
		array(
			'title'       => __( 'Riding lessons', 'rasb' ),
			'description' => __( 'Private 1-on-1 riding lessons, bike and helmet included. Prices in baht, numbers only. Shown on the driving class page, the Services page card and the FAQ answer (Tools → RASB tools → Update FAQ answers writes the new prices into the FAQ page).', 'rasb' ),
			'priority'    => 34,
		)
	);
	foreach ( rasb_lesson_fields() as $key => $field ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $field[0],
				'sanitize_callback' => 'absint',
			)
		);
		$wp_customize->add_control(
			$key,
			array(
				'label'   => $field[1],
				'section' => 'rasb_lessons',
				'type'    => 'number',
			)
		);
	}
}
