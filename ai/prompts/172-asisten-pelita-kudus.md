---
id: 172
name: asisten-pelita-kudus
kind: iso
class: icon
group: asisten
viewbox: 0 0 256 256
files: img/iso/asisten/asisten-pelita-kudus.svg
replaces: 074
batch: iso-asisten
status: open
---

# 172 — asisten-pelita-kudus (Asisten avatar (client pack, Kudus))

## Purpose

The first client's own version (SMP NU Al Ma'ruf Kudus): the pelita of 171 standing on a small carved wooden base in the style of Kudus gebyok woodcarving, so the assistant feels local. Client-specific.

## Where it is used

Same places as 171, for this school only. Installed by the coordinator into `clients/smp-nu-al-maruf-kudus/branding/asisten.svg` (loaded by `spmb:branding`), never as generic art.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/asisten/asisten-pelita-kudus.svg` | SVG, class `icon`, `viewBox="0 0 256 256"`, ≤ 6 KB minified | `clients/smp-nu-al-maruf-kudus/branding/asisten.svg` |

Root element `class="iso-172"`, ids prefixed `iso-172-` (style guide §6).

## Composition

- The 171 lamp unchanged, standing on a small isometric wooden base whose sides show simple stepped, geometric carving (flat bands, no figures, no script).

## Figures

None.

## Colour (tokens, style guide §5)

Brand: lamp body. Neutrals: wooden base (three wood tones from the neutral scale). Gold: the flame.

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on `#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

- Any school logo or name
- Figurative carving or script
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

Single isometric object icon: the same small clay oil lamp as brief 171 standing on a small carved wooden base with simple stepped geometric carving in the spirit of Kudus gebyok woodwork, on a soft contact shadow.
```

## Alt text (Indonesian, used in the app)

Asisten pelita di atas alas ukiran kayu.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 172` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
- [ ] The lamp is identical to 171
