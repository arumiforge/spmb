<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scores;

use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestResult;

/** One value as people read it, for messages and the change history: "Akademik: 87,5" (D-272). */
final class ScoreLine
{
    public const string EMPTY = '–';

    public static function of(TestComponent $component, TestResult $result): string
    {
        return $component->name.': '.(self::value($result) ?? self::EMPTY);
    }

    /** The number with a comma or the chosen letter; null when nothing is filled in. */
    public static function value(TestResult $result): ?string
    {
        return $result->score === null ? $result->grade : Decimal::plain($result->score);
    }
}
