<?php
/**
 * "How it works: Book, pick up, ride" (text on the left, 4 numbered steps).
 * Used on the homepage and the Services page; the Second-hand page passes
 * its own texts ("How buying works").
 *
 * @package RASB
 *
 * @var array $args {
 *     Optional. Defaults = the rental steps.
 *
 *     @type string     $id      Section id (anchor).
 *     @type string     $eyebrow Eyebrow.
 *     @type string     $title   Title.
 *     @type string     $text    Text under the title ('' = none).
 *     @type string[][] $steps   [title, text] pairs.
 *     @type string     $after   Template part printed under the steps
 *                               (homepage: 'template-parts/accessories-payment').
 * }
 */

defined( 'ABSPATH' ) || exit;

$rasb_args = wp_parse_args(
	$args ?? array(),
	array(
		'id'      => 'how',
		'after'   => '',
		'layout'  => '', // 'cards': centred title, steps as cards (homepage).
		'eyebrow' => __( 'How it works', 'rasb' ),
		'title'   => __( 'Book, pick up, ride', 'rasb' ),
		/* translators: %s: ways to pay ("cash, bank transfer, Visa, Mastercard, Wise, Revolut or crypto"). */
		'text'    => sprintf( __( 'Pay by %s. Staying a month or more? Call or message us first and we’ll hold a bike for you.', 'rasb' ), rasb_payment( 'sentence' ) ),
		'steps'   => array(
			array( __( 'Choose your bike', 'rasb' ), __( 'Pick a model above, or tell us your trip and we will suggest one.', 'rasb' ) ),
			/* translators: %s: opening hours. */
			array( __( 'Book on WhatsApp', 'rasb' ), sprintf( __( 'Send your dates. Our team replies Mon–Sat %s, the night bot evenings and Sundays.', 'rasb' ), rasb_contact( 'rasb_hours' ) ) ),
			array( __( 'Pick up at Sukhumvit 26', 'rasb' ), __( 'Bring your passport (we only take a copy) and the deposit (from ฿2,000). Two helmets and a phone holder are free; kids’ helmets and raincoats on request.', 'rasb' ) ),
			array( __( 'Ride and return', 'rasb' ), __( 'Bring it back on the agreed date. Monthly riders can extend easily.', 'rasb' ) ),
		),
	)
);
$rasb_title_id = $rasb_args['id'] . '-title';
?>
<section class="section how<?php echo 'cards' === $rasb_args['layout'] ? ' how--cards' : ''; ?>" id="<?php echo esc_attr( $rasb_args['id'] ); ?>" aria-labelledby="<?php echo esc_attr( $rasb_title_id ); ?>">
	<div class="container how__grid">
		<div class="how__intro">
			<?php if ( '' !== $rasb_args['eyebrow'] ) : ?>
				<p class="eyebrow"><?php echo esc_html( $rasb_args['eyebrow'] ); ?></p>
			<?php endif; ?>
			<h2 class="section-title section-title--md" id="<?php echo esc_attr( $rasb_title_id ); ?>"><?php echo esc_html( $rasb_args['title'] ); ?></h2>
			<?php if ( '' !== $rasb_args['text'] ) : ?>
				<p class="how__text"><?php echo esc_html( $rasb_args['text'] ); ?></p>
			<?php endif; ?>
		</div>
		<ol class="how__steps" role="list">
			<?php foreach ( $rasb_args['steps'] as $rasb_i => $rasb_step ) : ?>
				<li class="step">
					<span class="step__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $rasb_i + 1 ) ); ?></span>
					<div>
						<h3 class="step__title"><?php echo esc_html( $rasb_step[0] ); ?></h3>
						<p class="step__text"><?php echo esc_html( $rasb_step[1] ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php
		if ( '' !== $rasb_args['after'] ) {
			get_template_part( $rasb_args['after'] );
		}
		?>
	</div>
</section>
