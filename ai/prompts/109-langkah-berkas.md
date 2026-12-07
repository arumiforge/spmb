---
id: 109
name: langkah-berkas
kind: iso
class: step
group: langkah
viewbox: 0 0 640 480
files: img/iso/langkah/langkah-berkas.svg
replaces: 046, 048
batch: iso-beranda
status: open
---

# 109 — langkah-berkas (step 5: documents and confirmation)

## Purpose

Attaching the documents and confirming: everything is ready to send.

## Where it is used

Public registration form `/daftar` (5 steps, class first, D-115): the art beside the step heading in the stepper (`<Art name="langkah/langkah-berkas" />`), and the same art on the home page section "Cara mendaftar" when it shows the five steps. Step numbers and titles are HTML.

Shown 160 px wide at 360 px; 200–240 px at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/langkah/langkah-berkas.svg` | SVG, class `step`, `viewBox="0 0 640 480"`, ≤ 25 KB minified | `resources/img/iso/langkah/langkah-berkas.svg` |

Root element `class="iso-109"`, ids prefixed `iso-109-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- An open document folder with two sheets (blank lines) and a photo card, standing on a floor plate.
- A large check mark shape made as an isometric slab (brand) beside the folder.
- Centred, about 12 % empty margin; must read at 160 px.

## Figures

None.

## Colour (tokens, style guide §5)

Brand: the folder and the check slab. Neutrals: sheets. Gold: a small seal-like round sticker (no symbol) on the folder.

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

Square-ish scene for a small card. An open document folder with two blank sheets and a small photo card, and beside it a thick isometric check-mark slab, both on one floor plate.
```

## Alt text (Indonesian, used in the app)

Map berkas lengkap dengan tanda centang.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 109` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
- [ ] Reads at 160 px; the five steps look like one set (same plate thickness, scale and angle)
