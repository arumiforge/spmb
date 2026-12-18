<?php

declare(strict_types=1);

namespace App\Platform\Settings\Contracts;

/**
 * Where a setting lives (rewrite plan §5): platform-wide (central `platform_settings`), per plan (central
 * `plan_limits`, App\Platform\Plans) or per school (tenant `settings`).
 */
enum SettingScope: string
{
    case Platform = 'platform';
    case Plan = 'plan';
    case School = 'school';
}
