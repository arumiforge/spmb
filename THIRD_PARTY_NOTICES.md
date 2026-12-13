# Third-Party Notices

SPMB is proprietary software of Arumi Studios (see [LICENSE](LICENSE)). It uses
the third-party components below, each under its own licence. Their licence
texts ship with the packages (`vendor/<package>/LICENSE`, `node_modules/<package>/LICENSE`).

Refresh this list when dependencies change:
`composer licenses --no-dev` and `npx license-checker --production --summary`.

## PHP (Composer, production)

| Package | Licence |
| --- | --- |
| codeigniter4/framework | MIT |
| codeigniter4/shield | MIT |
| codeigniter4/settings | MIT |
| codeigniter4/translations | MIT |
| chillerlan/php-qrcode | MIT / Apache-2.0 (dual) |
| chillerlan/php-settings-container | MIT |
| dflydev/dot-access-data | MIT |
| league/commonmark | BSD-3-Clause |
| league/config | BSD-3-Clause |
| laminas/laminas-escaper | BSD-3-Clause |
| nette/schema, nette/utils | BSD-3-Clause (dual-licensed with GPL; used under BSD-3-Clause) |
| paragonie/constant_time_encoding | MIT |
| pragmarx/google2fa | MIT |
| setasign/fpdf | MIT |
| phpoffice/phpspreadsheet | MIT |
| maennchen/zipstream-php, markbaker/complex, markbaker/matrix, composer/pcre, psr/simple-cache | MIT |
| psr/event-dispatcher, psr/log | MIT |
| symfony/deprecation-contracts, symfony/polyfill-ctype, symfony/polyfill-mbstring, symfony/polyfill-php80 | MIT |

Development-only Composer packages (PHPUnit, PHP CS Fixer, Faker, ...) are MIT or
BSD-3-Clause and are not deployed (`composer install --no-dev`).

## Frontend (npm, added with the phase 1 UI)

| Package | Licence | Note |
| --- | --- | --- |
| flowbite | MIT | Open-source components |
| tailwindcss, @tailwindcss/cli | MIT | Build tool |
| esbuild | MIT | Build tool |
| lucide-static | ISC | Lucide icons; only the SVG paths of the icons we use are copied into `app/Helpers` at development time (D-070) |
| three | MIT | three.js, bundled into `public/build/ikon3d.js` for the 3D painted icons on the home page (D-082) |
| simple-icons | CC0-1.0 | Brand marks of social networks; only the paths of the icons in use are copied into `app/Helpers` at development time (D-081). Brand names and logos stay trademarks of their owners and are used only to link to the school's own accounts |
| svgo | MIT | Development only: minifies SVG files for the public folder (D-086) |
| apexcharts | ApexCharts licence (v4+) | **Verify** the current terms on apexcharts.com: v4 is free only below a revenue threshold for the licensee; buy a licence if Arumi Studios or a client exceeds it, or switch charts library |
| @fontsource/noto-sans-arabic | OFL-1.1 (SIL Open Font License; package MIT) | Noto Sans Arabic font files, copied into `public/build/fonts/` for the Arabic website (D-109). The font may be bundled and served with the product; it is not sold on its own and keeps its name and licence |
| qr-scanner (nimiq) | MIT | Camera QR scanning for test attendance (phase 3, `resources/js/scanner.js`) |

## Frontend: React overhaul (npm, added in overhaul stage 1, D-132)

Bundled into `public/build/assets/` by Vite:

| Package | Licence | Note |
| --- | --- | --- |
| react, react-dom, scheduler | MIT | UI library |
| @inertiajs/react, @inertiajs/core | MIT | Inertia client; the server side is our own adapter (`app/Libraries/Inertia`) |
| es-toolkit, laravel-precognition | MIT | Dependencies of @inertiajs/core |
| radix-ui | MIT | Headless primitives behind the shadcn/ui components |
| class-variance-authority | Apache-2.0 | Component variants |
| clsx, tailwind-merge | MIT | Class name helpers (`cn`) |
| tslib | 0BSD | Runtime helper pulled in by Radix packages |
| react-hook-form, @hookform/resolvers | MIT | Form kit (overhaul stage 2, D-142) |
| zod | MIT | Form validation schemas (stage 2) |
| @tanstack/react-table, @tanstack/table-core | MIT | DataTable kit, server-side pagination/sort/filter (stage 2) |
| sonner | MIT | Toaster for flash messages (stage 2) |
| recharts | MIT | Charts on Statistik and Analitik (stage 10) |
| @dnd-kit/core, @dnd-kit/sortable, @dnd-kit/utilities | MIT | Drag to order on the Situs and Asisten admin lists (stage 10) |
| shadcn/ui component sources | MIT | Base primitives written into `resources/js/components/ui` following shadcn/ui (new-york, Radix) |

Development only (build, types, lint, tests; not shipped): vite, @vitejs/plugin-react, @tailwindcss/vite,
tw-animate-css (MIT); typescript (Apache-2.0); eslint, @eslint/js, typescript-eslint, eslint-plugin-react-hooks,
eslint-plugin-react-refresh, globals, prettier, prettier-plugin-tailwindcss (MIT); vitest, jsdom,
@testing-library/react, @testing-library/jest-dom, @testing-library/user-event, @types/react, @types/react-dom,
@types/node (MIT). esbuild moved to 0.28 (MIT) for Vite 8.

The licensed shadcn studio and Hugeicons Pro sets are listed under *Commercial* below (D-136).

## Server images and tools (not distributed with the product)

The Docker images are built on the server from these public base images and packages; they are installed
on servers that Arumi Studios operates, not shipped to clients as software.

| Component | Licence | Use |
| --- | --- | --- |
| PHP (`php:8.5-fpm` image) | PHP License (see php.net/license) | Runtime of the `app` image |
| Nginx (`nginx:1.28-alpine` image) | BSD-2-Clause | Web server of the `web` image |
| MySQL 8.4 (`mysql:8.4` image) | GPL-2.0 with the Universal FOSS Exception | Separate database service; the app talks to it over the network only |
| Node.js 24 (`node:24` image) | MIT | Asset build stage only; not in the running images |
| Composer 2 (`composer:2` image) | MIT | Dependency install stage only |
| Docker Engine, Compose plugin | Apache-2.0 | Server runtime (`deploy/server/setup.sh`) |
| cloudflared | Apache-2.0 | Cloudflare Tunnel on the host |
| Cockpit | LGPL-2.1-or-later | Browser console on the host |

## Commercial

| Component | Licence | Note |
| --- | --- | --- |
| shadcn studio (blocks, components, themes) | shadcn studio commercial licence held by Arumi Studios | Source in `pro/shadcnstudio/` is a reference (D-136): adapted components are copied into the app; the repository must stay private and the source must never be published or given to clients. |
| Hugeicons Pro (Rounded and Sharp sets, SVG) | Hugeicons Pro licence held by Arumi Studios | SVGs in `pro/hugeicons/`; only the icons the app uses are compiled into it (D-136). Same rules as above. |

## Data

| Data | Source | Note |
| --- | --- | --- |
| National SD/MI list (`app/Modules/Referensi/Database/Data/sekolah-sd-mi/`) | Public school reference data (Kemendikdasmen / Kemenag), compiled by Arumi Studios | Public data, no personal data (D-058) |
| National region list (`app/Modules/Referensi/Database/Data/wilayah/`) | [cahyadsn/wilayah](https://github.com/cahyadsn/wilayah) `db/wilayah.sql`, codes and names per Kepmendagri No 300.2.2-2138 Tahun 2025; MIT, Copyright (c) 2025 cahya dsn | Converted by `scripts/wilayah.mjs` (codes and names only); public data, no personal data (D-111). The MIT licence text follows below. |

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

## CodeIgniter application starter

Files under `app/Config/`, `app/Controllers/BaseController.php`, `public/index.php`,
`spark`, `preload.php` and `phpunit.dist.xml` originate from the CodeIgniter 4
application starter and remain available under its MIT licence:

```
The MIT License (MIT)

Copyright (c) 2014-2019 British Columbia Institute of Technology
Copyright (c) 2019-present CodeIgniter Foundation

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in
all copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
THE SOFTWARE.
```
