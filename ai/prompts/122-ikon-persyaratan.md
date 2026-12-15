---
id: 122
name: ikon-persyaratan
kind: iso
class: icon
group: ikon
viewbox: 0 0 256 256
files: img/iso/ikon/ikon-persyaratan.svg
replaces: 036
batch: iso-ikon
status: generated
---

# 122 — ikon-persyaratan (feature icon: Persyaratan (what to prepare))

## Purpose

An isometric object icon for "Persyaratan (what to prepare)", readable at 48 px.

## Where it is used

Home info card and the "Lihat Persyaratan" button (public home, stage 7), through `<Art name="ikon/ikon-persyaratan" />` next to HTML text, inside a card with the CSS hover lift. Shown 48–96 px. Never on a tinted tile or circle (D-070).

Shown 48–64 px at 360 px; 64–96 px at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/ikon/ikon-persyaratan.svg` | SVG, class `icon`, `viewBox="0 0 256 256"`, ≤ 6 KB minified | `resources/img/iso/ikon/ikon-persyaratan.svg` |

Root element `class="iso-122"`, ids prefixed `iso-122-` (style guide §6).

## Composition

- A clipboard with a checklist of three lines and three tick boxes, two ticked.
- One object standing on its own soft contact shadow, no floor plate, centred with about 10 % margin.
- Bold, simple shapes: no detail smaller than 4 units.

## Figures

None.

## Colour (tokens, style guide §5)

Brand: the clipboard (three tones). Neutrals: the rest. Gold: one small detail at most. An outline in `--art-ink` or `currentColor` (1.5 units) is allowed for this class.

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on `#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

- Any app or brand logo
- A circle, tile or square behind the object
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

Single isometric object icon, centred, on transparency: a clipboard with a checklist of three lines and three tick boxes, two ticked. Standing on a soft contact shadow, bold simple shapes that read at 48 pixels.
```

## Alt text (Indonesian, used in the app)

Daftar persyaratan.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 122` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
- [ ] Reads at 48 px
- [ ] The ten icons look like one set (same angle, scale, light and shadow)
