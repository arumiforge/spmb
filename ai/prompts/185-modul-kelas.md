---
id: 185
name: modul-kelas
kind: iso
class: module
group: modul
viewbox: 0 0 640 480
files: img/iso/modul/modul-kelas.svg
replaces: —
batch: iso-modul
status: open
---

# 185 — modul-kelas (classes (Jenis kelas, D-115, stage 4))

## Purpose

Art for the new module: classes (Jenis kelas, D-115, stage 4). Used as the module's empty state and on its guide page; calm and inviting, never about money stress, grades as judgement or private data.

## Where it is used

Dashboard → Pengaturan → Kelas before any class type is added, inside the `EmptyState` kit (`<EmptyState art="modul/modul-kelas" …>`); also on the module's page in `/panduan`. Centred above an HTML heading, one sentence and a button.

Shown 180 px wide at 360 px; 240–280 px at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/modul/modul-kelas.svg` | SVG, class `module`, `viewBox="0 0 640 480"`, ≤ 25 KB minified | `resources/img/iso/modul/modul-kelas.svg` |

Root element `class="iso-185"`, ids prefixed `iso-185-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- Two small classroom blocks side by side on one plate (as in 105, but without a chosen marker), one with a small bookshelf for the Tahfidz-like class and one with desks visible through the window.
- Objects and places only, on a small floor plate, centred with about 15 % empty margin; must read at 180 px.

## Figures

None.

## Colour (tokens, style guide §5)

Brand: the one key object (three tones). Neutrals: plate and the rest. Leaf: plants if any. Gold: one small detail.

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on `#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

- Numbers, amounts, currency signs or grades
- App logos
- Anything an empty state (141–170) already shows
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

Small isometric vignette on a floor plate, centred: two small classroom blocks side by side on one plate (as in 105, but without a chosen marker), one with a small bookshelf for the Tahfidz-like class and one with desks visible through the window.
```

## Alt text (Indonesian, used in the app)

Dua bangunan kelas yang berbeda.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 185` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
- [ ] Reads at 180 px
- [ ] No amounts, scores or personal data suggested anywhere
