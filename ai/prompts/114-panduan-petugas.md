---
id: 114
name: panduan-petugas
kind: iso
class: page
group: halaman
viewbox: 0 0 960 720
files: img/iso/halaman/panduan-petugas.svg
replaces: 011
batch: iso-halaman
status: open
---

# 114 — panduan-petugas (guide cover for staff)

## Purpose

Learning the system together, relaxed and helpful.

## Where it is used

Staff guide covers `/panduan/<peran>` (every staff role). Through `<Art name="halaman/panduan-petugas" />` beside the page heading (above it at 360 px); the heading and text are HTML.

Shown 280 px wide above the heading at 360 px; 360–480 px beside the heading at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/halaman/panduan-petugas.svg` | SVG, class `page`, `viewBox="0 0 960 720"`, ≤ 40 KB minified | `resources/img/iso/halaman/panduan-petugas.svg` |

Root element `class="iso-114"`, ids prefixed `iso-114-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- A staff room with a large wall screen showing blocks and a simple chart shape.
- Two faceless staff (an ustadz in peci, an ustadzah in jilbab) at separate desks with laptops, a small table between them.

## Figures

Ustadz and ustadzah at separate desks, faceless, no contact.

## Colour (tokens, style guide §5)

Brand: wall screen, laptops. Neutrals: room. Leaf: plant. Gold: a mug.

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

A cut-away staff room with a wall screen showing blocks and a simple bar-chart shape, a faceless ustadz in peci and a faceless ustadzah in jilbab working at two separate desks with laptops, a small table and a plant between them.
```

## Alt text (Indonesian, used in the app)

Dua petugas sekolah belajar memakai aplikasi pendaftaran.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 114` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
