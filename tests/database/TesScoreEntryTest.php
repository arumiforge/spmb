<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Models\TestResultModel;
use Modules\Tes\Services\ScoreEntry;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Tes\TesFixtures;

/**
 * Score entry from a session's sheet (Services\ScoreEntry, D-123, overhaul stage 12): every rule, versions and
 * their history rows, one audit event per registration, the summary recomputed, and nothing saved on any error.
 *
 * @internal
 */
final class TesScoreEntryTest extends CIUnitTestCase
{
    use FastDatabase;
    use TesFixtures;

    protected $namespace;
    protected $refresh = true;
    private int $staff;
    private int $sessionId;
    private int $academic;
    private int $quran;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff     = (int) $this->makeStaff('petugas_tes')->id;
        $this->sessionId = $this->makeSession();
        $this->academic  = $this->component(['code' => 'akademik', 'name' => 'Akademik', 'weight' => '2.00']);
        $this->quran     = $this->component(['code' => 'baca-quran', 'name' => 'Baca Al-Qur\'an', 'kind' => 'grade', 'min_score' => null, 'max_score' => null, 'grade_options' => '["A","B","C"]']);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function component(array $overrides = []): int
    {
        static $order = 0;

        return (int) model(TestComponentModel::class, false)->insert($overrides + [
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'score',
            'min_score'        => '0.00',
            'max_score'        => '100.00',
            'sort_order'       => ++$order * 10,
            'is_active'        => 1,
        ]);
    }

    private function seated(string $status = 'present', ?int $session = null): int
    {
        $id = (int) $this->makeApplicant()['id'];
        $this->makeAssignment($id, $session ?? $this->sessionId, ['status' => $status]);

        return $id;
    }

    /**
     * @param array<array-key, mixed> $rows
     *
     * @return array<string, mixed>
     */
    private function save(array $rows, ?int $session = null): array
    {
        return (new ScoreEntry())->saveDrafts($session ?? $this->sessionId, $rows, $this->staff);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function stored(int $reg, int $component): ?array
    {
        return db_connect()->table('test_results')->where('registration_id', $reg)->where('component_id', $component)->get()->getRowArray();
    }

    private function rowsIn(string $table): int
    {
        return db_connect()->table($table)->countAllResults();
    }

    public function testNewValuesAreVersionOneWithHistoryAuditAndSummary(): void
    {
        $reg = $this->seated();

        $out = $this->save([$reg => [$this->academic => ['score' => '87,5'], $this->quran => ['grade' => 'b']]]);

        $this->assertSame([], $out['errors']);
        $this->assertSame(2, $out['saved']);
        $this->assertSame([$reg], $out['registrations']);

        $score = $this->stored($reg, $this->academic);
        $this->assertSame('87.50', $score['score']);
        $this->assertSame('draft', $score['status']);
        $this->assertSame('1', (string) $score['version']);
        $this->assertSame((string) $this->staff, (string) $score['entered_by']);
        $this->assertSame((string) $this->sessionId, (string) $score['session_id']);
        $this->assertSame('B', $this->stored($reg, $this->quran)['grade'], 'grade stored as the option');

        $this->seeInDatabase('test_result_versions', ['test_result_id' => $score['id'], 'version' => 1, 'score' => '87.50', 'status' => 'draft', 'changed_by' => $this->staff]);
        $this->assertSame(2, $this->rowsIn('test_result_versions'));

        $audit = db_connect()->table('audit_logs')->where('event', 'score_entered')->get()->getResultArray();
        $this->assertCount(1, $audit, 'one event per registration');
        $this->assertSame((string) $reg, $audit[0]['subject_id']);
        $this->assertSame('registrations', $audit[0]['subject_type']);
        $this->assertStringContainsString('Akademik – → 87.5', $audit[0]['description']);
        $this->assertStringContainsString("Baca Al-Qur'an – → B", $audit[0]['description']);
        $this->assertSame('87.5', json_decode((string) $audit[0]['new_values'], true)['Akademik']);

        $summary = db_connect()->table('test_summaries')->where('registration_id', $reg)->get()->getRowArray();
        $this->assertSame('87.50', $summary['total']);
        $this->assertSame('87.50', $summary['weighted_total']);
        $this->assertSame('draft', $summary['status']);
    }

    public function testChangesAddVersionsAndUnchangedValuesWriteNothing(): void
    {
        $reg = $this->seated();
        $this->save([$reg => [$this->academic => '70']]);

        $out = $this->save([$reg => [$this->academic => '70.00', $this->quran => '']]);
        $this->assertSame(0, $out['saved'], 'same value and empty new value change nothing');
        $this->assertSame(1, $this->rowsIn('test_result_versions'));
        $this->assertNull($this->stored($reg, $this->quran));

        $this->save([$reg => [$this->academic => '75']]);
        $this->save([$reg => [$this->academic => '80']]);

        $this->assertSame('3', (string) $this->stored($reg, $this->academic)['version']);
        $this->assertSame(['80.00', '75.00', '70.00'], array_column(db_connect()->table('test_result_versions')->orderBy('version', 'DESC')->get()->getResultArray(), 'score'));
        $this->assertSame(3, db_connect()->table('audit_logs')->where('event', 'score_entered')->countAllResults());
        $this->assertSame('80.00', db_connect()->table('test_summaries')->where('registration_id', $reg)->get()->getRowArray()['total']);
    }

    public function testEmptyValueClearsADraftAsANewVersion(): void
    {
        $reg = $this->seated();
        $this->save([$reg => [$this->academic => '64']]);

        $out = $this->save([$reg => [$this->academic => ['score' => '']]]);

        $this->assertSame(1, $out['saved']);
        $row = $this->stored($reg, $this->academic);
        $this->assertNull($row['score']);
        $this->assertSame('2', (string) $row['version']);
        $this->seeInDatabase('test_result_versions', ['test_result_id' => $row['id'], 'version' => 2, 'score' => null]);
        $this->assertNull(db_connect()->table('test_summaries')->where('registration_id', $reg)->get()->getRowArray()['total']);
    }

    public function testInvalidValuesAreRefusedPerFieldAndNothingIsSaved(): void
    {
        $good = $this->seated();
        $bad  = $this->seated();

        $out = $this->save([
            $good => [$this->academic => '90'],
            $bad  => [$this->academic => '100.5', $this->quran => 'E'],
        ]);

        $this->assertSame(0, $out['saved']);
        $this->assertStringContainsString('0 sampai 100', $out['errors']['rows.' . $bad . '.' . $this->academic]);
        $this->assertStringContainsString('A, B, C', $out['errors']['rows.' . $bad . '.' . $this->quran]);
        $this->assertArrayNotHasKey('rows.' . $good . '.' . $this->academic, $out['errors']);

        foreach (['abc', '1.234', '-1', '1e2'] as $value) {
            $this->assertArrayHasKey('rows.' . $good . '.' . $this->academic, $this->save([$good => [$this->academic => $value]])['errors'], $value);
        }

        $this->assertSame(0, $this->rowsIn('test_results'), 'nothing saved');
        $this->assertSame(0, $this->rowsIn('test_result_versions'));
        $this->assertSame(0, $this->rowsIn('test_summaries'));
        $this->assertSame(0, db_connect()->table('audit_logs')->where('event', 'score_entered')->countAllResults());
    }

    public function testComponentMustBeActiveAndOfTheSessionsYear(): void
    {
        $reg      = $this->seated();
        $inactive = $this->component(['code' => 'lama', 'name' => 'Lama', 'is_active' => 0]);
        $other    = (int) model(TestComponentModel::class, false)->insert([
            'academic_year_id' => $this->makeAcademicYear('2026/2027', ['status' => 'archived']),
            'code'             => 'akademik', 'name' => 'Akademik lama', 'kind' => 'score', 'min_score' => 0, 'max_score' => 100, 'is_active' => 1,
        ]);

        $out = $this->save([$reg => [$inactive => '50', $other => '50', 999999 => '50', $this->academic => '50']]);

        foreach ([$inactive, $other, 999999] as $id) {
            $this->assertStringContainsString('tidak dipakai lagi', $out['errors']['rows.' . $reg . '.' . $id]);
        }
        $this->assertSame(0, $this->rowsIn('test_results'));
    }

    public function testParticipantMustBeSeatedHereAndPresentOrFinished(): void
    {
        $finished  = $this->seated('finished');
        $pending   = $this->seated('pending');
        $absent    = $this->seated('absent');
        $elsewhere = $this->seated('present', $this->makeSession(['starts_at' => '10:00:00', 'ends_at' => '12:00:00']));
        $cancelled = $this->seated();
        db_connect()->table('registrations')->where('id', $cancelled)->update(['status' => 'cancelled']);
        $deleted = $this->seated();
        db_connect()->table('registrations')->where('id', $deleted)->update(['deleted_at' => date('Y-m-d H:i:s')]);

        $out = $this->save([
            $finished  => [$this->academic => '60'],
            $pending   => [$this->academic => '60'],
            $absent    => [$this->academic => '60'],
            $elsewhere => [$this->academic => '60'],
            $cancelled => [$this->academic => '60'],
            $deleted   => [$this->academic => '60'],
        ]);

        $this->assertArrayNotHasKey('rows.' . $finished, $out['errors']);
        $this->assertStringContainsString('belum dicatat hadir', $out['errors']['rows.' . $pending]);
        $this->assertStringContainsString('belum dicatat hadir', $out['errors']['rows.' . $absent]);
        $this->assertStringContainsString('tidak ada di sesi ini', $out['errors']['rows.' . $elsewhere]);
        $this->assertStringContainsString('dibatalkan atau dihapus', $out['errors']['rows.' . $cancelled]);
        $this->assertStringContainsString('dibatalkan atau dihapus', $out['errors']['rows.' . $deleted]);
        $this->assertSame(0, $this->rowsIn('test_results'));

        $this->assertSame([], $this->save([$finished => [$this->academic => '60']])['errors'], 'finished may get scores');
    }

    public function testApprovedAndPublishedResultsAreRefusedNotSkipped(): void
    {
        $reg   = $this->seated();
        $other = $this->seated();
        $this->save([$reg => [$this->academic => '70', $this->quran => 'A']]);
        db_connect()->table('test_results')->where('registration_id', $reg)->where('component_id', $this->academic)->update(['status' => TestResultModel::APPROVED]);
        db_connect()->table('test_results')->where('registration_id', $reg)->where('component_id', $this->quran)->update(['status' => TestResultModel::PUBLISHED]);
        $versions = $this->rowsIn('test_result_versions');

        $out = $this->save([$reg => [$this->academic => '71', $this->quran => ''], $other => [$this->academic => '50']]);

        $this->assertStringContainsString('sudah disetujui', $out['errors']['rows.' . $reg . '.' . $this->academic]);
        $this->assertStringContainsString('sudah disetujui', $out['errors']['rows.' . $reg . '.' . $this->quran]);
        $this->assertSame('70.00', $this->stored($reg, $this->academic)['score']);
        $this->assertNull($this->stored($other, $this->academic), 'the whole request fails');
        $this->assertSame($versions, $this->rowsIn('test_result_versions'));

        $this->assertSame([], $this->save([$reg => [$this->academic => '70']])['errors'], 'the same value is not a change');
    }

    public function testNoteIsKeptOnEveryResultOfTheParticipant(): void
    {
        $reg = $this->seated();

        $this->assertStringContainsString('paling sedikit satu nilai', $this->save([$reg => ['note' => 'Pemalu']])['errors']['rows.' . $reg . '.note']);

        $this->save([$reg => [$this->academic => '70', 'note' => 'Pemalu']]);
        $out = $this->save([$reg => [$this->quran => 'A']]);
        $this->assertSame('Pemalu', $this->stored($reg, $this->quran)['note'], 'a new result gets the note');
        $this->assertSame(1, $out['saved']);

        $out = $this->save([$reg => ['note' => 'Percaya diri']]);
        $this->assertSame(0, $out['saved']);
        $this->assertSame(1, $out['notes']);
        $this->assertSame('Percaya diri', $this->stored($reg, $this->academic)['note']);
        $this->assertSame('2', (string) $this->stored($reg, $this->academic)['version']);
        $this->assertSame('Percaya diri', $this->stored($reg, $this->quran)['note']);

        $this->assertArrayHasKey('rows.' . $reg . '.note', $this->save([$reg => ['note' => str_repeat('a', 256)]])['errors']);

        db_connect()->table('test_results')->where('registration_id', $reg)->where('component_id', $this->quran)->update(['status' => TestResultModel::APPROVED]);
        $this->assertStringContainsString('sudah disetujui', $this->save([$reg => ['note' => 'Lain']])['errors']['rows.' . $reg . '.note']);
    }

    public function testSessionMustExistAndBeOfTheCurrentYear(): void
    {
        $old = $this->makeSession(['academic_year' => '2026/2027']);

        try {
            $this->save([], $old);
            $this->fail('expected a refusal');
        } catch (DomainException $e) {
            $this->assertStringContainsString('bukan milik tahun ajaran', $e->getMessage());
        }

        $this->expectException(DomainException::class);
        $this->save([], 999999);
    }

    public function testMalformedRowsAreRefused(): void
    {
        $reg = $this->seated();

        $this->assertArrayHasKey('rows', $this->save(['abc' => [$this->academic => '1']])['errors']);
        $this->assertArrayHasKey('rows', $this->save([$reg => 'x'])['errors']);
        $this->assertArrayHasKey('rows.' . $reg . '.' . $this->academic, $this->save([$reg => [$this->academic => ['score' => ['x']]]])['errors']);
        $this->assertSame(0, $this->rowsIn('test_results'));
    }
}
