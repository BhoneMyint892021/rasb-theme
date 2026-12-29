<?php
/**
 * Brand of a fleet bike: the first word of its name, lower case
 * ("Honda Click 125" → honda). Used by the brand pages (0.14.1).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * @param array<string,mixed> $bike Bike from rasb_board_bikes().
 * @return string
 */
function rasb_bike_brand( $bike ) {
	return strtolower( (string) strtok( (string) ( $bike['name'] ?? '' ), ' ' ) );
}

/**
 * Number of fleet bikes in a class (Our Scooters class pills).
 *
 * @param string $class scooter | big | city | touring.
 * @return int
 */
function rasb_fleet_count( $class ) {
	$n = 0;
	foreach ( rasb_board_bikes() as $bike ) {
		$n += ( $bike['class'] === $class ) ? 1 : 0;
	}
	return $n;
}

/**
 * Our Scooters: the bike cards of one class, from the theme's bike data
 * (rasb_board_bikes(), MRB's 22 bikes), in the board's card markup (0.14.1,
 * step 4: the list no longer comes from the design file).
 *
 * @param string $class scooter | big | city | touring.
 */
function rasb_fleet_cards( $class ) {
	$kinds = array(
		'scooter' => 'Automatic scooter',
		'big'     => 'Big scooter',
		'city'    => 'Manual bike',
		'touring' => 'Touring bike',
	);
	$money = static function ( $n ) {
		return '฿' . number_format( (int) $n );
	};
	$save  = static function ( $bike, $period ) {
		$full = $bike['day'] * ( 'week' === $period ? 7 : 30 );
		return $full > 0 ? (int) round( 100 - 100 * $bike[ $period ] / $full ) : 0;
	};
	echo '<ul class="grid">';
	foreach ( rasb_board_bikes() as $slug => $bike ) {
		if ( $bike['class'] !== $class ) {
			continue;
		}
		$url = home_url( '/product/' . $slug . '/' );
		$wa  = 'https://wa.me/' . rasb_whatsapp_number() . '?text=' . rawurlencode( "Hi! I found you on rentascooterbangkok.com.\nI would like to rent the " . $bike['name'] . '.' );
		?>
<li class="sc">
  <a class="sc__media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true"><span class="sc__cc"><?php echo esc_html( $bike['cc'] . 'cc' ); ?></span><span class="sc__floor"></span><img src="<?php echo esc_url( content_url( '/uploads/' . $bike['photo'] ) ); ?>" alt="<?php echo esc_attr( $bike['name'] ); ?>" loading="lazy" data-no-translation></a>
  <div class="sc__body">
    <p class="sc__kind"><?php echo esc_html( $kinds[ $class ] ?? '' ); ?></p>
    <h3 class="sc__name" data-no-translation><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $bike['name'] ); ?></a></h3>
    <p class="sc__price" data-day="<?php echo esc_attr( $money( $bike['day'] ) ); ?>" data-week="<?php echo esc_attr( $money( $bike['week'] ) ); ?>" data-month="<?php echo esc_attr( $money( $bike['month'] ) ); ?>" data-sw="<?php echo esc_attr( $save( $bike, 'week' ) ); ?>" data-sm="<?php echo esc_attr( $save( $bike, 'month' ) ); ?>"><b><?php echo esc_html( $money( $bike['day'] ) ); ?></b> <span>/ day</span> <em hidden></em></p>
    <p class="sc__dep">Deposit <?php echo esc_html( $money( $bike['deposit'] ) ); ?> · 2 helmets free</p>
    <div class="sc__act"><a class="btn btn-wa" href="<?php echo esc_url( $wa ); ?>">Book</a><a class="btn sc__det" href="<?php echo esc_url( $url ); ?>">Details</a></div>
  </div>
</li>
		<?php
	}
	echo '</ul>';
}
