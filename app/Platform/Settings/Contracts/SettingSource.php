<?php

declare(strict_types=1);

namespace App\Platform\Settings\Contracts;

/**
 * Where a setting's current value comes from. A value from the environment wins and is read-only on screens.
 */
enum SettingSource: string
{
    case Default = 'default';
    case Stored = 'stored';
    case Env = 'env';
}
