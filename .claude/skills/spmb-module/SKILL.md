---
name: spmb-module
description: Create or modify a feature module in the SPMB Laravel 13 app (app/Modules/<Name>) — provider, routes behind the Pennant gate, permissions in the registry, settings in the catalogue, audited models on the tenant connection, migrations in the stage range, isolation cases and tests on two presets. Use for any new feature or schema change.
---

# Building a module (Laravel 13, D-164, D-185)

Each feature (Pendaftaran, Berkas, Tes, Nilai, Pengumuman, Pesan, Daftar Ulang, Pembayaran, Perlengkapan, Laporan,
Situs, Asisten, …) is a self-contained module, switched on per school (within the plan) by a Pennant feature.
Core modules cannot be switched off: `pengaturan`, `pengguna`, `profil`, `panduan`, `riwayat`
(`ModuleRegistry::CORE`). The order and specs are in `docs/rewrite-plan.md` §7 and §13.

## Layout (`docs/rewrite-plan.md` §7)

```
app/Modules/<Name>/
├── Providers/<Name>ServiceProvider.php  # extends App\Platform\Modules\ModuleServiceProvider
├── Http/Controllers/  Http/Requests/     # thin controllers; validation in form requests
├── Actions/                              # business rules, one action per use case
├── Models/                               # tenant models: protected $connection = 'tenant'
├── Data/                                 # laravel-data DTOs → TypeScript (R3)
├── Policies/
├── Lang/{id,en,ar}/                      # UI text: English keys, Indonesian values first
├── Guide/<peran>.md                      # /panduan sections per role (Indonesian, spmb-copy)
├── Pages/*.tsx                           # Inertia pages, resolved by glob (R3)
└── Tests/
```

Register the provider in `bootstrap/providers.php`. Migrations stay under `database/migrations/{central,reference,
tenant}` (the tenant runner reads one path) with the stage's timestamp range `2027_01_<stage>_HHMMSS_…`; never take a
timestamp outside your stage's range.

## Provider contract (`App\Platform\Modules\Contracts\Module`)

```php
final class PendaftaranServiceProvider extends ModuleServiceProvider
{
    public function key(): string { return 'pendaftaran'; }        // lower case, hyphens; permission prefix
    public function label(): string { return 'Pendaftaran'; }      // Indonesian, shown to staff
    public function permissions(): array { return ['pendaftar.view' => '…']; } // every key in PermissionRegistry
    public function menu(): array { return [new MenuItem(...)]; }  // hidden when the module is off
    public function guideSections(): array { return [new GuideSection(...)]; }
    public function routes(): void { Route::get('/admin/pendaftar', …); } // loaded behind the gate
    public function schedule(Schedule $schedule): void {
        $schedule->call(fn () => $this->forEachSchool(fn (School $s) => …))->daily(); // only schools where on
    }
}
```

- **Gate:** the registry wraps `routes()` in the `module:<key>` middleware (`EnsureModuleIsOn`): 404 when off. Check
  in code with `ModuleManager::isEnabled($key)`, not raw `Feature::active()` (that skips the plan cap).
- **Enable/disable** only through `App\Platform\Modules\ModuleManager` (`enable`, `disable`, `sync`): it respects the
  plan (`PlanLimits`), core modules and writes the audited `school.modules` change.
- **Plan limits:** read with `PlanLimits::limit()` / `allows()` / `assertAllows()` (`PlanLimitKey`); refuse politely (Indonesian) when a limit is hit.

## Rules

1. **Never hard-code a school** (D-165, D-169): no school names, domains, numbers or `if school == …` in code or
   tests. Differences come from settings, data (forms/flows), modules or a strategy class.
2. **Tenant connection:** school data only in tenant models (`$connection = 'tenant'`); central/reference models name
   their connection. Cache keys, files, queue jobs and sessions are per school automatically; never keep school
   state in static properties or singletons (Octane) — use scoped bindings.
3. **Permissions, not role names:** `$user->can('pendaftar.edit')`. Add each key with its Indonesian label to
   `App\Platform\Permissions\PermissionRegistry` (coordinator-owned file: ask the coordinator) and return it from
   `permissions()`. Keys keep the names used on `react` (`modul.aksi`).
4. **Settings first:** every configurable value is a catalogue key in `App\Platform\Settings\SettingsCatalogue`
   (type, default, scope, permission) and a row in `docs/rewrite-plan.md` §5 in the same PR. Read with
   `SchoolSettings::get('key')` / `PlatformSettings::get(...)`; write with `set()` (audited, cache flushed).
   Lists and tables (classes, waves, fees) are tables, not settings.
5. **Audit every change to applicant data** (D-184): the model implements `App\Platform\Audit\Contracts\Auditable`
   and uses `App\Platform\Audit\Concerns\AuditsChanges`; change audited data through models (mass updates are not
   logged). Income and similar fields go in `auditExcludedAttributes()`; income never leaves the interview
   (D-126, D-161). Other actions use `AuditLogger::school()` (or `central()`).
6. **Sensitive data:** NIK/NISN/KK and income encrypted with a blind index for lookups (§6.2); QR codes and links
   carry random tokens, never NIK/NISN. Applicants have no account (D-008).
7. **Schema conventions (D-187):** PostgreSQL types (`uuid`, `text`, `jsonb`, `timestamptz`); enums as text + CHECK
   via `App\Support\Database\EnumCheck`; append-only tables via `AppendOnly`; translated text for new tables as one
   jsonb `{id,en,ar}` cast with `App\Support\Casts\Translations`. Update `docs/data-dictionary.md`.
8. **URLs in Indonesian**, kebab-case (`/admin/daftar-ulang`); UI text plain Indonesian (`spmb-copy`), public pages
   also en/ar (D-109). Every user-facing feature gets a guide section per role.

## Tests (Pest)

- Feature test per route: permission allowed/denied, and 404 when the module is off.
- **Isolation case for every new route and job** in `tests/Isolation` (school A never sees school B; the route
  coverage test fails otherwise).
- Run the main flows on **two presets** (`umum` and `demo`) so nothing depends on one school's values.
- Use `school('a')` / `school('b')` helpers; no real school data in fixtures.

## Finish

- `composer test`, `composer test:isolation`, `composer lint`; `pnpm run build` when frontend files changed.
- Update `docs/` per `spmb-docs` (module list, permissions, settings §5, data dictionary, CHANGELOG).
