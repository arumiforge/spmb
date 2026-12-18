<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Actions;

use App\Modules\Referensi\Data\OriginSchoolInput;
use App\Modules\Referensi\Models\OriginSchoolLocal;
use Illuminate\Validation\ValidationException;

/** Adds a school to the school's own list of origin schools (audited through the model). */
final readonly class CreateOriginSchool
{
    public function __construct(private GuardOriginSchoolDuplicates $guard) {}

    /**
     * @throws ValidationException
     */
    public function handle(OriginSchoolInput $input): OriginSchoolLocal
    {
        $this->guard->handle($input);

        $school = new OriginSchoolLocal($input->attributes());
        $school->is_active = true;
        $school->save();

        return $school;
    }
}
