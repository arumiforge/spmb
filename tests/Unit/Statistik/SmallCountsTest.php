<?php

declare(strict_types=1);

use App\Modules\Statistik\Support\SmallCounts;

it('hides counts of one and two only', function (int $count, int|string $shown): void {
    expect(SmallCounts::value($count))->toBe($shown);
})->with([
    [0, 0],
    [1, '< 3'],
    [2, '< 3'],
    [3, 3],
    [120, 120],
]);

it('keeps the given order unless sorting by count', function (): void {
    $rows = [
        ['label' => 'Gelombang 1', 'count' => 1, 'other' => false],
        ['label' => 'Gelombang 2', 'count' => 9, 'other' => false],
    ];

    expect(array_column(SmallCounts::rows($rows), 'value'))->toBe(['< 3', 9]);
});

it('sorts shown counts first, then hidden groups by name, then the other groups as given', function (): void {
    $rows = SmallCounts::rows([
        ['label' => 'Sekolah lain', 'count' => 7, 'other' => true],
        ['label' => 'Belum diisi', 'count' => 1, 'other' => true],
        ['label' => 'SD Zeta', 'count' => 2, 'other' => false],
        ['label' => 'SD Alfa', 'count' => 1, 'other' => false],
        ['label' => 'SD Beta', 'count' => 4, 'other' => false],
        ['label' => 'SD Gama', 'count' => 12, 'other' => false],
        ['label' => 'SD Delta', 'count' => 4, 'other' => false],
    ], byCount: true);

    expect(array_column($rows, 'label'))->toBe(['SD Gama', 'SD Beta', 'SD Delta', 'SD Alfa', 'SD Zeta', 'Sekolah lain', 'Belum diisi'])
        ->and(array_column($rows, 'value'))->toBe([12, 4, 4, '< 3', '< 3', 7, '< 3']);
});
