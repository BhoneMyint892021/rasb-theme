<?php
/**
 * "Work with us" page: job application form without a plugin, and the
 * private "Applications" list in wp-admin.
 *
 * The form (template "Work with us", templates/template-jobs.php) posts to
 * admin-post.php. Each application is first saved as a private
 * "Applications" entry (wp-admin only: not public, no URL, not in any
 * sitemap), then sent with wp_mail() to the "Job applications email"
 * (Customizer, empty = the contact email). So nothing is lost if the email
 * fails: the entry says "Email sent: no".
 *
 * Same protection as the contact form (inc/contact-form.php): honeypot,
 * minimum fill time, one application per 30 seconds per visitor, every
 * field sanitised, no nonce on purpose (cached pages). MCRB's form has no
 * file uploads; RASB's board form (rasb_board_jobs_form(), the old
 * "For Freelancers" form) takes the CV and a cover letter as files, which
 * are only attached to the email, then deleted. MCRB's form:
 * a CV link, or the CV by email.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/** Post type of the saved applications. */
define( 'RASB_APPLICATION_TYPE', 'rasb_application' );

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

/**
 * Email that receives the applications: the "Job applications email"
 * (Customizer), else the contact email.
 *
 * @return string
 */
function rasb_jobs_email() {
	$email = sanitize_email( (string) get_theme_mod( 'rasb_jobs_email', 'contact@rentascooterbangkok.com' ) );
	return is_email( $email ) ? $email : rasb_email();
}

/**
 * Default roles, one per line.
 *
 * @return string
 */
function rasb_jobs_default_roles() {
	return 'Scooter Driving Instructor · Freelance';
}

/**
 * Roles of the "Roles" field (one per line, "Title · tag · tag").
 *
 * @param int $post_id Page ID.
 * @return array<int,array{label:string,title:string,tags:string[]}>
 */
function rasb_jobs_roles( $post_id ) {
	$text  = $post_id ? trim( (string) rasb_field( 'rasb_jobs_roles', $post_id ) ) : '';
	$lines = rasb_lines( '' !== $text ? $text : rasb_jobs_default_roles() );
	$roles = array();
	foreach ( $lines as $line ) {
		$line  = sanitize_text_field( $line );
		$parts = array_values( array_filter( array_map( 'trim', preg_split( '/\s*[·|]\s*/u', $line ) ), 'strlen' ) );
		if ( ! $parts ) {
			continue;
		}
		$roles[] = array(
			'label' => implode( ' · ', $parts ),
			'title' => array_shift( $parts ),
			'tags'  => $parts,
		);
	}
	return $roles;
}

/**
 * Yes / No choices, and Yes / No / Not sure.
 *
 * @param bool $unsure Add "Not sure".
 * @return array<string,string>
 */
function rasb_jobs_yes_no( $unsure = false ) {
	$choices = array(
		'yes' => __( 'Yes', 'rasb' ),
		'no'  => __( 'No', 'rasb' ),
	);
	if ( $unsure ) {
		$choices['not-sure'] = __( 'Not sure', 'rasb' );
	}
	return $choices;
}

/* -------------------------------------------------------------------------
 * Form
 * ---------------------------------------------------------------------- */

/**
 * Prints radio pills (Yes / No…).
 *
 * @param string               $name    Field name.
 * @param string               $legend  Question.
 * @param array<string,string> $choices value => label.
 */
function rasb_jobs_radios( $name, $legend, $choices ) {
	?>
	<fieldset class="chips">
		<legend><?php echo esc_html( $legend ); ?></legend>
		<div class="chips__list">
			<?php foreach ( $choices as $rasb_value => $rasb_label ) : ?>
				<label class="chip">
					<input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $rasb_value ); ?>" required>
					<?php echo esc_html( $rasb_label ); ?>
				</label>
			<?php endforeach; ?>
		</div>
	</fieldset>
	<?php
}

/**
 * Prints the application form.
 *
 * @param int $post_id Page ID (its roles are the Role choices).
 */
function rasb_jobs_form( $post_id ) {
	$status = isset( $_GET['rasb_apply'] ) ? sanitize_key( wp_unslash( $_GET['rasb_apply'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$roles  = rasb_jobs_roles( $post_id );
	$email  = rasb_jobs_email();
	?>
	<form class="contact-form apply-form" id="apply-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<div class="contact-form__head">
			<h2 class="contact-form__title"><?php esc_html_e( 'Apply now', 'rasb' ); ?></h2>
			<p><?php esc_html_e( 'It takes about 5 minutes. * required', 'rasb' ); ?></p>
		</div>

		<?php if ( 'sent' === $status ) : ?>
			<?php
			// For Google Tag Manager (main.js part 10): the role title only
			// (from ?rasb_jr=, the role's number on this page), no personal data.
			$rasb_ri   = isset( $_GET['rasb_jr'] ) ? absint( $_GET['rasb_jr'] ) : -1; // phpcs:ignore WordPress.Security.NonceVerification
			$rasb_role = $rasb_ri >= 0 && isset( $roles[ $rasb_ri ] ) ? $roles[ $rasb_ri ]['title'] : '';
			?>
			<p class="notice notice--ok" id="rasb-job-success" role="status" data-rasb-event="job_application" data-rasb-role="<?php echo esc_attr( $rasb_role ); ?>"><?php esc_html_e( 'Thank you! Your application has been sent. We read every application and we’ll get back to you.', 'rasb' ); ?></p>
		<?php elseif ( 'missing' === $status ) : ?>
			<p class="notice notice--error" role="alert"><?php esc_html_e( 'Please fill in every field marked * and tick both boxes at the end.', 'rasb' ); ?></p>
		<?php elseif ( 'wait' === $status ) : ?>
			<p class="notice notice--error" role="alert"><?php esc_html_e( 'You just sent an application. Please wait 30 seconds before sending another one.', 'rasb' ); ?></p>
		<?php elseif ( 'error' === $status ) : ?>
			<p class="notice notice--error" role="alert">
				<?php
				/* translators: %s: email address. */
				echo esc_html( sprintf( __( 'Sorry, the application could not be sent. Please try again or email us at %s.', 'rasb' ), $email ) );
				?>
			</p>
		<?php endif; ?>

		<input type="hidden" name="action" value="rasb_apply">
		<input type="hidden" name="rasb_ts" value="<?php echo esc_attr( time() ); ?>">
		<input type="hidden" name="rasb_page" value="<?php echo esc_attr( $post_id ); ?>">
		<input type="hidden" name="rasb_back" value="<?php echo esc_url( get_permalink( $post_id ) ?: home_url( '/' ) ); ?>">

		<div class="field--hp" aria-hidden="true">
			<label for="apply-website"><?php esc_html_e( 'Leave this empty', 'rasb' ); ?></label>
			<input type="text" id="apply-website" name="rasb_website" tabindex="-1" autocomplete="off">
		</div>

		<div class="form-grid">
			<div class="field">
				<label for="apply-name"><?php esc_html_e( 'Full name *', 'rasb' ); ?></label>
				<input type="text" id="apply-name" name="rasb_name" required maxlength="100" autocomplete="name">
			</div>
			<div class="field">
				<label for="apply-email"><?php esc_html_e( 'Email *', 'rasb' ); ?></label>
				<input type="email" id="apply-email" name="rasb_email" required maxlength="150" autocomplete="email">
			</div>
			<div class="field">
				<label for="apply-phone"><?php esc_html_e( 'Phone with country code *', 'rasb' ); ?></label>
				<div class="field__phone">
					<select name="rasb_code" aria-label="<?php esc_attr_e( 'Country code', 'rasb' ); ?>">
						<?php foreach ( rasb_contact_country_codes() as $rasb_code ) : ?>
							<option value="<?php echo esc_attr( $rasb_code ); ?>"><?php echo esc_html( $rasb_code ); ?></option>
						<?php endforeach; ?>
					</select>
					<input type="tel" id="apply-phone" name="rasb_phone" required maxlength="30" autocomplete="tel-national">
				</div>
			</div>
			<div class="field">
				<label for="apply-nationality"><?php esc_html_e( 'Nationality *', 'rasb' ); ?></label>
				<input type="text" id="apply-nationality" name="rasb_nationality" required maxlength="60">
			</div>
		</div>

		<?php rasb_jobs_radios( 'rasb_bangkok', __( 'Living in Bangkok now? *', 'rasb' ), rasb_jobs_yes_no() ); ?>

		<div class="field">
			<label for="apply-role"><?php esc_html_e( 'Role *', 'rasb' ); ?></label>
			<select id="apply-role" name="rasb_role" required>
				<?php if ( count( $roles ) > 1 ) : ?>
					<option value=""><?php esc_html_e( 'Choose a role', 'rasb' ); ?></option>
				<?php endif; ?>
				<?php foreach ( $roles as $rasb_i => $rasb_role ) : ?>
					<option value="<?php echo esc_attr( $rasb_i ); ?>"><?php echo esc_html( $rasb_role['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="field">
			<label for="apply-cv"><?php esc_html_e( 'Link to CV or LinkedIn / Google Drive', 'rasb' ); ?> <span class="field__optional"><?php esc_html_e( '(optional)', 'rasb' ); ?></span></label>
			<input type="url" id="apply-cv" name="rasb_cv" maxlength="500" placeholder="https://" inputmode="url" aria-describedby="apply-cv-note">
			<p class="field__note" id="apply-cv-note">
				<?php esc_html_e( 'No CV link? Email it to', 'rasb' ); ?>
				<a class="email" href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo rasb_email_html( $email ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped, <wbr> only. ?></a>.
			</p>
		</div>

		<div class="field">
			<label for="apply-why"><?php esc_html_e( 'Why do you want to work with us? *', 'rasb' ); ?></label>
			<textarea id="apply-why" name="rasb_why" rows="4" required maxlength="3000"></textarea>
		</div>
		<div class="field">
			<label for="apply-skills"><?php esc_html_e( 'Your skills and experience *', 'rasb' ); ?></label>
			<textarea id="apply-skills" name="rasb_skills" rows="4" required maxlength="3000"></textarea>
		</div>
		<div class="field">
			<label for="apply-languages"><?php esc_html_e( 'Languages you speak *', 'rasb' ); ?></label>
			<input type="text" id="apply-languages" name="rasb_languages" required maxlength="200">
		</div>

		<?php rasb_jobs_radios( 'rasb_permit', __( 'Allowed to work in Thailand? *', 'rasb' ), rasb_jobs_yes_no( true ) ); ?>

		<div class="consents">
			<label class="consent">
				<input type="checkbox" name="rasb_consent_true" value="1" required>
				<span><?php esc_html_e( 'The information I gave is correct. *', 'rasb' ); ?></span>
			</label>
			<label class="consent">
				<input type="checkbox" name="rasb_consent_contact" value="1" required>
				<span><?php esc_html_e( 'You can contact me about this application by email, phone or WhatsApp. *', 'rasb' ); ?></span>
			</label>
		</div>

		<button type="submit" class="btn btn--primary btn--block btn--lg"><?php esc_html_e( 'Send my application', 'rasb' ); ?></button>
	</form>
	<?php
}

/**
 * The old "For Freelancers" form (Elementor, live site 8 Dec 2026) in the
 * RASB design: the same fields, labels, choices and required fields, word
 * for word, incl. the CV upload (required) and the cover letter / portfolio
 * upload (optional). Posts to the same handler as rasb_jobs_form().
 *
 * @param int $post_id Page ID (its roles are the "For Freelancing Roles" choices).
 */
function rasb_board_jobs_form( $post_id ) {
	$status = isset( $_GET['rasb_apply'] ) ? sanitize_key( wp_unslash( $_GET['rasb_apply'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$roles  = rasb_jobs_roles( $post_id );
	$email  = rasb_jobs_email();
	$star   = '<span class="req" aria-hidden="true"> *</span>';
	$label  = static function ( $for, $text, $required = true ) use ( $star ) {
		printf( '<label for="%1$s">%2$s%3$s</label>', esc_attr( $for ), esc_html( $text ), $required ? $star : '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed markup.
	};
	?>
	<form class="card2 jobs-form" id="apply-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php if ( 'sent' === $status ) : ?>
			<?php
			$rasb_ri   = isset( $_GET['rasb_jr'] ) ? absint( $_GET['rasb_jr'] ) : -1; // phpcs:ignore WordPress.Security.NonceVerification
			$rasb_role = $rasb_ri >= 0 && isset( $roles[ $rasb_ri ] ) ? $roles[ $rasb_ri ]['title'] : '';
			?>
			<p class="board-notice board-notice--ok" id="rasb-job-success" role="status" data-rasb-event="job_application" data-rasb-role="<?php echo esc_attr( $rasb_role ); ?>"><?php esc_html_e( 'Thank you! Your application has been sent. We read every application and we’ll get back to you.', 'rasb' ); ?></p>
		<?php elseif ( 'file' === $status ) : ?>
			<p class="board-notice board-notice--error" role="alert"><?php esc_html_e( 'Please upload your CV: PDF, Word or image file, 5 MB maximum per file.', 'rasb' ); ?></p>
		<?php elseif ( 'missing' === $status ) : ?>
			<p class="board-notice board-notice--error" role="alert"><?php esc_html_e( 'Please fill in every field marked * and tick the boxes.', 'rasb' ); ?></p>
		<?php elseif ( 'wait' === $status ) : ?>
			<p class="board-notice board-notice--error" role="alert"><?php esc_html_e( 'You just sent an application. Please wait 30 seconds before sending another one.', 'rasb' ); ?></p>
		<?php elseif ( 'error' === $status ) : ?>
			<p class="board-notice board-notice--error" role="alert">
				<?php
				/* translators: %s: email address. */
				echo esc_html( sprintf( __( 'Sorry, the application could not be sent. Please try again or email us at %s.', 'rasb' ), $email ) );
				?>
			</p>
		<?php endif; ?>

		<input type="hidden" name="action" value="rasb_apply">
		<input type="hidden" name="rasb_form" value="board">
		<input type="hidden" name="rasb_ts" value="<?php echo esc_attr( time() ); ?>">
		<input type="hidden" name="rasb_page" value="<?php echo esc_attr( $post_id ); ?>">
		<input type="hidden" name="rasb_back" value="<?php echo esc_url( get_permalink( $post_id ) ?: home_url( '/' ) ); ?>">
		<div class="field--hp" aria-hidden="true"><label for="apply-website"><?php esc_html_e( 'Leave this empty', 'rasb' ); ?></label><input type="text" id="apply-website" name="rasb_website" tabindex="-1" autocomplete="off"></div>

		<div class="jobs-form__grid">
			<div class="field"><?php $label( 'apply-name', 'Full Name' ); ?><input type="text" id="apply-name" name="rasb_name" placeholder="Name" required maxlength="100" autocomplete="name"></div>
			<div class="field"><?php $label( 'apply-email', 'Email Address' ); ?><input type="email" id="apply-email" name="rasb_email" placeholder="Email" required maxlength="150" autocomplete="email"></div>
			<div class="field"><?php $label( 'apply-phone', 'Phone number (with Country code)' ); ?><input type="tel" id="apply-phone" name="rasb_phone" required maxlength="30" autocomplete="tel"></div>
			<div class="field"><?php $label( 'apply-nationality', 'Nationality' ); ?><input type="text" id="apply-nationality" name="rasb_nationality" required maxlength="60"></div>
		</div>

		<label class="jobs-form__check"><input type="checkbox" name="rasb_bangkok" value="yes" required> <span>Are you currently based in Bangkok?<?php echo $star; // phpcs:ignore WordPress.Security.EscapeOutput ?></span></label>

		<div class="field"><?php $label( 'apply-role', 'For Freelancing Roles' ); ?>
			<select id="apply-role" name="rasb_role" required>
				<?php foreach ( $roles as $rasb_i => $rasb_role ) : ?>
					<option value="<?php echo esc_attr( $rasb_i ); ?>"><?php echo esc_html( $rasb_role['title'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="jobs-form__grid">
			<div class="field"><?php $label( 'apply-cv-file', 'Upload your CV here' ); ?><input type="file" id="apply-cv-file" name="rasb_cv_file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"></div>
			<div class="field"><?php $label( 'apply-cover', 'Upload Cover Letter or Portfolio', false ); ?><input type="file" id="apply-cover" name="rasb_cover_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"></div>
		</div>
		<p class="jobs-form__note muted"><?php esc_html_e( 'PDF, Word or image, 5 MB maximum per file.', 'rasb' ); ?></p>

		<div class="field"><?php $label( 'apply-why', 'Why do you want to work with us?' ); ?><input type="text" id="apply-why" name="rasb_why" required maxlength="3000"></div>
		<div class="field"><?php $label( 'apply-skills', 'What qualifications and skills make you a strong candidate for this role?' ); ?><input type="text" id="apply-skills" name="rasb_skills" required maxlength="3000"></div>
		<div class="field"><?php $label( 'apply-languages', 'What languages do you speak?' ); ?><input type="text" id="apply-languages" name="rasb_languages" required maxlength="200"></div>

		<div class="field"><?php $label( 'apply-permit', 'Are you legally allowed to work in Thailand? (Yes/No)' ); ?>
			<select id="apply-permit" name="rasb_permit" required>
				<option value="yes">Yes</option>
				<option value="no">No</option>
			</select>
		</div>

		<div class="field"><?php $label( 'apply-cv', 'LinkedIn Profile or Website (URL field)', false ); ?><input type="url" id="apply-cv" name="rasb_cv" maxlength="500" placeholder="https://" inputmode="url"></div>

		<label class="jobs-form__check"><input type="checkbox" name="rasb_consent_true" value="1" required> <span>I confirm all information provided is accurate<?php echo $star; // phpcs:ignore WordPress.Security.EscapeOutput ?></span></label>
		<label class="jobs-form__check"><input type="checkbox" name="rasb_consent_contact" value="1" required> <span>I consent to be contacted by your team regarding this application<?php echo $star; // phpcs:ignore WordPress.Security.EscapeOutput ?></span></label>

		<button class="btn btn-blue" type="submit" style="align-self:flex-start;min-width:160px">Send</button>
	</form>
	<?php
}

/**
 * Uploaded files of the board form, checked (type by content, 5 MB) and
 * moved to a private temporary folder, to be attached to the email and
 * deleted right after. Never kept on the site and never in the Media Library.
 *
 * @param string $key Field name.
 * @return array{path:string,name:string}|null|false Null = no file, false = refused.
 */
function rasb_jobs_upload( $key ) {
	// phpcs:disable WordPress.Security.NonceVerification -- see the handler.
	if ( empty( $_FILES[ $key ] ) || ! isset( $_FILES[ $key ]['error'] ) || UPLOAD_ERR_NO_FILE === (int) $_FILES[ $key ]['error'] ) {
		return null;
	}
	$file = $_FILES[ $key ]; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- checked below.
	// phpcs:enable
	if ( UPLOAD_ERR_OK !== (int) $file['error'] || (int) $file['size'] <= 0 || (int) $file['size'] > 5 * MB_IN_BYTES || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return false;
	}
	$name  = sanitize_file_name( wp_basename( (string) $file['name'] ) );
	$types = array(
		'pdf'  => 'application/pdf',
		'doc'  => 'application/msword',
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'jpg|jpeg' => 'image/jpeg',
		'png'  => 'image/png',
	);
	$check = wp_check_filetype_and_ext( $file['tmp_name'], $name, $types );
	if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
		return false;
	}
	if ( ! empty( $check['proper_filename'] ) ) {
		$name = $check['proper_filename'];
	}
	$dir = trailingslashit( get_temp_dir() ) . 'rasb-apply-' . wp_generate_password( 16, false );
	if ( ! wp_mkdir_p( $dir ) ) {
		return false;
	}
	$path = $dir . '/' . $name;
	if ( ! move_uploaded_file( $file['tmp_name'], $path ) ) {
		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		return false;
	}
	return array(
		'path' => $path,
		'name' => $name,
	);
}

/* -------------------------------------------------------------------------
 * Sending
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_nopriv_rasb_apply', 'rasb_handle_job_application' );
add_action( 'admin_post_rasb_apply', 'rasb_handle_job_application' );
/**
 * Validates, saves and emails an application, then redirects back.
 */
function rasb_handle_job_application() {
	// phpcs:disable WordPress.Security.NonceVerification -- no nonce on purpose, see file header.
	$back = isset( $_POST['rasb_back'] ) ? esc_url_raw( wp_unslash( $_POST['rasb_back'] ) ) : home_url( '/' );
	$back = wp_validate_redirect( $back, home_url( '/' ) );

	// $role_i: the role's number, for the tracking event (no personal data).
	$redirect = static function ( $status, $role_i = -1 ) use ( $back ) {
		$args = array( 'rasb_apply' => $status );
		if ( $role_i >= 0 ) {
			$args['rasb_jr'] = (int) $role_i;
		}
		wp_safe_redirect( add_query_arg( $args, $back ) . '#apply-form' );
		exit;
	};

	// Bots fill the honeypot or submit in under 3 seconds: pretend it worked.
	$ts = isset( $_POST['rasb_ts'] ) ? (int) $_POST['rasb_ts'] : 0;
	if ( ! empty( $_POST['rasb_website'] ) || ( time() - $ts ) < 3 ) {
		$redirect( 'sent' );
	}

	$text = static function ( $key, $max = 200 ) {
		return mb_substr( sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) ), 0, $max );
	};
	$long = static function ( $key ) {
		return mb_substr( sanitize_textarea_field( wp_unslash( $_POST[ $key ] ?? '' ) ), 0, 3000 );
	};
	$pick = static function ( $key, $choices ) {
		$value = sanitize_key( wp_unslash( $_POST[ $key ] ?? '' ) );
		return $choices[ $value ] ?? '';
	};

	$name        = $text( 'rasb_name', 100 );
	$email       = sanitize_email( wp_unslash( $_POST['rasb_email'] ?? '' ) );
	$code        = $text( 'rasb_code', 6 );
	$phone       = $text( 'rasb_phone', 30 );
	$nationality = $text( 'rasb_nationality', 60 );
	$bangkok     = $pick( 'rasb_bangkok', rasb_jobs_yes_no() );
	$permit      = $pick( 'rasb_permit', rasb_jobs_yes_no( true ) );
	$languages   = $text( 'rasb_languages', 200 );
	$why         = $long( 'rasb_why' );
	$skills      = $long( 'rasb_skills' );
	$consents    = ! empty( $_POST['rasb_consent_true'] ) && ! empty( $_POST['rasb_consent_contact'] );

	// Role: an index into the roles of the page the form was on.
	$page_id = absint( $_POST['rasb_page'] ?? 0 );
	$roles   = wp_list_pluck( rasb_jobs_roles( 'page' === get_post_type( $page_id ) ? $page_id : 0 ), 'label' );
	$role_i  = isset( $_POST['rasb_role'] ) && is_numeric( $_POST['rasb_role'] ) ? (int) $_POST['rasb_role'] : -1;
	$role    = $roles[ $role_i ] ?? '';

	// CV link: http(s) only; "linkedin.com/in/…" gets https:// added.
	$cv = trim( sanitize_text_field( wp_unslash( $_POST['rasb_cv'] ?? '' ) ) );
	if ( '' !== $cv && ! preg_match( '#^https?://#i', $cv ) ) {
		$cv = 'https://' . ltrim( $cv, '/' );
	}
	$cv = '' !== $cv ? esc_url_raw( mb_substr( $cv, 0, 500 ), array( 'http', 'https' ) ) : '';
	// phpcs:enable

	if ( ! in_array( $code, rasb_contact_country_codes(), true ) ) {
		$code = '';
	}

	// Board form (old "For Freelancers" form): CV upload required, cover letter optional.
	$board = 'board' === sanitize_key( wp_unslash( $_POST['rasb_form'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$files = array();
	if ( $board ) {
		$cv_file = rasb_jobs_upload( 'rasb_cv_file' );
		$cover   = rasb_jobs_upload( 'rasb_cover_file' );
		$drop    = static function () use ( &$files ) {
			foreach ( $files as $f ) {
				wp_delete_file( $f['path'] );
				@rmdir( dirname( $f['path'] ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			}
		};
		foreach ( array( $cv_file, $cover ) as $f ) {
			if ( is_array( $f ) ) {
				$files[] = $f;
			}
		}
		if ( ! is_array( $cv_file ) || false === $cover ) {
			$drop();
			$redirect( 'file' );
		}
	}
	if ( '' === $name || ! is_email( $email ) || '' === $phone || '' === $nationality || '' === $bangkok || '' === $role
		|| '' === $why || '' === $skills || '' === $languages || '' === $permit || ! $consents ) {
		if ( $board ) {
			$drop();
		}
		$redirect( 'missing' );
	}

	// One application per 30 s per visitor (IP is hashed, never stored as-is).
	$key = 'rasb_jf_' . md5( rasb_visitor_ip() . wp_salt() );
	if ( get_transient( $key ) ) {
		if ( $board ) {
			$drop();
		}
		$redirect( 'wait' );
	}
	set_transient( $key, 1, 30 );

	$fields = array(
		__( 'Full name', 'rasb' )                      => $name,
		__( 'Email', 'rasb' )                          => $email,
		__( 'Phone', 'rasb' )                          => trim( $code . ' ' . $phone ),
		__( 'Nationality', 'rasb' )                    => $nationality,
		__( 'Living in Bangkok now?', 'rasb' )         => $bangkok,
		__( 'Role', 'rasb' )                           => $role,
		__( 'CV / LinkedIn / Google Drive', 'rasb' )   => '' !== $cv ? $cv : '-',
		__( 'Languages', 'rasb' )                      => $languages,
		__( 'Allowed to work in Thailand?', 'rasb' )   => $permit,
		__( 'Why do you want to work with us?', 'rasb' ) => $why,
		__( 'Skills and experience', 'rasb' )          => $skills,
		__( 'Consents', 'rasb' )                       => __( 'Information correct: yes · OK to contact: yes', 'rasb' ),
	);
	if ( $board ) {
		$fields[ __( 'Files', 'rasb' ) ] = implode( ', ', wp_list_pluck( $files, 'name' ) ) . ' ' . __( '(attached to the email only, not kept on the site)', 'rasb' );
	}

	// 1. Save it first, so nothing is lost if the email fails.
	// Slashed: wp_insert_post() and update_post_meta() unslash their input.
	$entry = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => RASB_APPLICATION_TYPE,
				'post_status'  => 'private',
				/* translators: 1: applicant name, 2: role. */
				'post_title'   => sprintf( __( '%1$s · %2$s', 'rasb' ), $name, $role ),
				'post_content' => '',
				'meta_input'   => array(
					'_rasb_app_fields' => $fields,
					'_rasb_app_email'  => $email,
					'_rasb_app_role'   => $role,
					'_rasb_app_page'   => $back,
					'_rasb_app_mailed' => 0,
				),
			)
		),
		true
	);
	$entry = is_wp_error( $entry ) ? 0 : (int) $entry;

	// 2. Email.
	$lines = array();
	foreach ( $fields as $label => $value ) {
		$lines[] = false !== strpos( $value, "\n" ) || mb_strlen( $value ) > 80 ? "\n" . $label . ":\n" . $value . "\n" : $label . ': ' . $value;
	}
	$lines[] = '';
	$lines[] = __( 'Page:', 'rasb' ) . ' ' . $back;
	if ( $entry ) {
		$lines[] = __( 'Saved in wp-admin → Applications:', 'rasb' ) . ' ' . admin_url( 'post.php?post=' . $entry . '&action=edit' );
	}
	/* translators: 1: applicant name, 2: role. */
	$subject = sprintf( __( '[Website] Job application: %1$s (%2$s)', 'rasb' ), $name, $role );
	$headers = array( 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>', ',', ';' ), '', $name ) . ' <' . $email . '>' );
	$mailed  = wp_mail( rasb_jobs_email(), $subject, implode( "\n", $lines ), $headers, wp_list_pluck( $files, 'path' ) );
	if ( $board ) {
		$drop();
	}

	if ( $entry && $mailed ) {
		update_post_meta( $entry, '_rasb_app_mailed', 1 );
	}
	$redirect( $entry || $mailed ? 'sent' : 'error', $entry || $mailed ? $role_i : -1 );
}

/* -------------------------------------------------------------------------
 * Applications in wp-admin (private, admins only)
 * ---------------------------------------------------------------------- */

add_action( 'init', 'rasb_register_application_type' );
/**
 * Registers "Applications": wp-admin only, admins only, no URL, not in
 * search, REST or sitemaps. Entries can be read and deleted, not created
 * by hand.
 */
function rasb_register_application_type() {
	register_post_type(
		RASB_APPLICATION_TYPE,
		array(
			'labels'              => array(
				'name'               => __( 'Applications', 'rasb' ),
				'singular_name'      => __( 'Application', 'rasb' ),
				'menu_name'          => __( 'Applications', 'rasb' ),
				'all_items'          => __( 'All applications', 'rasb' ),
				'edit_item'          => __( 'Application', 'rasb' ),
				'search_items'       => __( 'Search applications', 'rasb' ),
				'not_found'          => __( 'No applications yet.', 'rasb' ),
				'not_found_in_trash' => __( 'No applications in the trash.', 'rasb' ),
			),
			'description'         => __( 'Job applications sent from the "Work with us" page.', 'rasb' ),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'show_in_rest'        => false,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'can_export'          => true,
			'menu_position'       => 26,
			'menu_icon'           => 'dashicons-id',
			'supports'            => array( 'title' ),
			'map_meta_cap'        => false,
			'capabilities'        => array(
				'edit_post'          => 'manage_options',
				'read_post'          => 'manage_options',
				'delete_post'        => 'manage_options',
				'edit_posts'         => 'manage_options',
				'edit_others_posts'  => 'manage_options',
				'delete_posts'       => 'manage_options',
				'publish_posts'      => 'manage_options',
				'read_private_posts' => 'manage_options',
				'create_posts'       => 'do_not_allow',
			),
		)
	);
}

// Never in a sitemap (WordPress core and Rank Math).
add_filter(
	'wp_sitemaps_post_types',
	static function ( $types ) {
		unset( $types[ RASB_APPLICATION_TYPE ] );
		return $types;
	}
);
add_filter(
	'rank_math/sitemap/exclude_post_type',
	static function ( $exclude, $type ) {
		return RASB_APPLICATION_TYPE === $type ? true : $exclude;
	},
	10,
	2
);

add_action( 'add_meta_boxes_' . RASB_APPLICATION_TYPE, 'rasb_application_meta_box' );
/**
 * "Application details" box on the entry screen.
 */
function rasb_application_meta_box() {
	add_meta_box( 'rasb-application', __( 'Application details', 'rasb' ), 'rasb_application_box', RASB_APPLICATION_TYPE, 'normal', 'high' );
}

/**
 * Prints the application (read only).
 *
 * @param WP_Post $post Entry.
 */
function rasb_application_box( $post ) {
	$fields = get_post_meta( $post->ID, '_rasb_app_fields', true );
	$mailed = (int) get_post_meta( $post->ID, '_rasb_app_mailed', true );
	?>
	<p>
		<?php
		/* translators: %s: date and time. */
		echo esc_html( sprintf( __( 'Received %s.', 'rasb' ), get_the_date( 'j M Y, H:i', $post ) ) );
		echo ' ';
		echo $mailed ? esc_html__( 'Email sent.', 'rasb' ) : '<strong>' . esc_html__( 'The email could NOT be sent: this entry is the only copy.', 'rasb' ) . '</strong>';
		?>
	</p>
	<table class="widefat striped">
		<tbody>
			<?php foreach ( (array) $fields as $rasb_label => $rasb_value ) : ?>
				<tr>
					<th scope="row" style="width:28%"><?php echo esc_html( $rasb_label ); ?></th>
					<td>
						<?php
						if ( is_email( $rasb_value ) ) {
							printf( '<a href="%1$s">%2$s</a>', esc_url( 'mailto:' . $rasb_value ), esc_html( $rasb_value ) );
						} elseif ( preg_match( '#^https?://#i', (string) $rasb_value ) ) {
							printf( '<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>', esc_url( $rasb_value ), esc_html( $rasb_value ) );
						} else {
							echo nl2br( esc_html( (string) $rasb_value ) );
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

add_filter( 'manage_' . RASB_APPLICATION_TYPE . '_posts_columns', 'rasb_application_columns' );
/**
 * List columns: name · role, email, role, email sent, date.
 *
 * @param array $columns Columns.
 * @return array
 */
function rasb_application_columns( $columns ) {
	return array(
		'cb'         => $columns['cb'] ?? '',
		'title'      => __( 'Applicant', 'rasb' ),
		'rasb_email'  => __( 'Email', 'rasb' ),
		'rasb_role'   => __( 'Role', 'rasb' ),
		'rasb_mailed' => __( 'Email sent', 'rasb' ),
		'date'       => __( 'Date', 'rasb' ),
	);
}

add_action( 'manage_' . RASB_APPLICATION_TYPE . '_posts_custom_column', 'rasb_application_column', 10, 2 );
/**
 * List column values.
 *
 * @param string $column  Column.
 * @param int    $post_id Entry.
 */
function rasb_application_column( $column, $post_id ) {
	if ( 'rasb_email' === $column ) {
		$email = (string) get_post_meta( $post_id, '_rasb_app_email', true );
		printf( '<a href="%1$s">%2$s</a>', esc_url( 'mailto:' . $email ), esc_html( $email ) );
	} elseif ( 'rasb_role' === $column ) {
		echo esc_html( (string) get_post_meta( $post_id, '_rasb_app_role', true ) );
	} elseif ( 'rasb_mailed' === $column ) {
		echo get_post_meta( $post_id, '_rasb_app_mailed', true ) ? esc_html__( 'Yes', 'rasb' ) : '<strong>' . esc_html__( 'No', 'rasb' ) . '</strong>';
	}
}

add_filter( 'post_row_actions', 'rasb_application_row_actions', 10, 2 );
/**
 * Entries have no front-end view and no Quick Edit.
 *
 * @param array   $actions Row actions.
 * @param WP_Post $post    Post.
 * @return array
 */
function rasb_application_row_actions( $actions, $post ) {
	if ( RASB_APPLICATION_TYPE === $post->post_type ) {
		unset( $actions['view'], $actions['inline hide-if-no-js'] );
	}
	return $actions;
}
