<?php

declare(strict_types=1);

use App\Enums\SchoolStatus;

it('lists the school statuses for the CHECK constraint', function (): void {
    expect(SchoolStatus::values())->toBe(['provisioning', 'active', 'suspended', 'archived'])
        ->and(SchoolStatus::sqlList())->toBe("'provisioning', 'active', 'suspended', 'archived'");
});
