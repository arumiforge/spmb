<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Situs\Models\SiteQnaItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Questions and answers of the public site (tests). Default: a published item with Indonesian and English text.
 *
 * @extends Factory<SiteQnaItem>
 */
class SiteQnaItemFactory extends Factory
{
    #[Override]
    protected $model = SiteQnaItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'topic' => 'Pendaftaran',
            'topic_en' => 'Registration',
            'question' => 'Kapan pendaftaran dibuka?',
            'question_en' => 'When does registration open?',
            'answer' => 'Lihat halaman Jadwal untuk tanggal setiap gelombang.',
            'answer_en' => 'See the Schedule page for the dates of each wave.',
            'sort_order' => 0,
            'is_published' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(['is_published' => false]);
    }
}
