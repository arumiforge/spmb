<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Situs\Models\SiteNewsItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * News ticker messages (tests). Default: an active message without a link or date window.
 *
 * @extends Factory<SiteNewsItem>
 */
class SiteNewsItemFactory extends Factory
{
    #[Override]
    protected $model = SiteNewsItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'text' => 'Pendaftaran gelombang pertama sudah dibuka.',
            'text_en' => 'Registration for the first wave is open.',
            'url' => null,
            'starts_on' => null,
            'ends_on' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
