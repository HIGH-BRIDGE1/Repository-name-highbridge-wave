# 三陸沖の波・風予報データ

宮城ダイビングサービス ハイブリッジのホームページ（トップの「三陸沖の波と風の予報」）で使うデータを作るためのリポジトリです。

- GitHub Actions が3時間ごとに `scripts/gen_wave.py` を実行し、`data` ブランチの `data.json` を最新の予報に置き換えます。
- データ: https://raw.githubusercontent.com/HIGH-BRIDGE1/Repository-name-highbridge-wave/data/data.json
- 元データ: NOAA（米国海洋大気庁）GFS-Wave（WAVEWATCH III、全球0.16°）。AWS のオープンデータ `noaa-gfs-bdp-pds` から、波高・ピーク周期・波向・地上風の5要素だけを取り出しています。NOAA のデータは米国政府の著作物で、商用利用を含めて自由に使えます。
- 範囲: 北緯36.8〜41.4°、東経140.3〜144.2°。5日先まで3時間ごと、8日先まで6時間ごと。
- 手動で今すぐ更新するとき: Actions →「波・風予報データを更新」→「Run workflow」。

`data.json` の形: `{cycle, built, lat[], lon[], spots[], steps:[{h, hs[], tp[], dp[], u[], v[]}]}`。格子は南→北・西→東の順（k = j × 経度の数 + i）。波高・周期・風（u, v）は10倍の整数、波向は度（来る方角）、陸は null。
