---
name: spmb-ui
description: Build SPMB pages and components with React 19 + Inertia 3 + TypeScript, Tailwind v4 and the shadcn/SPMB kits — layouts, public pages in three languages (SSR, RTL), admin pages, tables with phone cards, folding cards, steppers, art and icons, white-label colours. Use for any page, component, layout, translation or frontend test work.
---

# UI conventions (React + Inertia, D-188…D-192)

Read first: D-100, D-102, D-107/D-108, D-109, D-136, D-188…D-192, D-204 in `docs/decisions.md`; plan §2.6.
UI text is friendly, plain Indonesian (`spmb-copy`); public pages also English and Arabic. Never hard-code a school:
names, colours, logos and art come from shared props and settings.

## Where things live

- **Pages**: a module's pages in `app/Modules/<Owner>/Pages/<Name>.tsx`, rendered with
  `Inertia::render('<Owner>/<Name>')`; pages that belong to no module (errors, demo) in `resources/js/pages`.
  Lookup order is in `resources/js/lib/pages.ts`. One default export per page.
- **Layouts** (`resources/js/layouts`): `AdminLayout` (full width, collapsible sidebar, breadcrumbs, toasts),
  `PublicLayout` (school header, language bar, footer "Developed by : Mr. F", D-087), `AuthLayout`. Set them with
  `Page.layout = (page) => <AdminLayout>{page}</AdminLayout>`; never wrap inside the page body.
- **Kits**: `resources/js/components/ui` (shadcn studio, adapted from `pro/`, D-136) and
  `resources/js/components/spmb` (exported from `index.ts`). Styles in `resources/css/{app,kits,art}.css`. Never import
  from `pro/` at runtime and never copy Pro source outside the adapted kits.
- **Icons**: Hugeicons only. Add a name to `resources/icons.json`, run `pnpm icons`, use `<Icon name="…" />`
  (`resources/js/icons`). No Lucide, no Simple Icons.
- **Art**: `<Art name="…" />` inlines the SVG so `--art-brand-*` (derived from the school's `--brand`) recolours it.
  Default art is neutral; school-specific art only as preset assets (D-204, R8).

## Server side

- **Public page**: `PublicRoute::get('slug', Controller::class)` (`app/Http/Frontend`) registers `/slug`, `/en/slug`
  and `/ar/slug` (names `x`, `en.x`, `ar.x`) with `school`, `locale:<code>`, `ssr` and `lang:Publik`. Slugs stay
  Indonesian. Only these routes are server-rendered (D-188); admin pages render in the browser.
- **Translations**: `lang/<id|en|ar>/<File>.php`. A route shares only the files it needs: middleware `lang:<File>`
  (several: `lang:Publik,Status`). `App` and `Kit` are always shared; error pages add `Error`. Admin text is Indonesian only.
- **Shared props**: add fields to the `App\Http\Data\*Data` classes (laravel-data), then `composer types`; commit
  `resources/js/types/generated.d.ts` (CI fails on drift, D-190). Page props: a `*Data` class per page when the shape
  is reused, otherwise a typed interface in the page.
- **Routes in TS**: Wayfinder (`resources/js/{actions,routes}`, generated, not committed — `php artisan
  wayfinder:generate --with-form`). Wrap with `resources/js/lib/route.ts`: `href()`, `localized(target, locale)`,
  `unlocalized()`, `isCurrent()`. Never build URLs by string.
- Every new route gets an isolation case in `tests/Isolation` (route coverage test fails otherwise).

## Language, direction, numbers (D-189)

- `useT()` → `t('File.key', {name})`, `t.has(key)`, `t.or(key, fallback)`. No literal UI strings in shared kits:
  kit text goes through `kit-text.ts` / `lang/*/Kit.php`.
- `useDocumentLanguage()` gives `{locale, dir}`; `<html lang dir>` is synced for you. Arabic is RTL: use logical
  classes only (`ms-/me-/ps-/pe-/start-/end-/text-start`), never `ml-/mr-/left-/right-`. Icons that point
  (arrows, chevrons) get `rtl:-scale-x-100`. Numbers, NISN, phone numbers and codes inside Arabic text: `.ltr-isi`.
- `formatNumber(value, locale)` and `formatDate(value, locale)` always print Western digits (`-u-nu-latn`).
- The language bar renders on the client only (no SSR mismatch); everything else on a public page must render the
  same on server and client: no `window`, `localStorage` or `Date.now()` during render.

## Patterns carried over (do not redesign)

- **Page with sections**: `PageLayout` — one column, "Isi halaman" rail from `2xl` (D-102). Settings in
  `SettingsSection` blocks; long cards fold with `FoldingCard` + `FoldingControls` (D-100).
- **Flows**: `Stepper` for multi-step forms, `Timeline` for status history (D-107/D-108).
- **Tables**: `DataTable` (server-side query via `table-query.ts`); on phones rows become cards — set
  `meta.card` per column (`title`, `subtitle`, `badge`, `hidden`) or pass `card` to render your own.
- **Feedback**: `Toaster` + `flash.ts` for server flashes, `useConfirm()` for destructive actions, `EmptyState` with
  art for empty lists, `StatusBadge` for statuses (`status.ts`).
- **Forms**: `components/spmb/form` (`useSpmbForm`, server errors mapped to fields, Zod messages in Indonesian via
  `zod-id.ts`); `FileDrop` for uploads.
- **Errors**: `pages/Error.tsx` (404/403/419/429/500/503) with "Baca Panduan", back and home actions; texts in
  `lang/*/Error.php`.
- **Print**: hide chrome with `data-no-print`; guide text uses `.guide`. Motion: `motion-rise`, `motion-lift`
  (respect `prefers-reduced-motion`, already handled in CSS).
- **White label**: colours only through tokens (`bg-primary`, `text-muted-foreground`, `--brand`); no hex values in
  components.

## Tests and checks

- Vitest + Testing Library next to the file (`X.test.tsx`). Render a page with `renderPage()` and
  `sharedProps({...})` from `resources/js/test/inertia.tsx`; test the Indonesian text and, for public pages, `en`/`ar`
  with `dir="rtl"`.
- Server side: Pest feature test per route (status, component, props), SSR checked in `tests/Feature/Frontend`.
- Before pushing: `pnpm typecheck`, `pnpm lint:js`, `pnpm test:js`, `pnpm run build` (client + SSR); `composer
  types` when a Data class changed. Local SSR: `pnpm ssr` (or the `ssr` service of `compose.dev.yaml`).
