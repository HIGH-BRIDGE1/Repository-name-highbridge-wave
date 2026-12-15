"""三陸沖の波・風予報データ（data.json）を作る。

NOAA GFS-Wave（WAVEWATCH III、全球0.16°）の予報を AWS のオープンデータ（noaa-gfs-bdp-pds）から
必要な部分だけ取り出し、宮城・岩手沖の範囲を切り出して JSON にする。
GitHub Actions が3時間ごとに実行し、data/data.json を更新する。ハイブリッジのサイトはそれを読むだけ。
"""
import datetime as dt
import json
import os
import sys
import urllib.request
from concurrent.futures import ThreadPoolExecutor

import eccodes

BUCKET = "https://noaa-gfs-bdp-pds.s3.amazonaws.com"
LAT0, LAT1, LON0, LON1 = 36.8, 41.4, 140.3, 144.2           # 切り出す範囲
HOURS = list(range(0, 121, 3)) + list(range(126, 193, 6))  # 5日先まで3時間、8日先まで6時間
WANT = ["UGRD", "VGRD", "HTSGW", "PERPW", "DIRPW"]
SPOTS = [  # 表に出す地点（いちばん近い海の格子を使う）
    ("女川沖", 38.44, 141.52), ("江島沖", 38.40, 141.60), ("石巻・金華山沖", 38.28, 141.60),
    ("南三陸・志津川沖", 38.66, 141.55), ("気仙沼・唐桑沖", 38.86, 141.70),
]
OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "data", "data.json")


def get(url, rng=None):
    req = urllib.request.Request(url, headers={"Range": f"bytes={rng[0]}-{rng[1]}"} if rng else {})
    for _ in range(4):
        try:
            with urllib.request.urlopen(req, timeout=60) as r:
                return r.read()
        except Exception as e:  # noqa: BLE001
            err = e
    raise err


def path(day, cyc, fh):
    return f"{BUCKET}/gfs.{day}/{cyc:02d}/wave/gridded/gfswave.t{cyc:02d}z.global.0p16.f{fh:03d}.grib2"


def latest_cycle():
    now = dt.datetime.now(dt.timezone.utc)
    for back in range(0, 48, 6):
        t = now - dt.timedelta(hours=back)
        cyc = t.hour // 6 * 6
        day = t.strftime("%Y%m%d")
        try:
            get(path(day, cyc, HOURS[-1]) + ".idx")  # 最後の時刻まで出そろっている回を使う
            return dt.datetime.strptime(day, "%Y%m%d").replace(hour=cyc, tzinfo=dt.timezone.utc), day, cyc
        except Exception:  # noqa: BLE001
            continue
    sys.exit("予報が見つかりません")


def ranges(idx):
    lines = [l.split(":") for l in idx.decode().strip().splitlines()]
    out = {}
    for n, l in enumerate(lines):
        if l[3] in WANT and l[4] == "surface":
            end = int(lines[n + 1][1]) - 1 if n + 1 < len(lines) else None
            out[l[3]] = (int(l[1]), end)
    return out


def fetch_step(day, cyc, fh):
    url = path(day, cyc, fh)
    rg = ranges(get(url + ".idx"))
    lo = min(a for a, _ in rg.values())
    hi = max(b for _, b in rg.values())
    blob = get(url, (lo, hi))
    fields = {}
    pos = 0
    while pos < len(blob):
        h = eccodes.codes_new_from_message(blob[pos:])
        try:
            name = eccodes.codes_get(h, "shortName")
            total = eccodes.codes_get(h, "totalLength")
            ni, nj = eccodes.codes_get(h, "Ni"), eccodes.codes_get(h, "Nj")
            la1, lo1 = eccodes.codes_get(h, "latitudeOfFirstGridPointInDegrees"), eccodes.codes_get(h, "longitudeOfFirstGridPointInDegrees")
            dla, dlo = eccodes.codes_get(h, "jDirectionIncrementInDegrees"), eccodes.codes_get(h, "iDirectionIncrementInDegrees")
            scan_neg = eccodes.codes_get(h, "jScansPositively") == 0
            vals = eccodes.codes_get_values(h)
            miss = eccodes.codes_get(h, "missingValue")
        finally:
            eccodes.codes_release(h)
        fields[name] = (vals, ni, nj, la1, lo1, dla, dlo, scan_neg, miss)
        pos += total
    return fh, fields


def main():
    cycle, day, cyc = latest_cycle()
    with ThreadPoolExecutor(8) as ex:
        res = dict(ex.map(lambda fh: fetch_step(day, cyc, fh), HOURS))
    vals, ni, nj, la1, lo1, dla, dlo, scan_neg, miss = next(iter(res[HOURS[0]].values()))
    lat_of = lambda j: la1 - j * dla if scan_neg else la1 + j * dla  # noqa: E731
    lon_of = lambda i: (lo1 + i * dlo) % 360  # noqa: E731
    js = sorted([j for j in range(nj) if LAT0 <= lat_of(j) <= LAT1], key=lat_of)  # 南→北
    is_ = sorted([i for i in range(ni) if LON0 <= lon_of(i) <= LON1], key=lon_of)
    lats = [round(lat_of(j), 4) for j in js]
    lons = [round(lon_of(i), 4) for i in is_]

    def grid(f, scale, name):
        v, ni_, *_ , m = f[name]
        out = []
        for j in js:
            for i in is_:
                x = v[j * ni_ + i]
                out.append(None if x == m or x != x or abs(x) > 1e5 else int(round(x * scale)))
        return out

    steps = []
    for fh in HOURS:
        f = res[fh]
        names = {"UGRD": "u", "VGRD": "v", "HTSGW": "swh", "PERPW": "perpw", "DIRPW": "dirpw"}
        key = lambda want: next(k for k in f if k.lower() in (want.lower(), names[want].lower()))  # noqa: E731
        steps.append({"h": fh, "hs": grid(f, 10, key("HTSGW")), "tp": grid(f, 10, key("PERPW")),
                      "dp": grid(f, 1, key("DIRPW")), "u": grid(f, 10, key("UGRD")), "v": grid(f, 10, key("VGRD"))})

    nx = len(lons)
    spots = []
    for name, la, lo in SPOTS:
        best = min(((j, i) for j in range(len(lats)) for i in range(nx) if steps[0]["hs"][j * nx + i] is not None),
                   key=lambda ji: (lats[ji[0]] - la) ** 2 + ((lons[ji[1]] - lo) * 0.78) ** 2)
        spots.append({"name": name, "lat": la, "lon": lo, "j": best[0], "i": best[1]})

    data = {"source": "NOAA GFS-Wave (WAVEWATCH III) global 0.16°", "cycle": cycle.strftime("%Y-%m-%dT%H:%MZ"),
            "built": dt.datetime.now(dt.timezone.utc).strftime("%Y-%m-%dT%H:%MZ"), "lat": lats, "lon": lons,
            "spots": spots, "steps": steps}
    os.makedirs(os.path.dirname(OUT), exist_ok=True)
    with open(OUT, "w", encoding="utf-8") as fp:
        json.dump(data, fp, ensure_ascii=False, separators=(",", ":"))
    print(data["cycle"], len(steps), "steps", len(lats), "x", len(lons), os.path.getsize(OUT), "bytes")


if __name__ == "__main__":
    main()
