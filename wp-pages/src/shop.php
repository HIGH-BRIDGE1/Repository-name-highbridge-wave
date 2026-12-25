<?php
/**
 * 器材・グッズのページ /shop/（2026-12-25）。
 *
 * - 管理画面「お店の商品」（投稿タイプ hb_item）：商品名・税込の値段・ひとこと・写真・売り切れ。
 * - [hb_shop_items kind="gear|goods"] 商品カードの一覧。商品がなければ何も出さない。
 * - 「カード支払いのリンク」に決済会社のURLを入れると、カードに「カードで買う」ボタンが出る。
 *   ネット販売に必要な /tokushoho/（特定商取引法の表記）が公開されるまでは、入れてあっても出さない。
 * - メーカー希望小売価格は、公表された価格だと確かめ、出どころと確かめた日を入れたときだけ「ハイブリッジ価格」と並べる。
 *   確かめた日から1年たつと、比べる価格だけ自動で消える（景品表示法の二重価格表示のため）。
 * - 「セットの中身」を書くと、セット商品として中身も出る。
 * - [hb_storage_fee] 器材預かりの料金表。金額は inc/storage.php の HB_ST_SET / HB_ST_SUIT をそのまま使う。
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function hb_item_kinds() {
	return array(
		'goods' => 'グッズ',
		'gear'  => 'ダイビング器材',
	);
}

add_action( 'init', function () {
	register_post_type( 'hb_item', array(
		'labels'              => array(
			'name'               => 'お店の商品',
			'singular_name'      => '商品',
			'add_new'            => '商品を足す',
			'add_new_item'       => '商品を足す',
			'edit_item'          => '商品を直す',
			'all_items'          => '商品の一覧',
			'search_items'       => '商品をさがす',
			'not_found'          => '商品はまだありません。',
			'featured_image'     => '商品の写真',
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
		'menu_icon'           => 'dashicons-cart',
		'supports'            => array( 'title', 'thumbnail', 'page-attributes' ),
		'map_meta_cap'        => true,
	) );
} );

function hb_item_get( $id ) {
	$kind = (string) get_post_meta( $id, '_hb_item_kind', true );
	return array(
		'kind'  => array_key_exists( $kind, hb_item_kinds() ) ? $kind : 'goods',
		'price' => (int) get_post_meta( $id, '_hb_item_price', true ),
		'note'  => (string) get_post_meta( $id, '_hb_item_note', true ),
		'pay'   => (string) get_post_meta( $id, '_hb_item_pay', true ),
		'sold'  => (bool) get_post_meta( $id, '_hb_item_sold', true ),
		'set'   => (string) get_post_meta( $id, '_hb_item_set', true ),
		'msrp'      => (int) get_post_meta( $id, '_hb_item_msrp', true ),
		'msrp_src'  => (string) get_post_meta( $id, '_hb_item_msrp_src', true ),
		'msrp_date' => (string) get_post_meta( $id, '_hb_item_msrp_date', true ),
		'msrp_ok'   => (bool) get_post_meta( $id, '_hb_item_msrp_ok', true ),
	);
}

/** 日にち（2026-12-25 の形）だけ通す */
function hb_item_date( $s ) {
	return preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $s, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $s : '';
}

/** メーカー希望小売価格を並べない理由。並べてよいときは空文字 */
function hb_item_msrp_problem( $d ) {
	if ( ! $d['price'] ) {
		return 'ハイブリッジ価格が空です';
	}
	if ( $d['msrp'] <= $d['price'] ) {
		return 'メーカーの価格がハイブリッジ価格より高くありません';
	}
	if ( ! $d['msrp_ok'] ) {
		return '「公表している希望小売価格」のチェックがありません';
	}
	if ( '' === $d['msrp_src'] || '' === $d['msrp_date'] ) {
		return '「どこで確かめたか」か「確かめた日」が空です';
	}
	$today = wp_date( 'Y-m-d' );
	if ( $d['msrp_date'] > $today ) {
		return '確かめた日が先の日付です';
	}
	if ( $d['msrp_date'] < gmdate( 'Y-m-d', strtotime( $today . ' UTC' ) - 365 * DAY_IN_SECONDS ) ) {
		return '確かめてから1年たちました。もう一度確かめてください';
	}
	return '';
}

add_action( 'add_meta_boxes_hb_item', function () {
	add_meta_box( 'hb_item_box', '商品の内容', function ( $post ) {
		$d = hb_item_get( $post->ID );
		wp_nonce_field( 'hb_item_save', 'hb_item_nonce' );
		echo '<p><label>場所　<select name="hb_item_kind">';
		foreach ( hb_item_kinds() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $d['kind'], $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label></p>';
		echo '<p><label>ハイブリッジ価格（お店で売る値段・税込）　<input type="text" inputmode="numeric" name="hb_item_price" value="' . esc_attr( $d['price'] ? $d['price'] : '' ) . '"> 円</label><br><span class="description">空のままだと「お問い合わせください」と出ます。</span></p>';
		echo '<p><label>ひとこと（サイズ・色など）<br><input type="text" class="widefat" name="hb_item_note" value="' . esc_attr( $d['note'] ) . '"></label></p>';
		echo '<p><label>セットの中身（セット商品のときだけ。1行に1つ）<br><textarea class="widefat" rows="4" name="hb_item_set" placeholder="例：マスク">' . esc_textarea( $d['set'] ) . '</textarea></label></p>';
		echo '<div style="border:1px solid #c3c4c7;padding:.2em 1em;margin:1em 0"><p><strong>メーカーの価格と並べて出すとき（なくてもOK）</strong><br>4つとも入れたときだけ、ハイブリッジ価格の上に出ます。</p>';
		echo '<p><label>① メーカー希望小売価格（税込。セットは全部の合計）　<input type="text" inputmode="numeric" name="hb_item_msrp" value="' . esc_attr( $d['msrp'] ? $d['msrp'] : '' ) . '"> 円</label></p>';
		echo '<p><label>② どこで確かめたか<br><input type="text" class="widefat" name="hb_item_msrp_src" value="' . esc_attr( $d['msrp_src'] ) . '" placeholder="例：メーカー公式サイト／2026年カタログ"></label></p>';
		echo '<p><label>③ 確かめた日　<input type="date" name="hb_item_msrp_date" value="' . esc_attr( $d['msrp_date'] ) . '"></label></p>';
		echo '<p><label><input type="checkbox" name="hb_item_msrp_ok" value="1"' . checked( $d['msrp_ok'], true, false ) . '> ④ メーカーがカタログやサイトで公表している、同じ商品（新品・同じ型）の「希望小売価格」です</label><br><span class="description">「オープン価格」の商品、ほかのお店の値段、お店だけに知らされた価格、型落ちや中古には使えません。</span></p>';
		$why = $d['msrp'] ? hb_item_msrp_problem( $d ) : '';
		if ( $why ) {
			echo '<p style="color:#b32d2e"><strong>今は、メーカーの価格は出ていません：' . esc_html( $why ) . '。</strong></p>';
		}
		echo '</div>';
		echo '<p><label>カード支払いのリンク（なければ空のまま）<br><input type="url" class="widefat" name="hb_item_pay" value="' . esc_attr( $d['pay'] ) . '" placeholder="https://"></label></p>';
		echo '<p><label><input type="checkbox" name="hb_item_sold" value="1"' . checked( $d['sold'], true, false ) . '> 売り切れ</label></p>';
	}, 'hb_item', 'normal', 'high' );
} );

/** 「3,850円」「３８５０」のように書いても数字だけにする */
function hb_item_price_int( $s ) {
	$s = function_exists( 'mb_convert_kana' ) ? mb_convert_kana( (string) $s, 'n', 'UTF-8' ) : (string) $s;
	return (int) preg_replace( '/\D/', '', $s );
}

add_action( 'save_post_hb_item', function ( $id ) {
	if ( ! isset( $_POST['hb_item_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['hb_item_nonce'] ) ), 'hb_item_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$kind = isset( $_POST['hb_item_kind'] ) ? sanitize_key( wp_unslash( $_POST['hb_item_kind'] ) ) : '';
	update_post_meta( $id, '_hb_item_kind', array_key_exists( $kind, hb_item_kinds() ) ? $kind : 'goods' );
	update_post_meta( $id, '_hb_item_price', hb_item_price_int( isset( $_POST['hb_item_price'] ) ? sanitize_text_field( wp_unslash( $_POST['hb_item_price'] ) ) : '' ) );
	update_post_meta( $id, '_hb_item_note', isset( $_POST['hb_item_note'] ) ? sanitize_text_field( wp_unslash( $_POST['hb_item_note'] ) ) : '' );
	update_post_meta( $id, '_hb_item_pay', isset( $_POST['hb_item_pay'] ) ? esc_url_raw( wp_unslash( $_POST['hb_item_pay'] ), array( 'https' ) ) : '' );
	update_post_meta( $id, '_hb_item_set', isset( $_POST['hb_item_set'] ) ? sanitize_textarea_field( wp_unslash( $_POST['hb_item_set'] ) ) : '' );
	update_post_meta( $id, '_hb_item_msrp', hb_item_price_int( isset( $_POST['hb_item_msrp'] ) ? sanitize_text_field( wp_unslash( $_POST['hb_item_msrp'] ) ) : '' ) );
	update_post_meta( $id, '_hb_item_msrp_src', isset( $_POST['hb_item_msrp_src'] ) ? sanitize_text_field( wp_unslash( $_POST['hb_item_msrp_src'] ) ) : '' );
	update_post_meta( $id, '_hb_item_msrp_date', hb_item_date( isset( $_POST['hb_item_msrp_date'] ) ? sanitize_text_field( wp_unslash( $_POST['hb_item_msrp_date'] ) ) : '' ) );
	update_post_meta( $id, '_hb_item_msrp_ok', empty( $_POST['hb_item_msrp_ok'] ) ? '' : '1' );
	update_post_meta( $id, '_hb_item_sold', empty( $_POST['hb_item_sold'] ) ? '' : '1' );
} );

add_filter( 'manage_hb_item_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => '商品名', 'hb_kind' => '場所', 'hb_price' => '値段（税込）', 'hb_sold' => '売り切れ' );
} );
add_action( 'manage_hb_item_posts_custom_column', function ( $col, $id ) {
	$d = hb_item_get( $id );
	if ( 'hb_kind' === $col ) {
		$kinds = hb_item_kinds();
		echo esc_html( $kinds[ $d['kind'] ] );
	} elseif ( 'hb_price' === $col ) {
		echo $d['price'] ? esc_html( number_format( $d['price'] ) . '円' ) : '—';
		if ( $d['msrp'] ) {
			$why = hb_item_msrp_problem( $d );
			echo '<br>' . esc_html( $why ? 'メーカー価格は出ていません（' . $why . '）' : 'メーカー価格も表示' );
		}
	} elseif ( 'hb_sold' === $col ) {
		echo $d['sold'] ? '売り切れ' : '';
	}
}, 10, 2 );

add_shortcode( 'hb_shop_items', function ( $atts ) {
	$a = shortcode_atts( array( 'kind' => 'goods' ), $atts );
	$q = get_posts( array(
		'post_type'   => 'hb_item',
		'post_status' => 'publish',
		'numberposts' => 100,
		'orderby'     => array( 'menu_order' => 'ASC', 'date' => 'ASC' ),
	) );
	$o       = '';
	$paid    = false;
	$can_pay = function_exists( 'hb_work_page_is_public' ) && hb_work_page_is_public( 'tokushoho' );
	foreach ( $q as $p ) {
		$d = hb_item_get( $p->ID );
		if ( $d['kind'] !== $a['kind'] ) {
			continue;
		}
		$img = get_the_post_thumbnail( $p->ID, 'medium_large', array( 'loading' => 'lazy', 'alt' => $p->post_title ) );
		$set  = implode( '、', array_filter( array_map( 'trim', explode( "\n", $d['set'] ) ) ) );
		$msrp = $d['msrp'] && '' === hb_item_msrp_problem( $d );
		$o   .= '<li' . ( $img ? '' : ' class="is-noimg"' ) . '>' . ( $img ? '<div class="hb-shop__photo">' . $img . '</div>' : '' )
			. '<strong>' . esc_html( $p->post_title ) . '</strong>'
			. ( '' !== $d['note'] ? '<p>' . esc_html( $d['note'] ) . '</p>' : '' )
			. ( '' !== $set ? '<p>セットの中身：' . esc_html( $set ) . '</p>' : '' )
			. ( $msrp ? '<p class="hb-shop__msrp">メーカー希望小売価格' . ( '' !== $set ? 'の合計' : '' ) . ' ' . esc_html( number_format( $d['msrp'] ) ) . '円（税込）<small>' . esc_html( wp_date( 'Y年n月j日', strtotime( $d['msrp_date'] . ' 12:00:00 UTC' ), new DateTimeZone( 'UTC' ) ) . '時点・' . $d['msrp_src'] ) . '</small></p>' : '' )
			. '<b>' . ( $msrp ? '<small>ハイブリッジ価格</small> ' : '' ) . ( $d['price'] ? esc_html( number_format( $d['price'] ) ) . '円<small>（税込）</small>' : 'お問い合わせください' ) . '</b>'
			. ( $d['sold'] ? '<em>売り切れ</em>' : '' );
		if ( $can_pay && $d['pay'] && $d['price'] && ! $d['sold'] ) {
			$o   .= '<a class="hb-shop__pay" href="' . esc_url( $d['pay'], array( 'https' ) ) . '" target="_blank" rel="noopener">カードで買う</a>';
			$paid = true;
		}
		$o .= '</li>';
	}
	if ( ! $o ) {
		return '';
	}
	return '<ul class="hb-shop">' . $o . '</ul>' . ( $paid ? '<p class="hb-note">カードで違うサイズを買うときは、サイズごとにご注文ください。<a href="/tokushoho/">特定商取引法に基づく表記</a></p>' : '' );
} );

add_shortcode( 'hb_storage_fee', function () {
	$rows = array( '器材一式（スーツ込み）' => HB_ST_SET, 'スーツのみ（1着）' => HB_ST_SUIT );
	$o    = '<figure class="wp-block-table hb-wide"><table><thead><tr><th>お預かりするもの</th><th>期間</th><th>料金（税込）</th></tr></thead><tbody>';
	foreach ( $rows as $name => $yen ) {
		$o .= '<tr><td>' . esc_html( $name ) . '</td><td>1年間</td><td>' . esc_html( number_format( $yen ) ) . '円</td></tr>';
	}
	return $o . '</tbody></table></figure>';
} );
