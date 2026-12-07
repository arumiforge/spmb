---
id: 100
name: beranda-gerbang
kind: iso
class: hero
group: beranda
viewbox: 0 0 1280 800
files: img/iso/beranda/beranda-gerbang.svg
replaces: 001, 019
batch: iso-beranda
status: open
---

# 100 — beranda-gerbang (school gate and courtyard)

## Purpose

The first thing families see: a friendly madrasah school opening its gate in the morning, saying "registering here is easy and you are welcome".

## Where it is used

Public home `/` (`Beranda` page, hero slideshow), through `<Art name="beranda/beranda-gerbang" />`. The heading and buttons sit in HTML on the left at 1280 px and above the art at 360 px; the art never carries text. One of up to five default slides; a school may replace slides with its own photos.

Shown full width (about 340 px) at 360 px; 560–680 px wide beside the heading at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/beranda/beranda-gerbang.svg` | SVG, class `hero`, `viewBox="0 0 1280 800"`, ≤ 60 KB minified | `resources/img/iso/beranda/beranda-gerbang.svg` |

Root element `class="iso-100"`, ids prefixed `iso-100-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- A school gate with two pillars and an open arch (brand roof cap) on the left third, leading into a tiled courtyard.
- A two-storey school building with a brand-coloured tiled roof along the back, a veranda with arches on the ground floor.
- Two frangipani trees and a mango tree; potted plants along the veranda.
- Four small faceless figures walking in: a mother in jilbab with a girl, a father in peci with a boy, all heading to the gate.
- The whole scene on one large floor plate; the top-left corner stays calm (sky is transparent, no clouds needed).

## Figures

Four faceless figures: mother (jilbab, long dress) with daughter (jilbab, long dress); father (peci, koko, trousers) with son (peci, white shirt, navy trousers). Mixed skin tones.

## Colour (tokens, style guide §5)

Brand: roofs and the gate cap (top 300, left 500, right 700). Neutrals: walls, courtyard tiles, floor plate. Leaf: trees and pots. Gold: one small lamp at the gate.

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on `#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

- Signboards, banners or a school name over the gate
- A flag on a flagpole
- A recognisable real building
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

Wide landscape scene. An Indonesian madrasah-style school in the morning seen from the classic isometric angle: an open gate with two pillars and an arched cap on the left, a tiled courtyard, a two-storey school building with arched veranda and tiled roof along the back, frangipani and mango trees, potted plants. A mother in jilbab holding her daughter's hand and a father in peci with his son walk through the gate. The whole scene stands on one thick floor plate floating on transparency.
```

## Alt text (Indonesian, used in the app)

Gerbang sekolah terbuka dengan keluarga yang datang untuk mendaftar.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 100` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
