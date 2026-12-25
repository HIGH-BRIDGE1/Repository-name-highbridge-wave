<?php
/**
 * 料金とコースの構造化データ（2026-12-26）。
 *
 * 金額はここには書かない。固定ページ「料金表」(price)・「ダイビング」(diving) の本文にある
 * 「料金（税込）」の表を、表示のたびに読み取って出力する。
 * 管理画面で表を直せば、検索エンジン・AI向けのデータと /llms.txt の料金も同時に変わる。
 *
 * 読み取りの決まり:
 * - id のついた h2 見出しの下にある、見出し行に「料金（税込）」がある表だけを読む（キャンセル料の表は対象外）。
 * - 1列目＝名前、料金の列＝金額（「18,000円」の形）、あいだの列＝条件。金額として読めない行は出さない。
 * - 見出しの下の文章（午後からの追加料金など）は、その区分の説明としてそのまま入れる。
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** お店を指す共通の番号（トップなどの SportsActivityLocation と同じもの） */
function hb_shop_node_id() {
	return home_url( '/#shop' );
}

/** 講習として扱う見出しの id（それ以外はサービス） */
function hb_offers_course_ids() {
	return array( 'license', 'specialty', 'tab3' );
}

function hb_offers_text( $node ) {
	return trim( preg_replace( '/[\s\x{3000}]+/u', ' ', $node->textContent ) );
}

/** 本文の HTML から、区分ごとの料金を取り出す */
function hb_offers_parse( $html ) {
	if ( ! class_exists( 'DOMDocument' ) || '' === trim( $html ) ) {
		return array();
	}
	$html = preg_replace( '/<br\s*\/?>/i', ' ', strip_shortcodes( $html ) );
	$doc  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="UTF-8"><body>' . $html . '</body>' );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	$xpath    = new DOMXPath( $doc );
	$sections = array();
	foreach ( $xpath->query( '//h2[@id]' ) as $h2 ) {
		$notes = array();
		$rows  = array();
		$intro = true;
		for ( $n = $h2->nextSibling; $n; $n = $n->nextSibling ) {
			if ( ! $n instanceof DOMElement ) {
				continue;
			}
			if ( 'h2' === $n->nodeName ) {
				break;
			}
			if ( 'h3' === $n->nodeName ) {
				$intro = false; // 小見出しから先の文章は、区分全体の説明ではない
			}
			if ( 'p' === $n->nodeName && $intro ) {
				$t = hb_offers_text( $n );
				if ( '' !== $t && 0 !== mb_strpos( $t, '▲', 0, 'UTF-8' ) ) {
					$notes[] = $t;
				}
				continue;
			}
			foreach ( $xpath->query( 'descendant-or-self::table', $n ) as $table ) {
				$rows = array_merge( $rows, hb_offers_rows( $xpath, $table ) );
			}
		}
		if ( $rows ) {
			$sections[] = array(
				'id'    => $h2->getAttribute( 'id' ),
				'name'  => hb_offers_text( $h2 ),
				'note'  => implode( ' ', $notes ),
				'items' => hb_offers_unique_names( $rows ),
			);
		}
	}
	return $sections;
}

/** 「料金（税込）」の表1つを読む */
function hb_offers_rows( $xpath, $table ) {
	$price_col = -1;
	foreach ( $xpath->query( './thead/tr[1]/*', $table ) as $i => $cell ) {
		if ( '料金（税込）' === hb_offers_text( $cell ) ) {
			$price_col = $i;
		}
	}
	if ( $price_col < 1 ) {
		return array();
	}
	$rows = array();
	foreach ( $xpath->query( './tbody/tr', $table ) as $tr ) {
		$cells = array();
		foreach ( $xpath->query( './td|./th', $tr ) as $cell ) {
			$cells[] = hb_offers_text( $cell );
		}
		if ( ! isset( $cells[ $price_col ] ) || '' === $cells[0] || ! preg_match( '/^([0-9][0-9,]*)円$/u', $cells[ $price_col ], $m ) ) {
			continue;
		}
		$rows[] = array(
			'name'   => $cells[0],
			'detail' => implode( '／', array_filter( array_slice( $cells, 1, $price_col - 1 ), 'strlen' ) ),
			'price'  => (int) str_replace( ',', '', $m[1] ),
		);
	}
	return $rows;
}

/** 同じ名前が2つある時は、条件の先頭（場所や本数）を付けて区別する */
function hb_offers_unique_names( $rows ) {
	$count = array_count_values( array_column( $rows, 'name' ) );
	foreach ( $rows as $i => $r ) {
		if ( $count[ $r['name'] ] > 1 && '' !== $r['detail'] ) {
			$rows[ $i ]['name'] = $r['name'] . '（' . explode( '／', $r['detail'] )[0] . '）';
		}
	}
	return $rows;
}

/** 公開中の固定ページから読む */
function hb_offers_sections( $slug ) {
	$page = get_page_by_path( $slug );
	return ( $page && 'publish' === $page->post_status && '' === $page->post_password ) ? hb_offers_parse( $page->post_content ) : array();
}

/** 1行分を Offer にする */
function hb_offers_offer( $row, $url, $is_course ) {
	$item = array(
		'@type'    => $is_course ? 'Course' : 'Service',
		'name'     => $row['name'],
		'provider' => array( '@id' => hb_shop_node_id() ),
	);
	$offer = array(
		'@type'              => 'Offer',
		'name'               => $row['name'],
		'url'                => $url,
		'price'              => $row['price'],
		'priceCurrency'      => 'JPY',
		'priceSpecification' => array(
			'@type'                 => 'PriceSpecification',
			'price'                 => $row['price'],
			'priceCurrency'         => 'JPY',
			'valueAddedTaxIncluded' => true,
		),
	);
	if ( '' !== $row['detail'] ) {
		$item['description']  = $row['detail'];
		$offer['description'] = $row['detail'];
	}
	if ( preg_match( '/([0-9]+)名様から/u', $row['detail'], $m ) ) {
		$offer['eligibleQuantity'] = array( '@type' => 'QuantitativeValue', 'minValue' => (int) $m[1], 'unitText' => '名' );
	}
	$offer['itemOffered'] = $item;
	return $offer;
}

add_action( 'wp_head', function () {
	if ( ! is_page( array( 'price', 'diving' ) ) ) {
		return;
	}
	$page     = get_queried_object();
	$sections = hb_offers_sections( get_page_uri( $page ) );
	if ( ! $sections ) {
		return;
	}
	$base     = get_permalink( $page );
	$catalogs = array();
	foreach ( $sections as $s ) {
		$url     = $base . '#' . $s['id'];
		$catalog = array( '@type' => 'OfferCatalog', 'name' => $s['name'], 'url' => $url );
		if ( '' !== $s['note'] ) {
			$catalog['description'] = $s['note'];
		}
		$catalog['itemListElement'] = array();
		foreach ( $s['items'] as $row ) {
			$catalog['itemListElement'][] = hb_offers_offer( $row, $url, in_array( $s['id'], hb_offers_course_ids(), true ) );
		}
		$catalogs[] = $catalog;
	}
	$data = array(
		'@context'        => 'https://schema.org',
		'@type'           => 'SportsActivityLocation',
		'@id'             => hb_shop_node_id(),
		'name'            => '宮城ダイビングサービス ハイブリッジ',
		'url'             => home_url( '/' ),
		'telephone'       => '+81-50-1720-7001',
		'address'         => hb_shop_address(),
		'hasOfferCatalog' => array(
			'@type'           => 'OfferCatalog',
			'name'            => get_the_title( $page ),
			'url'             => $base,
			'itemListElement' => $catalogs,
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>' . "\n";
}, 5 );

/** /llms.txt の「料金」の行（料金表のページから作る） */
function hb_offers_llms_lines() {
	$lines = array();
	foreach ( hb_offers_sections( 'price' ) as $s ) {
		$lines[] = '';
		$lines[] = '### ' . $s['name'];
		if ( '' !== $s['note'] ) {
			$lines[] = $s['note'];
		}
		foreach ( $s['items'] as $r ) {
			$lines[] = '- ' . $r['name'] . ': ' . number_format( $r['price'] ) . '円' . ( '' !== $r['detail'] ? '（' . $r['detail'] . '）' : '' );
		}
	}
	return $lines ? array_merge( array( '## 料金（すべて税込）' ), $lines, array( '' ) ) : array();
}
