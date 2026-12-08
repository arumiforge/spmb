<?php

declare(strict_types=1);

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\MigrationRunner;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;
use Tests\Support\Database\DatabaseSnapshot;

/**
 * The in-place data move of overhaul stage 3 (plan 2.9): a copy of the old demo database (the rows of
 * `php spark spmb:install --demo` before the stage, tests/_support/Pendaftaran/fixtures) is migrated to
 * the latest version. Every applicant becomes a student and a registration with the same id, documents
 * keep their ids, test seats, schedule changes, counters and audit entries point at the new tables, and
 * the old tables are gone.
 *
 * The test builds its own database (old migrations, fixture rows, then the rest), so it forgets the
 * FastDatabase snapshot before and after.
 *
 * @internal
 */
final class PendaftaranMoveMigrationTest extends CIUnitTestCase
{
    /**
     * The first migration of the stage; everything before it is the old schema.
     */
    private const STAGE_START = '2026-12-10-100000';

    private BaseConnection $connection;

    protected function setUp(): void
    {
        parent::setUp();
        DatabaseSnapshot::forget();
        $this->connection = db_connect();
        DatabaseSnapshot::wipe($this->connection);
    }

    protected function tearDown(): void
    {
        DatabaseSnapshot::wipe($this->connection);
        DatabaseSnapshot::forget();
        parent::tearDown();
    }

    private function runner(): MigrationRunner
    {
        $runner = Services::migrations(null, $this->connection, false);
        $runner->setNamespace(null);
        $runner->setSilent(true);

        return $runner;
    }

    /**
     * Runs the migrations before the stage, then loads the old demo rows.
     */
    private function oldDemoDatabase(): void
    {
        $runner = $this->runner();

        foreach ($runner->findMigrations() as $migration) {
            if (strcmp((string) $migration->version, self::STAGE_START) < 0) {
                $runner->force($migration->path, $migration->namespace);
            }
        }

        $sql = (string) file_get_contents(SUPPORTPATH . 'Pendaftaran/fixtures/demo-before-stage3.sql');
        $sql = (string) preg_replace('/^(INSERT\s+IGNORE\s+INTO\s+`)/m', '$1' . $this->connection->DBPrefix, $sql);

        foreach (preg_split('/;\n/', $sql) as $statement) {
            $statement = trim((string) preg_replace('/^--.*$/m', '', $statement));

            if ($statement !== '') {
                $this->connection->query($statement);
            }
        }

        $this->connection->resetDataCache();
    }

    /**
     * @return array<int, array<string, mixed>> rows by id
     */
    private function rows(string $table): array
    {
        $rows = $this->connection->table($table)->orderBy('id', 'ASC')->get()->getResultArray();

        return array_column($rows, null, 'id');
    }

    public function testMigratingACopyOfTheDemoDatabaseMovesEverything(): void
    {
        $this->oldDemoDatabase();

        $applicants  = $this->rows('applicants');
        $waves       = $this->rows('waves');
        $documents   = $this->rows('applicant_documents');
        $assignments = $this->rows('test_assignments');
        $changes     = $this->rows('test_schedule_changes');
        $sessions    = $this->rows('test_sessions');
        $counter     = $this->connection->table('registration_counters')->get()->getRowArray();
        $audit       = array_column($this->connection->table('audit_logs')->select('subject_type, COUNT(*) AS n')->groupBy('subject_type')->get()->getResultArray(), 'n', 'subject_type');

        $this->assertCount(31, $applicants, 'the demo has 31 applicants');
        $this->assertCount(53, $documents);
        $this->assertCount(30, $assignments);
        $this->assertCount(48, $sessions);
        $this->assertCount(31, $changes);

        $this->runner()->latest();
        $this->connection->resetDataCache();

        // Old tables are gone.
        foreach (['applicants', 'waves', 'applicant_documents'] as $table) {
            $this->assertFalse($this->connection->tableExists($table), $table);
        }

        // Every applicant is a student and a registration with the same id, number, wave and status.
        $year          = $this->connection->table('academic_years')->where('code', '2027/2028')->get()->getRowArray();
        $registrations = $this->rows('registrations');
        $students      = $this->rows('students');
        $this->assertSame(array_keys($applicants), array_keys($registrations));
        $this->assertSame(array_keys($applicants), array_keys($students));

        foreach ($applicants as $id => $a) {
            $r = $registrations[$id];
            $this->assertSame([$a['registration_number'], $a['wave_id'], $a['status'], $a['document_status'], $a['access_token_hash']], [$r['registration_number'], $r['wave_id'], $r['status'], $r['document_status'], $r['access_token_hash']], "registration {$id}");
            $this->assertSame((string) $year['id'], (string) $r['academic_year_id']);
            $this->assertSame((string) $id, (string) $r['student_id']);
            $this->assertSame($a['method'] === 'offline' ? 'dibantu' : 'mandiri', $r['method']);
            $this->assertSame($a['previous_school_id'], $r['origin_school_id']);
            $this->assertSame([$a['full_name'], $a['birth_date'], $a['nisn'], $a['village_code']], [$students[$id]['full_name'], $students[$id]['birth_date'], $students[$id]['nisn'], $students[$id]['village_code']]);
        }

        // Guardians from the parents' names; waves keep their ids and get a number and times.
        $this->assertGreaterThanOrEqual(62, $this->connection->table('guardians')->whereIn('relation', ['father', 'mother'])->countAllResults());
        $newWaves = $this->rows('registration_waves');
        $this->assertSame(array_keys($waves), array_keys($newWaves));

        foreach ($waves as $id => $w) {
            $this->assertSame([$w['name'], $w['starts_on'] . ' 00:00:00', $w['ends_on'] . ' 23:59:59'], [$newWaves[$id]['name'], $newWaves[$id]['opens_at'], $newWaves[$id]['closes_at']]);
        }

        $this->assertSame(['1', '2', '3'], array_values(array_column($newWaves, 'number')));

        // Documents: one per child and type with the id of its current row; each stored file is a version.
        $studentDocs = $this->rows('student_documents');
        $current     = [];

        foreach ($documents as $id => $d) {
            $key = $d['applicant_id'] . ':' . $d['document_type_id'];

            if ($d['deleted_at'] === null || ! isset($current[$key])) {
                $current[$key] = $id;
            }
        }

        $this->assertCount(count($current), $studentDocs);
        $this->assertSame(['belum' => 9, 'diterima' => 18, 'diunggah' => 22, 'perlu_diperbaiki' => 4], self::countBy($studentDocs, 'status'));
        $this->assertSame(count(array_filter($documents, static fn (array $d): bool => $d['file_path'] !== null)), $this->connection->table('student_document_versions')->countAllResults());

        foreach ($studentDocs as $id => $d) {
            $this->assertSame((string) $d['registration_id'], (string) $d['student_id']);
            $this->assertArrayHasKey($id, $documents, 'documents keep their ids');
        }

        // Test seats, schedule changes and sessions point at registrations and academic years.
        foreach ($this->rows('test_assignments') as $id => $row) {
            $this->assertSame($assignments[$id]['applicant_id'], $row['registration_id']);
        }

        foreach ($this->rows('test_schedule_changes') as $id => $row) {
            $this->assertSame($changes[$id]['applicant_id'], $row['registration_id']);
        }

        foreach ($this->rows('test_sessions') as $id => $row) {
            $this->assertSame((string) $year['id'], (string) $row['academic_year_id']);
            $this->assertSame($sessions[$id]['wave_id'], $row['wave_id']);
        }

        $seated = count(array_unique(array_column($assignments, 'applicant_id')));
        $this->assertSame($seated, $this->connection->table('registrations')->where('test_status !=', 'unscheduled')->countAllResults());

        // One counter per academic year id, same last number.
        $this->assertSame(['scope' => 'year:' . $year['id'], 'last_number' => $counter['last_number']], array_intersect_key($this->connection->table('registration_counters')->get()->getRowArray(), ['scope' => 1, 'last_number' => 1]));

        // Audit entries follow their subjects.
        $after = array_column($this->connection->table('audit_logs')->select('subject_type, COUNT(*) AS n')->groupBy('subject_type')->get()->getResultArray(), 'n', 'subject_type');
        $this->assertSame($audit['applicants'], $after['registrations']);
        $this->assertSame($audit['applicant_documents'], $after['student_documents']);
        $this->assertSame($audit['waves'], $after['registration_waves']);
        $this->assertArrayNotHasKey('applicants', $after);

        // New rows get ids after the moved ones.
        $this->assertGreaterThan(max(array_keys($applicants)), (int) $this->connection->query('SELECT AUTO_INCREMENT AS n FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$this->connection->prefixTable('registrations')])->getRow()->n);
    }

    public function testTheStageRollsBackToTheOldTables(): void
    {
        $this->oldDemoDatabase();
        $runner = $this->runner();
        $before = $runner->getLastBatch();
        $runner->latest();
        $this->assertTrue($runner->setSilent(false)->regress($before), implode("\n", $runner->getCliMessages()));
        $this->connection->resetDataCache();

        // The old tables come back empty (restore the backup to get the data back, docs/deployment.md).
        foreach (['applicants', 'waves', 'applicant_documents'] as $table) {
            $this->assertTrue($this->connection->tableExists($table), $table);
            $this->assertSame(0, $this->connection->table($table)->countAllResults(), $table);
        }

        foreach (['registrations', 'students', 'registration_waves', 'student_documents', 'academic_years'] as $table) {
            $this->assertFalse($this->connection->tableExists($table), $table);
        }

        $this->assertTrue($this->connection->fieldExists('applicant_id', 'test_assignments'));
        $this->assertTrue($this->connection->fieldExists('academic_year', 'test_sessions'));
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     *
     * @return array<string, int>
     */
    private static function countBy(array $rows, string $column): array
    {
        $counts = array_count_values(array_map('strval', array_column($rows, $column)));
        ksort($counts);

        return $counts;
    }
}
