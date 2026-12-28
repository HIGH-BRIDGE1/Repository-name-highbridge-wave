<?php
/**
 * 検索で見つけてもらうための、ブログと三陸魚図鑑のつながり（2026-12-28）。
 *
 * 1. ブログ記事の下に「この記事に出てくる生き物」：題名と本文に図鑑の生き物の名前があれば、図鑑へリンクする。
 * 2. 図鑑の1種のページの下に「○○が出てくるブログ」：新しい記事を6件まで出す（題名に名前がある記事が先）。
 *
 * どちらも自動で出ます。図鑑に生き物を足せば、その生き物も対象になります。
 * 検索結果に出る題名と説明文は inc/seo.php にあります。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 「ヤリイカ（卵）」→「ヤリイカ」。図鑑の名前から、文章の中で探す言葉を作る */
function hb_sl_word( $name ) {
	return trim( preg_replace( '/（.*?）/u', '', (string) $name ) );
}

/** 文章にその名前があるか。「キツネメバル」の中の「メバル」のように、別の名前の一部なら数えない */
function hb_sl_has( $text, $word ) {
	return '' !== $word && 1 === preg_match( '/(?<![ァ-ヶー])' . preg_quote( $word, '/' ) . '(?![ァ-ヶー])/u', $text );
}

function hb_sl_text( $post ) {
	return $post->post_title . ' ' . wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
}

/* ------------------------------------------------------------ ブログ記事 → 図鑑 */
function hb_sl_fish_links_html( $post ) {
	$text = hb_sl_text( $post );
	$li   = '';
	$n    = 0;
	foreach ( get_posts( array( 'post_type' => 'hb_fish', 'posts_per_page' => 500, 'no_found_rows' => true, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) ) ) as $fish ) {
		if ( $n < 8 && hb_sl_has( $text, hb_sl_word( $fish->post_title ) ) ) {
			$li .= '<li><a href="' . esc_url( get_permalink( $fish ) ) . '">' . esc_html( get_the_title( $fish ) ) . '</a></li>';
			$n++;
		}
	}
	if ( '' === $li ) {
		return '';
	}
	return '<nav class="hb-sl" aria-labelledby="hb-sl-title"><h2 id="hb-sl-title">この記事に出てくる生き物</h2><ul class="hb-sl__names">' . $li . '</ul>'
		. '<p class="hb-sl__more"><a href="' . esc_url( home_url( '/zukan/' ) ) . '">三陸魚図鑑</a>　<a href="' . esc_url( home_url( '/diving-spot/' ) ) . '">女川のダイビングスポット</a></p></nav>';
}

/** お知らせ（inc/blog-tools.php、優先度10）より上に出す */
add_filter( 'render_block_core/post-content', function ( $html ) {
	if ( ! is_singular( 'post' ) || get_the_ID() !== get_queried_object_id() ) {
		return $html;
	}
	return $html . hb_sl_fish_links_html( get_post() );
}, 5 );

/* ------------------------------------------------------------ 図鑑 → ブログ記事 */
function hb_sl_blog_ids( $fish ) {
	$key = 'hb_sl_blog_' . $fish->ID;
	$ids = get_transient( $key );
	if ( is_array( $ids ) ) {
		return $ids;
	}
	global $wpdb;
	$word = hb_sl_word( $fish->post_title );
	$ids  = array();
	foreach ( array( 'post_title', 'post_content' ) as $col ) {
		if ( '' === $word || count( $ids ) >= 6 ) {
			break;
		}
		// $col は上の2つの決まった名前だけ
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_password = '' AND {$col} LIKE %s ORDER BY post_date DESC LIMIT 60", '%' . $wpdb->esc_like( $word ) . '%' ) ); // phpcs:ignore
		foreach ( (array) $rows as $row ) {
			$text = 'post_title' === $col ? $row->post_title : hb_sl_text( $row );
			if ( count( $ids ) < 6 && ! in_array( (int) $row->ID, $ids, true ) && hb_sl_has( $text, $word ) ) {
				$ids[] = (int) $row->ID;
			}
		}
	}
	set_transient( $key, $ids, DAY_IN_SECONDS );
	return $ids;
}

add_filter( 'render_block_core/post-content', function ( $html ) {
	if ( ! is_singular( 'hb_fish' ) || get_the_ID() !== get_queried_object_id() ) {
		return $html;
	}
	$fish = get_post();
	$li   = '';
	foreach ( hb_sl_blog_ids( $fish ) as $id ) {
		if ( 'publish' === get_post_status( $id ) ) {
			$li .= '<li><time datetime="' . esc_attr( get_the_date( 'Y-m-d', $id ) ) . '">' . esc_html( get_the_date( 'Y.m.d', $id ) ) . '</time> <a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></li>';
		}
	}
	$out = $li ? '<h2 id="hb-sl-title">' . esc_html( hb_sl_word( $fish->post_title ) ) . 'が出てくるブログ</h2><ul class="hb-sl__posts">' . $li . '</ul>' : '';
	return $html . '<nav class="hb-sl" aria-label="関連するページ">' . $out
		. '<p class="hb-sl__more"><a href="' . esc_url( home_url( '/diving/' ) ) . '">女川の体験ダイビング・ファンダイビング</a>　<a href="' . esc_url( home_url( '/diving-spot/' ) ) . '">女川のダイビングスポット</a></p></nav>';
}, 5 );
