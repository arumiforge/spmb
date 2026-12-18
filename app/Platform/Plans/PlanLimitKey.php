<?php

declare(strict_types=1);

namespace App\Platform\Plans;

use App\Support\Enums\HasValues;
use InvalidArgumentException;

/**
 * The limits a plan sets (rewrite plan §5.2), with the defaults of the "Dasar" plan. A school without a plan, or a
 * plan without a row for a key, uses the default. `null` means "no limit" (for `plan.modules`: every module).
 * Stored in central `plan_limits.key` (text + CHECK); adding a key is a migration that replaces the CHECK.
 */
enum PlanLimitKey: string
{
    use HasValues;

    case Modules = 'plan.modules';
    case ApplicantsPerYear = 'plan.applicants_per_year';
    case StaffAccounts = 'plan.staff_accounts';
    case WhatsappPerMonth = 'plan.whatsapp_per_month';
    case StorageMb = 'plan.storage_mb';
    case PdfEngines = 'plan.pdf_engines';
    case AiAnswersPerDay = 'plan.ai_answers_per_day';
    case Domains = 'plan.domains';
    case Languages = 'plan.languages';
    case SupportAccess = 'plan.support_access';

    /**
     * Accepts `plan.storage_mb`, `storage_mb` or the case itself.
     */
    public static function parse(self|string $key): self
    {
        if ($key instanceof self) {
            return $key;
        }

        return self::tryFrom($key)
            ?? self::tryFrom('plan.'.$key)
            ?? throw new InvalidArgumentException("Unknown plan limit [{$key}].");
    }

    /**
     * Value of the default ("Dasar") plan.
     */
    public function default(): mixed
    {
        return match ($this) {
            self::Modules, self::ApplicantsPerYear, self::StaffAccounts => null,
            self::WhatsappPerMonth => 2000,
            self::StorageMb => 10240,
            self::PdfEngines => ['gotenberg', 'mpdf', 'browser'],
            self::AiAnswersPerDay => 300,
            self::Domains => 1,
            self::Languages => ['id', 'en', 'ar'],
            self::SupportAccess => true,
        };
    }

    public function kind(): PlanLimitKind
    {
        return match ($this) {
            self::Modules, self::PdfEngines, self::Languages => PlanLimitKind::List,
            self::SupportAccess => PlanLimitKind::Flag,
            default => PlanLimitKind::Count,
        };
    }

    /**
     * Friendly Indonesian sentence shown when the plan does not allow more (staff read it; no jargon).
     */
    public function refusal(): string
    {
        return match ($this) {
            self::Modules => 'Fitur ini belum termasuk dalam paket sekolah Anda.',
            self::ApplicantsPerYear => 'Jumlah pendaftar tahun ini sudah mencapai batas paket sekolah Anda.',
            self::StaffAccounts => 'Jumlah akun petugas sudah mencapai batas paket sekolah Anda.',
            self::WhatsappPerMonth => 'Kuota pesan WhatsApp bulan ini sudah habis. Pengiriman dilanjutkan bulan depan.',
            self::StorageMb => 'Ruang penyimpanan berkas sekolah sudah penuh.',
            self::PdfEngines => 'Cara membuat PDF ini belum termasuk dalam paket sekolah Anda.',
            self::AiAnswersPerDay => 'Jawaban asisten hari ini sudah mencapai batas. Silakan coba lagi besok.',
            self::Domains => 'Jumlah alamat situs sudah mencapai batas paket sekolah Anda.',
            self::Languages => 'Bahasa ini belum termasuk dalam paket sekolah Anda.',
            self::SupportAccess => 'Akses bantuan tim Arumi Studios belum termasuk dalam paket sekolah Anda.',
        };
    }
}
