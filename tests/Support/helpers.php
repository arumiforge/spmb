<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Platform\Settings\Contracts\SchoolSettings;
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

if (! function_exists('schoolSetting')) {
    /**
     * Stores a setting of test school `$key` (created if needed) and makes the previously current school (or none)
     * current again.
     */
    function schoolSetting(string $key, string $setting, mixed $value): void
    {
        $previous = School::current();
        TestSchools::make($key);
        resolve(SchoolSettings::class)->set($setting, $value);

        $previous instanceof School ? $previous->makeCurrent() : School::forgetCurrent();
    }
}
