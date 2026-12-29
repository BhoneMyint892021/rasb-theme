<?php
/**
 * /home-ru/ (client, 11 Dec 2026: 165 Google clicks in 3 months): the new
 * homepage layout (template-parts/home-board.php) with the old Russian page
 * text word for word, in the same places as the English homepage's old text:
 *
 * - hero: the old slide (title, line, button "Аренда скутера");
 * - fleet heading: "ПОЕХАЛИ" (the old heading above the brand list);
 * - reviews: "ОТЗЫВЫ" and the page's own 5 old reviews (instead of MRB's 3);
 * - about: "О НАС" and the old paragraph;
 * - videos: "RENT A SCOOTER ВИДЕО";
 * - why rent with us: the 4 old cards and the 4 old tiles;
 * - "Bangkok office" (the same words as the English homepage).
 *
 * The theme's own labels (booking card, fleet, lessons, FAQ, footer) stay
 * as on the English homepage. Old price figures in the old reviews are
 * hidden ("3000 baht", "900 baht"), the rest of the line stays, like every
 * page; today's deposit "2000 батов" stays visible (like the English
 * homepage). The board word check lists /home-ru/ (Tools → RASB tools).
 *
 * The texts are the old Elementor texts of page 5939 as published on live
 * (11 Dec 2026), typos and glued words kept.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Old Russian texts.
 *
 * @return array<string,mixed>
 */
function rasb_home_ru_texts() {
	return array(
		'h1'      => 'Компания по аренде скутеров №1 в Бангкоке',
		'lead'    => 'Самый простой и быстрый способ путешествовать по Бангкоку',
		'button'  => 'Аренда скутера',
		'fleet'   => 'ПОЕХАЛИ',
		'reviews' => 'ОТЗЫВЫ',
		'about_h' => 'О НАС',
		'about'   => 'После короткого пребывания в столице Тайланда, все сразу замечают что Бангкок – переполненныйгород .В нём всегда есть пробки.Мы решили найти способ оказания помощи людям, предлагая им наши мотобайки. Благодаря долголетному опыту в этой сфере.Мы знаем, что мотобайк является самым оптимальным транспортом для передвижения по городу. Это быстро, недорого и очень приятно. Вот почему мы решили открыть прокат скутеров. Наша задача – предлагать вам в любое время наилучшие моделипо самым низким ценам.Цель нашей компаний – свобода, безапосность, экономиявремени и денег.Наши предложения – ежедневные, еженеделные,ежемесячные. В приложении к прокату мы предоставляем улугу страхования ответственности перед треьими лицами и также мы даем клиентам шлем.',
		'videos'  => 'RENT A SCOOTER ВИДЕО',
		// English tab heading => [Russian heading, Russian text].
		'tabs'    => array(
			'Our process'      => array( 'КАК МЫ РАБОТАЕМ ?', 'Вы можете арендовать наши скутеры посуточно, понедельно, помесячно. если вы арендуете понедельно или помесячно, предоставляем скидки . Аренда должна быть уплачена в начале месяца. Депозит – для каждого скутера 2000 батов. Цены на аренду включают страхование ответственности перед треьтими лицами и два шлема.' ),
			'Our brands'       => array( 'НАШИ МОДЕЛИ', 'Посмотрите наши модели и их цены.У нас большое разнобразие : HondaClick до Honda MSX 125. Свяжитесь с нами по телефону или по электронному адресу , чтобы арендовать специальновыбранный скутер.' ),
			'Professional'     => array( 'ЭКСПЕРТЫ', 'Будучи экспертом в свере аренды мотобайков с 2013 года, мы прекрасно понимаем спрос клиентов и как соотствествовать их требованиям. Этодаетнамвозможнос тьпредлогатьнайлушиеуслуги.' ),
			'Highly available' => array( 'ОЧЕНЬ ДОСТУПНО', 'Cекрет нашего успеха состоит в высокой доступности наших скутеров в отличии наших конкурентов. Мы постоянно обновляем парк мотобайков и скутеров. На данный момент мы имеем 70 скутеров. Вы наверняка найдете вам подходящии скутер' ),
		),
		// Tiles, in order: [title, line, back text].
		'tiles'   => array(
			array( 'Современный авто-парк', 'Мы предоставляем последные модели', 'НАШИ 70 СКУТЕРОВ- ОТРЕМОНТИРОВАЛИ ЧТОБЫ ВАМ ПРЕДЛАГАТЬ ЛУЧШИЕ УСЛИГИ.' ),
			array( 'Безопасность', 'Наш приоритет', 'МЫ ДАЕМ 2 ШЛЕМА С КАЖДЫМ СКУТЕРОМ' ),
			array( 'Хорошое качество', 'Мы предлагаем самый лучший', 'МЫ КАЖДЫЙ РАЗ ПРОВЕРАЕМ И ИСПЫТАЕМ НАШИ МОДЕЛИ' ),
			array( 'Страхование', 'Можете езжать спокойно', 'МЫ ПРЕДОСТАВЛЯЕМ УЛУГУ СТРАХОВАНИЯ ОТВЕТСТВЕННОСТИ ПЕРЕД ТРЕЬИМИ ЛИЦАМИ' ),
		),
		// Old reviews of the page: [text, name]. Old price figures hidden.
		'quotes'  => array(
			array( 'Very nice service and there scooters are in really good conditions. I rented one for 6 months. They were so nice that I ended up partying with the boss. Definitely the best place to rent a scooter in town.', 'MAXIM VDN' ),
			array( 'We rented a scooter for 15 days from Rent A Scooter Bangkok on the advice of a friend and we were not disappointed! A great welcome, thanks to Esther for her professionalism and efficiency. A very good value for money !', 'Mallory V' ),
			array( 'We rented 2 scooters for one week at rent a scooter. The prices are very good and you can choose in between many options.During that week i had an accident with the scooter. The staff there was more concerned about me than of the scooter, and didnt even try to rip off my money where many other people would have tried!!! They were just so polite and human. There is no other place to rent a scooter for me anymore. Everytime when im in Bangkok i will rent my scooter at this place ! Thank you', 'CRONALDO11' ),
			array( 'Absolutely brilliant!! We found this place online. Grabbed a taxi from central Bangkok. It took us roughly 30-45min. Once here we were greeted by 2 of the most friendliest guys. They showed us the scooters available and explained what would be best for us journey. We paid a deposit and for the scooter. The scooter was amazing! It was extremely reliable and easy to ride. They keep their scooters in great nik. If your in Bangkok and want to travel without spending loads of money! Come to rent a scooter! I promise you will not regret it.', 'PROTRAVELER199' ),
			array( 'Had a great experience to rent the moto from this company and I advice also my friends to do it. Wide selection from small to big moto. Rent my moto for more than 2 years and they always been ready to help me for any problem or inconvenience, anytime, anyday. Friendly, flexible, professional and kind staff with good english. If you are looking for a honest people, you will not wrong with them!!!', 'Mike 8721' ),
		),
	);
}

/**
 * Old price figures hidden on /home-ru/ (word check: approved words).
 *
 * @return string[]
 */
function rasb_home_ru_hidden_price_words() {
	return array( '3000', 'baht', '900', 'baht' );
}

/**
 * The homepage board HTML with the Russian old texts in place.
 *
 * @param string $html Homepage board HTML.
 * @return string
 */
function rasb_home_ru_html( $html ) {
	$t = rasb_home_ru_texts();
	$e = static function ( $s ) {
		return esc_html( $s );
	};
	$html = strtr(
		$html,
		array(
			'<h1 class="h" data-no-dynamic-translation>Bangkok #1 Scooter rental Thailand</h1>' => '<h1 class="h">' . $e( $t['h1'] ) . '</h1>',
			'<p class="hero2__lead">Easiest and fastest way to travel in Bangkok</p>' => '<p class="hero2__lead">' . $e( $t['lead'] ) . '</p>',
			'>Check Our Scooters</a>'              => '>' . $e( $t['button'] ) . '</a>',
			'>Pick your scooter</h2>'              => '>' . $e( $t['fleet'] ) . '</h2>',
			'>Wow, 700 reviews! We\'re feeling the love.</h2>' => '>' . $e( $t['reviews'] ) . '</h2>',
			'>About Rent a Scooter Bangkok</h2>'   => '>' . $e( $t['about_h'] ) . '</h2>',
			'>Watch us in Bangkok</h2>'            => '>' . $e( $t['videos'] ) . '</h2>',
		)
	);
	// About paragraph.
	$html = preg_replace( '~(class="muted">)Rent a Scooter Bangkok offers scooter rental services.*?(</p>)~s', '$1' . str_replace( '$', '\$', $e( $t['about'] ) ) . '$2', $html, 1 );
	// The 4 cards: tab buttons and panels.
	foreach ( $t['tabs'] as $en => $ru ) {
		$html = str_replace( '</span>' . $en . '</button>', '</span>' . $e( $ru[0] ) . '</button>', $html );
		$html = preg_replace(
			'~<h3 class="h" style="font-size:34px">' . preg_quote( $en, '~' ) . '</h3><p>.*?</p>~s',
			'<h3 class="h" style="font-size:34px">' . str_replace( '$', '\$', $e( $ru[0] ) ) . '</h3><p>' . str_replace( '$', '\$', $e( $ru[1] ) ) . '</p>',
			$html,
			1
		);
	}
	// The 4 tiles, in order.
	$i    = 0;
	$html = preg_replace_callback(
		'~<b>[^<]*</b><em>[^<]*</em><small>[^<]*</small>~',
		static function ( $m ) use ( &$i, $t, $e ) {
			$tile = $t['tiles'][ $i++ ] ?? null;
			return $tile ? '<b>' . $e( $tile[0] ) . '</b><em>' . $e( $tile[1] ) . '</em><small>' . $e( $tile[2] ) . '</small>' : $m[0];
		},
		$html
	);
	// Reviews: the page's own old reviews in place of MRB's 3.
	$cards = '';
	foreach ( $t['quotes'] as $q ) {
		$cards .= '<div class="review"><span style="color:var(--star)" aria-label="5 stars">★★★★★</span><p>' . $e( $q[0] ) . '</p><strong>' . $e( $q[1] ) . '</strong></div>';
	}
	$n    = 0;
	$html = preg_replace_callback(
		'~<div class="review">.*?</div>~s',
		static function () use ( &$n, $cards ) {
			return 0 === $n++ ? $cards : '';
		},
		$html
	);
	return $html;
}
