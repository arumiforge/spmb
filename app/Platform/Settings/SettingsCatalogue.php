<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use App\Platform\Settings\Contracts\SettingDefinition;
use App\Platform\Settings\Contracts\SettingScope;
use App\Platform\Settings\Contracts\SettingType;
use App\Platform\Settings\Exceptions\UnknownSetting;

/**
 * The settings catalogue as code (rewrite plan §5.1 platform, §5.3 school; D-183). Defaults are the neutral "Umum"
 * preset values: no school content. Plan limits (§5.2, `plan.*`) live in App\Platform\Plans, not here.
 *
 * Rows of §5 that are really tables or Pennant features are not settings; they are listed in EXCLUDED with the
 * reason, so the catalogue plus the exclusions cover §5 exactly (tests/Unit/Platform/Settings/SettingsCatalogueTest).
 *
 * Built once per process and immutable, so it is safe as a singleton under Octane.
 */
final readonly class SettingsCatalogue
{
    /** Super Admin settings of §5.3 ("Super Admin" in the permission column). */
    public const string SUPER_ADMIN = 'sistem.pengaturan';

    /**
     * Keys of §5 that are not stored as settings, with the reason.
     *
     * @var array<string, string>
     */
    public const array EXCLUDED = [
        'school.modules' => 'Pennant feature per module (App\Platform\Modules), limited by plan.modules',
        'school.academic_years' => 'table academic_years (R8)',
        'school.classes' => 'table classes (R8)',
        'school.class_statements' => 'table of class statements, part of the classes tables (R8)',
        'school.waves' => 'table waves (R8)',
        'registration.form' => 'table form_definitions, versioned form builder JSON (R8)',
        'registration.flow' => 'table flows (R8)',
        'registration.duplicate_scope' => 'fixed rule in code (D-045): duplicates are checked per academic year',
        'documents.types' => 'table document_types (R8)',
        'scores.components' => 'table score components per academic year (R8)',
        'results.outcomes' => 'table result_outcomes (R17)',
        'interview.lists' => 'lookup tables of occupations, education levels and income bands (R9)',
        'payments.fees' => 'table fees (R9)',
        'payments.discounts' => 'table discounts (R9)',
        'equipment.items' => 'table equipment items (R10)',
        'equipment.packages' => 'table equipment packages (R10)',
        'messages.templates' => 'table message templates (R7)',
        'site.qna.items' => 'table site_qna_items: questions and answers on the website (R10, D-235)',
        'site.ticker.items' => 'table site_news_items: messages of the news ticker (R10, D-235)',
    ];

    /**
     * Settings that only the server's environment sets; screens show them read-only even when the variable is unset.
     *
     * @var list<string>
     */
    public const array ENV_ONLY = [
        'platform.cloudflare.token',
        'platform.backup.stanza',
        'platform.backup.bucket',
    ];

    /** Time zones a school can choose (WIB, WITA, WIT; D-169). */
    public const array TIMEZONES = ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'];

    /** Public languages (D-109). */
    public const array LANGUAGES = ['id', 'en', 'ar'];

    /** PDF engines (D-170). */
    public const array PDF_ENGINES = ['gotenberg', 'mpdf', 'browser'];

    /** Engines that render on the server, in the default fallback order (`pdf.fallback`, D-194). */
    public const array PDF_SERVER_ENGINES = ['gotenberg', 'mpdf'];

    /** A link on the website: a full web address or a page of the site itself (`/jadwal`), never `//host` (D-264). */
    public const string SITE_LINK_PATTERN = '#^(https?://[^\s/$.?\#][^\s]*|/(?!/)[^\s\\\\]*)$#i';

    /** How often the website popup shows to one visitor (`site.popup.frequency`, D-264): once per version, once a day, every visit. */
    public const array POPUP_FREQUENCIES = ['once', 'daily', 'always'];

    /** Pages the website menu can show (`site.menu`, D-264); the home page is always there. Keys of Situs' Navigation. */
    public const array SITE_MENU_PAGES = ['persyaratan', 'jadwal', 'tanya-jawab', 'panduan', 'pengumuman'];

    /** Documents with their own engine setting (`pdf.engine.<document>`). */
    public const array PDF_DOCUMENTS = ['card', 'attendance', 'proof', 'receipt', 'invoice', 'report'];

    /** Neutral brand colour of the "Umum" preset. */
    public const string DEFAULT_BRAND_COLOR = '#2563eb';

    /**
     * @var array<string, SettingDefinition>
     */
    private array $definitions;

    public function __construct()
    {
        $definitions = [];

        foreach ([...$this->platform(), ...$this->school()] as $definition) {
            $definitions[$definition->key] = $definition;
        }

        $this->definitions = $definitions;
    }

    /**
     * @return array<string, SettingDefinition>
     */
    public function all(): array
    {
        return $this->definitions;
    }

    /**
     * @return array<string, SettingDefinition>
     */
    public function forScope(SettingScope $scope): array
    {
        return array_filter($this->definitions, static fn (SettingDefinition $d): bool => $d->scope === $scope);
    }

    public function has(string $key): bool
    {
        return isset($this->definitions[$key]);
    }

    /**
     * @throws UnknownSetting
     */
    public function get(string $key, ?SettingScope $scope = null): SettingDefinition
    {
        $definition = $this->definitions[$key] ?? throw UnknownSetting::key($key);

        if ($scope instanceof SettingScope && $definition->scope !== $scope) {
            throw UnknownSetting::inScope($key, $scope);
        }

        return $definition;
    }

    public function isEnvOnly(string $key): bool
    {
        return in_array($key, self::ENV_ONLY, true);
    }

    /**
     * @return list<SettingDefinition>
     */
    private function platform(): array
    {
        return [
            $this->platformSetting('platform.identity.name', SettingType::String, label: 'Nama usaha'),
            $this->platformSetting('platform.identity.address', SettingType::Text, label: 'Alamat usaha'),
            $this->platformSetting('platform.identity.email', SettingType::Email, label: 'Email usaha'),
            $this->platformSetting('platform.identity.phone', SettingType::Phone, label: 'Telepon usaha'),
            $this->platformSetting('platform.identity.bank_accounts', SettingType::Json, [], label: 'Rekening bank'),
            $this->platformSetting('platform.identity.logo', SettingType::String, label: 'Logo usaha'),
            $this->platformSetting('platform.identity.invoice_footer', SettingType::Text, label: 'Catatan kaki tagihan'),

            $this->platformSetting('platform.subscription.trial_days', SettingType::Integer, 30, rules: ['min:0', 'max:365'], label: 'Lama masa coba (hari)'),
            $this->platformSetting('platform.subscription.grace_days', SettingType::Integer, 14, rules: ['min:0', 'max:365'], label: 'Masa tenggang (hari)'),
            $this->platformSetting('platform.subscription.read_only_days', SettingType::Integer, 30, rules: ['min:0', 'max:365'], label: 'Masa hanya-baca (hari)'),
            $this->platformSetting('platform.subscription.archive_after_days', SettingType::Integer, 180, rules: ['min:1', 'max:3650'], label: 'Diarsipkan setelah (hari)'),
            $this->platformSetting('platform.subscription.reminder_days', SettingType::IntegerList, [30, 14, 7, 3, 1], label: 'Pengingat sebelum berakhir (hari)'),
            $this->platformSetting('platform.subscription.hold_during_open_wave', SettingType::Boolean, true, label: 'Tunda penghentian saat gelombang dibuka'),
            // R9 billing (D-233)
            $this->platformSetting('platform.subscription.invoice_due_days', SettingType::Integer, 14, rules: ['min:1', 'max:90'], label: 'Batas bayar tagihan (hari)'),
            $this->platformSetting('platform.subscription.proof_max_kb', SettingType::Integer, 5120, rules: ['min:100', 'max:20480'], label: 'Ukuran bukti bayar paling besar (KB)'),
            // R9 billing end

            $this->platformSetting('platform.support.max_grant_days', SettingType::Integer, 7, rules: ['min:1', 'max:90'], label: 'Batas lama akses bantuan (hari)'),
            $this->platformSetting('platform.support.handover_seconds', SettingType::Integer, 60, rules: ['min:10', 'max:600'], label: 'Masa berlaku tautan masuk bantuan (detik)'),

            $this->platformSetting('platform.ai.enabled', SettingType::Boolean, false, env: 'AI_ENABLED', label: 'AI dinyalakan'),

            $this->platformSetting('platform.mail.mailer', SettingType::String, 'smtp', env: 'MAIL_MAILER', label: 'Layanan pengirim email'),
            $this->platformSetting('platform.mail.scheme', SettingType::Choice, null, env: 'MAIL_SCHEME', choices: ['smtp', 'smtps'], label: 'Jenis koneksi email'),
            $this->platformSetting('platform.mail.host', SettingType::String, env: 'MAIL_HOST', label: 'Server email'),
            $this->platformSetting('platform.mail.port', SettingType::Integer, 587, env: 'MAIL_PORT', rules: ['min:1', 'max:65535'], label: 'Port server email'),
            $this->platformSetting('platform.mail.username', SettingType::String, env: 'MAIL_USERNAME', label: 'Nama pengguna email'),
            $this->platformSetting('platform.mail.password', SettingType::Secret, env: 'MAIL_PASSWORD', label: 'Kata sandi email'),
            $this->platformSetting('platform.mail.from_address', SettingType::Email, env: 'MAIL_FROM_ADDRESS', label: 'Alamat pengirim email'),
            $this->platformSetting('platform.mail.from_name', SettingType::String, env: 'MAIL_FROM_NAME', label: 'Nama pengirim email'),

            $this->platformSetting('platform.whatsapp.driver', SettingType::Choice, 'none', choices: ['none', 'fake', 'fonnte'], label: 'Layanan WhatsApp'),
            $this->platformSetting('platform.whatsapp.fonnte_token', SettingType::Secret, label: 'Token Fonnte'),
            $this->platformSetting('platform.whatsapp.device', SettingType::Phone, label: 'Nomor WhatsApp pengirim'),

            $this->platformSetting('platform.cloudflare.token', SettingType::Secret, env: 'CLOUDFLARE_API_TOKEN', label: 'Token API Cloudflare'),
            $this->platformSetting('platform.cloudflare.account_id', SettingType::String, env: 'CLOUDFLARE_ACCOUNT_ID', label: 'ID akun Cloudflare'),
            $this->platformSetting('platform.cloudflare.tunnel_id', SettingType::String, env: 'CLOUDFLARE_TUNNEL_ID', label: 'ID tunnel Cloudflare'),

            $this->platformSetting('platform.storage.driver', SettingType::Choice, 'local', env: 'STORAGE_DRIVER', choices: ['local', 's3'], label: 'Tempat penyimpanan berkas'),
            $this->platformSetting('platform.storage.endpoint', SettingType::Url, env: 'STORAGE_ENDPOINT', label: 'Alamat penyimpanan berkas'),
            $this->platformSetting('platform.storage.region', SettingType::String, env: 'STORAGE_REGION', label: 'Wilayah penyimpanan berkas'),
            $this->platformSetting('platform.storage.bucket', SettingType::String, env: 'STORAGE_BUCKET', label: 'Bucket penyimpanan berkas'),
            $this->platformSetting('platform.storage.access_key_id', SettingType::Secret, env: 'STORAGE_ACCESS_KEY_ID', label: 'Access key penyimpanan'),
            $this->platformSetting('platform.storage.secret_access_key', SettingType::Secret, env: 'STORAGE_SECRET_ACCESS_KEY', label: 'Secret key penyimpanan'),

            $this->platformSetting('platform.turnstile.site_key', SettingType::String, env: 'TURNSTILE_SITE_KEY', label: 'Site key Turnstile'),
            $this->platformSetting('platform.turnstile.secret_key', SettingType::Secret, env: 'TURNSTILE_SECRET_KEY', label: 'Secret key Turnstile'),

            $this->platformSetting('platform.pdf.gotenberg_url', SettingType::Url, env: 'PDF_GOTENBERG_URL', label: 'Alamat Gotenberg'),

            $this->platformSetting('platform.backup.stanza', SettingType::String, env: 'BACKUP_PGBACKREST_STANZA', label: 'Stanza pgBackRest'),
            $this->platformSetting('platform.backup.bucket', SettingType::String, env: 'BACKUP_R2_BUCKET', label: 'Bucket cadangan R2'),

            $this->platformSetting('platform.locale.default_timezone', SettingType::Choice, 'Asia/Jakarta', choices: self::TIMEZONES, label: 'Zona waktu sekolah baru'),
        ];
    }

    /**
     * @return list<SettingDefinition>
     */
    private function school(): array
    {
        $identity = 'pengaturan.sekolah';
        $registration = 'pengaturan.pendaftaran';

        $definitions = [
            $this->schoolSetting('school.identity.name', SettingType::String, $identity, label: 'Nama sekolah'),
            $this->schoolSetting('school.identity.short_name', SettingType::String, $identity, rules: ['max:40'], label: 'Nama singkat sekolah'),
            $this->schoolSetting('school.identity.npsn', SettingType::String, $identity, rules: ['regex:/^[0-9A-Z]{8}$/'], label: 'NPSN'),
            $this->schoolSetting('school.identity.address', SettingType::Text, $identity, label: 'Alamat sekolah'),
            $this->schoolSetting('school.identity.region_code', SettingType::String, $identity, rules: ['regex:/^[0-9.]{2,13}$/'], label: 'Kode wilayah'),
            $this->schoolSetting('school.identity.phone', SettingType::Phone, $identity, label: 'Telepon sekolah'),
            $this->schoolSetting('school.identity.whatsapp', SettingType::Phone, $identity, label: 'WhatsApp sekolah'),
            $this->schoolSetting('school.identity.email', SettingType::Email, $identity, label: 'Email sekolah'),
            $this->schoolSetting('school.identity.map_embed', SettingType::Url, $identity, label: 'Tautan peta'),
            $this->schoolSetting('school.identity.social_links', SettingType::Json, $identity, [], label: 'Media sosial'),
            $this->schoolSetting('school.identity.motto', SettingType::Translated, $identity, label: 'Motto sekolah'),
            $this->schoolSetting('school.identity.parent_organization_name', SettingType::String, $identity, label: 'Nama lembaga induk'),
            $this->schoolSetting('school.identity.parent_organization_logo', SettingType::String, $identity, label: 'Logo lembaga induk'),

            // R8: identity texts a client's branding file carries (D-225)
            $this->schoolSetting('school.identity.tagline', SettingType::Translated, $identity, label: 'Keterangan singkat di bawah nama sekolah'),
            $this->schoolSetting('school.identity.website', SettingType::Url, $identity, label: 'Alamat website sekolah'),

            $this->schoolSetting('school.branding.brand_color', SettingType::Color, $identity, self::DEFAULT_BRAND_COLOR, label: 'Warna utama'),
            $this->schoolSetting('school.branding.logo_square', SettingType::String, $identity, label: 'Logo persegi'),
            $this->schoolSetting('school.branding.logo_landscape', SettingType::String, $identity, label: 'Logo melebar'),
            $this->schoolSetting('school.branding.logo_dark', SettingType::String, $identity, label: 'Logo untuk latar gelap'),
            $this->schoolSetting('school.branding.app_icon', SettingType::String, $identity, label: 'Ikon aplikasi'),
            $this->schoolSetting('school.branding.share_image', SettingType::String, $identity, label: 'Gambar saat dibagikan'),
            $this->schoolSetting('school.branding.favicon', SettingType::String, $identity, label: 'Ikon tab peramban'),
            $this->schoolSetting('school.branding.hero_photos', SettingType::List, $identity, [], rules: ['max:6'], label: 'Foto sampul'),
            $this->schoolSetting('school.branding.art_accent', SettingType::String, $identity, label: 'Hiasan gambar'),

            $this->schoolSetting('school.timezone', SettingType::Choice, $identity, 'Asia/Jakarta', choices: self::TIMEZONES, label: 'Zona waktu'),
            $this->schoolSetting('school.languages', SettingType::List, $identity, ['id'], choices: self::LANGUAGES, rules: ['min:1'], label: 'Bahasa website'),

            $this->schoolSetting('registration.online_open', SettingType::Boolean, $registration, true, label: 'Pendaftaran online dibuka'),
            $this->schoolSetting('registration.number.strategy', SettingType::Choice, $registration, 'pattern', choices: ['pattern'], label: 'Cara membuat nomor pendaftaran'),
            $this->schoolSetting('registration.number.format', SettingType::String, $registration, 'PMB-{YEAR}-{0000}', rules: ['max:60'], label: 'Format nomor pendaftaran'),
            $this->schoolSetting('registration.number.scope', SettingType::Choice, $registration, 'academic_year', choices: ['academic_year', 'all'], label: 'Nomor pendaftaran dihitung ulang'),
            $this->schoolSetting('registration.method_question', SettingType::Boolean, $registration, true, label: 'Tanyakan cara mendaftar'),
            $this->schoolSetting('registration.applicant_session_minutes', SettingType::Integer, $registration, 30, rules: ['min:5', 'max:240'], label: 'Lama sesi pendaftar (menit)'),
            // R11 Pendaftaran: form drafts are kept this long, then deleted with their files (D-241)
            $this->schoolSetting('registration.draft_retention_hours', SettingType::Integer, $registration, 24, rules: ['min:1', 'max:168'], label: 'Lama draf formulir disimpan (jam)'),
            // end R11
            // R13 staff registrations: rows per page of Data Pendaftar and the Berkas queue; a note printed on paper receipts (D-250, D-253)
            $this->schoolSetting('staff.list_page_size', SettingType::Integer, $registration, 25, rules: ['min:10', 'max:100'], label: 'Jumlah baris per halaman di daftar pendaftar'),
            $this->schoolSetting('staff.receipt_note', SettingType::Text, $registration, label: 'Catatan di tanda terima berkas'),
            // end R13
            $this->schoolSetting('registration.turnstile', SettingType::Boolean, self::SUPER_ADMIN, true, label: 'Pengecekan robot di formulir'),

            $this->schoolSetting('documents.image_max_edge', SettingType::Integer, self::SUPER_ADMIN, 1600, rules: ['min:400', 'max:6000'], label: 'Sisi terpanjang foto (piksel)'),
            $this->schoolSetting('documents.image_quality', SettingType::Integer, self::SUPER_ADMIN, 80, rules: ['min:30', 'max:100'], label: 'Kualitas foto'),
            $this->schoolSetting('documents.image_upload_limit_kb', SettingType::Integer, self::SUPER_ADMIN, 10240, rules: ['min:100', 'max:51200'], label: 'Batas ukuran unggahan foto (KB)'),

            $this->schoolSetting('card.available_when', SettingType::Choice, $registration, 'immediately', choices: ['immediately', 'after_check'], label: 'Kartu pendaftaran tersedia'),
            // R12 Kartu and Cek Status (D-245…D-249)
            $this->schoolSetting('card.note', SettingType::String, $registration, rules: ['max:300'], label: 'Catatan di kartu'),
            $this->schoolSetting('status_page.corrections_enabled', SettingType::Boolean, $registration, true, label: 'Pendaftar boleh memperbaiki data'),
            $this->schoolSetting('status_page.uploads_enabled', SettingType::Boolean, $registration, true, label: 'Pendaftar boleh mengunggah berkas di Cek Status'),
            // end R12

            $this->schoolSetting('tes.eligible_statuses', SettingType::List, 'tes.atur', ['registered', 'verified'], choices: ['registered', 'verified'], rules: ['min:1'], label: 'Status pendaftar yang ikut tes'),
            $this->schoolSetting('tes.require_complete_documents', SettingType::Boolean, 'tes.atur', false, label: 'Tes hanya untuk berkas lengkap'),
            $this->schoolSetting('tes.schedule_visible', SettingType::Boolean, 'tes.atur', true, label: 'Jadwal tes terlihat oleh pendaftar'),
            $this->schoolSetting('tes.instructions', SettingType::Translated, 'tes.atur', label: 'Petunjuk tes'),

            $this->schoolSetting('scores.formula.strategy', SettingType::Choice, 'nilai.atur', 'weighted_average', choices: ['weighted_average'], label: 'Cara menghitung nilai akhir'),
            $this->schoolSetting('selection.strategy', SettingType::Choice, 'pengumuman.setujui', 'manual', choices: ['manual'], label: 'Cara menentukan hasil seleksi'),
            $this->schoolSetting('results.note', SettingType::Translated, 'pengumuman.setujui', ['id' => 'Simpan halaman ini. Langkah berikutnya bagi yang diterima akan diumumkan oleh panitia.', 'en' => 'Please keep this page. The committee will announce the next steps for accepted applicants.', 'ar' => 'احتفظ بهذه الصفحة. ستعلن اللجنة الخطوات التالية للمقبولين.'], label: 'Pesan di bawah hasil seleksi'),
            $this->schoolSetting('reregistration.allow_done_with_open_installments', SettingType::Boolean, 'daftar-ulang.setujui', false, label: 'Daftar ulang selesai meski cicilan belum lunas'),
            $this->schoolSetting('payments.fee.strategy', SettingType::Choice, 'pembayaran.atur', 'per_class', choices: ['per_class'], label: 'Cara menentukan biaya'),

            $this->schoolSetting('messages.driver', SettingType::Choice, self::SUPER_ADMIN, 'none', choices: ['none', 'fake', 'fonnte'], label: 'Layanan pengiriman WhatsApp'),
            $this->schoolSetting('messages.fonnte_token', SettingType::Secret, self::SUPER_ADMIN, label: 'Token Fonnte'),
            $this->schoolSetting('messages.device', SettingType::Phone, self::SUPER_ADMIN, label: 'Nomor WhatsApp pengirim'),
            $this->schoolSetting('messages.webhook_secret', SettingType::Secret, self::SUPER_ADMIN, label: 'Kode rahasia webhook'),
            $this->schoolSetting('messages.batch_size', SettingType::Integer, self::SUPER_ADMIN, 20, rules: ['min:1', 'max:200'], label: 'Jumlah pesan per kelompok'),
            $this->schoolSetting('messages.pause_seconds', SettingType::Integer, self::SUPER_ADMIN, 3, rules: ['min:0', 'max:600'], label: 'Jeda antarpesan (detik)'),
            $this->schoolSetting('messages.max_attempts', SettingType::Integer, self::SUPER_ADMIN, 5, rules: ['min:1', 'max:20'], label: 'Batas percobaan kirim'),

            $this->schoolSetting('mail.sender_name', SettingType::String, $identity, label: 'Nama pengirim email'),
            $this->schoolSetting('mail.reply_to', SettingType::Email, $identity, label: 'Alamat balasan email'),
        ];

        $documentLabels = [
            'card' => 'kartu pendaftaran',
            'attendance' => 'daftar hadir',
            'proof' => 'bukti pendaftaran',
            'receipt' => 'kuitansi',
            'invoice' => 'tagihan',
            'report' => 'laporan',
        ];

        foreach (self::PDF_DOCUMENTS as $document) {
            $definitions[] = $this->schoolSetting('pdf.engine.'.$document, SettingType::Choice, self::SUPER_ADMIN, 'gotenberg', choices: self::PDF_ENGINES, label: 'Mesin PDF '.$documentLabels[$document]);
        }

        $definitions[] = $this->schoolSetting('pdf.fallback', SettingType::List, self::SUPER_ADMIN, self::PDF_SERVER_ENGINES, choices: self::PDF_SERVER_ENGINES, label: 'Mesin PDF cadangan');

        return [
            ...$definitions,
            ...$this->site(),

            $this->schoolSetting('asisten.widget_enabled', SettingType::Boolean, 'asisten.atur', false, label: 'Tanya Asisten tampil di website'),
            $this->schoolSetting('asisten.greeting', SettingType::Translated, 'asisten.atur', label: 'Sapaan Tanya Asisten'),
            $this->schoolSetting('asisten.quick_choices', SettingType::Json, 'asisten.atur', [], label: 'Pilihan cepat Tanya Asisten'),
            $this->schoolSetting('asisten.picture', SettingType::String, 'asisten.atur', label: 'Gambar Tanya Asisten'),
            $this->schoolSetting('asisten.ai_enabled', SettingType::Boolean, 'asisten.ai', false, label: 'Jawaban AI Tanya Asisten'),
            $this->schoolSetting('asisten.visitor_daily_limit', SettingType::Integer, 'asisten.atur', 10, rules: ['min:1', 'max:100'], label: 'Jawaban AI untuk satu pengunjung per hari'),
            $this->schoolSetting('asisten.retention_days', SettingType::Integer, 'asisten.atur', 180, rules: ['min:7', 'max:730'], label: 'Lama menyimpan pertanyaan pengunjung (hari)'),

            $this->schoolSetting('analytics.footer_counter', SettingType::Boolean, 'situs.kelola', true, label: 'Penghitung pengunjung di kaki halaman'),

            $this->schoolSetting('security.two_factor_required_roles', SettingType::List, 'sistem.keamanan', ['super-admin'], label: 'Peran yang wajib verifikasi dua langkah'),
            $this->schoolSetting('support.access.enabled', SettingType::Boolean, 'sistem.keamanan', false, label: 'Akses bantuan tim Arumi Studios'),
            $this->schoolSetting('support.access.until', SettingType::DateTime, 'sistem.keamanan', label: 'Akses bantuan berlaku sampai'),
        ];
    }

    /**
     * Website settings (`site.*`, D-103…D-105, D-072, D-235). Questions and answers and the ticker messages are tables
     * (EXCLUDED).
     *
     * @return list<SettingDefinition>
     */
    private function site(): array
    {
        $site = 'situs.kelola';

        return [
            $this->schoolSetting('site.ticker.enabled', SettingType::Boolean, $site, false, label: 'Teks berjalan tampil'),
            $this->schoolSetting('site.popup.enabled', SettingType::Boolean, $site, false, label: 'Jendela pengumuman tampil'),
            $this->schoolSetting('site.popup.title', SettingType::Translated, $site, label: 'Judul jendela pengumuman'),
            $this->schoolSetting('site.popup.body', SettingType::Translated, $site, label: 'Isi jendela pengumuman'),
            $this->schoolSetting('site.popup.image', SettingType::String, $site, label: 'Gambar jendela pengumuman'),
            $this->schoolSetting('site.popup.link_url', SettingType::String, $site, rules: ['max:2048', 'regex:'.self::SITE_LINK_PATTERN], label: 'Tautan jendela pengumuman'),
            $this->schoolSetting('site.footer_links', SettingType::Json, $site, [], label: 'Tautan di kaki halaman'),
            $this->schoolSetting('site.qna.enabled', SettingType::Boolean, $site, false, label: 'Tanya jawab tampil'),
            $this->schoolSetting('site.home_sections', SettingType::Json, $site, [], label: 'Bagian halaman depan'),
            $this->schoolSetting('site.seo.title', SettingType::Translated, $site, label: 'Judul untuk mesin pencari'),
            $this->schoolSetting('site.seo.description', SettingType::Translated, $site, label: 'Deskripsi untuk mesin pencari'),
            // R16 admin pages (D-264).
            $this->schoolSetting('site.ticker.interval_seconds', SettingType::Integer, $site, 5, rules: ['min:3', 'max:30'], label: 'Jeda antarberita singkat (detik)'),
            $this->schoolSetting('site.popup.frequency', SettingType::Choice, $site, 'once', choices: self::POPUP_FREQUENCIES, label: 'Seberapa sering jendela pengumuman tampil'),
            $this->schoolSetting('site.popup.button_label', SettingType::Translated, $site, label: 'Tulisan tombol jendela pengumuman'),
            $this->schoolSetting('site.popup.starts_at', SettingType::DateTime, $site, label: 'Jendela pengumuman tampil mulai'),
            $this->schoolSetting('site.popup.ends_at', SettingType::DateTime, $site, label: 'Jendela pengumuman tampil sampai'),
            $this->schoolSetting('site.footer_text', SettingType::Translated, $site, label: 'Teks di kaki halaman'),
            $this->schoolSetting('site.requirements.intro', SettingType::Translated, $site, label: 'Pengantar halaman persyaratan'),
            $this->schoolSetting('site.schedule.intro', SettingType::Translated, $site, label: 'Pengantar halaman jadwal'),
            $this->schoolSetting('site.menu', SettingType::List, $site, self::SITE_MENU_PAGES, choices: self::SITE_MENU_PAGES, label: 'Halaman di menu situs'),
        ];
    }

    /**
     * @param  list<string>  $choices
     * @param  list<string>|null  $rules
     */
    private function platformSetting(
        string $key,
        SettingType $type,
        mixed $default = null,
        ?string $env = null,
        bool $secret = false,
        array $choices = [],
        ?array $rules = null,
        ?string $label = null,
    ): SettingDefinition {
        return new SettingDefinition(
            key: $key,
            type: $type,
            scope: SettingScope::Platform,
            default: $default,
            env: $env,
            secret: $secret,
            choices: $choices,
            rules: $rules,
            label: $label,
        );
    }

    /**
     * @param  list<string>  $choices
     * @param  list<string>|null  $rules
     */
    private function schoolSetting(
        string $key,
        SettingType $type,
        string $permission,
        mixed $default = null,
        bool $secret = false,
        array $choices = [],
        ?array $rules = null,
        ?string $label = null,
    ): SettingDefinition {
        return new SettingDefinition(
            key: $key,
            type: $type,
            scope: SettingScope::School,
            default: $default,
            permission: $permission,
            secret: $secret,
            choices: $choices,
            rules: $rules,
            label: $label,
        );
    }
}
