<?php

declare(strict_types=1);

use App\Tenancy\Models\IsolationProbe;
use Illuminate\Support\Facades\DB;

it('never shows one school its neighbour\'s rows, through models or raw queries', function (): void {
    school('a');
    IsolationProbe::query()->create(['label' => 'only-in-a']);

    school('b');
    IsolationProbe::query()->create(['label' => 'only-in-b']);

    expect(IsolationProbe::query()->pluck('label')->all())->toBe(['only-in-b'])
        ->and(DB::connection('tenant')->table('isolation_probes')->where('label', 'only-in-a')->count())->toBe(0)
        ->and(DB::connection('tenant')->select("select * from isolation_probes where label = 'only-in-a'"))->toBe([]);

    school('a');

    expect(IsolationProbe::query()->pluck('label')->all())->toBe(['only-in-a'])
        ->and(DB::connection('tenant')->table('isolation_probes')->where('label', 'only-in-b')->exists())->toBeFalse();
});

it('gives each school its own database', function (): void {
    $a = school('a');
    $databaseA = DB::connection('tenant')->scalar('select current_database()');

    $b = school('b');
    $databaseB = DB::connection('tenant')->scalar('select current_database()');

    expect($databaseA)->toBe($a->database_name)
        ->and($databaseB)->toBe($b->database_name)
        ->and($databaseA)->not->toBe($databaseB);
});
