<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Models\Flow;
use Illuminate\Database\Eloquent\Factories\Factory;
use Override;

/**
 * Stored flows (tests). Default: the standard applicant flow.
 *
 * @extends Factory<Flow>
 */
class FlowFactory extends Factory
{
    #[Override]
    protected $model = Flow::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => StandardFlow::APPLICANT,
            'definition' => StandardFlow::definition(),
        ];
    }
}
