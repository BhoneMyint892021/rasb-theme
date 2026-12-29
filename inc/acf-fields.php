<?php
/**
 * ACF field groups, registered in code (works with free ACF, no repeater).
 *
 * - "Bike" fields: shown on pages that use the "Bike page" template.
 * - "Homepage" fields: shown on the page set as the front page.
 *
 * If the site already has its own field group with these names, return
 * false from the 'rasb_register_acf_fields' filter to skip this one.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

add_action( 'acf/init', 'rasb_register_acf_fields' );
/**
 * Registers the local field groups.
 */
function rasb_register_acf_fields() {
	if ( ! function_exists( 'acf_add_local_field_group' ) || ! apply_filters( 'rasb_register_acf_fields', true ) ) {
		return;
	}

	$f = rasb_bike_field_names();

	acf_add_local_field_group(
		array(
			'key'                   => 'group_rasb_bike',
			'title'                 => __( 'Bike', 'rasb' ),
			'position'              => 'acf_after_title',
			'style'                 => 'default',
			'label_placement'       => 'top',
			'location'              => array(
				array(
					array(
						'param'    => 'page_template',
						'operator' => '==',
						'value'    => RASB_BIKE_TEMPLATE,
					),
				),
			),
			'fields'                => array(
				array(
					'key'          => 'field_rasb_bike_name',
					'name'         => $f['name'],
					'label'        => __( 'Bike name (short)', 'rasb' ),
					'type'         => 'text',
					'instructions' => __( 'Shown on cards and in the WhatsApp message, e.g. "Honda Click 125". Empty = page title.', 'rasb' ),
					'wrapper'      => array( 'width' => '50' ),
				),
				array(
					'key'          => 'field_rasb_bike_lead',
					'name'         => $f['lead'],
					'label'        => __( 'Short intro', 'rasb' ),
					'type'         => 'textarea',
					'rows'         => 2,
					'instructions' => __( 'One or two sentences under the title, e.g. "Light, easy and cheap on fuel." Only on this bike page (not a meta description: Rank Math does SEO). Empty = the default line of this bike, else the first real sentence of the page text.', 'rasb' ),
				),
				array(
					'key'           => 'field_rasb_bike_class',
					'name'          => $f['class'],
					'label'         => __( 'Class', 'rasb' ),
					'type'          => 'select',
					'choices'       => rasb_bike_classes(),
					'default_value' => 'scooter',
					'return_format' => 'value',
					'wrapper'       => array( 'width' => '25' ),
				),
				array(
					'key'     => 'field_rasb_engine_cc',
					'name'    => $f['engine_cc'],
					'label'   => __( 'Engine (cc)', 'rasb' ),
					'type'    => 'number',
					'min'     => 0,
					'wrapper' => array( 'width' => '25' ),
				),
				array(
					'key'     => 'field_rasb_price_day',
					'name'    => $f['price_day'],
					'label'   => __( 'Price per day (THB)', 'rasb' ),
					'type'    => 'number',
					'min'     => 0,
					'wrapper' => array( 'width' => '25' ),
				),
				array(
					'key'          => 'field_rasb_price_week',
					'name'         => $f['price_week'],
					'label'        => __( 'Price per week (THB)', 'rasb' ),
					'type'         => 'number',
					'min'          => 0,
					'instructions' => __( 'Total for 7 days.', 'rasb' ),
					'wrapper'      => array( 'width' => '25' ),
				),
				array(
					'key'          => 'field_rasb_price_month',
					'name'         => $f['price_month'],
					'label'        => __( 'Price per month (THB)', 'rasb' ),
					'type'         => 'number',
					'min'          => 0,
					'instructions' => __( 'Total for 30 days.', 'rasb' ),
					'wrapper'      => array( 'width' => '25' ),
				),
				array(
					'key'     => 'field_rasb_deposit',
					'name'    => $f['deposit'],
					'label'   => __( 'Deposit (THB)', 'rasb' ),
					'type'    => 'number',
					'min'     => 0,
					'wrapper' => array( 'width' => '25' ),
				),
				array(
					'key'           => 'field_rasb_bike_photo',
					'name'          => $f['photo'],
					'label'         => __( 'Photo', 'rasb' ),
					'type'          => 'image',
					'return_format' => 'id',
					'preview_size'  => 'medium',
					'instructions'  => __( 'Empty = featured image.', 'rasb' ),
					'wrapper'       => array( 'width' => '40' ),
				),
				array(
					'key'     => 'field_rasb_more_photos',
					'label'   => __( 'More photos', 'rasb' ),
					'type'    => 'message',
					'message' => __( 'Shown in the bike page gallery after Photo, in this order (Photo 2, Photo 3, Photo 4, Photo 5).', 'rasb' ),
				),
				array(
					'key'           => 'field_rasb_bike_photo_2',
					'name'          => $f['photo_2'],
					'label'         => __( 'Photo 2', 'rasb' ),
					'type'          => 'image',
					'return_format' => 'id',
					'preview_size'  => 'thumbnail',
					'wrapper'       => array( 'width' => '25' ),
				),
				array(
					'key'           => 'field_rasb_bike_photo_3',
					'name'          => $f['photo_3'],
					'label'         => __( 'Photo 3', 'rasb' ),
					'type'          => 'image',
					'return_format' => 'id',
					'preview_size'  => 'thumbnail',
					'wrapper'       => array( 'width' => '25' ),
				),
				array(
					'key'           => 'field_rasb_bike_photo_4',
					'name'          => $f['photo_4'],
					'label'         => __( 'Photo 4', 'rasb' ),
					'type'          => 'image',
					'return_format' => 'id',
					'preview_size'  => 'thumbnail',
					'wrapper'       => array( 'width' => '25' ),
				),
				array(
					'key'           => 'field_rasb_bike_photo_5',
					'name'          => $f['photo_5'],
					'label'         => __( 'Photo 5', 'rasb' ),
					'type'          => 'image',
					'return_format' => 'id',
					'preview_size'  => 'thumbnail',
					'wrapper'       => array( 'width' => '25' ),
				),
				array(
					'key'           => 'field_rasb_bike_old_photos',
					'name'          => $f['old_photos'],
					'label'         => __( 'Photos from the old page text', 'rasb' ),
					'type'          => 'select',
					'choices'       => array(
						'show' => __( 'Show', 'rasb' ),
						'hide' => __( 'Hide', 'rasb' ),
					),
					'default_value' => 'hide',
					'return_format' => 'value',
					'instructions'  => __( 'Hide (default) = the images of the old page text are shown nowhere: not in the gallery, not in the page text. Broken images (missing file) are always removed.', 'rasb' ),
				),
				array(
					'key'          => 'field_rasb_specs',
					'name'         => $f['specs'],
					'label'        => __( 'Specs', 'rasb' ),
					'type'         => 'textarea',
					'rows'         => 8,
					'new_lines'    => '',
					'instructions' => __( 'One per line, "Label: value". Example: "Fuel tank: 5.5 L".', 'rasb' ),
					'wrapper'      => array( 'width' => '60' ),
				),
				array(
					'key'           => 'field_rasb_hide_old_text',
					'name'          => $f['hide_text'],
					'label'         => __( 'Hide old page text', 'rasb' ),
					'type'          => 'true_false',
					'ui'            => 1,
					'default_value' => 0,
					'instructions'  => __( 'On: the text written in the page editor (old Elementor text) is not shown on this bike page. Lines with prices are always hidden anyway.', 'rasb' ),
				),
			),
		)
	);

	acf_add_local_field_group(
		array(
			'key'      => 'group_rasb_home',
			'title'    => __( 'Homepage sections', 'rasb' ),
			'position' => 'normal',
			'location' => array(
				array(
					array(
						'param'    => 'page_type',
						'operator' => '==',
						'value'    => 'front_page',
					),
				),
			),
			'fields'   => array(
				array(
					'key'          => 'field_rasb_home_hero_title',
					'name'         => 'rasb_home_hero_title',
					'label'        => __( 'Hero title', 'rasb' ),
					'type'         => 'text',
					'instructions' => __( 'Main H1 of the homepage. The part after "|" is orange. Empty = "Your motorbike in Bangkok,|sorted today."', 'rasb' ),
				),
				array(
					'key'          => 'field_rasb_home_hero_text',
					'name'         => 'rasb_home_hero_text',
					'label'        => __( 'Hero text', 'rasb' ),
					'type'         => 'textarea',
					'rows'         => 2,
					'instructions' => __( 'Empty = price line built from the bike prices ("Scooters from ฿300 a day…").', 'rasb' ),
				),
				array(
					'key'           => 'field_rasb_home_hero_video',
					'name'          => 'rasb_home_hero_video',
					'label'         => __( 'Hero video (MP4)', 'rasb' ),
					'type'          => 'file',
					'return_format' => 'url',
					'mime_types'    => 'mp4',
					'instructions'  => __( 'Optional: plays in the hero photo box instead of the photo. Keep it short, muted and small (about 3 MB). Only played on screens of 900px and more.', 'rasb' ),
					'wrapper'       => array( 'width' => '50' ),
				),
				array(
					'key'           => 'field_rasb_home_hero_image',
					'name'          => 'rasb_home_hero_image',
					'label'         => __( 'Hero image', 'rasb' ),
					'type'          => 'image',
					'return_format' => 'id',
					'preview_size'  => 'medium',
					'instructions'  => __( 'Replaces the theme shop photo in the hero box (and is the video poster). Landscape, 4:3.', 'rasb' ),
					'wrapper'       => array( 'width' => '50' ),
				),
				array(
					'key'          => 'field_rasb_home_services',
					'name'         => 'rasb_home_services',
					'label'        => __( 'Services', 'rasb' ),
					'type'         => 'textarea',
					'rows'         => 6,
					'instructions' => __( 'One service per line: "Title | Short text | link". The link is optional (adds "Learn more →"). Empty = default services.', 'rasb' ),
				),
				array(
					'key'          => 'field_rasb_home_reviews',
					'name'         => 'rasb_home_reviews',
					'label'        => __( 'Reviews', 'rasb' ),
					'type'         => 'textarea',
					'rows'         => 8,
					'instructions' => __( 'Real customer reviews only. One review per block, blocks separated by an empty line. First line: "Name | Google | 5" (source, stars), next lines: the review. The first 3 are shown.', 'rasb' ),
				),
				array(
					'key'          => 'field_rasb_home_reviews_shortcode',
					'name'         => 'rasb_home_reviews_shortcode',
					'label'        => __( 'Reviews shortcode', 'rasb' ),
					'type'         => 'text',
					'instructions' => __( 'Optional, e.g. a Google reviews plugin shortcode. Shown instead of the reviews above.', 'rasb' ),
				),
				array(
					'key'          => 'field_rasb_home_faq',
					'name'         => 'rasb_home_faq',
					'label'        => __( 'FAQ', 'rasb' ),
					'type'         => 'textarea',
					'rows'         => 10,
					'instructions' => __( 'One question per block, blocks separated by an empty line. First line = question, next lines = answer.', 'rasb' ),
				),
			),
		)
	);

	acf_add_local_field_group(
		array(
			'key'      => 'group_rasb_contact',
			'title'    => __( 'Contact page', 'rasb' ),
			'position' => 'acf_after_title',
			'location' => array(
				array(
					array(
						'param'    => 'page_template',
						'operator' => '==',
						'value'    => RASB_CONTACT_TEMPLATE,
					),
				),
			),
			'fields'   => array(
				array(
					'key'          => 'field_rasb_contact_title',
					'name'         => 'rasb_contact_title',
					'label'        => __( 'Title (H1)', 'rasb' ),
					'type'         => 'text',
					'instructions' => __( 'Empty = "Talk to us before you ride".', 'rasb' ),
				),
				array(
					'key'          => 'field_rasb_contact_intro',
					'name'         => 'rasb_contact_intro',
					'label'        => __( 'Intro', 'rasb' ),
					'type'         => 'textarea',
					'rows'         => 3,
					'instructions' => __( 'Empty = default text. Address, hours, directions and payment are in Appearance > Customize > RASB contact & shop.', 'rasb' ),
				),
			),
		)
	);

	acf_add_local_field_group(
		array(
			'key'      => 'group_rasb_jobs',
			'title'    => __( 'Work with us', 'rasb' ),
			'position' => 'acf_after_title',
			'location' => array(
				array(
					array(
						'param'    => 'page_template',
						'operator' => '==',
						'value'    => RASB_JOBS_TEMPLATE,
					),
				),
			),
			'fields'   => array(
				array(
					'key'           => 'field_rasb_jobs_roles',
					'name'          => 'rasb_jobs_roles',
					'label'         => __( 'Roles', 'rasb' ),
					'type'          => 'textarea',
					'rows'          => 4,
					'default_value' => rasb_jobs_default_roles(),
					'instructions'  => __( 'One role per line: "Title · tag · tag" (e.g. "Scooter Driving Instructor · Freelance"). Each line is a card on the page and a choice in the form. Empty = "Scooter Driving Instructor · Freelance". H1 and intro: "Page header" fields (empty = "Work with us" and the default intro). Applications go to the "Job applications email" (Customize → RASB contact & shop) and to Applications in the admin menu.', 'rasb' ),
				),
			),
		)
	);

	acf_add_local_field_group(
		array(
			'key'      => 'group_rasb_second_hand',
			'title'    => __( 'Second-hand page', 'rasb' ),
			'position' => 'acf_after_title',
			'location' => array(
				array(
					array(
						'param'    => 'page_template',
						'operator' => '==',
						'value'    => RASB_SECOND_HAND_TEMPLATE,
					),
				),
			),
			'fields'   => array(
				array(
					'key'           => 'field_rasb_sale_show_old_text',
					'name'          => 'rasb_sale_show_old_text',
					'label'         => __( 'Show old page text', 'rasb' ),
					'type'          => 'true_false',
					'ui'            => 1,
					'default_value' => 0,
					'instructions'  => __( 'Off (default): the text written in the page editor is not shown; the page shows "Every bike we sell comes from our own rental fleet…" instead. On: the old text is shown (without its lines about ownership transfer and documents).', 'rasb' ),
				),
			),
		)
	);

	acf_add_local_field_group(
		array(
			'key'      => 'group_rasb_page_header',
			'title'    => __( 'Page header', 'rasb' ),
			'position' => 'acf_after_title',
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'page',
					),
					array(
						'param'    => 'page_type',
						'operator' => '!=',
						'value'    => 'front_page',
					),
					array(
						'param'    => 'page_template',
						'operator' => '!=',
						'value'    => RASB_BIKE_TEMPLATE,
					),
					array(
						'param'    => 'page_template',
						'operator' => '!=',
						'value'    => RASB_CONTACT_TEMPLATE,
					),
				),
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'post',
					),
				),
			),
			'fields'   => array(
				array(
					'key'          => 'field_rasb_page_title',
					'name'         => 'rasb_page_title',
					'label'        => __( 'H1 (optional)', 'rasb' ),
					'type'         => 'text',
					'instructions' => __( 'Empty = page title (category pages: "Automatic scooter rental in Bangkok"...).', 'rasb' ),
				),
				array(
					'key'          => 'field_rasb_page_eyebrow',
					'name'         => 'rasb_page_eyebrow',
					'label'        => __( 'Eyebrow (optional)', 'rasb' ),
					'type'         => 'text',
					'instructions' => __( 'Yellow pill above the H1, e.g. "Driving classes".', 'rasb' ),
					'wrapper'      => array( 'width' => '50' ),
				),
				array(
					'key'          => 'field_rasb_page_chips',
					'name'         => 'rasb_page_chips',
					'label'        => __( 'Chips (optional)', 'rasb' ),
					'type'         => 'textarea',
					'rows'         => 3,
					'instructions' => __( 'One per line, e.g. "2-hour lesson".', 'rasb' ),
					'wrapper'      => array( 'width' => '50' ),
				),
				array(
					'key'          => 'field_rasb_page_lead',
					'name'         => 'rasb_page_lead',
					'label'        => __( 'Hero text', 'rasb' ),
					'type'         => 'textarea',
					'rows'         => 2,
					'instructions' => __( 'Text under the H1. Empty = the first real sentence of the page text (8+ words; never old lines like "#1 motorbike rental…", "since 2013", "From 200THB / day"), else nothing. Category pages: empty = the short text of the bike class.', 'rasb' ),
				),
				array(
					'key'           => 'field_rasb_page_hero_image',
					'name'          => 'rasb_page_hero_image',
					'label'         => __( 'Hero image (category and Second-hand pages)', 'rasb' ),
					'type'          => 'image',
					'return_format' => 'id',
					'preview_size'  => 'medium',
					'instructions'  => __( 'Photo on the right of the dark hero. Empty = the best bike photo of the class (Second-hand page: of the touring and big scooter bikes), trimmed when possible, on a white card.', 'rasb' ),
				),
			),
		)
	);

	acf_add_local_field_group(
		array(
			'key'      => 'group_rasb_category',
			'title'    => __( 'Bike category', 'rasb' ),
			'position' => 'acf_after_title',
			'location' => array(
				array(
					array(
						'param'    => 'page_template',
						'operator' => '==',
						'value'    => RASB_CATEGORY_TEMPLATE,
					),
				),
			),
			'fields'   => array(
				array(
					'key'           => 'field_rasb_category_class',
					'name'          => 'rasb_category_class',
					'label'         => __( 'Bikes shown', 'rasb' ),
					'type'          => 'select',
					'choices'       => rasb_bike_classes() + array( 'all' => __( 'All bikes (with tabs)', 'rasb' ) ),
					'allow_null'    => 1, // No default: a default was saved / previewed as "scooter" on the big scooter page.
					'return_format' => 'value',
					'instructions'  => __( 'Empty = the class of the page URL (automatic-scooters, city-bikes, big-scooter-rental-bangkok, bangkok-big-bike-rentals, best-motorbikes-rentals-in-bangkok), else automatic scooters. Tools → RASB tools → Assign page templates sets it.', 'rasb' ),
				),
				array(
					'key'          => 'field_rasb_category_faq',
					'name'         => 'rasb_category_faq',
					'label'        => __( 'Quick answers', 'rasb' ),
					'type'         => 'textarea',
					'rows'         => 8,
					'instructions' => __( 'One question per block, blocks separated by an empty line: first line = question, next lines = answer. Empty = the first 3 homepage FAQ items.', 'rasb' ),
				),
			),
		)
	);
}
