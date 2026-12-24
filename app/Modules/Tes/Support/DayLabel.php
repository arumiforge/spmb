<?php

declare(strict_types=1);

namespace App\Modules\Tes\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;

/** A test date as staff read it in messages: `Rabu, 10 Maret 2027`. */
final class DayLabel
{
    public static function of(CarbonInterface|string $date): string
    {
        $value = $date instanceof CarbonInterface ? $date : Date::parse($date);

        return $value->locale('id')->translatedFormat('l, j F Y');
    }
}
