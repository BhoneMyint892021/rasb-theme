<?php
/**
 * Blog page (/blog/) in the RASB design (board 09-blog-v2.html): old H1
 * "Latest News" and "Home - Blog", topic chips (display only, no category,
 * slug or URL change), every English post as a card (the newest one
 * big), 13 shown first (the wide card + 4 rows of 3), then "Load More" shows the rest.
 * Posts of the other-language copies (/fr/, /ja/, /ru/ …) are left out:
 * they are listed on their own language.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_topics = array(
	'renting' => 'Renting a bike',
	'riding'  => 'Riding & safety',
	'bangkok' => 'Bangkok by bike',
);
// Topic of each post (display only). The 6 of the board first, the rest by subject.
$rasb_topic_of = array(
	'different-payment-systems-for-travelers' => 'renting',
	'bike-rental-bangkok'                     => 'renting',
	'bike-for-hire-in-bangkok'                => 'renting',
	'rent-a-motorbike'                        => 'renting',
	'scooter-rental-services'                 => 'renting',
	'bikes-for-monthly-rent'                  => 'renting',
	'rent-a-bike-bangkok'                     => 'renting',
	'rent-a-scooter-best-in-bangkok'          => 'renting',
	'hire-bike-bangkok'                       => 'riding',
	'10-tips-to-hire-a-bike-in-bangkok'       => 'riding',
	'best-scooter-driving-lesson-bangkok'     => 'riding',
	'how-to-deal-with-the-police-in-thailand' => 'riding',
	'how-to-survive-the-rainy-season-in-bangkok' => 'riding',
	'bangkok-tour-on-motorbike'               => 'bangkok',
	'rent-a-bike-bkk'                         => 'bangkok',
	'rent-a-big-bike-travel-thailand'         => 'bangkok',
);

$rasb_query = new WP_Query(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 100,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);
$rasb_posts = array();
$rasb_home  = home_url( '/' );
foreach ( $rasb_query->posts as $rasb_p ) {
	$rasb_link = (string) get_permalink( $rasb_p );
	$rasb_path = substr( $rasb_link, strlen( $rasb_home ) );
	if ( preg_match( '#^(fr|de|es|it|ru|ja|jp|ar|hi|my|zh|ko)/#', $rasb_path ) ) {
		continue; // Another language's copy.
	}
	$rasb_posts[] = $rasb_p;
}
wp_reset_postdata();
?>
<section class="phero no-lazyload" style="background:var(--dark)">
	<div class="wrap" style="display:flex;flex-direction:column;gap:14px">
		<nav class="crumb" aria-label="Breadcrumb"><a href="<?php echo esc_url( $rasb_home ); ?>"><?php esc_html_e( 'Home', 'rasb' ); ?></a> <span>-</span> <span style="color:#fff"><?php esc_html_e( 'Blog', 'rasb' ); ?></span></nav>
		<h1 class="h" style="font-size:76px">Latest News</h1>
	</div>
</section>
<section class="sec rel" style="padding-top:40px">
	<div class="wrap" style="display:flex;flex-direction:column;gap:24px">
		<div class="blog-tabs" role="tablist">
			<button class="tab" type="button" aria-selected="true" data-topic="">All</button>
			<?php foreach ( $rasb_topics as $rasb_key => $rasb_label ) : ?>
				<button class="tab" type="button" aria-selected="false" data-topic="<?php echo esc_attr( $rasb_key ); ?>"><?php echo esc_html( $rasb_label ); ?></button>
			<?php endforeach; ?>
		</div>
		<div class="blog-grid" id="blog-grid">
			<?php foreach ( $rasb_posts as $rasb_i => $rasb_p ) : ?>
				<?php
				$rasb_topic = $rasb_topic_of[ $rasb_p->post_name ] ?? '';
				$rasb_img   = (string) get_the_post_thumbnail_url( $rasb_p, 'medium_large' );
				$rasb_text  = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( '' !== trim( $rasb_p->post_excerpt ) ? $rasb_p->post_excerpt : $rasb_p->post_content ) ) ) );
				$rasb_title = wp_strip_all_tags( get_the_title( $rasb_p ) );
				// Many posts start with their own title: don't repeat it on the card.
				if ( '' !== $rasb_title && 0 === mb_stripos( $rasb_text, $rasb_title ) ) {
					$rasb_text = ltrim( mb_substr( $rasb_text, mb_strlen( $rasb_title ) ) );
				}
				$rasb_text = wp_trim_words( $rasb_text, 24, '…' );
				$rasb_big   = 0 === $rasb_i;
				?>
				<a href="<?php echo esc_url( get_permalink( $rasb_p ) ); ?>" class="bk blog-card<?php echo $rasb_big ? ' blog-card--big' : ''; ?>" data-topic="<?php echo esc_attr( $rasb_topic ); ?>"<?php echo $rasb_i >= 13 ? ' hidden data-more' : ''; ?>>
					<div class="blog-card__img" style="background-image:url(<?php echo esc_url( $rasb_img ); ?>)"></div>
					<div class="bk__body blog-card__body">
						<?php if ( $rasb_topic ) : ?>
							<span class="pill blog-card__pill"><?php echo esc_html( $rasb_topics[ $rasb_topic ] ); ?></span>
						<?php endif; ?>
						<h2 class="h blog-card__title"><?php echo esc_html( get_the_title( $rasb_p ) ); ?></h2>
						<p class="muted blog-card__text"><?php echo esc_html( $rasb_text ); ?></p>
						<span class="bk__more blog-card__more">Read More »</span>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
		<?php if ( count( $rasb_posts ) > 13 ) : ?>
			<button class="btn btn-soft" type="button" id="blog-more" style="align-self:center;min-width:200px">Load More</button>
		<?php endif; ?>
	</div>
</section>

<section style="padding:20px 0 96px">
	<div class="wrap"><div class="cta2">
		<div style="display:flex;flex-direction:column;gap:8px;max-width:640px"><h2 class="h" style="font-size:52px">Ready to ride Bangkok?</h2><p style="margin:0;color:#E3F0FA;font-size:17px">Tell us the scooter and your dates. We reply on WhatsApp Mon–Sat 10:00–18:00.</p></div>
		<div style="display:flex;gap:12px"><a class="btn btn-wa" href="<?php echo esc_url( 'https://wa.me/' . rasb_whatsapp_number() ); ?>">Book on WhatsApp</a><a class="btn btn-line" href="tel:+66905423035">Call us now</a></div>
	</div></div>
</section>

<script>
(function(){
	var cards=[].slice.call(document.querySelectorAll('#blog-grid .blog-card')), more=document.getElementById('blog-more'), all=false;
	function show(topic){
		cards.forEach(function(c,i){
			var ok=!topic||c.getAttribute('data-topic')===topic;
			c.hidden=!ok||(!topic&&!all&&i>=13);
		});
		if(more){more.hidden=!!topic||all;}
	}
	document.querySelectorAll('.blog-tabs .tab').forEach(function(b){b.addEventListener('click',function(){
		document.querySelectorAll('.blog-tabs .tab').forEach(function(x){x.setAttribute('aria-selected',x===b);});
		show(b.getAttribute('data-topic'));
	});});
	if(more){more.addEventListener('click',function(){all=true; show('');});}
})();
</script>
