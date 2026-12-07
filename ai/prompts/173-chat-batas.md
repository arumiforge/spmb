---
id: 173
name: chat-batas
kind: iso
class: state
group: asisten
viewbox: 0 0 640 512
files: img/iso/asisten/chat-batas.svg
replaces: 075
batch: iso-asisten
status: open
---

# 173 — chat-batas (chat limit reached)

## Purpose

Shown when a visitor has used all questions for today (or the site's daily total is used): friendly, not a refusal; the HTML below invites them to continue on WhatsApp.

## Where it is used

Inside the chat widget panel, centred above one sentence and a "Lanjut lewat WhatsApp" button; shown 120–160 px wide. Through `<Art name="asisten/chat-batas" />`.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/asisten/chat-batas.svg` | SVG, class `state`, `viewBox="0 0 640 512"`, ≤ 20 KB minified | `resources/img/iso/asisten/chat-batas.svg` |

Root element `class="iso-173"`, ids prefixed `iso-173-` (style guide §6). WebP fallback only as style guide §6 allows.

## Composition

- The pelita of 171 resting on a small table with its flame lowered, beside a phone with a speech bubble rising from it.
- Small floor plate, centred, about 15 % margin.

## Figures

None.

## Colour (tokens, style guide §5)

Brand: lamp body, bubble. Neutrals: table, phone. Gold: the small flame.

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on `#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

- App logos
- A sleeping face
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

Compact isometric scene on a floor plate: the small clay oil lamp from brief 171 resting on a little table with its flame turned low, and beside it a phone with a speech bubble rising from the screen.
```

## Alt text (Indonesian, used in the app)

Pelita beristirahat di samping ponsel dengan balon pesan.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 173` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
- [ ] Reads at 120 px
