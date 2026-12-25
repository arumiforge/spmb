<?php

declare(strict_types=1);

namespace App\Modules\Tes\Enums;

use App\Support\Enums\HasValues;

/** What a test component holds (`test_components.kind`, D-123): a number within a range or one of a few choices. */
enum ComponentKind: string
{
    use HasValues;

    case Score = 'score';
    case Grade = 'grade';

    public function label(): string
    {
        return match ($this) {
            self::Score => 'Angka',
            self::Grade => 'Pilihan',
        };
    }
}
