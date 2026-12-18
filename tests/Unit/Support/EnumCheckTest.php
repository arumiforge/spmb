<?php

declare(strict_types=1);

use App\Enums\SchoolStatus;
use App\Support\Database\EnumCheck;

it('builds an SQL list from a backed enum', function (): void {
    expect(EnumCheck::sqlList(SchoolStatus::class))->toBe("'provisioning', 'active', 'suspended', 'archived'")
        ->and(EnumCheck::name('schools', 'status'))->toBe('schools_status_check');
});

it('refuses non-enums and unsafe identifiers', function (): void {
    expect(fn (): string => EnumCheck::sqlList(stdClass::class))->toThrow(InvalidArgumentException::class)
        ->and(fn (): string => EnumCheck::name('schools; drop', 'status'))->toThrow(InvalidArgumentException::class);
});
