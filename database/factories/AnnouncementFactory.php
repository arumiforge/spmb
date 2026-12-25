<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengumuman\Enums\AnnouncementKind;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\Announcement;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Announcements (tests). Default: a general draft in a new year; use forYear(), result(), scheduled(), live().
 *
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    #[Override]
    protected $model = Announcement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 30000);

        return [
            'academic_year_id' => AcademicYear::factory(),
            'kind' => AnnouncementKind::General,
            'slug' => 'pengumuman-contoh-'.$number,
            'title' => ['id' => 'Pengumuman Contoh '.$number],
            'body' => ['id' => 'Isi pengumuman contoh.'],
            'status' => PublicationStatus::Draft,
        ];
    }

    public function forYear(int $academicYearId): static
    {
        return $this->state(['academic_year_id' => $academicYearId]);
    }

    public function result(): static
    {
        return $this->state(['kind' => AnnouncementKind::Result]);
    }

    /** Approved, readable from `$at` (default tomorrow). */
    public function scheduled(?DateTimeInterface $at = null): static
    {
        return $this->state(fn (): array => [
            'status' => PublicationStatus::Approved,
            'approved_at' => now(),
            'publish_at' => $at ?? now()->addDay(),
        ]);
    }

    /** Published an hour ago. */
    public function live(): static
    {
        return $this->state(fn (): array => [
            'status' => PublicationStatus::Published,
            'approved_at' => now()->subHours(2),
            'publish_at' => now()->subHour(),
            'published_at' => now()->subHour(),
        ]);
    }
}
