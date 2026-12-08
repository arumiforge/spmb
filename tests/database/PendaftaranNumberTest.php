<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Pendaftaran\Exceptions\NumberSequenceFull;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Services\RegistrationNumber;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Registration numbers (FR-REG-03, D-031, D-117): tokens for year, wave and class, one counter per
 * academic year ("year:<id>"), never reused, refused when the sequence is full, warning at 90%.
 *
 * @internal
 */
final class PendaftaranNumberTest extends CIUnitTestCase
{
    use FastDatabase;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function tearDown(): void
    {
        setting()->forget('Pendaftaran.numberFormat');
        setting()->forget('Pendaftaran.numberScope');
        parent::tearDown();
    }

    public function testFormatTokens(): void
    {
        $this->assertSame('PMB-2027-0001', RegistrationNumber::format('PMB-{YEAR}-{0000}', '2027/2028', 1));
        $this->assertSame('SPMB/27/012', RegistrationNumber::format('SPMB/{YY}/{000}', '2027/2028', 12));
        $this->assertSame('A12345', RegistrationNumber::format('A{000}', '2027/2028', 12345));
        $this->assertSame('2711001', RegistrationNumber::format('{YY}{G}{K}{NNN}', '2027/2028', 1, 1, 1));
        $this->assertSame('2832045', RegistrationNumber::format('{YY}{G}{K}{NNN}', '2028/2029', 45, 3, 2));
        $this->assertSame('28-2-0007', RegistrationNumber::format('{YY}-{G}-{NNNN}', '2028/2029', 7, 2));
    }

    public function testFormatValidation(): void
    {
        $this->assertTrue(RegistrationNumber::isValidFormat('PMB-{YEAR}-{0000}'));
        $this->assertTrue(RegistrationNumber::isValidFormat('{YY}{G}{K}{NNN}'));
        $this->assertTrue(RegistrationNumber::isValidFormat('{0000}'));
        $this->assertFalse(RegistrationNumber::isValidFormat('PMB-{YEAR}'), 'no sequence');
        $this->assertFalse(RegistrationNumber::isValidFormat('PMB {0000}'), 'space');
        $this->assertFalse(RegistrationNumber::isValidFormat('{0000}{NN}'), 'two sequences');
        $this->assertFalse(RegistrationNumber::isValidFormat('{G}{G}{NNN}'), 'two wave tokens');
        $this->assertFalse(RegistrationNumber::isValidFormat('{K}{NNN}{K}'), 'two class tokens');
        $this->assertFalse(RegistrationNumber::isValidFormat('<b>{0000}'));
        $this->assertFalse(RegistrationNumber::isValidFormat('{MONTH}-{0000}'));
        $this->assertFalse(RegistrationNumber::isValidFormat(str_repeat('A', 27) . '{0000}'), 'longer than the column');
    }

    public function testMaxSequenceFollowsTheTokenLength(): void
    {
        $this->assertSame(999, RegistrationNumber::maxSequence('{YY}{G}{K}{NNN}'));
        $this->assertSame(9999, RegistrationNumber::maxSequence('PMB-{YEAR}-{0000}'));
        $this->assertSame(0, RegistrationNumber::maxSequence('PMB'));
    }

    public function testOneCounterPerAcademicYearForAllWavesAndClasses(): void
    {
        setting('Pendaftaran.numberFormat', '{YY}{G}{K}{NNN}');
        $numbers = new RegistrationNumber();
        $current = model(AcademicYearModel::class, false)->current();
        $nextId  = $this->makeAcademicYear('2028/2029');
        $next    = model(AcademicYearModel::class, false)->find($nextId);

        $this->assertSame('2711001', $numbers->next($current, 1, 1));
        $this->assertSame('2721002', $numbers->next($current, 2, 1), 'the wave changes, the counter goes on');
        $this->assertSame('2712003', $numbers->next($current, 1, 2), 'one counter for all classes');
        $this->assertSame('2811001', $numbers->next($next, 1, 1), 'a new academic year starts again');

        $this->seeInDatabase('registration_counters', ['scope' => 'year:' . $current['id'], 'last_number' => 3]);
        $this->seeInDatabase('registration_counters', ['scope' => 'year:' . $nextId, 'last_number' => 1]);
    }

    public function testOneEndlessSequence(): void
    {
        setting('Pendaftaran.numberScope', 'never');
        setting('Pendaftaran.numberFormat', 'NO-{0000}');
        $numbers = new RegistrationNumber();
        $current = model(AcademicYearModel::class, false)->current();
        $next    = model(AcademicYearModel::class, false)->find($this->makeAcademicYear('2028/2029'));

        $this->assertSame('NO-0001', $numbers->next($current, 1, 1));
        $this->assertSame('NO-0002', $numbers->next($next, 1, 1));
        $this->seeInDatabase('registration_counters', ['scope' => 'all', 'last_number' => 2]);
    }

    public function testNumberIsNeverReused(): void
    {
        $numbers = new RegistrationNumber();
        $year    = model(AcademicYearModel::class, false)->current();
        $first   = $numbers->next($year, 1, 1);
        $row     = $this->makeRegistration(['registration_number' => $first]);
        model(RegistrationModel::class, false)->delete((int) $row['id']);

        $this->assertSame('PMB-2027-0002', $numbers->next($year, 1, 1));

        // Even when the counter is reset by hand, existing (also deleted) numbers are skipped.
        db_connect()->table('registration_counters')->update(['last_number' => 0]);
        $this->assertSame('PMB-2027-0002', $numbers->next($year, 1, 1));
        $this->makeRegistration(['registration_number' => 'PMB-2027-0003']);
        $this->assertSame('PMB-2027-0004', $numbers->next($year, 1, 1));
    }

    public function testFullSequenceIsRefusedAndWarnedBefore(): void
    {
        setting('Pendaftaran.numberFormat', '{YY}{G}{K}{N}');
        $numbers = new RegistrationNumber();
        $year    = model(AcademicYearModel::class, false)->current();

        for ($i = 1; $i <= 8; $i++) {
            $numbers->next($year, 1, 1);
        }

        $usage = $numbers->usage((int) $year['id']);
        $this->assertSame([8, 9, false, false], [$usage['used'], $usage['max'], $usage['warning'], $usage['full']]);

        $this->assertSame('27119', $numbers->next($year, 1, 1));
        $usage = $numbers->usage((int) $year['id']);
        $this->assertTrue($usage['warning']);
        $this->assertTrue($usage['full']);

        try {
            $numbers->next($year, 1, 1);
            $this->fail('The tenth number must be refused.');
        } catch (NumberSequenceFull $e) {
            $this->assertSame(9, $e->max);
        }

        $this->seeInDatabase('registration_counters', ['scope' => 'year:' . $year['id'], 'last_number' => 9]);
    }

    public function testInvalidStoredFormatFallsBackToDefault(): void
    {
        setting('Pendaftaran.numberFormat', 'tanpa-urutan');

        $this->assertSame('PMB-2027-0001', (new RegistrationNumber())->next(model(AcademicYearModel::class, false)->current(), 1, 1));
    }

    public function testRollbackOfOuterTransactionReleasesNothing(): void
    {
        $year = model(AcademicYearModel::class, false)->current();
        $db   = db_connect();
        $db->transBegin();
        (new RegistrationNumber())->next($year, 1, 1);
        $db->transRollback();

        $this->dontSeeInDatabase('registration_counters', ['scope' => 'year:' . $year['id'], 'last_number' => 1]);
        $this->assertSame('PMB-2027-0001', (new RegistrationNumber())->next($year, 1, 1));
    }

    public function testRandomSuffix(): void
    {
        $fixed = static fn (int $n): string => substr('ABCDE', 0, $n);

        $this->assertSame('PMB-2027-0012-ABC', RegistrationNumber::format('PMB-{YEAR}-{0000}-{ACAK:3}', '2027/2028', 12, 1, 1, $fixed));
        $this->assertSame('PMB-2027-0012-ABCD', RegistrationNumber::format('PMB-{YEAR}-{0000}-{ACAK}', '2027/2028', 12, 1, 1, $fixed));
        $this->assertTrue(RegistrationNumber::isValidFormat('PMB-{YEAR}-{0000}-{ACAK:5}'));
        $this->assertFalse(RegistrationNumber::isValidFormat('PMB-{YEAR}-{0000}-{ACAK:6}'));
        $this->assertFalse(RegistrationNumber::isValidFormat('{ACAK:2}-{0000}-{ACAK:2}'));

        foreach ([1, 3, 5] as $n) {
            $this->assertMatchesRegularExpression('/\A[ABCDEFGHJKMNPQRSTUVWXYZ2-9]{' . $n . '}\z/', RegistrationNumber::random($n));
        }

        setting('Pendaftaran.numberFormat', 'PMB-{YEAR}-{0000}-{ACAK:5}');
        $number = (new RegistrationNumber())->next(model(AcademicYearModel::class, false)->current(), 1, 1);
        $this->assertMatchesRegularExpression('/\APMB-2027-0001-[A-Z2-9]{5}\z/', $number);
        $this->assertDoesNotMatchRegularExpression('/[OIL01]/', substr($number, -5));
    }
}
