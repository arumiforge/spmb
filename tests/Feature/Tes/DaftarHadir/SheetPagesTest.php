<?php

declare(strict_types=1);

use App\Modules\Tes\Sheet\SheetPages;

/** Page cutting of the attendance sheet: no database, only rows in and pages out. */

/** @return list<array{number: string, name: string, classType: string}> */
function sheetRows(int $count, string $name = 'Murid Contoh'): array
{
    return $count === 0 ? [] : array_map(
        static fn (int $i): array => ['number' => 'TEST-1-'.$i, 'name' => $name, 'classType' => 'Reguler'],
        range(1, $count),
    );
}

it('gives one empty page without rows', function (): void {
    expect(SheetPages::split([]))->toBe([[]]);
});

it('keeps every row once and in order, with company for the closing part', function (int $count): void {
    $rows = sheetRows($count);
    $pages = SheetPages::split($rows);

    expect(array_merge(...$pages))->toBe($rows);

    foreach ($pages as $page) {
        expect($page)->not->toBeEmpty();
    }
})->with(range(1, 70));

it('puts fewer rows on a page when names need more lines', function (): void {
    $short = SheetPages::split(sheetRows(34));
    $long = SheetPages::split(sheetRows(34, 'Muhammad Abdurrahman Nurul Firdausi Al Ghifari Kusumaningrat Prawirodirdjo Wicaksono'));

    expect(count($short))->toBe(2)
        ->and(count($long))->toBeGreaterThan(2)
        ->and(count($long[0]))->toBeLessThan(count($short[0]));
});

it('counts the lines of one very long word', function (): void {
    expect(count(SheetPages::split(sheetRows(34, str_repeat('W', 120)))))->toBeGreaterThan(2);
});
