---
id: NNN
name: <kebab-name>                      # file base name, Indonesian kebab-case
kind: iso                               # isometric SVG (D-135), checked by ai/tools/check_assets.py
class: hero | page | step | module | state | empty | icon | share   # style guide §6 (viewBox and budget)
group: beranda | langkah | halaman | ikon | status | kosong | asisten | modul
viewbox: 0 0 W H                        # the class viewBox from style guide §6
files: img/iso/<group>/<kebab-name>.svg # paths under ai/generated/install/, comma separated
replaces: <old brief IDs or —>
batch: <batch-slug>                     # pull request group, e.g. iso-kosong-1
status: open                            # open → generated (Codex) → done (Claude)
---

# NNN — <kebab-name> (<short English title>)

## Purpose

<What the viewer should feel or understand; for an empty state, the exact condition.>

## Where it is used

<Route, page and React slot (`<Art name="<group>/<name>" />` or `<EmptyState art=…>`); where the HTML text sits.>

Shown <size at 360 px>; <size at 1280 px>.

## Files

| File (`ai/generated/install/…`) | Format | Installed by Claude to |
| --- | --- | --- |
| `img/iso/<group>/<name>.svg` | SVG, class `<class>`, `viewBox="0 0 W H"`, ≤ <budget> KB minified | `resources/img/iso/<group>/<name>.svg` |

Root element `class="iso-NNN"`, ids prefixed `iso-NNN-` (style guide §6).

## Composition

- <Objects, places, layout, empty area, smallest size it must read at.>

## Figures

<Faceless figures and their dress (style guide §4), or "None.">

## Colour (tokens, style guide §5)

<Which objects take the brand scale, neutrals, leaf greens; where the one gold accent goes.>

## Light and dark

One SVG for both: every colour is a scoped class with `var(--art-…,#fallback)`. Check it in the demo on
`#FFFFFF` with the light tokens and on `#111827` with the dark tokens, brand blue `#2563EB` and green `#005C2F`.

## Avoid

- <Things specific to this art>
- Everything in style guide §2 (respect) and §3 ("Never"); any text, letters or numbers

## Prompt

```
<base prompt block, style guide §10, unchanged>

<dark-variant block, style guide §11, unchanged>

<one self-contained paragraph: shape, composition, objects, figures, mood>
```

## Alt text (Indonesian, used in the app)

<One short plain sentence. No "Gambar …" or "Ilustrasi …". Decorative art gets `aria-hidden="true"` instead.>

## Acceptance checks

- [ ] `python3 ai/tools/check_assets.py NNN` passes
- [ ] Style guide §12 checklist done
- [ ] Composition as above, nothing added; no text, letters or emblems anywhere
- [ ] <brief-specific checks>
