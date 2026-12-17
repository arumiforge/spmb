<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Modules\Pesan\Services\PlaceholderValues;
use Modules\Pesan\Services\RecipientQuery;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Tes\TesFixtures;

/**
 * Recipients of Kirim Pesan (D-125, D-158) and the placeholder values of one child: filters of one academic year,
 * whitelisting, cancelled and deleted registrations, results only when the applicant can see them, and the count
 * of children without a valid WhatsApp number.
 *
 * @internal
 */
final class RecipientQueryTest extends CIUnitTestCase
{
    use FastDatabase;
    use TesFixtures;

    protected $namespace;
    protected $refresh = true;

    /**
     * @param array<string, mixed> $input
     *
     * @return list<int>
     */
    private function ids(array $input): array
    {
        $query = new RecipientQuery(null, true, true, true);
        $ids   = array_map(static fn (array $r): int => (int) $r['id'], $query->rows($query->audience($input)));
        sort($ids);

        return $ids;
    }

    private function resultAnnouncement(string $publishAt): int
    {
        return (int) model(AnnouncementModel::class, false)->insert([
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'result',
            'slug'             => 'hasil-' . bin2hex(random_bytes(3)),
            'title'            => 'Hasil Seleksi',
            'body'             => 'Isi.',
            'status'           => 'approved',
            'publish_at'       => $publishAt,
        ]);
    }

    public function testFiltersOfTheYear(): void
    {
        $wave1   = $this->makeWave();
        $wave2   = $this->makeWave();
        $tahfidz = $this->makeClassType(2, 'Kelas Tahfidz');
        $a       = (int) $this->makeRegistration(['wave_id' => $wave1, 'document_status' => 'complete'])['id'];
        $b       = (int) $this->makeRegistration(['wave_id' => $wave2, 'class_type_id' => $tahfidz, 'status' => 'verified', 'test_status' => 'scheduled'])['id'];
        $c       = (int) $this->makeRegistration(['wave_id' => $wave1, 'status' => 'cancelled'])['id'];
        $d       = (int) $this->makeRegistration(['wave_id' => $wave1])['id'];
        model(RegistrationModel::class, false)->delete($d);
        $other   = (int) $this->makeRegistration(['wave_id' => $this->makeWave(['academic_year_id' => $this->makeAcademicYear('2026/2027')])])['id'];
        $session = $this->makeSession();
        $this->makeAssignment($b, $session);

        $this->assertSame([$a, $b], $this->ids([]), 'cancelled, deleted and other years are left out');
        $this->assertSame([$a], $this->ids(['filter' => ['gelombang' => (string) $wave1]]));
        $this->assertSame([$b], $this->ids(['filter' => ['kelas' => (string) $tahfidz]]));
        $this->assertSame([$b], $this->ids(['filter' => ['status' => 'verified']]));
        $this->assertSame([$c], $this->ids(['filter' => ['status' => 'cancelled']]), 'cancelled only when asked');
        $this->assertSame([$a], $this->ids(['filter' => ['berkas' => 'complete']]));
        $this->assertSame([$b], $this->ids(['filter' => ['tes' => 'scheduled']]));
        $this->assertSame([$b], $this->ids(['filter' => ['sesi' => (string) $session]]));
        $this->assertSame([$a, $b], $this->ids(['filter' => ['gelombang' => '999999', 'status' => 'bogus', 'kelas' => "1' OR 1=1"]]), 'values outside the whitelist are ignored');
        $this->assertSame([$b], $this->ids(['pilih' => $b . ',' . $c . ',' . $other . ',abc', 'filter' => ['gelombang' => (string) $wave1]]), 'picked ids win; cancelled and other years still left out');
        $this->assertSame([$a, $b], $this->ids(['pilih' => [$a, $b, $d]]));
    }

    public function testResultFilterOnlyTakesResultsTheApplicantCanSee(): void
    {
        $shown   = $this->resultAnnouncement(Time::now()->subHours(1)->toDateTimeString());
        $hidden  = $this->resultAnnouncement(Time::now()->addDays(1)->toDateTimeString());
        $a       = (int) $this->makeRegistration()['id'];
        $b       = (int) $this->makeRegistration()['id'];
        $c       = (int) $this->makeRegistration()['id'];
        $results = model(AdmissionResultModel::class, false);
        $results->insert(['registration_id' => $a, 'announcement_id' => $shown, 'outcome' => 'diterima', 'status' => 'published']);
        $results->insert(['registration_id' => $b, 'announcement_id' => $hidden, 'outcome' => 'diterima', 'status' => 'approved']);
        $results->insert(['registration_id' => $c, 'announcement_id' => $shown, 'outcome' => 'diterima', 'status' => 'draft']);

        $this->assertSame([$a], $this->ids(['filter' => ['hasil' => 'diterima']]));
        $this->assertSame([], $this->ids(['filter' => ['hasil' => 'cadangan']]));

        $values = new PlaceholderValues(true, true);
        $rows   = array_column((new RecipientQuery())->rows(['filters' => [], 'ids' => [$a, $b, $c]]), null, 'id');
        $this->assertSame('Diterima', $values->for($rows[$a])['hasil']);
        $this->assertArrayNotHasKey('hasil', $values->for($rows[$b]), 'announcement not visible yet');
        $this->assertArrayNotHasKey('hasil', $values->for($rows[$c]), 'draft result');
        $this->assertArrayNotHasKey('hasil', (new PlaceholderValues(true, false))->for($rows[$a]), 'Pengumuman off');
    }

    public function testSummaryCountsChildrenWithoutAValidNumber(): void
    {
        $this->makeRegistration(['contact_phone' => '081234567001']);
        $this->makeRegistration(['contact_phone' => '+62 812-3456-7002']);
        $this->makeRegistration(['contact_phone' => '0291 123456']);
        $this->makeRegistration(['contact_phone' => '']);

        $query = new RecipientQuery();

        $this->assertSame(['total' => 4, 'valid' => 2, 'skipped' => 2], $query->summary($query->audience([])));
    }

    public function testTestScheduleAndSearch(): void
    {
        $budi    = $this->makeRegistration(['full_name' => 'Budi Santoso', 'name_key' => 'budi santoso']);
        $citra   = $this->makeRegistration(['full_name' => 'Citra Lestari', 'name_key' => 'citra lestari', 'contact_phone' => '']);
        $session = $this->makeSession();
        $this->makeAssignment((int) $budi['id'], $session);

        $values = new PlaceholderValues(true, false);
        $this->assertSame('Sabtu, 12 Juni 2027, 07.30–09.30 ' . setting('School.timezoneLabel'), $values->for($budi)['jadwal_tes']);
        $this->assertArrayNotHasKey('jadwal_tes', $values->for($citra));
        $this->assertArrayNotHasKey('jadwal_tes', (new PlaceholderValues(false, false))->for($budi), 'Tes off');

        setting('Tes.scheduleVisible', false);
        $this->assertArrayNotHasKey('jadwal_tes', $values->for($budi), 'schedule hidden from applicants');
        setting()->forget('Tes.scheduleVisible');
        $this->assertArrayNotHasKey('jadwal_tes', $values->for($budi, ['nama']), 'only looked up when used');

        $query = new RecipientQuery();
        $this->assertSame([], $query->search('a'));
        $found = $query->search('lestari');
        $this->assertCount(1, $found);
        $this->assertSame(['id' => (int) $citra['id'], 'name' => 'Citra Lestari', 'number' => $citra['registration_number'], 'className' => 'Kelas Reguler', 'hasNumber' => false], $found[0]);
        $this->assertSame([(int) $budi['id']], array_column($query->search((string) $budi['registration_number']), 'id'));
        $this->assertSame([], $query->search('100%'), 'wildcards are taken literally');
    }
}
