<?php

declare(strict_types=1);

namespace Tests\Isolation;

/**
 * Every route must appear here (rewrite plan §9.3). RouteCoverageTest fails for a route in neither list.
 *
 * - CENTRAL: platform routes served only on central hosts (or framework routes without school data).
 * - CASES: school routes, each with the isolation test that proves another school's data stays out.
 *
 * Keys are "<METHOD> <uri>" as Laravel lists them (uri without the leading slash, `/` for the root), plus " @central"
 * for a route bound to the central hosts (`Route::domain`), so it does not clash with a school page on the same path.
 */
final class RouteCoverage
{
    /** @var array<string, string> route => why it is central */
    public const array CENTRAL = [
        'GET / @central' => 'Platform Admin home with central figures only (guard platform), the portal front page for everyone else (central hosts only, middleware `central`; tests/Isolation/LandingIsolationTest.php)',
        'GET kesehatan @central' => 'server health check (central hosts only, no school data)',
        'GET up' => 'health check, no data',
        'GET akses-dukungan @central' => 'platform page "Akses dukungan" (guard platform): schools with an active grant, no children data (tests/Isolation/SupportAccessIsolationTest.php)',
        'POST akses-dukungan/{grant}/masuk @central' => 'support hand-over (guard platform): only an active grant (tests/Isolation/SupportAccessIsolationTest.php)',
        'GET referensi @central' => 'Platform Admin reference data, read-only (tests/Isolation/ReferensiPlatformIsolationTest.php)',
        // R5 Admin platform
        'GET admin-platform @central' => 'Platform Admin accounts list (guard platform), no school accounts (tests/Isolation/AdminPlatformIsolationTest.php)',
        'GET admin-platform/tambah @central' => 'add a Platform Admin (guard platform) (tests/Isolation/AdminPlatformIsolationTest.php)',
        'POST admin-platform @central' => 'store a Platform Admin (guard platform), central connection only (tests/Isolation/AdminPlatformIsolationTest.php)',
        'GET admin-platform/{admin}/ubah @central' => 'edit a Platform Admin (guard platform) (tests/Isolation/AdminPlatformIsolationTest.php)',
        'PUT admin-platform/{admin} @central' => 'update a Platform Admin (guard platform) (tests/Isolation/AdminPlatformIsolationTest.php)',
        'POST admin-platform/{admin}/nonaktifkan @central' => 'deactivate a Platform Admin (guard platform), never self or the last active one (tests/Isolation/AdminPlatformIsolationTest.php)',
        'POST admin-platform/{admin}/aktifkan @central' => 'reactivate a Platform Admin (guard platform) (tests/Isolation/AdminPlatformIsolationTest.php)',
        'POST admin-platform/{admin}/kata-sandi @central' => 'temporary password for a Platform Admin (guard platform) (tests/Isolation/AdminPlatformIsolationTest.php)',
        'DELETE admin-platform/{admin}/verifikasi-dua-langkah @central' => 'switch off a Platform Admin\'s two-step verification (guard platform) (tests/Isolation/AdminPlatformIsolationTest.php)',
        // R7 Domain
        'GET sekolah/{school}/domain @central' => 'domains of a school with the checklist (guard platform), no children data (tests/Isolation/DomainIsolationTest.php)',
        'POST sekolah/{school}/domain @central' => 'add a domain to a school (guard platform), central connection only (tests/Isolation/DomainIsolationTest.php)',
        'POST sekolah/{school}/domain/{domain}/periksa @central' => 'run a domain\'s checklist (guard platform), domain scoped to the school (tests/Isolation/DomainIsolationTest.php)',
        'POST sekolah/{school}/domain/{domain}/hubungkan @central' => 'connect a domain through Cloudflare (guard platform), domain scoped to the school (tests/Isolation/DomainIsolationTest.php)',
        'POST sekolah/{school}/domain/{domain}/utama @central' => 'make a domain primary (guard platform), domain scoped to the school (tests/Isolation/DomainIsolationTest.php)',
        'DELETE sekolah/{school}/domain/{domain} @central' => 'remove a non-primary domain (guard platform), domain scoped to the school (tests/Isolation/DomainIsolationTest.php)',
        // R7 Sekolah
        'GET sekolah @central' => 'schools list (guard platform): central rows only, no counts from school databases (tests/Isolation/SekolahIsolationTest.php)',
        'GET sekolah/baru @central' => 'provisioning wizard (guard platform) (tests/Isolation/SekolahIsolationTest.php)',
        'POST sekolah @central' => 'start provisioning a school (guard platform), central connection plus the new school\'s own database (tests/Isolation/SekolahIsolationTest.php)',
        'GET sekolah/{school} @central' => 'school page with checklist and provisioning log (guard platform), no children data (tests/Isolation/SekolahIsolationTest.php)',
        'POST sekolah/{school}/provisioning/ulangi @central' => 'retry provisioning from the failed step (guard platform) (tests/Isolation/SekolahIsolationTest.php)',
        'POST sekolah/{school}/provisioning/kata-sandi @central' => 'one-time reveal of the Super Admin\'s temporary password, only to the Platform Admin who started the run (tests/Isolation/SekolahIsolationTest.php)',
        'POST sekolah/{school}/tangguhkan @central' => 'suspend a school, status only, audited (guard platform) (tests/Isolation/SekolahIsolationTest.php)',
        'POST sekolah/{school}/aktifkan @central' => 'reactivate a school, status only, audited (guard platform) (tests/Isolation/SekolahIsolationTest.php)',
        'POST sekolah/{school}/arsipkan @central' => 'archive a school, status only, audited (guard platform) (tests/Isolation/SekolahIsolationTest.php)',
        // R7 Monitoring
        'GET horizon/api/batches @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'POST horizon/api/batches/retry/{id} @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/batches/{id} @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/jobs/completed @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/jobs/failed @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/jobs/failed/{id} @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/jobs/pending @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'POST horizon/api/jobs/retry/{id} @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/jobs/silenced @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/jobs/{id} @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/masters @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/metrics/jobs @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/metrics/jobs/{id} @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/metrics/queues @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/metrics/queues/{id} @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/monitoring @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'POST horizon/api/monitoring @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/monitoring/{tag} @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'DELETE horizon/api/monitoring/{tag} @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/stats @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/api/workload @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET horizon/{view?} @central' => 'Horizon (guard platform, first central host only), jobs carry no children data (tests/Isolation/MonitoringIsolationTest.php)',
        'GET kondisi-server @central' => 'platform page "Kondisi server" (guard platform), read-only, per school only name and migration state (tests/Isolation/MonitoringIsolationTest.php)',
        'POST errors @central' => 'browser error reports from central pages, scrubbed, no school (tests/Feature/Monitoring/BrowserErrorTest.php)',
        // R7 Pengaturan platform
        // R18 Koneksi AI
        'GET koneksi-ai @central' => 'the AI connections (guard platform), central `ai_connections` only, keys never sent (tests/Isolation/KoneksiAiIsolationTest.php)',
        'POST koneksi-ai @central' => 'add an AI connection (guard platform), central `ai_connections` only, keys never sent (tests/Isolation/KoneksiAiIsolationTest.php)',
        'PUT koneksi-ai/urutan @central' => 'order of the AI connections (guard platform), central `ai_connections` only, keys never sent (tests/Isolation/KoneksiAiIsolationTest.php)',
        'PUT koneksi-ai/{connection} @central' => 'change an AI connection (guard platform), central `ai_connections` only, keys never sent (tests/Isolation/KoneksiAiIsolationTest.php)',
        'DELETE koneksi-ai/{connection} @central' => 'delete an AI connection (guard platform), central `ai_connections` only, keys never sent (tests/Isolation/KoneksiAiIsolationTest.php)',
        'POST koneksi-ai/{connection}/tes @central' => 'test an AI connection (guard platform), central `ai_connections` only, keys never sent (tests/Isolation/KoneksiAiIsolationTest.php)',
        'GET pengaturan-platform @central' => 'platform settings page (guard platform), central `platform_settings` only, secrets never sent (tests/Isolation/PengaturanPlatformIsolationTest.php)',
        'PUT pengaturan-platform/{group} @central' => 'save one group of platform settings (guard platform), central connection only, audited (tests/Isolation/PengaturanPlatformIsolationTest.php)',
        // R9 Billing (D-230): platform pages, guard platform, central connection only. Each area adds its routes
        // inside its own sub-block.
        // R9 Paket (a1)
        'GET paket @central' => 'plans list (guard platform), central `plans` only (tests/Isolation/BillingPlatformIsolationTest.php)',
        'GET paket/baru @central' => 'add-plan form (guard platform) (tests/Isolation/BillingPlatformIsolationTest.php)',
        'POST paket @central' => 'add a plan (guard platform), central connection only, audited (tests/Isolation/BillingPlatformIsolationTest.php)',
        'GET paket/{plan}/ubah @central' => 'edit-plan form (guard platform) (tests/Isolation/BillingPlatformIsolationTest.php)',
        'PUT paket/{plan} @central' => 'save a plan (guard platform), central connection only, audited (tests/Isolation/BillingPlatformIsolationTest.php)',
        'POST paket/{plan}/pensiunkan @central' => 'retire a plan (guard platform), audited (tests/Isolation/BillingPlatformIsolationTest.php)',
        'POST paket/{plan}/pakai-lagi @central' => 'bring a retired plan back (guard platform), audited (tests/Isolation/BillingPlatformIsolationTest.php)',
        // R9 Paket end
        // --
        // R9 Langganan (a1)
        'GET langganan @central' => 'every school\'s subscription (guard platform), central rows only, no children data (tests/Isolation/BillingPlatformIsolationTest.php)',
        'GET langganan/{school} @central' => 'one school\'s subscription and history (guard platform), central rows only (tests/Isolation/BillingPlatformIsolationTest.php)',
        'POST langganan/{school}/mulai @central' => 'start a subscription (guard platform), through SubscriptionChanges with a reason (tests/Isolation/BillingPlatformIsolationTest.php)',
        'POST langganan/{school}/perpanjang @central' => 'extend a subscription (guard platform), through SubscriptionChanges with a reason (tests/Isolation/BillingPlatformIsolationTest.php)',
        'POST langganan/{school}/ganti-paket @central' => 'change the plan (guard platform), through SubscriptionChanges with a reason (tests/Isolation/BillingPlatformIsolationTest.php)',
        'POST langganan/{school}/hentikan @central' => 'suspend a subscription (guard platform), through SubscriptionChanges with a reason (tests/Isolation/BillingPlatformIsolationTest.php)',
        'POST langganan/{school}/aktifkan @central' => 'activate a subscription (guard platform), through SubscriptionChanges with a reason (tests/Isolation/BillingPlatformIsolationTest.php)',
        'POST langganan/{school}/arsipkan @central' => 'archive a subscription (guard platform), through SubscriptionChanges with a reason (tests/Isolation/BillingPlatformIsolationTest.php)',
        // R9 Langganan end
        // --
        // R9 Pembayaran (b1)
        'GET pembayaran @central' => 'every school\'s payments for the Platform Admin (guard platform), central rows only (tests/Isolation/BillingPaymentIsolationTest.php)',
        'POST pembayaran @central' => 'record a payment by hand (guard platform), through PaymentDecisions (tests/Isolation/BillingPaymentIsolationTest.php)',
        'GET pembayaran/{payment} @central' => 'one payment with its proofs (guard platform), central rows only (tests/Isolation/BillingPaymentIsolationTest.php)',
        'GET pembayaran/{payment}/bukti/{proof} @central' => 'a payment proof streamed from that school\'s own private disk (guard platform) (tests/Isolation/BillingPaymentIsolationTest.php)',
        'POST pembayaran/{payment}/terima @central' => 'confirm a payment (guard platform): extends through SubscriptionChanges, then issues the receipt (tests/Isolation/BillingPaymentIsolationTest.php)',
        'POST pembayaran/{payment}/tolak @central' => 'reject a payment with a reason (guard platform), the end date stays (tests/Isolation/BillingPaymentIsolationTest.php)',
        // R9 Pembayaran end
        // --
        // R9 Dokumen tagihan (b2)
        'GET pembayaran/tagihan/{invoice}/pdf @central' => 'any school\'s invoice PDF for the Platform Admin (guard platform), read from that school\'s own archive (tests/Isolation/BillingDocumentIsolationTest.php)',
        'GET pembayaran/{payment}/kuitansi/pdf @central' => 'any school\'s receipt PDF for the Platform Admin (guard platform), read from that school\'s own archive (tests/Isolation/BillingDocumentIsolationTest.php)',
        // R9 Dokumen tagihan end
        // R9 Billing end
        // R7 Landing
        'GET en @central' => 'portal front page in English, no school data (tests/Isolation/LandingIsolationTest.php)',
        'GET ar @central' => 'portal front page in Arabic, no school data (tests/Isolation/LandingIsolationTest.php)',
    ];

    /** @var array<string, string> route => isolation test file */
    public const array CASES = [
        'GET _probe' => 'tests/Isolation/OctaneLoopTest.php',
        'GET /' => 'tests/Isolation/FrontendIsolationTest.php',
        'GET en' => 'tests/Isolation/FrontendIsolationTest.php',
        'GET ar' => 'tests/Isolation/FrontendIsolationTest.php',
        'GET demo/dasbor' => 'tests/Isolation/FrontendIsolationTest.php',
        'GET pengguna' => 'tests/Isolation/PenggunaIsolationTest.php',
        'GET pengguna/tambah' => 'tests/Isolation/PenggunaIsolationTest.php',
        'POST pengguna' => 'tests/Isolation/PenggunaIsolationTest.php',
        'GET pengguna/keamanan' => 'tests/Isolation/PenggunaIsolationTest.php',
        'PUT pengguna/keamanan' => 'tests/Isolation/PenggunaIsolationTest.php',
        'GET pengguna/{pengguna}/ubah' => 'tests/Isolation/PenggunaIsolationTest.php',
        'PUT pengguna/{pengguna}' => 'tests/Isolation/PenggunaIsolationTest.php',
        'POST pengguna/{pengguna}/nonaktifkan' => 'tests/Isolation/PenggunaIsolationTest.php',
        'POST pengguna/{pengguna}/aktifkan' => 'tests/Isolation/PenggunaIsolationTest.php',
        'POST pengguna/{pengguna}/kata-sandi' => 'tests/Isolation/PenggunaIsolationTest.php',
        'DELETE pengguna/{pengguna}/verifikasi-dua-langkah' => 'tests/Isolation/PenggunaIsolationTest.php',
        'GET pengguna/keamanan/akses-dukungan' => 'tests/Isolation/SupportAccessIsolationTest.php',
        'POST pengguna/keamanan/akses-dukungan' => 'tests/Isolation/SupportAccessIsolationTest.php',
        'DELETE pengguna/keamanan/akses-dukungan' => 'tests/Isolation/SupportAccessIsolationTest.php',
        'DELETE pengguna/keamanan/akses-dukungan/sesi/{session}' => 'tests/Isolation/SupportAccessIsolationTest.php',
        'GET dukungan/masuk/{token}' => 'tests/Isolation/SupportAccessIsolationTest.php',
        'GET sekolah-asal/cari' => 'tests/Isolation/ReferensiLookupIsolationTest.php',
        'GET wilayah/daftar' => 'tests/Isolation/ReferensiLookupIsolationTest.php',
        'GET wilayah/cari' => 'tests/Isolation/ReferensiLookupIsolationTest.php',
        'GET admin/referensi/sekolah' => 'tests/Isolation/ReferensiAdminIsolationTest.php',
        'POST admin/referensi/sekolah' => 'tests/Isolation/ReferensiAdminIsolationTest.php',
        'PUT admin/referensi/sekolah/{sekolah}' => 'tests/Isolation/ReferensiAdminIsolationTest.php',
        'POST admin/referensi/sekolah/{sekolah}/nonaktifkan' => 'tests/Isolation/ReferensiAdminIsolationTest.php',
        'POST admin/referensi/sekolah/{sekolah}/aktifkan' => 'tests/Isolation/ReferensiAdminIsolationTest.php',
        // Sign-in on school hosts and on the central host (D-206, D-207).
        'GET masuk' => 'tests/Isolation/SignInIsolationTest.php',
        'POST masuk' => 'tests/Isolation/SignInIsolationTest.php',
        'GET masuk/verifikasi' => 'tests/Isolation/SignInIsolationTest.php',
        'POST masuk/verifikasi' => 'tests/Isolation/SignInIsolationTest.php',
        'POST masuk/passkey/opsi' => 'tests/Isolation/SignInIsolationTest.php',
        'POST masuk/passkey' => 'tests/Isolation/SignInIsolationTest.php',
        'POST keluar' => 'tests/Isolation/SignInIsolationTest.php',
        'GET ganti-kata-sandi' => 'tests/Isolation/SignInIsolationTest.php',
        'POST ganti-kata-sandi' => 'tests/Isolation/SignInIsolationTest.php',
        'GET atur-verifikasi' => 'tests/Isolation/SignInIsolationTest.php',
        'POST atur-verifikasi' => 'tests/Isolation/SignInIsolationTest.php',
        'GET atur-verifikasi/kode-cadangan' => 'tests/Isolation/SignInIsolationTest.php',
        'POST profil/passkey/opsi' => 'tests/Isolation/SignInIsolationTest.php',
        'POST profil/passkey' => 'tests/Isolation/SignInIsolationTest.php',
        'DELETE profil/passkey/{id}' => 'tests/Isolation/SignInIsolationTest.php',
        'GET dasbor' => 'tests/Isolation/SignInIsolationTest.php',
        'GET masuk @central' => 'tests/Isolation/SignInIsolationTest.php',
        'POST masuk @central' => 'tests/Isolation/SignInIsolationTest.php',
        'GET masuk/verifikasi @central' => 'tests/Isolation/SignInIsolationTest.php',
        'POST masuk/verifikasi @central' => 'tests/Isolation/SignInIsolationTest.php',
        'POST masuk/passkey/opsi @central' => 'tests/Isolation/SignInIsolationTest.php',
        'POST masuk/passkey @central' => 'tests/Isolation/SignInIsolationTest.php',
        'POST keluar @central' => 'tests/Isolation/SignInIsolationTest.php',
        'GET ganti-kata-sandi @central' => 'tests/Isolation/SignInIsolationTest.php',
        'POST ganti-kata-sandi @central' => 'tests/Isolation/SignInIsolationTest.php',
        'GET atur-verifikasi @central' => 'tests/Isolation/SignInIsolationTest.php',
        'POST atur-verifikasi @central' => 'tests/Isolation/SignInIsolationTest.php',
        'GET atur-verifikasi/kode-cadangan @central' => 'tests/Isolation/SignInIsolationTest.php',
        'POST profil/passkey/opsi @central' => 'tests/Isolation/SignInIsolationTest.php',
        'POST profil/passkey @central' => 'tests/Isolation/SignInIsolationTest.php',
        'DELETE profil/passkey/{id} @central' => 'tests/Isolation/SignInIsolationTest.php',
        // R5 Profil: the own-account page on school hosts and on the central host (app/Modules/Profil).
        'GET profil' => 'tests/Isolation/ProfilIsolationTest.php',
        'PUT profil' => 'tests/Isolation/ProfilIsolationTest.php',
        'PUT profil/kata-sandi' => 'tests/Isolation/ProfilIsolationTest.php',
        'POST profil/verifikasi/kode-cadangan' => 'tests/Isolation/ProfilIsolationTest.php',
        'DELETE profil/verifikasi' => 'tests/Isolation/ProfilIsolationTest.php',
        'GET profil @central' => 'tests/Isolation/ProfilIsolationTest.php',
        'PUT profil @central' => 'tests/Isolation/ProfilIsolationTest.php',
        'PUT profil/kata-sandi @central' => 'tests/Isolation/ProfilIsolationTest.php',
        'POST profil/verifikasi/kode-cadangan @central' => 'tests/Isolation/ProfilIsolationTest.php',
        'DELETE profil/verifikasi @central' => 'tests/Isolation/ProfilIsolationTest.php',
        // R7 Domain
        'GET .well-known/spmb-sekolah' => 'tests/Isolation/DomainIsolationTest.php',
        // R7 Monitoring
        'POST errors' => 'tests/Isolation/MonitoringIsolationTest.php',
        // R9 Langganan (D-230): the school Super Admin's subscription page on school hosts (app/Central/Billing/School).
        // R9 Langganan sekolah (b1)
        'GET langganan' => 'tests/Isolation/BillingPaymentIsolationTest.php',
        'POST langganan/tagihan' => 'tests/Isolation/BillingPaymentIsolationTest.php',
        'POST langganan/pembayaran' => 'tests/Isolation/BillingPaymentIsolationTest.php',
        // R9 Langganan sekolah end
        // --
        // R9 Dokumen sekolah (b2)
        'GET langganan/tagihan/{invoice}/pdf' => 'tests/Isolation/BillingDocumentIsolationTest.php',
        'GET langganan/kuitansi/{payment}/pdf' => 'tests/Isolation/BillingDocumentIsolationTest.php',
        // R9 Dokumen sekolah end
        // R9 end
        // R8 Pengaturan: school settings pages under /pengaturan (app/Modules/Pengaturan).
        'GET aset/merek/{file}' => 'tests/Isolation/PengaturanSekolahIsolationTest.php',
        'GET pengaturan/sekolah' => 'tests/Isolation/PengaturanSekolahIsolationTest.php',
        'PUT pengaturan/sekolah' => 'tests/Isolation/PengaturanSekolahIsolationTest.php',
        'GET pengaturan/tampilan' => 'tests/Isolation/PengaturanSekolahIsolationTest.php',
        'PUT pengaturan/tampilan' => 'tests/Isolation/PengaturanSekolahIsolationTest.php',
        'POST pengaturan/tampilan/gambar/{slot}' => 'tests/Isolation/PengaturanSekolahIsolationTest.php',
        'DELETE pengaturan/tampilan/gambar/{slot}' => 'tests/Isolation/PengaturanSekolahIsolationTest.php',
        'DELETE pengaturan/tampilan/gambar/foto-sampul/{file}' => 'tests/Isolation/PengaturanSekolahIsolationTest.php',
        'GET pengaturan/bahasa-waktu' => 'tests/Isolation/PengaturanSekolahIsolationTest.php',
        'PUT pengaturan/bahasa-waktu' => 'tests/Isolation/PengaturanSekolahIsolationTest.php',
        'GET pengaturan/sistem' => 'tests/Isolation/PengaturanSistemIsolationTest.php',
        'PUT pengaturan/sistem' => 'tests/Isolation/PengaturanSistemIsolationTest.php',
        'GET pengaturan/pdf' => 'tests/Isolation/PengaturanSistemIsolationTest.php',
        'PUT pengaturan/pdf' => 'tests/Isolation/PengaturanSistemIsolationTest.php',
        'GET pengaturan/modul' => 'tests/Isolation/PengaturanSistemIsolationTest.php',
        'PUT pengaturan/modul/{module}' => 'tests/Isolation/PengaturanSistemIsolationTest.php',
        'GET pengaturan/formulir' => 'tests/Isolation/PengaturanFormulirIsolationTest.php',
        'PUT pengaturan/formulir/draf' => 'tests/Isolation/PengaturanFormulirIsolationTest.php',
        'DELETE pengaturan/formulir/draf' => 'tests/Isolation/PengaturanFormulirIsolationTest.php',
        'POST pengaturan/formulir/terbitkan' => 'tests/Isolation/PengaturanFormulirIsolationTest.php',
        'GET pengaturan/alur' => 'tests/Isolation/PengaturanFormulirIsolationTest.php',
        'PUT pengaturan/alur' => 'tests/Isolation/PengaturanFormulirIsolationTest.php',
        'GET pengaturan/tahun-ajaran' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'POST pengaturan/tahun-ajaran' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'PUT pengaturan/tahun-ajaran/{academicYear}' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'PUT pengaturan/tahun-ajaran/{academicYear}/berjalan' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'PUT pengaturan/tahun-ajaran/{academicYear}/status' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'DELETE pengaturan/tahun-ajaran/{academicYear}' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'GET pengaturan/kelas' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'POST pengaturan/kelas' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'PUT pengaturan/kelas/urutan' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'PUT pengaturan/kelas/{classType}' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'PUT pengaturan/kelas/{classType}/aktif' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'DELETE pengaturan/kelas/{classType}' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'POST pengaturan/kelas/pernyataan' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'PUT pengaturan/kelas/pernyataan/urutan' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'PUT pengaturan/kelas/pernyataan/{statement}' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'PUT pengaturan/kelas/pernyataan/{statement}/aktif' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'DELETE pengaturan/kelas/pernyataan/{statement}' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'GET pengaturan/gelombang' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'POST pengaturan/gelombang' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'PUT pengaturan/gelombang/{wave}' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'PUT pengaturan/gelombang/{wave}/aktif' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'DELETE pengaturan/gelombang/{wave}' => 'tests/Isolation/PengaturanPendaftaranIsolationTest.php',
        'GET pengaturan/nomor-pendaftaran' => 'tests/Isolation/PengaturanNomorDokumenIsolationTest.php',
        'PUT pengaturan/nomor-pendaftaran' => 'tests/Isolation/PengaturanNomorDokumenIsolationTest.php',
        'GET pengaturan/nomor-pendaftaran/contoh' => 'tests/Isolation/PengaturanNomorDokumenIsolationTest.php',
        'GET pengaturan/jenis-dokumen' => 'tests/Isolation/PengaturanNomorDokumenIsolationTest.php',
        'POST pengaturan/jenis-dokumen' => 'tests/Isolation/PengaturanNomorDokumenIsolationTest.php',
        'PUT pengaturan/jenis-dokumen/urutan' => 'tests/Isolation/PengaturanNomorDokumenIsolationTest.php',
        'PUT pengaturan/jenis-dokumen/{documentType}' => 'tests/Isolation/PengaturanNomorDokumenIsolationTest.php',
        'PUT pengaturan/jenis-dokumen/{documentType}/aktif' => 'tests/Isolation/PengaturanNomorDokumenIsolationTest.php',
        'DELETE pengaturan/jenis-dokumen/{documentType}' => 'tests/Isolation/PengaturanNomorDokumenIsolationTest.php',
        'GET pengaturan/jenis-dokumen/{documentType}/contoh' => 'tests/Isolation/PengaturanNomorDokumenIsolationTest.php',
        'POST pengaturan/jenis-dokumen/{documentType}/contoh' => 'tests/Isolation/PengaturanNomorDokumenIsolationTest.php',
        'DELETE pengaturan/jenis-dokumen/{documentType}/contoh' => 'tests/Isolation/PengaturanNomorDokumenIsolationTest.php',
        // R10 Situs: public pages in three languages (app/Modules/Situs; home is 'GET /', 'GET en', 'GET ar' above).
        'GET persyaratan' => 'tests/Isolation/SitusPagesIsolationTest.php',
        'GET en/persyaratan' => 'tests/Isolation/SitusPagesIsolationTest.php',
        'GET ar/persyaratan' => 'tests/Isolation/SitusPagesIsolationTest.php',
        'GET jadwal' => 'tests/Isolation/SitusPagesIsolationTest.php',
        'GET en/jadwal' => 'tests/Isolation/SitusPagesIsolationTest.php',
        'GET ar/jadwal' => 'tests/Isolation/SitusPagesIsolationTest.php',
        'GET tanya-jawab' => 'tests/Isolation/SitusPagesIsolationTest.php',
        'GET en/tanya-jawab' => 'tests/Isolation/SitusPagesIsolationTest.php',
        'GET ar/tanya-jawab' => 'tests/Isolation/SitusPagesIsolationTest.php',
        'GET panduan-pendaftaran' => 'tests/Isolation/SitusPagesIsolationTest.php',
        'GET en/panduan-pendaftaran' => 'tests/Isolation/SitusPagesIsolationTest.php',
        'GET ar/panduan-pendaftaran' => 'tests/Isolation/SitusPagesIsolationTest.php',
        // R10 Situs: SEO routes of a school host, outside the module gate.
        'GET sitemap.xml' => 'tests/Isolation/SitusSeoIsolationTest.php',
        'GET robots.txt' => 'tests/Isolation/SitusSeoIsolationTest.php',
        'GET aset/situs/gambar-bagikan.png' => 'tests/Isolation/SitusSeoIsolationTest.php',
        // R11 Pendaftaran and Berkas (app/Modules/{Pendaftaran,Berkas}).
        // R11 berkas (a1)
        'POST daftar/berkas/{documentType}' => 'tests/Isolation/BerkasIsolationTest.php',
        'DELETE daftar/berkas/{uploadDraft}' => 'tests/Isolation/BerkasIsolationTest.php',
        'GET daftar/berkas/{uploadDraft}/lihat' => 'tests/Isolation/BerkasIsolationTest.php',
        'GET contoh-berkas/{documentType}' => 'tests/Isolation/BerkasIsolationTest.php',
        // R11 pendaftaran form and drafts (a2)
        'GET daftar' => 'tests/Isolation/PendaftaranFormIsolationTest.php',
        'GET en/daftar' => 'tests/Isolation/PendaftaranFormIsolationTest.php',
        'GET ar/daftar' => 'tests/Isolation/PendaftaranFormIsolationTest.php',
        'POST daftar/draf' => 'tests/Isolation/PendaftaranFormIsolationTest.php',
        'GET daftar/draf' => 'tests/Isolation/PendaftaranFormIsolationTest.php',
        'PUT daftar/draf/langkah/{step}' => 'tests/Isolation/PendaftaranFormIsolationTest.php',
        'DELETE daftar/draf' => 'tests/Isolation/PendaftaranFormIsolationTest.php',
        // R11 pendaftaran submit and finish (b2)
        'POST daftar/kirim' => 'tests/Isolation/PendaftaranSubmitIsolationTest.php',
        'GET daftar/selesai' => 'tests/Isolation/PendaftaranSubmitIsolationTest.php',
        'GET en/daftar/selesai' => 'tests/Isolation/PendaftaranSubmitIsolationTest.php',
        'GET ar/daftar/selesai' => 'tests/Isolation/PendaftaranSubmitIsolationTest.php',
        // end R11
        // R12 Kartu and applicant access (app/Modules/Kartu, app/Modules/Pendaftaran/Applicant).
        // R12 applicant access (a1)
        'GET cek-status' => 'tests/Isolation/CekStatusAccessIsolationTest.php',
        'GET en/cek-status' => 'tests/Isolation/CekStatusAccessIsolationTest.php',
        'GET ar/cek-status' => 'tests/Isolation/CekStatusAccessIsolationTest.php',
        'POST cek-status/masuk' => 'tests/Isolation/CekStatusAccessIsolationTest.php',
        'GET tautan/{token}' => 'tests/Isolation/CekStatusAccessIsolationTest.php',
        'GET en/tautan/{token}' => 'tests/Isolation/CekStatusAccessIsolationTest.php',
        'GET ar/tautan/{token}' => 'tests/Isolation/CekStatusAccessIsolationTest.php',
        'POST cek-status/keluar' => 'tests/Isolation/CekStatusAccessIsolationTest.php',
        'POST cek-status/tautan-baru' => 'tests/Isolation/CekStatusAccessIsolationTest.php',
        // R12 status page (a2)
        'GET cek-status/data' => 'tests/Isolation/CekStatusDataIsolationTest.php',
        'GET en/cek-status/data' => 'tests/Isolation/CekStatusDataIsolationTest.php',
        'GET ar/cek-status/data' => 'tests/Isolation/CekStatusDataIsolationTest.php',
        'GET cek-status/ubah' => 'tests/Isolation/CekStatusDataIsolationTest.php',
        'GET en/cek-status/ubah' => 'tests/Isolation/CekStatusDataIsolationTest.php',
        'GET ar/cek-status/ubah' => 'tests/Isolation/CekStatusDataIsolationTest.php',
        'PUT cek-status/ubah' => 'tests/Isolation/CekStatusDataIsolationTest.php',
        'POST cek-status/berkas/{documentType}' => 'tests/Isolation/CekStatusDataIsolationTest.php',
        // R12 kartu (a3)
        'GET cek-status/kartu' => 'tests/Isolation/KartuIsolationTest.php',
        'GET en/cek-status/kartu' => 'tests/Isolation/KartuIsolationTest.php',
        'GET ar/cek-status/kartu' => 'tests/Isolation/KartuIsolationTest.php',
        'GET kartu/{token}' => 'tests/Isolation/KartuIsolationTest.php',
        'GET en/kartu/{token}' => 'tests/Isolation/KartuIsolationTest.php',
        'GET ar/kartu/{token}' => 'tests/Isolation/KartuIsolationTest.php',
        'GET pendaftar/{registration}/kartu' => 'tests/Isolation/KartuIsolationTest.php',
        'POST pendaftar/{registration}/kartu/baru' => 'tests/Isolation/KartuIsolationTest.php',
        'GET pengaturan/kartu' => 'tests/Isolation/KartuIsolationTest.php',
        'PUT pengaturan/kartu' => 'tests/Isolation/KartuIsolationTest.php',
        // end R12
        // R13 staff registrations and Berkas (app/Modules/{Pendaftaran,Berkas}/Staff).
        // R13 a1 (Data Pendaftar list, export, dashboard)
        'GET admin/pendaftar' => 'tests/Isolation/PendaftaranStaffListIsolationTest.php',
        'GET admin/pendaftar/ekspor' => 'tests/Isolation/PendaftaranStaffListIsolationTest.php',
        // R13 a1 end
        // R13 a2 (registration detail, changes with reasons)
        'GET admin/pendaftar/{registration}' => 'tests/Isolation/PendaftaranStaffDetailIsolationTest.php',
        'PUT admin/pendaftar/{registration}' => 'tests/Isolation/PendaftaranStaffDetailIsolationTest.php',
        'PUT admin/pendaftar/{registration}/kelas-gelombang' => 'tests/Isolation/PendaftaranStaffDetailIsolationTest.php',
        'POST admin/pendaftar/{registration}/batal' => 'tests/Isolation/PendaftaranStaffDetailIsolationTest.php',
        'POST admin/pendaftar/{registration}/pulihkan' => 'tests/Isolation/PendaftaranStaffDetailIsolationTest.php',
        'DELETE admin/pendaftar/{registration}' => 'tests/Isolation/PendaftaranStaffDetailIsolationTest.php',
        // R13 a2 end
        // R13 a3 (Berkas queue, verification, paper receipts)
        'GET admin/berkas' => 'tests/Isolation/BerkasStaffIsolationTest.php',
        'GET admin/berkas/versi/{version}' => 'tests/Isolation/BerkasStaffIsolationTest.php',
        'GET admin/berkas/{registration}/tanda-terima' => 'tests/Isolation/BerkasStaffIsolationTest.php',
        'POST admin/berkas/{registration}/jenis/{documentType}/periksa' => 'tests/Isolation/BerkasStaffIsolationTest.php',
        'POST admin/berkas/{registration}/jenis/{documentType}/terima' => 'tests/Isolation/BerkasStaffIsolationTest.php',
        'POST admin/berkas/{registration}/jenis/{documentType}/ganti' => 'tests/Isolation/BerkasStaffIsolationTest.php',
        // R13 a3 end
        // R13 b (backup form and later waves)
        // R13 b1 (backup form)
        'GET admin/pendaftar/tambah' => 'tests/Isolation/PendaftaranStaffBackupIsolationTest.php',
        'POST admin/pendaftar/tambah' => 'tests/Isolation/PendaftaranStaffBackupIsolationTest.php',
        // end R13
        // R16 Situs admin, Riwayat, Statistik, Analitik admin, Panduan (app/Modules/{Situs/Staff,Riwayat,Statistik,Analitik/Staff,Panduan}).
        // R16 a1 (Situs admin)
        'GET admin/situs/berita-singkat' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'POST admin/situs/berita-singkat' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'PUT admin/situs/berita-singkat/pengaturan' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'PUT admin/situs/berita-singkat/urutan' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'PUT admin/situs/berita-singkat/{item}' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'DELETE admin/situs/berita-singkat/{item}' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'PUT admin/situs/berita-singkat/{item}/aktif' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'GET admin/situs/popup' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'PUT admin/situs/popup' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'POST admin/situs/popup/gambar' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'DELETE admin/situs/popup/gambar' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'GET admin/situs/tanya-jawab' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'POST admin/situs/tanya-jawab' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'PUT admin/situs/tanya-jawab/pengaturan' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'GET admin/situs/tanya-jawab/tambah' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'PUT admin/situs/tanya-jawab/topik' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'PUT admin/situs/tanya-jawab/urutan' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'PUT admin/situs/tanya-jawab/{item}' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'DELETE admin/situs/tanya-jawab/{item}' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        'PUT admin/situs/tanya-jawab/{item}/tampil' => 'tests/Isolation/SitusAdminDaftarIsolationTest.php',
        // R16 a1 end
        // R16 c1 (Situs tampilan)
        'GET admin/situs/beranda' => 'tests/Isolation/SitusAdminTampilanIsolationTest.php',
        'PUT admin/situs/beranda' => 'tests/Isolation/SitusAdminTampilanIsolationTest.php',
        'GET admin/situs/halaman' => 'tests/Isolation/SitusAdminTampilanIsolationTest.php',
        'PUT admin/situs/halaman' => 'tests/Isolation/SitusAdminTampilanIsolationTest.php',
        'GET admin/situs/footer' => 'tests/Isolation/SitusAdminTampilanIsolationTest.php',
        'PUT admin/situs/footer' => 'tests/Isolation/SitusAdminTampilanIsolationTest.php',
        // R16 c1 end
        // R16 a2 (Statistik)
        'GET admin/statistik' => 'tests/Isolation/StatistikIsolationTest.php',
        'GET admin/statistik/unduh/{bagian}' => 'tests/Isolation/StatistikIsolationTest.php',
        // R16 a2 end
        // R16 a3 (Panduan)
        'GET admin/panduan' => 'tests/Isolation/PanduanIsolationTest.php',
        'GET admin/panduan/{peran}' => 'tests/Isolation/PanduanIsolationTest.php',
        // R16 a3 end
        // R16 b1 (Riwayat)
        'GET admin/riwayat' => 'tests/Isolation/RiwayatIsolationTest.php',
        'GET admin/riwayat/pendaftaran' => 'tests/Isolation/RiwayatIsolationTest.php',
        // R16 b1 end
        // R16 b2 (Analitik admin)
        // R18 Tanya Asisten
        'POST asisten/tanya' => 'tests/Isolation/AsistenIsolationTest.php',
        'POST asisten/pilihan' => 'tests/Isolation/AsistenIsolationTest.php',
        'POST en/asisten/tanya' => 'tests/Isolation/AsistenIsolationTest.php',
        'POST en/asisten/pilihan' => 'tests/Isolation/AsistenIsolationTest.php',
        'POST ar/asisten/tanya' => 'tests/Isolation/AsistenIsolationTest.php',
        'POST ar/asisten/pilihan' => 'tests/Isolation/AsistenIsolationTest.php',
        'GET admin/asisten' => 'tests/Isolation/AsistenStaffIsolationTest.php',
        'GET admin/asisten/pertanyaan' => 'tests/Isolation/AsistenStaffIsolationTest.php',
        'PUT admin/asisten/pengaturan' => 'tests/Isolation/AsistenStaffIsolationTest.php',
        'POST admin/asisten/gambar' => 'tests/Isolation/AsistenStaffIsolationTest.php',
        'DELETE admin/asisten/gambar' => 'tests/Isolation/AsistenStaffIsolationTest.php',
        'POST admin/asisten/pilihan' => 'tests/Isolation/AsistenStaffIsolationTest.php',
        'PUT admin/asisten/pilihan/urutan' => 'tests/Isolation/AsistenStaffIsolationTest.php',
        'DELETE admin/asisten/pilihan' => 'tests/Isolation/AsistenStaffIsolationTest.php',
        'PUT admin/asisten/pilihan/{choice}' => 'tests/Isolation/AsistenStaffIsolationTest.php',
        'DELETE admin/asisten/pilihan/{choice}' => 'tests/Isolation/AsistenStaffIsolationTest.php',
        'GET admin/pengunjung' => 'tests/Isolation/AnalitikStaffIsolationTest.php',
        'PUT admin/pengunjung/pengaturan' => 'tests/Isolation/AnalitikStaffIsolationTest.php',
        // R16 b2 end
        // end R16
        // R14 a2 (Pengaturan Tes)
        'GET pengaturan/tes' => 'tests/Isolation/TesPengaturanIsolationTest.php',
        'PUT pengaturan/tes' => 'tests/Isolation/TesPengaturanIsolationTest.php',
        // R14 a2 end
        // R14 a3 (Ruang Tes, Kalender Tes, Sesi Tes)
        'GET admin/tes/ruang' => 'tests/Isolation/TesJadwalIsolationTest.php',
        'POST admin/tes/ruang' => 'tests/Isolation/TesJadwalIsolationTest.php',
        'PUT admin/tes/ruang/{testRoom}' => 'tests/Isolation/TesJadwalIsolationTest.php',
        'PUT admin/tes/ruang/{testRoom}/status' => 'tests/Isolation/TesJadwalIsolationTest.php',
        'DELETE admin/tes/ruang/{testRoom}' => 'tests/Isolation/TesJadwalIsolationTest.php',
        'GET admin/tes/kalender' => 'tests/Isolation/TesJadwalIsolationTest.php',
        'POST admin/tes/kalender/libur' => 'tests/Isolation/TesJadwalIsolationTest.php',
        'DELETE admin/tes/kalender/libur/{testHoliday}' => 'tests/Isolation/TesJadwalIsolationTest.php',
        'GET admin/tes/sesi' => 'tests/Isolation/TesJadwalIsolationTest.php',
        'POST admin/tes/sesi' => 'tests/Isolation/TesJadwalIsolationTest.php',
        'PUT admin/tes/sesi/{testSession}' => 'tests/Isolation/TesJadwalIsolationTest.php',
        'PUT admin/tes/sesi/{testSession}/status' => 'tests/Isolation/TesJadwalIsolationTest.php',
        'DELETE admin/tes/sesi/{testSession}' => 'tests/Isolation/TesJadwalIsolationTest.php',
        // R14 a3 end
        // R14 a4 (bulk session generator and automatic scheduling)
        'GET admin/tes/sesi/buat-banyak' => 'tests/Isolation/TesPenjadwalanIsolationTest.php',
        'POST admin/tes/sesi/buat-banyak/pratinjau' => 'tests/Isolation/TesPenjadwalanIsolationTest.php',
        'POST admin/tes/sesi/buat-banyak' => 'tests/Isolation/TesPenjadwalanIsolationTest.php',
        'GET admin/tes/penjadwalan' => 'tests/Isolation/TesPenjadwalanIsolationTest.php',
        'POST admin/tes/penjadwalan' => 'tests/Isolation/TesPenjadwalanIsolationTest.php',
        // end R14 a4
        // R14 b1 (Peserta Tes)
        'GET admin/tes/peserta' => 'tests/Isolation/TesPesertaIsolationTest.php',
        // R14 b1 end
        // R14 b2 (log of test schedule changes)
        'GET admin/tes/riwayat-jadwal' => 'tests/Isolation/TesRiwayatIsolationTest.php',
        // R14 b2 end
        // R14 b3 (one applicant's test seat)
        'GET admin/pendaftar/{registration}/tes' => 'tests/Isolation/TesJadwalPendaftarIsolationTest.php',
        'POST admin/pendaftar/{registration}/tes/beri' => 'tests/Isolation/TesJadwalPendaftarIsolationTest.php',
        'POST admin/pendaftar/{registration}/tes/pindah' => 'tests/Isolation/TesJadwalPendaftarIsolationTest.php',
        'POST admin/pendaftar/{registration}/tes/keluarkan' => 'tests/Isolation/TesJadwalPendaftarIsolationTest.php',
        // R14 b3 end

        // R15a a2 (daftar hadir, kartu)
        'GET admin/tes/sesi/{testSession}/daftar-hadir' => 'tests/Isolation/TesDaftarHadirIsolationTest.php',
        'POST admin/tes/kartu/{token}/hadir' => 'tests/Isolation/TesDaftarHadirIsolationTest.php',
        // R15a a2 end
        // R15a a1 (Kehadiran Tes)
        'GET admin/tes/kehadiran' => 'tests/Isolation/TesKehadiranIsolationTest.php',
        'POST admin/tes/kehadiran/cari' => 'tests/Isolation/TesKehadiranIsolationTest.php',
        'GET admin/tes/kehadiran/sesi/{testSession}' => 'tests/Isolation/TesKehadiranIsolationTest.php',
        'POST admin/tes/kehadiran/sesi/{testSession}/pindai' => 'tests/Isolation/TesKehadiranIsolationTest.php',
        'GET admin/tes/kehadiran/sesi/{testSession}/foto/{registration}' => 'tests/Isolation/TesKehadiranIsolationTest.php',
        'POST admin/tes/kehadiran/sesi/{testSession}/catat' => 'tests/Isolation/TesKehadiranIsolationTest.php',
        'POST admin/tes/kehadiran/sesi/{testSession}/sisa' => 'tests/Isolation/TesKehadiranIsolationTest.php',
        'POST admin/tes/kehadiran/sesi/{testSession}/pindah' => 'tests/Isolation/TesKehadiranIsolationTest.php',

        // R15b Tes: scores (D-270…D-272).
        'GET pengumuman' => 'tests/Isolation/PengumumanPublikIsolationTest.php',
        'GET pengumuman/{slug}' => 'tests/Isolation/PengumumanPublikIsolationTest.php',
        'GET en/pengumuman' => 'tests/Isolation/PengumumanPublikIsolationTest.php',
        'GET en/pengumuman/{slug}' => 'tests/Isolation/PengumumanPublikIsolationTest.php',
        'GET ar/pengumuman' => 'tests/Isolation/PengumumanPublikIsolationTest.php',
        'GET ar/pengumuman/{slug}' => 'tests/Isolation/PengumumanPublikIsolationTest.php',
        'GET admin/hasil-seleksi' => 'tests/Isolation/HasilSeleksiIsolationTest.php',
        'POST admin/hasil-seleksi/tetapkan' => 'tests/Isolation/HasilSeleksiIsolationTest.php',
        'POST admin/hasil-seleksi/setujui' => 'tests/Isolation/HasilSeleksiIsolationTest.php',
        'POST admin/hasil-seleksi/buka' => 'tests/Isolation/HasilSeleksiIsolationTest.php',
        'POST admin/hasil-seleksi/lampirkan' => 'tests/Isolation/HasilSeleksiIsolationTest.php',
        'GET pengaturan/hasil-seleksi' => 'tests/Isolation/HasilSeleksiIsolationTest.php',
        'POST pengaturan/hasil-seleksi/tambah' => 'tests/Isolation/HasilSeleksiIsolationTest.php',
        'POST pengaturan/hasil-seleksi/urutkan' => 'tests/Isolation/HasilSeleksiIsolationTest.php',
        'POST pengaturan/hasil-seleksi/catatan' => 'tests/Isolation/HasilSeleksiIsolationTest.php',
        'PUT pengaturan/hasil-seleksi/{resultOutcome}' => 'tests/Isolation/HasilSeleksiIsolationTest.php',
        'POST pengaturan/hasil-seleksi/{resultOutcome}/aktif' => 'tests/Isolation/HasilSeleksiIsolationTest.php',
        'DELETE pengaturan/hasil-seleksi/{resultOutcome}' => 'tests/Isolation/HasilSeleksiIsolationTest.php',
        'GET pengaturan/nilai' => 'tests/Isolation/TesNilaiKomponenIsolationTest.php',
        'POST pengaturan/nilai/tambah' => 'tests/Isolation/TesNilaiKomponenIsolationTest.php',
        'POST pengaturan/nilai/urutkan' => 'tests/Isolation/TesNilaiKomponenIsolationTest.php',
        'PUT pengaturan/nilai/{testComponent}' => 'tests/Isolation/TesNilaiKomponenIsolationTest.php',
        'POST pengaturan/nilai/{testComponent}/aktif' => 'tests/Isolation/TesNilaiKomponenIsolationTest.php',
        'DELETE pengaturan/nilai/{testComponent}' => 'tests/Isolation/TesNilaiKomponenIsolationTest.php',
        'GET admin/tes/nilai' => 'tests/Isolation/TesNilaiIsiIsolationTest.php',
        'GET admin/tes/nilai/sesi/{testSession}' => 'tests/Isolation/TesNilaiIsiIsolationTest.php',
        'POST admin/tes/nilai/sesi/{testSession}/simpan' => 'tests/Isolation/TesNilaiIsiIsolationTest.php',
        'GET admin/tes/nilai/riwayat/{testResult}' => 'tests/Isolation/TesNilaiIsiIsolationTest.php',
        'GET admin/tes/nilai/persetujuan' => 'tests/Isolation/TesNilaiPersetujuanIsolationTest.php',
        'GET admin/tes/nilai/persetujuan/sesi/{testSession}' => 'tests/Isolation/TesNilaiPersetujuanIsolationTest.php',
        'POST admin/tes/nilai/persetujuan/sesi/{testSession}/setujui' => 'tests/Isolation/TesNilaiPersetujuanIsolationTest.php',
        'POST admin/tes/nilai/persetujuan/sesi/{testSession}/umumkan' => 'tests/Isolation/TesNilaiPersetujuanIsolationTest.php',
        'POST admin/tes/nilai/persetujuan/sesi/{testSession}/buka' => 'tests/Isolation/TesNilaiPersetujuanIsolationTest.php',
        'POST admin/tes/nilai/persetujuan/sesi/{testSession}/catatan' => 'tests/Isolation/TesNilaiPersetujuanIsolationTest.php',
        // R15a a1 end

        // R17 Pengumuman: staff pages of announcements.
        'GET admin/pengumuman' => 'tests/Isolation/PengumumanStafIsolationTest.php',
        'GET admin/pengumuman/tambah' => 'tests/Isolation/PengumumanStafIsolationTest.php',
        'POST admin/pengumuman/tambah' => 'tests/Isolation/PengumumanStafIsolationTest.php',
        'POST admin/pengumuman/pratinjau' => 'tests/Isolation/PengumumanStafIsolationTest.php',
        'GET admin/pengumuman/{announcement}' => 'tests/Isolation/PengumumanStafIsolationTest.php',
        'GET admin/pengumuman/{announcement}/ubah' => 'tests/Isolation/PengumumanStafIsolationTest.php',
        'POST admin/pengumuman/{announcement}/ubah' => 'tests/Isolation/PengumumanStafIsolationTest.php',
        'POST admin/pengumuman/{announcement}/hapus' => 'tests/Isolation/PengumumanStafIsolationTest.php',
        'POST admin/pengumuman/{announcement}/setujui' => 'tests/Isolation/PengumumanStafIsolationTest.php',
        'POST admin/pengumuman/{announcement}/terbitkan' => 'tests/Isolation/PengumumanStafIsolationTest.php',
        'POST admin/pengumuman/{announcement}/kembalikan' => 'tests/Isolation/PengumumanStafIsolationTest.php',
    ];
}
