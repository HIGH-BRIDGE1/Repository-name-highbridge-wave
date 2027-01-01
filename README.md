# 三陸沖の波・風予報データ

宮城ダイビングサービス ハイブリッジのホームページ（トップの「三陸沖の波と風の予報」）で使うデータを作るためのリポジトリです。

- GitHub Actions が3時間ごとに `scripts/gen_wave.py` を実行し、`data` ブランチの `data.json` を最新の予報に置き換えます。
- データ: https://raw.githubusercontent.com/HIGH-BRIDGE1/Repository-name-highbridge-wave/data/data.json
- 元データ: NOAA（米国海洋大気庁）GFS-Wave（WAVEWATCH III、全球0.16°）。AWS のオープンデータ `noaa-gfs-bdp-pds` から、波高・ピーク周期・波向・地上風の5要素だけを取り出しています。NOAA のデータは米国政府の著作物で、商用利用を含めて自由に使えます。
- 2027-01 から、ECMWF（ヨーロッパ中期予報センター）IFS 0.25° の公式オープンデータ（波：swh・pp1d・mwd、風：10u・10v）を同じ時刻・同じ格子に補間して、GFS と平均しています（`scripts/ecmwf.py`）。ECMWF の予報がない時刻（おおむね6日より先）や、ECMWF の格子で陸になる岸近くは GFS だけです。ライセンスは CC BY 4.0 で、表示するページに「© ECMWF, CC BY 4.0」の出典が必要です。
- あわせて、気象庁（宮城県東部の天気・風・波の予報文、石巻の気温、女川町の警報・注意報）と MET Norway（女川の天気・気温、CC BY 4.0）を `weather` に入れています（`scripts/extras.py`）。気象庁のデータは出典の表示と「加工して作成」の明記が必要です。
- どれかが取れなくても、GFS-Wave だけで今までと同じ形の data.json を作ります。
- 試し: main 以外のブランチで「Run workflow」すると、`data-test` ブランチに出します（本番の `data` は変わりません）。
- 範囲: 北緯36.8〜41.4°、東経140.3〜144.2°。5日先まで3時間ごと、8日先まで6時間ごと。
- 手動で今すぐ更新するとき: Actions →「波・風予報データを更新」→「Run workflow」。

`data.json` の形: `{cycle, built, lat[], lon[], spots[], steps:[{h, hs[], tp[], dp[], u[], v[]}], models, weather}`。格子は南→北・西→東の順（k = j × 経度の数 + i）。波高・周期・風（u, v）は10倍の整数、波向は度（来る方角）、陸は null。steps の値は GFS と ECMWF の平均。`spots[].m` は時刻ごとの `[GFS波高, ECMWF波高, GFS風速, ECMWF風速]`（10倍の整数）。`weather.days["YYYY-MM-DD"]` は `{wx, tmin, tmax, t:{時:気温}, jwave, jwind}`、`weather.alerts` は女川町の警報・注意報。
