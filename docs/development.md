# Development

## Dev install

Requirements (D-069): PHP 8.5.13+ (intl, mbstring, mysqli, gd, zip, exif), Composer 2, MySQL 8.4,
Node.js 24 + npm. The usual setup is Windows + Laragon (below); production runs in Docker
(`docs/deployment.md`).

### Windows + Laragon

1. Laragon (Full) with Nginx and MySQL. Add the runtimes Laragon does not ship yet:
   - **PHP 8.5.13+**: download the *NTS x64* zip from windows.php.net, unzip into
     `C:\laragon\bin\php\php-8.5.x-nts-Win32-vs17-x64\`, then Menu → PHP → Version → pick it. In that
     folder copy `php.ini-development` to `php.ini` and enable `extension=intl`, `mbstring`, `mysqli`,
     `gd`, `zip`, `exif`, `openssl`, `curl`, `fileinfo`; set `upload_max_filesize = 10M`,
     `post_max_size = 12M`, `date.timezone = Asia/Jakarta`.
   - **MySQL 8.4**: unzip the MySQL 8.4 *Windows ZIP* into `C:\laragon\bin\mysql\`, Menu → MySQL →
     Version → pick it (Laragon initialises the data folder on first start).
   - **Node.js 24**: unzip the Node 24 Windows zip into `C:\laragon\bin\nodejs\node-v24…\` (or install it
     normally), Menu → Node.js → Version.
   - Check in Laragon's terminal: `php -v` (8.5.13+), `mysql --version` (8.4), `node -v` (v24).
2. Clone into `C:\laragon\www\spmb`. Laragon's auto virtual host serves `http://spmb.test`; make sure
   the Nginx site's root is the `public/` folder (Menu → Nginx → sites-enabled → `auto.spmb.test.conf`,
   `root "C:/laragon/www/spmb/public";`), or use `php spark serve` on `http://localhost:8080` instead.
3. Continue with the steps below (databases, `.env`, `spmb:install --demo`, `npm ci && npm run build`).
   Use `app.baseURL = 'http://spmb.test/'` when Nginx serves the site.
4. Git: set `git config core.autocrlf input` so shell scripts keep LF line endings (the server scripts
   in `deploy/server/` fail with CRLF).

### Optional: the production images locally (Docker Desktop)

To check the Docker build before a deploy, with Docker Desktop (WSL 2) or any Docker Engine:

```bash
docker build -f docker/Dockerfile --target app -t spmb-app:local .
docker build -f docker/Dockerfile --target web -t spmb-web:local .
```

To run the stack, make a folder outside the repository with a `stack.env` (`SPMB_ENV=local`,
`SPMB_PORT=8090`, `SPMB_TAG=local`, `SPMB_DB_PASSWORD=…`, `SPMB_DB_ROOT_PASSWORD=…`) and an `app.env`
(as in `docs/deployment.md`, with `database.default.hostname = db`, `app.baseURL = 'http://127.0.0.1:8090/'`
and an `encryption.key`), copy `deploy/compose.yaml` there and run
`docker compose --env-file stack.env up -d`, then
`docker compose --env-file stack.env exec app php spark migrate --all`.
Day-to-day development stays on Laragon.

```bash
git clone git@github.com:arumiforge/spmb.git && cd spmb
git config user.name "Arumi Studios"
git config user.email "arumiforge@gmail.com"
composer install          # also sets core.hooksPath=.githooks
```

Create the databases (once):

```sql
CREATE DATABASE spmb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE spmb_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'spmb'@'localhost' IDENTIFIED BY 'spmb';
GRANT ALL ON spmb.* TO 'spmb'@'localhost';
GRANT ALL ON `spmb\_test%`.* TO 'spmb'@'localhost';  -- spmb_test and the parallel workers' spmb_test_1, _2, …
```

Copy `env` to `.env` and set:

```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'

database.default.hostname = 127.0.0.1
database.default.database = spmb
database.default.username = spmb
database.default.password = spmb
database.default.DBDriver = MySQLi
database.default.charset = utf8mb4
database.default.DBCollat = utf8mb4_unicode_ci

# Tests run against MySQL too (same as CI)
database.tests.hostname = 127.0.0.1
database.tests.database = spmb_test
database.tests.username = spmb
database.tests.password = spmb
database.tests.DBDriver = MySQLi
database.tests.charset = utf8mb4
database.tests.DBCollat = utf8mb4_unicode_ci
```

Then:

```bash
php spark key:generate                 # writes encryption.key into .env
php spark spmb:install --demo          # migrations + first Super Admin (prompted) + demo accounts
npm ci && npm run build                # old Tailwind/Flowbite assets + Vite React build into public/build/
php spark serve                        # http://localhost:8080/masuk
```

`spmb:install` is idempotent: run it again after pulling to apply new migrations.
Options: `--username --email --name --password` (non-interactive), `--demo`,
`--demo-password`. Demo accounts are refused in production. CodeIgniter options take
the value after a **space** (`--username superadmin`, not `--username=superadmin`);
otherwise the installer falls back to prompting. The password must not contain parts of
the username, email or name. Non-interactive example:

```bash
php spark spmb:install --demo --username superadmin --email super@demo.test \
  --name "Pengelola Sistem" --password 'Pilih-Sandi-Kuat-2027!' </dev/null
```

### Demo accounts (`--demo`, development only)

Password `Demo-SPMB-2027` unless `--demo-password` is given. Sign in with the email.

| Email | Role |
| --- | --- |
| admin@demo.test | Admin Sekolah |
| panitia@demo.test | Panitia |
| pimpinan@demo.test | Pimpinan |

## Claude cloud environment (per account)

Environments are per Claude account and are not stored in the repo. In each account,
create a personal environment (Settings → Environments) named `spmb`, attached to
`arumiforge/spmb`, with package managers allowed, these hosts allowed:
`github.com`, `api.github.com`, `codeload.github.com`, `dapo.kemendikdasmen.go.id`,
`sekolah.data.kemendikdasmen.go.id`, and this setup script:

```bash
set -e
apt-get update -qq
DEBIAN_FRONTEND=noninteractive apt-get install -y -qq mysql-server
service mysql start
mysql -e "CREATE DATABASE IF NOT EXISTS spmb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -e "CREATE DATABASE IF NOT EXISTS spmb_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -e "CREATE USER IF NOT EXISTS 'spmb'@'localhost' IDENTIFIED BY 'spmb'"
mysql -e "GRANT ALL ON spmb.* TO 'spmb'@'localhost'; GRANT ALL ON \`spmb\\_test%\`.* TO 'spmb'@'localhost'"
if [ -d spmb ]; then (cd spmb && composer install --no-interaction --no-progress); fi
```

A session then only needs `.env` (see above), `php spark key:generate` and
`php spark spmb:install --demo`.

## Commands

| Command | Purpose |
| --- | --- |
| `composer test` | All tests in parallel, one worker per CPU core, as in CI (`scripts/test-parallel.php`, D-113) |
| `composer test:affected` | Only the tests for files changed since `origin/main` (sub-agents; `php scripts/test-parallel.php --affected=<base> --workers=2` for another base) |
| `composer test:serial` | All tests in one PHPUnit process (`vendor/bin/phpunit --no-coverage`) |
| `npm run build` | Both frontend builds into `public/build/`: the old Tailwind CLI + esbuild assets of the PHP views (`build:legacy`) and the Vite build of the React pages (`build:react`, manifest in `public/build/.vite/`) |
| `npm run dev` | Vite dev server for the React pages (writes `public/build/hot`; the root view then loads from it). `npm run dev:legacy` rebuilds the old CSS/JS on change |
| `npm run typecheck` / `npm run lint:js` / `npm run test:js` | TypeScript strict check, ESLint + Prettier, Vitest + React Testing Library (D-132) |
| `npm run icons` | Recompile `resources/icons.json`: Hugeicons Pro from `pro/hugeicons` into `resources/js/icons/icons.generated.tsx`, Lucide into `app/Helpers/lucide_icons.php`; commit both |
| `composer lint` / `composer fix` | Check / apply CodeIgniter coding standard |
| `php spark routes` | List routes (check Indonesian slugs) |
| `php spark spmb:install` | Migrations (all namespaces) + first Super Admin; idempotent |
| `php spark migrate --all` | Run migrations of app, packages and all modules |
| `php spark migrate:rollback -b 0 -f` | Roll everything back (dev only) |

## Git rules

- Branch from `main`; open a PR; CI and the commit policy must pass.
- Conventional Commits in English, scope = module (`feat(pendaftaran): ...`).
- Author is always Arumi Studios; no co-author or AI attribution lines (D-003).

## Conventions

- Docs and code comments: English. UI, URLs, guides: friendly Indonesian.
- Module structure, permissions, uploads, exports: `.claude/skills/spmb-module/SKILL.md`.
- Views, layout, breadcrumbs, theming: `.claude/skills/spmb-ui/SKILL.md`.
- Composer as root (cloud containers): `export COMPOSER_ALLOW_SUPERUSER=1`.
- Database tests `use Tests\Support\Database\FastDatabase` (D-113): the test database is migrated once
  per PHPUnit process and only the tables a test touched are reset before the next test (ids start at 1
  again). Use the plain `DatabaseTestTrait` only for tests that run a migration's `up()`/`down()`
  themselves. Every test starts with fresh request-level services (auth, settings, language, request,
  session) and an empty `$_SESSION`; do not rely on state left by another test or on file order.
- Parallel workers each use `<tests database>_<TEST_TOKEN>` and the cache prefix `test<TEST_TOKEN>_`
  (both emptied at the start of a run by `tests/_support/bootstrap.php`), so the MySQL user needs rights
  on `spmb\_test%` (Laragon: use `root`).
- Feature tests that span requests (sign-in → verification) call `$this->withSession()` before each
  follow-up request to carry `$_SESSION` forward (see `tests/feature/TwoFactorFlowTest.php`).
- UI wording and glossary: `.claude/skills/spmb-copy/SKILL.md`.
- Illustrations: `ai/README.md`.

## React pages through Inertia (overhaul, D-132)

During the overhaul the React pages live next to the PHP views (plan: `docs/overhaul-plan.md`, sections 1.2–1.6).

- Controller: `return Inertia::render('App/Dashboard', ['rows' => fn () => …], lang: ['App']);`
  (`App\Libraries\Inertia\Inertia`). Closures are evaluated only when sent; `Inertia::optional(fn)` only on a
  partial reload that names it; `Inertia::always(value)` also on partial reloads; `Inertia::location($url)` for
  downloads and other sites. `lang:` lists the CI4 language files the page reads with `useT('App.dashboard')`.
- Page files: `App/<Page>` → `resources/js/pages/<Page>.tsx`; `<Module>/<Page>` → `app/Modules/<Module>/Pages/<Page>.tsx`.
- Shared props (`SharedProps`): `auth.user`, `can`, `menu`, `school`, `errors`, `locale`, `dir`, `languages`,
  `urls`, `features`, `t`; the page object also carries `flash` (session flashdata, shown by the Toaster). Types in `resources/js/types/index.ts`.
- Validation: keep CI4 validation and `redirect()->back()->withInput()` / `->with('errors', …)`; the errors come
  back as the `errors` prop. CSRF: the page gets an `XSRF-TOKEN` cookie and the client sends `X-XSRF-TOKEN`.
- Tests: `use Tests\Support\InertiaAssertions;` then `$this->assertInertia($result, 'App/Dashboard', fn (array $props) => …)`;
  `$this->withHeaders($this->inertiaHeaders())` for an Inertia visit. Read bodies with `$result->response()->getBody()`
  (`TestResponse::getBody()` goes through the DOM parser).
- UI: shadcn/ui primitives in `resources/js/components/ui` (Radix), logical classes only (`ms-`, `pe-`, `start-`;
  ESLint rejects `ml-`/`pr-`/`left-`), icons with `<Icon name="tick-02" />` from the list in `resources/icons.json`.

### Layouts, SSR and kits (overhaul stage 2, D-142, D-143)

- Layouts: `AdminLayout` (sidebar from `menu`, sheet on phones, breadcrumbs, theme, user menu), `PublicLayout`
  (top bar, navbar with a sheet on phones, news ticker, popup, footer, language switch, RTL) and `AuthLayout`.
  A page sets its layout once: `Page.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>`; admin
  pages pass `title`, `description` and `breadcrumbs` (`[{label, url}]`, the last one without `url`). Public pages
  merge the site chrome with `PublicProps::with([...])` and list `PublicProps::lang()` (namespace `Publik`).
- The dashboard home (`/admin`) and the registration staff pages (Data Pendaftar, detail, Formulir Cadangan,
  Periksa Berkas, Daftar Kartu) are React since stage 8; `/admin/baru` is gone. The public site (`/`, `/persyaratan`, `/jadwal`,
  `/tanya-jawab`, `/panduan`, `/daftar`, `/cek-status`) is React with SSR since stage 7 (D-149).
  Sign-in (`/masuk`), the two-step code (`/verifikasi`) and the password change (`/admin/profil/kata-sandi`) are
  React now; a redirect from them to a page that is still PHP becomes a full page load
  (`LoginController::fullVisit`). Inertia visits that fail get `App/Error` (403/404/500); normal loads keep the
  PHP error pages.
- SSR: `Inertia::render(…, ssr: true)` on public pages only. Locally: `npm run build` (also writes
  `build/ssr/ssr.js`), `npm run ssr` (port 13714), and in `.env` `inertia.ssr.enabled = true`,
  `inertia.ssr.url = http://127.0.0.1:13714/render`. Off by default (`Config\Inertia`); failures fall back to the
  browser render. SSR pages are indexable with hreflang links; other Inertia pages stay `noindex`.
  A public page passes `viewData: PublicProps::seo($title, $description)` for the meta description, canonical,
  Open Graph and share image. `HtmlMinifier` leaves the server-rendered body alone (React needs its `<!-- -->`
  text separators to hydrate). `#app` gets `data-ready="true"` once React has taken over (`AppReady`); browser
  tests wait for it before they click.
- Forms to CI4 controllers: post with Inertia (`forceFormData: true` when not using the form kit), because CI4's
  `getPost()` does not read JSON bodies.
- Kits in `resources/js/components/spmb` (barrel `@/components/spmb`):
  - Lists: `TableParams::make()->sortable([...], default: '-key')->searchable([...])->filter('key', 'col', [...])
    ->fromRequest($this->request)->paginate($builderOrModel, $map)` gives `{data, meta}`; render
    `<DataTable result={props.rows} prop="rows" columns={…} filters={…} />`. Address format `page`, `per_page`,
    `sort` (`-col` descending), `q`, `filter[key]`; defaults are left out; only whitelisted columns and values
    reach SQL.
  - Forms: `useSpmbForm({schema, defaultValues})` + `<SpmbForm form action method>` + `InputField`,
    `TextareaField`, `SelectField`, `CheckboxField`, `SwitchField`, `FileField`, `SubmitButton`; zod messages in
    plain Indonesian (`lib/zod-id.ts`); the server `errors` land on the same fields. Submits with `router.visit`
    (no second copy of the values in Inertia's `useForm`); PUT/PATCH with files go as POST + `_method`.
  - `FileDrop` (drag and drop, type and size checks, previews, progress), `ConfirmDialog` / `useConfirm()`,
    `<Toaster />` (in every layout; shows `flash` once), `EmptyState` (icon or art), `Art` (inline SVG imported
    with `?raw` so the `--art-*` tokens in `resources/css/art.css` recolour it, D-141), `StatusBadge` (labels from
    the `Status` language file, tones in `status.ts`).
  - Kit texts default to Indonesian (`kit-text.ts`); a `Kit` language file may override them per locale.
  - Vitest: mock Inertia with `vi.mock('@inertiajs/react', () => import('./test-inertia'))`.
