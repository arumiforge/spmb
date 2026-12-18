<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Actions;

use App\Modules\Referensi\Data\OriginSchoolInput;
use App\Modules\Referensi\Models\OriginSchoolLocal;
use App\Modules\Referensi\Models\ReferenceSchool;
use App\Modules\Referensi\Support\SearchName;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Refuses, on the form fields, a school that would be listed twice (D-057, D-211): an NPSN already on the national
 * list (that school can be chosen already), an NPSN already on the school's own list, or the same name in the same
 * district. `$current` is the school being edited, which may keep its own values.
 */
final class GuardOriginSchoolDuplicates
{
    /**
     * @throws ValidationException
     */
    public function handle(OriginSchoolInput $input, ?OriginSchoolLocal $current = null): void
    {
        if ($input->npsn !== null) {
            $national = ReferenceSchool::query()->where('npsn', $input->npsn)->value('name');

            if (is_string($national)) {
                throw ValidationException::withMessages(['npsn' => $this->text('npsnInReference', $national)]);
            }

            $taken = $this->others($current)->where('npsn', $input->npsn)->value('name');

            if (is_string($taken)) {
                throw ValidationException::withMessages(['npsn' => $this->text('npsnTaken', $taken)]);
            }
        }

        $same = $this->others($current)
            ->where('search_name', SearchName::of($input->name))
            ->where('district_code', $input->region->districtCode)
            ->exists();

        if ($same) {
            throw ValidationException::withMessages(['name' => $this->text('duplicate', $input->region->districtName)]);
        }
    }

    /**
     * @return Builder<OriginSchoolLocal>
     */
    private function others(?OriginSchoolLocal $current): Builder
    {
        return OriginSchoolLocal::query()->when($current, static fn ($query, OriginSchoolLocal $school) => $query->whereKeyNot($school->getKey()));
    }

    private function text(string $key, string $value): string
    {
        return strtr((string) __('Referensi.'.$key), ['{0}' => $value]);
    }
}
