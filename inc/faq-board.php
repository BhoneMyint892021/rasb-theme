<?php
/**
 * FAQ page list (client, 8 Dec 2026): ALL of MRB's questions and answers, plus
 * every old RASB question.
 *
 * - Old RASB questions keep their old answer text word for word (the English
 *   text of the old page /questions-and-answers/, read 8 Dec 2026).
 * - Same question on MRB: MRB's answer first, then the old RASB answer (like MCRB).
 * - MRB-only questions follow, with MRB's answer (motorbikerentalsbangkok.com
 *   FAQ page, read 8 Dec 2026). Facts that differ on MRB use RASB's facts
 *   (hours: Mon–Sat, Sunday closed; payment list from the Customizer).
 * - "Do you provide insurance?": MRB's answer, the same as on MRB and MCRB
 *   (client, 8 Dec 2026).
 * - Rental rules confirmed by Nob (client, 28 Dec 2026): new answers for "What do I
 *   need", delivery and minimum rental, and 3 new questions (booking fee and
 *   cancelling, pick-up and return place, accident). One old sentence is removed:
 *   "If you have an international driving license … third party insurance."
 * Contradictions between old lines and today's facts: docs/faq-contradictions.md.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * FAQ rows: [question, MRB answer or '', old RASB answer or '', topic key].
 *
 * @return array<int,array{0:string,1:string,2:string,3:string}>
 */
function rasb_faq_board_rows() {
	$pay = function_exists( 'rasb_payment' ) ? rasb_payment( 'and' ) : 'cash, bank transfer, Visa, Mastercard, Wise, Revolut and crypto';
	$hours = 'Mon–Sat 10:00–18:00, closed on Sunday';
	return array(
		// Old RASB questions, in the old order.
		array( 'What do I need to rent a scooter ?', 'A copy of your passport and the deposit (฿2,000 to ฿50,000, depending on the bike). We copy your passport and give it straight back. Riders must hold the licence required by Thai law.', 'You need to come to our shop with your passport and deposit of 2000 thb. We will copy your passport and give you back the original. We DO NOT keep your original passport.', 'before' ),
		array( 'When can I pay the rent ?', 'When you pick up the bike. We take ' . $pay . '.', 'You can pay by cash and the price depends on the type of the scooter you take and the rental length. If you want, you can pay by bank transfer.', 'pay' ),
		array( 'What type of fuel can I use ?', 'Gasohol 95. Please return the bike with the same fuel level.', 'Don’t use the diesel because this damages the vehicle. Please use Gasohol 95.', 'ride' ),
		array( 'Can I extend the rent ?', 'Yes. Message us on WhatsApp before your return date and we’ll extend it. You can pay for the extra days by bank transfer, Wise or Revolut, or at the shop.', 'Yes, before you must call or send us a message. For the payment, you can make by bank transfer, You Don’t need to go to our office for more convenience. But you are always welcome to come and see us directly at the shop.', 'pay' ),
		array( 'It’s possible to pick up collect the scooter at my hotel ?', 'Returning customers get free delivery within 2 km of our shop. For all other deliveries, please ask us first. The fee depends on the distance: 3–5 km ฿300, 6–10 km ฿500, 11–15 km ฿600. For more than 15 km, we agree the price with you.', 'Yes, we offer delivery for repeated customers.', 'contact' ),
		array( 'Where can I take the scooter ?', 'Anywhere in Bangkok. Trips outside Bangkok are only allowed on bikes of 250cc and above.', 'Our address is: Sukhumvit 26 Road, 39/4 Soi Atthakrawi1, Khwang, Khlong Tan, Ket Khlong Toei, Bangkok 10110', 'ride' ),
		array( 'How many people can be on the scooter ?', 'Two at most: the rider and one passenger.', 'The scooters are available for 2 people only.', 'before' ),
		array( 'Who can drive the scooter ?', 'Only the people who signed the contract can drive the scooter.', 'Only the people who signed the contract is allowed to drive the scooter.', 'before' ),
		array( 'How to contact us ?', 'WhatsApp +66 90 542 3035 is the fastest. You can also call us or use the contact form. Open ' . $hours . '.', 'By telephone090-542-3035 (WhatsApp or phone call) Or by email:CONTACT@RENTASCOOTERBANGKOK.COM', 'contact' ),
		// MRB-only questions (MRB wording, "motorbike" kept as on MRB).
		array( 'Is riding a scooter or motorbike in Bangkok for me?', 'If you have ridden before, a scooter is the quickest way around Bangkok. New to riding? Take a lesson with us first, on an automatic or a manual bike.', '', 'before' ),
		array( 'What is the minimum rental?', 'One day. For 1 to 6 days you pay the daily rate. From 7 days you get the weekly or monthly rate, which costs less per day.', '', 'before' ),
		array( 'When do I get my deposit back?', 'When you return the bike in the same condition. You can pay the deposit in cash, by bank transfer, Wise or Revolut.', '', 'pay' ),
		array( 'Do you provide helmets?', 'Yes, two helmets come free with every bike. Kids’ helmets and raincoats are available on request.', '', 'safety' ),
		array( 'Is it safe to drive a motorbike in Bangkok?', 'Rent A Scooter Bangkok believes that riding a scooter in Bangkok is very safe, as long as you pay attention to what is going on around you. There are risks involved in driving a scooter in every city in the world, and Bangkok is no exception. Please be safe when you are operating your rental scooter. You should always wear your helmet, regardless of how safe you feel without one. If you would like to build confidence on a scooter or motorbike first before renting, we also offer scooter and motorbike driving lessons.', '', 'safety' ),
		array( 'Do you provide insurance?', 'Every bike has the standard compulsory motor insurance required by Thai law (Por Ror Bor).', '', 'safety' ),
		array( 'Do you provide driving licenses?', 'We teach you to ride, automatic or manual, and help you prepare for the practical riding test. We don’t help with licence applications or documents.', '', 'before' ),
		array( 'Are motorbikes allowed outside of Bangkok?', 'Yes, on bikes of 250cc and above. Smaller scooters stay in Bangkok.', '', 'ride' ),
		// New questions (client, 28 Dec 2026, rental rules confirmed by Nob).
		array( 'Is there a booking fee, and can I cancel?', 'Booking is free: you pay nothing until you are at our shop. If your plans change, please tell us at least 3 days (72 hours) before.', '', 'pay' ),
		array( 'Where do I pick up and return the bike?', 'At our shop on Sukhumvit 26. If you need another place, please agree it with us first.', '', 'contact' ),
		array( 'What if I have an accident or damage the bike?', 'Call us right away on +66 90 542 3035. If someone is hurt, call an ambulance first (1669). We will help you and check the damage case by case.', '', 'safety' ),
	);
}

/** Prints the FAQ list in the board design (first 2 open). */
function rasb_faq_board_items() {
	echo '<div style="display:flex;flex-direction:column;gap:12px">';
	foreach ( rasb_faq_board_rows() as $i => $row ) {
		list( $q, $new, $old ) = $row;
		echo '<details class="q"' . ( $i < 2 ? ' open' : '' ) . '><summary>' . esc_html( $q ) . '</summary>';
		if ( '' !== $new ) {
			echo '<p style="color:var(--ink)">' . esc_html( $new ) . '</p>';
		}
		if ( '' !== $old ) {
			echo '<p>' . esc_html( $old ) . '</p>';
		}
		echo '</details>';
	}
	echo '</div>';
}

/**
 * FAQ topics (display only, like MCRB): key => label.
 *
 * @return array<string,string>
 */
function rasb_faq_board_topics() {
	return array(
		'before'  => 'Before you rent',
		'pay'     => 'Payment & deposit',
		'safety'  => 'Safety & insurance',
		'ride'    => 'Riding & fuel',
		'contact' => 'Pick-up & contact',
	);
}

/** Number of FAQ answers. */
function rasb_faq_board_count() {
	return count( rasb_faq_board_rows() );
}

/** Topics list for the side column: links with counts (MCRB style). */
function rasb_faq_board_topic_nav() {
	$count = array();
	foreach ( rasb_faq_board_rows() as $row ) {
		$count[ $row[3] ] = ( $count[ $row[3] ] ?? 0 ) + 1;
	}
	echo '<nav class="fq-topics" aria-label="Topics"><span class="fq-label">Topics</span>';
	$i = 0;
	foreach ( rasb_faq_board_topics() as $key => $label ) {
		printf(
			'<a href="#fq-%1$s"%4$s>%2$s<span>%3$d</span></a>',
			esc_attr( $key ),
			esc_html( $label ),
			(int) ( $count[ $key ] ?? 0 ),
			0 === $i++ ? ' aria-current="true"' : ''
		);
	}
	echo '</nav>';
}

/** The questions, grouped by topic: "01 Before you rent" + accordions (MCRB style). */
function rasb_faq_board_groups() {
	$rows  = rasb_faq_board_rows();
	$first = true;
	$n     = 0;
	foreach ( rasb_faq_board_topics() as $key => $label ) {
		$items = array_filter(
			$rows,
			function ( $r ) use ( $key ) {
				return $r[3] === $key;
			}
		);
		if ( ! $items ) {
			continue;
		}
		++$n;
		printf( '<div class="fq-group" id="fq-%1$s"><h2 class="fq-gh"><span>%2$02d</span>%3$s</h2>', esc_attr( $key ), (int) $n, esc_html( $label ) );
		foreach ( $items as $row ) {
			list( $q, $new, $old ) = $row;
			echo '<details class="fq"' . ( $first ? ' open' : '' ) . '><summary>' . esc_html( $q ) . '<i aria-hidden="true"></i></summary><div class="fq-a">';
			if ( '' !== $new ) {
				echo '<p>' . esc_html( $new ) . '</p>';
			}
			if ( '' !== $old ) {
				echo '<p class="fq-old">' . esc_html( $old ) . '</p>';
			}
			echo '</div></details>';
			$first = false;
		}
		echo '</div>';
	}
	echo '<p class="fq-none" hidden>No answer found. Ask us on WhatsApp.</p>';
}
