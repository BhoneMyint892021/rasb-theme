<?php
/**
 * Template Name: FAQ page
 * Template Post Type: page
 *
 * FAQ page (approved design faq-page.html). The questions and answers come
 * from the page's own old text (inc/faq.php: accordion titles or headings
 * ending with "?"), cleaned, and are grouped by topic.
 *
 * Dark hero with a live search box (main.js, no reload) → sticky topic nav
 * with counts + "Still not sure?" card → 3 fact cards → intro text (text
 * above the questions) → topic groups of <details> accordions (first of
 * each group open) → text after the questions → CTA band.
 * No FAQ schema: Rank Math handles SEO.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$rasb_id      = get_the_ID();
	$rasb_content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) );
	// ?rasb_raw=1 on staging: the text as it is (see rasb_is_raw_view()).
	$rasb_faq     = rasb_is_raw_view() ? array( 'intro' => $rasb_content, 'items' => array(), 'outro' => '' ) : rasb_faq_parse( $rasb_content );
	// One answer per question: MRB's answer first, the old answer right after
	// (client, 24 Nov 2026; Tools → RASB tools → FAQ answers).
	$rasb_faq['items'] = rasb_faq_add_new_answers( $rasb_faq['items'], $rasb_id );
	$rasb_groups  = rasb_faq_group( $rasb_faq['items'] );
	$rasb_topics  = rasb_faq_topics();
	$rasb_count   = count( $rasb_faq['items'] );
	$rasb_header  = rasb_page_header(
		$rasb_id,
		array(
			'title' => __( 'Rent a motorbike in Bangkok: your questions', 'rasb' ),
			/* translators: %d: number of answers. */
			'pill'  => sprintf( _n( '%d answer', '%d answers', $rasb_count, 'rasb' ), $rasb_count ),
			'lead'  => __( 'Documents, deposit, insurance, fuel and more. Can’t find your answer? Message us on WhatsApp.', 'rasb' ),
		)
	);
	$rasb_deposit = rasb_bikes_from_price( 'deposit' );
	$rasb_facts   = array(
		array( __( 'You need', 'rasb' ), __( 'Passport copy', 'rasb' ), __( '+ the deposit', 'rasb' ) ),
		array( __( 'Deposit from', 'rasb' ), $rasb_deposit ? rasb_price( $rasb_deposit ) : __( 'Ask us', 'rasb' ), __( 'back when you return', 'rasb' ) ),
		array( __( 'Included', 'rasb' ), __( '2 helmets', 'rasb' ), __( '+ phone holder · kids’ helmets and raincoats on request', 'rasb' ) ),
	);
	$rasb_from = rasb_bikes_from_price( 'day', 'scooter' );
	?>
	<main id="main" class="site-main">
		<section class="page-hero faq-hero" aria-labelledby="page-title">
			<div class="faq-hero__ring" aria-hidden="true"></div>
			<div class="faq-hero__mark" aria-hidden="true">?</div>
			<div class="container page-hero__inner">
				<?php rasb_breadcrumbs( array( array( __( 'FAQ', 'rasb' ), '' ) ), 'breadcrumbs--dark' ); ?>
				<p class="pill"><?php echo esc_html( $rasb_header['pill'] ); ?></p>
				<h1 class="page-hero__title" id="page-title"><?php echo esc_html( $rasb_header['title'] ); ?></h1>
				<?php if ( '' !== $rasb_header['lead'] ) : ?>
					<p class="page-hero__lead"><?php echo esc_html( $rasb_header['lead'] ); ?></p>
				<?php endif; ?>
				<form class="faq-search" role="search" data-faq-search>
					<label for="faq-q" class="screen-reader-text"><?php esc_html_e( 'Search questions', 'rasb' ); ?></label>
					<?php echo rasb_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<input type="search" id="faq-q" placeholder="<?php esc_attr_e( 'Search questions, e.g. "deposit"', 'rasb' ); ?>" autocomplete="off">
					<button type="submit" class="btn btn--primary btn--sm"><?php esc_html_e( 'Search', 'rasb' ); ?></button>
				</form>
			</div>
		</section>

		<section class="container faq-page">
			<aside class="faq-page__aside">
				<p class="eyebrow faq-page__topics-label"><?php esc_html_e( 'Topics', 'rasb' ); ?></p>
				<nav class="faq-topics" aria-label="<?php esc_attr_e( 'FAQ topics', 'rasb' ); ?>">
					<?php $rasb_first = true; ?>
					<?php foreach ( $rasb_groups as $rasb_key => $rasb_items ) : ?>
						<a class="faq-topic<?php echo $rasb_first ? ' is-active' : ''; ?>" href="#faq-<?php echo esc_attr( $rasb_key ); ?>" data-faq-link="<?php echo esc_attr( $rasb_key ); ?>">
							<span><?php echo esc_html( $rasb_topics[ $rasb_key ] ); ?></span>
							<span class="faq-topic__count" data-faq-count="<?php echo esc_attr( $rasb_key ); ?>"><?php echo esc_html( count( $rasb_items ) ); ?></span>
						</a>
						<?php $rasb_first = false; ?>
					<?php endforeach; ?>
				</nav>
				<div class="faq-help">
					<b class="faq-help__title"><?php esc_html_e( 'Still not sure?', 'rasb' ); ?></b>
					<span>
						<?php
						/* translators: %s: opening hours. */
						echo esc_html( sprintf( __( 'We answer Mon–Sat %s.', 'rasb' ), rasb_contact( 'rasb_hours' ) ) );
						?>
					</span>
					<a class="btn btn--ink btn--block" href="<?php echo esc_attr( rasb_whatsapp_url( rasb_bike_whatsapp_message() ) ); ?>" target="_blank" rel="noopener">
						<?php echo rasb_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php esc_html_e( 'WhatsApp us', 'rasb' ); ?>
					</a>
				</div>
			</aside>

			<div class="faq-page__main">
				<ul class="fact-cards" role="list">
					<?php foreach ( $rasb_facts as $rasb_fact ) : ?>
						<li class="fact-card card">
							<span class="fact-card__label"><?php echo esc_html( $rasb_fact[0] ); ?></span>
							<b class="fact-card__value"><?php echo esc_html( $rasb_fact[1] ); ?></b>
							<span class="fact-card__note"><?php echo esc_html( $rasb_fact[2] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>

				<?php if ( '' !== trim( wp_strip_all_tags( $rasb_faq['intro'], true ) ) ) : ?>
					<div class="prose faq-intro"><?php echo $rasb_faq['intro']; // phpcs:ignore WordPress.Security.EscapeOutput -- cleaned the_content. ?></div>
				<?php endif; ?>

				<p class="faq-empty" data-faq-empty hidden>
					<?php esc_html_e( 'No answer found for this search.', 'rasb' ); ?>
					<a href="<?php echo esc_attr( rasb_whatsapp_url( rasb_bike_whatsapp_message() ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ask us on WhatsApp →', 'rasb' ); ?></a>
				</p>

				<?php $rasb_n = 0; ?>
				<?php foreach ( $rasb_groups as $rasb_key => $rasb_items ) : ?>
					<?php ++$rasb_n; ?>
					<section class="faq-group" id="faq-<?php echo esc_attr( $rasb_key ); ?>" data-faq-group="<?php echo esc_attr( $rasb_key ); ?>" aria-labelledby="faq-<?php echo esc_attr( $rasb_key ); ?>-title">
						<div class="faq-group__head">
							<span class="faq-group__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $rasb_n ) ); ?></span>
							<h2 class="faq-group__title" id="faq-<?php echo esc_attr( $rasb_key ); ?>-title"><?php echo esc_html( $rasb_topics[ $rasb_key ] ); ?></h2>
						</div>
						<?php foreach ( $rasb_items as $rasb_i => $rasb_item ) : ?>
							<details class="faq-q" data-faq-item<?php echo 0 === $rasb_i ? ' open' : ''; ?>>
								<summary><span class="faq-q__text"><?php echo esc_html( $rasb_item['q'] ); ?></span><span class="faq-q__icon" aria-hidden="true"></span></summary>
								<div class="faq-q__answer">
									<?php echo '' !== $rasb_item['a'] ? $rasb_item['a'] : '<p>' . esc_html__( 'Message us on WhatsApp and we will answer.', 'rasb' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- cleaned the_content. ?>
								</div>
							</details>
						<?php endforeach; ?>
					</section>
				<?php endforeach; ?>

				<?php if ( '' !== trim( wp_strip_all_tags( $rasb_faq['outro'], true ) ) ) : ?>
					<div class="prose faq-intro"><?php echo $rasb_faq['outro']; // phpcs:ignore WordPress.Security.EscapeOutput -- cleaned the_content. ?></div>
				<?php endif; ?>

				<?php rasb_editor_note( $rasb_id ); ?>
			</div>
		</section>

		<?php
		get_template_part(
			'template-parts/cta-band',
			null,
			array(
				'title' => __( 'Ready to ride?', 'rasb' ),
				'text'  => $rasb_from
					/* translators: %s: day price. */
					? sprintf( __( 'Scooters from %s a day. Pick your bike and book on WhatsApp in two minutes.', 'rasb' ), rasb_price( $rasb_from ) )
					: __( 'Pick your bike and book on WhatsApp in two minutes.', 'rasb' ),
			)
		);
		?>
	</main>
	<?php
endwhile;

get_footer();
