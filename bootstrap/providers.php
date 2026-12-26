<?php

declare(strict_types=1);

use App\Auth\AuthServiceProvider;
use App\Central\Admins\AdminsServiceProvider;
use App\Central\Ai\AiServiceProvider;
use App\Central\Billing\BillingServiceProvider;
use App\Central\Domains\DomainsServiceProvider;
use App\Central\Schools\SchoolsServiceProvider;
use App\Central\Server\ServerServiceProvider;
use App\Central\Settings\PlatformSettingsServiceProvider;
use App\Central\Support\SupportServiceProvider;
use App\Modules\Analitik\Providers\AnalitikServiceProvider;
use App\Modules\Asisten\Providers\AsistenServiceProvider;
use App\Modules\Berkas\Providers\BerkasServiceProvider;
use App\Modules\Kartu\Providers\KartuServiceProvider;
use App\Modules\Panduan\Providers\PanduanServiceProvider;
use App\Modules\Pendaftaran\Providers\PendaftaranServiceProvider;
use App\Modules\Pengaturan\Providers\PengaturanServiceProvider;
use App\Modules\Pengguna\Providers\PenggunaServiceProvider;
use App\Modules\Pengumuman\Providers\PengumumanServiceProvider;
use App\Modules\Profil\Providers\ProfilServiceProvider;
use App\Modules\Referensi\Providers\ReferensiServiceProvider;
use App\Modules\Riwayat\Providers\RiwayatServiceProvider;
use App\Modules\Situs\Providers\SitusServiceProvider;
use App\Modules\Statistik\Providers\StatistikServiceProvider;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Monitoring\MonitoringServiceProvider;
use App\Pdf\PdfServiceProvider;
use App\Platform\Audit\AuditServiceProvider;
use App\Platform\Modules\ModulesServiceProvider;
use App\Platform\Security\Turnstile\TurnstileServiceProvider;
use App\Platform\Settings\SettingsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;
use App\Providers\TenancyServiceProvider;
use Laravel\Horizon\HorizonServiceProvider as HorizonPackageServiceProvider;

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
    PengaturanServiceProvider::class,
    DomainsServiceProvider::class,
    SchoolsServiceProvider::class,
    // R7 Monitoring (D-221, D-222): Horizon's discovery is off (composer.json), so its domain is set first.
    HorizonServiceProvider::class,
    HorizonPackageServiceProvider::class,
    MonitoringServiceProvider::class,
    ServerServiceProvider::class,
    PlatformSettingsServiceProvider::class,
    AiServiceProvider::class,
    // R10 Situs and Analitik (D-235, D-236).
    SitusServiceProvider::class,
    AnalitikServiceProvider::class,
    AsistenServiceProvider::class,
    // R11 Pendaftaran and Berkas (D-240).
    PendaftaranServiceProvider::class,
    BerkasServiceProvider::class,
    // R12 Kartu (D-247).
    KartuServiceProvider::class,
    // R14 Tes (D-256).
    TesServiceProvider::class,
    PengumumanServiceProvider::class, // R17 (D-273)
    TurnstileServiceProvider::class,
    BillingServiceProvider::class, // R9 billing (D-230)
    // R16 Riwayat, Statistik and Panduan (D-261…D-263).
    RiwayatServiceProvider::class,
    StatistikServiceProvider::class,
    PanduanServiceProvider::class,
];
