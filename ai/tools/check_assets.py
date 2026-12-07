#!/usr/bin/env python3
"""Check delivered SPMB visual assets against their briefs.

Usage (from the repository root):
    python3 ai/tools/check_assets.py            # every brief with status "generated"
    python3 ai/tools/check_assets.py 015 019    # only these brief IDs, whatever their status
    python3 ai/tools/check_assets.py --all      # every brief that is not "done" or "superseded"

Isometric briefs (kind: iso, from 100 on, D-135) are checked against ai/style-guide.md sections 5-6:
class budget, viewBox on the 2:1 grid, scoped colour classes with --art-* variables, id prefixes,
forbidden elements, two-stop gradients and the WebP fallback.

Needs Python 3.9+ and Pillow (pip install pillow) for the WebP/JPEG checks.
Exit code 1 when any check fails.
"""

from __future__ import annotations

import re
import sys
import xml.etree.ElementTree as ET
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
AI = ROOT / "ai"
GEN = AI / "generated"
INSTALL = GEN / "install"

# Longest side (px) and budget (KB) of installed paintings; see ai/style-guide.md → Sizes and budgets.
AREAS = {
    "hero": (1100, 220),
    "section": (800, 140),
    "guide": (1000, 180),
    "state": (480, 70),
    "share": (1200, 180),
    "ikon": (512, 60),
    "langkah": (640, 90),
}
# From this brief on, new paintings read on light and dark pages and get no -dark copies (D-083).
FIRST_WITHOUT_DARK = 36
SVG_BUDGET_KB = {"pola": 4, "pemisah": 3, "tombol": 6, "memuat": 4}
SVG_DEFAULT_KB = 6
SUFFIX = {"light": "", "dark": "-dark", "hijau": "-hijau", "dark-hijau": "-dark-hijau"}
FORBIDDEN_SVG_TAGS = {"text", "script", "foreignObject", "image", "style-import", "font", "tspan", "textPath"}

# Isometric SVG classes (D-135): viewBox (width, height) and minified budget in KB; style guide section 6.
ISO_CLASSES = {
    "hero": ((1280, 800), 60),
    "page": ((960, 720), 40),
    "step": ((640, 480), 25),
    "module": ((640, 480), 25),
    "state": ((640, 512), 20),
    "empty": ((480, 384), 15),
    "icon": ((256, 256), 6),
    "share": ((1200, 630), 60),
}
ISO_SHARE_RASTER_KB = 200
ISO_TOKENS = re.compile(
    r"--art-(?:brand-(?:50|[1-9]00)|neutral-(?:50|[1-9]00)|leaf-[357]00|gold|navy|skin-[1-4]|ink|shadow)"
)
ISO_FORBIDDEN = FORBIDDEN_SVG_TAGS | {"filter", "animate", "animateTransform", "animateMotion", "set"}
COLOUR_PROPS = ("fill", "stroke", "stop-color", "color", "flood-color", "lighting-color")

failures: list[str] = []
passes = 0


def fail(brief: str, msg: str) -> None:
    failures.append(f"FAIL {brief}: {msg}")


def ok() -> None:
    global passes
    passes += 1


def front_matter(path: Path) -> dict[str, str]:
    text = path.read_text(encoding="utf-8")
    m = re.match(r"---\n(.*?)\n---\n", text, re.S)
    data: dict[str, str] = {}
    if not m:
        return data
    for line in m.group(1).splitlines():
        line = line.split("#", 1)[0].rstrip()
        if ":" in line:
            key, value = line.split(":", 1)
            data[key.strip()] = value.strip()
    return data


def check_raster(brief: str, path: Path, width: int | None, budget_kb: int, alpha: bool, height: int | None = None, longest: int | None = None) -> tuple[int, int] | None:
    if not path.is_file():
        fail(brief, f"missing {path.relative_to(ROOT)}")
        return None
    try:
        from PIL import Image
    except ImportError:
        fail(brief, "Pillow is not installed (pip install pillow)")
        return None
    with Image.open(path) as img:
        rel = path.relative_to(ROOT)
        if width and img.width != width:
            fail(brief, f"{rel} is {img.width} px wide, expected {width}")
        if height and img.height != height:
            fail(brief, f"{rel} is {img.height} px high, expected {height}")
        if longest and max(img.size) > longest:
            fail(brief, f"{rel} is {img.width}×{img.height}, longest side must be ≤ {longest}")
        size = img.size
        if alpha:
            if "A" not in img.getbands():
                fail(brief, f"{rel} has no alpha channel (transparent background expected)")
            else:
                a = img.getchannel("A")
                corners = [a.getpixel((0, 0)), a.getpixel((img.width - 1, 0)), a.getpixel((0, img.height - 1)), a.getpixel((img.width - 1, img.height - 1))]
                if max(corners) > 8:
                    fail(brief, f"{rel} corners are not transparent (painted background or checkerboard?)")
    kb = path.stat().st_size / 1024
    if kb > budget_kb:
        fail(brief, f"{path.relative_to(ROOT)} is {kb:.0f} KB, budget {budget_kb} KB")
    ok()
    return size


def check_painting(brief: str, fm: dict[str, str]) -> None:
    name, area = fm.get("name", ""), fm.get("area", "")
    if area not in AREAS:
        fail(brief, f"unknown area '{area}'")
        return
    limit, budget = AREAS[area]
    sizes: dict[str, tuple[int, int]] = {}
    transparent = fm.get("background", "transparent") == "transparent"
    variants = [v.strip() for v in fm.get("variants", "light").split(",") if v.strip()]
    if brief.isdigit() and int(brief) >= FIRST_WITHOUT_DARK:
        if any(v.startswith("dark") for v in variants):
            fail(brief, "new paintings have no dark variant (D-083); use 'variants: light, hijau'")
            variants = [v for v in variants if not v.startswith("dark")]
        if not transparent:
            fail(brief, "new paintings are delivered on real transparency (D-083)")
    for v in variants:
        if v not in SUFFIX:
            fail(brief, f"unknown variant '{v}'")
            continue
        file = name + SUFFIX[v]
        need_alpha = transparent or v.startswith("dark")
        master = GEN / f"{file}.webp"
        if not master.is_file():
            fail(brief, f"missing master {master.relative_to(ROOT)}")
        if area == "share":
            check_raster(brief, INSTALL / "img" / area / f"{file}.webp", 1200, budget, False, 630)
            check_raster(brief, INSTALL / "img" / area / f"{file}.jpg", 1200, budget, False, 630)
        else:
            size = check_raster(brief, INSTALL / "img" / area / f"{file}.webp", None, budget, need_alpha, longest=limit)
            if size:
                sizes[v] = size
    if len(set(sizes.values())) > 1:
        fail(brief, f"variants differ in size {sizes}; use one crop box for all variants")


def check_svg(brief: str, path: Path) -> None:
    rel = path.relative_to(ROOT)
    raw = path.read_text(encoding="utf-8")
    try:
        root = ET.fromstring(raw)
    except ET.ParseError as e:
        fail(brief, f"{rel} is not valid XML: {e}")
        return
    if root.get("viewBox") is None:
        fail(brief, f"{rel} has no viewBox")
    for el in root.iter():
        tag = el.tag.split("}", 1)[-1]
        if tag in FORBIDDEN_SVG_TAGS:
            fail(brief, f"{rel} contains <{tag}>")
        for key, value in el.attrib.items():
            k = key.split("}", 1)[-1]
            if k.lower().startswith("on"):
                fail(brief, f"{rel} has an event handler '{k}'")
            if k == "href" and not value.startswith("#"):
                fail(brief, f"{rel} references an external resource '{value}'")
    if re.search(r"@import|url\((?!#)", raw):
        fail(brief, f"{rel} loads an external resource")
    is_mask = path.parent.name in {"pola", "pemisah", "tombol"} or path.stem == "memuat-kecil"
    if is_mask:
        colours = set(re.findall(r"#[0-9a-fA-F]{3,6}\b", raw)) - {"#000", "#000000"}
        if colours or "currentColor" in raw:
            fail(brief, f"{rel} is a mask and may only use #000 (found {', '.join(sorted(colours)) or 'currentColor'})")
    kind = path.parent.name
    budget = SVG_BUDGET_KB.get(kind, SVG_DEFAULT_KB)
    kb = path.stat().st_size / 1024
    if kb > budget:
        fail(brief, f"{rel} is {kb:.1f} KB, budget {budget} KB")
    if "@keyframes" in raw or "<animate" in raw:
        if "prefers-reduced-motion" not in raw:
            fail(brief, f"{rel} animates without a prefers-reduced-motion rule")
    ok()


def check_css(brief: str, path: Path) -> None:
    rel = path.relative_to(ROOT)
    css = path.read_text(encoding="utf-8")
    body = re.sub(r"/\*.*?\*/", "", css, flags=re.S)
    if "@layer components" not in body:
        fail(brief, f"{rel} is not wrapped in @layer components")
    if "@apply" in body:
        fail(brief, f"{rel} uses @apply (plain CSS only)")
    if re.search(r"text-transform\s*:\s*uppercase", body):
        fail(brief, f"{rel} uses uppercase text (no eyebrows, D-070)")
    if re.search(r"border-(top|left|right|inline-start|inline-end)(-width)?\s*:\s*([2-9]|\d{2,})px", body):
        fail(brief, f"{rel} has a thick top/side border (no accent borders, D-070)")
    if re.search(r"(animation|transition)\s*:", body) and "prefers-reduced-motion" not in body:
        fail(brief, f"{rel} animates without a prefers-reduced-motion rule")
    if re.search(r"mask(-image)?\s*:", body) and "-webkit-mask" not in body:
        fail(brief, f"{rel} uses mask without the -webkit-mask fallback")
    if re.search(r"https?://|@import", body):
        fail(brief, f"{rel} loads an external resource")
    for colour in re.findall(r"#(?:2563eb|005c2f)\b", body, re.I):
        fail(brief, f"{rel} hard-codes a brand colour {colour}; use var(--color-primary-*)")
    ok()


def check_svg_brief(brief: str, fm: dict[str, str]) -> None:
    files = [f.strip() for f in fm.get("files", "").split(",") if f.strip()]
    if not files:
        fail(brief, "brief lists no files")
    for f in files:
        path = INSTALL / f
        if not path.is_file():
            fail(brief, f"missing {path.relative_to(ROOT)}")
        elif path.suffix == ".svg":
            check_svg(brief, path)
        elif path.suffix == ".css":
            check_css(brief, path)
    if not (GEN / "demo" / "index.html").is_file():
        fail(brief, "missing ai/generated/demo/index.html")


def iso_colour_ok(value: str, allow_current: bool) -> bool:
    v = value.strip()
    if v in {"none", "transparent", "inherit"} or v.startswith("url(#"):
        return True
    if v == "currentColor":
        return allow_current
    m = re.fullmatch(r"var\(\s*(--[\w-]+)\s*,\s*#[0-9a-fA-F]{3,8}\s*\)", v)
    return bool(m and ISO_TOKENS.fullmatch(m.group(1)))


def check_iso_svg(brief: str, path: Path, cls: str) -> None:
    rel = path.relative_to(ROOT)
    raw = path.read_text(encoding="utf-8")
    try:
        root = ET.fromstring(raw)
    except ET.ParseError as e:
        fail(brief, f"{rel} is not valid XML: {e}")
        return
    (want_w, want_h), budget = ISO_CLASSES[cls]
    vb = (root.get("viewBox") or "").replace(",", " ").split()
    if len(vb) != 4:
        fail(brief, f"{rel} has no valid viewBox")
    else:
        x, y, w, h = (float(n) for n in vb)
        if (x, y) != (0, 0):
            fail(brief, f"{rel} viewBox must start at 0 0")
        if (w, h) != (want_w, want_h):
            fail(brief, f"{rel} viewBox is {w:g}x{h:g}, class '{cls}' uses {want_w}x{want_h}")
        if cls != "share" and (w % 32 or h % 16):
            fail(brief, f"{rel} viewBox {w:g}x{h:g} is off the 2:1 grid (width multiple of 32, height of 16)")
    if root.get("width") or root.get("height"):
        fail(brief, f"{rel} has width/height attributes; the app sizes the art")
    scope = f"iso-{brief}"
    if scope not in (root.get("class") or "").split():
        fail(brief, f"{rel} root element needs class=\"{scope}\"")
    allow_current = cls == "icon"
    for el in root.iter():
        tag = el.tag.split("}", 1)[-1]
        if tag in ISO_FORBIDDEN:
            fail(brief, f"{rel} contains <{tag}>")
        if tag in {"linearGradient", "radialGradient"}:
            stops = [c for c in el if c.tag.split("}", 1)[-1] == "stop"]
            if len(stops) > 2:
                fail(brief, f"{rel} has a gradient with {len(stops)} stops (two at most)")
        for key, value in el.attrib.items():
            k = key.split("}", 1)[-1]
            if k.lower().startswith("on"):
                fail(brief, f"{rel} has an event handler '{k}'")
            if k == "href" and not value.startswith("#"):
                fail(brief, f"{rel} references an external resource '{value}'")
            if k == "id" and not value.startswith(f"{scope}-"):
                fail(brief, f"{rel} id '{value}' must start with '{scope}-'")
            if k in COLOUR_PROPS and not iso_colour_ok(value, allow_current):
                fail(brief, f"{rel} <{tag} {k}=\"{value}\"> must use a scoped class or var(--art-*,#fallback)")
            if k == "style":
                for prop, val in re.findall(r"([\w-]+)\s*:\s*([^;]+)", value):
                    if prop in COLOUR_PROPS and not iso_colour_ok(val, allow_current):
                        fail(brief, f"{rel} inline style {prop}:{val.strip()} is not an --art-* token")
    css = "".join(("".join(s.itertext())) for s in root.iter() if s.tag.split("}", 1)[-1] == "style")
    css = re.sub(r"/\*.*?\*/", "", css, flags=re.S)
    for selectors, body in re.findall(r"([^{}]+)\{([^{}]*)\}", css):
        for sel in selectors.split(","):
            if not sel.strip().startswith(f".{scope}"):
                fail(brief, f"{rel} style selector '{sel.strip()}' must start with '.{scope}'")
        for prop, val in re.findall(r"([\w-]+)\s*:\s*([^;]+)", body):
            if prop in COLOUR_PROPS and not iso_colour_ok(val, allow_current):
                fail(brief, f"{rel} style {prop}:{val.strip()} is not an --art-* token")
    if re.search(r"@import|@keyframes|animation\s*:|transition\s*:|url\((?!#)", raw):
        fail(brief, f"{rel} has motion or an external resource (art has no motion)")
    bare = re.sub(r"var\([^()]*\)", "", raw)
    if re.search(r"#[0-9a-fA-F]{3,8}\b(?![\w-])", re.sub(r"(href|id)=\"[^\"]*\"|url\(#[^)]*\)", "", bare)):
        fail(brief, f"{rel} has a hard-coded colour outside var(--art-*,#fallback)")
    kb = path.stat().st_size / 1024
    if kb > budget:
        webp = path.with_suffix(".webp")
        if cls in {"icon", "share"} or not webp.is_file():
            fail(brief, f"{rel} is {kb:.1f} KB, budget {budget} KB (class '{cls}')")
        else:
            limit = min(2 * want_w, 1600)
            for f in (webp, path.with_name(path.stem + "-hijau.webp")):
                check_raster(brief, f, None, 3 * budget, True, longest=limit)
    ok()


def check_iso_brief(brief: str, fm: dict[str, str]) -> None:
    cls = fm.get("class", "")
    if cls not in ISO_CLASSES:
        fail(brief, f"unknown iso class '{cls}' (one of {', '.join(ISO_CLASSES)})")
        return
    files = [f.strip() for f in fm.get("files", "").split(",") if f.strip()]
    if not files:
        fail(brief, "brief lists no files")
    for f in files:
        path = INSTALL / f
        if not path.is_file():
            fail(brief, f"missing {path.relative_to(ROOT)}")
        elif path.suffix == ".svg":
            if not f.startswith("img/iso/"):
                fail(brief, f"{f} must live under img/iso/<group>/")
            check_iso_svg(brief, path, cls)
        elif cls == "share" and path.suffix in {".png", ".webp"}:
            check_raster(brief, path, 1200, ISO_SHARE_RASTER_KB, False, 630)
        else:
            fail(brief, f"{f}: unexpected file type for an iso brief")


def main(argv: list[str]) -> int:
    ids = [a for a in argv if a.isdigit()]
    every = "--all" in argv
    briefs = sorted((AI / "prompts").glob("[0-9][0-9][0-9]-*.md"))
    checked = 0
    for path in briefs:
        fm = front_matter(path)
        bid = fm.get("id", path.name[:3])
        status = fm.get("status", "")
        if ids and bid not in ids:
            continue
        if not ids and not (status == "generated" or (every and status not in {"done", "superseded"})):
            continue
        kind = fm.get("kind", "painting")
        checked += 1
        if kind == "painting":
            check_painting(bid, fm)
        elif kind == "svg":
            check_svg_brief(bid, fm)
        elif kind == "iso":
            check_iso_brief(bid, fm)
        else:
            print(f"skip {bid}: kind '{kind}' is checked by hand")
    for line in failures:
        print(line)
    print(f"{checked} brief(s) checked, {passes} file(s) passed, {len(failures)} failure(s)")
    return 1 if failures else 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
