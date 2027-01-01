"""ECMWF（ヨーロッパ中期予報センター）の公式オープンデータから、波と風の予報を読む。

IFS の 0.25° 格子：波は stream=wave の swh（有義波高）・pp1d（ピーク周期）・mwd（平均波向）、
風は stream=oper の 10u・10v。必要な要素だけを範囲指定で取り、宮城・岩手沖だけを切り出して持つ。
ライセンスは CC BY 4.0（商用利用・再配布可、出典の表示が必要）。
取れなかったときは None を返し、GFS-Wave だけで予報を作る。
"""
import datetime as dt
import json
import urllib.request
from concurrent.futures import ThreadPoolExecutor

import eccodes
import numpy as np

ROOTS = ["https://data.ecmwf.int/forecasts", "https://ecmwf-forecasts.s3.eu-central-1.amazonaws.com"]
WAVE = ["swh", "pp1d", "mwd"]
WIND = ["10u", "10v"]
BOX = (36.0, 42.0, 139.5, 145.0)  # 切り出す範囲（GFS の範囲より少し広く）


def _get(url, rng=None):
    req = urllib.request.Request(url, headers={"Range": f"bytes={rng[0]}-{rng[1]}"} if rng else {})
    err = None
    for _ in range(3):
        try:
            with urllib.request.urlopen(req, timeout=60) as r:
                return r.read()
        except Exception as e:  # noqa: BLE001
            err = e
    raise err


def _url(root, run, stream, step):
    d, h = run.strftime("%Y%m%d"), run.strftime("%H")
    return f"{root}/{d}/{h}z/ifs/0p25/{stream}/{d}{h}0000-{step}h-{stream}-fc.grib2"


def _steps_ok(run, step):
    if step < 0:
        return False
    if step <= 144:
        return step % 3 == 0
    return run.hour in (0, 12) and step <= 240 and step % 6 == 0


def latest_run():
    """最新で、144時間先まで波と風が出そろっている回と、読み先"""
    now = dt.datetime.now(dt.timezone.utc)
    t = now.replace(minute=0, second=0, microsecond=0)
    t -= dt.timedelta(hours=t.hour % 6)
    for _ in range(8):
        for root in ROOTS:
            try:
                _get(_url(root, t, "wave", 144).replace(".grib2", ".index"))
                _get(_url(root, t, "oper", 144).replace(".grib2", ".index"))
                return t, root
            except Exception:  # noqa: BLE001
                continue
        t -= dt.timedelta(hours=6)
    return None, None


def _crop(h):
    ni, nj = eccodes.codes_get(h, "Ni"), eccodes.codes_get(h, "Nj")
    la1 = eccodes.codes_get(h, "latitudeOfFirstGridPointInDegrees")
    lo1 = eccodes.codes_get(h, "longitudeOfFirstGridPointInDegrees")
    dla = eccodes.codes_get(h, "jDirectionIncrementInDegrees")
    dlo = eccodes.codes_get(h, "iDirectionIncrementInDegrees")
    neg = eccodes.codes_get(h, "jScansPositively") == 0
    miss = eccodes.codes_get(h, "missingValue")
    v = np.asarray(eccodes.codes_get_values(h), dtype=float).reshape(nj, ni)
    lat = la1 - np.arange(nj) * dla if neg else la1 + np.arange(nj) * dla
    lon = (lo1 + np.arange(ni) * dlo) % 360
    jj = np.where((lat >= BOX[0]) & (lat <= BOX[1]))[0]
    ii = np.where((lon >= BOX[2]) & (lon <= BOX[3]))[0]
    jj = jj[np.argsort(lat[jj])]
    ii = ii[np.argsort(lon[ii])]
    sub = v[np.ix_(jj, ii)]
    sub[(sub == miss) | ~np.isfinite(sub) | (np.abs(sub) > 1e5)] = np.nan
    return lat[jj], lon[ii], sub


def _fetch(root, run, stream, step, params):
    url = _url(root, run, stream, step)
    want = {}
    for line in _get(url.replace(".grib2", ".index")).decode().splitlines():
        if not line.strip():
            continue
        e = json.loads(line)
        if e.get("param") in params and e["param"] not in want:
            want[e["param"]] = (int(e["_offset"]), int(e["_offset"]) + int(e["_length"]) - 1)
    out = {}
    for p, rg in want.items():
        h = eccodes.codes_new_from_message(_get(url, rg))
        try:
            out[p] = _crop(h)
        finally:
            eccodes.codes_release(h)
    return out


def load(valid_times):
    """valid_times（UTC の datetime の並び）ごとに {要素: (lat, lon, 値の2次元配列)}。取れない時刻は入らない"""
    run, root = latest_run()
    if not run:
        print("ECMWF の予報が見つかりません")
        return None, {}
    jobs = []
    for vt in valid_times:
        step = int((vt - run).total_seconds() // 3600)
        if _steps_ok(run, step):
            jobs.append((vt, step))

    def one(job):
        vt, step = job
        try:
            f = _fetch(root, run, "wave", step, WAVE)
            f.update(_fetch(root, run, "oper", step, WIND))
            return vt, f
        except Exception as e:  # noqa: BLE001
            print("ECMWF", step, "h を取れませんでした:", e)
            return vt, None

    with ThreadPoolExecutor(6) as ex:
        res = {vt: f for vt, f in ex.map(one, jobs) if f}
    print("ECMWF", run.strftime("%Y-%m-%dT%HZ"), root, len(res), "/", len(jobs), "時刻")
    return run, res


def at(field, la, lo):
    """格子の値を (la, lo) に線形で補間。陸（欠測）の点は除いて平均し、全部欠測なら None"""
    lat, lon, v = field
    if la < lat[0] or la > lat[-1] or lo < lon[0] or lo > lon[-1]:
        return None
    j = min(max(int(np.searchsorted(lat, la)) - 1, 0), len(lat) - 2)
    i = min(max(int(np.searchsorted(lon, lo)) - 1, 0), len(lon) - 2)
    ty = (la - lat[j]) / (lat[j + 1] - lat[j])
    tx = (lo - lon[i]) / (lon[i + 1] - lon[i])
    pts = [(v[j, i], (1 - tx) * (1 - ty)), (v[j, i + 1], tx * (1 - ty)), (v[j + 1, i], (1 - tx) * ty), (v[j + 1, i + 1], tx * ty)]
    s = sum(w for x, w in pts if np.isfinite(x))
    if s < 0.25:  # まわりの大半が陸なら使わない
        return None
    return float(sum(x * w for x, w in pts if np.isfinite(x)) / s)
