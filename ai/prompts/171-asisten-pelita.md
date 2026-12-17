---
id: 171
name: asisten-pelita
kind: iso
class: icon
group: asisten
viewbox: 0 0 256 256
files: img/iso/asisten/asisten-pelita.svg
replaces: 073
batch: iso-asisten
status: open
---

# 171 — asisten-pelita (Asisten avatar (generic))

## Purpose

The face of the automatic assistant ("Tanya Asisten", D-110): a friendly traditional oil lamp (pelita), the light of knowledge, so visitors see at once it is a helper and not a person. Generic for every school.

## Where it is used

Public chat widget (Asisten) on every public page: launcher button (48–56 px), widget header (40 px), beside answers (28–32 px), welcome panel (120–160 px). Through `<Art name="asisten/asisten-pelita" />`.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/asisten/asisten-pelita.svg` | SVG, class `icon`, `viewBox="0 0 256 256"`, ≤ 6 KB minified | `resources/img/iso/asisten/asisten-pelita.svg` |

Root element `class="iso-171"`, ids prefixed `iso-171-` (style guide §6).

## Composition

- A small isometric clay oil lamp (pelita) with a rounded body, a spout and a small flame shape, standing on a soft shadow.
- No base plate; must read at 28 px.

## Figures

None.

## Colour (tokens, style guide §5)

Brand: lamp body. Neutrals: spout rim. Gold: the flame (the one accent).

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on `#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

- A face on the lamp
- Arabic-style ornaments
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

Single isometric object icon: a small traditional clay oil lamp with a rounded body, a short spout and a calm flame, on a soft contact shadow, bold simple shapes that read at 28 pixels.
```

## Alt text (Indonesian, used in the app)

Asisten pelita.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 171` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
- [ ] Reads at 28 px; the flame stays a calm shape, not fire
