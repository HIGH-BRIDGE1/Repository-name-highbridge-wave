"""学生向けウェットスーツ注文書（ハイブリッジ用）。番号と名前はモビーディックの XDWS-3000 注文書(260309)に合わせ、図は描きおこし。"""
COL=[("RED","赤","#D4262B"),("ORG","オレンジ","#E5562A"),("PBL","青","#2F5DAE"),("NVY","紺","#1B2558"),("WHT","白","#fff"),("SLV","シルバー","#A9ADAC"),("CGR","濃灰","#4B4D50"),("BLK","黒","#17181A")]
def box(t): return f'<span class="ck">{t}</span>'
cols=''.join(f'<span class="col"><i style="background:{h}"></i><b>{c}</b>{n}</span>' for c,n,h in COL)
body="M44 22 L56 22 L70 28 L74 62 L70 100 L74 150 L70 214 L57 214 L51 128 L49 128 L43 214 L30 214 L26 150 L30 100 L26 62 L30 28Z"
armL="M30 28 Q20 30 17 48 L9 116 L19 118 L28 72Z"; armR="M70 28 Q80 30 83 48 L91 116 L81 118 L72 72Z"
def suit(x,t,l,r,front):
    knee=''.join(f'<ellipse cx="{c}" cy="158" rx="6" ry="10" fill="#444"/>' for c in (35,65)) if front else ''
    mid='' if front else '<path d="M50 22V128" class="st"/>'
    f=dict(B='url(#s)',C='#C9D6D8')
    return f'<g transform="translate({x} 0)"><path d="{body}" fill="#fff"/><path d="{armL}" fill="{f[l]}"/><path d="{armR}" fill="{f[r]}"/><path d="M36 30Q41 80 36 146M64 30Q59 80 64 146" class="st"/>{mid}{knee}<text x="50" y="80">A</text><g class="lb"><circle cx="17" cy="84" r="7"/><circle cx="83" cy="84" r="7"/></g><text x="17" y="88">{l}</text><text x="83" y="88">{r}</text><text x="50" y="230" class="cap">{t}</text></g>'
svg=f'<svg viewBox="0 0 220 236" role="img" aria-label="スーツの色の場所"><defs><pattern id="s" width="5" height="5" patternUnits="userSpaceOnUse"><path d="M0 1H5" stroke="#5c7a80" stroke-width="1"/></pattern></defs>{suit(0,"前","C","B",True)}{suit(115,"うしろ","B","C",False)}</svg>'
M=[("身長","まっすぐ立ってはかる"),("体重","単位はkg"),("総丈","首のうしろの骨 → 内くるぶし"),("胴丈","首のうしろの骨 → 股のつけ根"),("股上","ウエスト → 股のつけ根"),("ウエスト丈","首のうしろの骨 → ウエスト"),("股下","股のつけ根 → 内くるぶし"),("首囲","のどぼとけのすぐ下、いちばん細い所"),("上胸囲","わきの下の高さで水平に一周"),("胸囲","胸のいちばん高い所を水平に一周"),("腹囲","ろっ骨の下と腰骨の中間を一周"),("下腹囲","腹囲と尻囲の間、いちばん出た所を一周"),("尻囲","おしりのいちばん出た所を一周"),("大腿最大囲","太もものいちばん太い所"),("大腿中間囲","股とひざの真ん中の高さ"),("膝上囲","ひざの皿のすぐ上"),("膝下囲","ひざの皿のすぐ下"),("フクラハギ囲","ふくらはぎのいちばん太い所"),("足首囲","くるぶしをさけて、いちばん細い所"),("すね長","すねの骨の上の端 → 内くるぶし"),("肩幅","左右の肩先の間。首のうしろを通す"),("袖丈","腕を45度に開き、肩先 → 手首"),("裄丈","腕を45度に開き、首のうしろ → 肩先 → 手首"),("腕付根囲","腕を45度に開き、肩先からわきの下を一周"),("上腕付根囲","わきの下の高さで腕を一周"),("上腕最大囲","二の腕のいちばん太い所"),("肘囲","ひじのすぐ上、いちばん細い所"),("前腕最大囲","ひじから先のいちばん太い所"),("手首囲","手首のいちばん細い所"),("頭囲","耳の上からまゆの間を通って一周"),("足長","かかと → つま先")]
W=[("アンダーバスト","胸のすぐ下を一周"),("乳下がり","胸の先から肩の上まで、まっすぐ"),("乳頭間","左右の胸の先の間")]
def rows(a,s): return ''.join(f'<tr{" class=chk" if n in (3,4,23) else ""}><td>{n}</td><th>{t}</th><td class="h">{h}</td><td class="v">{"kg" if n==2 else "cm"}</td></tr>' for n,(t,h) in enumerate(a,s))
head=lambda p:f'<header><div><small>宮城ダイビングサービス</small><strong>ハイブリッジ</strong></div><h1>学生向けウェットスーツ 注文シート</h1><span>{p}／2</span></header>'
foot='<footer>宮城ダイビングサービス ハイブリッジ　電話 050-1720-7001　LINE page.line.me/umv5922r　info@high-bridge1.com</footer>'
html=f'''<!DOCTYPE html><html lang="ja"><head><meta charset="utf-8"><title>学生向けウェットスーツ 注文シート</title><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Shippori+Mincho+B1:wght@700&family=Zen+Kaku+Gothic+New:wght@400;500;700&display=swap"><style>
@page{{size:A4;margin:0}}*{{box-sizing:border-box}}body{{margin:0;font:400 9.6pt/1.5 "Zen Kaku Gothic New",sans-serif;color:#0D3540;-webkit-print-color-adjust:exact}}
section.p{{width:210mm;height:297mm;padding:11mm 13mm 9mm;display:flex;flex-direction:column;gap:3.6mm;break-after:page;overflow:hidden}}section.p:last-child{{break-after:auto}}
header{{display:flex;align-items:center;gap:6mm;background:#0D3540;color:#fff;margin:-11mm -13mm 0;padding:5.5mm 13mm}}header small{{display:block;font-size:7.5pt}}header strong{{font:700 13pt "Shippori Mincho B1"}}h1{{font:700 16pt "Shippori Mincho B1";margin:0;flex:1;text-align:center}}
h2{{font:700 11.5pt "Shippori Mincho B1";margin:0 0 1.2mm;border-left:3px solid #DF5A32;padding-left:2.5mm}}p{{margin:0}}.s{{font-size:8.4pt;color:#4F676D}}
.f{{display:grid;grid-template-columns:repeat(6,1fr);border:1px solid #0D3540}}.f div{{border:.5px solid #9db3b6;height:12.5mm;padding:.8mm 2mm;font-size:8pt;position:relative}}.w2{{grid-column:span 2}}.w3{{grid-column:span 3}}.w4{{grid-column:span 4}}.w6{{grid-column:span 6}}
.f .ck{{font-size:9.6pt}}.ck{{display:inline-block;margin-right:5mm;white-space:nowrap}}.ck::before{{content:"";display:inline-block;width:3.3mm;height:3.3mm;border:1.2px solid #0D3540;margin-right:1.5mm;vertical-align:-.4mm;background:#fff}}
.two{{display:grid;grid-template-columns:70mm 1fr;gap:6mm}}svg{{width:100%}}svg path{{stroke:#0D3540;stroke-width:1.1}}svg .st{{fill:none;stroke:#DF5A32;stroke-width:.9;stroke-dasharray:3 1.5}}svg text{{font:700 11px "Zen Kaku Gothic New";text-anchor:middle;fill:#0D3540}}svg .cap{{font-size:10px;font-weight:500}}.lb circle{{fill:#fff;stroke:none}}
.col{{display:inline-flex;align-items:center;gap:1.2mm;font-size:8.6pt;width:25%;font-size:8.2pt;margin-bottom:1mm;white-space:nowrap}}.col i{{width:6mm;height:4.4mm;border:1px solid #0D3540;border-radius:1mm}}
table{{border-collapse:collapse;width:100%}}.c td,.c th{{border:1px solid #9db3b6;padding:1.5mm 2mm;text-align:left;font-weight:500}}.c th{{background:#E3ECEC;width:46mm}}.c td{{height:8mm}}
.m{{display:grid;grid-template-columns:1fr 1fr;gap:5mm}}.m td,.m th{{border:1px solid #9db3b6;padding:0 1.6mm;height:9.9mm;text-align:left;font-size:8.8pt;line-height:1.25}}.m td:first-child{{width:7mm;text-align:center;font-weight:700;background:#E3ECEC}}.m th{{width:22mm;font-weight:700}}.m .h{{font-size:7.6pt;color:#4F676D}}.m .v{{width:20mm;text-align:right;vertical-align:bottom;font-size:7.5pt;color:#4F676D}}.m .chk td:first-child{{background:#DF5A32;color:#fff}}.m caption{{text-align:left;font-weight:700;font-size:8.8pt;padding:1.5mm 0 .8mm}}
.b{{background:#E3ECEC;padding:2.4mm 3.5mm}}.b b{{margin-right:5mm;white-space:nowrap}}.memo{{border:1px solid #9db3b6;flex:1;min-height:12mm;padding:1.5mm 2.5mm;font-size:8pt;color:#4F676D}}footer{{margin-top:auto;border-top:1px solid #9db3b6;padding-top:1.5mm;font-size:8pt;text-align:center}}
</style></head><body><section class="p">{head(1)}
<p>わかる所だけ書いて、お店にお持ちください。採寸のしかたは、お店でご相談ください。</p>
<div><h2>お客様</h2><div class="f"><div class="w3">フリガナ</div><div class="w2">電話番号</div><div>年齢</div><div class="w3">お名前</div><div class="w2">学校・クラブ名</div><div>性別<br><span class="ck" style="margin-right:2mm">男</span><span class="ck" style="margin:0">女</span></div><div class="w3">保護者のお名前（18歳未満の方）</div><div class="w3">保護者の電話番号</div><div class="w2">記入日　　　　年　　月　　日</div><div class="w2">ほしい時期　　　　月　　日ごろ</div><div class="w2">お店の担当</div></div></div>
<div><h2>スーツを選ぶ</h2><p>{box("XDWS-3000")}{box("XDWS-1000")}<span class="s">どちらもモビーズのフルスーツです。3000は生地の厚さ5mm。1000の厚さと追加できるものは、お店で確認します。</span></p></div>
<div><h2>色を選ぶ</h2><div class="two"><div>{svg}<p class="s">図はXDWS-3000です。1000は色の入る場所が違うので、お店の見本で確認してください。</p></div><div><p style="margin-bottom:1.5mm">{cols}</p><p class="s" style="margin-bottom:2mm">印刷や画面の色は目安です。上の記号を書いてください。</p><table class="c"><tr><th>A　からだ</th><td></td></tr><tr><th>B　左うで</th><td></td></tr><tr><th>C　右うで</th><td></td></tr><tr><th>ST　ぬい目（3000だけ）</th><td></td></tr><tr><th>胸のマーク<br><span class="s">選べる色はお店で確認</span></th><td>WT白・BK黒・SV銀<br>BL青・RD赤・PKピンク</td></tr><tr><th>ひざパッド</th><td>黒だけです</td></tr></table></div></div></div>
<div><h2>サイズと着ごこち</h2><p>{box("オーダー")}{box("既製サイズ（　　　　）")}{box("既製で合うか見てほしい")}</p><p>{box("標準")}{box("ゆったりめ")}<span class="s">選ばないときは標準になります。</span></p></div>
<div><h2>追加できるもの（XDWS-3000・別料金はお店で確認）</h2><p>{box("1 手首のファスナー")}{box("2 足首のファスナー")}{box("3 前の短いファスナー")}<br>{box("4 手首・足首のテープ仕上げ")}{box("いっしょに注文するものがある")}</p></div>
<div><h2>名前やイニシャルを入れる</h2><p>{box("入れない")}{box("入れる")}文字：＿＿＿＿＿＿＿＿＿＿＿＿＿＿＿＿　場所：＿＿＿＿＿＿＿＿</p><p>書体　{box("T1")}{box("T2")}{box("T3")}{box("T4")}{box("T5")}</p><p>大きさ　{box("大")}{box("中")}{box("小")}{box("おまかせ")}　色　{box("白")}{box("黒")}</p></div>
{foot}</section><section class="p">{head(2)}
<div class="two" style="grid-template-columns:1fr 1fr;gap:5mm"><div class="f" style="grid-template-columns:1fr"><div>お名前</div></div><p class="s">水着ではかります。体にぴったりのサイズをcmで、0.5cmきざみで書いてください（体重だけkg）。</p></div>
<div class="m"><table>{rows(M[:17],1)}</table><div><table>{rows(M[17:],18)}</table><table><caption>女性の方だけ</caption>{rows(W,32)}</table></div></div>
<div class="b"><b>書いたら、計算して確かめます</b><br><b>3 総丈 ＝ 4 胴丈 ＋ 7 股下</b><b>4 胴丈 ＝ 6 ウエスト丈 ＋ 5 股上</b><b>23 裄丈 ＝ 21 肩幅 ÷ 2 ＋ 22 袖丈</b></div>
<div class="memo">体型の特徴や、気になること</div><p class="s">このシートの内容は、スーツの注文のためだけに使います。</p>{foot}</section></body></html>'''
open('sheet.html','w',encoding='utf8').write(html)
