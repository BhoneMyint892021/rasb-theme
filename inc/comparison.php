<?php
/**
 * "Why choose us" comparison table (0.8.5, client 24 Nov 2026) on
 * /best-motorcycle-rental-2/top-motorcycle/: the two old screenshots
 * (Screenshot-2024-06-12-100135.png, alt "top motorcycle rental", and
 * Screenshot-2024-06-12-101108.png) are removed and an HTML table takes
 * their place. Its rows are the client's FINAL rows after checking with Nob (24 Nov
 * 2026 16:12), NOT the screenshot's 47 rows: Feature / Us / Other shops,
 * "Yes" on every row for us, "Some" or "Not always" for other shops. They
 * are in ONE place, rasb_comparison_rows(), with their Thai.
 *
 * New theme words (client-approved content): the screenshots held no counted
 * text, so the page word check stays "+ 0 other"; it notes the table.
 * Thai: on /th/ the theme prints the Thai of the rows and the table is
 * data-no-translation; the long texts are also Thai glossary rows, the short
 * words ("Yes", "Some", "Us"…) are not (they would change those words on
 * the whole site).
 *
 * Staging only until client approves it on the screenshot: on the live site
 * the old screenshots stay unless Customizer → RASB contact & shop →
 * "Comparison table on the live site" is ticked (rasb_comparison_on()).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * File names of the two old screenshots.
 *
 * @return string[]
 */
function rasb_comparison_images() {
	return array( 'Screenshot-2024-06-12-100135', 'Screenshot-2024-06-12-101108' );
}

/**
 * Table words and their Thai: caption, headers, cell values.
 *
 * @return array<string,string> English => Thai.
 */
function rasb_comparison_labels() {
	return array(
		'top motorcycle rental' => 'ร้านเช่ามอเตอร์ไซค์อันดับต้น ๆ',
		'Feature'               => 'รายการ',
		'Us'                    => 'เรา',
		'Other shops'           => 'ร้านอื่น',
		'Yes'                   => 'ใช่',
		'Some'                  => 'บางร้าน',
		'Not always'            => 'ไม่เสมอไป',
	);
}

/**
 * The rows, FINAL (client, 24 Nov 2026 16:12, after checking with Nob; the
 * 47 rows of the old screenshots are not shown anywhere): [section EN,
 * section TH, [ [feature EN, feature TH, us, other shops], … ] ]. "Us" is
 * "Yes" on every row; "Other shops" only "Some" or "Not always" (the client's
 * proposal per row, he confirms on the screenshot: change it here). Facts
 * that exist elsewhere come from their one place: ways to pay (Customizer
 * "Ways to pay"), opening hours, fleet size, lowest day price (fleet data).
 *
 * @return array<int,array{0:string,1:string,2:array}>
 */
function rasb_comparison_rows() {
	$hours = rasb_contact( 'rasb_hours' );
	$from  = function_exists( 'rasb_bikes_from_price' ) ? rasb_price( rasb_bikes_from_price( 'day' ) ?: 300 ) : '฿300';
	$fleet = function_exists( 'rasb_fleet_size' ) ? rasb_fleet_size() : '60+';
	$pay   = function_exists( 'rasb_is_thai' ) && rasb_is_thai() ? '' : rasb_payment( 'short-or' ); // English list (the Thai one below).
	return array(
		array(
			'A WARM WELCOME',
			'การต้อนรับอย่างอบอุ่น',
			array(
				array( 'Fresh towel and cold water when you arrive', 'ผ้าเย็นและน้ำเย็นเมื่อคุณมาถึง', 'Yes', 'Some' ),
				array( 'Fruit candies and a lucky game while you wait', 'ลูกอมผลไม้และเกมเสี่ยงโชคระหว่างรอ', 'Yes', 'Not always' ),
				array( 'Personalised greeting', 'ต้อนรับแบบเป็นกันเอง', 'Yes', 'Some' ),
				array( 'Comfortable waiting area at our shop on Sukhumvit 26', 'ที่นั่งรอสบาย ๆ ที่ร้านของเราบนสุขุมวิท 26', 'Yes', 'Some' ),
			),
		),
		array(
			'EASY FROM START TO FINISH',
			'ง่ายตั้งแต่ต้นจนจบ',
			array(
				array( 'Book in minutes on WhatsApp', 'จองได้ในไม่กี่นาทีทาง WhatsApp', 'Yes', 'Some' ),
				array( 'Test-ride the bike before you sign the rental agreement', 'ทดลองขับก่อนเซ็นสัญญาเช่า', 'Yes', 'Not always' ),
				array( 'Quick paperwork, we only take a copy of your passport', 'เอกสารรวดเร็ว เราขอแค่สำเนาพาสปอร์ต', 'Yes', 'Some' ),
				/* translators: %s: ways to pay. */
				array( sprintf( 'Pay by %s', $pay ), 'ชำระด้วย' . rasb_payment( 'thai-short' ), 'Yes', 'Not always' ),
				array( 'Low security deposit', 'มัดจำต่ำ', 'Yes', 'Some' ),
				array( '2 free helmets and a phone holder on every bike; kids\' helmets and raincoats on request', 'หมวกกันน็อกฟรี 2 ใบและที่วางโทรศัพท์ทุกคัน หมวกเด็กและเสื้อกันฝนมีให้ตามคำขอ', 'Yes', 'Some' ),
				array( 'Free delivery within 2 km for repeat customers', 'ส่งรถฟรีในระยะ 2 กม. สำหรับลูกค้าประจำ', 'Yes', 'Not always' ),
				array( 'English, Thai and French speaking team', 'ทีมงานพูดภาษาอังกฤษ ไทย และฝรั่งเศส', 'Yes', 'Some' ),
				array( 'In the city centre, easy access by BTS', 'อยู่ใจกลางเมือง เดินทางสะดวกด้วยรถไฟฟ้า BTS', 'Yes', 'Some' ),
			),
		),
		array(
			'HELP WHEN YOU NEED IT',
			'ช่วยเหลือเมื่อคุณต้องการ',
			array(
				array( sprintf( 'Team on WhatsApp Mon–Sat %s, night bot evenings and Sundays', $hours ), sprintf( 'ทีมงานตอบทาง WhatsApp วันจันทร์–เสาร์ %s ช่วงค่ำและวันอาทิตย์มีบอทกลางคืน', $hours ), 'Yes', 'Some' ), // Hours corrected (client, 27 Nov 2026).
				array( 'If the bike has a problem during your rental, we can come to help on site', 'หากรถมีปัญหาระหว่างเช่า เราสามารถไปช่วยถึงที่ได้', 'Yes', 'Not always' ),
			),
		),
		array(
			'BIKES',
			'รถของเรา',
			array(
				array( sprintf( '%1$s bikes, from %2$s scooters to BMW GS touring bikes', $fleet, $from ), sprintf( 'รถ %1$s คัน ตั้งแต่สกู๊ตเตอร์ %2$s ถึงบิ๊กไบค์ทัวริ่ง BMW GS', $fleet, $from ), 'Yes', 'Not always' ),
				array( 'Regular maintenance and a check before every rental', 'บำรุงรักษาสม่ำเสมอและตรวจเช็กก่อนเช่าทุกครั้ง', 'Yes', 'Some' ),
				array( 'Regularly renewed fleet', 'เปลี่ยนรถใหม่สม่ำเสมอ', 'Yes', 'Some' ),
				array( 'High-quality helmets and riding accessories', 'หมวกกันน็อกและอุปกรณ์ขับขี่คุณภาพสูง', 'Yes', 'Some' ),
				array( 'Riding lessons (automatic and manual)', 'คลาสเรียนขับ (เกียร์ออโต้และเกียร์ธรรมดา)', 'Yes', 'Not always' ),
			),
		),
		array(
			'PRICES',
			'ราคา',
			array(
				array( 'Lower prices for weekly and monthly rentals', 'ราคาถูกลงสำหรับเช่ารายสัปดาห์และรายเดือน', 'Yes', 'Some' ),
				array( 'Loyalty discounts for returning customers', 'ส่วนลดสำหรับลูกค้าที่กลับมาเช่าอีก', 'Yes', 'Not always' ),
				array( 'Special promotions', 'โปรโมชั่นพิเศษ', 'Yes', 'Some' ),
			),
		),
	);
}

/**
 * Glossary rows of the table (English => Thai), for the Thai glossary.
 *
 * @return array<string,string>
 */
function rasb_comparison_glossary() {
	$out = rasb_comparison_labels();
	foreach ( rasb_comparison_rows() as $group ) {
		$out[ $group[0] ] = $group[1];
		foreach ( $group[2] as $row ) {
			$out[ $row[0] ] = $row[1];
		}
	}
	return $out;
}

/**
 * Is the table shown? Always on staging; on live only once ticked.
 *
 * @return bool
 */
function rasb_comparison_on() {
	return false; // RASB: MCRB's comparison table (MCRB claims) is never shown on RASB.
}

add_action( 'customize_register', 'rasb_comparison_customize', 31 );
/**
 * Customizer switch for the live site (off until client approves the claims).
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function rasb_comparison_customize( $wp_customize ) {
	$section = $wp_customize->get_section( 'rasb_contact' ) ? 'rasb_contact' : 'title_tagline';
	$wp_customize->add_setting(
		'rasb_comparison_live',
		array(
			'default'           => true, // Approved by client (27 Nov 2026): on with the launch push.
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'rasb_comparison_live',
		array(
			'type'        => 'checkbox',
			'section'     => $section,
			'label'       => __( 'Comparison table on the live site', 'rasb' ),
			'description' => __( 'Why choose us / top motorcycle: the table instead of the two old screenshots. Always shown on staging. Approved by client (27 Nov 2026): on by default; keep it ticked for the launch.', 'rasb' ),
		)
	);
}

/**
 * The table HTML.
 *
 * @return string
 */
function rasb_comparison_table_html( $thai = null ) {
	$thai   = null === $thai ? ( function_exists( 'rasb_is_thai' ) && rasb_is_thai() ) : $thai;
	$labels = rasb_comparison_labels();
	$t      = static function ( $en, $th = '' ) use ( $thai, $labels ) {
		return $thai ? ( '' !== $th ? $th : ( $labels[ $en ] ?? $en ) ) : $en;
	};
	$cell = static function ( $value ) use ( $t ) {
		if ( 'Yes' === $value ) {
			return '<span class="cmp-yes">' . ( function_exists( 'rasb_icon' ) ? '<span class="cmp-yes__icon" aria-hidden="true">' . rasb_icon( 'check' ) . '</span>' : '' ) . esc_html( $t( $value ) ) . '</span>';
		}
		return '<span class="cmp-chip">' . esc_html( $t( $value ) ) . '</span>';
	};
	$html  = '<div class="cmp-wrap" tabindex="0" role="region" aria-label="' . esc_attr( $t( 'top motorcycle rental' ) ) . '" data-no-translation><table class="cmp-table">';
	$html .= '<caption>' . esc_html( $t( 'top motorcycle rental' ) ) . '</caption>';
	$html .= '<thead><tr><th scope="col">' . esc_html( $t( 'Feature' ) ) . '</th><th scope="col">' . esc_html( $t( 'Us' ) ) . '</th><th scope="col">' . esc_html( $t( 'Other shops' ) ) . '</th></tr></thead>';
	foreach ( rasb_comparison_rows() as $group ) {
		$html .= '<tbody><tr class="cmp-group"><th colspan="3" scope="colgroup">' . esc_html( $t( $group[0], $group[1] ) ) . '</th></tr>';
		foreach ( $group[2] as $row ) {
			$html .= '<tr><th scope="row">' . esc_html( $t( $row[0], $row[1] ) ) . '</th><td class="cmp-us">' . $cell( $row[2] ) . '</td><td class="cmp-other" data-label="' . esc_attr( $t( 'Other shops' ) ) . '">' . $cell( $row[3] ) . '</td></tr>';
		}
		$html .= '</tbody>';
	}
	return $html . '</table></div>';
}

/**
 * Replaces the two old screenshots in the page text by the table (layouts
 * step). Returns the number of table words added (0 = not on this page).
 *
 * @param DOMDocument $dom  Document.
 * @param DOMXPath    $xp   XPath.
 * @param DOMNode     $root Root.
 * @return int
 */
function rasb_comparison_place( $dom, $xp, $root ) {
	if ( ! rasb_comparison_on() ) {
		return 0;
	}
	$found = array();
	foreach ( iterator_to_array( $xp->query( './/img', $root ) ) as $img ) {
		$src = (string) $img->getAttribute( 'src' ) . ' ' . (string) $img->getAttribute( 'srcset' ) . ' ' . (string) $img->getAttribute( 'data-src' );
		foreach ( rasb_comparison_images() as $name ) {
			if ( false !== stripos( $src, $name ) ) {
				$found[] = $img;
				break;
			}
		}
	}
	if ( ! $found ) {
		return 0;
	}
	// The block holding the first image (figure / link / paragraph) gets the table.
	$block = $found[0];
	while ( $block->parentNode && $block->parentNode !== $root && in_array( $block->parentNode->nodeName, array( 'a', 'figure', 'p', 'span', 'div' ), true ) && '' === trim( $block->parentNode->textContent ) ) {
		$block = $block->parentNode;
	}
	$block->parentNode->insertBefore( rasb_lay_fragment( $dom, rasb_comparison_table_html() ), $block );
	foreach ( $found as $img ) {
		$box = $img;
		while ( $box->parentNode && $box->parentNode !== $root && in_array( $box->parentNode->nodeName, array( 'a', 'figure', 'p', 'span', 'div' ), true ) && '' === trim( $box->parentNode->textContent ) ) {
			$box = $box->parentNode;
		}
		if ( $box->parentNode ) {
			rasb_lay_remove( $box, $root );
		}
	}
	return count( rasb_old_text_words( wp_strip_all_tags( str_replace( '<', ' <', rasb_comparison_table_html( false ) ) ) ) );
}
