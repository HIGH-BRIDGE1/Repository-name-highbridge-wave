"""器材・グッズのページ /shop/（2026-12-25）。預かりの決まりは /price/#storage（hb_st_terms）だけに置き、ここには書き写さない。"""
from blocks import *

TEL = "tel:05017207001"
LINE = "https://page.line.me/umv5922r"

SHEET = "/wp-content/uploads/2026/12/highbridge-student-wetsuit-order.pdf"
FISHCAT = "https://acrobat.adobe.com/id/urn:aaid:sc:AP:2b8ff17a-45da-4f7c-aec3-3a012b658054"

# 商品の写真は「お店の商品」のアイキャッチ（hb-tshirt / hb-trainer / hb-hoodie-front。ロングTシャツは写真待ち）。ここは2枚目の写真
PHOTOS = [
    ("/wp-content/uploads/2026/12/hb-tshirt-masa.webp", "チャコールのハイブリッジTシャツを着たまさ", "Tシャツの前。写真はチャコール"),
    ("/wp-content/uploads/2026/12/hb-hoodie-back.webp", "ハイブリッジパーカーの背中。女川と石巻のダイビングポイントの名前と海の生き物の絵", "パーカーの背中。竹浦と狐崎のポイントの名前と、海の生き物の絵入り"),
    ("/wp-content/uploads/2026/12/hb-hoodie-colors.webp", "お店にかかった、ベージュとチャコール系のハイブリッジパーカー", "パーカーのベージュとチャコール系"),
]


def PHOTO(src, alt, cap):
    return IMG(src, alt).replace("</figure>", f'<figcaption class="wp-element-caption">{cap}</figcaption></figure>')


# 名前, 主なもの, [(リンクの文字, URL)]
MAKERS = [
    ("BEUCHAT（ブシャ）", "ウェットスーツ、BCなど", [("GD OUTDOORのサイト", "https://www.gdoutdoor.co.jp/product/beuchatTop")]),
    ("アクアラング", "レギュレーター、BC、ダイブコンピューターなど", [("メーカーのサイト", "https://xn--ccka2bf8z5b4396c0ec.jp/")]),
    ("Bism（ビーイズム）", "ダイブコンピューター、レギュレーター、BCなど", [("メーカーのサイト", "https://www.bism.co.jp/")]),
    ("ゼロ", "ドライスーツ、ウェットスーツ", [("メーカーのサイト", "https://zero-zero.co.jp/"), ("シミュレーションで選ぶ", "https://zero-zero.co.jp/simulation")]),
    ("GULL（ガル）", "マスク、フィン、ブーツなど", [("メーカーのサイト", "https://gull.kinugawa-net.co.jp/")]),
    ("TUSA（ツサ）", "マスク、フィン、BCなど", [("メーカーのサイト", "https://www.tusa.net/")]),
    ("OrcaTorch（オルカトーチ）", "水中ライト", [("GD OUTDOORのサイト", "https://www.gdoutdoor.co.jp/product/orcatorchTop")]),
    ("フィッシュアイ（Fisheye）", "カメラのハウジング、水中ライトなど", [("メーカーのサイト", "https://www.fisheye-jp.com/")]),
    ("RGBlue（アールジーブルー）", "水中ライト", [("メーカーのサイト", "https://rgblue.jp/")]),
    ("モビーズ（モビーディック）", "ドライスーツ、ウェットスーツ", [("メーカーのサイト", "https://www.mobby.co.jp/"), ("色を選んでみる", "https://www.mobby.co.jp/color/")]),
]

# 2026-12-25 に https://www.mobby.co.jp/products_cat/drysuits/ で確認した税込価格。税別20万円以上のモデル
DRY_DATE = "2026年12月25日"
DRY_ROWS = [
    ("CROCO DRY FZ", "xdd-250a6", 459800), ("ARMOR SHELL PRIME", "xsdd-0030a6", 360800),
    ("TECH SHELL PRIME", "xsdd-0011a6", 349800), ("SLASH DRY HYBRID", "xdd-320a6", 349800),
    ("CHEST ZIP DRY MAX RD", "chest-zip-dry-max-rd", 344300), ("CHEST ZIP DRY RD", "chest-zip-dry-rd", 344300),
    ("CHEST ZIP DRY MAX HYBRID", "xdd-110a6", 327800), ("CHEST ZIP DRY HYBRID", "xdd-330a6", 327800),
    ("SHIELDMAX HYBRID", "xdd-310a6", 327800), ("SHIELDMAX DRY", "shieldmax-dry-2", 327800),
    ("N.S.T. CHEST ZIP RD LIGHT DRY", "nst-chest-zip-rd-light-dry", 305800), ("TECH SHELL AQUA", "xsdd-0020a6", 294800),
    ("CHEST ZIP DRY MAX", "xdd-120a6", 289300), ("CHEST ZIP DRY", "xdd-430a6", 289300),
    ("N.S.T. RADIAL DRY", "xdd-249a6", 286000), ("SLASH DRY Ⅱ", "xdd-420a6", 272800),
    ("AQUANAUT DRY", "xdd-570a6", 245300), ("SEA ROSA DRY", "xdd-980a6", 245300),
    ("QUEEN CRUISE DRY", "xdd-990a6", 245300), ("N.S.T. CHEST ZIP DRY", "xdd-230a6", 239800),
]

FISH = [
    ("水中作業用ウェットスーツ（SMP-σ型）", "素潜り漁や水中作業向け。フルスーツ、上下の組み合わせ、フードなど形と厚さを選べます。"),
    ("作業用ドライスーツ（WORKING DRY）", "水中作業や、落水の心配がある船の上の作業に。長靴型かラジアルブーツを選べます。"),
    ("ライフスーツ", "ワンピース、ジャケット、胴長、サロペット。養殖や、ウニ・アワビ漁などの作業に。"),
    ("手袋・フード", "3mm生地の手袋5種類と、ドライフード、フード。"),
    ("腕抜き・ひざ当て・ウエイト", "腕抜き、腕輪、ニーガード、ウエイト、ベルト、バックル。"),
    ("船べり・作業台のクッション", "船べりに掛けてひざを守るクッション、加工場向けのクッション、フロアマット。"),
]


def maker(name, what, links):
    return f"<strong>{name}</strong><span>{what}</span>" + "".join(f'<a href="{u}" target="_blank" rel="noopener">{t}</a>' for t, u in links)


def dry():
    rows = [[f'<a href="https://www.mobby.co.jp/products/{s}/" target="_blank" rel="noopener">{n}</a>', f"{y:,}円から"] for n, s, y in DRY_ROWS]
    t = TABLE(["モデル", "メーカー価格（税込）"], rows)
    return ('<!-- wp:details {"className":"hb-dry"} -->\n<details class="wp-block-details hb-dry"><summary>'
            f"{len(rows)}モデルとメーカー価格を見る</summary>{t}"
            + P(f"{DRY_DATE}にメーカーのサイトで確認した価格です。オーダーや追加の内容で変わります。最新の価格はお問い合わせください。", "hb-note")
            + "</details>\n<!-- /wp:details -->")


DRY = dry()


def page():
    head = G([
        P('<a href="/">トップ</a>　／　器材・グッズ', "hb-crumb"),
        H("器材・グッズ", 1),
        P("自分の器材を預ける、新しい器材を選ぶ、手入れに出す、お店のグッズを買う。ハイブリッジのお店でできることをまとめました。"),
        UL(['<a href="#storage">器材預かり</a>', '<a href="#gear">器材の販売</a>', '<a href="#student">学生向けウェットスーツ</a>', '<a href="#overhaul">オーバーホール</a>', '<a href="#fishery">漁師さん向け</a>', '<a href="#goods">グッズ</a>', '<a href="#buy">買い方</a>'], "hb-jump"),
    ], "hb-pagehead", tag="header")
    storage = BAND([
        H("器材預かりサービス", anchor="storage"),
        P("お手持ちのダイビング器材を、新しいお店で1年間お預かりします。重い器材を毎回運ばずに、女川へ潜りに来られます。受付は2027年2月1日からです。"),
        SC("[hb_storage_fee]"),
        H("お申し込みの流れ", 3),
        UL(["<strong>ご連絡</strong>お電話かLINEで、預けたい器材をお知らせください。",
            "<strong>同意書</strong>決まりを読んで、スマホで署名して送ってください。",
            "<strong>お預かり</strong>お店で傷や状態を一緒に確認し、写真を撮ります。"], "hb-steps"),
        BTNS([BTN("預かりの決まりを読む", "/price/#storage"), BTN("同意書を書く（オンライン）", "/storage-agreement/", "is-style-outline")]),
    ])
    gear = BAND([
        H("ダイビング器材の販売", anchor="gear"),
        P("次のメーカーの器材をお取り寄せできます。気になるものが決まっていなくても、お気軽にご相談ください。"),
        P("<strong>ハイブリッジ価格</strong>や、いくつか組み合わせた<strong>セット価格</strong>もお出しできます。金額はお問い合わせください。"),
        UL([maker(*m) for m in MAKERS], "hb-makers"),
        SC('[hb_shop_items kind="gear"]'),
        H("モビーズのドライスーツ", 3, "drysuit"),
        P("モビーズのドライスーツは、次のモデルを扱っています。"),
        DRY,
        H("学生向けウェットスーツ", 3, "student"),
        P("モビーズの学生向けフルスーツ、XDWS-3000（生地の厚さ5mm）とXDWS-1000です。からだと腕の色を8色から選べます。値段はどちらも66,000円（税込）です。オプションの追加料金はお問い合わせください。"),
        BTNS([BTN("注文シートを開く（PDF・2枚）", SHEET, "is-style-outline", True)]),
        P("注文シートは印刷して、わかる所だけ書いてお店にお持ちください。採寸の数字など体の情報は、メールやLINEでは送らないでください。", "hb-note"),
        P("<strong>ご相談のときに教えてください</strong>：ほしい器材、使う時期、フィンやブーツの場合は足のサイズ。スーツのサイズは、お店で確認します。"),
    ], "hb-band--mist")
    overhaul = BAND([
        H("器材のオーバーホール", anchor="overhaul"),
        P("オーバーホールは、器材を分解して点検し、傷んだ部品を取りかえる手入れです。目安は<strong>100本潜ったら、または1年か2年に1回</strong>。時期はメーカーや器材で違います。"),
        P("値段と納期も、メーカーや器材で違います。下のフォームからお問い合わせください。確認して、メールかお電話でご連絡します。"),
        SC("[hb_overhaul_form]"),
    ])
    fish = BAND([
        H("漁師さん・海の仕事の方へ", anchor="fishery"),
        P("海の仕事で使うスーツや手袋も、モビーズの漁業用カタログからお取り寄せします。値段はお見積もりします。"),
        UL([f"<strong>{a}</strong><span>{b}</span>" for a, b in FISH], "hb-places"),
        P("サイズは既製品から選ぶほか、体に合わせたオーダーができるものもあります。"),
        BTNS([BTN("電話で相談 050-1720-7001", TEL), BTN("メーカーの漁業用カタログ（2026年）", FISHCAT, "is-style-outline", True)]),
        P('船のプロペラに絡まったロープ外しなどの作業は、<a href="/underwater-work/">水中作業・捜索のご依頼</a>へどうぞ。', "hb-note"),
    ], "hb-band--mist")
    goods = BAND([
        H("ハイブリッジのグッズ", anchor="goods"),
        SC('[hb_shop_items kind="goods"]'),
        G([PHOTO(*x) for x in PHOTOS], "hb-shop-more"),
        P("色はどの商品も、お問い合わせください。ほかの雑貨は、お店でご覧ください。"),
    ])
    buy = BAND([
        H("買い方・お問い合わせ", anchor="buy"),
        P("お店、お電話、LINEで承ります。在庫やサイズも、お気軽にお問い合わせください。"),
        BTNS([BTN("LINEで相談", LINE, "hb-btn-line", True), BTN("電話 050-1720-7001", TEL, "is-style-outline")]),
        P("お店の営業時間は11:00〜16:00、土曜日は13:00〜16:00です。火曜日・木曜日はお店がお休みです。海に出ている間は電話に出られないことがあります。", "hb-note"),
    ], "hb-band--ink")
    return "\n\n".join([head, SC("[hb_campaigns]"), storage, gear, overhaul, fish, goods, buy])


if __name__ == "__main__":
    open("shop.html", "w", encoding="utf-8").write(page())
