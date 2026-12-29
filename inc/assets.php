<?php
/**
 * CSS / JS / font loading.
 *
 * Every file is versioned with its modification date (filemtime), so the
 * "?ver=" in the URL changes on each deploy and browsers / CDNs fetch the
 * new file instead of a cached one.
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Version string for a theme file: its last-modified timestamp.
 * Falls back to the theme version if the file cannot be read.
 *
 * @param string $relative_path Path inside the theme, e.g. 'assets/css/main.css'.
 * @return string
 */
function rasb_asset_version( $relative_path ) {
	$file = RASB_DIR . '/' . ltrim( $relative_path, '/' );
	if ( is_readable( $file ) ) {
		return (string) filemtime( $file );
	}
	return (string) wp_get_theme( get_template() )->get( 'Version' );
}

/**
 * Public URL of a theme file.
 *
 * @param string $relative_path Path inside the theme.
 * @return string
 */
function rasb_asset_url( $relative_path ) {
	return RASB_URI . '/' . ltrim( $relative_path, '/' );
}

/**
 * The stylesheet to load: assets/css/main.min.css (made by
 * tools/minify-css.php) when it was made from the current main.css (its
 * first line holds the md5 of main.css; without that line: when it is
 * newer), else main.css. A forgotten minify never serves old styles.
 *
 * @return string Path inside the theme.
 */
function rasb_css_file() {
	static $file = null;
	if ( null !== $file ) {
		return $file;
	}
	$file = 'assets/css/main.css';
	$src  = RASB_DIR . '/' . $file;
	$min  = RASB_DIR . '/assets/css/main.min.css';
	if ( ! is_readable( $min ) || ! is_readable( $src ) ) {
		return $file;
	}
	$head = (string) file_get_contents( $min, false, null, 0, 120 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
	// md5 of main.css with LF line ends (a Windows checkout has CRLF).
	$hash = static function () use ( $src ) {
		return md5( str_replace( "\r\n", "\n", (string) file_get_contents( $src ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
	};
	if ( preg_match( '/rasb-min source:([a-f0-9]{32})/', $head, $m ) ? hash_equals( $m[1], $hash() ) : filemtime( $min ) >= filemtime( $src ) ) {
		$file = 'assets/css/main.min.css';
	}
	return $file;
}

/**
 * Page data for the tracking events (main.js part 10): the page type
 * (home, bike, category, contact, services, faq, blog, other) and, on a
 * bike page, the bike name. No personal data.
 *
 * @return array{page_type:string,bike:string}
 */
function rasb_track_page() {
	$type = 'other';
	$bike = '';
	if ( is_front_page() ) {
		$type = 'home';
	} elseif ( is_singular( 'page' ) ) {
		$template = get_page_template_slug( get_queried_object_id() );
		$types    = array(
			RASB_BIKE_TEMPLATE     => 'bike',
			RASB_CATEGORY_TEMPLATE => 'category',
			RASB_CONTACT_TEMPLATE  => 'contact',
			RASB_SERVICES_TEMPLATE => 'services',
			RASB_FAQ_TEMPLATE      => 'faq',
		);
		$type = $types[ $template ] ?? 'other';
		if ( 'bike' === $type ) {
			$data = rasb_get_bike( get_queried_object() );
			$bike = $data ? (string) $data['name'] : '';
		}
	} elseif ( is_home() || is_singular( 'post' ) || is_category() || is_tag() || is_author() || is_date() ) {
		$type = 'blog';
	}
	// RASB board pages (inc/rasb-design.php) and WooCommerce Option A pages:
	// same page types as MRB / MCRB (step 6 tracking check, 14 Dec 2026).
	if ( 'other' === $type && function_exists( 'rasb_board_page_key' ) ) {
		$boards = array(
			'bike'    => 'bike',
			'brand'   => 'category',
			'fleet'   => 'category',
			'contact' => 'contact',
			'lessons' => 'services',
			'faq'     => 'faq',
			'blog'    => 'blog',
		);
		$type = $boards[ rasb_board_page_key() ] ?? 'other';
		if ( 'bike' === $type && '' === $bike && is_singular( 'product' ) ) {
			$data = function_exists( 'rasb_get_bike' ) ? rasb_get_bike( get_queried_object() ) : null;
			$bike = $data ? (string) $data['name'] : '';
		}
	}
	return array(
		'page_type' => $type,
		'bike'      => $bike,
	);
}

add_action( 'wp_enqueue_scripts', 'rasb_enqueue_assets' );
/**
 * Enqueues the one stylesheet and the one script of the theme.
 */
function rasb_enqueue_assets() {
	$css = rasb_css_file();
	wp_enqueue_style(
		'rasb-main',
		rasb_asset_url( $css ),
		array(),
		rasb_asset_version( $css )
	);

	// No jQuery. Deferred so it never blocks rendering.
	wp_enqueue_script(
		'rasb-main',
		rasb_asset_url( 'assets/js/main.js' ),
		array(),
		rasb_asset_version( 'assets/js/main.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_localize_script(
		'rasb-main',
		'RASB',
		array(
			'whatsapp' => rasb_whatsapp_number(),
			'currency' => '฿',
			// Night bot hours (main.js part 9), from rasb_night_bot_hours().
			'night'    => rasb_night_bot_hours(),
			// Tracking events for Google Tag Manager (main.js part 10).
			'track'    => rasb_track_page(),
			// WhatsApp message words only: always English (the team reads
			// English), so plain strings, never __() (TranslatePress would
			// translate them on Thai pages). Words shown on the page are in
			// rasb_js_words() (footer, translatable).
			'i18n'     => array(
				'hello'    => rasb_whatsapp_greeting() . "\nI would like to book:",
				'bike'     => 'Bike',
				'from'     => 'From',
				'to'       => 'To',
				'days'     => 'days',
				'day'      => 'day',
				'week'     => 'week',
				'month'    => 'month',
				'place'    => 'Hotel / address',
				'estimate' => 'Estimate',
				'page'     => 'Page',
			),
		)
	);

	// Classic theme: the block "classic-theme-styles" sheet is not needed.
	wp_dequeue_style( 'classic-theme-styles' );
}

/**
 * The homepage hero picture: the front page's "Hero image", else the theme
 * shop photo assets/images/shop/shop-courtyard-bikes.jpg (big bikes in the
 * shop courtyard, 1200×900, with an 800px copy).
 *
 * @return array{jpg:string,webp:string,srcset:string,alt:string} URLs ('' = none).
 */
function rasb_hero_poster() {
	$front = (int) get_option( 'page_on_front' );
	$id    = $front && function_exists( 'rasb_image_id' ) ? rasb_image_id( rasb_field( 'rasb_home_hero_image', $front ) ) : 0;
	$url   = $id ? (string) wp_get_attachment_image_url( $id, 'full' ) : '';
	if ( '' !== $url ) {
		return array(
			'jpg'    => $url,
			'webp'   => '',
			'srcset' => (string) wp_get_attachment_image_srcset( $id, 'full' ),
			'alt'    => trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
		);
	}
	$big   = 'assets/images/shop/shop-courtyard-bikes.jpg';
	$small = 'assets/images/shop/shop-courtyard-bikes-800.jpg';
	$big_u = add_query_arg( 'ver', rasb_asset_version( $big ), rasb_asset_url( $big ) );
	return array(
		'jpg'    => $big_u,
		'webp'   => '',
		'srcset' => add_query_arg( 'ver', rasb_asset_version( $small ), rasb_asset_url( $small ) ) . ' 800w, ' . $big_u . ' 1200w',
		'alt'    => __( 'Bangkok motorcycle rental: big bikes and scooters in the courtyard of our shop on Sukhumvit 26', 'rasb' ), // 0.9.31 (client).
	);
}

add_action( 'wp_head', 'rasb_preload_hero_poster', 1 );
/**
 * Homepage: preloads the hero picture (the LCP image), same URLs as the
 * <img> (srcset), or the video poster.
 */
function rasb_preload_hero_poster() {
	if ( ! is_front_page() ) {
		return;
	}
	$poster = rasb_hero_poster();
	if ( '' !== $poster['srcset'] ) {
		printf( '<link rel="preload" as="image" href="%1$s" imagesrcset="%2$s" imagesizes="(max-width: 899px) 92vw, 600px" fetchpriority="high">' . "\n", esc_url( $poster['jpg'] ), esc_attr( $poster['srcset'] ) );
	} else {
		printf( '<link rel="preload" as="image" href="%s" fetchpriority="high">' . "\n", esc_url( $poster['jpg'] ) );
	}
}

add_action( 'wp_head', 'rasb_preload_fonts', 2 );
/**
 * Preloads the fonts every page shows above the fold (only if the files are
 * present): Saira Condensed 800 (H1) and Inter 400 (text), and on Thai pages
 * Noto Sans Thai 400 (Thai text) and Kanit 600 (Thai headings). The URL is exactly the one main.css /
 * main.min.css asks for ("../fonts/…", no ?ver), so the browser uses the
 * preloaded file (with ?ver it was a different URL: downloaded twice and
 * "preloaded but not used" in the console).
 */
function rasb_preload_fonts() {
	$fonts = array(
		'assets/fonts/saira-condensed-latin-800.woff2',
		'assets/fonts/inter-latin-400.woff2',
		'assets/fonts/inter-latin-700.woff2', // 0.15.14: buttons (hero), so they do not change width late.
	);
	// Thai pages: the Thai text font too (English pages never download it:
	// it is only in the font stacks of html[lang^="th"] in main.css).
	if ( function_exists( 'rasb_is_thai' ) && rasb_is_thai() ) {
		$fonts[] = 'assets/fonts/noto-sans-thai-400.woff2';
		$fonts[] = 'assets/fonts/kanit-thai-600.woff2';
	}
	foreach ( $fonts as $font ) {
		if ( ! is_readable( RASB_DIR . '/' . $font ) ) {
			continue;
		}
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( rasb_asset_url( $font ) )
		);
	}
}

add_action( 'wp_footer', 'rasb_js_words', 5 );
/**
 * Words main.js shows on the page ("/ day", "Save %s%", "On request"…), as a
 * hidden list, so TranslatePress translates them like any page text. The
 * WhatsApp message stays English (RASB.i18n in rasb_enqueue_assets()).
 */
function rasb_js_words() {
	$words = array(
		'per-day'    => __( '/ day', 'rasb' ),
		'per-week'   => __( '/ week', 'rasb' ),
		'per-month'  => __( '/ month', 'rasb' ),
		'on-request' => __( 'On request', 'rasb' ),
		/* translators: %s: percent (the % after it is a percent sign). */
		'save-pct'   => __( 'Save %s%', 'rasb' ),
		'estimate'   => __( 'Estimate', 'rasb' ),
		'day'        => __( 'day', 'rasb' ),
		'days'       => __( 'days', 'rasb' ),
		'bad-dates'  => __( 'The return date must be after the pick-up date.', 'rasb' ),
		// Homepage bike cards (rasb-home.js, step 11, client 16 Dec 2026): the cards
		// take these translated words and are not translated live.
		'book'            => __( 'Book', 'rasb' ),
		'details'         => __( 'Details', 'rasb' ),
		/* translators: %s: deposit, e.g. ฿2,000. */
		'deposit-helmets' => __( 'Deposit %s · 2 helmets free', 'rasb' ),
		'cat-scooter'     => __( 'Automatic scooters', 'rasb' ),
		'cat-big'         => __( 'Big scooters', 'rasb' ),
		'cat-city'        => __( 'Manual bikes', 'rasb' ),
		'cat-touring'     => __( 'Touring bikes', 'rasb' ),
		/* translators: %d: number of bike models. */
		'cat-all'         => sprintf( __( 'All %d models', 'rasb' ), function_exists( 'rasb_board_bikes' ) ? count( rasb_board_bikes() ) : 22 ),
		'one-scooter'     => __( 'Automatic scooter', 'rasb' ),
		'one-big'         => __( 'Big scooter', 'rasb' ),
		'one-city'        => __( 'Manual bike', 'rasb' ),
		'one-touring'     => __( 'Touring bike', 'rasb' ),
		// Booking box / booking bar lines (client, 16 Dec 2026).
		'choose-dates'    => __( 'Choose your dates', 'rasb' ),
		'pick-bike-dates' => __( 'Pick your bike and dates: we confirm the price on WhatsApp.', 'rasb' ),
		// Homepage estimate line, {p} = price, {d} = days (client, 16 Dec 2026).
		'home-est1'       => 'Estimate: <b>{p}</b> for {d} day · deposit from ฿2,000',
		'home-estn'       => 'Estimate: <b>{p}</b> for {d} days · deposit from ฿2,000',
	);
	// The 4 new card words in Thai and the 6 other languages come from the
	// theme (rasb_card_words()), marked "do not translate": TranslatePress does
	// not machine-translate theme strings (step 11, client 16 Dec 2026).
	$fixed = rasb_card_words();
	echo '<div id="rasb-i18n" hidden>';
	foreach ( $words as $key => $word ) {
		if ( isset( $fixed[ $key ] ) ) {
			printf( '<span data-i18n="%1$s" data-no-translation>%2$s</span>', esc_attr( $key ), esc_html( $fixed[ $key ] ) );
			continue;
		}
		printf( '<span data-i18n="%1$s">%2$s</span>', esc_attr( $key ), esc_html( $word ) );
	}
	echo "</div>\n";
}

/**
 * Homepage card words in the current language (Thai + the 6 other languages),
 * written in the theme: Book, Details, the deposit line and "All N models".
 * Thai from the Thai glossary (inc/thai-glossary.php). Empty on English.
 *
 * @return array<string,string> Key => word.
 */
function rasb_card_words() {
	global $TRP_LANGUAGE; // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- TranslatePress global.
	$lang  = strtolower( substr( (string) $TRP_LANGUAGE, 0, 2 ) ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName
	$count = function_exists( 'rasb_board_bikes' ) ? count( rasb_board_bikes() ) : 22;
	$all   = array(
		'th' => array( 'จอง', 'รายละเอียด', 'มัดจำ %s · หมวกกันน็อก 2 ใบฟรี', 'ทั้งหมด %d รุ่น' ),
		'ar' => array( 'احجز', 'تفاصيل', 'تأمين %s · خوذتان مجاناً', 'كل الموديلات (%d)' ),
		'de' => array( 'Buchen', 'Details', 'Kaution %s · 2 Helme gratis', 'Alle %d Modelle' ),
		'it' => array( 'Prenota', 'Dettagli', 'Cauzione %s · 2 caschi gratuiti', 'Tutti i %d modelli' ),
		'es' => array( 'Reservar', 'Detalles', 'Depósito %s · 2 cascos gratis', 'Los %d modelos' ),
		'fr' => array( 'Réserver', 'Détails', 'Caution %s · 2 casques gratuits', 'Les %d modèles' ),
		'ja' => array( '予約', '詳細', '保証金 %s · ヘルメット2個無料', '全%dモデル' ),
	);
	if ( ! isset( $all[ $lang ] ) ) {
		return array();
	}
	list( $book, $details, $deposit, $models ) = $all[ $lang ];
	$out = array(
		'book'            => $book,
		'details'         => $details,
		'deposit-helmets' => $deposit,
		'cat-all'         => sprintf( $models, $count ),
	);
	// Class tabs and card labels (bike = motorbike, never bicycle; Thai keeps its glossary words).
	$classes = array(
		'ar' => array( 'الدراجات البخارية الأوتوماتيكية', 'الدراجات البخارية الكبيرة', 'دراجات نارية بناقل يدوي', 'دراجات نارية سياحية', 'سكوتر أوتوماتيكي', 'سكوتر كبير', 'دراجة نارية بناقل يدوي', 'دراجة نارية سياحية' ),
		'de' => array( 'Automatische Roller', 'Große Roller', 'Motorräder mit Schaltung', 'Tourenmotorräder', 'Automatikroller', 'Großer Roller', 'Motorrad mit Schaltung', 'Tourenmotorrad' ),
		'it' => array( 'Scooter automatici', 'Scooter grandi', 'Moto con cambio manuale', 'Moto da turismo', 'Scooter automatico', 'Scooter grande', 'Moto con cambio manuale', 'Moto da turismo' ),
		'es' => array( 'Scooters automáticos', 'Scooters grandes', 'Motos con cambio manual', 'Motos de turismo', 'Scooter automático', 'Scooter grande', 'Moto con cambio manual', 'Moto de turismo' ),
		'fr' => array( 'Scooters automatiques', 'Gros scooters', 'Motos à boîte manuelle', 'Motos de tourisme', 'Scooter automatique', 'Gros scooter', 'Moto à boîte manuelle', 'Moto de tourisme' ),
		'ja' => array( 'オートマチックスクーター', '大型スクーター', 'マニュアルバイク', 'ツーリングバイク', 'オートマチックスクーター', '大型スクーター', 'マニュアルバイク', 'ツーリングバイク' ),
	);
	$lines = array(
		'th' => array( 'เลือกวันที่ที่ต้องการ', 'เลือกรถและวันที่ แล้วเรายืนยันราคาให้ทาง WhatsApp' ),
		'ar' => array( 'اختر التواريخ', 'اختر الدراجة والتواريخ: نؤكد لك السعر عبر WhatsApp.' ),
		'de' => array( 'Wähle deine Daten', 'Wähle Motorrad und Daten: Wir bestätigen den Preis per WhatsApp.' ),
		'it' => array( 'Scegli le date', 'Scegli la moto e le date: confermiamo il prezzo su WhatsApp.' ),
		'es' => array( 'Elige tus fechas', 'Elige la moto y las fechas: te confirmamos el precio por WhatsApp.' ),
		'fr' => array( 'Choisissez vos dates', 'Choisissez la moto et les dates : nous confirmons le prix sur WhatsApp.' ),
		'ja' => array( '日付を選択してください', 'バイクと日付を選んでください。料金はWhatsAppでご確認します。' ),
	);
	$out['choose-dates']    = $lines[ $lang ][0];
	$out['pick-bike-dates'] = $lines[ $lang ][1];
	if ( isset( $classes[ $lang ] ) ) {
		$out = array_merge( $out, array_combine( array( 'cat-scooter', 'cat-big', 'cat-city', 'cat-touring', 'one-scooter', 'one-big', 'one-city', 'one-touring' ), $classes[ $lang ] ) );
	}
	// Bike page and booking words (client, 16 Dec 2026: no machine run before launch; the theme writes them).
	// {d} = days, {p} = price, %s = bike name / amount.
	$more = array(
		'fr' => array( '/ jour', '/ semaine', '/ mois', 'Jour', 'Semaine', 'Mois', 'Réserver le %s', 'Caution %s + une copie de votre passeport · 2 casques gratuits · Espèces · virement · carte · Wise · Revolut · crypto', '{d} jour · estimation', '{d} jours · estimation', 'Économisez %s%%', 'Estimation : <b>{p}</b> pour {d} jour · caution à partir de ฿2,000', 'Estimation : <b>{p}</b> pour {d} jours · caution à partir de ฿2,000' ),
		'de' => array( '/ Tag', '/ Woche', '/ Monat', 'Tag', 'Woche', 'Monat', '%s buchen', 'Kaution %s + Kopie deines Reisepasses · 2 Helme gratis · Bar · Überweisung · Karte · Wise · Revolut · Krypto', '{d} Tag · Schätzung', '{d} Tage · Schätzung', 'Spare %s%%', 'Schätzung: <b>{p}</b> für {d} Tag · Kaution ab ฿2,000', 'Schätzung: <b>{p}</b> für {d} Tage · Kaution ab ฿2,000' ),
		'it' => array( '/ giorno', '/ settimana', '/ mese', 'Giorno', 'Settimana', 'Mese', 'Prenota %s', 'Cauzione %s + copia del passaporto · 2 caschi gratuiti · Contanti · bonifico · carta · Wise · Revolut · crypto', '{d} giorno · stima', '{d} giorni · stima', 'Risparmia il %s%%', 'Stima: <b>{p}</b> per {d} giorno · cauzione da ฿2,000', 'Stima: <b>{p}</b> per {d} giorni · cauzione da ฿2,000' ),
		'es' => array( '/ día', '/ semana', '/ mes', 'Día', 'Semana', 'Mes', 'Reservar %s', 'Depósito %s + copia del pasaporte · 2 cascos gratis · Efectivo · transferencia · tarjeta · Wise · Revolut · cripto', '{d} día · estimación', '{d} días · estimación', 'Ahorra un %s%%', 'Estimación: <b>{p}</b> por {d} día · depósito desde ฿2,000', 'Estimación: <b>{p}</b> por {d} días · depósito desde ฿2,000' ),
		'ar' => array( '/ يوم', '/ أسبوع', '/ شهر', 'يوم', 'أسبوع', 'شهر', 'احجز %s', 'تأمين %s + نسخة من جواز السفر · خوذتان مجاناً · نقداً · تحويل بنكي · بطاقة · Wise · Revolut · عملات رقمية', '{d} يوم · سعر تقديري', '{d} أيام · سعر تقديري', 'وفّر %s%%', 'السعر التقديري: <b>{p}</b> لمدة {d} يوم · تأمين من ฿2,000', 'السعر التقديري: <b>{p}</b> لمدة {d} أيام · تأمين من ฿2,000' ),
		'ja' => array( '/ 日', '/ 週', '/ 月', '1日', '1週間', '1か月', '%sを予約', '保証金 %s + パスポートのコピー · ヘルメット2個無料 · 現金 · 振込 · カード · Wise · Revolut · 暗号資産', '{d}日 · 見積もり', '{d}日 · 見積もり', '%s%%お得', '見積もり：<b>{p}</b>（{d}日）· 保証金 ฿2,000〜', '見積もり：<b>{p}</b>（{d}日）· 保証金 ฿2,000〜' ),
	);
	if ( isset( $more[ $lang ] ) ) {
		$out = array_merge( $out, array_combine( array( 'u-day', 'u-week', 'u-month', 'p-day', 'p-week', 'p-month', 'book-the', 'deposit-line', 'est1', 'estn', 'save', 'home-est1', 'home-estn' ), $more[ $lang ] ) );
	}
	// Bike page sections (client, 16 Dec 2026): category, description, information table, similar, not available.
	$page = array(
		'fr' => array( 'Catégorie : %s', 'Description', 'À propos du %s', 'Informations complémentaires', 'Moteur', 'automatique', 'boîte manuelle', 'Caution', 'Inclus', '2 casques + support de téléphone', 'Scooters similaires', 'prix par jour, prix par mois, prix par semaine', 'Pas disponible pour le moment.', 'Cette moto ne fait plus partie de notre flotte. Voir nos autres scooters : plus de 60 motos, 22 modèles.', 'Voir nos scooters →' ),
		'de' => array( 'Kategorie: %s', 'Beschreibung', 'Über die %s', 'Weitere Informationen', 'Motor', 'Automatik', 'Schaltgetriebe', 'Kaution', 'Inklusive', '2 Helme + Handyhalterung', 'Ähnliche Roller', 'Preis pro Tag, Preis pro Monat, Preis pro Woche', 'Derzeit nicht verfügbar.', 'Dieses Motorrad ist nicht mehr in unserer Flotte. Sieh dir unsere anderen Roller an: über 60 Motorräder, 22 Modelle.', 'Unsere Roller ansehen →' ),
		'it' => array( 'Categoria: %s', 'Descrizione', 'Informazioni sul %s', 'Informazioni aggiuntive', 'Motore', 'automatico', 'manuale', 'Cauzione', 'Incluso', '2 caschi + porta telefono', 'Scooter simili', 'prezzo al giorno, prezzo al mese, prezzo a settimana', 'Al momento non disponibile.', 'Questa moto non fa più parte della nostra flotta. Vedi i nostri altri scooter: oltre 60 moto, 22 modelli.', 'Vedi i nostri scooter →' ),
		'es' => array( 'Categoría: %s', 'Descripción', 'Sobre la %s', 'Información adicional', 'Motor', 'automático', 'manual', 'Depósito', 'Incluido', '2 cascos + soporte para el móvil', 'Scooters similares', 'precio por día, precio por mes, precio por semana', 'No disponible en este momento.', 'Esta moto ya no forma parte de nuestra flota. Mira nuestros otros scooters: más de 60 motos, 22 modelos.', 'Ver nuestros scooters →' ),
		'ar' => array( 'الفئة: %s', 'الوصف', 'عن %s', 'معلومات إضافية', 'المحرك', 'أوتوماتيكي', 'يدوي', 'تأمين', 'مشمول', 'خوذتان + حامل للهاتف', 'دراجات بخارية مشابهة', 'السعر اليومي، السعر الشهري، السعر الأسبوعي', 'غير متوفر حالياً.', 'لم تعد هذه الدراجة ضمن أسطولنا. شاهد دراجاتنا الأخرى: أكثر من 60 دراجة و22 موديلاً.', 'شاهد دراجاتنا ←' ),
		'ja' => array( 'カテゴリー：%s', '説明', '%sについて', '追加情報', 'エンジン', 'オートマチック', 'マニュアル', '保証金', '含まれるもの', 'ヘルメット2個＋スマホホルダー', '似ているスクーター', '1日料金、1か月料金、1週間料金', '現在ご利用いただけません。', 'このバイクは現在、当店のフリートにはありません。他のスクーターをご覧ください：60台以上、22モデル。', 'スクーター一覧を見る →' ),
	);
	if ( isset( $page[ $lang ] ) ) {
		$out = array_merge( $out, array_combine( array( 'b-cat', 'b-desc', 'b-about', 'b-info', 'b-engine', 'b-auto', 'b-manual', 'b-deposit', 'b-included', 'b-helmets', 'b-similar', 'b-attr-prices', 'na-title', 'na-text', 'na-btn' ), $page[ $lang ] ) );
	}
	return $out;
}
