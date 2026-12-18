<?php

declare(strict_types=1);

use App\Modules\Referensi\Exceptions\ReferenceIsReadOnly;
use App\Modules\Referensi\Models\ReferenceModel;
use App\Modules\Referensi\Models\ReferenceSchool;
use App\Modules\Referensi\Models\ReferenceVersion;
use App\Modules\Referensi\Models\Region;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Referensi\Import\ScratchReference;
use Tests\Support\TestEnvironment;

/**
 * @return array<string, array{0: class-string<ReferenceModel>, 1: array<string, mixed>}>
 */
function referenceModels(): array
{
    return [
        'regions' => [Region::class, ['code' => '99', 'parent_code' => null, 'level' => 1, 'name' => 'Contoh', 'search_name' => 'contoh', 'version' => 'test']],
        'schools_reference' => [ReferenceSchool::class, ['name' => 'SD Contoh', 'search_name' => 'sd contoh', 'level' => 'sd', 'source' => 'test', 'version' => 'test']],
        'reference_versions' => [ReferenceVersion::class, ['dataset' => 'contoh', 'version' => 'test', 'imported_at' => '2026-01-01 00:00:00']],
    ];
}

describe('the reference models', function (): void {
    it('refuse every write', function (string $model, array $values): void {
        /** @var class-string<ReferenceModel> $model */
        $table = (new $model)->getTable();
        $existing = (new $model)->newFromBuilder(['id' => 1, ...$values]);
        $refused = static fn (string $operation): array => [ReferenceIsReadOnly::class, "The reference table [{$table}] is read-only for the application ({$operation} refused)."];

        expect(fn () => (new $model)->forceFill($values)->save())->toThrow(...$refused('insert'))
            ->and(fn () => Model::unguarded(static fn (): mixed => $model::query()->create($values)))->toThrow(...$refused('insert'))
            ->and(fn () => $model::query()->forceCreate($values))->toThrow(...$refused('insert'))
            ->and(fn () => $existing->forceFill(['version' => 'changed'])->save())->toThrow(...$refused('update'))
            ->and(fn () => $existing->delete())->toThrow(...$refused('delete'))
            ->and(fn () => $model::query()->insert($values))->toThrow(...$refused('insert'))
            ->and(fn () => $model::query()->insertOrIgnore($values))->toThrow(...$refused('insert'))
            ->and(fn () => $model::query()->upsert($values, ['id']))->toThrow(...$refused('upsert'))
            ->and(fn () => $model::query()->update(['version' => 'changed']))->toThrow(...$refused('update'))
            ->and(fn () => $model::query()->delete())->toThrow(...$refused('delete'));

        expect($model::query()->where('version', 'changed')->exists())->toBeFalse();
    })->with(referenceModels(...));
});

it('lets the application role only read the reference tables', function (): void {
    // Roles are created outside the central test transaction, so the other connections see them.
    $cluster = static fn (): Connection => DB::connection('reference_owner');
    $rights = $cluster()->selectOne('SELECT rolsuper, rolcreaterole FROM pg_roles WHERE rolname = current_user');

    if (! is_object($rights) || (! $rights->rolsuper && ! $rights->rolcreaterole)) {
        $this->markTestSkipped('The database user may not create roles here (it may in CI): the grants are checked there.');
    }

    $role = TestEnvironment::worker().'_app_ro';
    $scratch = new ScratchReference('refrole');
    $original = config('database.app_role');
    $default = DB::getDefaultConnection();

    $cluster()->statement(sprintf('DROP ROLE IF EXISTS "%s"', $role));
    $cluster()->statement(sprintf('CREATE ROLE "%s" NOLOGIN', $role));
    $scratch->create();

    try {
        $owner = DB::connection('reference_owner');
        $owner->table('regions')->insert(referenceModels()['regions'][1]);

        // Run the grants of the migration for the temporary role, as the migrator does (on the reference connection).
        config(['database.app_role' => $role]);
        DB::setDefaultConnection('reference_owner');
        (require database_path('migrations/reference/2027_01_06_010400_make_reference_read_only_for_the_app.php'))->up();
        DB::setDefaultConnection($default);

        $asApp = static function (Connection $db, string $role, string $sql): mixed {
            $db->beginTransaction();

            try {
                $db->statement(sprintf('SET LOCAL ROLE "%s"', $role));

                return $db->select($sql);
            } finally {
                $db->rollBack();
            }
        };

        foreach (['regions', 'schools_reference', 'reference_versions'] as $table) {
            expect($asApp($owner, $role, "SELECT count(*) AS total FROM {$table}"))->toHaveCount(1);
        }

        foreach ([
            "INSERT INTO regions (code, level, name, search_name, version) VALUES ('98', 1, 'Contoh', 'contoh', 'test')",
            "UPDATE regions SET version = 'changed'",
            'DELETE FROM regions',
            "INSERT INTO reference_versions (dataset, version, imported_at) VALUES ('contoh', 'test', now())",
            "UPDATE schools_reference SET version = 'changed'",
            'DELETE FROM schools_reference',
            'TRUNCATE reference_versions',
        ] as $sql) {
            expect(fn (): array => $asApp($owner, $role, $sql))->toThrow(QueryException::class, 'permission denied');
        }

        expect($owner->table('regions')->pluck('version')->all())->toBe(['test']);
    } finally {
        DB::setDefaultConnection($default);
        config(['database.app_role' => $original]);
        // Dropping the database removes the role's grants there; the role owns nothing else.
        $scratch->drop();
        $cluster()->statement(sprintf('DROP ROLE IF EXISTS "%s"', $role));
    }
});
