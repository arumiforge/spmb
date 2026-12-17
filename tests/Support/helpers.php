<?php

declare(strict_types=1);

use App\Central\Models\School;
use Tests\Support\TestSchools;

if (! function_exists('school')) {
    /**
     * Creates or reuses test school `$key` (host `<key>.test`) and makes it current.
     */
    function school(string $key, bool $makeCurrent = true): School
    {
        return TestSchools::make($key, $makeCurrent);
    }
}
