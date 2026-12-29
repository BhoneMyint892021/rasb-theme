<?php
/**
 * Fleet "Pick your ride" (approved design): eyebrow "Our Motorcycles" (a
 * line of the old homepage text), the Day / Week / Month switch, the class
 * tabs in the design order (big scooters first) plus "All bikes", the bike
 * cards and "See all our motorcycles" (the section ends there: the old
 * bike list "Bike types" was removed with the client's OK, 23 Nov 2026).
 *
 * Without JavaScript every class is listed one after the other with its
 * title (prices per day). main.js turns the groups into tabs. Links like
 * /#fleet-touring open the matching tab (used in the footer).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_groups = rasb_get_bikes_by_class();
$rasb_labels = rasb_bike_classes();
?>
<section class="section fleet" id="fleet" aria-labelledby="fleet-title">
	<div class="container">
		<div class="section-head">
			<div>
				<p class="eyebrow"><?php echo esc_html( rasb_old_text_moved( 'fleet_eyebrow', 'title', __( 'Our Motorcycles', 'rasb' ) ) ); ?></p>
				<h2 class="section-title" id="fleet-title"><?php esc_html_e( 'Pick your ride', 'rasb' ); ?></h2>
			</div>
			<?php if ( $rasb_groups ) : ?>
				<div class="period js-only" role="group" aria-label="<?php esc_attr_e( 'Rental period', 'rasb' ); ?>">
					<?php
					$rasb_periods = array(
						'day'   => array( __( 'Day', 'rasb' ), __( 'Day', 'rasb' ) ),
						'week'  => array( __( 'Week', 'rasb' ), __( 'Week', 'rasb' ) ),
						'month' => array( __( 'Month', 'rasb' ), __( 'Month', 'rasb' ) ),
					);
					foreach ( $rasb_periods as $rasb_key => $rasb_period ) :
						?>
						<button type="button" class="period__btn" data-period="<?php echo esc_attr( $rasb_key ); ?>" aria-pressed="<?php echo 'day' === $rasb_key ? 'true' : 'false'; ?>">
							<?php echo esc_html( $rasb_period[0] ); ?>
						</button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( ! $rasb_groups ) : ?>
			<?php if ( current_user_can( 'edit_pages' ) ) : ?>
				<p class="notice"><?php esc_html_e( 'No bikes yet: run Tools > RASB tools, or edit a bike page, choose the "Bike page" template and fill in the Bike fields.', 'rasb' ); ?></p>
			<?php endif; ?>
		<?php else : ?>
			<div class="tabs js-only" role="tablist" aria-label="<?php esc_attr_e( 'Bike classes', 'rasb' ); ?>">
				<?php $rasb_first = true; ?>
				<?php foreach ( $rasb_groups as $rasb_class => $rasb_list ) : ?>
					<button class="tabs__tab" type="button" role="tab" id="tab-<?php echo esc_attr( $rasb_class ); ?>" data-class="<?php echo esc_attr( $rasb_class ); ?>" aria-controls="panel-<?php echo esc_attr( $rasb_class ); ?>" aria-selected="<?php echo $rasb_first ? 'true' : 'false'; ?>" tabindex="<?php echo $rasb_first ? '0' : '-1'; ?>">
						<span class="tabs__text">
							<span class="hide-mobile"><?php echo esc_html( $rasb_labels[ $rasb_class ] ); ?></span>
							<span class="hide-desktop"><?php echo esc_html( rasb_bike_class_label( $rasb_class, 'short' ) ); ?></span>
							<small class="tabs__sub"><?php echo esc_html( rasb_bike_class_line( $rasb_class ) ); ?></small>
						</span>
						<?php // 0.9.14 (client, 27 Nov 2026): no count per class; only "All bikes" shows the total. ?>
					</button>
					<?php $rasb_first = false; ?>
				<?php endforeach; ?>
				<?php
				$rasb_all_ids = array();
				foreach ( array_keys( $rasb_groups ) as $rasb_class ) {
					$rasb_all_ids[] = 'panel-' . $rasb_class;
				}
				?>
				<button class="tabs__tab" type="button" role="tab" id="tab-all" data-class="all" aria-controls="<?php echo esc_attr( implode( ' ', $rasb_all_ids ) ); ?>" aria-selected="false" tabindex="-1">
					<span class="tabs__text"><?php esc_html_e( 'All bikes', 'rasb' ); ?></span>
					<span class="tabs__count hide-mobile"><?php echo esc_html( array_sum( array_map( 'count', $rasb_groups ) ) ); ?></span>
				</button>
			</div>

			<?php $rasb_first = true; ?>
			<?php foreach ( $rasb_groups as $rasb_class => $rasb_list ) : ?>
				<div class="fleet__panel" role="tabpanel" id="panel-<?php echo esc_attr( $rasb_class ); ?>" aria-labelledby="tab-<?php echo esc_attr( $rasb_class ); ?>" data-panel<?php echo $rasb_first ? '' : ' data-inactive'; ?>>
					<?php // Class heading: shown without JS and on the "All bikes" tab (main.js adds .is-all). ?>
					<h3 class="fleet__group-title no-js-only">
						<span class="fleet__group-name"><?php echo esc_html( $rasb_labels[ $rasb_class ] ); ?></span>
						<span class="fleet__group-count"><?php echo esc_html( count( $rasb_list ) ); ?></span>
						<small class="fleet__group-line"><?php echo esc_html( rasb_bike_class_line( $rasb_class ) ); ?></small>
					</h3>
					<ul class="bike-grid" role="list">
						<?php
						foreach ( $rasb_list as $rasb_bike ) {
							get_template_part( 'template-parts/bike-card', null, array( 'bike' => $rasb_bike ) );
						}
						?>
					</ul>
				</div>
				<?php $rasb_first = false; ?>
			<?php endforeach; ?>
			<p class="fleet__all"><a class="link-arrow" href="<?php echo esc_url( rasb_fleet_page_url() ); ?>"><?php esc_html_e( 'See all our motorcycles', 'rasb' ); ?> <?php echo rasb_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></p>
		<?php endif; ?>
	</div>
</section>
