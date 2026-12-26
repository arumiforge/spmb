<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * The anonymous key a visitor has for one day in one school: IP and user agent hashed with a random salt that lives in
 * the school's cache for two days. It cannot be traced back or compared across days or schools (as VisitBuffer, D-236).
 */
final class Visitor
{
    public static function key(Request $request, string $date): string
    {
        $name = 'asisten:salt:'.$date;
        Cache::add($name, Str::random(40), now()->addDays(2));
        $salt = Cache::get($name);

        return substr(hash_hmac('sha256', $request->ip()."\n".$request->userAgent(), is_string($salt) ? $salt : $date), 0, 32);
    }
}
