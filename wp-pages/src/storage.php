<?php
/**
 * 器材預かり帳（2026-12-25）。1年間の器材預かりサービスをお店で管理する。
 *
 * - 管理画面「器材預かり帳」（投稿タイプ hb_storage）。お客様の名前や連絡先が入るので、
 *   公開URL・検索・REST API・サイトマップのどれにも出さず、編集者以上だけが使える。
 * - 預かり番号は自動、終わる日は「1年後の前日」が自動で入る（手でも直せる）。
 * - 期限の近い順に並び、「1年更新」「返却した」を一覧から押せる。
 * - 「お客様をさがす」で、前に預かった方と予約フォームの方から名前・電話・メールを入れられる。
 * - ダッシュボードに、期限が1か月以内・期限切れの方を出す。
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const HB_ST_SET  = 22000; // 器材一式（スーツ込み）・1年（税込）
const HB_ST_SUIT = 11000; // スーツのみ1着・1年（税込）
const HB_ST_OPEN = '2027-02-01'; // 受付開始日（これより前は、預かり始めの日にこの日を入れておく）
const HB_ST_CAP  = 'edit_others_posts';
const HB_ST_SOON = 31;    // 期限が近いとみなす日数

add_action( 'init', function () {
	$caps = array_fill_keys( array(
		'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts',
		'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts',
	), HB_ST_CAP );
	register_post_type( 'hb_storage', array(
		'label'               => '器材預かり帳',
		'labels'              => array(
			'name'               => '器材預かり帳',
			'singular_name'      => '預かり',
			'add_new'            => '新しく預かる',
			'add_new_item'       => '新しく預かる',
			'edit_item'          => '預かりの内容',
			'all_items'          => '預かりの一覧',
			'search_items'       => 'お名前・電話・番号でさがす',
			'not_found'          => '当てはまる預かりはありません。',
			'not_found_in_trash' => 'ゴミ箱は空です。',
		),
		'public'              => false,
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
		'show_in_rest'        => false,
		'show_in_nav_menus'   => false,
		'query_var'           => false,
		'rewrite'             => false,
		'has_archive'         => false,
		'can_export'          => true,
		'show_ui'             => true,
		'menu_position'       => 27,
		'menu_icon'           => 'dashicons-archive',
		'supports'            => array( 'title' ),
		'capabilities'        => $caps,
		'map_meta_cap'        => false,
	) );
} );

/** 日付（Y-m-d）として正しいときだけ返す */
function hb_st_date( $s ) {
	$d = DateTime::createFromFormat( '!Y-m-d', (string) $s );
	return $d && $d->format( 'Y-m-d' ) === $s ? $s : '';
}

/** 1年後の同じ日（2/29 は 2/28） */
function hb_st_plus_year( $date ) {
	list( $y, $m, $d ) = array_map( 'intval', explode( '-', $date ) );
	++$y;
	return sprintf( '%04d-%02d-%02d', $y, $m, checkdate( $m, $d, $y ) ? $d : 28 );
}

/** 預かり始めの日から、1年間の最後の日 */
function hb_st_end_from( $start ) {
	$next = hb_st_plus_year( $start );
	return '02-29' === substr( $start, 5 ) ? $next : gmdate( 'Y-m-d', strtotime( $next . ' 00:00:00 UTC' ) - DAY_IN_SECONDS );
}

/** 期限まであと何日（過ぎていればマイナス） */
function hb_st_days_left( $end ) {
	return (int) round( ( strtotime( $end . ' 00:00:00 UTC' ) - strtotime( wp_date( 'Y-m-d' ) . ' 00:00:00 UTC' ) ) / DAY_IN_SECONDS );
}

function hb_st_get( $id ) {
	$d = array();
	foreach ( array( 'no', 'tel', 'mail', 'set', 'suit', 'start', 'end', 'place', 'items', 'photo', 'paid', 'returned', 'memo', 'log' ) as $k ) {
		$d[ $k ] = (string) get_post_meta( $id, '_hb_st_' . $k, true );
	}
	return $d;
}

function hb_st_kind( $d ) {
	$k = array();
	if ( (int) $d['set'] ) {
		$k[] = '器材一式×' . (int) $d['set'];
	}
	if ( (int) $d['suit'] ) {
		$k[] = 'スーツだけ×' . (int) $d['suit'];
	}
	return $k ? implode( '・', $k ) : '（預かるもの未入力）';
}

function hb_st_fee( $d ) {
	return (int) $d['set'] * HB_ST_SET + (int) $d['suit'] * HB_ST_SUIT;
}

function hb_st_jdate( $s ) {
	return $s ? str_replace( '-', '/', $s ) : '—';
}

function hb_st_badge( $d ) {
	if ( $d['returned'] ) {
		return '<span class="hb-st-b is-back">返却済み ' . esc_html( hb_st_jdate( $d['returned'] ) ) . '</span>';
	}
	if ( ! $d['end'] ) {
		return '<span class="hb-st-b is-over">期限が未入力</span>';
	}
	$n = hb_st_days_left( $d['end'] );
	if ( $n < 0 ) {
		return '<span class="hb-st-b is-over">期限切れ（' . -$n . '日すぎ' . ( $n < -92 ? '・3か月経過' : '' ) . '）</span>';
	}
	if ( $n <= HB_ST_SOON ) {
		return '<span class="hb-st-b is-soon">' . ( $n ? 'あと' . $n . '日' : '今日まで' ) . '</span>';
	}
	return '<span class="hb-st-b">預かり中（あと' . $n . '日）</span>';
}

function hb_st_log( $id, $text ) {
	$log = (string) get_post_meta( $id, '_hb_st_log', true );
	update_post_meta( $id, '_hb_st_log', wp_slash( trim( wp_date( 'Y/m/d' ) . ' ' . $text . "\n" . $log ) ) );
}

/* ------------------------------------------------------------ 入力画面 */

add_filter( 'enter_title_here', function ( $t, $post ) {
	return 'hb_storage' === $post->post_type ? 'お客様のお名前' : $t;
}, 10, 2 );

add_action( 'add_meta_boxes_hb_storage', function () {
	remove_meta_box( 'submitdiv', 'hb_storage', 'side' );
	remove_meta_box( 'slugdiv', 'hb_storage', 'normal' );
	add_meta_box( 'hb_st_main', '預かりの内容', 'hb_st_box', 'hb_storage', 'normal', 'high' );
	add_meta_box( 'hb_st_save', '保存', 'hb_st_save_box', 'hb_storage', 'side', 'high' );
} );

function hb_st_save_box( $post ) {
	$d = hb_st_get( $post->ID );
	echo '<input type="hidden" name="post_status" value="private">';
	if ( $d['no'] ) {
		echo '<p class="hb-st-no">預かり番号 <strong>No.' . esc_html( $d['no'] ) . '</strong></p><p>' . hb_st_badge( $d ) . '</p>'; // phpcs:ignore
		echo '<p class="description">番号を札に書いて器材に付けておくと、取り違えを防げます。</p>';
	} else {
		echo '<p class="description">保存すると預かり番号が付きます。</p>';
	}
	echo '<p>' . hb_st_agree_note( $post->ID ) . '</p>'; // phpcs:ignore
	echo '<p><button type="submit" name="save" value="1" class="button button-primary button-large" style="width:100%">保存する</button></p>';
	if ( 'auto-draft' !== $post->post_status ) {
		echo '<p><a class="submitdelete" style="color:#b32d2e" href="' . esc_url( get_delete_post_link( $post->ID ) ) . '">ゴミ箱へ移動</a></p>';
	}
}

function hb_st_box( $post ) {
	$d = hb_st_get( $post->ID );
	if ( 'auto-draft' === $post->post_status ) {
		$d['start'] = max( HB_ST_OPEN, wp_date( 'Y-m-d' ) );
		$d['end']   = hb_st_end_from( $d['start'] );
		$a          = hb_st_prefill();
		if ( $a ) {
			$d = array_merge( $d, array_intersect_key( $a, array_flip( array( 'tel', 'mail', 'set', 'suit', 'items' ) ) ) );
			echo '<input type="hidden" name="hb_st_agree" value="' . (int) $a['id'] . '">';
		}
	}
	wp_nonce_field( 'hb_st_save', 'hb_st_nonce' );
	$in = function ( $k, $label, $type, $extra = '' ) use ( $d ) {
		echo '<p><label>' . esc_html( $label ) . '<input type="' . esc_attr( $type ) . '" name="hb_st[' . esc_attr( $k ) . ']" value="' . esc_attr( $d[ $k ] ) . '" ' . $extra . '></label></p>'; // phpcs:ignore
	};
	echo '<div class="hb-st" data-set="' . (int) HB_ST_SET . '" data-suit="' . (int) HB_ST_SUIT . '">';
	echo '<div class="hb-st__find" data-nonce="' . esc_attr( wp_create_nonce( 'hb_st_find' ) ) . '"><label>お客様をさがす<input type="search" autocomplete="off" placeholder="お名前・ふりがな・電話・メールの一部"></label><span class="description">顧客名簿・前に預かった方・予約フォームの方が出ます。選ぶとお名前・電話・メールが入ります。</span><div class="hb-st__hits" aria-live="polite"></div></div>';
	echo '<div class="hb-st__row">';
	$in( 'tel', '電話番号', 'tel' );
	$in( 'mail', 'メール（なくても可）', 'email' );
	echo '</div><div class="hb-st__row">';
	$in( 'set', '器材一式・スーツ込み（' . number_format( HB_ST_SET ) . '円）の数', 'number', 'min="0" max="20" placeholder="0"' );
	$in( 'suit', 'スーツだけ（1着' . number_format( HB_ST_SUIT ) . '円）の数', 'number', 'min="0" max="20" placeholder="0"' );
	echo '</div><p class="hb-st__fee">1年分の料金（税込）：<strong>' . esc_html( number_format( hb_st_fee( $d ) ) ) . '円</strong></p>';
	echo '<p><label><input type="checkbox" name="hb_st[paid]" value="1" ' . checked( $d['paid'], '1', false ) . '> 今の1年分のお支払いが済んでいる</label></p>';
	echo '<p><label>預かったもの<textarea name="hb_st[items]" rows="4" placeholder="例：BC（黒・M）、レギュレーター、フィン、ドライスーツ（青）。傷や不具合があればここに">' . esc_textarea( $d['items'] ) . '</textarea></label></p>';
	echo '<p><label><input type="checkbox" name="hb_st[photo]" value="1" ' . checked( $d['photo'], '1', false ) . '> お客様と状態を確認して、写真を撮った</label></p>';
	echo '<div class="hb-st__row">';
	$in( 'start', '預かり始めた日', 'date' );
	$in( 'end', '預かりの最後の日（1年後が自動で入ります）', 'date' );
	echo '</div><div class="hb-st__row">';
	$in( 'place', '置き場所', 'text', 'placeholder="例：棚A-3"' );
	$in( 'returned', '返却した日（返したら入力）', 'date' );
	echo '</div><p><label>メモ<textarea name="hb_st[memo]" rows="3">' . esc_textarea( $d['memo'] ) . '</textarea></label></p>';
	if ( $d['log'] ) {
		echo '<p class="hb-st__log"><strong>これまでの記録</strong><br>' . nl2br( esc_html( $d['log'] ) ) . '</p>';
	}
	echo '</div>';
	?>
<script>(function(){var b=document.querySelector('.hb-st');if(!b)return;var q=function(k){return b.querySelector('[name="hb_st['+k+']"]');};
var s=q('start'),e=q('end'),a=q('set'),u=q('suit');
function p(n){return (n<10?'0':'')+n;}
s.addEventListener('change',function(){var m=/^(\d{4})-(\d\d)-(\d\d)$/.exec(s.value);if(!m)return;var d=new Date(Date.UTC(+m[1]+1,+m[2]-1,+m[3]-1));e.value=d.getUTCFullYear()+'-'+p(d.getUTCMonth()+1)+'-'+p(d.getUTCDate());});
function fee(){b.querySelector('.hb-st__fee strong').textContent=((+a.value||0)*b.dataset.set+(+u.value||0)*b.dataset.suit).toLocaleString('ja-JP')+'円';}
a.addEventListener('input',fee);u.addEventListener('input',fee);
var f=b.querySelector('.hb-st__find'),i=f.querySelector('input'),h=f.querySelector('.hb-st__hits'),t,no=0;
i.addEventListener('keydown',function(ev){if(ev.key==='Enter')ev.preventDefault();});
i.addEventListener('input',function(){clearTimeout(t);var me=++no,w=i.value.trim();if(!w){h.textContent='';return;}t=setTimeout(function(){
var d=new FormData();d.append('action','hb_st_find');d.append('nonce',f.dataset.nonce);d.append('q',w);
fetch(ajaxurl,{method:'POST',body:d,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(r){if(me!==no)return;h.textContent='';if(!r.success)throw 0;
if(!r.data.length){h.textContent='見つかりませんでした。下にそのまま入力してください。';return;}
r.data.forEach(function(c){var k=document.createElement('button');k.type='button';k.className='button';k.textContent=[c.name,c.tel,c.mail,c.from].filter(Boolean).join(' ／ ');
k.addEventListener('click',function(){var n=document.getElementById('title');n.value=c.name;n.dispatchEvent(new Event('input',{bubbles:true}));var l=document.getElementById('title-prompt-text');if(l)l.classList.add('screen-reader-text');q('tel').value=c.tel;q('mail').value=c.mail;h.textContent=c.name+' 様を入れました。';i.value='';});h.appendChild(k);});
}).catch(function(){if(me===no)h.textContent='さがせませんでした。ページを開き直してください。';});},300);});})();</script>
	<?php
}

/** お客様の候補（ログイン中の編集者以上だけ）。名簿を増やすときはここに足す */
function hb_st_find_customers( $word ) {
	$found = array();
	$add   = function ( $name, $tel, $mail, $from ) use ( &$found ) {
		$key = preg_replace( '/\s+/u', '', $name ) . '|' . preg_replace( '/\D/', '', $tel );
		if ( '' !== $name && ! isset( $found[ $key ] ) ) {
			$found[ $key ] = array( 'name' => $name, 'tel' => $tel, 'mail' => $mail, 'from' => $from );
		}
	};
	$args = array( 'post_status' => 'private', 'posts_per_page' => 20, 's' => $word, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true );
	foreach ( get_posts( array( 'post_type' => 'hb_storage', 'suppress_filters' => false ) + $args ) as $p ) {
		$d = hb_st_get( $p->ID );
		$add( $p->post_title, $d['tel'], $d['mail'], '器材預かり' );
	}
	foreach ( get_posts( array( 'post_type' => 'hb_inquiry', 'suppress_filters' => false ) + $args ) as $p ) {
		$v = array();
		foreach ( array( 'お名前', '電話', 'メール' ) as $k ) {
			$v[ $k ] = preg_match( '/^' . $k . '：(.*)$/mu', $p->post_content, $m ) ? trim( $m[1] ) : '';
		}
		$add( $v['お名前'], $v['電話'], $v['メール'], '予約フォーム' );
	}
	foreach ( hb_st_roster_find( $word ) as $r ) {
		$add( $r['name'], $r['tel'], $r['mail'], '顧客名簿' );
	}
	return array_slice( array_values( $found ), 0, 10 );
}

add_action( 'wp_ajax_hb_st_find', function () {
	if ( ! check_ajax_referer( 'hb_st_find', 'nonce', false ) || ! current_user_can( HB_ST_CAP ) ) {
		wp_send_json_error( null, 403 );
	}
	$q = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
	wp_send_json_success( '' === $q ? array() : hb_st_find_customers( $q ) );
} );

/** どの操作で保存しても「非公開」にする（ゴミ箱と作りかけはそのまま） */
add_filter( 'wp_insert_post_data', function ( $data ) {
	if ( 'hb_storage' === $data['post_type'] && ! in_array( $data['post_status'], array( 'trash', 'auto-draft' ), true ) ) {
		$data['post_status']   = 'private';
		$data['post_password'] = '';
	}
	return $data;
} );

/** 名前のほか、電話・番号・預かったものでも探せるように、本文に控えを入れる */
function hb_st_index( $id ) {
	global $wpdb;
	$d = hb_st_get( $id );
	$t = implode( "\n", array( 'No.' . $d['no'], $d['tel'], preg_replace( '/\D/', '', $d['tel'] ), $d['mail'], $d['items'], $d['place'], $d['memo'] ) );
	$wpdb->update( $wpdb->posts, array( 'post_content' => $t ), array( 'ID' => $id ) );
	clean_post_cache( $id );
}

add_action( 'save_post_hb_storage', function ( $id ) {
	if ( wp_is_post_revision( $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( HB_ST_CAP )
		|| ! isset( $_POST['hb_st_nonce'], $_POST['hb_st'] ) || ! wp_verify_nonce( sanitize_key( $_POST['hb_st_nonce'] ), 'hb_st_save' ) ) {
		return;
	}
	$in  = array_map( 'strval', array_filter( (array) wp_unslash( $_POST['hb_st'] ), 'is_scalar' ) );
	$old = hb_st_get( $id );
	$get = function ( $k ) use ( $in ) {
		return isset( $in[ $k ] ) ? $in[ $k ] : '';
	};
	$new = array(
		'tel'      => sanitize_text_field( $get( 'tel' ) ),
		'mail'     => sanitize_email( $get( 'mail' ) ),
		'set'      => (string) min( 20, max( 0, (int) $get( 'set' ) ) ),
		'suit'     => (string) min( 20, max( 0, (int) $get( 'suit' ) ) ),
		'items'    => sanitize_textarea_field( $get( 'items' ) ),
		'start'    => hb_st_date( $get( 'start' ) ),
		'end'      => hb_st_date( $get( 'end' ) ),
		'place'    => sanitize_text_field( $get( 'place' ) ),
		'photo'    => $get( 'photo' ) ? '1' : '',
		'paid'     => $get( 'paid' ) ? '1' : '',
		'returned' => hb_st_date( $get( 'returned' ) ),
		'memo'     => sanitize_textarea_field( $get( 'memo' ) ),
	);
	if ( ! $new['start'] ) {
		$new['start'] = $old['start'] ? $old['start'] : wp_date( 'Y-m-d' );
	}
	if ( ! $new['end'] || $new['end'] < $new['start'] ) {
		$new['end'] = hb_st_end_from( $new['start'] );
	}
	foreach ( $new as $k => $v ) {
		update_post_meta( $id, '_hb_st_' . $k, wp_slash( $v ) );
	}
	if ( ! $old['no'] ) {
		$no = (int) get_option( 'hb_st_last_no', 0 ) + 1;
		update_option( 'hb_st_last_no', $no, false );
		update_post_meta( $id, '_hb_st_no', sprintf( '%03d', $no ) );
		hb_st_log( $id, '預かり開始（' . hb_st_kind( $new ) . '、' . hb_st_jdate( $new['end'] ) . 'まで）' );
	} elseif ( $new['returned'] && ! $old['returned'] ) {
		hb_st_log( $id, '返却' );
	}
	hb_st_index( $id );
} );

/* ------------------------------------------------------------ 一覧 */

/** 表示中のしぼり込み（何もなければ「預かり中」） */
function hb_st_view() {
	$v = isset( $_GET['hb_st'] ) ? sanitize_key( $_GET['hb_st'] ) : '';
	return in_array( $v, array( 'soon', 'unpaid', 'back', 'all' ), true ) ? $v : ( empty( $_GET['s'] ) ? 'now' : 'all' );
}

function hb_st_meta_query( $view ) {
	$here = array( 'relation' => 'OR', array( 'key' => '_hb_st_returned', 'value' => '' ), array( 'key' => '_hb_st_returned', 'compare' => 'NOT EXISTS' ) );
	switch ( $view ) {
		case 'now':
			return array( $here );
		case 'soon':
			return array( $here, array( 'key' => '_hb_st_end', 'value' => wp_date( 'Y-m-d', time() + HB_ST_SOON * DAY_IN_SECONDS ), 'compare' => '<=' ) );
		case 'unpaid':
			return array( $here, array( 'relation' => 'OR', array( 'key' => '_hb_st_paid', 'value' => '' ), array( 'key' => '_hb_st_paid', 'compare' => 'NOT EXISTS' ) ) );
		case 'back':
			return array( array( 'key' => '_hb_st_returned', 'value' => '', 'compare' => '!=' ) );
	}
	return array();
}

function hb_st_query( $view, $limit = 1 ) {
	return new WP_Query( array(
		'post_type'      => 'hb_storage',
		'post_status'    => 'private',
		'posts_per_page' => $limit,
		'meta_key'       => '_hb_st_end',
		'orderby'        => 'meta_value',
		'order'          => 'ASC',
		'meta_query'     => hb_st_meta_query( $view ),
	) );
}

function hb_st_is_list( $q ) {
	global $pagenow;
	return is_admin() && 'edit.php' === $pagenow && $q->is_main_query() && 'hb_storage' === $q->get( 'post_type' );
}

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! hb_st_is_list( $q ) || 'trash' === $q->get( 'post_status' ) ) {
		return;
	}
	$q->set( 'meta_query', hb_st_meta_query( hb_st_view() ) );
	if ( ! $q->get( 'orderby' ) || 'menu_order title' === $q->get( 'orderby' ) ) {
		$q->set( 'meta_key', '_hb_st_end' );
		$q->set( 'orderby', 'meta_value' );
		$q->set( 'order', 'back' === hb_st_view() ? 'DESC' : 'ASC' );
	}
} );

add_filter( 'views_edit-hb_storage', function ( $views ) {
	$trash = isset( $views['trash'] ) ? $views['trash'] : '';
	$base  = admin_url( 'edit.php?post_type=hb_storage' );
	$cur   = isset( $_GET['post_status'] ) && 'trash' === $_GET['post_status'] ? 'trash' : hb_st_view();
	$out   = array();
	foreach ( array( 'now' => '預かり中', 'soon' => '期限が1か月以内・期限切れ', 'unpaid' => '未払い', 'back' => '返却済み', 'all' => 'すべて' ) as $k => $label ) {
		$url       = 'now' === $k ? $base : add_query_arg( 'hb_st', $k, $base );
		$out[ $k ] = '<a href="' . esc_url( $url ) . '"' . ( $cur === $k ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . ' <span class="count">(' . (int) hb_st_query( $k )->found_posts . ')</span></a>';
	}
	if ( $trash ) {
		$out['trash'] = $trash;
	}
	return $out;
} );

add_filter( 'manage_hb_storage_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'hb_who' => 'お名前', 'hb_kind' => '預かったもの', 'hb_term' => '期間', 'hb_pay' => 'お支払い', 'hb_place' => '置き場所', 'hb_tel' => '連絡先' );
} );
add_filter( 'list_table_primary_column', function ( $c, $screen ) {
	return 'edit-hb_storage' === $screen ? 'hb_who' : $c;
}, 10, 2 );
add_filter( 'disable_months_dropdown', function ( $off, $type ) {
	return 'hb_storage' === $type ? true : $off;
}, 10, 2 );
add_filter( 'bulk_actions-edit-hb_storage', function ( $a ) {
	unset( $a['edit'] );
	return $a;
} );

add_action( 'manage_hb_storage_posts_custom_column', function ( $col, $id ) {
	$d = hb_st_get( $id );
	switch ( $col ) {
		case 'hb_who':
			echo '<strong><a class="row-title" href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_post( $id )->post_title ? get_post( $id )->post_title : '（お名前未入力）' ) . '</a></strong> <small>No.' . esc_html( $d['no'] ) . '</small><br>' . hb_st_badge( $d ); // phpcs:ignore
			break;
		case 'hb_kind':
			echo esc_html( hb_st_kind( $d ) ) . ( $d['items'] ? '<br><small>' . esc_html( wp_html_excerpt( $d['items'], 60, '…' ) ) . '</small>' : '' );
			break;
		case 'hb_term':
			echo esc_html( hb_st_jdate( $d['start'] ) ) . '<br>〜 <strong>' . esc_html( hb_st_jdate( $d['end'] ) ) . '</strong>';
			break;
		case 'hb_pay':
			echo esc_html( number_format( hb_st_fee( $d ) ) ) . '円<br>' . ( $d['paid'] ? '済み' : '<span class="hb-st-b is-over">未払い</span>' );
			break;
		case 'hb_place':
			echo esc_html( $d['place'] ? $d['place'] : '—' );
			break;
		case 'hb_tel':
			if ( $d['tel'] ) {
				echo '<a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $d['tel'] ) ) . '">' . esc_html( $d['tel'] ) . '</a><br>';
			}
			if ( $d['mail'] ) {
				echo '<a href="' . esc_url( 'mailto:' . $d['mail'] ) . '">' . esc_html( $d['mail'] ) . '</a>';
			}
	}
}, 10, 2 );

function hb_st_action_url( $do, $id ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=hb_storage&do=' . $do . '&id=' . $id ), 'hb_st_' . $do . '_' . $id );
}

add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( 'hb_storage' !== $post->post_type || 'trash' === $post->post_status ) {
		return $actions;
	}
	$out = array( 'edit' => '<a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">開く</a>' );
	if ( ! get_post_meta( $post->ID, '_hb_st_returned', true ) ) {
		$out['hb_renew'] = '<a href="' . esc_url( hb_st_action_url( 'renew', $post->ID ) ) . '">1年更新する</a>';
		$out['hb_back']  = '<a href="' . esc_url( hb_st_action_url( 'back', $post->ID ) ) . '">返却した</a>';
	} else {
		$out['hb_undo'] = '<a href="' . esc_url( hb_st_action_url( 'undo', $post->ID ) ) . '">預かり中に戻す</a>';
	}
	if ( isset( $actions['trash'] ) ) {
		$out['trash'] = $actions['trash'];
	}
	return $out;
}, 10, 2 );

add_action( 'admin_post_hb_storage', function () {
	$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
	$do = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
	check_admin_referer( 'hb_st_' . $do . '_' . $id );
	if ( ! current_user_can( HB_ST_CAP ) || 'hb_storage' !== get_post_type( $id ) ) {
		wp_die( 'この操作はできません。', '', array( 'response' => 403 ) );
	}
	$d = hb_st_get( $id );
	if ( 'renew' === $do && $d['end'] && ! $d['returned'] ) {
		$next = gmdate( 'Y-m-d', strtotime( $d['end'] . ' 00:00:00 UTC' ) + DAY_IN_SECONDS );
		$end  = hb_st_end_from( $next );
		update_post_meta( $id, '_hb_st_end', $end );
		update_post_meta( $id, '_hb_st_paid', '' );
		hb_st_log( $id, '1年更新（' . hb_st_jdate( $end ) . 'まで）' . ( $d['paid'] ? '' : '※前の1年分が未払いのまま更新' ) );
	} elseif ( 'back' === $do && ! $d['returned'] ) {
		update_post_meta( $id, '_hb_st_returned', wp_date( 'Y-m-d' ) );
		hb_st_log( $id, '返却' );
	} elseif ( 'undo' === $do ) {
		update_post_meta( $id, '_hb_st_returned', '' );
		hb_st_log( $id, '返却を取り消し' );
	} else {
		$do = '';
	}
	wp_safe_redirect( add_query_arg( array( 'hb_done' => $do, 'hb_id' => $id ), admin_url( 'edit.php?post_type=hb_storage' ) ) );
	exit;
} );

add_filter( 'removable_query_args', function ( $a ) {
	return array_merge( $a, array( 'hb_done', 'hb_id' ) );
} );

add_action( 'admin_notices', function () {
	$s = get_current_screen();
	if ( ! $s || 'edit-hb_storage' !== $s->id || empty( $_GET['hb_done'] ) || empty( $_GET['hb_id'] ) || 'hb_storage' !== get_post_type( (int) $_GET['hb_id'] ) ) {
		return;
	}
	$id   = (int) $_GET['hb_id'];
	$d    = hb_st_get( $id );
	$who  = get_post( $id )->post_title . ' 様（No.' . $d['no'] . '）';
	$text = array(
		'renew' => $who . 'を ' . hb_st_jdate( $d['end'] ) . ' まで1年更新しました。お支払いは「未払い」に戻しています。',
		'back'  => $who . 'を返却済みにしました。まちがえたときは「返却済み」の一覧から戻せます。',
		'undo'  => $who . 'を預かり中に戻しました。',
	);
	$k    = sanitize_key( $_GET['hb_done'] );
	if ( isset( $text[ $k ] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $text[ $k ] ) . '</p></div>';
	}
} );

add_filter( 'post_updated_messages', function ( $m ) {
	$m['hb_storage'] = array_fill( 0, 11, '保存しました。' );
	return $m;
} );

/* ------------------------------------------------------------ ダッシュボードと見た目 */

add_action( 'wp_dashboard_setup', function () {
	if ( ! current_user_can( HB_ST_CAP ) ) {
		return;
	}
	wp_add_dashboard_widget( 'hb_st_dash', '器材預かり：期限が近い方', function () {
		$q = hb_st_query( 'soon', 10 );
		if ( ! $q->posts ) {
			echo '<p>1か月以内に期限が来る方はいません。</p>';
		}
		foreach ( $q->posts as $p ) {
			$d = hb_st_get( $p->ID );
			echo '<p><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '"><strong>' . esc_html( $p->post_title ) . '</strong> 様</a>　' . esc_html( hb_st_kind( $d ) ) . '　' . hb_st_badge( $d ) . '</p>'; // phpcs:ignore
		}
		echo '<p><a href="' . esc_url( admin_url( 'edit.php?post_type=hb_storage' ) ) . '">器材預かり帳をひらく</a>（いま ' . (int) hb_st_query( 'now' )->found_posts . ' 件お預かり中）</p>';
	}, null, null, 'normal', 'high' );
} );

add_action( 'admin_head', function () {
	$s = get_current_screen();
	if ( ! $s || ( ! in_array( $s->post_type, array( 'hb_storage', 'hb_st_agree' ), true ) && 'dashboard' !== $s->id ) ) {
		return;
	}
	?>
<style>
.hb-st-b{display:inline-block;padding:1px 8px;border-radius:10px;background:#E3ECEC;color:#0D3540;font-size:12px;line-height:1.7}
.hb-st-b.is-soon{background:#FCE9B8;color:#5C4300}.hb-st-b.is-over{background:#F9D9CE;color:#8A2A0B}.hb-st-b.is-back{background:#eee;color:#555}
.hb-st label{font-weight:600}.hb-st input:not([type=checkbox]),.hb-st textarea{display:block;width:100%;margin-top:4px;font-weight:400}
.hb-st__row{display:grid;grid-template-columns:1fr 1fr;gap:0 16px}@media(max-width:600px){.hb-st__row{grid-template-columns:1fr}}
.hb-st__find{padding:12px;margin:0 0 14px;background:#f6f7f7;border:1px solid #dcdcde;border-radius:6px}.hb-st__hits{margin-top:8px}.hb-st__hits .button{display:block;width:100%;margin-top:6px;text-align:left;white-space:normal;height:auto}
.hb-st__fee{font-size:15px;padding:8px 12px;background:#E3ECEC;border-radius:6px}.hb-st__log{color:#555;border-top:1px solid #ddd;padding-top:10px}
.hb-st-no strong{font-size:20px}.post-type-hb_storage .row-actions{position:static}
</style>
	<?php
} );
