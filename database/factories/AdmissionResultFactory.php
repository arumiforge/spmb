<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Models\ResultOutcome;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Selection results (tests). Needs of(); default: a draft "cadangan" without a class.
 *
 * @extends Factory<AdmissionResult>
 */
class AdmissionResultFactory extends Factory
{
    #[Override]
    protected $model = AdmissionResult::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'outcome_id' => static fn (): int => ResultOutcome::query()->where('code', 'cadangan')->sole()->id,
            'status' => PublicationStatus::Draft,
        ];
    }

    public function of(Registration $registration): static
    {
        return $this->state(['registration_id' => $registration->id]);
    }

    /** Placed in the class the applicant chose. */
    public function accepted(Registration $registration): static
    {
        return $this->state(fn (): array => [
            'registration_id' => $registration->id,
            'outcome_id' => ResultOutcome::query()->where('code', 'diterima')->sole()->id,
            'class_type_id' => $registration->class_type_id,
        ]);
    }

    public function approved(?Announcement $announcement = null): static
    {
        return $this->state(fn (): array => [
            'status' => PublicationStatus::Approved,
            'approved_at' => now(),
            'announcement_id' => $announcement?->id,
        ]);
    }

    public function published(Announcement $announcement): static
    {
        return $this->state(fn (): array => [
            'status' => PublicationStatus::Published,
            'approved_at' => now(),
            'published_at' => now(),
            'announcement_id' => $announcement->id,
        ]);
    }
}
