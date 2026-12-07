# Visual identity and style guide (isometric, D-135)

Every visual asset in SPMB (scene art, step art, page art, feature icons, empty and error states, patterns,
dividers, special buttons, the loader) is made by **Codex** from the briefs in [`prompts/`](prompts/).
Claude writes the briefs and installs the results (D-073). Codex starts with [CODEX.md](CODEX.md), which
points here.

**The art style is 3D isometric vector art (D-135).** It replaces the painted storybook style of briefs
001–079 completely: those briefs are superseded and kept for history only, and no painting is ever mixed
with the new style on a page. New art comes from briefs **100 onwards**. The SVG kit 013–018 and 049
(accent, dark variant, patterns, dividers, special buttons, loader) is kept and reviewed against this guide.

Read this whole page before making anything. Then read the brief. Sections 1 and 2 (identity and respect)
are unchanged from the earlier guide and always win; where they say "painting" or "painted", read "art" and
"drawn".

## 1. Identity (D-073)

The product feels **santri, Islamic, Nahdlatul Ulama, Indonesian and Bhinneka Tunggal Ika**: warm,
calm, respectful and welcoming to every family. Think of a well-kept madrasah or pesantren school
in the morning, where children from many backgrounds learn together.

| Theme | What it looks like in our art |
| --- | --- |
| Santri | Students in school uniform with peci (boys) and kerudung/jilbab (girls); on pesantren scenes boys in sarung and baju koko, girls in long skirts and kerudung; studying together on a veranda (serambi), shoes neatly lined up outside, a wooden low table (dampar), a closed book on a wooden book stand (rehal) |
| Islamic | Modest clothing, gentle manners (salim to a teacher or parent, greeting with a smile), a small musholla or a simple dome far in the background of an outdoor scene, arches and geometric screens in architecture |
| Nahdlatul Ulama | Green as the home colour of the art, batik and sarung in daily life, the tradition of learning with teachers (ustadz/ustadzah, kiai) — shown through people and places, **never** through the NU emblem |
| Indonesian | Tropical light, tiled roofs, frangipani and mango trees, banana leaves, rattan and bamboo, kawung and other textile motifs, warung-style benches, rice fields or hills far away |
| Bhinneka | Families and students from many regions and skin tones (see the cast); different kerudung styles; different batik and woven cloth patterns; a grandparent, parents and children of different ages and builds, a child with glasses — all together, nobody singled out |

**White label.** Every asset must suit any school using SPMB. School logos, names, mottos and the LP
Ma'arif NU logo are shown by the app from settings and the client pack (`clients/<school>/`); they are
**never** painted or drawn into generic art. The logos in `clients/smp-nu-al-maruf-kudus/originals/`
are for reference only (colour mood), not for copying.

## 2. Respect for religious elements (strict)

Many families will see, print and save these images. Treat religious content with care:

- **No Arabic script or calligraphy** in any asset: no Qur'an verses, no *lafaz Allah* or the name of the
  Prophet ﷺ, no *basmalah*, no *kalimat tauhid*, not even as a faint texture. Books, boards and screens show
  only abstract lines and blocks.
- **The mushaf is never decoration.** If a scene shows studying the Qur'an, the book is closed or seen from
  the side with no readable pages, it rests on a rehal or is held at chest height — never on the floor,
  never under other objects, never near feet or shoes.
- **No figures in prayer** (standing in salat, ruku', sujud) and no hands raised in du'a as ornament.
  Prayer is worship, not a pose for a web page.
- **No mosque or dome silhouettes in patterns, dividers, buttons, loaders or anything printed.** Patterns
  are purely geometric or botanical. A mosque may appear only as a small, respectful background building
  in a painted outdoor scene, and only when the brief allows it.
- **Nothing sacred on things that are thrown away or stepped on**: registration cards, PDFs, printed
  pages and floor-level scenes use only geometric and botanical motifs.
- **No organisation symbols**: no NU emblem (globe, rope, nine stars), no arrangement of nine stars, no
  party colours or flags, no national flag or Garuda.
- **No stereotypes**: no "traditional costume parade" where each child wears a different regional outfit;
  diversity shows through faces, skin, hair and everyday clothing. No caricatured features. Adults look
  dignified; kiai and ustadz are calm and kind, not comic.
- **Modesty**: girls and women in kerudung and loose clothing covering arms and legs; boys and men in
  shirts with sleeves and long trousers or sarung. No physical contact between unrelated adult men and
  women (a mother may hold her son's hand; a father his daughter's).
- **No disability or assistive devices (D-089)**: no wheelchairs, hearing aids, walking canes, crutches,
  white canes, prosthetics, sign-language poses or ramps shown as a subject. Diversity shows through regions,
  skin tones, ages, builds, kerudung styles and everyday clothing (glasses are fine).
- Tone: calm and welcoming. No stress, tears, punishment, exams pictured as scary, or anything broken.

If a brief seems to need something on this list, choose the calmer option and mention it in the PR.

## 3. Look: 3D isometric vector

- **Projection: 2:1 isometric grid.** Floor lines run at about 26.57° (two units across, one unit up), the
  classic "isometric" look of vector art (the plan's "30°" means this look; the 2:1 grid keeps edges crisp).
  Vertical edges stay vertical. **No perspective**, no vanishing points, no fish-eye: parallel edges stay
  parallel everywhere in the image.
- **Grid unit.** One floor tile is a rhombus **32 × 16** in viewBox units (one metre in a scene). Corner
  points sit on the half grid (x multiple of 16, y multiple of 8) wherever possible; small details may use
  one-decimal coordinates.
- **Light from the top left, always.** Every solid has three face tones: **top = light**, **left = mid**,
  **right = dark** (see the colour steps in section 5). Never swap them inside one image.
- **Clean geometric shapes**: boxes, prisms, cylinders, rounded slabs, simple arches; rounded corners
  (radius about 2–4 units) on furniture and figures, sharp corners on buildings. Few, large shapes beat many
  small ones.
- **Soft contact shadows**: a flat rhombus or ellipse under each object in `--art-shadow` at 10–18 %
  opacity, offset towards the bottom right. A shadow may use one soft two-stop radial gradient (shadow
  colour → transparent). No drop shadows, no blur filters.
- **Outlines**: none by default. If a brief needs them (small icons), one thin outline colour
  (`--art-ink`, 1–1.5 units) for the whole image.
- **Gradients**: none, except one soft two-stop linear gradient on a large face (a wall, the ground plate)
  and the shadow gradient above. Never more than two stops.
- **No textures, no noise, no grain, no patterns inside faces.** Batik and sarung show at most two or three
  flat stripe bands, never a drawn motif.
- **Composition**: each scene stands on its own **floor plate** (a thick isometric slab or a cut-out piece of
  ground), floating on transparency, with nothing cropped by the viewBox edge. Leave the empty area the brief
  asks for really empty.
- **No text anywhere**: no letters, numbers, Arabic script, logos, signs with writing. Screens, papers,
  boards and cards show only flat blocks and lines.
- **Never**: realistic rendering, photo textures, clay or glossy plastic 3D, CGI lighting, painted brush
  strokes, anime, flat 2D clip-art without depth, lens blur.

## 4. Figures: places and simple faceless santri figures

Scenes show **places first**, with a few **simple faceless figures** where the brief asks for people. Icons,
step art, empty states and error states show objects and places only, unless the brief names a figure.

- **Never a face with features**: the head is one plain rounded shape in a skin tone, with no eyes, mouth,
  nose, eyebrows or cheeks. Expression comes from posture (a turned head, a raised hand, walking together).
- **Same proportions in every image**: children about 4 heads tall, adults about 5 heads tall; round heads,
  simple cylinder-like bodies, mitten hands (no fingers), short block feet. Figures follow the grid: they
  stand on floor tiles and turn in the two isometric directions only.
- **Modest dress**: boys in baju koko (collarless shirt) or a white school shirt, **black or navy peci**, and
  a sarung or long trousers; girls in a **long dress or long skirt with a jilbab** framing the face and
  covering the neck; women likewise; men in koko or a long-sleeved shirt with peci. Uniform scenes use white
  shirts with navy (`--art-navy`) trousers or skirts.
- **Bhinneka**: mix the four skin tones (`--art-skin-1…4`), heights and builds, jilbab colours and shirt
  colours across a scene; a grandparent with a parent and child; glasses are fine. Never a regional costume
  parade, never someone singled out.
- **Cast (for variety, never written in an image)**: the earlier cast stays as a reference for who appears:
  Aisyah, Nurul (glasses), Raka, Fajar, Daeng Arif (applicants); Ibu Sari, Pak Hadi, Mak Ijah, Pak Rahmat
  (families); Bu Nur, Pak Budi (staff); Kiai Mansur (elder teacher, white peci and koko, dark sarung, always
  with dignity, usually in the background). Draw them as faceless figures with their clothing colours and
  skin tones.
- Respect rules (section 2) apply in full: no figures in prayer, the mushaf closed on a rehal or held at
  chest height, no contact between unrelated adult men and women, no assistive devices.

## 5. Colour

### Tokens

Art never hard-codes a colour. Every fill and stroke is a CSS variable from this table, written with its
light fallback so the file still looks right when opened on its own:
`var(--art-brand-500,#3B82F6)`. The app defines the variables in `resources/css/art.css` (written by
Claude at install), the light set on `:root` and the dark set under `.dark`. The brand scale follows the
school's colour from settings (`--art-brand-N: var(--color-primary-N)`), so every school gets its own art
(white label, D-075). Fallbacks use the default brand, blue.

| Token | Use | Light (fallback) | Dark |
| --- | --- | --- | --- |
| `--art-brand-50` … `--art-brand-900` | the brand colour: roofs, doors, folders, screens, uniforms of objects, one or two key objects per scene | 50 `#EFF6FF`, 100 `#DBEAFE`, 200 `#BFDBFE`, 300 `#93C5FD`, 400 `#60A5FA`, 500 `#3B82F6`, 600 `#2563EB`, 700 `#1D4ED8`, 800 `#1E40AF`, 900 `#1E3A8A` | same variables (the app maps them to the school's scale) |
| `--art-neutral-50` … `--art-neutral-900` | warm neutrals: walls, floors, furniture, paper, floor plates | 50 `#FAF8F4`, 100 `#F3EFE7`, 200 `#E7E0D2`, 300 `#D6CBB6`, 400 `#B9AA8E`, 500 `#968770`, 600 `#776A57`, 700 `#5B5143`, 800 `#3F3830`, 900 `#29241F` | 50 `#E8E2D6`, 100 `#D9D1C2`, 200 `#C2B8A5`, 300 `#A39883`, 400 `#857A67`, 500 `#6B6152`, 600 `#554D41`, 700 `#423B32`, 800 `#312C26`, 900 `#221F1B` |
| `--art-leaf-300`, `--art-leaf-500`, `--art-leaf-700` | plants and trees only (not brand) | `#9CB79A`, `#4F8A5B`, `#2F5D46` | `#86A384`, `#457A50`, `#28503C` |
| `--art-gold` | the **one** gold accent per image (a lamp, a star sticker, a bell, a sun glint) | `#D9B45A` | `#E2C273` |
| `--art-navy` | uniform trousers and skirts, peci | `#1E2A4A` | `#2A3A63` |
| `--art-skin-1` … `--art-skin-4` | skin, light to dark | `#F1C9A5`, `#D9A47A`, `#B57A52`, `#7E5236` | same |
| `--art-ink` | the single outline colour, when a brief allows outlines | `#334155` | `#0F172A` |
| `--art-shadow` | contact shadows (with opacity) | `#1F2937` | `#000000` |

- **Three face tones**: take three steps of one scale: top = light step, left = +200, right = +400 (for
  example brand top 300, left 500, right 700; neutral top 100, left 300, right 500). Stay inside one scale
  per solid.
- **Balance**: warm neutrals carry most of the image, the brand scale marks the important objects, leaf
  greens for plants, **one** gold accent. No other hues, no rainbow, no neon.
- **Light and dark**: one SVG serves both pages. On dark pages the app swaps the neutral, leaf, gold, navy,
  ink and shadow tokens; the brand scale stays. Light page `#FFFFFF`, dark page `#111827` (`.dark` class on
  `<html>`). The art must read on both: the floor plate and the outer shapes keep enough contrast against
  both page colours (no near-white outer edge on light pages, no near-black one on dark pages), no glow or
  halo. Section 11 is the prompt block for this.
- **White-label check**: the demo page switches the brand between blue `#2563EB` and green `#005C2F`; the art
  must look right with both, and with any other brand colour (the scale is derived with `color-mix()`).

## 6. Format: SVG with colour tokens

- **Hand-built SVG geometry.** Codex may use an image model for a private concept sketch, but the delivered
  file is drawn as SVG code (no tracing of raster images, no embedded bitmaps).
- Root element: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 W H" class="iso-NNN">` where NNN is the
  brief ID. **No `width`/`height` attributes** (the app sizes the art). `viewBox` starts at `0 0`; `W` is a
  multiple of 32 and `H` a multiple of 16 (the grid), as the class table below fixes per class.
- **Colours by classes in one scoped `<style>`**: the SVG is inlined into the page by the app's `Art`
  component, so every selector starts with the root class: `.iso-141 .n1{fill:var(--art-neutral-100,#F3EFE7)}`.
  Short class names: `b0`…`b9` brand 50…900, `n0`…`n9` neutral, `l3 l5 l7` leaf, `g` gold, `u` navy,
  `s1`…`s4` skin, `k` ink, `sh` shadow. Allowed colour values: `var(--art-…,#hex)`, `none`, `transparent`,
  `url(#…)`; icons (class `icon`) may also use `currentColor` for the outline. No bare hex colour anywhere
  else (not in attributes, not outside `var()`).
- **ids** start with `iso-NNN-` (several SVGs share one page).
- **Forbidden**: `<text>`, `<tspan>`, `<textPath>`, `<script>`, `<foreignObject>`, `<image>`, `<filter>`,
  external `href`, `@import`, fonts, event handlers, animation (`<animate…>`, `@keyframes`, `animation`,
  `transition`), gradients with more than two stops.
- **Minified** (svgo default preset with `removeViewBox` off, or by hand), one-decimal coordinates at most.
- **Budget per class, minified**, and the viewBox each class uses:

| Class | Used for | viewBox | Budget |
| --- | --- | --- | --- |
| `hero` | home scenes (100–104) | `0 0 1280 800` | ≤ 60 KB |
| `page` | page art beside a heading, guide covers (110–120) | `0 0 960 720` | ≤ 40 KB |
| `step` | form steps (105–109) | `0 0 640 480` | ≤ 25 KB |
| `module` | new-module art (174–185) | `0 0 640 480` | ≤ 25 KB |
| `state` | errors and states (132–140), chat limit (173) | `0 0 640 512` | ≤ 20 KB |
| `empty` | empty states (141–170) | `0 0 480 384` | ≤ 15 KB |
| `icon` | feature icons (122–131), Asisten avatars (171–172) | `0 0 256 256` | ≤ 6 KB |
| `share` | link-preview image (121) | `0 0 1200 630` (exempt from the grid rule) | SVG ≤ 60 KB; PNG and WebP 1200×630 ≤ 200 KB each |

- **WebP only when an SVG cannot meet its budget** after honest simplification (fewer shapes, merged paths,
  shorter coordinates). Then deliver `<name>.webp` (default blue brand) and `<name>-hijau.webp` (green brand
  `#005C2F`) rendered from the SVG at twice the viewBox width (at most 1600 px), transparent, ≤ 3 × the SVG
  budget, readable on both page colours, and say why in the pull request. Recolouring is lost, so this is the
  last resort; icons never fall back.
- **Checker**: `python3 ai/tools/check_assets.py NNN` checks the budget, the viewBox on the grid, the root
  class, scoped colour classes with `--art-*` variables only, id prefixes, the forbidden elements, the
  two-stop gradient limit and the WebP fallback rules (front matter `kind: iso`, `class`, `files`).

## 7. Areas, sizes and file locations

Codex delivers into `ai/generated/install/img/iso/<group>/<name>.svg`; Claude installs the originals into
**`resources/img/iso/<group>/<name>.svg`** (the build minifies copies into `public/`, D-086) and the share
image rasters into `public/assets/img/share/`. File names are lowercase Indonesian kebab-case exactly as the
brief says.

| Group (`<group>`) | Briefs | Shown at 360 px | Shown at 1280 px |
| --- | --- | --- | --- |
| `beranda` (home scenes, hero slides) | 100–104 | full width, about 340 px | 560–680 px wide, beside the heading |
| `langkah` (form steps, "Cara mendaftar") | 105–109 | 160 px | 200–240 px |
| `halaman` (page art, guides, share) | 110–121 | 280 px, above the heading | 360–480 px, beside the heading |
| `ikon` (feature icons) | 122–131 | 48–64 px | 64–96 px |
| `status` (errors and states) | 132–140 | 220 px | 280–320 px |
| `kosong` (empty states) | 141–170 | 160 px | 200–240 px |
| `asisten` (chat assistant) | 171–173 | avatar 32–56 px; state 200 px | same |
| `modul` (new modules) | 174–185 | 180 px | 240–280 px |

The app shows each SVG through `resources/js/components/spmb/Art.tsx` (inlined, `aria-hidden="true"` when
decorative, otherwise `role="img"` with the Indonesian alt text from the language file). Client-specific art
(172) is installed from the client pack, never as generic art.

## 8. Visual rules for everything (D-070)

- **No eyebrows**, **no short decorative lines**, **no cards with a coloured top or side border**.
- **Icons without backgrounds**: feature icons are isometric objects standing on their own small shadow;
  never a tinted circle, square or tile behind them. UI icons stay Hugeicons in `currentColor`.
- **Mobile and desktop**: every art reads at its 360 px size; touch targets around art at least 44 × 44 px.

## 9. Motion

None in the art itself: no SMIL, no CSS animation, no script in an SVG. The three.js floating icons (D-082)
are dropped; the app adds a **CSS hover lift** instead (`translateY(-4px)` and a slightly larger shadow,
≤ 200 ms, off under `prefers-reduced-motion: reduce`), written by Claude in `resources/css/art.css`. Codex
draws the contact shadow so that the lift reads naturally.

## 10. Base prompt block

Every brief's prompt starts with this block, unchanged. It is the design spec Codex follows when drawing
the SVG (and the text for a concept sketch, if Codex makes one).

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
```

## 11. Dark-variant block

Every brief's prompt has this block right after the base block, unchanged. There is no separate dark file.

```
One SVG serves light and dark pages: every colour is a var(--art-*) token with its light fallback, so the
app can swap neutrals, leaf greens, gold, navy, ink and shadow for their dark values. Check the art on a
white page (#FFFFFF) and on a very dark navy page (#111827) with the dark tokens: the floor plate and the
outer shapes must stay clearly visible on both, with no near-white outer edge on the light page, no
near-black outer edge on the dark page, and no glow, halo or light rim.
```

## 12. Checklist for Codex (every isometric brief)

- [ ] Brief, sections 1–2 (identity and respect) and this guide read; the brief's composition followed, nothing added.
- [ ] 2:1 grid, no perspective, light from the top left, three face tones per solid, soft contact shadows.
- [ ] Faceless figures only where the brief asks; same proportions; modest dress; no figure in prayer.
- [ ] No text, letters, numbers, Arabic-like marks, logos, emblems or flags (zoom in on screens, papers, boards).
- [ ] Root `class="iso-NNN"`, `viewBox` of the class, no `width`/`height`; ids prefixed `iso-NNN-`.
- [ ] Every colour is a scoped class with a `var(--art-…,#fallback)`; brand only on the key objects; one gold accent.
- [ ] No textures, filters, animation, script, images or external references; gradients ≤ 2 stops.
- [ ] Within the class budget after minifying (WebP fallback only as section 6 allows, and explained).
- [ ] Demo page: looks right light and dark, brand blue and green, at the 360 px and 1280 px sizes of section 7.
- [ ] `python3 ai/tools/check_assets.py NNN` passes.

## 13. Kept SVG kit and legacy rules

- **Patterns, dividers, special buttons, loader (015–018, 049)** keep their own rules from their briefs:
  masks are `#000` on transparency painted with `var(--color-primary-*)`, inline loaders use `currentColor`,
  budgets pattern tile ≤ 4 KB, divider ≤ 3 KB, button layer ≤ 6 KB, loader ≤ 4 KB. Motifs stay geometric or
  botanical (kawung, tumpal, ceplok, mega mendung, anyaman, leaves; no parang, no mosque or dome
  silhouettes, no nine-star arrangements). They are reviewed against this guide and redrawn isometric only if
  they clash.
- **013 (green accent) and 014 (dark copies)** only edit paintings; with the paintings superseded they have
  nothing left to edit and stay for history and review.
- The painting rules (gouache look, cast faces, `-dark`/`-hijau` WebP variants, raster sizes) are in the git
  history of this file; they no longer apply to new work.
