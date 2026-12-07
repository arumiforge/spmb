# Interview — Round 3 (2026-12-07)

Focus: the total overhaul chosen in round 2 — React frontend, the school's ERD, timeline — and the new art style.

## Answers (user, 2026-12-07)

| # | Question | Answer | Decision |
| --- | --- | --- | --- |
| R3-1 | Backend with React? | Keep CodeIgniter 4; React pages through the Inertia protocol | D-132 |
| R3-2 | Timeline | Everything by 1 January 2027 anyway (risk accepted) | D-134 |
| R3-3 | Data model | Restructure to the school's ERD | D-133 |
| R3-4 | Rewrite scope | Public and admin at once | D-132 |
| R3-5 | Art (sent unasked) | Total change to 3D isometric vector | D-135 |
| R3-7 | UI kit and phones | Flowbite removed; shadcn studio's UI/UX; any React library; phones follow the web | D-137 |
| R3-6 | Licensed packages | User sent shadcn studio (source registry) and Hugeicons Pro (SVG); kept in `pro/` | D-136 |

## Proposed defaults (build with these unless the user objects)

Status **proposed**; they follow from D-132…D-135.

| Area | Default | Why |
| --- | --- | --- |
| Language and build | React 19 + TypeScript (strict), Vite, Tailwind CSS v4 | shadcn/ui's own stack |
| Server adapter | Small in-house Inertia adapter for CI4 (page object, partial reloads, shared props: user, permissions, settings, flash, translations, CSRF); client `@inertiajs/react` (MIT) | No maintained CI4 adapter exists |
| Server rendering | Inertia SSR server (Node 24) as a third container per environment, public pages only; admin client-side | Search engines, slow phones, D-069 Node already in the stack |
| Components | shadcn/ui + shadcn studio blocks (developer licence), Hugeicons (developer licence) | D-132 |
| Forms, tables, data | react-hook-form + zod, TanStack Table, TanStack Query where a page loads data after render, date-fns, Sonner toasts, Motion for transitions (all MIT) | shadcn's patterns; any React library allowed (D-137) |
| Charts | shadcn charts (Recharts, MIT) replace ApexCharts | Removes the ApexCharts licence question |
| Languages | CI4 language files stay the source; the page receives the strings it needs; Indonesian, English, Arabic (RTL) stay (D-109) | One source for PHP (PDF, email) and React |
| Licensed sources | No registry key needed: components are adapted from `pro/shadcnstudio/` (Radix variants), icons compiled from `pro/hugeicons/` (Rounded Stroke by default, Bulk/Duotone for emphasis) by a list | D-136 |
| Tests | PHPUnit for the backend (rewritten for the ERD), Vitest + React Testing Library for components, Playwright for the main flows (register, status check, card, attendance, re-registration, payment) | Replace the current view tests |
| Art format | Isometric scenes and icons as SVG with brand colours as CSS variables; WebP only when an SVG gets too heavy; light and dark variants | Sharp, small, white label (D-075 masks idea) |
| three.js floating icons (D-082) | Dropped: isometric art is already 3D; a light CSS hover lift instead | Less JavaScript on phones |
| Layout rules | shadcn studio shells and blocks, web first, phones follow (D-137, no bottom bar); keep D-070 (no eyebrows, no accent bars), light theme default (D-078), full-width admin, breadcrumbs | D-137 |
| Branch plan | Integration branch `react` from `main`; `main` stays deployable until the switch; batches per D-114 | D-134 risk |

## Still open (asked 2026-12-07, not answered yet; build with the first option meanwhile)

- Production data: only setup data that can be exported and re-imported (default), or real applicants that need full migrations?
- Isometric scenes: places + simple faceless santri figures (default), objects and places only, or detailed characters?
- Art colours: brand colour shades + warm neutrals + one gold accent, recoloured per school (default), brand colour only, or a fixed palette?
- Wave 1 opening: 1 January 2027 at 00:00 or 08:00 WIB, or not fixed yet (build for 1 January)?

Added with the overhaul plan (stage 0, `docs/overhaul-plan.md` section 7):

- Who creates the integration branch `react`: the stage 1 session with permission (default), or Arumi Studios?
- D-134 "one release": may the March modules (scores, announcements, WhatsApp sending, re-registration, payments,
  equipment) ship switched off and be turned on later if they are not ready by 30 December? (default: yes)
- Can the school's ERD data dictionary be added to `docs/interview/` so the schema stage matches its column names?

## Outcomes

_Filled in when the open items are answered._
