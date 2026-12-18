<?php

declare(strict_types=1);

use App\Support\Mask;

it('shows only the last four characters', function (): void {
    expect(Mask::lastFour('sk-1234567890abcd'))->toBe('••••abcd')
        ->and(Mask::lastFour('short'))->toBe('••••')
        ->and(Mask::lastFour('12345678'))->toBe('••••')
        ->and(Mask::lastFour(null))->toBeNull()
        ->and(Mask::lastFour(''))->toBe('');
});

it('masks scalars and lists', function (): void {
    expect(Mask::value(['abcdefghij', 'xy']))->toBe(['••••ghij', '••••'])
        ->and(Mask::value(true))->toBe('••••')
        ->and(Mask::value(null))->toBeNull();
});
