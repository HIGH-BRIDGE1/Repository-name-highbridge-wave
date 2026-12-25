<?php
/**
 * 器材・グッズのページ /shop/（2026-12-25）。
 *
 * - 管理画面「お店の商品」（投稿タイプ hb_item）：商品名・税込の値段・ひとこと・写真・売り切れ。
 * - [hb_shop_items kind="gear|goods"] 商品カードの一覧。商品がなければ何も出さない。
 * - 「カード支払いのリンク」に決済会社のURLを入れると、カードに「カードで買う」ボタンが出る。
 *   ネット販売に必要な /tokushoho/（特定商取引法の表記）が公開されるまでは、入れてあっても出さない。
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
	);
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
		echo '<p><label>値段（税込）　<input type="text" inputmode="numeric" name="hb_item_price" value="' . esc_attr( $d['price'] ? $d['price'] : '' ) . '"> 円</label><br><span class="description">空のままだと「お問い合わせください」と出ます。</span></p>';
		echo '<p><label>ひとこと（サイズ・色など）<br><input type="text" class="widefat" name="hb_item_note" value="' . esc_attr( $d['note'] ) . '"></label></p>';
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
		$o  .= '<li' . ( $img ? '' : ' class="is-noimg"' ) . '>' . ( $img ? '<div class="hb-shop__photo">' . $img . '</div>' : '' )
			. '<strong>' . esc_html( $p->post_title ) . '</strong>'
			. ( '' !== $d['note'] ? '<p>' . esc_html( $d['note'] ) . '</p>' : '' )
			. '<b>' . ( $d['price'] ? esc_html( number_format( $d['price'] ) ) . '円<small>（税込）</small>' : 'お問い合わせください' ) . '</b>'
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
