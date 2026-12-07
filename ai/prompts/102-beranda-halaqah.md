---
id: 102
name: beranda-halaqah
kind: iso
class: hero
group: beranda
viewbox: 0 0 1280 800
files: img/iso/beranda/beranda-halaqah.svg
replaces: 020
batch: iso-beranda
status: open
---

# 102 — beranda-halaqah (Qur'an study circle)

## Purpose

The santri tradition of learning with a teacher: a small, calm study circle on a school veranda.

## Where it is used

Public home `/` (`Beranda` page, hero slideshow), through `<Art name="beranda/beranda-halaqah" />`. The heading and buttons sit in HTML on the left at 1280 px and above the art at 360 px; the art never carries text. One of up to five default slides; a school may replace slides with its own photos.

Shown full width (about 340 px) at 360 px; 560–680 px wide beside the heading at 1280 px.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/beranda/beranda-halaqah.svg` | SVG, class `hero`, `viewBox="0 0 1280 800"`, ≤ 60 KB minified | `resources/img/iso/beranda/beranda-halaqah.svg` |

Root element `class="iso-102"`, ids prefixed `iso-102-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- A raised wooden veranda (pendopo-like, four posts, a pyramid roof in brand colour) on a floor plate.
- A faceless ustadz sitting cross-legged at the back; five faceless students sitting in a half circle on a mat.
- Each student has a small wooden rehal (book stand) with a closed book on it; nothing on the floor.
- Shoes neatly lined up on the step outside the veranda; a potted plant on each side.

## Figures

One ustadz, five students (boys and girls on separate sides of the half circle). Faceless.

## Colour (tokens, style guide §5)

Brand: roof and the mat border. Neutrals: wood, posts, rehal. Leaf: plants. Gold: one small hanging lamp.

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on `#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

- Open books with visible pages or any script
- Books on the floor, near feet or shoes
- Figures in prayer or hands raised in du'a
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

Wide landscape scene. An open wooden veranda with four posts and a pyramid roof on a floor plate. A faceless ustadz in white peci and koko sits cross-legged at the back facing five faceless students sitting in a half circle on a mat; boys in peci and sarung, girls in jilbab and long dresses, with a gap between the boys' side and the girls' side. Each has a small wooden book stand (rehal) with a closed book resting on it. Shoes stand in a neat row on the step outside. A small hanging lamp.
```

## Alt text (Indonesian, used in the app)

Santri belajar mengaji bersama ustaz di serambi sekolah.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 102` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
- [ ] Every book is closed and rests on a rehal; none on the floor or near shoes
