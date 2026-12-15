<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Tes\Database\Seeds\DemoScoreSeeder;
use Modules\Tes\Models\TestComponentModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Tes\TesFixtures;

/**
 * Demo score data (Seeds\DemoScoreSeeder): the five components of the current year, draft scores only for
 * participants recorded present or finished, and a second run adds nothing.
 *
 * @internal
 */
final class TesDemoScoreSeederTest extends CIUnitTestCase
{
    use FastDatabase;
    use TesFixtures;

    protected $namespace;
    protected $refresh = true;

    private function seed(): void
    {
        (new DemoScoreSeeder(config('Database')))->run();
    }

    public function testComponentsOnlyWithoutAttendance(): void
    {
        $this->makeStaff('admin');
        $session = $this->makeSession();
        $this->makeAssignment((int) $this->makeApplicant()['id'], $session);

        $this->seed();
        $this->seed();

        $rows = model(TestComponentModel::class, false)->forYear($this->currentYearId(), false);
        $this->assertSame(['akademik', 'literasi', 'numerasi', 'baca-quran', 'wawancara'], array_column($rows, 'code'));
        $this->assertSame('2.00', (string) $rows[0]['weight']);
        $this->assertSame(['A', 'B', 'C', 'D'], $rows[3]['grade_options']);
        $this->assertSame(0, db_connect()->table('test_results')->countAllResults());
    }

    public function testDraftsForPresentParticipantsOnce(): void
    {
        $this->makeStaff('admin');
        $session = $this->makeSession();
        $present = (int) $this->makeApplicant()['id'];
        $absent  = (int) $this->makeApplicant()['id'];
        $this->makeAssignment($present, $session, ['status' => 'present']);
        $this->makeAssignment($absent, $session, ['status' => 'absent']);

        $this->seed();
        $this->seed();

        $results = db_connect()->table('test_results')->get()->getResultArray();
        $this->assertCount(5, $results);
        $this->assertSame([$present], array_values(array_unique(array_map('intval', array_column($results, 'registration_id')))));
        $this->assertSame(['draft'], array_values(array_unique(array_column($results, 'status'))));
        $this->assertSame(5, db_connect()->table('test_result_versions')->countAllResults());
    }
}
