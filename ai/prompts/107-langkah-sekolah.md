---
id: 107
name: langkah-sekolah
kind: iso
class: step
group: langkah
viewbox: 0 0 640 480
files: img/iso/langkah/langkah-sekolah.svg
replaces: —
batch: iso-beranda
status: open
---

# 107 — langkah-sekolah (step 3: the origin school)

## Purpose

Telling us which primary school or madrasah the child comes from.

## Where it is used

Public registration form `/daftar` (5 steps, class first, D-115): the art beside the step heading in the stepper (`<Art name="langkah/langkah-sekolah" />`), and the same art on the home page section "Cara mendaftar" when it shows the five steps. Step numbers and titles are HTML.

Shown 160 px wide at 360 px; 200–240 px at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/langkah/langkah-sekolah.svg` | SVG, class `step`, `viewBox="0 0 640 480"`, ≤ 25 KB minified | `resources/img/iso/langkah/langkah-sekolah.svg` |

Root element `class="iso-107"`, ids prefixed `iso-107-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- A small primary-school building (one storey, brand roof) on a floor plate, with a dotted path leading out of the right side towards the viewer.
- A small backpack at the start of the path.
- Centred, about 12 % empty margin; must read at 160 px.

## Figures

None.

## Colour (tokens, style guide §5)

Brand: school roof and the backpack. Neutrals: walls, path. Leaf: one tree. Gold: a small bell on the roof.

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on `#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

- Numbers on anything (the step number is HTML)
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

Square-ish scene for a small card. A small one-storey primary school building with a tiled roof and a tree, and a dotted path leading away from its door towards the front edge of the floor plate, where a small backpack waits.
```

## Alt text (Indonesian, used in the app)

Sekolah dasar asal dengan jalan menuju sekolah baru.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 107` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
- [ ] Reads at 160 px; the five steps look like one set (same plate thickness, scale and angle)
