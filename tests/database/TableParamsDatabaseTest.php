<?php

declare(strict_types=1);

use App\Libraries\DataTable\TableParams;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use Tests\Support\Database\FastDatabase;

/**
 * TableParams against MySQL: filters, search, sort, page counts and models (soft deletes, entities).
 *
 * @internal
 */
final class TableParamsDatabaseTest extends CIUnitTestCase
{
    use FastDatabase;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();

        $rows = [];

        foreach (range(1, 12) as $i) {
            $rows[] = [
                'username'   => sprintf('tp%02d', $i),
                'full_name'  => $i <= 3 ? "Siti Aminah {$i}" : "Budi {$i}",
                'active'     => $i % 2,
                'created_at' => sprintf('2026-01-%02d 08:00:00', $i),
                'updated_at' => sprintf('2026-01-%02d 08:00:00', $i),
                'deleted_at' => $i === 12 ? '2026-02-01 08:00:00' : null,
            ];
        }
        $rows[] = ['username' => 'tp_100%', 'full_name' => 'Persen 100%', 'active' => 1, 'created_at' => '2026-01-20 08:00:00', 'updated_at' => '2026-01-20 08:00:00', 'deleted_at' => null];
        $this->db->table('users')->insertBatch($rows);
    }

    private function table(array $query): TableParams
    {
        return TableParams::make()
            ->sortable(['nama' => 'users.full_name', 'dibuat' => 'users.created_at'], default: '-dibuat')
            ->searchable(['users.full_name', 'users.username'])
            ->filter('status', 'users.active', ['aktif' => 1, 'nonaktif' => 0])
            ->perPage([5, 10], 5)
            ->tiebreaker('users.id')
            ->fromQuery($query);
    }

    private function builder(): BaseBuilder
    {
        return $this->db->table('users')->select('users.username, users.full_name')->like('users.username', 'tp', 'after');
    }

    public function testPagesAndDefaultSort(): void
    {
        $result = $this->table(['page' => '2'])->paginate($this->builder());

        $this->assertSame(['tp08', 'tp07', 'tp06', 'tp05', 'tp04'], array_column($result['data'], 'username'));
        $this->assertSame(13, $result['meta']['total']);
        $this->assertSame(3, $result['meta']['lastPage']);
        $this->assertSame(2, $result['meta']['page']);
    }

    public function testFilterSearchAndSortTogether(): void
    {
        $result = $this->table(['q' => 'aminah siti', 'filter' => ['status' => 'aktif'], 'sort' => 'nama'])
            ->paginate($this->builder(), static fn (array $row): string => $row['full_name']);

        $this->assertSame(['Siti Aminah 1', 'Siti Aminah 3'], $result['data']);
        $this->assertSame(2, $result['meta']['total']);
    }

    public function testWildcardsInTheSearchMatchLiterally(): void
    {
        $this->assertSame(['tp_100%'], array_column($this->table(['q' => '100%'])->paginate($this->builder())['data'], 'username'));
        $this->assertSame(0, $this->table(['q' => '%'])->paginate($this->builder()->where('users.username !=', 'tp_100%'))['meta']['total']);
    }

    public function testPageBeyondTheEndShowsTheLastPage(): void
    {
        $result = $this->table(['page' => '99', 'per_page' => '10'])->paginate($this->builder());

        $this->assertSame(2, $result['meta']['page']);
        $this->assertCount(3, $result['data']);
    }

    public function testModelsKeepSoftDeletesAndReturnEntities(): void
    {
        $model  = model(UserModel::class)->like('users.username', 'tp', 'after');
        $result = $this->table(['per_page' => '10', 'sort' => 'nama'])
            ->paginate($model, static fn (User $user): string => (string) $user->username);

        $this->assertSame(12, $result['meta']['total']);
        $this->assertNotContains('tp12', $result['data']);
        $this->assertSame('tp10', $result['data'][0]); // "Budi 10" sorts before "Budi 4"
    }
}
