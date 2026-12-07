<?php

declare(strict_types=1);

use App\Libraries\DataTable\TableParams;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Query-string parsing and SQL building of the DataTable helper: whitelists and safe fallbacks.
 *
 * @internal
 */
final class TableParamsTest extends CIUnitTestCase
{
    private function table(): TableParams
    {
        return TableParams::make()
            ->sortable(['nama' => 'users.full_name', 'dibuat' => 'users.created_at'], default: '-dibuat')
            ->searchable(['users.full_name', 'users.username'])
            ->filter('status', 'users.active', ['aktif' => 1, 'nonaktif' => 0])
            ->filter('jenis', 'users.status', ['a', 'b']);
    }

    public function testDefaultsWithoutQuery(): void
    {
        $table = $this->table()->fromQuery([]);

        $this->assertSame(1, $table->page());
        $this->assertSame(25, $table->perPageValue());
        $this->assertSame('-dibuat', $table->sort());
        $this->assertSame('', $table->search());
        $this->assertSame([], $table->filters());
    }

    public function testValidValuesAreRead(): void
    {
        $table = $this->table()->fromQuery([
            'page'     => '3',
            'per_page' => '50',
            'sort'     => 'nama',
            'q'        => "  Siti \t Aminah ",
            'filter'   => ['status' => 'nonaktif', 'jenis' => 'b'],
        ]);

        $this->assertSame(3, $table->page());
        $this->assertSame(50, $table->perPageValue());
        $this->assertSame('nama', $table->sort());
        $this->assertSame('Siti Aminah', $table->search());
        $this->assertSame(['status' => 'nonaktif', 'jenis' => 'b'], $table->filters());
    }

    /**
     * @param array<string, mixed> $query
     */
    #[DataProvider('provideBadInputFallsBackToDefaults')]
    public function testBadInputFallsBackToDefaults(array $query): void
    {
        $table = $this->table()->fromQuery($query);

        $this->assertSame(1, $table->page());
        $this->assertSame(25, $table->perPageValue());
        $this->assertSame('-dibuat', $table->sort());
        $this->assertSame('', $table->search());
        $this->assertSame([], $table->filters());
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function provideBadInputFallsBackToDefaults(): iterable
    {
        yield 'negative page and odd size' => [['page' => '-2', 'per_page' => '7']];

        yield 'text page and huge size' => [['page' => 'abc', 'per_page' => '100000']];

        yield 'array values' => [['page' => ['1'], 'per_page' => ['25'], 'sort' => ['nama'], 'q' => ['x'], 'filter' => 'status']];

        yield 'unknown sort column (injection)' => [['sort' => 'full_name; DROP TABLE users']];

        yield 'double minus' => [['sort' => '--nama']];

        yield 'unknown filter value and key' => [['filter' => ['status' => "1' OR '1'='1", 'role' => 'admin']]];
    }

    public function testSearchIsShortenedAndIgnoredWithoutSearchableColumns(): void
    {
        $long = str_repeat('a', 300);
        $this->assertSame(TableParams::MAX_SEARCH_LENGTH, mb_strlen($this->table()->fromQuery(['q' => $long])->search()));
        $this->assertSame('', TableParams::make()->fromQuery(['q' => 'siti'])->search());
    }

    public function testCustomPageSizes(): void
    {
        $table = TableParams::make()->perPage([20, 10, 20, 0], 20);

        $this->assertSame(20, $table->fromQuery([])->perPageValue());
        $this->assertSame(10, $table->fromQuery(['per_page' => '10'])->perPageValue());
        $this->assertSame(20, $table->fromQuery(['per_page' => '25'])->perPageValue());
        $this->assertSame([10, 20], $table->meta(0)['perPageOptions']);
    }

    public function testFromRequestReadsTheQueryString(): void
    {
        $request = Services::incomingrequest(null, false);
        $request->setGlobal('get', ['page' => '2', 'sort' => '-nama', 'filter' => ['status' => 'aktif']]);

        $table = $this->table()->fromRequest($request);

        $this->assertSame(2, $table->page());
        $this->assertSame('-nama', $table->sort());
        $this->assertSame(['status' => 'aktif'], $table->filters());
    }

    public function testSqlUsesOnlyWhitelistedColumnsAndEscapesValues(): void
    {
        $db    = db_connect();
        $table = $this->table()->tiebreaker('users.id')->fromQuery([
            'sort'   => '-nama',
            'q'      => "50%_x' OR 1=1 --",
            'filter' => ['status' => 'aktif'],
        ]);
        $builder = $db->table('users');
        $table->applySort($table->applyWhere($builder));
        $sql = str_replace($db->DBPrefix, '', $builder->getCompiledSelect());

        $this->assertStringContainsString('`users`.`active` = 1', $sql);
        $this->assertStringContainsString('ORDER BY `users`.`full_name` DESC, `users`.`id` DESC', $sql);
        // The quote is escaped by the binding, the wildcards by TableParams: they match literally.
        $this->assertStringContainsString("LIKE '%50!%!_x\\'%' ESCAPE '!'", $sql);
        $this->assertStringNotContainsString('DROP', $sql);
    }

    public function testMetaShape(): void
    {
        $meta = $this->table()->fromQuery(['page' => '9', 'filter' => ['status' => 'aktif']])->meta(60);

        $this->assertSame(3, $meta['page']);
        $this->assertSame(3, $meta['lastPage']);
        $this->assertSame(60, $meta['total']);
        $this->assertSame(['nama', 'dibuat'], $meta['sortable']);
        $this->assertSame(['status' => 'aktif'], (array) $meta['filters']);
        $this->assertSame('{}', json_encode($this->table()->fromQuery([])->meta(0)['filters']));
    }
}
