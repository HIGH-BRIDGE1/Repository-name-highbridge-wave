<?php
/**
 * 検索エンジン・AI検索（SEO／AEO）向けの出力。
 *
 * - ページごとの <title> と説明文（meta description）
 * - SNSで共有されたときの表示（OGP・X カード）
 * - パンくずの構造化データ（BreadcrumbList）と、トップの WebSite
 * - /llms.txt（AIに店の基本情報を伝える案内文）
 * - サイトマップから投稿者ページを外す、検索結果ページは検索エンジンに載せない
 *
 * Yoast SEO などのSEOプラグインを入れた場合は、重複しないよう title・説明文・OGP は出しません。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function hb_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || class_exists( 'RankMath' );
}

/** 固定ページごとの title と説明文（スラッグで指定） */
function hb_seo_pages() {
	return array(
		'top'         => array( '宮城ダイビングサービス ハイブリッジ｜女川のダイビング・体験ダイビング・ライセンス講習', '宮城県女川町のダイビングショップ。女川・竹浦と牡鹿半島の海で、体験ダイビング（18,000円〜）、ファンダイビング、SSIライセンス講習をご案内します。仙台から車で約1時間10分。2027年4月、女川駅から徒歩3分の新店舗がオープン。' ),
		'about'       => array( 'お店とスタッフ｜宮城ダイビングサービス ハイブリッジ（女川）', '2012年に石巻で開業し、2027年4月に女川駅前の新店舗へ。代表・スタッフの紹介、沿革、会社概要。' ),
		'price'       => array( '料金表｜女川の体験ダイビング・ファンダイビング・ライセンス講習｜ハイブリッジ', '体験ダイビング18,000円〜、ファンダイビング、SSIオープンウォーター89,000円（レンタル込み）、スペシャリティ、レンタル器材、器材預かり、キャンセル料。すべて税込。' ),
		'storage-agreement' => array( '器材お預かり同意書｜宮城ダイビングサービス ハイブリッジ（女川）', '1年間の器材預かりサービスの決まりと、スマホで書けるオンライン同意書のページです。' ),
		'shop'        => array( '器材・グッズ｜ダイビング器材の預かりと販売｜女川 ハイブリッジ', '女川町のダイビングショップ、ハイブリッジの器材・グッズのページです。1年間の器材預かり、ダイビング器材とスーツの販売、オーバーホールの見積、オリジナルTシャツ・パーカーをご案内します。' ),
		'faq'         => array( 'よくあるご質問｜女川のダイビング ハイブリッジ', '予約方法、キャンセル料、何歳から潜れるか、水温、ドライスーツ、見られる生き物、ライセンスの日数と費用など、女川でダイビングする前によくある質問にお答えします。' ),
		'locally'     => array( '女川の食事・温泉・サウナ・宿｜ダイビングの前後に｜ハイブリッジ', '女川駅前の海鮮のお店、女川温泉ゆぽっぽ、出島の貸切スモークサウナ、ホテル・エルファロや温泉旅館など、ダイビングの前後に立ち寄りたい女川のお店と宿。' ),
		'contacts'    => array( 'お問い合わせ｜宮城ダイビングサービス ハイブリッジ', 'ご予約・ご質問は、LINE・InstagramのDM・メール・電話（050-1720-7001）から。ダイビングは年末年始以外毎日、お店は11:00〜16:00・土曜13:00〜16:00（火・木休み）。宮城県牡鹿郡女川町女川2丁目10-2。' ),
		'reserve'     => array( 'ご予約｜女川の体験ダイビング・ファンダイビング｜ハイブリッジ', '空き状況の確認から、申込書類・健康同意書、当日の体調チェックまで、ご予約の流れとキャンセル規定（3日前17時まで無料）。' ),
		'schedule'    => array( '年間スケジュール｜女川のダイビングイベント・ツアー｜ハイブリッジ', 'ハイブリッジの年間予定。イベント、ツアー、季節のダイビング、お店のお休みを年・月・週で確認できます。' ),
		'movie'       => array( '動画｜木村文乃さん・水中写真家と女川の海｜ハイブリッジ', '女優の木村文乃さんや水中写真家の方々による、女川とハイブリッジにゆかりのあるYouTube動画をまとめました。' ),
		'nenpyo'      => array( '女川の海の水温と生き物｜2020〜2026年の年表｜ハイブリッジ', '宮城県女川の海の水温（女川沖の衛星データとブログの実測）、石巻の気温、ダイビングで出会えた生き物を2020年から2026年まで月ごとにまとめた年表です。' ),
		'underwater-work' => array( '水中作業・落とし物捜索・プロペラのロープ外し｜女川 ハイブリッジ', '宮城県女川町のダイビングショップが、水中捜索・落とし物捜索、船のプロペラに絡まったロープの取り外し、ロープ回収、漁業のお手伝いなどの潜水作業をお受けします。' ),
		'recruit'     => array( 'スタッフ募集｜女川のダイビングショップで働く｜ハイブリッジ', '宮城県女川町のダイビングショップ、ハイブリッジの求人。正社員のダイビングスタッフ（月給191,000円〜＋住宅手当15,000円）と、アルバイト（時給1,100円・1日4時間から）を募集しています。' ),
		'zukan'       => array( '三陸魚図鑑｜宮城・女川のダイビングで見られる生き物｜ハイブリッジ', 'ダンゴウオ、フサギンポ、マボヤ、季節来遊魚など、宮城・女川の海で見られる生き物と、見られる時期・場所の図鑑。' ),
		'diving'      => array( '女川の体験ダイビング・ファンダイビング・ライセンス講習｜宮城 ハイブリッジ', '宮城県女川町でダイビングをする方へ。はじめての体験ダイビング、SSIライセンス講習、ファンダイビング、リフレッシュダイビングの内容と料金、1日の流れをご案内します。' ),
		'diving-spot' => array( '竹浦・狐崎浜のダイビングスポット｜宮城・女川と牡鹿半島｜ハイブリッジ', '女川・竹浦（お店から車で約8分）と牡鹿半島・狐崎浜（約35分）のダイビングポイント。弁天島・アゴ島・竹浦グロット・中ノ島、定置網・金台・真黒浜。水深・透明度・レベルと見られる生き物。' ),
		'en'          => array( 'Scuba Diving in Onagawa, Miyagi | High Bridge Diving Service', 'Dive shop in Onagawa on the Sanriku coast of Miyagi, Japan. Discover Scuba from ¥18,000, fun dives and SSI courses. English spoken. New shop opens April 2027, 3 minutes from Onagawa Station.' ),
		'zh'          => array( '宫城县女川町潜水 | High Bridge 潜水店', '位于宫城县三陆海岸女川町的潜水店。体验潜水¥18,000起、休闲潜水、SSI潜水课程。中文仅限邮件咨询。新店2027年4月开业，距女川站步行3分钟。' ),
		'es'          => array( 'Buceo en Onagawa, Miyagi | High Bridge Diving Service', 'Centro de buceo en Onagawa (Miyagi, Japón). Bautismo desde ¥18,000, inmersiones y cursos SSI. Atención en español por correo. Nueva tienda en abril de 2027.' ),
		'fr'          => array( 'Plongée à Onagawa, Miyagi | High Bridge Diving Service', 'Centre de plongée à Onagawa (Miyagi, Japon). Baptême dès ¥18,000, plongées et formations SSI. Réponse en français par e-mail. Nouveau centre en avril 2027.' ),
	);
}

function hb_seo_current_slug() {
	if ( is_front_page() ) {
		return 'top';
	}
	if ( is_page() ) {
		$p = get_queried_object();
		return $p ? $p->post_name : '';
	}
	return '';
}

function hb_seo_description() {
	$pages = hb_seo_pages();
	$slug  = hb_seo_current_slug();
	if ( $slug && isset( $pages[ $slug ] ) ) {
		return $pages[ $slug ][1];
	}
	if ( is_singular() ) {
		$post = get_queried_object();
		$text = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
		$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
		if ( $text ) {
			return mb_strimwidth( $text, 0, 240, '…', 'UTF-8' );
		}
	}
	if ( is_category() || is_tag() || is_tax() ) {
		$d = wp_strip_all_tags( term_description() );
		return $d ? $d : single_term_title( '', false ) . 'の記事一覧｜宮城・女川のダイビングショップ ハイブリッジ';
	}
	return $pages['top'][1];
}

add_filter( 'document_title_separator', function () {
	return '｜';
} );

add_filter( 'pre_get_document_title', function ( $title ) {
	if ( hb_seo_plugin_active() ) {
		return $title;
	}
	$pages = hb_seo_pages();
	$slug  = hb_seo_current_slug();
	return ( $slug && isset( $pages[ $slug ] ) ) ? $pages[ $slug ][0] : $title;
}, 20 );

/** ブログ記事・一覧・図鑑の題名の後ろに、場所と「ダイビング」を入れる（固定ページは上の表のまま） */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( is_singular( 'hb_fish' ) ) {
		$parts['title'] = get_the_title( get_queried_object() ) . '｜宮城・女川のダイビングで見られる生き物';
		$parts['site']  = 'ハイブリッジ';
	} elseif ( is_singular( 'post' ) || is_category() || is_tag() ) {
		$parts['site'] = '宮城・女川のダイビング ハイブリッジ';
	}
	return $parts;
}, 20 );

function hb_seo_locale() {
	$map  = array( 'en' => 'en_US', 'zh-Hans' => 'zh_CN', 'es' => 'es_ES', 'fr' => 'fr_FR' );
	$lang = function_exists( 'hb_current_foreign_lang' ) ? hb_current_foreign_lang() : '';
	return isset( $map[ $lang ] ) ? $map[ $lang ] : 'ja_JP';
}

/** 説明文・OGP・Xカード */
add_action( 'wp_head', function () {
	if ( hb_seo_plugin_active() ) {
		return;
	}
	$is_fish = is_singular( 'hb_fish' ); // 図鑑の1種ページは inc/zukan.php が説明文を出す
	$desc    = hb_seo_description();
	$url     = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
	$title   = wp_get_document_title();
	$image   = get_theme_file_uri( 'assets/img/ogp.jpg' );
	if ( is_singular() && has_post_thumbnail() ) {
		$image = get_the_post_thumbnail_url( null, 'large' );
	}
	if ( ! $is_fish ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	$og = array(
		'og:site_name'   => '宮城ダイビングサービス ハイブリッジ',
		'og:type'        => is_singular( 'post' ) ? 'article' : 'website',
		'og:title'       => $title,
		'og:description' => $desc,
		'og:url'         => $url,
		'og:locale'      => hb_seo_locale(),
	);
	if ( ! $is_fish || ! has_post_thumbnail() ) {
		$og['og:image'] = $image;
	}
	foreach ( $og as $k => $v ) {
		echo '<meta property="' . esc_attr( $k ) . '" content="' . esc_attr( $v ) . '">' . "\n";
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:site" content="@dive_highbridge">' . "\n";
}, 3 );

/** パンくず（BreadcrumbList）とトップの WebSite */
add_action( 'wp_head', function () {
	$items = array( array( '宮城ダイビングサービス ハイブリッジ', home_url( '/' ) ) );
	if ( is_front_page() ) {
		$site = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'WebSite',
			'name'            => '宮城ダイビングサービス ハイブリッジ',
			'alternateName'   => array( 'ハイブリッジ', 'High Bridge Diving Service' ),
			'url'             => home_url( '/' ),
			'inLanguage'      => array( 'ja', 'en', 'zh-Hans', 'es', 'fr' ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => home_url( '/?s={search_term_string}' ),
				'query-input' => 'required name=search_term_string',
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $site, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
		return;
	}
	if ( is_singular( 'post' ) ) {
		$cats = get_the_category();
		if ( $cats ) {
			$c = $cats[0];
			foreach ( array_reverse( get_ancestors( $c->term_id, 'category' ) ) as $aid ) {
				$a       = get_term( $aid, 'category' );
				$items[] = array( $a->name, get_term_link( $a ) );
			}
			$items[] = array( $c->name, get_term_link( $c ) );
		}
		$items[] = array( get_the_title(), get_permalink() );
	} elseif ( is_singular( 'hb_fish' ) ) {
		$items[] = array( '三陸魚図鑑', home_url( '/zukan/' ) );
		$items[] = array( get_the_title(), get_permalink() );
	} elseif ( is_page() ) {
		$p = get_queried_object();
		foreach ( array_reverse( get_post_ancestors( $p ) ) as $aid ) {
			$items[] = array( get_the_title( $aid ), get_permalink( $aid ) );
		}
		$items[] = array( get_the_title( $p ), get_permalink( $p ) );
	} elseif ( is_category() ) {
		$c = get_queried_object();
		foreach ( array_reverse( get_ancestors( $c->term_id, 'category' ) ) as $aid ) {
			$a       = get_term( $aid, 'category' );
			$items[] = array( $a->name, get_term_link( $a ) );
		}
		$items[] = array( $c->name, get_term_link( $c ) );
	} else {
		return;
	}
	$list = array();
	foreach ( $items as $i => $it ) {
		$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => wp_strip_all_tags( $it[0] ), 'item' => $it[1] );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}, 4 );

/** 検索結果ページは検索エンジンに載せない */
add_filter( 'wp_robots', function ( $robots ) {
	if ( is_search() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
} );

/** サイトマップ（/wp-sitemap.xml）から投稿者ページを外す */
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return ( 'users' === $name ) ? false : $provider;
}, 10, 2 );

/** robots.txt に llms.txt の場所も書く（サイトマップの行は WordPress が自動で出す） */
add_filter( 'robots_txt', function ( $output, $public ) {
	if ( $public ) {
		$output .= "\n# AI向けの店の案内\n# " . home_url( '/llms.txt' ) . "\n";
	}
	return $output;
}, 10, 2 );

/** /llms.txt ：AIに店の基本情報とページの場所を伝える */
add_action( 'init', function () {
	$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
	if ( '/llms.txt' !== $path ) {
		return;
	}
	$u = function ( $p ) {
		return home_url( $p );
	};
	$lines = array(
		'# 宮城ダイビングサービス ハイブリッジ（High Bridge Diving Service）',
		'',
		'> 宮城県牡鹿郡女川町のダイビングショップ。女川・竹浦と牡鹿半島（狐崎浜）の海で、体験ダイビング、ファンダイビング、SSIライセンス講習を行っています。2012年開業。',
		'',
		'## 基本情報',
		'- 住所: 〒986-2265 宮城県牡鹿郡女川町女川2丁目10-2（JR石巻線 女川駅から徒歩3分、無料駐車場4台＋周辺に町営の無料駐車場、シャワー2つ）',
		'- 新店舗: 2027年2月27日プレオープン、2027年4月オープン。住所は2027年2月1日から新店舗。ただし2月26日までのダイビング集合は旧店舗（シーパルピア女川 D16）、2月27日から新店舗集合',
		'- 電話: 050-1720-7001 ／ メール: info@high-bridge1.com ／ LINE: https://page.line.me/umv5922r',
		'- 営業時間: ダイビングの日は8:00集合〜17:00、ダイビングは年末年始を除き毎日営業。お店（店頭）は基本11:00〜16:00（土曜日は13:00〜16:00）で、火曜日・木曜日はお店のみお休み',
		'- 講習: SSI認定ショップ（講習は基本SSI、学科はSSIアプリ）',
		'- 支払い: 現金・クレジットカード（スマホ決済不可）',
		'- 言語: 日本語、英語（会話可）。中国語・スペイン語・フランス語はメールのみ',
		'- 1日の流れ: 8:00集合、2ダイブは14時半ごろ店で解散＝女川駅14:55発に間に合う・3ダイブは17時前後解散',
		'- 器材預かりサービス（1年間）: 受付は2027年2月1日から。当店に過失がある破損・紛失は補償、天災などは補償の対象外。途中でやめる場合の返金なし。保管は新店舗。くわしい決まり: ' . $u( '/price/#storage' ),
		'- キャンセル: 3日前17時まで無料、それ以降〜前日16時まで50%、前日16時以降・当日・無連絡100%、海況不良で当店が中止した場合は無料',
		'- 季節: 7月下旬〜10月初旬はウェットスーツ、それ以外はドライスーツ（レンタル豊富）。水温は2〜3月8〜9℃前後、8月23〜26℃、9月24℃前後',
		'- 参加年齢: 10歳から',
		'',
		'## ページ',
		'- [料金表](' . $u( '/price/' ) . ')',
		'- [よくあるご質問](' . $u( '/faq/' ) . ')',
		'- [ご予約](' . $u( '/contacts/reserve/' ) . ')',
		'- [ダイビング（体験・ライセンス・ファンダイブ）](' . $u( '/diving/' ) . ')',
		'- [仙台から通ってダイビングのライセンスを取る](' . $u( '/diving/license-from-sendai/' ) . ')',
		'- [冬の女川ダイビングとはじめてのドライスーツ](' . $u( '/diving/first-drysuit/' ) . ')',
		'- [ダイビングスポット（竹浦・狐崎浜のポイント）](' . $u( '/diving-spot/' ) . ')',
		'- [年間スケジュール](' . $u( '/schedule/' ) . ')',
		'- [三陸魚図鑑](' . $u( '/zukan/' ) . ')',
		'- [動画](' . $u( '/movie/' ) . ')',
		'- [女川の海年表 2020〜2026（水温・気温・生き物）](' . $u( '/nenpyo/' ) . ')',
		'- [女川の食事・温泉・サウナ・宿](' . $u( '/locally/' ) . ')',
		'- [お店とスタッフ](' . $u( '/about/' ) . ')',
		'- [ブログ（海況・生き物）](' . $u( '/topics/blog/' ) . ')',
		'',
		'## Other languages',
		'- [English](' . $u( '/en/' ) . ')',
		'- [中文](' . $u( '/zh/' ) . ')',
		'- [Español](' . $u( '/es/' ) . ')',
		'- [Français](' . $u( '/fr/' ) . ')',
		'',
	);
	// 料金は料金表のページから作る（inc/offers.php）。ここには金額を書かない
	array_splice( $lines, array_search( '## ページ', $lines, true ), 0, hb_offers_llms_lines() );
	// 求人・水中作業は、ページを公開してから載せる
	foreach ( array( 'shop' => '器材・グッズ（器材預かり・器材販売・オーバーホール・オリジナルグッズ）', 'underwater-work' => '水中作業・落とし物捜索のご依頼', 'recruit' => 'スタッフ募集' ) as $slug => $label ) {
		if ( function_exists( 'hb_work_page_is_public' ) && hb_work_page_is_public( $slug ) ) {
			array_splice( $lines, array_search( '## Other languages', $lines, true ) - 1, 0, '- [' . $label . '](' . $u( '/' . $slug . '/' ) . ')' );
		}
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	echo implode( "\n", $lines );
	exit;
}, 0 );
