<?php
/**
 * Dark hero of the inner pages (category and standard pages): breadcrumb,
 * yellow pill, H1, lead, chips, and an image on the right when there is one.
 *
 * @package RASB
 *
 * @var array $args {
 *     @type array  $crumbs   Breadcrumb items after "Home": [label, url].
 *     @type string $pill     Pill text (eyebrow). Empty = none.
 *     @type string $title    H1.
 *     @type string $lead     Text under the H1.
 *     @type string $lead_html The lead as escaped HTML (with a link); used instead of $lead.
 *     @type array  $chips    Chip texts.
 *     @type int    $image_id Attachment ID for the right panel.
 *     @type string $image    Image URL when there is no attachment.
 *     @type bool   $bike     The image is a bike photo: shown whole on a
 *                            white card (category pages), not as a cover.
 *     @type bool   $rating   Show the "★ 4.8 · 741 Google reviews" line.
 *     @type string $image_html Ready <img> for the right panel (theme file
 *                              with srcset, e.g. the Automatic scooters
 *                              shop photo); used when there is no image_id.
 *     @type string $background Ready <img> covering the whole hero behind the
 *                              text, under the dark overlay (Why choose us:
 *                              the shop banner). Never lazy.
 * }
 */

defined( 'ABSPATH' ) || exit;

$rasb_args  = wp_parse_args(
	$args,
	array(
		'crumbs'     => array(),
		'pill'       => '',
		'title'      => '',
		'lead'       => '',
		'lead_html'  => '',
		'chips'      => array(),
		'image_id'   => 0,
		'image'      => '',
		'bike'       => false,
		'rating'     => false,
		'image_html' => '',
		'background' => '',
	)
);
$rasb_bg    = '' !== $rasb_args['background'];
$rasb_media = ! $rasb_bg && ( $rasb_args['image_id'] || '' !== $rasb_args['image'] || '' !== $rasb_args['image_html'] );
?>
<section class="page-hero<?php echo $rasb_media ? ' has-media' : ''; ?><?php echo $rasb_media && $rasb_args['bike'] ? ' page-hero--bike' : ''; ?><?php echo $rasb_bg ? ' page-hero--bg' : ''; ?>" aria-labelledby="page-title">
	<?php if ( $rasb_bg ) : ?>
		<div class="page-hero__bg" aria-hidden="true">
			<?php echo $rasb_args['background']; // phpcs:ignore WordPress.Security.EscapeOutput -- built by rasb_shop_img(). ?>
		</div>
	<?php elseif ( $rasb_media && $rasb_args['bike'] ) : ?>
		<div class="page-hero__media page-hero__media--bike" aria-hidden="true">
			<div class="page-hero__bike">
				<span class="bike-card__floor"></span>
				<?php
				echo wp_get_attachment_image(
					$rasb_args['image_id'],
					'large',
					false,
					array(
						'alt'           => '',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'sizes'         => '(min-width: 900px) 420px, 92vw',
						'style'         => rasb_image_max_style( $rasb_args['image_id'] ),
					)
				);
				?>
			</div>
		</div>
	<?php elseif ( $rasb_media ) : ?>
		<div class="page-hero__media" aria-hidden="true">
			<?php
			if ( $rasb_args['image_id'] ) {
				echo wp_get_attachment_image(
					$rasb_args['image_id'],
					'large',
					false,
					array(
						'alt'           => '',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'sizes'         => '(min-width: 900px) 38vw, 92vw',
					)
				);
			} elseif ( '' !== $rasb_args['image_html'] ) {
				echo $rasb_args['image_html']; // phpcs:ignore WordPress.Security.EscapeOutput -- built by rasb_theme_img().
			} else {
				printf( '<img src="%s" alt="" fetchpriority="high">', esc_url( $rasb_args['image'] ) );
			}
			?>
		</div>
	<?php endif; ?>
	<div class="container page-hero__inner">
		<?php rasb_breadcrumbs( $rasb_args['crumbs'], 'breadcrumbs--dark' ); ?>
		<?php if ( '' !== $rasb_args['pill'] ) : ?>
			<p class="pill"><?php echo esc_html( $rasb_args['pill'] ); ?></p>
		<?php endif; ?>
		<h1 class="page-hero__title" id="page-title"><?php echo esc_html( $rasb_args['title'] ); ?></h1>
		<?php if ( '' !== $rasb_args['lead_html'] ) : ?>
			<p class="page-hero__lead"><?php echo $rasb_args['lead_html']; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the caller (rasb_manual_bikes_lead()). ?></p>
		<?php elseif ( '' !== $rasb_args['lead'] ) : ?>
			<p class="page-hero__lead"><?php echo esc_html( $rasb_args['lead'] ); ?></p>
		<?php endif; ?>
		<?php if ( $rasb_args['chips'] ) : ?>
			<ul class="chips-row" role="list">
				<?php foreach ( $rasb_args['chips'] as $rasb_chip ) : ?>
					<li><?php echo esc_html( $rasb_chip ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php
		if ( $rasb_args['rating'] ) {
			rasb_rating_line( 'rating-line--dark', true );
		}
		?>
	</div>
</section>
