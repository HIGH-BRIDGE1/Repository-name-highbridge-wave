<?php
/**
 * 器材預かりの決まり・オンライン同意書・顧客名簿の取り込み（2026-12-25）。inc/storage.php の続き。
 *
 * - [hb_storage_terms] 決まりの一覧。料金表と同意書のページで同じ文を出す（直すのは hb_st_terms() だけ）。
 *   文を変えたら HB_ST_TERMS_VER も変える。前に届いた同意書には、その時の文がそのまま残る。
 * - [hb_storage_form]  お客様がスマホで読んで、指で署名して送る同意書。
 *   管理画面「届いた同意書」（hb_st_agree）に非公開で残り、預かり帳と結びつく。
 * - 「名簿の取り込み」：Google スプレッドシートの名簿を貼り付ける。
 *   氏名・ふりがな・電話・メールだけをブラウザの中で抜き出して送る（病歴や住所はサーバーに送らない）。
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const HB_ST_TERMS_VER = '2026-12-25';
const HB_ST_PAGE      = 'storage-agreement';

function hb_st_terms() {
	return array(
		'期間と料金'             => array(
			'お預かりの期間は1年間です。受付は2027年2月1日からです。',
			'料金（税込）は、器材一式（スーツ込み）が' . number_format( HB_ST_SET ) . '円、スーツのみが1着' . number_format( HB_ST_SUIT ) . '円です。',
			'オーバーホールや修理は、お預かりの料金に含まれません。別料金です。',
			'途中でおやめになる場合も、返金はいたしません。',
		),
		'お預かりするとき'       => array(
			'新店舗（宮城県牡鹿郡女川町女川2丁目10-2）で保管します。',
			'傷や状態をお客様と一緒に確認し、写真を撮ります。',
			'カメラなどの貴重品はお預かりできません。',
		),
		'器材を使う日'           => array(
			'前日までにご連絡をいただければ、器材を出しておきます。',
		),
		'破損・紛失したとき'     => array(
			'当店に過失がある破損・紛失は、当店が補償します。補償は、同じ程度の中古品の値段までです。',
			'天災などによるもの、ゴムの劣化などの自然な傷み、電池の液もれは、補償の対象外です。',
		),
		'期限が近づいたら'       => array(
			'期限の1か月前に、当店からご連絡します。',
			'期限から3か月たっても受け取りがない場合は、着払いでお送りします。',
		),
	);
}

function hb_st_terms_text() {
	$t = '';
	foreach ( hb_st_terms() as $h => $list ) {
		$t .= '■ ' . $h . "\n";
		foreach ( $list as $l ) {
			$t .= '・' . $l . "\n";
		}
		$t .= "\n";
	}
	return trim( $t );
}

add_shortcode( 'hb_storage_terms', function () {
	$o = '<div class="hb-stterms">';
	foreach ( hb_st_terms() as $h => $list ) {
		$o .= '<h3>' . esc_html( $h ) . '</h3><ul>';
		foreach ( $list as $l ) {
			$o .= '<li>' . esc_html( $l ) . '</li>';
		}
		$o .= '</ul>';
	}
	return $o . '</div>';
} );

/* ------------------------------------------------------------ 届いた同意書 */

add_action( 'init', function () {
	$caps = array_fill_keys( array(
		'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts',
		'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts',
	), HB_ST_CAP );
	register_post_type( 'hb_st_agree', array(
		'label'               => '届いた同意書',
		'labels'              => array( 'name' => '届いた同意書', 'singular_name' => '同意書', 'all_items' => '届いた同意書', 'edit_item' => '同意書の内容', 'search_items' => 'お名前・電話でさがす', 'not_found' => 'まだ届いていません。' ),
		'public'              => false,
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
		'show_in_rest'        => false,
		'show_in_nav_menus'   => false,
		'query_var'           => false,
		'rewrite'             => false,
		'show_ui'             => true,
		'show_in_menu'        => 'edit.php?post_type=hb_storage',
		'supports'            => array( '' ),
		'capabilities'        => $caps + array( 'create_posts' => 'do_not_allow' ),
		'map_meta_cap'        => false,
	) );
} );

add_filter( 'wp_insert_post_data', function ( $data ) {
	if ( 'hb_st_agree' === $data['post_type'] && ! in_array( $data['post_status'], array( 'trash', 'auto-draft' ), true ) ) {
		$data['post_status'] = 'private';
	}
	return $data;
} );

function hb_st_agree_get( $id ) {
	$d = array();
	foreach ( array( 'name', 'tel', 'mail', 'set', 'suit', 'items', 'at', 'ver', 'terms', 'sign', 'storage', 'mail_shop', 'mail_guest' ) as $k ) {
		$d[ $k ] = (string) get_post_meta( $id, '_hb_ag_' . $k, true );
	}
	return $d;
}

/** 指の署名（PNG の data URI）だけを通す */
function hb_st_sign_ok( $s ) {
	if ( strlen( $s ) > 200000 || ! preg_match( '#^data:image/png;base64,([A-Za-z0-9+/]+=*)$#', $s, $m ) ) {
		return false;
	}
	$b = base64_decode( $m[1], true );
	return $b && "\x89PNG\r\n\x1a\n" === substr( $b, 0, 8 );
}

function hb_st_norm_name( $s ) {
	return preg_replace( '/\s+/u', '', mb_strtolower( mb_convert_kana( $s, 'asHcV' ) ) );
}

/** 預かり帳と同意書を結びつける */
function hb_st_link_agree( $storage, $agree ) {
	update_post_meta( $storage, '_hb_st_agree', (string) $agree );
	update_post_meta( $agree, '_hb_ag_storage', (string) $storage );
	$a = hb_st_agree_get( $agree );
	hb_st_log( $storage, '同意書（' . $a['at'] . '）と結びつけ' );
}

/** 預かり中で同意書がまだの、名前も電話も同じ方が1人だけなら、その預かりのID */
function hb_st_match_storage( $name, $tel ) {
	$hit = array();
	foreach ( hb_st_query( 'now', -1 )->posts as $p ) {
		$d = hb_st_get( $p->ID );
		if ( ! get_post_meta( $p->ID, '_hb_st_agree', true ) && hb_st_norm_name( $p->post_title ) === hb_st_norm_name( $name )
			&& preg_replace( '/\D/', '', $d['tel'] ) === preg_replace( '/\D/', '', $tel ) ) {
			$hit[] = $p->ID;
		}
	}
	return 1 === count( $hit ) ? $hit[0] : 0;
}

function hb_st_agree_handle() {
	$back = home_url( '/' . HB_ST_PAGE . '/' );
	$go   = function ( $k, $v ) use ( $back ) {
		wp_safe_redirect( add_query_arg( $k, $v, $back ) . '#form' );
		exit;
	};
	$in = function ( $k ) {
		return isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
	};
	if ( '' !== $in( 'hb_website' ) ) {
		$go( 'hb_sent', '1' );
	}
	if ( ! (int) $in( 'hb_t' ) ) {
		$go( 'hb_err', 'time' );
	}
	$key = 'hb_ag_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
	if ( get_transient( $key ) ) {
		$go( 'hb_err', 'wait' );
	}
	$d = array(
		'name'  => mb_substr( $in( 'hb_name' ), 0, 80 ),
		'tel'   => mb_substr( $in( 'hb_tel' ), 0, 40 ),
		'mail'  => sanitize_email( $in( 'hb_email' ) ),
		'set'   => (string) min( 20, max( 0, (int) $in( 'hb_set' ) ) ),
		'suit'  => (string) min( 20, max( 0, (int) $in( 'hb_suit' ) ) ),
		'items' => isset( $_POST['hb_items'] ) && is_string( $_POST['hb_items'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['hb_items'] ) ), 0, 2000 ) : '',
		'sign'  => isset( $_POST['hb_sign'] ) && is_string( $_POST['hb_sign'] ) ? wp_unslash( $_POST['hb_sign'] ) : '',
	);
	if ( $in( 'hb_ver' ) !== HB_ST_TERMS_VER ) {
		$go( 'hb_err', 'ver' );
	}
	if ( '' === $d['name'] || '' === $d['tel'] || ! is_email( $d['mail'] ) || ! ( (int) $d['set'] + (int) $d['suit'] )
		|| '1' !== $in( 'hb_agree' ) || ! hb_st_sign_ok( $d['sign'] ) ) {
		$go( 'hb_err', 'input' );
	}
	set_transient( $key, 1, 30 );

	$d['at']    = wp_date( 'Y/m/d H:i' );
	$d['ver']   = HB_ST_TERMS_VER;
	$d['terms'] = hb_st_terms_text();
	$id         = wp_insert_post( wp_slash( array(
		'post_type'    => 'hb_st_agree',
		'post_status'  => 'private',
		'post_title'   => $d['name'],
		'post_content' => $d['tel'] . "\n" . preg_replace( '/\D/', '', $d['tel'] ) . "\n" . $d['mail'],
	) ) );
	if ( ! $id || is_wp_error( $id ) ) {
		$go( 'hb_err', 'time' );
	}
	foreach ( $d as $k => $v ) {
		update_post_meta( $id, '_hb_ag_' . $k, wp_slash( $v ) );
	}
	$st = hb_st_match_storage( $d['name'], $d['tel'] );
	if ( $st ) {
		hb_st_link_agree( $st, $id );
	}

	$body  = "お名前：{$d['name']}\n電話：{$d['tel']}\nメール：{$d['mail']}\nお預かり：" . hb_st_kind( $d ) . "\n料金（税込・1年分）：" . number_format( hb_st_fee( $d ) ) . "円\n同意した日時：{$d['at']}\n" . ( $d['items'] ? "\n器材の内容：\n{$d['items']}\n" : '' );
	$from  = 'From: 宮城ダイビングサービス ハイブリッジ <' . HB_RF_TO . '>';
	$shop  = wp_mail( HB_RF_TO, "【器材預かり】同意書が届きました：{$d['name']}様", "ホームページから、器材お預かりの同意書が届きました。\n\n" . $body . "\n――\n署名は、管理画面「器材預かり帳」→「届いた同意書」で見られます。\n" . admin_url( 'edit.php?post_type=hb_st_agree' ) . "\n", array( $from, 'Reply-To: ' . $d['name'] . ' <' . $d['mail'] . '>' ) );
	$guest = wp_mail( $d['mail'], '【ハイブリッジ】器材お預かりの同意書を受け付けました', "{$d['name']} 様\n\n宮城ダイビングサービス ハイブリッジです。\n器材お預かりの同意書を受け付けました。控えとして、内容をお送りします。\n\n――――――――――――\n" . $body . "――――――――――――\n\n【同意いただいた決まり】\n\n" . $d['terms'] . "\n\n――――――――――――\n宮城ダイビングサービス ハイブリッジ\nTEL 050-1720-7001 ／ info@high-bridge1.com\nLINE：https://page.line.me/umv5922r\nhttps://high-bridge1.com/\n", array( $from, 'Reply-To: ' . HB_RF_TO ) );
	update_post_meta( $id, '_hb_ag_mail_shop', $shop ? 'ok' : 'ng' );
	update_post_meta( $id, '_hb_ag_mail_guest', $guest ? 'ok' : 'ng' );
	$go( 'hb_sent', '1' );
}
add_action( 'admin_post_nopriv_hb_st_agree', 'hb_st_agree_handle' );
add_action( 'admin_post_hb_st_agree', 'hb_st_agree_handle' );

add_shortcode( 'hb_storage_form', function () {
	$msg = '';
	if ( isset( $_GET['hb_sent'] ) ) {
		return '<p class="hb-rf__done" role="status"><strong>同意書を送信しました。ありがとうございます。</strong><br>控えのメールをお送りしました（届かないときは、迷惑メールのフォルダもご確認ください）。</p>';
	}
	if ( isset( $_GET['hb_err'] ) ) {
		$why = array(
			'input' => '入力されていない項目があります。お名前・電話・メール・お預けになるもの・同意のチェック・署名をご確認ください。',
			'wait'  => '続けて送信されました。少し時間をおいて、もう一度お試しください。',
			'ver'   => '決まりの文が新しくなりました。もう一度お読みになってから、送信してください。',
			'time'  => '送信できませんでした。お手数ですが、もう一度お試しください。',
		);
		$e   = sanitize_key( wp_unslash( $_GET['hb_err'] ) );
		$msg = '<p class="hb-rf__err" role="alert">' . esc_html( isset( $why[ $e ] ) ? $why[ $e ] : $why['time'] ) . '</p>';
	}
	$num = function ( $name ) {
		$o = '<select name="' . $name . '">';
		for ( $i = 0; $i <= 5; $i++ ) {
			$o .= '<option value="' . $i . '">' . ( $i ? $i : 'なし' ) . '</option>';
		}
		return $o . '</select>';
	};
	ob_start();
	?>
<?php echo $msg; // phpcs:ignore ?>
<form class="hb-rf hb-ag" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="hb_st_agree"><input type="hidden" name="hb_t" value=""><input type="hidden" name="hb_ver" value="<?php echo esc_attr( HB_ST_TERMS_VER ); ?>"><input type="hidden" name="hb_sign" value="">
	<p class="hb-rf__hp" aria-hidden="true"><label>空けておいてください<input type="text" name="hb_website" tabindex="-1" autocomplete="off"></label></p>
	<p><label>お名前<span class="hb-rf__req">必須</span><input type="text" name="hb_name" required maxlength="80" autocomplete="name" placeholder="例：女川 太郎"></label></p>
	<p><label>電話番号<span class="hb-rf__req">必須</span><input type="tel" name="hb_tel" required maxlength="40" autocomplete="tel" inputmode="tel" placeholder="例：090-1234-5678"></label></p>
	<p><label>メールアドレス<span class="hb-rf__req">必須</span><input type="email" name="hb_email" required autocomplete="email" inputmode="email" placeholder="例：taro@example.com"></label></p>
	<fieldset><legend>お預けになるもの<span class="hb-rf__req">必須</span></legend>
		<div class="hb-rf__row"><p><label>器材一式（スーツ込み）<?php echo $num( 'hb_set' ); // phpcs:ignore ?></label></p><p><label>スーツのみ（着数）<?php echo $num( 'hb_suit' ); // phpcs:ignore ?></label></p></div>
		<p class="hb-ag__fee" aria-live="polite">1年分の料金（税込）：<strong>0円</strong></p>
	</fieldset>
	<p><label>器材の内容（わかる範囲で）<textarea name="hb_items" rows="3" maxlength="2000" placeholder="例：BC、レギュレーター、フィン、ドライスーツ"></textarea></label></p>
	<p><label class="hb-ag__ok"><input type="checkbox" name="hb_agree" value="1" required> 上の「お預かりの決まり」を読み、同意します<span class="hb-rf__req">必須</span></label></p>
	<div class="hb-ag__sign"><p><strong>署名</strong><span class="hb-rf__req">必須</span>　指またはマウスでお名前を書いてください</p><canvas width="640" height="240" aria-label="署名欄"></canvas><p><button type="button" class="hb-ag__clear">書き直す</button></p></div>
	<p class="hb-ag__need hb-rf__err" role="alert" hidden></p>
	<p class="hb-note">いただいた内容は、器材のお預かりとそのご連絡にだけ使います。</p>
	<p><button type="submit" class="hb-rf__submit">同意して送信する</button></p>
</form>
<script>(function(){var f=document.querySelector('.hb-ag');if(!f)return;f.hb_t.value=Math.floor(Date.now()/1000);
var fee=f.querySelector('.hb-ag__fee strong');function calc(){fee.textContent=(f.hb_set.value*<?php echo (int) HB_ST_SET; ?>+f.hb_suit.value*<?php echo (int) HB_ST_SUIT; ?>).toLocaleString('ja-JP')+'円';}f.hb_set.onchange=f.hb_suit.onchange=calc;calc();
var c=f.querySelector('canvas'),x=c.getContext('2d'),on=false,len=0,last;x.lineWidth=4;x.lineCap=x.lineJoin='round';x.strokeStyle='#0D3540';
function pt(e){var r=c.getBoundingClientRect();return[(e.clientX-r.left)*c.width/r.width,(e.clientY-r.top)*c.height/r.height];}
c.addEventListener('pointerdown',function(e){e.preventDefault();on=true;last=pt(e);try{c.setPointerCapture(e.pointerId);}catch(_){}});
c.addEventListener('pointermove',function(e){if(!on)return;var p=pt(e);x.beginPath();x.moveTo(last[0],last[1]);x.lineTo(p[0],p[1]);x.stroke();len+=Math.hypot(p[0]-last[0],p[1]-last[1]);last=p;});
['pointerup','pointercancel'].forEach(function(n){c.addEventListener(n,function(){on=false;});});
f.querySelector('.hb-ag__clear').onclick=function(){x.clearRect(0,0,c.width,c.height);len=0;};
f.addEventListener('submit',function(e){var n=f.querySelector('.hb-ag__need'),m='';if(+f.hb_set.value+ +f.hb_suit.value<1)m='お預けになるものを選んでください。';else if(len<60)m='署名をお願いします。';n.hidden=!m;n.textContent=m;if(m){e.preventDefault();return;}f.hb_sign.value=c.toDataURL('image/png');});})();</script>
	<?php
	return ob_get_clean();
} );

add_action( 'wp_head', function () {
	if ( ! is_page( array( HB_ST_PAGE, 'price' ) ) ) {
		return;
	}
	echo '<style>.hb-stterms h3{margin:1.4rem 0 .4rem;font-size:1.05rem}.hb-stterms ul{margin:0;padding-left:1.3em}.hb-stterms li{margin:.25rem 0}.hb-ag__ok{display:block}.hb-ag__ok input{width:1.25em;height:1.25em;vertical-align:-.2em}.hb-ag canvas{display:block;width:100%;height:auto;border:2px dashed #7fa3a8;border-radius:10px;background:#fff;touch-action:none;cursor:crosshair}.hb-ag__sign{margin-bottom:1rem}.hb-ag__sign p{margin:.4rem 0 !important}.hb-ag__clear{padding:.5rem 1.2rem;border:1px solid #1F5A66;border-radius:999px;background:#fff;color:#1F5A66;font:inherit;font-size:.9rem;cursor:pointer}</style>' . "\n";
} );

/* 一覧と中身（見るだけ） */
add_filter( 'manage_hb_st_agree_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'hb_who' => 'お名前', 'hb_kind' => '預けるもの', 'hb_at' => '同意した日時', 'hb_link' => '器材預かり帳', 'hb_mail' => '控えメール' );
} );
add_filter( 'list_table_primary_column', function ( $c, $screen ) {
	return 'edit-hb_st_agree' === $screen ? 'hb_who' : $c;
}, 10, 2 );
add_filter( 'bulk_actions-edit-hb_st_agree', function ( $a ) {
	unset( $a['edit'] );
	return $a;
} );
add_filter( 'post_row_actions', function ( $a, $post ) {
	if ( 'hb_st_agree' !== $post->post_type || 'trash' === $post->post_status ) {
		return $a;
	}
	return array_filter( array( 'edit' => '<a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">見る</a>', 'trash' => isset( $a['trash'] ) ? $a['trash'] : '' ) );
}, 10, 2 );

function hb_st_agree_link_html( $id ) {
	$s = (int) get_post_meta( $id, '_hb_ag_storage', true );
	if ( $s && 'private' === get_post_status( $s ) ) {
		return '<a href="' . esc_url( get_edit_post_link( $s ) ) . '">No.' . esc_html( get_post_meta( $s, '_hb_st_no', true ) ) . '</a>';
	}
	return '<a class="button button-primary" href="' . esc_url( admin_url( 'post-new.php?post_type=hb_storage&hb_agree=' . $id ) ) . '">預かり帳に入れる</a>';
}
add_action( 'manage_hb_st_agree_posts_custom_column', function ( $col, $id ) {
	$d = hb_st_agree_get( $id );
	switch ( $col ) {
		case 'hb_who':
			echo '<strong><a class="row-title" href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( $d['name'] ) . '</a></strong><br>' . esc_html( $d['tel'] );
			break;
		case 'hb_kind':
			echo esc_html( hb_st_kind( $d ) );
			break;
		case 'hb_at':
			echo esc_html( $d['at'] );
			break;
		case 'hb_link':
			echo hb_st_agree_link_html( $id ); // phpcs:ignore
			break;
		case 'hb_mail':
			echo 'ok' === $d['mail_guest'] ? '送信済み' : '<span class="hb-st-b is-over">送れませんでした</span>';
	}
}, 10, 2 );

add_action( 'add_meta_boxes_hb_st_agree', function () {
	remove_meta_box( 'submitdiv', 'hb_st_agree', 'side' );
	remove_meta_box( 'slugdiv', 'hb_st_agree', 'normal' );
	add_meta_box( 'hb_ag_main', '同意書の内容', function ( $post ) {
		$d = hb_st_agree_get( $post->ID );
		echo '<table class="form-table"><tbody>';
		foreach ( array( 'お名前' => $d['name'], '電話' => $d['tel'], 'メール' => $d['mail'], '預けるもの' => hb_st_kind( $d ) . '（1年分 ' . number_format( hb_st_fee( $d ) ) . '円）', '器材の内容' => $d['items'], '同意した日時' => $d['at'], '決まりの版' => $d['ver'] ) as $k => $v ) {
			echo '<tr><th>' . esc_html( $k ) . '</th><td>' . nl2br( esc_html( $v ? $v : '—' ) ) . '</td></tr>';
		}
		echo '<tr><th>署名</th><td>' . ( hb_st_sign_ok( $d['sign'] ) ? '<img alt="署名" style="max-width:100%;width:420px;border:1px solid #ccc;background:#fff" src="' . esc_attr( $d['sign'] ) . '">' : '—' ) . '</td></tr>'; // phpcs:ignore
		echo '<tr><th>器材預かり帳</th><td>' . hb_st_agree_link_html( $post->ID ) . '</td></tr></tbody></table>'; // phpcs:ignore
		echo '<h3>同意いただいた決まり（その時の文）</h3><p>' . nl2br( esc_html( $d['terms'] ) ) . '</p>';
	}, 'hb_st_agree', 'normal', 'high' );
} );

/* ------------------------------------------------------------ 預かり帳の側 */

/** 「預かり帳に入れる」から開いた新規画面に、同意書の内容を入れておく */
function hb_st_prefill() {
	$id = isset( $_GET['hb_agree'] ) ? (int) $_GET['hb_agree'] : 0;
	return $id && current_user_can( HB_ST_CAP ) && 'hb_st_agree' === get_post_type( $id ) ? array( 'id' => $id ) + hb_st_agree_get( $id ) : array();
}
add_filter( 'default_title', function ( $t, $post ) {
	$a = 'hb_storage' === $post->post_type ? hb_st_prefill() : array();
	return $a ? $a['name'] : $t;
}, 10, 2 );

function hb_st_agree_note( $post_id ) {
	$a = (int) get_post_meta( $post_id, '_hb_st_agree', true );
	if ( $a && 'private' === get_post_status( $a ) ) {
		$d = hb_st_agree_get( $a );
		return '同意書：<a href="' . esc_url( get_edit_post_link( $a ) ) . '">' . esc_html( $d['at'] ) . ' に同意</a>';
	}
	return '同意書：<span class="hb-st-b is-soon">まだです</span><br><small>お客様に送るページ：<br><code>' . esc_html( home_url( '/' . HB_ST_PAGE . '/' ) ) . '</code></small>';
}

/** 預かり帳を保存したあとに、同意書と結びつける */
add_action( 'save_post_hb_storage', function ( $id ) {
	if ( ! isset( $_POST['hb_st_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['hb_st_nonce'] ), 'hb_st_save' ) || ! current_user_can( HB_ST_CAP ) || get_post_meta( $id, '_hb_st_agree', true ) ) {
		return;
	}
	$a = isset( $_POST['hb_st_agree'] ) ? (int) $_POST['hb_st_agree'] : 0;
	if ( ! $a ) { // 先に届いていた同意書を、名前と電話で探す
		$tel = preg_replace( '/\D/', '', (string) get_post_meta( $id, '_hb_st_tel', true ) );
		foreach ( $tel ? get_posts( array( 'post_type' => 'hb_st_agree', 'post_status' => 'private', 'posts_per_page' => 50 ) ) : array() as $p ) {
			$d = hb_st_agree_get( $p->ID );
			if ( ! $d['storage'] && preg_replace( '/\D/', '', $d['tel'] ) === $tel && hb_st_norm_name( $d['name'] ) === hb_st_norm_name( get_post( $id )->post_title ) ) {
				$a = $p->ID;
				break;
			}
		}
	}
	if ( $a && 'hb_st_agree' === get_post_type( $a ) && ! get_post_meta( $a, '_hb_ag_storage', true ) ) {
		hb_st_link_agree( $id, $a );
	}
}, 20 );

/* ------------------------------------------------------------ 顧客名簿の取り込み */

function hb_st_roster() {
	$r = get_option( 'hb_st_roster', array() );
	return is_array( $r ) ? $r : array();
}

function hb_st_norm_tel( $t ) {
	$t = mb_convert_kana( $t, 'as' );
	$n = preg_replace( '/\D/', '', $t );
	if ( 0 === strpos( $n, '81' ) && strlen( $n ) >= 11 ) {
		$n = '0' . substr( $n, 2 );
	}
	return preg_match( '/^[789]0\d{8}$/', $n ) ? '0' . $n : $n; // 表計算で先頭の0が消えた携帯番号
}

function hb_st_roster_find( $word, $limit = 10 ) {
	$w   = hb_st_norm_name( $word );
	$tel = preg_replace( '/\D/', '', $w );
	$out = array();
	foreach ( hb_st_roster() as $r ) {
		if ( ( '' !== $w && ( false !== mb_strpos( hb_st_norm_name( $r['name'] ), $w ) || false !== mb_strpos( hb_st_norm_name( $r['kana'] ), $w ) || false !== strpos( strtolower( $r['mail'] ), $w ) ) )
			|| ( strlen( $tel ) >= 3 && preg_match( '/^[\d\-]+$/', $w ) && false !== strpos( hb_st_norm_tel( $r['tel'] ), $tel ) ) ) {
			$out[] = $r;
			if ( count( $out ) >= $limit ) {
				break;
			}
		}
	}
	return $out;
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=hb_storage', '名簿の取り込み', '名簿の取り込み', HB_ST_CAP, 'hb-st-roster', 'hb_st_roster_page' );
} );

add_action( 'wp_ajax_hb_st_roster', function () {
	if ( ! check_ajax_referer( 'hb_st_roster', 'nonce', false ) || ! current_user_can( HB_ST_CAP ) ) {
		wp_send_json_error( null, 403 );
	}
	if ( ! empty( $_POST['clear'] ) ) {
		delete_option( 'hb_st_roster' );
		wp_send_json_success( array( 'new' => 0, 'total' => 0 ) );
	}
	$rows = isset( $_POST['rows'] ) ? json_decode( wp_unslash( $_POST['rows'] ), true ) : null;
	if ( ! is_array( $rows ) || count( $rows ) > 5000 ) {
		wp_send_json_error( null, 400 );
	}
	$all = array();
	foreach ( hb_st_roster() as $r ) {
		$all[ hb_st_norm_name( $r['name'] ) . '|' . hb_st_norm_tel( $r['tel'] ) ] = $r;
	}
	$before = count( $all );
	foreach ( $rows as $r ) {
		if ( ! is_array( $r ) || count( array_filter( $r, 'is_string' ) ) < 4 ) {
			continue;
		}
		list( $name, $kana, $tel, $mail ) = array_map( 'sanitize_text_field', array_slice( array_values( $r ), 0, 4 ) );
		$n                                = hb_st_norm_tel( $tel );
		if ( '' === $name ) {
			continue;
		}
		$tel = $n !== preg_replace( '/\D/', '', $tel ) ? $n : $tel;
		$k   = hb_st_norm_name( $name ) . '|' . $n;
		$old = isset( $all[ $k ] ) ? $all[ $k ] : array( 'kana' => '', 'mail' => '' );
		$all[ $k ] = array( 'name' => $name, 'kana' => $kana ? $kana : $old['kana'], 'tel' => $tel, 'mail' => is_email( $mail ) ? $mail : $old['mail'] );
	}
	update_option( 'hb_st_roster', array_values( $all ), false );
	update_option( 'hb_st_roster_at', wp_date( 'Y/m/d H:i' ), false );
	wp_send_json_success( array( 'new' => count( $all ) - $before, 'total' => count( $all ) ) );
} );

function hb_st_roster_page() {
	$n = count( hb_st_roster() );
	?>
<div class="wrap" id="hb-ro" data-nonce="<?php echo esc_attr( wp_create_nonce( 'hb_st_roster' ) ); ?>">
	<h1>名簿の取り込み</h1>
	<p>いま <strong class="hb-ro__n"><?php echo (int) $n; ?></strong> 人<?php echo $n ? '（最後の取り込み：' . esc_html( get_option( 'hb_st_roster_at', '' ) ) . '）' : ''; ?>。「新しく預かる」の「お客様をさがす」に出ます。</p>
	<ol>
		<li>Google スプレッドシートの名簿で、「氏名」などの見出しの行から下を選んでコピーします（表ぜんぶでも大丈夫です）。</li>
		<li>下の枠に貼り付けて、人数を確かめます。</li>
		<li>「取り込む」を押します。同じ方は重ならず、新しい方だけ増えます。</li>
	</ol>
	<p class="description">使うのは、お名前・ふりがな・電話・メールだけです。住所や病歴などは、貼り付けても保存されません。もとの名簿は変わりません。</p>
	<textarea rows="8" class="large-text" placeholder="ここに貼り付け" autocomplete="off"></textarea>
	<p class="hb-ro__msg" role="status"></p>
	<p><button type="button" class="button button-primary button-large hb-ro__go" disabled>取り込む</button>　<button type="button" class="button hb-ro__clear"<?php disabled( ! $n ); ?>>取り込んだ名簿を空にする</button></p>
</div>
<script>(function(){var w=document.getElementById('hb-ro'),t=w.querySelector('textarea'),m=w.querySelector('.hb-ro__msg'),go=w.querySelector('.hb-ro__go'),cl=w.querySelector('.hb-ro__clear'),rows=[];
var H={name:['氏名','お名前','名前'],kana:['ふりがな','フリガナ'],tel:['電話番号','電話'],mail:['メール','メールアドレス']};
function parse(s){var d=s.indexOf('\t')>=0?'\t':',',R=[],r=[],c='',q=false;for(var i=0;i<s.length;i++){var k=s[i];if(q){if(k==='"'){if(s[i+1]==='"'){c+='"';i++;}else q=false;}else c+=k;}else if(k==='"'&&c==='')q=true;else if(k===d){r.push(c);c='';}else if(k==='\n'){r.push(c);R.push(r);r=[];c='';}else if(k!=='\r')c+=k;}r.push(c);R.push(r);return R;}
function norm(s){return s.trim().replace(/^Q\d+[a-z]*\d*[｜|]/,'').replace(/（.*$/,'');}
t.addEventListener('input',function(){rows=[];go.disabled=true;m.textContent='';if(!t.value.trim())return;var R=parse(t.value),ix=null,at=-1;
for(var i=0;i<Math.min(R.length,10);i++){var h=R[i].map(norm),x={};Object.keys(H).forEach(function(k){x[k]=h.findIndex(function(v){return H[k].indexOf(v)>=0;});});if(x.name>=0&&(x.tel>=0||x.mail>=0)){ix=x;at=i;break;}}
if(!ix){m.textContent='「氏名」「電話番号」の見出しが見つかりません。見出しの行も入れてコピーしてください。';return;}
R.slice(at+1).forEach(function(r){var g=function(k){return ix[k]>=0?(r[ix[k]]||'').trim():'';};if(g('name'))rows.push([g('name'),g('kana'),g('tel'),g('mail')]);});
m.textContent=rows.length+' 人を読み取りました。';go.disabled=!rows.length;});
function send(o,done){var d=new FormData();d.append('action','hb_st_roster');d.append('nonce',w.dataset.nonce);Object.keys(o).forEach(function(k){d.append(k,o[k]);});go.disabled=true;fetch(ajaxurl,{method:'POST',body:d,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(r){if(!r.success)throw 0;w.querySelector('.hb-ro__n').textContent=r.data.total;cl.disabled=!r.data.total;done(r.data);}).catch(function(){m.textContent='うまくいきませんでした。ページを開き直して、もう一度お試しください。';});}
go.addEventListener('click',function(){send({rows:JSON.stringify(rows)},function(d){t.value='';rows=[];m.textContent='取り込みました。新しい方 '+d.new+' 人、ぜんぶで '+d.total+' 人です。';});});
var sure=false;cl.addEventListener('click',function(){if(!sure){sure=true;cl.textContent='もう一度押すと空になります';return;}sure=false;cl.textContent='取り込んだ名簿を空にする';send({clear:1},function(){m.textContent='空にしました。もとの名簿はそのままです。';});});
})();</script>
	<?php
}
