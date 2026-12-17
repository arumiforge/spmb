---
id: 103
name: beranda-meja-pendaftaran
kind: iso
class: hero
group: beranda
viewbox: 0 0 1280 800
files: img/iso/beranda/beranda-meja-pendaftaran.svg
replaces: 021, 051
batch: iso-beranda
status: open
---

# 103 — beranda-meja-pendaftaran (family at the registration desk)

## Purpose

Registering is a friendly meeting: a family is welcomed at the school's registration desk.

## Where it is used

Public home `/` (`Beranda` page, hero slideshow), through `<Art name="beranda/beranda-meja-pendaftaran" />`. The heading and buttons sit in HTML on the left at 1280 px and above the art at 360 px; the art never carries text. One of up to five default slides; a school may replace slides with its own photos.

Shown full width (about 340 px) at 360 px; 560–680 px wide beside the heading at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/beranda/beranda-meja-pendaftaran.svg` | SVG, class `hero`, `viewBox="0 0 1280 800"`, ≤ 60 KB minified | `resources/img/iso/beranda/beranda-meja-pendaftaran.svg` |

Root element `class="iso-103"`, ids prefixed `iso-103-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- An outdoor registration desk under a small canopy (brand roof) in a schoolyard corner.
- A faceless staff member (ustadzah) behind the desk with a laptop showing only blocks; a folder and a small stack of forms.
- A family in front: grandmother, father and a boy; the boy holds a brand-coloured folder.
- Two chairs, a potted plant, part of the school wall behind with one arched window.

## Figures

Staff (ustadzah); grandmother, father, boy. Faceless, mixed skin tones. No contact between the staff member and the father.

## Colour (tokens, style guide §5)

Brand: canopy roof, the boy's folder, the laptop screen. Neutrals: desk, wall, floor plate. Leaf: plant. Gold: a small bell on the desk.

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on `#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

- Readable papers or screens
- Money or payment on the desk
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

Wide landscape scene. A registration desk under a small canopy in a school yard corner, a faceless ustadzah in jilbab behind the desk with a laptop showing only coloured blocks, forms and a folder. In front of the desk a faceless grandmother in a long jilbab, a father in peci and batik-like shirt (two flat stripe bands) and a boy in peci holding a folder. Two chairs, a potted plant, a wall with an arched window.
```

## Alt text (Indonesian, used in the app)

Keluarga datang ke meja pendaftaran dan disambut petugas sekolah.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 103` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
