"""波予報データに足す情報：気象庁の天気・風・波の予報文と警報・注意報、ノルウェー気象局（MET Norway）の天気・気温。

どれも取れなかったときは None を返し、波予報の本体（GFS-Wave と ECMWF）はそのまま作る。
"""
import datetime as dt
import json
import re
import urllib.request

JST = dt.timezone(dt.timedelta(hours=9))
UA = "HighbridgeWaveForecast/2.0 (+https://high-bridge1.com/)"

JMA_OFFICE = "040000"     # 宮城県
JMA_AREA = "040010"       # 宮城県東部（波の予報がある区域）
JMA_TEMP = "石巻"          # 気温の地点
JMA_TOWN = "0458100"      # 女川町（警報・注意報）
TOWN = (38.4455, 141.444)  # 女川（天気・気温）

WARN = {"02": "暴風雪警報", "03": "大雨警報", "04": "洪水警報", "05": "暴風警報", "06": "大雪警報", "07": "波浪警報", "08": "高潮警報",
        "10": "大雨注意報", "12": "大雪注意報", "13": "風雪注意報", "14": "雷注意報", "15": "強風注意報", "16": "波浪注意報", "17": "融雪注意報",
        "18": "洪水注意報", "19": "高潮注意報", "20": "濃霧注意報", "21": "乾燥注意報", "22": "なだれ注意報", "23": "低温注意報", "24": "霜注意報",
        "25": "着氷注意報", "26": "着雪注意報", "32": "暴風雪特別警報", "33": "大雨特別警報", "35": "暴風特別警報", "36": "大雪特別警報",
        "37": "波浪特別警報", "38": "高潮特別警報"}

CODES = {"100": "晴れ", "101": "晴れ時々くもり", "102": "晴れ一時雨", "103": "晴れ時々雨", "104": "晴れ一時雪", "105": "晴れ時々雪",
         "110": "晴れ後時々くもり", "111": "晴れ後くもり", "112": "晴れ後一時雨", "113": "晴れ後時々雨", "114": "晴れ後雨", "115": "晴れ後一時雪", "117": "晴れ後雪",
         "200": "くもり", "201": "くもり時々晴れ", "202": "くもり一時雨", "203": "くもり時々雨", "204": "くもり一時雪", "205": "くもり時々雪",
         "206": "くもり一時雨か雪", "207": "くもり時々雨か雪", "210": "くもり後時々晴れ", "211": "くもり後晴れ", "212": "くもり後一時雨",
         "213": "くもり後時々雨", "214": "くもり後雨", "215": "くもり後一時雪", "217": "くもり後雪",
         "300": "雨", "301": "雨時々晴れ", "302": "雨時々止む", "303": "雨時々雪", "311": "雨後晴れ", "313": "雨後くもり", "314": "雨後時々雪",
         "400": "雪", "401": "雪時々晴れ", "402": "雪時々止む", "403": "雪時々雨", "411": "雪後晴れ", "413": "雪後くもり", "414": "雪後雨"}


def get_json(url, ua=False):
    req = urllib.request.Request(url, headers={"User-Agent": UA} if ua else {})
    err = None
    for _ in range(3):
        try:
            with urllib.request.urlopen(req, timeout=30) as r:
                return json.loads(r.read().decode("utf-8"))
        except Exception as e:  # noqa: BLE001
            err = e
    raise err


def tidy(s):
    return None if s is None else re.sub(r"[\u3000 ]+", " ", str(s)).strip()


def z2h(s):
    return str(s).translate(str.maketrans("０１２３４５６７８９．", "0123456789."))


def parse_wave(s):
    """「３メートル　後　２メートル」→ {t:'3m 後 2m', lo:2, hi:3, a:3, b:2}（m）"""
    if not s:
        return None
    t = z2h(s)
    nums = [float(x) for x in re.findall(r"\d+(?:\.\d+)?", t)]
    out = {"t": tidy(t.replace("メートル", "m"))}
    if nums:
        out.update(lo=min(nums), hi=max(nums), a=nums[0], b=nums[-1])
    return out


def wind_level(s):
    return 3 if "非常に強く" in s else 1 if "やや強く" in s else 2 if "強く" in s else 0


def parse_wind(s):
    """「西の風　強く　後　やや強く」→ {t, a:2, b:1}  0=ふつう 1=やや強く 2=強く 3=非常に強く"""
    if not s:
        return None
    t = tidy(s)
    parts = re.split(r"後|のち", t)
    return {"t": t, "a": wind_level(parts[0]), "b": wind_level(parts[-1])}


def jma():
    d = get_json(f"https://www.jma.go.jp/bosai/forecast/data/forecast/{JMA_OFFICE}.json")
    days = {}

    def put(t):
        return days.setdefault(t[:10], {})

    ts0 = d[0]["timeSeries"][0]
    area = next((a for a in ts0["areas"] if a["area"]["code"] == JMA_AREA), ts0["areas"][0])
    for n, t in enumerate(ts0["timeDefines"]):
        x = put(t)
        if area.get("weathers"):
            x["wx"] = tidy(area["weathers"][n])
        if area.get("winds"):
            x["wind"] = parse_wind(area["winds"][n])
        if area.get("waves"):
            x["wave"] = parse_wave(area["waves"][n])

    tst = next((ts for ts in d[0]["timeSeries"] if any("temps" in a for a in ts["areas"])), None)
    if tst:
        p = next((a for a in tst["areas"] if a["area"]["name"] == JMA_TEMP), None)
        if p:
            for n, t in enumerate(tst["timeDefines"]):
                v = p["temps"][n]
                if v in ("", None):
                    continue
                put(t)["tmin" if t[11:13] == "00" else "tmax"] = int(float(v))
            first = tst["timeDefines"][0][:10]
            f = days.get(first, {})
            if "tmin" in f and f.get("tmin") == f.get("tmax"):  # 朝の発表では、今日の最低の欄に最高と同じ値が入る
                del f["tmin"]

    if len(d) > 1:
        w = d[1]["timeSeries"][0]
        wa = next((a for a in w["areas"] if a["area"]["code"] == JMA_AREA), w["areas"][0])
        for n, t in enumerate(w["timeDefines"]):
            x = put(t)
            code = (wa.get("weatherCodes") or [""] * (n + 1))[n]
            if "wx" not in x and code:
                x["wx"] = CODES.get(code) or {"1": "晴れ", "2": "くもり", "3": "雨", "4": "雪"}.get(code[:1])
        if len(d[1]["timeSeries"]) > 1:
            wt = d[1]["timeSeries"][1]
            p = next((a for a in wt["areas"] if a["area"]["name"] == JMA_TEMP), None)  # 週間予報に石巻がなければ MET Norway で補う
            if p:
                for n, t in enumerate(wt["timeDefines"]):
                    x = put(t)
                    if "tmin" not in x and p.get("tempsMin", [""])[n] != "":
                        x["tmin"] = int(float(p["tempsMin"][n]))
                    if "tmax" not in x and p.get("tempsMax", [""])[n] != "":
                        x["tmax"] = int(float(p["tempsMax"][n]))

    alerts = []
    try:
        wj = get_json(f"https://www.jma.go.jp/bosai/warning/data/warning/{JMA_OFFICE}.json")
        for at in wj.get("areaTypes", []):
            for a in at.get("areas", []):
                if a.get("code") != JMA_TOWN:
                    continue
                for w in a.get("warnings", []):
                    if w.get("code") and w.get("status") not in ("解除", "なし", None):
                        alerts.append({"name": WARN.get(w["code"], "警報・注意報（コード" + w["code"] + "）"), "status": w["status"]})
    except Exception as e:  # noqa: BLE001
        print("気象庁の警報・注意報を取れませんでした:", e)
    return {"issued": d[0]["reportDatetime"], "days": days, "alerts": alerts}


def symbol_ja(s):
    b = re.sub(r"_(day|night|polartwilight)$", "", s or "")
    for k, v in (("thunder", "雷雨"), ("snow", "雪"), ("sleet", "みぞれ"), ("rain", "雨")):
        if k in b:
            return v
    return {"fog": "霧", "clearsky": "晴れ", "fair": "晴れ", "partlycloudy": "晴れ時々くもり", "cloudy": "くもり"}.get(b)


def met():
    lat, lon = TOWN
    d = get_json(f"https://api.met.no/weatherapi/locationforecast/2.0/compact?lat={lat:.4f}&lon={lon:.4f}", ua=True)
    days = {}
    for p in d["properties"]["timeseries"]:
        t = dt.datetime.fromisoformat(p["time"].replace("Z", "+00:00")).astimezone(JST)
        x = days.setdefault(t.strftime("%Y-%m-%d"), {"t": {}})
        temp = p["data"]["instant"]["details"].get("air_temperature")
        if temp is None:
            continue
        if 6 <= t.hour <= 18:  # 朝6時〜夕方6時の最低・最高
            x["tmin"] = min(x.get("tmin", temp), temp)
            x["tmax"] = max(x.get("tmax", temp), temp)
        if t.hour in (6, 9, 12, 15, 18):
            x["t"][str(t.hour)] = round(temp)
        sym = (p["data"].get("next_6_hours") or p["data"].get("next_1_hours") or {}).get("summary", {}).get("symbol_code")
        if 9 <= t.hour <= 12 and sym and "wx" not in x:
            x["wx"] = symbol_ja(sym)
    for x in days.values():
        if "tmin" in x:
            x["tmin"], x["tmax"] = round(x["tmin"]), round(x["tmax"])
    return {"updated": d["properties"]["meta"]["updated_at"], "days": days}


def weather():
    """日ごとの天気・気温（気象庁を先に、無い日は MET Norway）と、警報・注意報、気象庁の波・風の予報文"""
    out = {"days": {}, "alerts": [], "src": {}}
    j = m = None
    try:
        j = jma()
        out["src"]["jma"] = j["issued"]
        out["alerts"] = j["alerts"]
    except Exception as e:  # noqa: BLE001
        print("気象庁の予報を取れませんでした:", e)
    try:
        m = met()
        out["src"]["met"] = m["updated"]
    except Exception as e:  # noqa: BLE001
        print("MET Norway の予報を取れませんでした:", e)
    keys = sorted(set((j or {}).get("days", {}).keys()) | set((m or {}).get("days", {}).keys()))
    for k in keys:
        a = (j or {}).get("days", {}).get(k, {})
        b = (m or {}).get("days", {}).get(k, {})
        x = {}
        if a.get("wx"):
            x["wx"], x["wxs"] = a["wx"], "jma"
        elif b.get("wx"):
            x["wx"], x["wxs"] = b["wx"], "met"
        if "tmin" in a or "tmax" in a:
            x["tmin"], x["tmax"], x["ts"] = a.get("tmin"), a.get("tmax"), "jma"
        elif "tmin" in b:
            x["tmin"], x["tmax"], x["ts"] = b["tmin"], b["tmax"], "met"
        if b.get("t"):
            x["t"] = b["t"]
        if a.get("wave"):
            x["jwave"] = a["wave"]
        if a.get("wind"):
            x["jwind"] = a["wind"]
        if x:
            out["days"][k] = x
    return out if out["src"] else None
