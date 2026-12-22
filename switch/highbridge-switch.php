<?php
/**
 * Plugin Name: ハイブリッジ URL引き継ぎ
 * Description: 今までのサイト（high-bridge1.com）のURLを新しいサイトでもそのまま使えるようにします。ブログのカテゴリー一覧（/topics/blog/ など）の表示と、旧サイトの画像・ページからの転送、2027年2月26日までの今のお店の案内、ブログ一覧の写真もここで行います。止めるとブログ一覧が表示されなくなります。
 * Version: 1.2.2
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * パーマリンクが /%category%/%postname%/ のため、WordPressは /topics/blog/ を
 * 「topics カテゴリーの blog という記事」と読んで404にする。実在するカテゴリーなら一覧に読み替える。
 * 数字だけの記事スラッグ（/topics/blog/20250215/）はページ番号と読まれるので、記事に直す。
 */
add_filter( 'request', function ( $vars ) {
	if ( is_admin() || empty( $vars['name'] ) || empty( $vars['category_name'] ) || ! empty( $vars['attachment'] ) ) {
		return $vars;
	}
	$path = $vars['category_name'] . '/' . $vars['name'];

	// 数字だけのスラッグの記事
	$num = isset( $vars['page'] ) ? trim( (string) $vars['page'], '/' ) : '';
	if ( '' !== $num && hbsw_category( $path ) && get_page_by_path( $num, OBJECT, 'post' ) ) {
		$vars['category_name'] = $path;
		$vars['name']          = $num;
		unset( $vars['page'] );
		return $vars;
	}
	// /topics/page/2/ と /topics/feed/ も記事と読まれるので、一覧の2ページ目・フィードに直す
	if ( hbsw_category( $vars['category_name'] ) ) {
		if ( 'page' === $vars['name'] && '' !== $num ) {
			return array( 'category_name' => $vars['category_name'], 'paged' => (int) $num );
		}
		if ( 'feed' === $vars['name'] && '' === $num ) {
			return array( 'category_name' => $vars['category_name'], 'feed' => 'feed' );
		}
	}
	if ( '' !== $num || get_page_by_path( $vars['name'], OBJECT, 'post' ) ) {
		return $vars;
	}
	if ( hbsw_category( $path ) ) {
		$new = array( 'category_name' => $path );
		foreach ( array( 'paged', 'feed' ) as $k ) {
			if ( ! empty( $vars[ $k ] ) ) {
				$new[ $k ] = $vars[ $k ];
			}
		}
		return $new;
	}
	return $vars;
} );

/** 親からたどったパスがぴったり合うカテゴリーだけを返す */
function hbsw_category( $path ) {
	$cat = get_category_by_path( $path, true );
	return ( $cat && ! is_wp_error( $cat ) ) ? $cat : null;
}

/** カテゴリー一覧のリンクから「category」を取り、旧サイトと同じ /topics/blog/ にそろえる */
add_filter( 'term_link', function ( $link, $term, $taxonomy ) {
	return 'category' === $taxonomy ? preg_replace( '#/category/#', '/', $link, 1 ) : $link;
}, 10, 3 );

/** 複数カテゴリーの記事は、topics の中のカテゴリーをURLに使う（旧サイトと同じ） */
add_filter( 'post_link_category', function ( $cat, $cats ) {
	$topics = get_category_by_slug( 'topics' );
	if ( ! $topics || ! is_object( $cat ) || (int) $cat->term_id === (int) $topics->term_id || (int) $cat->parent === (int) $topics->term_id ) {
		return $cat;
	}
	foreach ( (array) $cats as $c ) {
		if ( (int) $c->term_id === (int) $topics->term_id || (int) $c->parent === (int) $topics->term_id ) {
			return $c;
		}
	}
	return $cat;
}, 10, 2 );

/** 旧サイトのURLからの転送（実在するファイルはサーバーが先に返すので、ここには来ない） */
add_action( 'parse_request', function () {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$to   = '';
	if ( preg_match( '#^/wp/wp-content/uploads/(.+)$#', $path, $m ) && false === strpos( $path, '..' ) ) {
		$to = '/wp-content/uploads/' . $m[1];
	} elseif ( preg_match( '#^/wp/?$#', $path ) ) {
		$to = '/';
	} elseif ( preg_match( '#^/((?:[^/]+/)*)index\.html$#', $path, $m ) ) {
		$to = '/' . $m[1];
	} elseif ( preg_match( '#^/category/(.+)$#', $path, $m ) ) {
		$to = '/' . $m[1];
	}
	if ( '' !== $to ) {
		wp_safe_redirect( home_url( $to ), 301 );
		exit;
	}
}, 1 );

/**
 * 店舗の移転（2026-12-22 まさ確定）：住所は2027年2月1日に新店舗へ変更、集合は2月26日まで今のお店、
 * 2月27日（プレオープン）から新店舗。日付が来ると自動で切り替わる
 */
function hbsw_before( $date ) {
	return wp_date( 'Y-m-d' ) < $date;
}

/** 全ページ下の住所：2月26日までは今のお店の集合場所も書く */
add_filter( 'render_block_core/paragraph', function ( $html ) {
	if ( ! hbsw_before( '2027-02-27' ) ) {
		return $html;
	}
	return preg_replace(
		'#(女川2丁目10-2)(<br\s*/?>JR石巻線 女川駅から徒歩3分[^<]*)#u',
		'$1' . ( hbsw_before( '2027-02-01' ) ? '（2027年2月1日から）' : '' ) . '$2<br><strong>2月26日までの集合</strong>は、これまでのお店（女川2丁目61番地1 シーパルピア女川 D16）。2月27日から新店舗集合です',
		$html,
		1
	);
} );

/** 検索エンジン向けの住所データは、1月末までは今のお店にする */
add_action( 'wp_head', function () {
	if ( hbsw_before( '2027-02-01' ) ) {
		ob_start( function ( $h ) {
			return str_replace(
				array( '"streetAddress":"女川2丁目10-2"', rawurlencode( '宮城県牡鹿郡女川町女川2丁目10-2' ) ),
				array( '"streetAddress":"女川2丁目61番地1 シーパルピア女川 D16"', rawurlencode( '宮城県牡鹿郡女川町女川2丁目61番地1 シーパルピア女川' ) ),
				$h
			);
		} );
		$GLOBALS['hbsw_ob'] = ob_get_level();
	}
}, -100 );
add_action( 'wp_head', function () {
	if ( ! empty( $GLOBALS['hbsw_ob'] ) && ob_get_level() === $GLOBALS['hbsw_ob'] ) {
		ob_end_flush();
	}
}, 100000 );

/** 一覧の写真：アイキャッチ画像がない記事は、本文の最初の写真を使う（記事のページでは何もしない） */
function hbsw_first_image( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'post' !== $post->post_type ) {
		return '';
	}
	return preg_match( '#<img[^>]+src=["\']([^"\']+)["\']#i', $post->post_content, $m ) ? $m[1] : '';
}
add_filter( 'has_post_thumbnail', function ( $has, $post ) {
	return $has || ( ! is_admin() && ! is_single() && '' !== hbsw_first_image( $post ) );
}, 10, 2 );
add_filter( 'post_thumbnail_html', function ( $html, $post_id ) {
	if ( '' !== $html || is_admin() || is_single() ) {
		return $html;
	}
	$src = hbsw_first_image( $post_id );
	return '' === $src ? $html : '<img src="' . esc_url( $src ) . '" alt="" loading="lazy" decoding="async" class="wp-post-image" style="width:100%;height:100%;object-fit:cover">';
}, 10, 2 );

/**
 * 本公開（high-bridge1.com）：highbridge.one からコピーした直後の1回だけ、
 * サイトのURLを https にして、検索エンジンに出る設定にする。2回目からは管理画面の設定に従う
 */
function hbsw_host() {
	return strtolower( (string) preg_replace( '/:\d+$/', '', isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : '' ) );
}
add_action( 'init', function () {
	if ( get_option( 'hbsw_launched' ) || 'high-bridge1.com' !== wp_parse_url( get_option( 'home' ), PHP_URL_HOST ) ) {
		return;
	}
	update_option( 'hbsw_launched', wp_date( 'Y-m-d H:i' ) );
	update_option( 'siteurl', 'https://high-bridge1.com' );
	update_option( 'home', 'https://high-bridge1.com' );
	update_option( 'blog_public', '1' );
}, 1 );

/** 記事の中に残っている http:// の自分のサイトのURLを https:// で出す */
add_filter( 'the_content', function ( $html ) {
	return 'high-bridge1.com' === hbsw_host() ? str_replace( 'http://high-bridge1.com', 'https://high-bridge1.com', $html ) : $html;
}, 99 );

/** 試験用 highbridge.one から本番への転送。設定 hbsw_forward を入れたときだけ動く（管理画面は転送しない） */
add_action( 'init', function () {
	register_setting( 'hbsw', 'hbsw_forward', array( 'type' => 'boolean', 'default' => false, 'show_in_rest' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ) );
}, 0 );
add_action( 'parse_request', function ( $wp ) {
	if ( ! in_array( hbsw_host(), array( 'highbridge.one', 'www.highbridge.one' ), true ) || ! empty( $wp->query_vars['rest_route'] ) || ! get_option( 'hbsw_forward' ) ) {
		return;
	}
	wp_redirect( 'https://high-bridge1.com' . ( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/' ), 301 );
	exit;
}, 0 );

/**
 * 旧サイト（静的HTML）のページは、見たことのある人のブラウザに長く残り、切り替え後も前のページが出てしまう。
 * 新しいページを開いたときに1回だけ、旧サイトと同じURLを取り直して、残っている前のページを入れ替える
 */
add_action( 'wp_footer', function () {
	if ( 'high-bridge1.com' !== hbsw_host() || ! hbsw_before( '2028-01-01' ) ) {
		return;
	}
	$paths = array( '/', '/about/', '/diving/', '/diving-spot/', '/price/', '/faq/', '/locally/', '/contacts/', '/contacts/reserve/', '/en/', '/topics/' );
	echo '<script>addEventListener("load",function(){try{var k="hbsw_fresh";if(localStorage.getItem(k))return;localStorage.setItem(k,"1");'
		. wp_json_encode( $paths ) . '.reduce(function(q,p){return q.then(function(){return fetch(p,{cache:"reload"})}).then(function(r){return r.text()}).catch(function(){})},Promise.resolve())}catch(e){}})</script>' . "\n";
}, 99 );

/** Google Search Console の所有者確認（消すと、まさのアカウントで検索の成績が見られなくなる） */
add_action( 'wp_head', function () {
	if ( 'high-bridge1.com' === hbsw_host() && is_front_page() ) {
		echo '<meta name="google-site-verification" content="Crb5COraKCl6iEXmFpNEaOkeyfZdvEWnkRF4x5p6fb8" />' . "\n";
	}
}, 1 );
