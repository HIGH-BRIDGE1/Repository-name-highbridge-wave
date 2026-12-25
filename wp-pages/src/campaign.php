<?php
/**
 * キャンペーン（2026-12-25）。
 *
 * - 管理画面「キャンペーン」（投稿タイプ hb_campaign）：題名・内容・対象の商品・値段・始まりと終わりの日・写真。
 * - 期間中だけ、選んだ場所（器材・グッズ [hb_campaigns]／料金／ダイビング／ブログ記事の下）に出る。終わりの日を過ぎると自動で消える。
 * - 題名・内容・対象・案内のどこかに「【要確認】」が残っている間は、公開を押しても出ない。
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

/** 出す場所（キーは固定ページのスラッグ。blog はブログ記事の下） */
function hb_cp_places() {
	return array( 'shop' => '器材・グッズのページ', 'price' => '料金のページ', 'diving' => 'ダイビングのページ', 'blog' => 'ブログ記事の下' );
}

function hb_cp_get( $id ) {
	$m = function ( $k ) use ( $id ) {
		return (string) get_post_meta( $id, '_hb_cp_' . $k, true );
	};
	$places = metadata_exists( 'post', $id, '_hb_cp_places' ) ? array_filter( explode( ',', $m( 'places' ) ) ) : array( 'shop', 'blog' );
	return array(
		'todo'   => false !== strpos( get_post_field( 'post_title', $id ) . get_post_field( 'post_content', $id ) . $m( 'target' ) . $m( 'info' ), '【要確認】' ),
		'places' => array_values( array_intersect( array_keys( hb_cp_places() ), $places ) ),
		'from'   => $m( 'from' ),
		'until'  => $m( 'until' ),
		'target' => $m( 'target' ),
		'price'  => (int) $m( 'price' ),
		'usual'  => (int) $m( 'usual' ),
		'usual_ok' => (bool) $m( 'usual_ok' ),
		'info'   => $m( 'info' ),
	);
}

/** todo=【要確認】が残っている / nodate=日付が足りない / waiting=まだ / on=出ている / ended=終わった */
function hb_cp_state( $d ) {
	$today = wp_date( 'Y-m-d' );
	if ( $d['todo'] ) {
		return 'todo';
	}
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
		echo '<p style="margin:.6em 0 0;color:#4F676D">下に内容を書き、日にちを入れて「公開」を押すと、<strong>期間中だけ</strong>ホームページに出ます。終わりの日を過ぎると自動で消えます。数に限りがあるときや、使える条件があるときは、内容に必ず書いてください。まだ決まっていない所に<strong>【要確認】</strong>と書いておくと、消すまでホームページには出ません。</p>';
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
		echo '<hr><p><strong>出す場所</strong></p>';
		foreach ( hb_cp_places() as $k => $label ) {
			echo '<p><label><input type="checkbox" name="hb_cp_places[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $d['places'], true ), true, false ) . '> ' . esc_html( $label ) . '</label></p>';
		}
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
	$places = isset( $_POST['hb_cp_places'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['hb_cp_places'] ) ) : array();
	update_post_meta( $id, '_hb_cp_places', implode( ',', array_intersect( array_keys( hb_cp_places() ), $places ) ) );
} );

add_filter( 'manage_hb_campaign_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'キャンペーン', 'hb_state' => '今の状態', 'hb_term' => '期間', 'hb_place' => '出す場所', 'hb_price' => '値段（税込）' );
} );
add_action( 'manage_hb_campaign_posts_custom_column', function ( $col, $id ) {
	$d = hb_cp_get( $id );
	if ( 'hb_state' === $col ) {
		$s = array( 'todo' => '出ません（【要確認】が残っています）', 'nodate' => '出ません（日にちを直してください）', 'waiting' => 'まだ出ていません', 'on' => '出ています', 'ended' => '終わりました' );
		echo esc_html( 'publish' === get_post_status( $id ) ? $s[ hb_cp_state( $d ) ] : '下書き' );
	} elseif ( 'hb_term' === $col ) {
		echo esc_html( $d['from'] . ' 〜 ' . $d['until'] );
	} elseif ( 'hb_place' === $col ) {
		echo esc_html( $d['places'] ? implode( '、', array_intersect_key( hb_cp_places(), array_flip( $d['places'] ) ) ) : '選ばれていません' );
	} elseif ( 'hb_price' === $col ) {
		echo $d['price'] ? esc_html( number_format( $d['price'] ) . '円' ) : '—';
		if ( $d['usual'] ) {
			echo '<br>' . esc_html( hb_cp_can_compare( $d ) ? '通常価格も表示' : '通常価格は出ません' );
		}
	}
}, 10, 2 );

/** 今出すキャンペーン（終わりが近い順） */
function hb_cp_current( $place ) {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'hb_campaign', 'post_status' => 'publish', 'numberposts' => 50 ) ) as $p ) {
		$d = hb_cp_get( $p->ID );
		if ( 'on' === hb_cp_state( $d ) && in_array( $place, $d['places'], true ) ) {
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

function hb_cp_band( $place ) {
	$li = '';
	foreach ( hb_cp_current( $place ) as $c ) {
		list( $p, $d ) = $c;
		$photo         = get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy' ) );
		$li           .= '<li' . ( $photo ? ' class="has-photo"' : '' ) . '>' . ( $photo ? '<div class="hb-cp__photo">' . $photo . '</div>' : '' )
			. '<div><h3>' . esc_html( get_the_title( $p ) ) . '</h3>' . hb_cp_facts( $d ) . hb_cp_text( $p, $d ) . '</div></li>';
	}
	return $li ? '<section class="wp-block-group hb-band hb-band--wide hb-band--mist" id="campaign"><h2>ただいまのキャンペーン</h2><ul class="hb-cp">' . $li . '</ul></section>' : '';
}
add_shortcode( 'hb_campaigns', function () {
	return hb_cp_band( 'shop' );
} );

/** 料金とダイビングのページは、ページの本文を直さなくても、題名の帯のすぐ下に出る */
add_filter( 'render_block_core/post-content', function ( $html ) {
	if ( ! is_page( array( 'price', 'diving' ) ) || get_the_ID() !== get_queried_object_id() ) {
		return $html;
	}
	$band = hb_cp_band( get_post_field( 'post_name', get_the_ID() ) );
	$at   = strpos( $html, '</header>' );
	if ( '' === $band || false === $at ) {
		return $band ? $band . $html : $html;
	}
	return substr_replace( $html, $band, $at + strlen( '</header>' ), 0 );
} );

/** ブログ記事の下のお知らせに足す分 */
function hb_cp_notices_html() {
	$o     = '';
	$links = array( 'price' => '料金のページを見る', 'diving' => 'ダイビングのページを見る' );
	if ( function_exists( 'hb_work_page_is_public' ) && hb_work_page_is_public( 'shop' ) ) {
		$links = array( 'shop' => '器材・グッズのページを見る' ) + $links;
	}
	foreach ( hb_cp_current( 'blog' ) as $c ) {
		list( $p, $d ) = $c;
		$to            = current( array_intersect( array_keys( $links ), $d['places'] ) );
		$photo         = get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy' ) );
		$o            .= '<li class="hb-notices__item' . ( $photo ? ' has-photo' : '' ) . '">' . ( $photo ? '<div class="hb-notices__photo">' . $photo . '</div>' : '' )
			. '<div class="hb-notices__body"><h3>' . esc_html( get_the_title( $p ) ) . '</h3>' . hb_cp_facts( $d ) . hb_cp_text( $p, $d )
			. ( $to ? '<p class="hb-notices__link"><a href="' . esc_url( home_url( "/$to/" ) ) . '">' . esc_html( $links[ $to ] ) . '</a></p>' : '' ) . '</div></li>';
	}
	return $o;
}
