<?php

declare(strict_types=1);

namespace Modules\Tes\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;
use DomainException;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Tes\Models\TestAssignmentModel;
use Modules\Tes\Models\TestComponentModel;
use Modules\Tes\Models\TestResultModel;
use Modules\Tes\Services\ScoreEntry;

/**
 * Demo score components for the current academic year (development only, called by the Tes DemoSeeder):
 * Akademik, Literasi and Numerasi as scores from 0 to 100 (weights 2, 1, 1), Baca Al-Qur'an (A–D) and
 * Wawancara (A–C) as grades. When the demo already has participants recorded present or finished, a few of
 * them get draft scores through ScoreEntry. Idempotent: components are matched by code and scores are only
 * added to participants who have none.
 */
class DemoScoreSeeder extends Seeder
{
    /**
     * @var list<array{code: string, name: string, kind: string, min_score: ?string, max_score: ?string, weight: ?string, grade_options: ?list<string>}>
     */
    public const COMPONENTS = [
        ['code' => 'akademik', 'name' => 'Akademik', 'kind' => 'score', 'min_score' => '0', 'max_score' => '100', 'weight' => '2', 'grade_options' => null],
        ['code' => 'literasi', 'name' => 'Literasi', 'kind' => 'score', 'min_score' => '0', 'max_score' => '100', 'weight' => '1', 'grade_options' => null],
        ['code' => 'numerasi', 'name' => 'Numerasi', 'kind' => 'score', 'min_score' => '0', 'max_score' => '100', 'weight' => '1', 'grade_options' => null],
        ['code' => 'baca-quran', 'name' => "Baca Al-Qur'an", 'kind' => 'grade', 'min_score' => null, 'max_score' => null, 'weight' => null, 'grade_options' => ['A', 'B', 'C', 'D']],
        ['code' => 'wawancara', 'name' => 'Wawancara', 'kind' => 'grade', 'min_score' => null, 'max_score' => null, 'weight' => null, 'grade_options' => ['A', 'B', 'C']],
    ];

    /**
     * Participants who get demo drafts at most.
     */
    private const DRAFTS = 8;

    public function run(): void
    {
        $yearId     = model(AcademicYearModel::class, false)->currentId();
        $components = array_filter(
            $this->components($yearId),
            static fn (array $row): bool => (int) $row['is_active'] === 1,
        );

        $this->drafts($yearId, $components);
    }

    /**
     * Adds the missing components; returns all five by code.
     *
     * @return array<string, array<string, mixed>>
     */
    private function components(int $yearId): array
    {
        $model  = model(TestComponentModel::class);
        $byCode = [];

        foreach ($model->forYear($yearId, false) as $row) {
            $byCode[(string) $row['code']] = $row;
        }

        foreach (self::COMPONENTS as $component) {
            if (isset($byCode[$component['code']])) {
                continue;
            }

            $id = $model->insert([
                'academic_year_id' => $yearId,
                'code'             => $component['code'],
                'name'             => $component['name'],
                'kind'             => $component['kind'],
                'min_score'        => $component['min_score'],
                'max_score'        => $component['max_score'],
                'weight'           => $component['weight'],
                'grade_options'    => $component['grade_options'] === null ? null : json_encode($component['grade_options']),
                'sort_order'       => $model->nextSortOrder($yearId),
                'is_active'        => 1,
            ]);

            $byCode[$component['code']] = TestComponentModel::decode((array) $model->find($id));
        }

        return $byCode;
    }

    /**
     * Draft scores for a few participants recorded present or finished who have no score yet.
     *
     * @param array<string, array<string, mixed>> $components by code
     */
    private function drafts(int $yearId, array $components): void
    {
        $seats = $this->db->table('test_assignments a')
            ->select('a.registration_id, a.session_id')
            ->join('test_sessions s', 's.id = a.session_id')
            ->join('registrations r', 'r.id = a.registration_id')
            ->where('s.academic_year_id', $yearId)
            ->whereIn('a.status', [TestAssignmentModel::PRESENT, TestAssignmentModel::FINISHED])
            ->where('r.status <>', 'cancelled')
            ->where('r.deleted_at', null)
            ->orderBy('a.session_id', 'ASC')
            ->orderBy('a.registration_id', 'ASC')
            ->get()
            ->getResultArray();

        if ($seats === []) {
            return;
        }

        $scored    = model(TestResultModel::class, false)->forRegistrations(array_map('intval', array_column($seats, 'registration_id')));
        $staff     = $this->db->table('users')->select('id')->orderBy('id', 'ASC')->get(1)->getRowArray();
        $grades    = ['A', 'B', 'B', 'C'];
        $bySession = [];
        $added     = 0;

        foreach ($seats as $index => $seat) {
            $regId = (int) $seat['registration_id'];

            if ($added >= self::DRAFTS || ($scored[$regId] ?? []) !== []) {
                continue;
            }

            $values = [];

            foreach ($components as $component) {
                $values[(string) $component['id']] = $component['kind'] === TestComponentModel::SCORE
                    ? ['score' => (string) (60 + (($regId * 7 + (int) $component['id'] * 13) % 40))]
                    : ['grade' => $grades[($regId + $index) % count($grades)]];
            }

            $bySession[(int) $seat['session_id']][(string) $regId] = $values;
            $added++;
        }

        $saved = 0;

        foreach ($bySession as $sessionId => $rows) {
            try {
                $result = (new ScoreEntry($this->db))->saveDrafts($sessionId, $rows, (int) ($staff['id'] ?? 0));
                $saved += $result['errors'] === [] ? $result['saved'] : 0;
            } catch (DomainException) {
                // Demo data only: skip a session that does not take scores.
            }
        }

        if (is_cli() && $saved > 0) {
            CLI::write('  Nilai tes: ' . $saved . ' nilai contoh tersimpan sebagai draf.');
        }
    }
}
