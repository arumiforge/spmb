---
id: 121
name: bagikan-umum
kind: iso
class: share
group: halaman
viewbox: 0 0 1200 630
files: img/iso/halaman/bagikan-umum.svg, img/share/bagikan-umum-iso.png, img/share/bagikan-umum-iso.webp
replaces: 035
batch: iso-halaman
status: open
---

# 121 — bagikan-umum (share image (link previews))

## Purpose

Default link-preview image for schools without their own: warm, generic, clearly about school admission.

## Where it is used

Open Graph / social preview (`og:image`) of every public page when the school has not uploaded a share image. Shown by chat apps at 1200 × 630, often cropped to a square in the centre.

Shown 280 px wide above the heading at 360 px; 360–480 px beside the heading at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/halaman/bagikan-umum.svg` | SVG, class `share`, `viewBox="0 0 1200 630"`, ≤ 60 KB minified | `resources/img/iso/halaman/bagikan-umum.svg` |
| `img/share/bagikan-umum-iso.png` | PNG 1200 × 630, ≤ 200 KB | `public/assets/img/share/bagikan-umum-iso.png` |
| `img/share/bagikan-umum-iso.webp` | WEBP 1200 × 630, ≤ 200 KB | `public/assets/img/share/bagikan-umum-iso.webp` |

Root element `class="iso-121"`, ids prefixed `iso-121-` (style guide §6).

## Composition

- Use a simplified version of the 100 scene (gate, courtyard, school building) centred, on one floor plate.
- Brand-tinted flat background colour field (`--art-brand-50` rectangle filling the whole viewBox) so the preview is not transparent.
- Keep everything important inside the central 630 × 630 square.

## Figures

Two small faceless families (as 100).

## Colour (tokens, style guide §5)

Background: brand 50. Brand: roofs, gate cap. Neutrals: walls. Leaf: trees. Gold: one lamp.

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

Landscape 1200 by 630 image with a full flat pale brand-coloured background. Centred, a simplified isometric school gate and courtyard with a school building behind, trees, and two small faceless families walking in. All important parts inside the central square.
```

## Alt text (Indonesian, used in the app)

Sekolah dengan gerbang terbuka menyambut keluarga.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 121` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
- [ ] PNG and WebP are exactly 1200 × 630 and ≤ 200 KB, rendered from the SVG with the default blue brand
- [ ] Still clear when cropped to the central square
