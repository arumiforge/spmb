<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Actions;

use App\Modules\Referensi\Data\OriginSchoolInput;
use App\Modules\Referensi\Models\OriginSchoolLocal;
use Illuminate\Validation\ValidationException;

/** Changes a school on the school's own list (audited through the model); its active state stays as it is. */
final readonly class UpdateOriginSchool
{
    public function __construct(private GuardOriginSchoolDuplicates $guard) {}

    /**
     * @throws ValidationException
     */
    public function handle(OriginSchoolLocal $school, OriginSchoolInput $input): OriginSchoolLocal
    {
        $this->guard->handle($input, $school);

        $school->fill($input->attributes())->save();

        return $school;
    }
}
