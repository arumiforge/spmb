---
id: 101
name: beranda-kelas
kind: iso
class: hero
group: beranda
viewbox: 0 0 1280 800
files: img/iso/beranda/beranda-kelas.svg
replaces: 050
batch: iso-beranda
status: open
---

# 101 — beranda-kelas (classroom)

## Purpose

Learning together: a bright, tidy classroom where children from different backgrounds study side by side.

## Where it is used

Public home `/` (`Beranda` page, hero slideshow), through `<Art name="beranda/beranda-kelas" />`. The heading and buttons sit in HTML on the left at 1280 px and above the art at 360 px; the art never carries text. One of up to five default slides; a school may replace slides with its own photos.

Shown full width (about 340 px) at 360 px; 560–680 px wide beside the heading at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/beranda/beranda-kelas.svg` | SVG, class `hero`, `viewBox="0 0 1280 800"`, ≤ 60 KB minified | `resources/img/iso/beranda/beranda-kelas.svg` |

Root element `class="iso-101"`, ids prefixed `iso-101-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- A cut-away classroom (floor plate plus two walls, the front walls removed) seen from the isometric angle.
- Three rows of two-seat desks; five faceless students sitting, two of them leaning towards one shared book.
- A teacher (ustadzah) standing beside a blank board on the back wall; a window with a view of a plant.
- A bookshelf in the right corner; a wall clock with no numbers.
- Leave the area above the left wall calm.

## Figures

Five students (mixed skin tones; boys in peci, girls in jilbab), one ustadzah. Faceless.

## Colour (tokens, style guide §5)

Brand: the board frame, the desk tops of two desks, the teacher's folder. Neutrals: walls, floor, chairs. Leaf: plant in the window. Gold: the clock rim.

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on `#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

- Writing on the board (blank only)
- Maps, flags or posters with text
- Everything in style guide §2 (respect) and §3 ("Never"); any text, letters or numbers

## Prompt

```
3D isometric vector illustration on a strict 2:1 isometric grid (floor tile 32 x 16 units), no
perspective, vertical edges vertical, parallel edges parallel. Clean geometric shapes with gently rounded
corners on furniture and figures. Flat shading with exactly three tones per solid: top face light, left
face mid, right face dark; light always from the top left. Soft flat contact shadows under objects, offset
to the bottom right. No outlines (or one thin ink outline only where the brief says so), no textures, no
grain, no noise, no brush strokes, at most one soft two-stop gradient on a large face. The scene stands on
its own floor plate floating on a transparent background, nothing cropped. Colours only from the SPMB art
tokens: brand shades for the key objects, warm neutrals for most surfaces, leaf greens for plants, one
small gold accent. Calm, tidy, welcoming Indonesian santri school life. Figures, when asked for, are simple
and faceless (a plain rounded head with no eyes, nose or mouth), children 4 heads tall and adults 5 heads
tall, modest dress: boys in baju koko or white shirt with black peci and sarung or long trousers, girls in
long dresses with a jilbab. Absolutely no text, letters, numbers, Arabic script, calligraphy, logos,
emblems, flags or signs with writing anywhere.

One SVG serves light and dark pages: every colour is a var(--art-*) token with its light fallback, so the
app can swap neutrals, leaf greens, gold, navy, ink and shadow for their dark values. Check the art on a
white page (#FFFFFF) and on a very dark navy page (#111827) with the dark tokens: the floor plate and the
outer shapes must stay clearly visible on both, with no near-white outer edge on the light page, no
near-black outer edge on the dark page, and no glow, halo or light rim.

Wide landscape scene. A cut-away isometric classroom (floor and two walls) with three rows of desks, five faceless students in uniform (boys in black peci and white shirts, girls in jilbab and long skirts) sitting and sharing a book, a faceless ustadzah in jilbab standing beside a blank board, a window with a plant, a bookshelf and a wall clock without numbers. Tidy, bright, calm.
```

## Alt text (Indonesian, used in the app)

Murid-murid belajar bersama di kelas bersama ibu guru.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 101` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
