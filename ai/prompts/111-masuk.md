---
id: 111
name: masuk
kind: iso
class: page
group: halaman
viewbox: 0 0 960 720
files: img/iso/halaman/masuk.svg
replaces: 003
batch: iso-halaman
status: open
---

# 111 — masuk (staff sign-in)

## Purpose

Calm and trustworthy for staff signing in; hints at security without being scary.

## Where it is used

Staff sign-in `/masuk` (AuthLayout side panel). Through `<Art name="halaman/masuk" />` beside the page heading (above it at 360 px); the heading and text are HTML.

Shown 280 px wide above the heading at 360 px; 360–480 px beside the heading at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/halaman/masuk.svg` | SVG, class `page`, `viewBox="0 0 960 720"`, ≤ 40 KB minified | `resources/img/iso/halaman/masuk.svg` |

Root element `class="iso-111"`, ids prefixed `iso-111-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- A small school office block cut away to show a desk with a monitor (blocks), a closed cabinet and a key rack.
- A brand-coloured padlock slab standing beside the desk, closed, friendly and rounded.
- A plant and a window.

## Figures

None.

## Colour (tokens, style guide §5)

Brand: padlock, monitor screen. Neutrals: office. Leaf: plant. Gold: the padlock shackle.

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

A cut-away school office with a desk and monitor showing blocks, a closed filing cabinet, a key rack with two plain keys, and a rounded friendly padlock standing beside the desk. A plant by the window.
```

## Alt text (Indonesian, used in the app)

Ruang kantor sekolah dengan gembok yang terkunci rapi.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 111` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
