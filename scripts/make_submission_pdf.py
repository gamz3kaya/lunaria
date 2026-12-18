r"""
Creates the PDF to upload to Moodle ("Term paper - project"): name, subject, academic year and the website link.
One A4 page in the look of the site (dark, amber accent, the author's own photographs).

  C:\Users\kayag\Desktop\venv\Scripts\python.exe scripts\make_submission_pdf.py "https://www.example.com" "Name Surname" [student-id]
"""
import io
import json
import sys
from pathlib import Path

import numpy as np
import pymupdf
from PIL import Image

if len(sys.argv) < 3:
    sys.exit('Usage: make_submission_pdf.py <website-url> "<Name Surname>" [student-id]')
url, name = sys.argv[1], sys.argv[2]
sid = sys.argv[3] if len(sys.argv) > 3 else ""
shown_url = url.replace("https://", "").replace("http://", "").rstrip("/")

ROOT = Path(__file__).resolve().parent.parent
MEDIA = ROOT / "public" / "media"
FONTS = Path(r"C:\Windows\Fonts")

BG, INK, ACCENT = (0.031, 0.031, 0.039), (0.945, 0.92, 0.878), (0.914, 0.655, 0.353)
MUTED, LINE = (0.62, 0.60, 0.57), (0.2, 0.2, 0.22)

doc = pymupdf.open()
page = doc.new_page(width=595, height=842)
W, H = page.rect.width, page.rect.height
page.draw_rect(page.rect, fill=BG, color=None)


# ---------- fonts (Arial + Georgia italic from Windows; falls back to the built-in Helvetica) ----------
def load(fontname, file, fallback):
    p = FONTS / file
    if p.exists():
        page.insert_font(fontname=fontname, fontfile=str(p))
        return fontname, pymupdf.Font(fontfile=str(p))
    return fallback, pymupdf.Font(fallback)


F_REG, M_REG = load("ar", "arial.ttf", "helv")
F_BOLD, M_BOLD = load("arb", "arialbd.ttf", "hebo")
F_SERIF, M_SERIF = load("geoi", "georgiai.ttf", "tiit")


def width(model, s, size, spacing=0.0):
    return model.text_length(s, fontsize=size) + spacing * len(s)


def put(x, y, s, fn, model, size, color, spacing=0.0):
    """Draw text at baseline y; spacing = extra letter spacing in pt. Returns the end x."""
    if not spacing:
        page.insert_text((x, y), s, fontname=fn, fontsize=size, color=color)
        return x + model.text_length(s, fontsize=size)
    for ch in s:
        page.insert_text((x, y), ch, fontname=fn, fontsize=size, color=color)
        x += model.text_length(ch, fontsize=size) + spacing
    return x


# ---------- photos ----------
def photo(rel, w, h, focus=(0.5, 0.5), px=2, post=None):
    """JPEG bytes of media/<rel>-1280.webp, cover-cropped to the aspect ratio w:h."""
    f = MEDIA / (rel + "-1280.webp")
    if not f.exists():
        f = MEDIA / (rel + "-640.webp")
    if not f.exists():
        return None
    im = Image.open(f).convert("RGB")
    tw, th = int(w * px * 2), int(h * px * 2)
    scale = max(tw / im.width, th / im.height)
    im = im.resize((max(1, round(im.width * scale)), max(1, round(im.height * scale))), Image.LANCZOS)
    x = round((im.width - tw) * focus[0]); y = round((im.height - th) * focus[1])
    im = im.crop((x, y, x + tw, y + th))
    if post:
        im = post(im)
    buf = io.BytesIO(); im.save(buf, "JPEG", quality=88)
    return buf.getvalue()


def hero_fade(im):
    """Bake the dark top (for the logo) and the fade into the page background (at the bottom) into the picture."""
    a = np.asarray(im, dtype=np.float32)
    t = np.linspace(0, 1, a.shape[0])[:, None, None]
    top = np.clip(1 - t / 0.42, 0, 1) * 0.72                 # darker at the very top, gone by 42 %
    bottom = np.clip((t - 0.38) / 0.62, 0, 1) ** 1.15        # fully background colour at the bottom edge
    alpha = np.clip(top + bottom, 0, 1)
    bg = np.array([c * 255 for c in BG], dtype=np.float32)[None, None, :]
    return Image.fromarray((a * (1 - alpha) + bg * alpha).astype(np.uint8))


# ---------- hero ----------
HERO_H = 372
hero = photo("czechia/prague/img_8368", W, HERO_H, focus=(0.5, 0.45), post=hero_fade)
if hero:
    page.insert_image(pymupdf.Rect(0, 0, W, HERO_H), stream=hero)

page.draw_rect(pymupdf.Rect(0, HERO_H - 3, W, HERO_H + 2), fill=BG, color=None)   # hide the JPEG edge
x = 48
x = put(x, 78, "LUNA", F_BOLD, M_BOLD, 38, INK, spacing=7)
put(x + 2, 78, "ria", F_SERIF, M_SERIF, 52, ACCENT)
put(48, 102, "TRAVEL JOURNAL   \u00b7   CITY GUIDE   \u00b7   COMMUNITY", F_BOLD, M_BOLD, 8, (0.95, 0.9, 0.82), spacing=1.6)
put(48, HERO_H - 18, "PRAHA  \u00b7  22 OCTOBER 2026", F_REG, M_REG, 7, MUTED, spacing=1.4)

# ---------- who ----------
y = 410
put(48, y, "TERM PAPER \u2014 PROJECT", F_BOLD, M_BOLD, 8.5, ACCENT, spacing=2)
put(48, y + 42, name, F_BOLD, M_BOLD, 32, INK)
if sid:
    put(48, y + 64, "Student ID  " + sid, F_REG, M_REG, 11.5, MUTED)

# ---------- facts grid ----------
gy = 506
page.draw_line((48, gy - 14), (W - 48, gy - 14), color=LINE, width=0.6)
rows = [
    [("SUBJECT", "Webdevelopment Technology"), ("ACADEMIC YEAR", "2026/2027 (winter semester)")],
    [("UNIVERSITY", "Opole University of Technology"), ("LECTURER", "Szczepan Paszkiel, Ph.D., D.Sc. (Eng.)")],
]
for r, row in enumerate(rows):
    for c, (k, v) in enumerate(row):
        cx = 48 + c * 252
        put(cx, gy + r * 50, k, F_REG, M_REG, 7, MUTED, spacing=1.6)
        put(cx, gy + r * 50 + 18, v, F_BOLD, M_BOLD, 11.5, INK)
page.draw_line((48, gy + 78), (W - 48, gy + 78), color=LINE, width=0.6)

# ---------- website button ----------
wy = 612
put(48, wy, "WEBSITE", F_BOLD, M_BOLD, 8, ACCENT, spacing=2)
label = shown_url
tw = width(M_BOLD, label, 15)
pill = pymupdf.Rect(48, wy + 12, 48 + tw + 74, wy + 56)
page.draw_rect(pill, fill=ACCENT, color=None, radius=0.5)
put(pill.x0 + 26, wy + 40, label, F_BOLD, M_BOLD, 15, (0.03, 0.03, 0.04))
put(pill.x1 - 36, wy + 40, "\u2192", F_BOLD, M_BOLD, 15, (0.03, 0.03, 0.04))
page.insert_link({"kind": pymupdf.LINK_URI, "from": pill, "uri": url})
put(pill.x1 + 18, wy + 38, "Click to open the site", F_REG, M_REG, 8.5, MUTED)

put(48, 687, "TRY IT:", F_BOLD, M_BOLD, 7.5, ACCENT, spacing=1.6)
put(92, 687, "create a free account  →  publish a travel story  →  like and comment on any photograph (open one in the Archive).", F_REG, M_REG, 8, (0.85, 0.82, 0.76))

# ---------- stats + stack ----------
try:
    n_photos = len(json.loads((ROOT / "database" / "photos.json").read_text(encoding="utf-8")))
    places = json.loads((ROOT / "content" / "places.json").read_text(encoding="utf-8"))
    n_c, n_ci = len(places["countries"]), len(places["cities"])
    stats = f"{n_c} COUNTRIES   \u00b7   {n_ci} CITIES   \u00b7   {n_photos:,} PHOTOGRAPHS"
except Exception:
    stats = "TRAVEL GUIDES   \u00b7   OWN PHOTOGRAPHS"
put(48, 703, stats, F_BOLD, M_BOLD, 8, INK, spacing=1.4)
put(48, 718, "HTML5 + CSS3   \u00b7   JavaScript   \u00b7   PHP 8 (PDO)   \u00b7   MySQL", F_REG, M_REG, 8, MUTED, spacing=1)

# ---------- photo strip ----------
tiles = [
    ("poland/krakow/img_8144", "Krak\u00f3w"), ("czechia/prague/img_8419", "Praha"), ("germany/berlin/img_8836", "Berlin"),
    ("hungary/budapest/img_9180", "Budapest"), ("austria/vienna/img_9372", "Vienna"), ("france/paris/img_9606", "Paris"),
    ("belgium/brussels/img_9727", "Brussels"), ("netherlands/amsterdam/img_9792", "Amsterdam"),
]
gap, ty, th = 6, 732, 78
tw_ = (W - 96 - gap * (len(tiles) - 1)) / len(tiles)
for i, (rel, lab) in enumerate(tiles):
    r = pymupdf.Rect(48 + i * (tw_ + gap), ty, 48 + i * (tw_ + gap) + tw_, ty + th)
    data = photo(rel, tw_, th)
    if data:
        page.insert_image(r, stream=data)
    else:
        page.draw_rect(r, fill=(0.1, 0.1, 0.12), color=None)
    put(r.x0, ty + th + 12, lab.upper(), F_REG, M_REG, 5.6, MUTED, spacing=0.8)

out = ROOT / "docs" / "submission.pdf"
out.parent.mkdir(exist_ok=True)
doc.save(out, deflate=True)
print("Created", out)
