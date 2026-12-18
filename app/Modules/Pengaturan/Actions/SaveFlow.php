<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions;

use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Models\Flow;
use Illuminate\Validation\ValidationException;

/**
 * Saves a flow of the current school (D-228): which stages are switched on and their options. Stored normalised;
 * the change is audited through the model.
 */
final class SaveFlow
{
    /**
     * @param  array<string, mixed>  $definition  `{"stages": [{"key", "enabled", "options"}]}`
     *
     * @throws ValidationException with the problems under `definition.<path>`
     */
    public function handle(array $definition, string $key = StandardFlow::APPLICANT): Flow
    {
        $problems = in_array($key, StandardFlow::KEYS, true)
            ? StandardFlow::problems($definition, app()->getLocale())
            : ['key' => (string) __('PengaturanFormulir.flow_problems.structure')];

        if ($problems !== []) {
            throw ValidationException::withMessages(array_combine(
                array_map(static fn (string $path): string => 'definition.'.$path, array_keys($problems)),
                array_values($problems),
            ));
        }

        $flow = Flow::query()->firstOrNew(['key' => $key]);
        $flow->definition = StandardFlow::normalise($definition);
        $flow->save();

        return $flow;
    }
}
