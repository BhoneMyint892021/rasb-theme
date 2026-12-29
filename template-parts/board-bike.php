<?php
/**
 * Bike page (WooCommerce product, /product/<bike>/) in the RASB design
 * (board 05-bike-honda-click-v2.html, WooCommerce Option A: no cart, no
 * shop price, the theme's bike design on the old product URL).
 *
 * - Fleet bike (rasb_board_bikes()): H1 = bike name, gallery (the product's
 *   photos), day / week / month prices, booking box (dates → WhatsApp with
 *   a price estimate, event booking_start), old description word for word
 *   (short description + description), "Additional information" (the old
 *   product attributes word for word + engine, deposit, included), similar
 *   bikes.
 * - Retired bike (not in the 22): "Not available right now", no prices, no
 *   Book button, old description kept (the project rules 3).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_post  = get_queried_object();
$rasb_slug  = $rasb_post ? $rasb_post->post_name : '';
$rasb_bikes = rasb_board_bikes();
$rasb_bike  = $rasb_bikes[ $rasb_slug ] ?? null;
$rasb_name  = $rasb_bike ? $rasb_bike['name'] : get_the_title( $rasb_post );
$rasb_types = array(
	'scooter' => 'Automatic scooter',
	'big'     => 'Big scooter',
	'city'    => 'Manual bike',
	'touring' => 'Touring bike',
);
// Words in fr, de, ar, it, es, ja written by the theme (client, 16 Dec 2026: no machine run before
// launch). English and Thai keep their text (Thai through the Thai glossary).
$rasb_w  = function_exists( 'rasb_card_words' ) ? rasb_card_words() : array();
$rasb_ok = isset( $rasb_w['book-the'] );
$rasb_wd = static function ( $key, $en ) use ( $rasb_w, $rasb_ok ) {
	return ( $rasb_ok && isset( $rasb_w[ $key ] ) ) ? $rasb_w[ $key ] : $en;
};
$rasb_nt = $rasb_ok ? ' data-no-translation' : '';
foreach ( array( 'scooter', 'big', 'city', 'touring' ) as $rasb_k ) {
	$rasb_types[ $rasb_k ] = $rasb_wd( 'one-' . $rasb_k, $rasb_types[ $rasb_k ] );
}
$rasb_type  = $rasb_bike ? $rasb_types[ $rasb_bike['class'] ] : '';
$rasb_money = static function ( $n ) {
	return '฿' . number_format_i18n( (int) $n );
};
$rasb_save  = static function ( $bike, $period ) {
	$days = 'week' === $period ? 7 : 30;
	$full = $bike['day'] * $days;
	return $full > 0 ? (int) round( 100 - 100 * $bike[ $period ] / $full ) : 0;
};

// Photos: the product's main photo + its gallery.
$rasb_photos = array();
$rasb_thumb  = (int) get_post_thumbnail_id( $rasb_post );
if ( $rasb_thumb ) {
	$rasb_photos[] = $rasb_thumb;
}
foreach ( array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $rasb_post->ID, '_product_image_gallery', true ) ) ) ) as $rasb_img ) {
	if ( ! in_array( $rasb_img, $rasb_photos, true ) ) {
		$rasb_photos[] = $rasb_img;
	}
}
// Fleet bikes: the new photos (side + front, same size, developer 8 Dec 2026) instead of the old product photos.
// Each entry: [ full URL, thumbnail URL ].
$rasb_gallery = array();
if ( $rasb_bike && false !== strpos( $rasb_bike['photo'], '-side.webp' ) ) {
	foreach ( array( $rasb_bike['photo'], str_replace( '-side.webp', '-front.webp', $rasb_bike['photo'] ) ) as $rasb_file ) {
		$rasb_gallery[] = array( content_url( '/uploads/' . $rasb_file ), content_url( '/uploads/' . $rasb_file ) );
	}
} else {
	foreach ( $rasb_photos as $rasb_img ) {
		$rasb_gallery[] = array( (string) wp_get_attachment_image_url( $rasb_img, 'large' ), (string) wp_get_attachment_image_url( $rasb_img, 'thumbnail' ) );
	}
}
$rasb_main = $rasb_gallery ? $rasb_gallery[0][0] : ( $rasb_bike ? content_url( '/uploads/' . $rasb_bike['photo'] ) : '' );

// Brand (product category), like the old page ("Category: Honda").
$rasb_cats = get_the_terms( $rasb_post, 'product_cat' );
$rasb_cat  = ( $rasb_cats && ! is_wp_error( $rasb_cats ) ) ? $rasb_cats[0] : null;

// Old product attributes ("Additional information"), word for word.
$rasb_attrs = array();
foreach ( (array) get_post_meta( $rasb_post->ID, '_product_attributes', true ) as $rasb_attr ) {
	if ( empty( $rasb_attr['name'] ) ) {
		continue;
	}
	if ( ! empty( $rasb_attr['is_taxonomy'] ) ) {
		$rasb_terms = get_the_terms( $rasb_post, $rasb_attr['name'] );
		$rasb_value = ( $rasb_terms && ! is_wp_error( $rasb_terms ) ) ? implode( ', ', wp_list_pluck( $rasb_terms, 'name' ) ) : '';
		$rasb_label = function_exists( 'wc_attribute_label' ) ? wc_attribute_label( $rasb_attr['name'] ) : $rasb_attr['name'];
	} else {
		$rasb_value = implode( ', ', array_map( 'trim', explode( '|', (string) $rasb_attr['value'] ) ) );
		$rasb_label = $rasb_attr['name'];
	}
	if ( '' !== $rasb_value ) {
		$rasb_attrs[ $rasb_label ] = $rasb_value;
	}
}

$rasb_short = trim( (string) $rasb_post->post_excerpt );
$rasb_long  = trim( (string) $rasb_post->post_content );
$rasb_wa    = 'https://wa.me/' . rasb_whatsapp_number() . '?text=' . rawurlencode( "Hi! I found you on rentascooterbangkok.com.\nI would like to rent the " . $rasb_name . '.' );
?>
<section style="background:linear-gradient(180deg,var(--blue-wash),#fff);padding:28px 0 72px">
	<div class="wrap" style="display:flex;flex-direction:column;gap:22px">
		<nav class="crumb" aria-label="Breadcrumb" style="color:var(--muted)">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:var(--blue)"><?php esc_html_e( 'Home', 'rasb' ); ?></a> <span>/</span>
			<a href="<?php echo esc_url( rasb_board_url( 'fleet' ) ); ?>" style="color:var(--blue)"><?php esc_html_e( 'Our Scooters', 'rasb' ); ?></a> <span>/</span>
			<?php if ( $rasb_cat ) : ?>
				<a href="<?php echo esc_url( get_term_link( $rasb_cat ) ); ?>" style="color:var(--blue)" data-no-translation><?php echo esc_html( $rasb_cat->name ); ?></a> <span>/</span>
			<?php endif; ?>
			<span data-no-translation><?php echo esc_html( $rasb_name ); ?></span>
		</nav>
		<div class="bike-top">
			<div style="display:flex;flex-direction:column;gap:14px">
				<div class="fx__main" style="grid-template-rows:auto">
					<div class="fx__stage bike-stage<?php echo $rasb_bike ? '' : ' bike-stage--off'; ?>">
						<?php if ( $rasb_bike ) : ?>
							<span class="fx__cc"><?php echo esc_html( $rasb_bike['cc'] . 'cc' ); ?></span><span class="fx__type"<?php echo $rasb_nt; // phpcs:ignore ?>><?php echo esc_html( $rasb_type ); ?></span>
						<?php else : ?>
							<span class="fx__type">Not available right now</span>
						<?php endif; ?>
						<?php if ( $rasb_main ) : ?>
							<img id="bike-main" class="no-lazyload" src="<?php echo esc_url( $rasb_main ); ?>"<?php echo rasb_lcp_img_attrs( $rasb_main, RASB_LCP_BIKE_SIZES ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rasb_lcp_img_attrs(). ?> alt="<?php echo esc_attr( $rasb_name ); ?>" data-no-translation>
						<?php endif; ?>
					</div>
				</div>
				<?php if ( count( $rasb_gallery ) > 1 ) : ?>
					<div class="bike-thumbs">
						<?php foreach ( $rasb_gallery as $rasb_i => $rasb_img ) : ?>
							<button type="button" class="fx__it<?php echo 0 === $rasb_i ? ' on' : ''; ?>" data-full="<?php echo esc_url( $rasb_img[0] ); ?>" style="grid-template-columns:1fr;padding:6px" aria-label="<?php echo esc_attr( sprintf( 'Photo %d', $rasb_i + 1 ) ); ?>">
								<span class="fx__thumb" style="width:100%;height:96px"><img src="<?php echo esc_url( $rasb_img[1] ); ?>" alt="" style="max-height:88px" loading="lazy"></span>
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<div style="display:flex;flex-direction:column;gap:18px">
				<?php if ( $rasb_cat ) : ?>
					<span class="eyebrow"<?php echo $rasb_nt; // phpcs:ignore ?>><?php echo esc_html( sprintf( $rasb_wd( 'b-cat', 'Category: %s' ), $rasb_cat->name ) ); ?></span>
				<?php endif; ?>
				<h1 class="h" style="font-size:64px" data-no-translation><?php echo esc_html( $rasb_name ); ?></h1>

				<?php if ( $rasb_bike ) : ?>
					<div class="bike-price" data-day="<?php echo esc_attr( $rasb_money( $rasb_bike['day'] ) ); ?>" data-week="<?php echo esc_attr( $rasb_money( $rasb_bike['week'] ) ); ?>" data-month="<?php echo esc_attr( $rasb_money( $rasb_bike['month'] ) ); ?>" data-sw="<?php echo esc_attr( $rasb_save( $rasb_bike, 'week' ) ); ?>" data-sm="<?php echo esc_attr( $rasb_save( $rasb_bike, 'month' ) ); ?>" data-u-day="<?php echo esc_attr( $rasb_wd( 'u-day', '/ day' ) ); ?>" data-u-week="<?php echo esc_attr( $rasb_wd( 'u-week', '/ week' ) ); ?>" data-u-month="<?php echo esc_attr( $rasb_wd( 'u-month', '/ month' ) ); ?>" data-save="<?php echo esc_attr( str_replace( '%%', '%', $rasb_wd( 'save', 'Save %s%%' ) ) ); ?>">
						<div class="period" role="group" aria-label="Price period"<?php echo $rasb_nt; // phpcs:ignore ?>><button type="button" data-p="day" aria-pressed="true"><?php echo esc_html( $rasb_wd( 'p-day', 'Day' ) ); ?></button><button type="button" data-p="week" aria-pressed="false"><?php echo esc_html( $rasb_wd( 'p-week', 'Week' ) ); ?></button><button type="button" data-p="month" aria-pressed="false"><?php echo esc_html( $rasb_wd( 'p-month', 'Month' ) ); ?></button></div>
						<div class="bike-price__line"><b id="bp-price"><?php echo esc_html( $rasb_money( $rasb_bike['day'] ) ); ?></b><span class="muted" id="bp-unit"<?php echo $rasb_nt; // phpcs:ignore ?>><?php echo esc_html( $rasb_wd( 'u-day', '/ day' ) ); ?></span><em id="bp-save" hidden></em></div>
					</div>
					<form class="card2" id="bike-book" style="display:flex;flex-direction:column;gap:14px;padding:22px" data-bike="<?php echo esc_attr( $rasb_name ); ?>" data-rates="<?php echo esc_attr( wp_json_encode( array( $rasb_bike['day'], $rasb_bike['week'], $rasb_bike['month'] ) ) ); ?>" data-wa="<?php echo esc_attr( rasb_whatsapp_number() ); ?>" data-est1="<?php echo esc_attr( $rasb_ok ? $rasb_w['est1'] : '' ); ?>" data-estn="<?php echo esc_attr( $rasb_ok ? $rasb_w['estn'] : '' ); ?>">
						<?php if ( $rasb_ok ) : ?>
							<strong data-no-translation><?php echo esc_html( sprintf( $rasb_w['book-the'], $rasb_name ) ); ?></strong>
						<?php else : ?>
							<strong>Book the <span data-no-translation><?php echo esc_html( $rasb_name ); ?></span></strong>
						<?php endif; ?>
						<div class="bike-dates">
							<div class="field"><label for="bk-from">Pick-up</label><input id="bk-from" type="date"></div>
							<div class="field"><label for="bk-to">Return</label><input id="bk-to" type="date"></div>
						</div>
						<div style="display:flex;justify-content:space-between;align-items:center;background:var(--blue-wash);border-radius:12px;padding:12px 16px"><span class="muted" id="bk-days">&nbsp;</span><b style="font-size:22px" id="bk-price">&nbsp;</b></div>
						<a class="btn btn-wa" id="bk-go" href="<?php echo esc_url( $rasb_wa ); ?>" target="_blank" rel="noopener" style="min-height:52px">Book on WhatsApp</a>
						<?php if ( $rasb_ok ) : ?>
							<p class="muted" style="margin:0;font-size:13px" data-no-translation><?php echo esc_html( sprintf( $rasb_w['deposit-line'], $rasb_money( $rasb_bike['deposit'] ) ) ); ?></p>
						<?php else : ?>
							<p class="muted" style="margin:0;font-size:13px">Deposit <?php echo esc_html( $rasb_money( $rasb_bike['deposit'] ) ); ?> + a copy of your passport · 2 helmets free · Cash · transfer · card · Wise · Revolut · crypto</p>
						<?php endif; ?>
						<p class="muted" style="margin:0;font-size:13px">Delivery: Free within 2 km of the shop for returning customers. For other deliveries, ask us first: from ฿300, depending on the distance.</p>
					</form>
				<?php else : ?>
					<div class="card2" style="display:flex;flex-direction:column;gap:12px;border-left:6px solid var(--blue)">
						<strong style="font-size:20px"<?php echo $rasb_nt; // phpcs:ignore ?>><?php echo esc_html( $rasb_wd( 'na-title', 'Not available right now.' ) ); ?></strong>
						<p class="muted" style="margin:0"<?php echo $rasb_nt; // phpcs:ignore ?>><?php echo esc_html( $rasb_wd( 'na-text', 'This bike is no longer in our fleet. See our other scooters: 60+ bikes, 22 models.' ) ); ?></p>
						<a class="btn btn-blue" href="<?php echo esc_url( rasb_board_url( 'fleet' ) ); ?>" style="align-self:flex-start"<?php echo $rasb_nt; // phpcs:ignore ?>><?php echo esc_html( $rasb_wd( 'na-btn', 'See our scooters →' ) ); ?></a>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>

<section class="sec rel" style="padding-top:24px">
	<div class="wrap bike-info">
		<div class="card2" style="display:flex;flex-direction:column;gap:14px">
			<?php if ( $rasb_ok ) : ?>
				<span class="eyebrow" data-no-translation><?php echo esc_html( $rasb_w['b-desc'] ); ?></span>
				<h2 class="h" style="font-size:40px" data-no-translation><?php echo esc_html( sprintf( $rasb_w['b-about'], $rasb_name ) ); ?></h2>
			<?php else : ?>
				<span class="eyebrow">Description</span>
				<h2 class="h" style="font-size:40px">About the <span data-no-translation><?php echo esc_html( $rasb_name ); ?></span></h2>
			<?php endif; ?>
			<div class="ab__txt muted bike-text">
				<?php echo wp_kses_post( wpautop( $rasb_short ) ); ?>
				<?php echo wp_kses_post( wpautop( $rasb_long ) ); ?>
			</div>
		</div>
		<div class="card2" style="display:flex;flex-direction:column;gap:12px">
			<span class="eyebrow"<?php echo $rasb_nt; // phpcs:ignore ?>><?php echo esc_html( $rasb_wd( 'b-info', 'Additional information' ) ); ?></span>
			<table class="bike-table">
				<?php foreach ( $rasb_attrs as $rasb_label => $rasb_value ) : ?>
					<?php $rasb_v_fix = ( $rasb_ok && 'per day price, per month price, per week price' === strtolower( trim( (string) $rasb_value ) ) ) ? $rasb_w['b-attr-prices'] : ''; ?>
					<tr><td class="muted"><?php echo esc_html( $rasb_label ); ?></td><td<?php echo '' !== $rasb_v_fix ? ' data-no-translation' : ''; ?>><?php echo esc_html( '' !== $rasb_v_fix ? $rasb_v_fix : $rasb_value ); ?></td></tr>
				<?php endforeach; ?>
				<?php if ( $rasb_bike ) : ?>
					<tr<?php echo $rasb_nt; // phpcs:ignore ?>><td class="muted"><?php echo esc_html( $rasb_wd( 'b-engine', 'Engine' ) ); ?></td><td><?php echo esc_html( $rasb_bike['cc'] . 'cc · ' . ( in_array( $rasb_bike['class'], array( 'scooter', 'big' ), true ) ? $rasb_wd( 'b-auto', 'automatic' ) : $rasb_wd( 'b-manual', 'manual' ) ) ); ?></td></tr>
					<tr<?php echo $rasb_nt; // phpcs:ignore ?>><td class="muted"><?php echo esc_html( $rasb_wd( 'b-deposit', 'Deposit' ) ); ?></td><td><?php echo esc_html( $rasb_money( $rasb_bike['deposit'] ) ); ?></td></tr>
					<tr<?php echo $rasb_nt; // phpcs:ignore ?>><td class="muted"><?php echo esc_html( $rasb_wd( 'b-included', 'Included' ) ); ?></td><td><?php echo esc_html( $rasb_wd( 'b-helmets', '2 helmets + phone holder' ) ); ?></td></tr>
				<?php endif; ?>
			</table>
		</div>
	</div>
</section>

<?php
// Similar bikes: same class, up to 4.
$rasb_similar = array();
if ( $rasb_bike ) {
	foreach ( $rasb_bikes as $rasb_s => $rasb_b ) {
		if ( $rasb_s !== $rasb_slug && $rasb_b['class'] === $rasb_bike['class'] ) {
			$rasb_similar[ $rasb_s ] = $rasb_b;
		}
		if ( 4 === count( $rasb_similar ) ) {
			break;
		}
	}
}
?>
<?php if ( $rasb_similar ) : ?>
<section style="padding:0 0 88px">
	<div class="wrap" style="display:flex;flex-direction:column;gap:22px">
		<div class="sim-head"><h2 class="h" style="font-size:40px"<?php echo $rasb_nt; // phpcs:ignore ?>><?php echo esc_html( $rasb_wd( 'b-similar', 'Similar scooters' ) ); ?></h2></div>
		<div class="bike-similar">
			<?php foreach ( $rasb_similar as $rasb_s => $rasb_b ) : ?>
				<?php $rasb_url = home_url( '/product/' . $rasb_s . '/' ); ?>
				<article class="bk">
					<a class="bk__stage" href="<?php echo esc_url( $rasb_url ); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url( content_url( '/uploads/' . $rasb_b['photo'] ) ); ?>" alt="<?php echo esc_attr( $rasb_b['name'] ); ?>" loading="lazy" data-no-translation></a>
					<div class="bk__body">
						<div class="bk__meta"<?php echo $rasb_nt; // phpcs:ignore ?>><span class="bk__cc"><?php echo esc_html( $rasb_b['cc'] . 'cc' ); ?></span><?php echo esc_html( $rasb_types[ $rasb_b['class'] ] ); ?></div>
						<h3 class="h bk__name" data-no-translation><a href="<?php echo esc_url( $rasb_url ); ?>" style="color:inherit;text-decoration:none"><?php echo esc_html( $rasb_b['name'] ); ?></a></h3>
						<div class="sim-price" data-day="<?php echo esc_attr( $rasb_money( $rasb_b['day'] ) ); ?>" data-week="<?php echo esc_attr( $rasb_money( $rasb_b['week'] ) ); ?>" data-month="<?php echo esc_attr( $rasb_money( $rasb_b['month'] ) ); ?>" data-sw="<?php echo esc_attr( $rasb_save( $rasb_b, 'week' ) ); ?>" data-sm="<?php echo esc_attr( $rasb_save( $rasb_b, 'month' ) ); ?>"><b><?php echo esc_html( $rasb_money( $rasb_b['day'] ) ); ?></b><span class="muted"<?php echo $rasb_nt; // phpcs:ignore ?>><?php echo esc_html( $rasb_wd( 'u-day', '/ day' ) ); ?></span><em hidden></em></div>
						<span class="muted" style="font-size:13px"<?php echo $rasb_nt; // phpcs:ignore ?>><?php echo esc_html( $rasb_ok ? sprintf( $rasb_w['deposit-helmets'], $rasb_money( $rasb_b['deposit'] ) ) : 'Deposit ' . $rasb_money( $rasb_b['deposit'] ) . ' · 2 helmets free' ); ?></span>
						<div class="sim-actions"><a class="btn btn-wa" href="<?php echo esc_url( 'https://wa.me/' . rasb_whatsapp_number() . '?text=' . rawurlencode( "Hi! I found you on rentascooterbangkok.com.\nI would like to rent the " . $rasb_b['name'] . '.' ) ); ?>" target="_blank" rel="noopener"<?php echo $rasb_nt; // phpcs:ignore ?>><?php echo esc_html( $rasb_wd( 'book', 'Book' ) ); ?></a><a class="btn btn-soft" href="<?php echo esc_url( $rasb_url ); ?>"<?php echo $rasb_nt; // phpcs:ignore ?>><?php echo esc_html( $rasb_wd( 'details', 'Details' ) ); ?></a></div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section style="padding:20px 0 96px">
	<div class="wrap"><div class="cta2">
		<div style="display:flex;flex-direction:column;gap:8px;max-width:640px"><h2 class="h" style="font-size:52px">Ready to ride Bangkok?</h2><p style="margin:0;color:#E3F0FA;font-size:17px">Tell us the scooter and your dates. We reply on WhatsApp Mon–Sat 10:00–18:00.</p></div>
		<div style="display:flex;gap:12px"><a class="btn btn-wa" href="<?php echo esc_url( 'https://wa.me/' . rasb_whatsapp_number() ); ?>">Book on WhatsApp</a><a class="btn btn-line" href="tel:+66905423035">Call us now</a></div>
	</div></div>
</section>

<script>
(function(){
	// Gallery.
	var main=document.getElementById('bike-main');
	document.querySelectorAll('.bike-thumbs .fx__it').forEach(function(b){b.addEventListener('click',function(){
		if(main){main.removeAttribute('srcset');main.removeAttribute('sizes');main.src=b.getAttribute('data-full');}
		document.querySelectorAll('.bike-thumbs .fx__it').forEach(function(x){x.classList.toggle('on',x===b);});
	});});
	// Price: Day / Week / Month toggle (like the homepage).
	var bp=document.querySelector('.bike-price');
	if(bp){bp.querySelectorAll('.period button').forEach(function(b){b.addEventListener('click',function(){
		var p=b.getAttribute('data-p'), save=p==='week'?bp.getAttribute('data-sw'):(p==='month'?bp.getAttribute('data-sm'):'');
		bp.querySelectorAll('.period button').forEach(function(x){x.setAttribute('aria-pressed',x===b);});
		document.getElementById('bp-price').textContent=bp.getAttribute('data-'+p);
		document.getElementById('bp-unit').textContent=bp.getAttribute('data-u-'+p)||('/ '+p);
		var em=document.getElementById('bp-save'); em.hidden=!save; em.textContent=save?(bp.getAttribute('data-save')||'Save %s%').replace('%s',save):''; if(bp.getAttribute('data-save')){em.setAttribute('data-no-translation','');}
	});});}
	// Booking box: dates → estimate (day / week / month like the homepage booking bar) → WhatsApp.
	var f=document.getElementById('bike-book'); if(!f){return;}
	var r=JSON.parse(f.getAttribute('data-rates')), bike=f.getAttribute('data-bike'), from=document.getElementById('bk-from'), to=document.getElementById('bk-to'),
		dd=document.getElementById('bk-days'), pp=document.getElementById('bk-price'), go=document.getElementById('bk-go');
	/* Words from the page's translated word list (#rasb-i18n), not translated live (step 11, client 16 Dec 2026). */
	function W(k,d){var e=document.querySelector('#rasb-i18n [data-i18n="'+k+'"]');var t=e?e.textContent.trim():'';return t||d;} dd.setAttribute('data-no-translation',''); pp.setAttribute('data-no-translation',''); // The price too: TranslatePress left it empty for 1 to 2 seconds in the other languages.
	function iso(d){return d.toISOString().slice(0,10);}
	var t=new Date(); t.setHours(12); from.min=iso(t); to.min=iso(new Date(t.getTime()+86400000)); // Nothing pre-filled: the customer picks the dates (developer, 8 Dec 2026).
	function est(days){return Math.round(days>=30?r[2]/30*days:(days>=7?Math.min(r[1]/7*days,r[2]||Infinity):r[0]*days));} // client, 28 Dec 2026: 1-6 days = day price, 7-29 days = week price / 7, never more than the month price, from 30 days = month price / 30.
	function upd(){
		if(from.value){var n=new Date(from.value); n.setDate(n.getDate()+1); to.min=iso(n); if(to.value&&to.value<=from.value){to.value='';}}
		var days=Math.round((new Date(to.value)-new Date(from.value))/86400000), lines=['Hi! I found you on rentascooterbangkok.com.','I would like to book:','Bike: '+bike];
		if(from.value){lines.push('Pick-up: '+from.value);} if(to.value){lines.push('Return: '+to.value);}
		var th=/^th/i.test(document.documentElement.lang||''); // Thai pages (Thai check, 11 Dec 2026): this live text is not translated by TranslatePress.
		var e1=f.getAttribute('data-est1'), en=f.getAttribute('data-estn');
		if(days>0){var p=est(days); dd.textContent=th?(days+' วัน · ราคาประมาณ'):(e1?(days>1?en:e1).replace('{d}',days):(days+' day'+(days>1?'s':'')+' · estimate')); pp.textContent='฿'+p.toLocaleString('en-US'); lines.push(days+' day'+(days>1?'s':'')+' · estimate from ฿'+p.toLocaleString('en-US'));}
		else{dd.textContent=W('choose-dates',th?'เลือกวันที่ที่ต้องการ':'Choose your dates'); pp.innerHTML='&nbsp;';}
		go.href='https://wa.me/'+f.getAttribute('data-wa')+'?text='+encodeURIComponent(lines.join('\n'));
		return days;
	}
	from.addEventListener('change',upd); to.addEventListener('change',upd); upd(); document.addEventListener('DOMContentLoaded',upd); // The word list is printed in the footer, after this box.
	go.addEventListener('click',function(){var days=upd(); if(window.rasbTrack){window.rasbTrack('booking_start','bike_page_box',{bike:bike,rental_days:days>0?days:0});}}); /* whatsapp_click: main.js (the button is a wa.me link) */
	f.addEventListener('submit',function(e){e.preventDefault();});
})();
</script>
