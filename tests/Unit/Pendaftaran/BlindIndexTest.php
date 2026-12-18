<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Support\Security\BlindIndex;

it('gives the same index for the same number in the same school', function (): void {
    school('a');

    expect(BlindIndex::for('3300000000000001'))->toBe(BlindIndex::for('3300000000000001'))
        ->and(BlindIndex::for('3300000000000001'))->toHaveLength(BlindIndex::LENGTH)
        ->and(BlindIndex::for('3300000000000001'))->not->toBe(BlindIndex::for('3300000000000002'));
});

it('gives a different index for the same number in another school', function (): void {
    school('a');
    $first = BlindIndex::for('3300000000000001');

    school('b');

    expect(BlindIndex::for('3300000000000001'))->not->toBe($first);
});

it('ignores spaces, dots and dashes in numbers', function (): void {
    school('a');

    expect(BlindIndex::for('3300 0000-0000.0001'))->toBe(BlindIndex::for('3300000000000001'))
        ->and(BlindIndex::digits(' 33.00-01 '))->toBe('330001')
        ->and(BlindIndex::forNullable(null))->toBeNull()
        ->and(BlindIndex::forNullable(' - '))->toBeNull();
});

it('normalises names for search', function (): void {
    expect(BlindIndex::normalisedName("  Muhammad  Ma'ruf "))->toBe('muhammad maruf')
        ->and(BlindIndex::normalisedName('Zahrā Al-Ḥusainī'))->toBe('zahra al husaini')
        ->and(BlindIndex::normalisedName('ÉLODIE'))->toBe('elodie');
});

it('refuses to index without a current school or without a key', function (): void {
    School::forgetCurrent();

    expect(fn (): string => BlindIndex::for('3300000000000001'))->toThrow(RuntimeException::class);

    school('a');
    config(['app.blind_index_key' => '']);

    expect(fn (): string => BlindIndex::for('3300000000000001'))->toThrow(RuntimeException::class);
});
