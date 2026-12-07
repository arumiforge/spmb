---
id: 133
name: gangguan-sistem
kind: iso
class: state
group: status
viewbox: 0 0 640 512
files: img/iso/status/gangguan-sistem.svg
replaces: 008
batch: iso-status
status: open
---

# 133 — gangguan-sistem (500 "Ada gangguan di sistem")

## Purpose

Reassure: a small problem is being fixed; nothing is lost.

## Where it is used

Error page 500 (public and dashboard). Through `<Art name="status/gangguan-sistem" />`, centred above an HTML heading, one sentence and a button.

Shown 220 px wide at 360 px; 280–320 px at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/status/gangguan-sistem.svg` | SVG, class `state`, `viewBox="0 0 640 512"`, ≤ 20 KB minified | `resources/img/iso/status/gangguan-sistem.svg` |

Root element `class="iso-133"`, ids prefixed `iso-133-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- A server cabinet block with its side panel open, a toolbox in front and a wrench resting on it; a small potted plant beside.
- Small scene on its own floor plate, centred with about 15 % empty margin; must read at 220 px.

## Figures

None.

## Colour (tokens, style guide §5)

Brand: cabinet front lights (small squares). Neutrals: most surfaces. Leaf: plants if any. Gold: one small detail.

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on `#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

- Red, warning triangles, crosses, broken or sad things
- Anything another state or empty state shows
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

Compact isometric scene on a floor plate, centred: a server cabinet block with its side panel open, a toolbox in front and a wrench resting on it; a small potted plant beside.
```

## Alt text (Indonesian, used in the app)

Lemari server yang sedang diperbaiki.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 133` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
- [ ] Reads at 220 px
- [ ] Clearly different from every other state (132–140) and empty state (141–170)
