<?php
/**
 * Demo definitions. Returns: key => [ title, description, header preset, pages[], menu[], products? ].
 * Each page: slug => [ title, elements (Elementor tree) ].
 * Text is bilingual: $t( English, Persian ) picks by site locale. All copy is original.
 */

defined( 'ABSPATH' ) || exit;

$fa = rasta_is_fa();
$t  = function ( $en, $fa_text ) use ( $fa ) {
	return $fa ? $fa_text : $en;
};

$eid     = function () {
	return substr( md5( uniqid( '', true ) . wp_rand() ), 0, 7 );
};
$widget  = function ( $type, $settings ) use ( $eid ) {
	return array(
		'id'         => $eid(),
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => $settings,
		'elements'   => array(),
	);
};
$section = function ( array $columns, $bg = '', $pad = 64 ) use ( $eid ) {
	$cols = array();
	$size = round( 100 / max( 1, count( $columns ) ), 3 );
	foreach ( $columns as $widgets ) {
		$cols[] = array(
			'id'       => $eid(),
			'elType'   => 'column',
			'settings' => array( '_column_size' => $size ),
			'elements' => $widgets,
		);
	}
	$settings = array(
		'padding' => array(
			'unit'     => 'px',
			'top'      => (string) $pad,
			'right'    => '0',
			'bottom'   => (string) $pad,
			'left'     => '0',
			'isLinked' => false,
		),
	);
	if ( $bg ) {
		$settings['background_background'] = 'classic';
		$settings['background_color']      = $bg;
	}
	return array(
		'id'       => $eid(),
		'elType'   => 'section',
		'settings' => $settings,
		'elements' => $cols,
	);
};
$heading = function ( $text, $size = 'h2', $align = 'center' ) use ( $widget ) {
	return $widget(
		'heading',
		array(
			'title'       => $text,
			'header_size' => $size,
			'align'       => $align,
		)
	);
};
$text    = function ( $html, $align = 'center' ) use ( $widget ) {
	return $widget(
		'text-editor',
		array(
			'editor' => $html,
			'align'  => $align,
		)
	);
};
$feature = function ( $icon, $title, $desc ) use ( $widget ) {
	return $widget(
		'icon-box',
		array(
			'selected_icon'    => array(
				'value'   => 'fas fa-' . $icon,
				'library' => 'fa-solid',
			),
			'title_text'       => $title,
			'description_text' => $desc,
		)
	);
};
$banner  = function ( $title, $txt, $btn, $url, $tone = 'brand', $badge = '', $height = 360 ) use ( $widget ) {
	return $widget(
		'rasta-banner',
		array(
			'title'  => $title,
			'text'   => $txt,
			'button' => $btn,
			'link'   => array( 'url' => $url ),
			'tone'   => $tone,
			'badge'  => $badge,
			'height' => $height,
		)
	);
};
$counter = function ( $number, $title, $suffix = '' ) use ( $widget ) {
	return $widget(
		'counter',
		array(
			'starting_number' => 0,
			'ending_number'   => $number,
			'suffix'          => $suffix,
			'title'           => $title,
		)
	);
};
$button  = function ( $label, $url ) use ( $widget ) {
	return $widget(
		'button',
		array(
			'text'  => $label,
			'link'  => array( 'url' => $url ),
			'align' => 'center',
		)
	);
};

$faq     = function ( array $items ) use ( $text ) {
	$html = '';
	foreach ( $items as $q ) {
		$html .= '<details class="rasta-faq"><summary>' . esc_html( $q[0] ) . '</summary><p>' . esc_html( $q[1] ) . '</p></details>';
	}
	return $text( $html, 'start' );
};
$list    = function ( array $items ) use ( $text ) {
	return $text( '<ul class="rasta-demo-list"><li>' . implode( '</li><li>', array_map( 'esc_html', $items ) ) . '</li></ul>', 'start' );
};

$shop_url    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$contact_url = home_url( '/contact/' );
$account_url = home_url( '/my-account/' );

$contact_page = array(
	$t( 'Contact', 'تماس با ما' ),
	array(
		$section( array( array( $heading( $t( 'Get in touch', 'با ما در تماس باشید' ), 'h1' ), $text( $t( '<p>We usually answer within one business day.</p>', '<p>معمولاً ظرف یک روز کاری پاسخ می‌دهیم.</p>' ) ) ) ) ),
		$section(
			array(
				array( $feature( 'phone', $t( 'Phone', 'تلفن' ), '021-00000000' ) ),
				array( $feature( 'envelope', $t( 'E-mail', 'ایمیل' ), 'hello@example.com' ) ),
				array( $feature( 'map-marker-alt', $t( 'Address', 'نشانی' ), $t( 'Your street, your city', 'خیابان شما، شهر شما' ) ) ),
			),
			'#f5f7fb'
		),
	),
);

return array(

	/* ------------------------------------------------------------ SHOP: gold & jewellery store */
	'shop'      => array(
		'title'       => $t( 'Jewellery shop', 'فروشگاه طلا و جواهر' ),
		'description' => $t( 'Gold and jewellery store: daily price strip, category tiles, best sellers, custom orders and FAQ.', 'فروشگاه طلا و جواهر: نوار قیمت روز، دسته‌بندی‌های تصویری، پرفروش‌ها، سفارش اختصاصی و پرسش‌های متداول.' ),
		'header'      => 'shop',
		'products'    => true,
		'pages'       => array(
			'home'    => array(
				$t( 'Home', 'خانه' ),
				array(
					// Daily price strip (sample numbers — edit them or replace with a price-feed shortcode).
					$section(
						array(
							array( $text( $t( '<p><strong>Today’s prices (sample):</strong> 18k gold — 0 / g · 24k gold — 0 / g · Silver 925 — 0 / g · <a href="/contact/">Ask for the live price</a></p>', '<p><strong>قیمت امروز (نمونه):</strong> طلای ۱۸ عیار — ۰ / گرم · طلای ۲۴ عیار — ۰ / گرم · نقره ۹۲۵ — ۰ / گرم · <a href="/contact/">استعلام قیمت لحظه‌ای</a></p>' ) ) ),
						),
						'#fbf6e9',
						10
					),
					$section(
						array(
							array( $banner( $t( 'Handmade gold, made personal', 'طلای دست‌ساز، مخصوص شما' ), $t( 'Name pendants, rings and sets crafted in our own workshop. Free gift box with every order.', 'آویز اسم، انگشتر و سرویس ساخته‌شده در کارگاه خودمان. جعبهٔ هدیهٔ رایگان برای هر سفارش.' ), $t( 'Browse the collection', 'مشاهدهٔ مجموعه' ), $shop_url, 'dark', $t( 'New collection', 'کالکشن جدید' ), 440 ) ),
						),
						'',
						24
					),
					$section( array( array( $heading( $t( 'Shop by category', 'خرید بر اساس دسته‌بندی' ) ) ) ), '', 24 ),
					$section(
						array(
							array( $feature( 'ring', $t( 'Rings', 'انگشتر' ), $t( 'Everyday and engagement', 'روزمره و نامزدی' ) ) ),
							array( $feature( 'gem', $t( 'Necklaces', 'گردنبند' ), $t( 'Chains and pendants', 'زنجیر و آویز' ) ) ),
							array( $feature( 'circle-notch', $t( 'Bracelets', 'دستبند' ), $t( 'Bangles and links', 'النگو و زنجیری' ) ) ),
							array( $feature( 'star', $t( 'Earrings', 'گوشواره' ), $t( 'Studs and hoops', 'میخی و حلقه‌ای' ) ) ),
							array( $feature( 'signature', $t( 'Name pendants', 'آویز اسم' ), $t( 'Persian and Latin', 'فارسی و لاتین' ) ) ),
							array( $feature( 'gift', $t( 'Gift sets', 'سرویس هدیه' ), $t( 'Ready to give', 'آمادهٔ هدیه دادن' ) ) ),
						),
						'',
						16
					),
					$section( array( array( $widget( 'rasta-products', array( 'title' => $t( 'Best sellers', 'پرفروش‌ترین‌ها' ), 'source' => 'best_selling', 'limit' => 8, 'columns' => 4 ) ) ) ) ),
					$section( array( array( $widget( 'rasta-offers', array( 'title' => $t( 'Weekly offers', 'پیشنهادهای این هفته' ), 'limit' => 10 ) ) ) ), '#fbf6e9', 32 ),
					$section( array( array( $widget( 'rasta-products', array( 'title' => $t( 'Newest pieces', 'جدیدترین‌ها' ), 'source' => 'recent', 'limit' => 8, 'columns' => 4 ) ) ) ) ),
					$section(
						array(
							array( $banner( $t( 'Design your own piece', 'طرح خودتان را بسازید' ), $t( 'Send us a name, a sketch or a photo — we model it, show you a preview and craft it in 7–10 working days.', 'یک اسم، طرح یا عکس بفرستید؛ مدل‌سازی می‌کنیم، پیش‌نمایش می‌فرستیم و ظرف ۷ تا ۱۰ روز کاری می‌سازیم.' ), $t( 'Start a custom order', 'ثبت سفارش اختصاصی' ), $contact_url, 'brand', '', 280 ) ),
						),
						'',
						24
					),
					$section(
						array(
							array( $counter( 15, $t( 'Years at the bench', 'سال تجربهٔ ساخت' ), '+' ) ),
							array( $counter( 600, $t( 'Original designs', 'طرح اختصاصی' ), '+' ) ),
							array( $counter( 9000, $t( 'Happy customers', 'مشتری راضی' ), '+' ) ),
						),
						'#f5f7fb'
					),
					$section(
						array(
							array( $feature( 'certificate', $t( 'Hallmarked gold', 'طلای عیارسنجی‌شده' ), $t( 'Every piece comes with an invoice and weight card.', 'هر قطعه با فاکتور و کارت وزن ارسال می‌شود.' ) ) ),
							array( $feature( 'truck', $t( 'Insured delivery', 'ارسال بیمه‌شده' ), $t( 'Choose your delivery day and hour.', 'روز و ساعت تحویل را خودتان انتخاب کنید.' ) ) ),
							array( $feature( 'wallet', $t( 'Cashback & club', 'کش‌بک و باشگاه' ), $t( 'Part of every purchase back to your wallet.', 'بخشی از هر خرید به کیف پولتان برمی‌گردد.' ) ) ),
							array( $feature( 'exchange-alt', $t( 'Buy-back', 'بازخرید' ), $t( 'Fair buy-back at the day’s price.', 'بازخرید منصفانه با قیمت روز.' ) ) ),
						),
						'',
						40
					),
					$section(
						array(
							array(
								$heading( $t( 'Frequently asked questions', 'پرسش‌های متداول' ) ),
								$faq(
									array(
										array( $t( 'How is the price calculated?', 'قیمت چطور محاسبه می‌شود؟' ), $t( 'Weight × the day’s gold price, plus making charge and the store’s margin, plus tax. The breakdown is on every invoice.', 'وزن × قیمت روز طلا، به‌علاوهٔ اجرت ساخت و سود فروشنده و مالیات. جزئیات روی هر فاکتور آمده است.' ) ),
										array( $t( 'Can I order a name pendant in Persian?', 'آویز اسم فارسی هم سفارش می‌گیرید؟' ), $t( 'Yes — Persian or Latin, in several fonts. You approve a preview before we cut it.', 'بله، فارسی یا لاتین با چند فونت. قبل از ساخت پیش‌نمایش را تأیید می‌کنید.' ) ),
										array( $t( 'Do you ship gift-wrapped?', 'بسته‌بندی هدیه دارید؟' ), $t( 'Every order ships in a gift box; you can add a card message at checkout.', 'همهٔ سفارش‌ها در جعبهٔ هدیه ارسال می‌شوند و می‌توانید پیام کارت را هنگام خرید بنویسید.' ) ),
										array( $t( 'What if the size is wrong?', 'اگر سایز مناسب نبود چه؟' ), $t( 'Rings and bracelets can be resized once for free within 14 days.', 'انگشتر و دستبند تا ۱۴ روز یک بار رایگان سایز می‌شود.' ) ),
									)
								),
							),
						)
					),
				),
			),
			'about'   => array(
				$t( 'About us', 'درباره ما' ),
				array(
					$section( array( array( $heading( $t( 'A small workshop with a long memory', 'کارگاهی کوچک با سابقه‌ای طولانی' ), 'h1' ), $text( $t( '<p>We design and make every piece in our own workshop, sell at transparent prices and stay with you after the purchase — resizing, cleaning and buy-back included.</p>', '<p>همهٔ قطعه‌ها را در کارگاه خودمان طراحی و می‌سازیم، با قیمت شفاف می‌فروشیم و بعد از خرید هم کنارتان هستیم؛ سایز کردن، تمیزکاری و بازخرید.</p>' ) ) ) ) ),
					$section(
						array(
							array( $counter( 15, $t( 'Years', 'سال' ), '+' ) ),
							array( $counter( 600, $t( 'Designs', 'طرح' ), '+' ) ),
							array( $counter( 12, $t( 'Craftspeople', 'هنرمند' ) ) ),
						),
						'#fbf6e9'
					),
				),
			),
			'contact' => $contact_page,
		),
		'menu'        => array( 'home', '#shop', 'about', 'contact', '#account' ),
	),

	/* ------------------------------------------------------------ COMPANY: online-service / SaaS company */
	'company'   => array(
		'title'       => $t( 'Company / SaaS', 'شرکتی / سرویس آنلاین' ),
		'description' => $t( 'Product company landing: hero with free-trial CTA, numbers, problem → solution, steps, advantages and FAQ.', 'لندینگ شرکت نرم‌افزاری: هیرو با دعوت به ثبت‌نام رایگان، آمار، مسئله و راه‌حل، مراحل، مزایا و پرسش‌های متداول.' ),
		'header'      => 'classic',
		'products'    => false,
		'pages'       => array(
			'home'     => array(
				$t( 'Home', 'خانه' ),
				array(
					$section(
						array(
							array(
								$heading( $t( 'Know the cost of your project before you start', 'هزینهٔ پروژه‌تان را قبل از شروع بدانید' ), 'h1', 'start' ),
								$text( $t( '<p>Enter the size and the scope, pick the finish level and get an itemised budget built on this week’s market prices.</p>', '<p>متراژ و محدودهٔ کار را وارد کنید، سطح کیفیت را انتخاب کنید و بودجهٔ ریز‌شده بر اساس قیمت‌های همین هفتهٔ بازار بگیرید.</p>' ), 'start' ),
								$list( array( $t( 'No technical knowledge needed', 'بدون نیاز به دانش فنی' ), $t( 'Prices updated every week', 'قیمت‌ها هر هفته به‌روز می‌شوند' ), $t( 'Share the result with one link', 'اشتراک نتیجه با یک لینک' ) ) ),
								$button( $t( 'Try it free', 'رایگان امتحان کنید' ), $account_url ),
							),
							array( $banner( $t( 'Sample report', 'نمونهٔ گزارش' ), $t( 'See a finished estimate for a 90 m² apartment.', 'یک برآورد کامل برای آپارتمان ۹۰ متری را ببینید.' ), $t( 'Open sample', 'مشاهدهٔ نمونه' ), home_url( '/services/' ), 'brand', '', 360 ) ),
						),
						'',
						80
					),
					$section(
						array(
							array( $counter( 1200, $t( 'Estimates delivered', 'برآورد انجام‌شده' ), '+' ) ),
							array( $counter( 90, $t( 'Average accuracy', 'دقت میانگین' ), '%' ) ),
							array( $counter( 400, $t( 'Material prices tracked', 'قیمت مصالح' ), '+' ) ),
							array( $counter( 250, $t( 'Labour rates tracked', 'نرخ دستمزد' ), '+' ) ),
						),
						'#eef3fb',
						40
					),
					$section( array( array( $heading( $t( 'Why budgeting goes wrong', 'چرا بودجه‌بندی از دست می‌رود' ) ) ) ), '', 48 ),
					$section(
						array(
							array( $feature( 'question-circle', $t( 'Vague per-metre prices', 'قیمت متری مبهم' ), $t( 'One number hides dozens of line items.', 'یک عدد ده‌ها قلم هزینه را پنهان می‌کند.' ) ) ),
							array( $feature( 'hourglass-half', $t( 'Slow quotes', 'استعلام کند' ), $t( 'Days of calls before you see a figure.', 'روزها تماس تا رسیدن به یک عدد.' ) ) ),
							array( $feature( 'eye-slash', $t( 'Hidden costs', 'هزینه‌های پنهان' ), $t( 'Transport, waste and extras appear late.', 'حمل، نخاله و موارد جانبی دیر دیده می‌شوند.' ) ) ),
							array( $feature( 'chart-line', $t( 'Moving prices', 'قیمت‌های متغیر' ), $t( 'Last month’s quote is already old.', 'استعلام ماه پیش دیگر کهنه است.' ) ) ),
						),
						'',
						16
					),
					$section( array( array( $heading( $t( 'How it works', 'چطور کار می‌کند' ) ) ) ), '#f5f7fb', 48 ),
					$section(
						array(
							array( $feature( 'edit', $t( '1. Describe the project', '۱. پروژه را توصیف کنید' ), $t( 'City, size, rooms and what changes.', 'شهر، متراژ، فضاها و تغییرات.' ) ) ),
							array( $feature( 'th-large', $t( '2. Choose each space', '۲. هر فضا را انتخاب کنید' ), $t( 'Finish level per room: basic, standard or premium.', 'سطح کیفیت هر فضا: اقتصادی، استاندارد یا لوکس.' ) ) ),
							array( $feature( 'file-invoice-dollar', $t( '3. Get the budget', '۳. بودجه را بگیرید' ), $t( 'Itemised cost, shopping list and ways to save.', 'هزینهٔ ریز، فهرست خرید و راه‌های صرفه‌جویی.' ) ) ),
						),
						'#f5f7fb',
						16
					),
					$section( array( array( $heading( $t( 'What you get', 'چه چیزی دریافت می‌کنید' ) ) ) ), '', 48 ),
					$section(
						array(
							array( $feature( 'bolt', $t( 'Minutes, not days', 'چند دقیقه، نه چند روز' ), $t( 'A full first budget in one sitting.', 'اولین بودجهٔ کامل در یک نشست.' ) ) ),
							array( $feature( 'list-ol', $t( 'Line-by-line detail', 'جزئیات قلم‌به‌قلم' ), $t( 'Materials and labour listed separately.', 'مصالح و دستمزد جداگانه.' ) ) ),
							array( $feature( 'piggy-bank', $t( 'Three ways to save', 'سه پیشنهاد صرفه‌جویی' ), $t( 'Alternatives that keep the quality.', 'جایگزین‌هایی که کیفیت را حفظ می‌کنند.' ) ) ),
						),
						'',
						16
					),
					$section(
						array(
							array( $feature( 'shopping-basket', $t( 'Shopping list', 'فهرست خرید' ), $t( 'Quantities ready for suppliers.', 'مقادیر آماده برای تأمین‌کننده.' ) ) ),
							array( $feature( 'share-alt', $t( 'Easy sharing', 'اشتراک آسان' ), $t( 'Send it to family or your contractor.', 'برای خانواده یا پیمانکار بفرستید.' ) ) ),
							array( $feature( 'headset', $t( 'Human support', 'پشتیبانی واقعی' ), $t( 'Ask us when a number looks odd.', 'هر عددی عجیب بود، از ما بپرسید.' ) ) ),
						),
						'',
						16
					),
					$section(
						array(
							array(
								$heading( $t( 'Questions', 'پرسش‌ها' ) ),
								$faq(
									array(
										array( $t( 'How accurate is the estimate?', 'برآورد چقدر دقیق است؟' ), $t( 'It is built from current market prices and real project ratios; treat it as a planning budget, not a signed quote.', 'از قیمت‌های روز بازار و نسبت‌های پروژه‌های واقعی ساخته می‌شود؛ آن را بودجهٔ برنامه‌ریزی بدانید، نه قرارداد.' ) ),
										array( $t( 'Do I need technical knowledge?', 'دانش فنی لازم است؟' ), $t( 'No. Every step is a plain question with examples.', 'خیر. هر مرحله یک سؤال ساده با مثال است.' ) ),
										array( $t( 'How much does it cost?', 'هزینهٔ استفاده چقدر است؟' ), $t( 'Your first estimates are free; after that you buy credits.', 'اولین برآوردها رایگان است و پس از آن اعتبار می‌خرید.' ) ),
									)
								),
							),
						)
					),
					$section( array( array( $heading( $t( 'Plan with numbers, not guesses', 'با عدد برنامه‌ریزی کنید، نه با حدس' ) ), $button( $t( 'Start free', 'شروع رایگان' ), $account_url ) ) ), '#eef3fb' ),
				),
			),
			'services' => array(
				$t( 'Product', 'محصول' ),
				array(
					$section( array( array( $heading( $t( 'One tool, from idea to shopping list', 'یک ابزار، از ایده تا فهرست خرید' ), 'h1' ), $text( $t( '<p>Budgets, comparisons between finish levels and a shareable report.</p>', '<p>بودجه، مقایسهٔ سطوح کیفیت و گزارش قابل اشتراک.</p>' ) ) ) ), '', 48 ),
					$section(
						array(
							array( $feature( 'calculator', $t( 'Budget builder', 'بودجه‌ساز' ), $t( 'Room-by-room estimate.', 'برآورد فضا به فضا.' ) ) ),
							array( $feature( 'balance-scale', $t( 'Compare options', 'مقایسهٔ گزینه‌ها' ), $t( 'See the price of each choice.', 'قیمت هر انتخاب را ببینید.' ) ) ),
							array( $feature( 'file-pdf', $t( 'PDF report', 'گزارش PDF' ), $t( 'Print or send in one click.', 'چاپ یا ارسال با یک کلیک.' ) ) ),
						),
						'',
						16
					),
				),
			),
			'about'    => array(
				$t( 'About us', 'درباره ما' ),
				array( $section( array( array( $heading( $t( 'Engineers who got tired of guessing', 'مهندسانی که از حدس زدن خسته شدند' ), 'h1' ), $text( $t( '<p>We collect prices every week and turn real project data into budgets anyone can read.</p>', '<p>هر هفته قیمت‌ها را جمع می‌کنیم و داده‌های پروژه‌های واقعی را به بودجه‌ای تبدیل می‌کنیم که همه بتوانند بخوانند.</p>' ) ) ) ) ) ),
			),
			'contact'  => $contact_page,
		),
		'menu'        => array( 'home', 'services', 'about', 'contact' ),
	),

	/* ------------------------------------------------------------ PORTFOLIO: developer CV */
	'portfolio' => array(
		'title'       => $t( 'Developer portfolio', 'رزومهٔ برنامه‌نویس' ),
		'description' => $t( 'One-page developer CV: intro with stats, about table, stack, experience timeline, projects and contact.', 'رزومهٔ تک‌صفحه‌ای برنامه‌نویس: معرفی با آمار، جدول مشخصات، مهارت‌ها، سوابق، پروژه‌ها و تماس.' ),
		'header'      => 'centered',
		'products'    => false,
		'pages'       => array(
			'home'    => array(
				$t( 'Home', 'خانه' ),
				array(
					$section(
						array(
							array(
								$text( $t( '<p><code>Backend developer · Your city · Open to remote</code></p>', '<p><code>برنامه‌نویس بک‌اند · شهر شما · آمادهٔ همکاری دورکاری</code></p>' ), 'start' ),
								$heading( $t( 'Your Name — I build reliable backends', 'نام شما — بک‌اندهای قابل اعتماد می‌سازم' ), 'h1', 'start' ),
								$text( $t( '<p>APIs, payments and data pipelines for shops and SaaS products. Clean code, tests and boring deploys.</p>', '<p>API، پرداخت و پردازش داده برای فروشگاه‌ها و سرویس‌های آنلاین. کد تمیز، تست و استقرار بی‌دردسر.</p>' ), 'start' ),
								$button( $t( 'View projects', 'مشاهدهٔ پروژه‌ها' ), home_url( '/work/' ) ),
							),
							array( $text( '<pre dir="ltr">$ portfolio routes<br>GET  /about<br>GET  /stack<br>GET  /experience<br>GET  /projects<br>POST /contact</pre>', 'start' ) ),
						),
						'',
						96
					),
					$section(
						array(
							array( $counter( 7, $t( 'Years of experience', 'سال تجربه' ), '+' ) ),
							array( $counter( 40, $t( 'Projects shipped', 'پروژهٔ تحویل‌شده' ), '+' ) ),
							array( $counter( 5, $t( 'Teams worked with', 'تیم همکار' ) ) ),
						),
						'#eef3fb',
						40
					),
					$section(
						array(
							array(
								$heading( $t( 'About', 'دربارهٔ من' ), 'h2', 'start' ),
								$text( $t( '<p>I like problems with real users behind them: checkout flows, background jobs, reports that must add up.</p>', '<p>مسئله‌هایی را دوست دارم که کاربر واقعی پشتشان است: فرایند خرید، کارهای پس‌زمینه و گزارش‌هایی که باید درست جمع بخورند.</p>' ), 'start' ),
							),
							array(
								$text(
									$t(
										'<table><tr><th>Role</th><td>Backend developer</td></tr><tr><th>Main stack</th><td>PHP, Laravel, MySQL</td></tr><tr><th>Also</th><td>Python, React, WordPress</td></tr><tr><th>Languages</th><td>Persian, English</td></tr><tr><th>Status</th><td>Available</td></tr></table>',
										'<table><tr><th>نقش</th><td>برنامه‌نویس بک‌اند</td></tr><tr><th>مهارت اصلی</th><td>PHP، لاراول، MySQL</td></tr><tr><th>مهارت‌های دیگر</th><td>پایتون، ری‌اکت، وردپرس</td></tr><tr><th>زبان‌ها</th><td>فارسی، انگلیسی</td></tr><tr><th>وضعیت</th><td>آمادهٔ همکاری</td></tr></table>'
									),
									'start'
								),
							),
						)
					),
					$section( array( array( $heading( $t( 'Stack', 'مهارت‌ها' ) ) ) ), '#f5f7fb', 40 ),
					$section(
						array(
							array( $feature( 'server', $t( 'Backend', 'بک‌اند' ), 'PHP · Laravel · Python · REST' ) ),
							array( $feature( 'database', $t( 'Data', 'داده' ), 'MySQL · PostgreSQL · Redis' ) ),
							array( $feature( 'cloud', $t( 'Ops', 'زیرساخت' ), 'Docker · Nginx · CI' ) ),
							array( $feature( 'code', $t( 'Front end', 'فرانت‌اند' ), 'React · WordPress · WooCommerce' ) ),
						),
						'#f5f7fb',
						16
					),
					$section(
						array(
							array(
								$heading( $t( 'Experience', 'سوابق کاری' ), 'h2', 'start' ),
								$list(
									array(
										$t( '2023 – now · Senior backend developer · Your company — payments and order pipeline', '۱۴۰۲ تاکنون · برنامه‌نویس ارشد بک‌اند · شرکت شما — پرداخت و پردازش سفارش' ),
										$t( '2020 – 2023 · Backend developer · An online shop — catalogue API and search', '۱۳۹۹ تا ۱۴۰۲ · برنامه‌نویس بک‌اند · یک فروشگاه اینترنتی — API کاتالوگ و جستجو' ),
										$t( '2018 – 2020 · Web developer · An agency — WordPress and WooCommerce sites', '۱۳۹۷ تا ۱۳۹۹ · توسعه‌دهندهٔ وب · یک آژانس — سایت‌های وردپرس و ووکامرس' ),
									)
								),
							),
						)
					),
				),
			),
			'work'    => array(
				$t( 'Projects', 'پروژه‌ها' ),
				array(
					$section( array( array( $heading( $t( 'Selected projects', 'پروژه‌های منتخب' ), 'h1' ) ) ), '', 48 ),
					$section(
						array(
							array( $banner( $t( 'Marketplace API', 'API بازارگاه' ), 'Laravel · MySQL · Queues', '', '', 'dark', '', 240 ) ),
							array( $banner( $t( 'Price tracker', 'ردیاب قیمت' ), 'Python · FastAPI', '', '', 'brand', '', 240 ) ),
						),
						'',
						12
					),
					$section(
						array(
							array( $banner( $t( 'WooCommerce store', 'فروشگاه ووکامرس' ), 'WordPress · WooCommerce', '', '', 'light', '', 240 ) ),
							array( $banner( $t( 'Internal dashboard', 'داشبورد داخلی' ), 'React · REST', '', '', 'dark', '', 240 ) ),
						),
						'',
						12
					),
				),
			),
			'about'   => array(
				$t( 'About me', 'دربارهٔ من' ),
				array( $section( array( array( $heading( $t( 'Hi, I write backends', 'سلام، من بک‌اند می‌نویسم' ), 'h1' ), $text( $t( '<p>Replace this page with your story, education and a link to your CV.</p>', '<p>این صفحه را با داستان، تحصیلات و لینک رزومهٔ خودتان جایگزین کنید.</p>' ) ) ) ) ) ),
			),
			'contact' => $contact_page,
		),
		'menu'        => array( 'home', 'work', 'about', 'contact' ),
	),
);
