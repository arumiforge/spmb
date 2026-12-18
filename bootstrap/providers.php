<?php

declare(strict_types=1);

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
    ReferensiServiceProvider::class,
];
