<?php

declare(strict_types=1);

use App\Modules\Analitik\Staff\Support\VisitorRange;
use App\Tenancy\Tasks\SetLocaleAndTimezoneTask;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * @param  array<string, mixed>  $query
 * @return array{0: string, 1: string, 2: string, 3: string|null}
 */
function visitorRange(array $query): array
{
    $range = VisitorRange::fromRequest(Request::create('/admin/pengunjung', 'GET', $query));

    return [$range->key, $range->from->toDateString(), $range->until->toDateString(), $range->error];
}

beforeEach(function (): void {
    // 18:00 UTC is already 10 March in Jakarta.
    $this->travelTo(CarbonImmutable::parse('2027-03-09 18:00:00', 'UTC'));
    config([SetLocaleAndTimezoneTask::DISPLAY_TIMEZONE_KEY => 'Asia/Jakarta']);
});

it('reads the range from the address', function (array $query, string $key, string $from, string $until): void {
    expect(visitorRange($query))->toBe([$key, $from, $until, null]);
})->with([
    'nothing' => [[], '30', '2027-02-09', '2027-03-10'],
    '7 days' => [['rentang' => '7'], '7', '2027-03-04', '2027-03-10'],
    '30 days' => [['rentang' => '30'], '30', '2027-02-09', '2027-03-10'],
    '90 days' => [['rentang' => '90'], '90', '2026-12-11', '2027-03-10'],
    'this year' => [['rentang' => 'tahun'], 'tahun', '2027-01-01', '2027-03-10'],
    'unknown' => [['rentang' => '365'], '30', '2027-02-09', '2027-03-10'],
    'a list' => [['rentang' => ['7']], '30', '2027-02-09', '2027-03-10'],
    'own dates' => [['rentang' => 'pilih', 'dari' => '2027-01-05', 'sampai' => '2027-01-20'], 'pilih', '2027-01-05', '2027-01-20'],
    'one day' => [['rentang' => 'pilih', 'dari' => '2027-03-10', 'sampai' => '2027-03-10'], 'pilih', '2027-03-10', '2027-03-10'],
    'the longest' => [['rentang' => 'pilih', 'dari' => '2026-03-10', 'sampai' => '2027-03-10'], 'pilih', '2026-03-10', '2027-03-10'],
]);

it('shows the last 30 days with a reason for a wrong range', function (mixed $from, mixed $until, string $error): void {
    expect(visitorRange(['rentang' => 'pilih', 'dari' => $from, 'sampai' => $until]))
        ->toBe(['30', '2027-02-09', '2027-03-10', $error]);
})->with([
    'missing' => [null, null, 'dates'],
    'not a date' => ['kemarin', '2027-03-01', 'dates'],
    'a day that does not exist' => ['2027-02-30', '2027-03-01', 'dates'],
    'a list' => [['2027-02-01'], '2027-03-01', 'dates'],
    'after today' => ['2027-03-01', '2027-03-11', 'future'],
    'turned around' => ['2027-03-05', '2027-03-01', 'order'],
    'too long' => ['2026-03-09', '2027-03-10', 'long'],
]);

it('compares with the equally long period right before', function (): void {
    $range = VisitorRange::fromRequest(Request::create('/', 'GET', ['rentang' => '7']));
    [$from, $until] = $range->previous();

    expect($range->days())->toBe(7)
        ->and([$from->toDateString(), $until->toDateString()])->toBe(['2027-02-25', '2027-03-03']);
});
