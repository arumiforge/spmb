<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Data;

use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One registration wave (Pengaturan pages, D-121). Times are school-local `Y-m-d\TH:i` (for datetime inputs, sent
 * back as they are to SaveRegistrationWave); `status` is derived at the time of the request.
 */
#[TypeScript]
final class RegistrationWaveData extends Data
{
    public function __construct(
        public int $id,
        public int $academicYearId,
        public int $number,
        public string $name,
        public ?string $nameEn,
        public ?string $nameAr,
        public string $opensAt,
        public string $closesAt,
        public ?int $quota,
        #[LiteralTypeScriptType("'none' | 'close' | 'online_limit'")]
        public string $quotaMode,
        public string $quotaModeLabel,
        public ?int $onlineQuota,
        public ?string $announcementAt,
        public ?string $reregistrationStartsAt,
        public ?string $reregistrationEndsAt,
        public bool $testSchedulePending,
        public ?string $description,
        public ?string $descriptionEn,
        public ?string $descriptionAr,
        public bool $isActive,
        #[LiteralTypeScriptType("'not_open' | 'open' | 'closed' | 'finished'")]
        public string $status,
        public string $statusLabel,
    ) {}

    public static function fromModel(RegistrationWave $wave, ?SchoolTime $time = null, ?CarbonInterface $now = null): self
    {
        $time ??= resolve(SchoolTime::class);
        $status = $wave->status($now);

        return new self(
            id: $wave->id,
            academicYearId: $wave->academic_year_id,
            number: $wave->number,
            name: $wave->name,
            nameEn: $wave->name_en,
            nameAr: $wave->name_ar,
            opensAt: (string) $time->local($wave->opens_at),
            closesAt: (string) $time->local($wave->closes_at),
            quota: $wave->quota,
            quotaMode: $wave->quota_mode->value,
            quotaModeLabel: $wave->quota_mode->label(),
            onlineQuota: $wave->online_quota,
            announcementAt: $time->local($wave->announcement_at),
            reregistrationStartsAt: $time->local($wave->reregistration_starts_at),
            reregistrationEndsAt: $time->local($wave->reregistration_ends_at),
            testSchedulePending: $wave->test_schedule_pending,
            description: $wave->description,
            descriptionEn: $wave->description_en,
            descriptionAr: $wave->description_ar,
            isActive: $wave->is_active,
            status: $status->value,
            statusLabel: $status->label(),
        );
    }
}
