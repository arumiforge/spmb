<?php

declare(strict_types=1);

use App\Central\Models\School;
use Illuminate\Support\Facades\Storage;

it('stores each school\'s files under its own folder', function (): void {
    $a = school('a');
    Storage::disk('school')->put('dokumen/akta.txt', 'akta-a');
    $pathA = Storage::disk('school')->path('dokumen/akta.txt');

    $b = school('b');
    $pathB = Storage::disk('school')->path('dokumen/akta.txt');

    expect($pathA)->toContain($a->id)
        ->and($pathB)->toContain($b->id)
        ->and($pathA)->not->toBe($pathB)
        ->and(Storage::disk('school')->exists('dokumen/akta.txt'))->toBeFalse();

    school('a');
    expect(Storage::disk('school')->get('dokumen/akta.txt'))->toBe('akta-a');
});

it('does not let one school reach another school\'s file by path', function (): void {
    $a = school('a');
    Storage::disk('school')->put('rahasia.txt', 'a');

    school('b');

    expect(fn () => Storage::disk('school')->get('../'.$a->id.'/rahasia.txt'))->toThrow(Throwable::class);
});

it('has no school files without a current school', function (): void {
    school('a');
    Storage::disk('school')->put('foto.txt', 'a');

    School::forgetCurrent();

    expect(Storage::disk('school')->exists('foto.txt'))->toBeFalse();
});
