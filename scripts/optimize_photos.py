"""
Ham fotograflari (photos-raw/<ulke>/<sehir>/*.jpg) optimize eder.

Cikti:
  public/media/<ulke>/<sehir>/<ad>-<genislik>.webp   (640, 1280, 2200 px)
  database/photos.json                               (manifest: boyut, tarih, GPS, renk, keskinlik, blur)

Kullanim (venv ile):
  C:\\Users\\kayag\\Desktop\\venv\\Scripts\\python.exe scripts\\optimize_photos.py
Zaten islenmis dosyalar atlanir; yeni fotograf eklemek icin tekrar calistirmak yeterli.
"""
import base64
import io
import json
import sys
from concurrent.futures import ProcessPoolExecutor
from pathlib import Path

import numpy as np
from PIL import ExifTags, Image, ImageOps

ROOT = Path(__file__).resolve().parent.parent
RAW = ROOT / "photos-raw"
OUT = ROOT / "public" / "media"
MANIFEST = ROOT / "database" / "photos.json"
WIDTHS = (640, 1280, 2200)
QUALITY = 80
EXTS = {".jpg", ".jpeg", ".png"}


def gps_to_deg(value, ref):
    d, m, s = (float(x) for x in value)
    deg = d + m / 60 + s / 3600
    return -deg if ref in ("S", "W") else deg


def read_exif(img):
    info = {"taken": None, "lat": None, "lng": None}
    try:
        exif = img.getexif()
        sub = exif.get_ifd(0x8769)
        dt = sub.get(36867) or exif.get(306)
        if dt:
            info["taken"] = str(dt).replace(":", "-", 2)
        gps = exif.get_ifd(0x8825)
        if gps and 2 in gps and 4 in gps:
            info["lat"] = round(gps_to_deg(gps[2], gps.get(1, "N")), 6)
            info["lng"] = round(gps_to_deg(gps[4], gps.get(3, "E")), 6)
    except Exception:
        pass
    return info


def analyse(img):
    """Keskinlik, parlaklik, ortalama renk, kucuk blur placeholder."""
    small = img.copy()
    small.thumbnail((256, 256))
    gray = np.asarray(small.convert("L"), dtype=np.float32)
    gx = np.diff(gray, axis=1)
    gy = np.diff(gray, axis=0)
    sharp = float(gx.var() + gy.var())
    bright = float(gray.mean())
    contrast = float(gray.std())
    rgb = np.asarray(small.convert("RGB"), dtype=np.float32).reshape(-1, 3).mean(axis=0)
    tiny = img.copy()
    tiny.thumbnail((24, 24))
    buf = io.BytesIO()
    tiny.save(buf, "WEBP", quality=30)
    return {
        "sharpness": round(sharp, 1),
        "brightness": round(bright, 1),
        "contrast": round(contrast, 1),
        "color": "#%02x%02x%02x" % tuple(int(c) for c in rgb),
        "blur": "data:image/webp;base64," + base64.b64encode(buf.getvalue()).decode(),
    }


def process(path_str):
    path = Path(path_str)
    country, city = path.relative_to(RAW).parts[:2]
    name = path.stem.lower().replace(" ", "-")
    dest = OUT / country / city
    dest.mkdir(parents=True, exist_ok=True)
    with Image.open(path) as im:
        exif = read_exif(im)
        img = ImageOps.exif_transpose(im).convert("RGB")
    w, h = img.size
    made = []
    for tw in WIDTHS:
        if tw > w and made:  # buyutme yapma (en az bir boyut uret)
            continue
        target = dest / f"{name}-{tw}.webp"
        made.append(tw)
        if target.exists():
            continue
        th = round(h * min(tw, w) / w)
        out = img.resize((min(tw, w), th), Image.LANCZOS)
        out.save(target, "WEBP", quality=QUALITY, method=5)
    rec = {
        "id": f"{country}/{city}/{name}",
        "country": country,
        "city": city,
        "file": name,
        "widths": made,
        "width": w,
        "height": h,
        "orientation": "landscape" if w > h else "portrait" if h > w else "square",
        **exif,
        **analyse(img),
    }
    return rec


def main():
    files = sorted(p for p in RAW.rglob("*") if p.suffix.lower() in EXTS and not p.parts[len(RAW.parts)].startswith("_"))
    print(f"{len(files)} fotograf isleniyor...")
    MANIFEST.parent.mkdir(parents=True, exist_ok=True)
    records = []
    with ProcessPoolExecutor() as ex:
        for i, rec in enumerate(ex.map(process, map(str, files), chunksize=4), 1):
            records.append(rec)
            if i % 50 == 0:
                print(f"  {i}/{len(files)}")
    MANIFEST.write_text(json.dumps(records, ensure_ascii=False, indent=1), encoding="utf-8")
    print(f"Bitti. Manifest: {MANIFEST}")


if __name__ == "__main__":
    sys.exit(main())
