<?php

declare(strict_types=1);

use App\Auth\AuthServiceProvider;
use App\Central\Admins\AdminsServiceProvider;
use App\Central\Domains\DomainsServiceProvider;
use App\Central\Schools\SchoolsServiceProvider;
use App\Central\Support\SupportServiceProvider;
use App\Modules\Pengguna\Providers\PenggunaServiceProvider;
use App\Modules\Profil\Providers\ProfilServiceProvider;
use App\Modules\Referensi\Providers\ReferensiServiceProvider;
use App\Pdf\PdfServiceProvider;
use App\Platform\Audit\AuditServiceProvider;
use App\Platform\Modules\ModulesServiceProvider;
use App\Platform\Settings\SettingsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    TenancyServiceProvider::class,
    AuditServiceProvider::class,
    SettingsServiceProvider::class,
    ModulesServiceProvider::class,
    PdfServiceProvider::class,
    AuthServiceProvider::class,
    PenggunaServiceProvider::class,
    ProfilServiceProvider::class,
    SupportServiceProvider::class,
    ReferensiServiceProvider::class,
    AdminsServiceProvider::class,
    DomainsServiceProvider::class,
    SchoolsServiceProvider::class,
];
