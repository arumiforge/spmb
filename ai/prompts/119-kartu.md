---
id: 119
name: kartu
kind: iso
class: page
group: halaman
viewbox: 0 0 960 720
files: img/iso/halaman/kartu.svg
replaces: 026
batch: iso-halaman
status: open
---

# 119 — kartu (registration card)

## Purpose

The registration card is something to be proud of and to bring on test day.

## Where it is used

Public `/cek-status/kartu` and Pengaturan → Kartu. Through `<Art name="halaman/kartu" />` beside the page heading (above it at 360 px); the heading and text are HTML.

Shown 280 px wide above the heading at 360 px; 360–480 px beside the heading at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/halaman/kartu.svg` | SVG, class `page`, `viewBox="0 0 960 720"`, ≤ 40 KB minified | `resources/img/iso/halaman/kartu.svg` |

Root element `class="iso-119"`, ids prefixed `iso-119-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- A registration card slab on a lanyard hanging from a small stand; blank lines, an empty photo square, a QR-like block pattern that is clearly abstract (a 3×3 grid of squares).
- A small school bag below it.

## Figures

None.

## Colour (tokens, style guide §5)

Brand: card header band, lanyard. Neutrals: card body. Gold: the lanyard clip.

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

A registration card with a header band, blank lines, an empty photo square and an abstract 3 by 3 block grid, hanging on a lanyard from a small stand, with a school bag below.
```

## Alt text (Indonesian, used in the app)

Kartu pendaftaran tergantung di tali leher.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 119` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
- [ ] The block grid cannot be read as a real QR code
