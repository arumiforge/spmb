# Third-Party Notices

SPMB is proprietary software of Arumi Studios (see [LICENSE](LICENSE)). It is offered as a service and never
distributed. It uses the third-party components below, each under its own licence. Their licence texts ship with the
packages (`vendor/<package>/LICENSE`, `node_modules/<package>/LICENSE`).

Refresh this list when dependencies change: `composer licenses --no-dev` and `pnpm licenses list --prod`.
Allowed: MIT, BSD, Apache-2.0, ISC; mPDF (GPL-2.0-only) is the one approved exception (D-164); ask before anything
else.

## PHP (Composer, production)

| Package | Licence |
| --- | --- |
| laravel/framework, laravel/octane, laravel/pennant, laravel/tinker, laravel/prompts, laravel/serializable-closure | MIT |
| laravel/laravel (application skeleton: `app/`, `bootstrap/`, `config/`, `public/index.php`, `artisan`) | MIT |
| prism-php/prism | MIT |
| spatie/laravel-multitenancy, spatie/laravel-package-tools | MIT |
| brick/math, nesbot/carbon, carbonphp/carbon-doctrine-types, ramsey/uuid, ramsey/collection | MIT |
| guzzlehttp/guzzle, guzzlehttp/promises, guzzlehttp/psr7, guzzlehttp/uri-template | MIT |
| league/flysystem, league/flysystem-local, league/mime-type-detection, league/uri, league/uri-interfaces | MIT |
| monolog/monolog, psy/psysh, nunomaduro/termwind, dragonmantank/cron-expression, egulias/email-validator | MIT |
| doctrine/inflector, doctrine/lexer, dflydev/dot-access-data, fruitcake/php-cors, graham-campbell/result-type, voku/portable-ascii | MIT |
| symfony/* (clock, console, css-selector, error-handler, event-dispatcher, finder, http-foundation, http-kernel, mailer, mime, polyfills, process, psr-http-message-bridge, routing, string, translation, uid, var-dumper and contracts) | MIT |
| psr/* (clock, container, event-dispatcher, http-client, http-factory, http-message, log, simple-cache) | MIT |
| league/commonmark, league/config, laminas/laminas-diactoros, nikic/php-parser, tijsverkoyen/css-to-inline-styles, vlucas/phpdotenv | BSD-3-Clause |
| nette/schema, nette/utils | BSD-3-Clause (dual-licensed with GPL; used under BSD-3-Clause) |
| phpoption/phpoption | Apache-2.0 |
| inertiajs/inertia-laravel, laravel/wayfinder | MIT |
| spatie/laravel-data, spatie/laravel-typescript-transformer, spatie/typescript-transformer, spatie/php-structure-discoverer, spatie/file-system-watcher | MIT |
| phpdocumentor/reflection-common, phpdocumentor/reflection-docblock, phpdocumentor/type-resolver, phpstan/phpdoc-parser, roave/better-reflection, doctrine/deprecations, webmozart/assert | MIT |
| jetbrains/phpstorm-stubs | Apache-2.0 |
| mpdf/mpdf (PDF engine, D-164, D-170) | GPL-2.0-only (the one approved exception; used unmodified, server-side only; the service is never distributed) |
| mpdf/psr-http-message-shim, mpdf/psr-log-aware-trait, myclabs/deep-copy, setasign/fpdi, paragonie/random_compat | MIT |
| laravel/fortify, laravel/passkeys (sign-in, two-step verification, passkeys; D-206) | MIT |
| spatie/laravel-permission (school roles and permissions, D-167) | MIT |
| pragmarx/google2fa, paragonie/constant_time_encoding, web-auth/webauthn-lib, web-auth/cose-lib, spomky-labs/cbor-php, spomky-labs/pki-framework, spomky-labs/aes-key-wrap | MIT |
| symfony/property-access, symfony/property-info, symfony/serializer, symfony/type-info (WebAuthn library dependencies) | MIT |
| laravel/horizon, laravel/sentinel (queue dashboard and supervisors, D-216) | MIT |
| sentry/sentry, sentry/sentry-laravel, jean85/pretty-package-versions, nyholm/psr7, symfony/options-resolver, symfony/polyfill-php83 (error reporting, D-198, D-216) | MIT |
| bacon/bacon-qr-code, dasprid/enum (QR codes: two-step verification setup, registration card) | BSD-2-Clause |
| openspout/openspout (Excel and CSV export of Data Pendaftar, D-252) | MIT |

Development-only Composer packages (Pest 5 and its plugins, PHPUnit, Larastan/PHPStan, Rector with its
bundled Laravel rules, Pint, Collision, Mockery, Faker, Pail) are MIT or BSD-3-Clause and are not deployed
(`composer install --no-dev`).

## Frontend (pnpm)

The browser bundle (`public/build`) and the server-side rendering bundle (`bootstrap/ssr`, run by Node for public
pages, D-142) are built in CI from these packages. Pro design sources in `pro/` (D-136) are adapted into our own
components and never published.

| Package | Licence | Note |
| --- | --- | --- |
| react, react-dom, @inertiajs/react, @inertiajs/core | MIT | Runtime (browser and SSR) |
| radix-ui, @radix-ui/*, @floating-ui/*, class-variance-authority, clsx, tailwind-merge | MIT, Apache-2.0 (class-variance-authority) | UI primitives (shadcn kits) |
| @tanstack/react-table, @dnd-kit/*, react-hook-form, @hookform/resolvers, zod, sonner, qr-scanner | MIT | Tables, sorting, forms, toasts, QR scanning |
| recharts, victory-vendor, d3-* | MIT, ISC, BSD-3-Clause | Charts |
| @fontsource/noto-sans-arabic | OFL-1.1 (font files), MIT (package) | Arabic text (D-109); font licence allows bundling |
| tslib, type-fest | 0BSD, MIT/CC0-1.0 | Helpers |
| vite, rolldown, laravel-vite-plugin, @laravel/vite-plugin-wayfinder, @vitejs/plugin-react, @laravel/multiplex, concurrently | MIT | Build tools |
| tailwindcss, @tailwindcss/vite, @tailwindcss/oxide, tw-animate-css, prettier-plugin-tailwindcss | MIT | CSS build |
| lightningcss | MPL-2.0 | CSS build tool used by Tailwind; not modified, not shipped |
| typescript, oxlint, prettier, vitest, jsdom, @testing-library/* | Apache-2.0, MIT | Development only |
| @playwright/test, playwright, playwright-core (fsevents optional, MIT) | Apache-2.0 | Development only: browser tests (D-210) |
| pdfmake, html-to-pdfmake | MIT | Browser PDF engine (D-170); bundled into the PDF page script |
| pdfjs-dist | Apache-2.0 | PDF.js viewer (view only, D-170) |
| other transitive build helpers | MIT, ISC, Apache-2.0, BSD-3-Clause, 0BSD, BlueOak-1.0.0 | `pnpm licenses list` |

## Server images and tools (not distributed with the product)

The application image is built in CI and pulled from GHCR (D-175); it runs on servers that Arumi Studios operates.

| Component | Licence | Use |
| --- | --- | --- |
| FrankenPHP (`dunglas/frankenphp` image), Caddy | MIT, Apache-2.0 | Web server and PHP runtime of the `app` image (Octane worker mode) |
| PHP | PHP License 3.01 | Runtime |
| Node.js (`node:<NODE_VERSION>-alpine` image), pnpm | MIT | Asset build stage; Node also runs the SSR bundle for public pages (D-142) |
| Composer 2 | MIT | Dependency install stage only |
| PostgreSQL (`postgres` image) | PostgreSQL License | Database service |
| Valkey (`valkey/valkey` image) | BSD-3-Clause | Cache, sessions, queues |
| Gotenberg (`gotenberg/gotenberg` image, Chromium inside) | MIT (Chromium: BSD-3-Clause and others) | PDF engine service (D-170), reached over HTTP only |
| poppler-utils (`pdftotext`) | GPL-2.0-or-later | CI and development test tool only (D-197); not part of SPMB |
| Trivy, Renovate | Apache-2.0, AGPL-3.0 | CI tools only (D-173); not part of SPMB |
| Docker Engine, Compose plugin, cloudflared | Apache-2.0 | Server runtime |

## Fonts

| Font | Licence | Note |
| --- | --- | --- |
| DejaVu Sans (`resources/pdf/fonts/`) | Bitstream Vera / DejaVu free font licence (text in `resources/pdf/fonts/LICENSE-DejaVu.txt`) | Embedded in every PDF on all three engines (D-193) |

## Commercial

| Component | Licence | Note |
| --- | --- | --- |
| shadcn studio (blocks, components, themes) | shadcn studio commercial licence held by Arumi Studios | Source in `pro/shadcnstudio/` is a reference (D-136): adapted components are copied into the app; the repository must stay private and the source must never be published or given to clients. |
| Hugeicons Pro (Rounded and Sharp sets, SVG) | Hugeicons Pro licence held by Arumi Studios | SVGs in `pro/hugeicons/`; only the icons the app uses are compiled into it (D-136). Same rules as above. |

## Data

| Data | Source | Note |
| --- | --- | --- |
| National SD/MI list (`database/reference/sekolah-sd-mi`, stage R6) | Public school reference data (Kemendikdasmen / Kemenag), compiled by Arumi Studios | Public data, no personal data (D-058) |
| National region list (`database/reference/wilayah`, stage R6) | [cahyadsn/wilayah](https://github.com/cahyadsn/wilayah) `db/wilayah.sql`, codes and names per Kepmendagri No 300.2.2-2138 Tahun 2025; MIT, Copyright (c) 2025 cahya dsn | Codes and names only; public data, no personal data (D-111). The MIT licence text follows below. |

### cahyadsn/wilayah (MIT)

```
Copyright (c) 2025 by cahya dsn; cahyadsn@gmail.com

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```
