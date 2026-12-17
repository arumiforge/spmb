---
id: 113
name: panduan-calon-murid
kind: iso
class: page
group: halaman
viewbox: 0 0 960 720
files: img/iso/halaman/panduan-calon-murid.svg
replaces: 012
batch: iso-halaman
status: open
---

# 113 — panduan-calon-murid (guide cover for applicants)

## Purpose

A family preparing for registration together, at ease.

## Where it is used

Guide cover `/panduan/calon-murid` (applicants and parents). Through `<Art name="halaman/panduan-calon-murid" />` beside the page heading (above it at 360 px); the heading and text are HTML.

Shown 280 px wide above the heading at 360 px; 360–480 px beside the heading at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/halaman/panduan-calon-murid.svg` | SVG, class `page`, `viewBox="0 0 960 720"`, ≤ 40 KB minified | `resources/img/iso/halaman/panduan-calon-murid.svg` |

Root element `class="iso-113"`, ids prefixed `iso-113-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- A cut-away room with a low table: a booklet (blank lines), a folder and a phone.
- A faceless father in peci and his son sitting at the table, the father pointing at the booklet.

## Figures

Father and son, faceless.

## Colour (tokens, style guide §5)

Brand: booklet cover, folder. Neutrals: room. Leaf: plant. Gold: a lamp.

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on `#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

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

A cut-away room with a low table holding a closed guide booklet, a folder and a phone; a faceless father in peci and his son sit at it, the father pointing at the booklet. A plant and a lamp.
```

## Alt text (Indonesian, used in the app)

Ayah dan anak membaca panduan pendaftaran bersama.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 113` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
