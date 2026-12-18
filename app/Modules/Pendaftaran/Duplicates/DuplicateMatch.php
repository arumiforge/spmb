<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Duplicates;

/**
 * How a registration matched an applicant (D-045): the same NIK, the same NISN (blind index) or the same normalised
 * name and birth date. For staff screens only; the public form never learns which one matched.
 */
enum DuplicateMatch: string
{
    case Nik = 'nik';
    case Nisn = 'nisn';
    case NameAndBirthDate = 'name_birth_date';
}
