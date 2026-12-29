<?php
/**
 * Template Name: Work with us
 * Template Post Type: page
 *
 * "Work with us" page in the standard page design: dark hero (breadcrumb,
 * pill, H1 "Work with us", intro) → the role cards ("Roles" field, one per
 * line) and the application form (inc/jobs.php), with the WhatsApp side
 * card. The page's old editor text is not shown. The real page is
 * /for-performers/ (URL and Rank Math data kept; Tools > RASB tools >
 * Assign page templates).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$rasb_id     = get_the_ID();
$rasb_header = rasb_page_header( $rasb_id, rasb_template_header_defaults( RASB_JOBS_TEMPLATE ) );
$rasb_crumbs = array();
foreach ( array_reverse( get_post_ancestors( $rasb_id ) ) as $rasb_parent ) {
	$rasb_crumbs[] = array( rasb_menu_label( $rasb_parent, get_the_title( $rasb_parent ) ), get_permalink( $rasb_parent ) );
}
$rasb_crumbs[] = array( rasb_menu_label( $rasb_id, $rasb_header['title'] ), '' ); // The menu's label (client, 23 Nov 2026).
$rasb_roles    = rasb_jobs_roles( $rasb_id );
$rasb_email    = rasb_jobs_email();
?>
<main id="main" class="site-main">
	<?php
	get_template_part(
		'template-parts/page-hero',
		null,
		array(
			'crumbs' => $rasb_crumbs,
			'pill'   => $rasb_header['pill'],
			'title'  => $rasb_header['title'],
			'lead'   => $rasb_header['lead'],
			'chips'  => $rasb_header['chips'],
		)
	);
	?>

	<section class="container page-body page-body--standard jobs">
		<div class="page-body__main jobs__main">
			<?php if ( $rasb_roles ) : ?>
				<div class="jobs__roles">
					<p class="eyebrow"><?php echo esc_html( _n( 'Open role', 'Open roles', count( $rasb_roles ), 'rasb' ) ); ?></p>
					<ul class="role-cards" role="list">
						<?php foreach ( $rasb_roles as $rasb_role ) : ?>
							<li class="role-card">
								<h2 class="role-card__title"><?php echo esc_html( $rasb_role['title'] ); ?></h2>
								<?php if ( $rasb_role['tags'] ) : ?>
									<ul class="role-card__tags" role="list">
										<?php foreach ( $rasb_role['tags'] as $rasb_tag ) : ?>
											<li><?php echo esc_html( $rasb_tag ); ?></li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
								<a class="role-card__link" href="#apply-form"><?php esc_html_e( 'Apply below ↓', 'rasb' ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<?php rasb_jobs_form( $rasb_id ); ?>
		</div>

		<aside class="page-body__aside">
			<div class="side-card side-card--dark">
				<p class="eyebrow eyebrow--yellow"><?php esc_html_e( 'Questions?', 'rasb' ); ?></p>
				<b class="side-card__title side-card__title--sm"><?php esc_html_e( 'Ask us first', 'rasb' ); ?></b>
				<p class="side-card__text"><?php esc_html_e( 'Not sure the job is for you? Send us a message on WhatsApp, or email your CV.', 'rasb' ); ?></p>
				<a class="btn btn--primary btn--block" href="<?php echo esc_attr( rasb_whatsapp_url( rasb_whatsapp_greeting() . "\nI have a question about working with you." ) ); ?>" target="_blank" rel="noopener">
					<?php echo rasb_icon( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php esc_html_e( 'Chat on WhatsApp', 'rasb' ); ?>
				</a>
				<a class="btn btn--outline-light btn--block jobs__email email" href="<?php echo esc_url( 'mailto:' . $rasb_email ); ?>"><?php echo rasb_email_html( $rasb_email ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped, <wbr> only. ?></a>
			</div>

			<div class="side-card card intern-card">
				<p class="eyebrow"><?php esc_html_e( 'Students', 'rasb' ); ?></p>
				<b class="side-card__title side-card__title--sm"><?php esc_html_e( 'Scooter Intern programme', 'rasb' ); ?></b>
				<p class="side-card__text"><?php esc_html_e( 'Want to learn the rental business in Bangkok? Join our internship programme.', 'rasb' ); ?></p>
				<a class="btn btn--line btn--block" href="<?php echo esc_url( rasb_internship_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Apply for the internship', 'rasb' ); ?></a>
			</div>
		</aside>
	</section>
</main>
<?php
get_footer();
