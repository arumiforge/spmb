---
id: 104
name: beranda-asrama
kind: iso
class: hero
group: beranda
viewbox: 0 0 1280 800
files: img/iso/beranda/beranda-asrama.svg
replaces: —
batch: iso-beranda
status: open
---

# 104 — beranda-asrama (boarding house and mosque (Tahfidz))

## Purpose

For schools with a Tahfidz or boarding class: the boarding house and its calm daily rhythm, with the mosque as a respectful background building.

## Where it is used

Public home `/` (`Beranda` page, hero slideshow), through `<Art name="beranda/beranda-asrama" />`. The heading and buttons sit in HTML on the left at 1280 px and above the art at 360 px; the art never carries text. One of up to five default slides; a school may replace slides with its own photos. Shown for schools that offer a Tahfidz or boarding class (setting).

Shown full width (about 340 px) at 360 px; 560–680 px wide beside the heading at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/beranda/beranda-asrama.svg` | SVG, class `hero`, `viewBox="0 0 1280 800"`, ≤ 60 KB minified | `resources/img/iso/beranda/beranda-asrama.svg` |

Root element `class="iso-104"`, ids prefixed `iso-104-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- A two-storey boarding house (asrama) with a long veranda in the foreground, on a floor plate.
- A small mosque with a modest dome far behind on the right, partly hidden by trees, smaller than the asrama.
- Two faceless students walking along the veranda carrying closed books held at chest height.
- A clothes line with sarung and towels (flat colours), sandals neatly lined up at the door, a well-kept garden.

## Figures

Two students (boys in peci and sarung, or two girls in jilbab; not mixed). Faceless.

## Colour (tokens, style guide §5)

Brand: asrama roof and doors. Neutrals: walls, veranda, path. Leaf: trees and garden. Gold: the small dome finial (no crescent).

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on `#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

- A crescent or star on the dome
- Figures in prayer
- The mosque in front or larger than the asrama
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

Wide landscape scene. A two-storey boarding house with a long veranda in the foreground, two faceless students walking along it holding closed books at chest height, sandals lined up by the doors, a clothes line with plain sarung and towels, a tidy garden. Far behind on the right, partly hidden by trees, a small simple mosque with a modest dome and no symbol on top. Peaceful morning.
```

## Alt text (Indonesian, used in the app)

Asrama santri dengan masjid kecil di kejauhan.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 104` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
- [ ] The mosque is small, in the background, with no symbol on the dome
