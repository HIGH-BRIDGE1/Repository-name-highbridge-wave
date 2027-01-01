"""三陸沖の波・風予報データ（data.json）を作る。

NOAA GFS-Wave（WAVEWATCH III、全球0.16°）の予報を AWS のオープンデータ（noaa-gfs-bdp-pds）から
必要な部分だけ取り出し、宮城・岩手沖の範囲を切り出して JSON にする。
2027-01 から、ECMWF（ヨーロッパ中期予報センター）の波・風の予報も読み、同じ時刻・同じ格子で
2つのモデルを平均する（scripts/ecmwf.py）。気象庁の予報文と警報・注意報、MET Norway の天気・気温も足す
（scripts/extras.py）。どれかが取れなくても、GFS-Wave だけで今までどおりの形で出す。
GitHub Actions が3時間ごとに実行し、data/data.json を更新する。ハイブリッジのサイトはそれを読むだけ。
"""
import datetime as dt
import json
import os
import sys
import urllib.request
from concurrent.futures import ThreadPoolExecutor

import eccodes
import numpy as np

import ecmwf
import extras

BUCKET = "https://noaa-gfs-bdp-pds.s3.amazonaws.com"
LAT0, LAT1, LON0, LON1 = 36.8, 41.4, 140.3, 144.2           # 切り出す範囲
HOURS = list(range(0, 121, 3)) + list(range(126, 193, 6))  # 5日先まで3時間、8日先まで6時間
WANT = ["UGRD", "VGRD", "HTSGW", "PERPW", "DIRPW"]
SPOTS = [  # 表に出す地点（いちばん近い海の格子を使う）
    ("女川沖", 38.44, 141.52), ("江島沖", 38.40, 141.60), ("石巻・金華山沖", 38.28, 141.60),
    ("南三陸・志津川沖", 38.66, 141.55), ("気仙沼・唐桑沖", 38.86, 141.70),
]
OUT = os.environ.get("HB_WAVE_OUT") or os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "data", "data.json")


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

    # ECMWF の波・風を、GFS と同じ時刻で読む
    valid = {fh: cycle + dt.timedelta(hours=fh) for fh in HOURS}
    try:
        ec_run, ec = ecmwf.load(list(valid.values()))
    except Exception as e:  # noqa: BLE001
        print("ECMWF を使わずに作ります:", e)
        ec_run, ec = None, {}
    for f in ec.values():  # 波向は角度なので、sin・cos にしてから補間する
        if "mwd" in f:
            la_, lo_, d = f["mwd"]
            r = np.radians(d)
            f["mwd_s"], f["mwd_c"] = (la_, lo_, np.sin(r)), (la_, lo_, np.cos(r))

    def mean(a, b):
        return a if b is None else b if a is None else (a + b) / 2

    def q(x, scale):
        return None if x is None else int(round(x * scale))

    names = {"UGRD": "u", "VGRD": "v", "HTSGW": "swh", "PERPW": "perpw", "DIRPW": "dirpw"}
    steps, models = [], []  # models: 時刻ごと・格子ごとの [GFS波高, ECMWF波高, GFS風速, ECMWF風速]（地点の分だけ後で使う）
    for fh in HOURS:
        f = res[fh]
        key = lambda want: next(k for k in f if k.lower() in (want.lower(), names[want].lower()))  # noqa: E731
        g = {"hs": grid(f, 10, key("HTSGW")), "tp": grid(f, 10, key("PERPW")), "dp": grid(f, 1, key("DIRPW")),
             "u": grid(f, 10, key("UGRD")), "v": grid(f, 10, key("VGRD"))}
        e = ec.get(valid[fh])
        st = {"h": fh, "hs": [], "tp": [], "dp": [], "u": [], "v": []}
        mm = []
        for k in range(len(g["hs"])):
            la, lo = lats[k // len(lons)], lons[k % len(lons)]
            gh = None if g["hs"][k] is None else g["hs"][k] / 10
            gt = None if g["tp"][k] is None else g["tp"][k] / 10
            gd = g["dp"][k]
            gu = None if g["u"][k] is None else g["u"][k] / 10
            gv = None if g["v"][k] is None else g["v"][k] / 10
            eh = et = ed = eu = ev = None
            if e:
                if gh is not None and "swh" in e:  # 陸（GFS で波の無い格子）は陸のまま
                    eh = ecmwf.at(e["swh"], la, lo)
                    et = ecmwf.at(e["pp1d"], la, lo) if "pp1d" in e else None
                    if "mwd_s" in e:
                        s_, c_ = ecmwf.at(e["mwd_s"], la, lo), ecmwf.at(e["mwd_c"], la, lo)
                        ed = None if s_ is None or c_ is None else (np.degrees(np.arctan2(s_, c_)) + 360) % 360
                if "10u" in e and "10v" in e:
                    eu, ev = ecmwf.at(e["10u"], la, lo), ecmwf.at(e["10v"], la, lo)
            hs = mean(gh, eh) if gh is not None else None
            dp = gd
            if gd is not None and ed is not None:
                r1, r2 = np.radians(gd), np.radians(ed)
                dp = (np.degrees(np.arctan2(np.sin(r1) + np.sin(r2), np.cos(r1) + np.cos(r2))) + 360) % 360
            st["hs"].append(q(hs, 10))
            st["tp"].append(q(mean(gt, et) if gh is not None else gt, 10))
            st["dp"].append(q(dp, 1))
            st["u"].append(q(mean(gu, eu), 10))
            st["v"].append(q(mean(gv, ev), 10))
            gw = None if gu is None or gv is None else (gu * gu + gv * gv) ** 0.5
            ew = None if eu is None or ev is None else (eu * eu + ev * ev) ** 0.5
            mm.append([q(gh, 10), q(eh, 10), q(gw, 10), q(ew, 10)])
        steps.append(st)
        models.append(mm)

    nx = len(lons)
    spots = []
    for name, la, lo in SPOTS:
        best = min(((j, i) for j in range(len(lats)) for i in range(nx) if steps[0]["hs"][j * nx + i] is not None),
                   key=lambda ji: (lats[ji[0]] - la) ** 2 + ((lons[ji[1]] - lo) * 0.78) ** 2)
        k = best[0] * nx + best[1]
        # m: 時刻ごとの [GFS波高, ECMWF波高, GFS風速, ECMWF風速]（10倍の整数）。2つのモデルの差を見る用
        spots.append({"name": name, "lat": la, "lon": lo, "j": best[0], "i": best[1], "m": [mm[k] for mm in models]})

    used = sum(1 for fh in HOURS if valid[fh] in ec)
    data = {"source": "NOAA GFS-Wave (WAVEWATCH III) global 0.16°" + (" + ECMWF IFS 0.25° (mean)" if used else ""),
            "cycle": cycle.strftime("%Y-%m-%dT%H:%MZ"),
            "built": dt.datetime.now(dt.timezone.utc).strftime("%Y-%m-%dT%H:%MZ"), "lat": lats, "lon": lons,
            "spots": spots, "steps": steps,
            "models": {"gfs": cycle.strftime("%Y-%m-%dT%H:%MZ"),
                       "ecmwf": ec_run.strftime("%Y-%m-%dT%H:%MZ") if used else None, "ecmwf_steps": used}}
    try:
        wx = extras.weather()
    except Exception as e:  # noqa: BLE001
        print("天気・気温を足せませんでした:", e)
        wx = None
    if wx:
        data["weather"] = wx
    os.makedirs(os.path.dirname(OUT), exist_ok=True)
    with open(OUT, "w", encoding="utf-8") as fp:
        json.dump(data, fp, ensure_ascii=False, separators=(",", ":"))
    print(data["cycle"], len(steps), "steps", len(lats), "x", len(lons), os.path.getsize(OUT), "bytes",
          "ECMWF", data["models"]["ecmwf"], used, "steps", "weather", bool(wx))


if __name__ == "__main__":
    main()
