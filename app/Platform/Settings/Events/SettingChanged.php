<?php

declare(strict_types=1);

namespace App\Platform\Settings\Events;

use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Settings\Contracts\SettingScope;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dispatched after a setting is stored or forgotten. Values are already masked when the setting is a secret, so
 * listeners (the audit log) can store them as they are. `schoolId` is the school's uuid for school settings.
 */
final readonly class SettingChanged
{
    use Dispatchable;

    public function __construct(
        public SettingScope $scope,
        public string $key,
        public mixed $old,
        public mixed $new,
        public AuditActor $actor,
        public ?string $schoolId = null,
    ) {}
}
