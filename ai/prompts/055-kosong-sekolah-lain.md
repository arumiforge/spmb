---
id: 055
name: kosong-sekolah-lain
kind: painting
area: state
generate: square 1024x1024
background: transparent
variants: light, hijau
batch: kosong-states
status: superseded
---

> Status: superseded by [150](150-kosong-sekolah-lain.md) (D-135, isometric). Kept for history.

# 055 — kosong-sekolah-lain

## Purpose

A painting for one specific empty state: a finished wooden jigsaw puzzle with the last piece just clicked in.

**Condition:** No applicant typed a school outside the list: every school is matched (a good moment).

## Where it is used

Dashboard → Referensi → Sekolah lain (`app/Modules/Referensi/Views/sekolah_lain/index.php`), in `partials/empty_state` (`'image' => 'state/kosong-sekolah-lain'`). Shown about 160–240 px wide, centred above a short heading, one sentence and sometimes a button (all HTML). Installed trimmed to the subject, longest side ≤ 480 px, budget ≤ 70 KB. Shown as delivered on light and dark pages (no plate behind it, D-083), so it gets no `-dark` copy.

## Composition

- A finished wooden jigsaw puzzle with the last piece just clicked in.
- Small, simple vignette centred with about 15 % empty margin; must read at 160 px.

## Characters (cast in `ai/style-guide.md`)

- None.

## Setting and props

- A small square wooden jigsaw tray, all pieces in place, showing a simple painted scene of a hill and a tree in sage and sand.
- The last piece, medium blue sky, just set in place; two tiny soft sparkles.
- No loose pieces left.

## Colour and light

Sand and sage puzzle, warm wood tray. Blue accent: the last piece.

## Avoid

- Sad, stressed or broken things; red; warning signs
- Anything another empty state already shows (see the list in `ai/README.md`)
- A hand (010 uses one)
- Building blocks (010)
- Everything in the style guide: "Respect for religious elements", "Never" and "Rules for every painting"

## Prompt

```
Hand-painted storybook illustration in soft gouache and watercolour, visible gentle brush texture,
slightly uneven painted edges, light paper grain inside the painted areas. Stylised friendly characters
with simple rounded faces, small dot eyes, rosy cheeks and simplified hands, like a modern Indonesian
children's educational book. Not photorealistic, not semi-realistic, not 3D, not CGI, no glossy shading,
no anime. Warm muted palette: cream, warm sand, slate grey, muted sage and leaf greens, a deep pesantren
green, soft terracotta and a touch of soft gold, with ONE small accent in medium blue #2563EB. Soft even
morning light. Modest Indonesian Muslim school life: girls in kerudung, boys in black peci. Absolutely no
text, letters, numbers, Arabic script, calligraphy, logos, emblems, flags, signatures or watermarks anywhere.

Real transparent background (true alpha): no white, paper or colour background, no glow, no halo, no
drawn checkerboard. The painting must read on a white page and on a very dark navy page (#111827) alike:
give every shape a soft painted outline in soft charcoal, keep the outer edges mid-toned (neither
near-white nor near-black) and do not add a light rim.

Square image. Small simple vignette, centred, generous empty margin, calm and friendly. A small square wooden jigsaw puzzle tray with every piece in place, the puzzle showing a simple painted hill and tree in sage and sand; the last piece, a bit of medium-blue sky, has just been set in, with two tiny soft sparkles. No loose pieces, no hands.
```

Variant: green accent (style guide §9) only. No dark variant (D-083).

## Files

| Variant | Master | Installed (`ai/generated/install/img/…`) |
| --- | --- | --- |
| light | `ai/generated/kosong-sekolah-lain.webp` | `state/kosong-sekolah-lain.webp` |
| hijau | `ai/generated/kosong-sekolah-lain-hijau.webp` | `state/kosong-sekolah-lain-hijau.webp` |

## Alt text (Indonesian, used in the view)

Puzzle kayu yang sudah tersusun lengkap.

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py 055` passes
- [ ] No text, letters, numbers, Arabic-like marks, emblems or flags anywhere (zoom in on screens, papers, cards and boards)
- [ ] Real transparency; no checkerboard, paper texture, colour wash, glow or halo outside the subject
- [ ] Reads on `#FFFFFF` and on `#111827` (look at both in the demo or a screenshot); edges neither glow nor disappear
- [ ] Blue accent only on the elements named in "Colour and light"; the `-hijau` copy changes only those
- [ ] Clearly different from every other empty state (004, 005, 009, 010, 028–034 and 052–071); the scene matches its condition
- [ ] Reads at 160 px
