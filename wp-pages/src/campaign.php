<?php
/**
 * キャンペーン（2026-12-25）。
 *
 * - 管理画面「キャンペーン」（投稿タイプ hb_campaign）：題名・内容・対象の商品・値段・始まりと終わりの日・写真。
 * - 期間中だけ、器材・グッズのページ [hb_campaigns] と、ブログ記事の下（選んだとき）に出る。終わりの日を過ぎると自動で消える。
 * - 「当店通常価格」と並べるのは、消費者庁の考え方（不当な価格表示についての景品表示法上の考え方）に合わせ、
 *   始まる前の8週間の半分より長く・合わせて2週間以上その値段で売っていたと確かめたときだけ。
 *   始まりから4週間たつと「8週間の半分より長く」を満たさなくなるので、通常価格だけ自動で消す。
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const HB_CP_COMPARE_DAYS = 28;

add_action( 'init', function () {
	register_post_type( 'hb_campaign', array(
		'labels'              => array(
			'name'               => 'キャンペーン',
			'singular_name'      => 'キャンペーン',
			'add_new'            => 'キャンペーンを足す',
			'add_new_item'       => 'キャンペーンを足す',
			'edit_item'          => 'キャンペーンを直す',
			'all_items'          => 'キャンペーンの一覧',
			'search_items'       => 'キャンペーンをさがす',
			'not_found'          => 'キャンペーンはまだありません。',
			'featured_image'     => '写真（なくてもOK）',
			'set_featured_image' => '写真を選ぶ',
		),
		'public'              => false,
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
		'show_in_rest'        => false,
		'show_ui'             => true,
		'rewrite'             => false,
		'query_var'           => false,
		'menu_position'       => 28,
		'menu_icon'           => 'dashicons-tag',
		'supports'            => array( 'title', 'editor', 'thumbnail' ),
		'map_meta_cap'        => true,
	) );
} );

function hb_cp_get( $id ) {
	$m = function ( $k ) use ( $id ) {
		return (string) get_post_meta( $id, '_hb_cp_' . $k, true );
	};
	return array(
		'from'   => $m( 'from' ),
		'until'  => $m( 'until' ),
		'target' => $m( 'target' ),
		'price'  => (int) $m( 'price' ),
		'usual'  => (int) $m( 'usual' ),
		'usual_ok' => (bool) $m( 'usual_ok' ),
		'info'   => $m( 'info' ),
		'blog'   => '0' !== $m( 'blog' ),
	);
}

/** nodate=日付が足りない / waiting=まだ / on=出ている / ended=終わった */
function hb_cp_state( $d ) {
	$today = wp_date( 'Y-m-d' );
	if ( '' === $d['from'] || '' === $d['until'] || $d['until'] < $d['from'] ) {
		return 'nodate';
	}
	if ( $d['until'] < $today ) {
		return 'ended';
	}
	return $d['from'] > $today ? 'waiting' : 'on';
}

/** 当店通常価格を並べてよいか */
function hb_cp_can_compare( $d ) {
	if ( ! $d['usual_ok'] || ! $d['price'] || $d['usual'] <= $d['price'] || '' === $d['from'] ) {
		return false;
	}
	return wp_date( 'Y-m-d' ) < gmdate( 'Y-m-d', strtotime( $d['from'] . ' UTC' ) + HB_CP_COMPARE_DAYS * DAY_IN_SECONDS );
}

add_action( 'edit_form_after_title', function ( $post ) {
	if ( 'hb_campaign' === $post->post_type ) {
		echo '<p style="margin:.6em 0 0;color:#4F676D">下に内容を書き、日にちを入れて「公開」を押すと、<strong>期間中だけ</strong>ホームページに出ます。終わりの日を過ぎると自動で消えます。数に限りがあるときや、使える条件があるときは、内容に必ず書いてください。</p>';
	}
} );

add_action( 'add_meta_boxes_hb_campaign', function () {
	add_meta_box( 'hb_cp_box', '期間・商品・値段', function ( $post ) {
		$d = hb_cp_get( $post->ID );
		wp_nonce_field( 'hb_cp_save', 'hb_cp_nonce' );
		echo '<p><label><strong>始まりの日</strong>（必要）<br><input type="date" name="hb_cp_from" value="' . esc_attr( $d['from'] ) . '"></label></p>';
		echo '<p><label><strong>終わりの日</strong>（必要・この日まで出ます）<br><input type="date" name="hb_cp_until" value="' . esc_attr( $d['until'] ) . '"></label></p>';
		echo '<p><label><strong>対象の商品</strong><br><input type="text" class="widefat" name="hb_cp_target" value="' . esc_attr( $d['target'] ) . '" placeholder="例：ハイブリッジパーカー 全サイズ"></label></p>';
		echo '<p><label><strong>キャンペーンの値段（税込）</strong><br><input type="text" inputmode="numeric" name="hb_cp_price" value="' . esc_attr( $d['price'] ? $d['price'] : '' ) . '"> 円</label><br><span class="description">値段を出さないときは空のままにします。</span></p>';
		echo '<hr><p><label><strong>ふだんの値段（税込・なくてもOK）</strong><br><input type="text" inputmode="numeric" name="hb_cp_usual" value="' . esc_attr( $d['usual'] ? $d['usual'] : '' ) . '"> 円</label><br><span class="description">「当店通常価格」として並べて出します。下にチェックがないと出ません。</span></p>';
		echo '<p><label><input type="checkbox" name="hb_cp_usual_ok" value="1"' . checked( $d['usual_ok'], true, false ) . '> 始まる日の前の8週間のうち、半分より長く（合わせて2週間以上）、この値段で本当に売っていました。最後にこの値段で売ってから2週間たっていません。</label><br><span class="description">売り始めて8週間たっていない商品は、売っていた期間の半分より長いことが目安です。始まりから4週間たつと、ふだんの値段だけ自動で消えます。</span></p>';
		echo '<hr><p><label><strong>お休み・お返事・発送の案内（なくてもOK）</strong><br><textarea class="widefat" rows="3" name="hb_cp_info" placeholder="例：1月3日まではお休みです。お返事は1月4日からになります。">' . esc_textarea( $d['info'] ) . '</textarea></label></p>';
		echo '<hr><p><input type="hidden" name="hb_cp_blog" value="0"><label><input type="checkbox" name="hb_cp_blog" value="1"' . checked( $d['blog'], true, false ) . '> ブログ記事の下にも出す</label></p>';
	}, 'hb_campaign', 'normal', 'high' );
} );

add_action( 'save_post_hb_campaign', function ( $id ) {
	if ( ! isset( $_POST['hb_cp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['hb_cp_nonce'] ) ), 'hb_cp_save' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$in = function ( $k ) {
		return isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
	};
	foreach ( array( 'from', 'until' ) as $k ) {
		update_post_meta( $id, '_hb_cp_' . $k, hb_item_date( $in( 'hb_cp_' . $k ) ) );
	}
	update_post_meta( $id, '_hb_cp_target', $in( 'hb_cp_target' ) );
	update_post_meta( $id, '_hb_cp_price', hb_item_price_int( $in( 'hb_cp_price' ) ) );
	update_post_meta( $id, '_hb_cp_usual', hb_item_price_int( $in( 'hb_cp_usual' ) ) );
	update_post_meta( $id, '_hb_cp_info', isset( $_POST['hb_cp_info'] ) ? sanitize_textarea_field( wp_unslash( $_POST['hb_cp_info'] ) ) : '' );
	update_post_meta( $id, '_hb_cp_usual_ok', '1' === $in( 'hb_cp_usual_ok' ) ? '1' : '' );
	update_post_meta( $id, '_hb_cp_blog', '1' === $in( 'hb_cp_blog' ) ? '1' : '0' );
} );

add_filter( 'manage_hb_campaign_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'キャンペーン', 'hb_state' => '今の状態', 'hb_term' => '期間', 'hb_price' => '値段（税込）' );
} );
add_action( 'manage_hb_campaign_posts_custom_column', function ( $col, $id ) {
	$d = hb_cp_get( $id );
	if ( 'hb_state' === $col ) {
		$s = array( 'nodate' => '出ません（日にちを直してください）', 'waiting' => 'まだ出ていません', 'on' => '出ています', 'ended' => '終わりました' );
		echo esc_html( 'publish' === get_post_status( $id ) ? $s[ hb_cp_state( $d ) ] : '下書き' );
	} elseif ( 'hb_term' === $col ) {
		echo esc_html( $d['from'] . ' 〜 ' . $d['until'] );
	} elseif ( 'hb_price' === $col ) {
		echo $d['price'] ? esc_html( number_format( $d['price'] ) . '円' ) : '—';
		if ( $d['usual'] ) {
			echo '<br>' . esc_html( hb_cp_can_compare( $d ) ? '通常価格も表示' : '通常価格は出ません' );
		}
	}
}, 10, 2 );

/** 今出すキャンペーン（終わりが近い順） */
function hb_cp_current( $blog_only = false ) {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'hb_campaign', 'post_status' => 'publish', 'numberposts' => 50 ) ) as $p ) {
		$d = hb_cp_get( $p->ID );
		if ( 'on' === hb_cp_state( $d ) && ( ! $blog_only || $d['blog'] ) ) {
			$out[] = array( $p, $d );
		}
	}
	usort( $out, function ( $a, $b ) {
		return strcmp( $a[1]['until'], $b[1]['until'] );
	} );
	return $out;
}

/** 内容と、お休み・発送の案内 */
function hb_cp_text( $p, $d ) {
	return wpautop( make_clickable( wp_kses_post( $p->post_content ) ) ) . ( '' !== $d['info'] ? '<p class="hb-note">' . nl2br( esc_html( $d['info'] ) ) . '</p>' : '' );
}

/** 期間・対象・値段の行 */
function hb_cp_facts( $d ) {
	$day = function ( $ymd ) {
		return wp_date( 'Y年n月j日', strtotime( $ymd . ' 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) );
	};
	$o = '<p class="hb-cp__term">期間：' . esc_html( $day( $d['from'] ) . '〜' . $day( $d['until'] ) ) . '</p>';
	if ( '' !== $d['target'] ) {
		$o .= '<p>対象：' . esc_html( $d['target'] ) . '</p>';
	}
	if ( $d['price'] ) {
		$o .= '<p class="hb-cp__price">' . ( hb_cp_can_compare( $d ) ? '<span>当店通常価格 ' . esc_html( number_format( $d['usual'] ) ) . '円（税込）</span>' : '' )
			. '<b>キャンペーン価格 ' . esc_html( number_format( $d['price'] ) ) . '円<small>（税込）</small></b></p>';
	}
	return $o;
}

add_shortcode( 'hb_campaigns', function () {
	$li = '';
	foreach ( hb_cp_current() as $c ) {
		list( $p, $d ) = $c;
		$photo         = get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy' ) );
		$li           .= '<li' . ( $photo ? ' class="has-photo"' : '' ) . '>' . ( $photo ? '<div class="hb-cp__photo">' . $photo . '</div>' : '' )
			. '<div><h3>' . esc_html( get_the_title( $p ) ) . '</h3>' . hb_cp_facts( $d ) . hb_cp_text( $p, $d ) . '</div></li>';
	}
	return $li ? '<section class="wp-block-group hb-band hb-band--wide hb-band--mist" id="campaign"><h2>ただいまのキャンペーン</h2><ul class="hb-cp">' . $li . '</ul></section>' : '';
} );

/** ブログ記事の下のお知らせに足す分 */
function hb_cp_notices_html() {
	$o    = '';
	$open = function_exists( 'hb_work_page_is_public' ) && hb_work_page_is_public( 'shop' );
	foreach ( hb_cp_current( true ) as $c ) {
		list( $p, $d ) = $c;
		$photo         = get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy' ) );
		$o            .= '<li class="hb-notices__item' . ( $photo ? ' has-photo' : '' ) . '">' . ( $photo ? '<div class="hb-notices__photo">' . $photo . '</div>' : '' )
			. '<div class="hb-notices__body"><h3>' . esc_html( get_the_title( $p ) ) . '</h3>' . hb_cp_facts( $d ) . hb_cp_text( $p, $d )
			. ( $open ? '<p class="hb-notices__link"><a href="' . esc_url( home_url( '/shop/' ) ) . '">器材・グッズのページを見る</a></p>' : '' ) . '</div></li>';
	}
	return $o;
}
