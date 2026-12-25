<?php
/**
 * オーバーホールの「見積・納期のお問い合わせ」フォーム（2026-12-25）。
 * - ショートコード [hb_overhaul_form]（器材・グッズのページで使う）
 * - しくみは予約フォーム（inc/reserve-form.php）と同じ。内容は管理画面「予約フォームの受付」に
 *   題名「【オーバーホール】…」で保存し、info@ とお客様にメールを送る
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function hb_ohf_field( $k ) {
	return mb_substr( hb_rf_field( $k ), 0, 200 );
}

function hb_ohf_handle() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/shop/' );
	$back = remove_query_arg( array( 'hb_oh_sent', 'hb_oh_err' ), strtok( $back, '#' ) );
	$go   = function ( $k, $v ) use ( $back ) {
		wp_safe_redirect( add_query_arg( $k, $v, $back ) . '#overhaul-form' );
		exit;
	};

	// 自動送信よけ（予約フォームと同じ）
	if ( '' !== hb_rf_field( 'hb_website' ) ) {
		$go( 'hb_oh_sent', '1' );
	}
	if ( ! (int) hb_rf_field( 'hb_t' ) ) {
		$go( 'hb_oh_err', 'time' );
	}
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'hb_ohf_' . md5( $ip );
	if ( get_transient( $key ) ) {
		$go( 'hb_oh_err', 'wait' );
	}

	$d = array(
		'name'  => hb_ohf_field( 'hb_name' ),
		'email' => sanitize_email( hb_rf_field( 'hb_email' ) ),
		'tel'   => hb_ohf_field( 'hb_tel' ),
		'maker' => hb_ohf_field( 'hb_maker' ),
		'item'  => hb_ohf_field( 'hb_item' ),
		'last'  => hb_ohf_field( 'hb_last' ),
		'dives' => hb_ohf_field( 'hb_dives' ),
		'msg'   => isset( $_POST['hb_message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['hb_message'] ) ), 0, 2000 ) : '',
	);
	if ( '' === $d['name'] || ! is_email( $d['email'] ) || '' === $d['maker'] || '' === $d['item'] ) {
		$go( 'hb_oh_err', 'input' );
	}
	set_transient( $key, 1, 30 );

	$or    = function ( $v ) {
		return '' === $v ? '（記入なし）' : $v;
	};
	$gear  = "メーカー：{$d['maker']}\n品名：{$d['item']}\n前回のオーバーホール：{$or( $d['last'] )}\nそのあと潜った本数：{$or( $d['dives'] )}\n\nほかの器材・ご質問など：\n{$or( $d['msg'] )}\n";
	$body  = "お名前：{$d['name']}\nメール：{$d['email']}\n電話：{$or( $d['tel'] )}\n" . $gear;
	$title = "【オーバーホール】{$d['maker']} {$d['item']} {$d['name']}様";

	$id = wp_insert_post( wp_slash( array(
		'post_type'    => 'hb_inquiry',
		'post_status'  => 'private',
		'post_title'   => $title,
		'post_content' => $body,
	) ) );

	$from     = 'From: 宮城ダイビングサービス ハイブリッジ <' . HB_RF_TO . '>';
	$to_shop  = wp_mail(
		HB_RF_TO,
		$title,
		"ホームページから、オーバーホールの見積・納期のお問い合わせが届きました。\nこのメールに返信すると、お客様あてに届きます。\n\n" . $body . "\n――\n管理画面「予約フォームの受付」にも保存しています。\n",
		array( $from, 'Reply-To: ' . $d['email'] )
	);
	$to_guest = wp_mail(
		$d['email'],
		'【ハイブリッジ】オーバーホールのお問い合わせを受け付けました',
		"{$d['name']} 様\n\n宮城ダイビングサービス ハイブリッジです。\nお問い合わせありがとうございます。下記の内容で受け付けました。\n\n――――――――――――\n{$gear}――――――――――――\n\n※まだお申し込みではありません。\nお見積もりと納期を確認して、メールまたはお電話でご連絡します。\n器材は、ご連絡のあとにお持ちください。\n\nお急ぎの方はお電話・LINEでどうぞ。\nTEL：050-1720-7001\nLINE：https://page.line.me/umv5922r\n\n――――――――――――\n宮城ダイビングサービス ハイブリッジ\nTEL 050-1720-7001 ／ info@high-bridge1.com\nhttps://high-bridge1.com/\n",
		array( $from, 'Reply-To: ' . HB_RF_TO )
	);
	if ( $id ) {
		update_post_meta( $id, '_hb_mail_shop', $to_shop ? 'ok' : 'ng' );
		update_post_meta( $id, '_hb_mail_guest', $to_guest ? 'ok' : 'ng' );
	}
	if ( ! $id && ! $to_shop ) { // 保存もメールもできなかったときは「送信しました」と出さない
		$go( 'hb_oh_err', 'time' );
	}
	$go( 'hb_oh_sent', '1' );
}
add_action( 'admin_post_nopriv_hb_overhaul', 'hb_ohf_handle' );
add_action( 'admin_post_hb_overhaul', 'hb_ohf_handle' );

add_shortcode( 'hb_overhaul_form', function () {
	$msg = '';
	if ( isset( $_GET['hb_oh_sent'] ) ) {
		$msg = '<p class="hb-rf__done" role="status"><strong>送信しました。ありがとうございます。</strong><br>受付のメールをお送りしました（届かないときは迷惑メールのフォルダもご確認ください）。お見積もりと納期を確認して、メールかお電話でご連絡します。</p>';
	} elseif ( isset( $_GET['hb_oh_err'] ) ) {
		$why = array(
			'input' => '入力されていない項目があります。お名前・メール・メーカー・品名をご確認ください。',
			'time'  => '送信できませんでした。お手数ですが、もう一度お試しください。',
			'wait'  => '続けて送信されました。少し時間をおいて、もう一度お試しください。',
		);
		$e   = sanitize_key( $_GET['hb_oh_err'] );
		$msg = '<p class="hb-rf__err" role="alert">' . esc_html( isset( $why[ $e ] ) ? $why[ $e ] : $why['time'] ) . '</p>';
	}
	ob_start();
	?>
<div id="overhaul-form"><?php echo $msg; // phpcs:ignore ?>
<form class="hb-rf" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="hb_overhaul">
	<input type="hidden" name="hb_t" value="" class="hb-ohf__t">
	<p class="hb-rf__hp" aria-hidden="true"><label>空けておいてください<input type="text" name="hb_website" tabindex="-1" autocomplete="off"></label></p>
	<div class="hb-rf__row">
		<p><label>メーカー<span class="hb-rf__req">必須</span><input type="text" name="hb_maker" required maxlength="100" placeholder="例：アクアラング"></label></p>
		<p><label>品名<span class="hb-rf__req">必須</span><input type="text" name="hb_item" required maxlength="100" placeholder="例：レギュレーター（型番も）"></label></p>
	</div>
	<div class="hb-rf__row">
		<p><label>前回のオーバーホール<input type="text" name="hb_last" maxlength="100" placeholder="例：2025年6月／まだしていない"></label></p>
		<p><label>そのあと潜った本数<input type="text" name="hb_dives" maxlength="100" placeholder="例：40本くらい"></label></p>
	</div>
	<p><label>お名前<span class="hb-rf__req">必須</span><input type="text" name="hb_name" required maxlength="100" autocomplete="name" placeholder="例：女川 太郎"></label></p>
	<p><label>メールアドレス<span class="hb-rf__req">必須</span><input type="email" name="hb_email" required autocomplete="email" inputmode="email" placeholder="例：taro@example.com"></label></p>
	<p><label>電話番号<input type="tel" name="hb_tel" maxlength="40" autocomplete="tel" inputmode="tel" placeholder="例：090-1234-5678"></label></p>
	<p><label>ほかの器材・ご質問など<textarea name="hb_message" rows="3" maxlength="2000"></textarea></label></p>
	<p class="hb-note">わからない所は空けたままで大丈夫です。いただいた内容は、お見積もりと納期のご連絡にだけ使います。</p>
	<p><button type="submit" class="hb-rf__submit">見積・納期を問い合わせる</button></p>
</form></div>
<script>document.querySelectorAll('.hb-ohf__t').forEach(function(i){i.value=Math.floor(Date.now()/1000);});</script>
	<?php
	return ob_get_clean();
} );
