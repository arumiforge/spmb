<?php

declare(strict_types=1);

use App\Enums\SchoolStatus;

it('lists the school statuses for the CHECK constraint', function (): void {
    expect(SchoolStatus::values())->toBe(['active', 'suspended', 'archived'])
        ->and(SchoolStatus::sqlList())->toBe("'active', 'suspended', 'archived'");
});
