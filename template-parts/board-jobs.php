<?php
/**
 * "For Freelancers" (/for-freelancers/) in the RASB design. No board for this
 * page: the boards' page hero and cards (assets/css/rasb-pages.css) and the old
 * Elementor form, field for field (rasb_board_jobs_form(), inc/jobs.php).
 * Old words word for word: "Work With Us – Submit Your Application" (H1),
 * "(Freelancer Role)" and every form label.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_id = get_queried_object_id();
?>
<section class="phero no-lazyload" style="background-image:url(<?php echo esc_url( content_url( '/uploads/2022/06/rent-bike.webp' ) ); ?>)">
	<div class="wrap" style="display:flex;flex-direction:column;gap:16px">
		<nav class="crumb" aria-label="Breadcrumb"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'rasb' ); ?></a> <span>/</span> <a href="<?php echo esc_url( rasb_board_url( 'about' ) ); ?>"><?php esc_html_e( 'About', 'rasb' ); ?></a> <span>/</span> <span style="color:#fff"><?php esc_html_e( 'For Freelancers', 'rasb' ); ?></span></nav>
		<h1 class="h" style="font-size:64px">Work With Us – Submit Your Application</h1>
		<p style="margin:0;font-size:20px;color:#E1E7EC">(Freelancer Role)</p>
	</div>
</section>
<section class="sec rel">
	<div class="wrap jobs-wrap">
		<?php rasb_board_jobs_form( $rasb_id ); ?>
		<aside style="display:flex;flex-direction:column;gap:18px">
			<div class="card2" style="background:var(--dark);color:#fff;border:0;display:flex;flex-direction:column;gap:12px">
				<strong style="color:var(--blue-sky);letter-spacing:.04em"><?php esc_html_e( 'QUESTIONS?', 'rasb' ); ?></strong>
				<h2 class="h" style="font-size:30px"><?php esc_html_e( 'Ask us first', 'rasb' ); ?></h2>
				<p style="margin:0;color:#C9D3DC"><?php esc_html_e( 'Not sure the job is for you? Send us a message on WhatsApp, or email your CV.', 'rasb' ); ?></p>
				<a class="btn btn-wa" href="<?php echo esc_url( 'https://wa.me/' . rasb_whatsapp_number() ); ?>"><?php esc_html_e( 'Chat on WhatsApp', 'rasb' ); ?></a>
				<a class="btn btn-line" href="<?php echo esc_url( 'mailto:' . rasb_jobs_email() ); ?>"><?php echo esc_html( rasb_jobs_email() ); ?></a>
			</div>
			<div class="card2" style="display:flex;flex-direction:column;gap:10px">
				<strong style="color:var(--blue);letter-spacing:.04em"><?php esc_html_e( 'STUDENTS', 'rasb' ); ?></strong>
				<h2 class="h" style="font-size:26px"><?php esc_html_e( 'Scooter Intern programme', 'rasb' ); ?></h2>
				<p class="muted" style="margin:0"><?php esc_html_e( 'Want to learn the rental business in Bangkok? Join our internship programme.', 'rasb' ); ?></p>
				<a class="btn btn-soft" href="<?php echo esc_url( rasb_internship_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Apply for the internship', 'rasb' ); ?></a>
			</div>
		</aside>
	</div>
</section>
