<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Models\RegistrationCounter;
use App\Modules\Pendaftaran\Numbering\RegistrationNumberStrategy;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Sleep;

/*
 * Real parallel submits (D-242): forked processes, each with its own PostgreSQL connection, issue numbers in the same
 * scope at the same time while some of their transactions roll back. The committed numbers must be unique and without
 * gaps. A child keeps the parent's sockets open but unused (closing them would end the parent's sessions) and ends with
 * SIGKILL, so no destructor or shutdown handler of the copied application runs.
 */
const NUMBERING_CHILDREN = 4;

const NUMBERING_PER_CHILD = 6;

beforeEach(function (): void {
    school('a');
});

/**
 * Child process: fresh database connections, array cache, wait for the start signal, then issue numbers; every third
 * transaction rolls back after taking its number.
 */
function numberingChild(RegistrationWave $wave, ClassType $classType, string $directory, int $child): never
{
    /** @var list<mixed> $inherited sockets of the parent, kept alive and never used */
    static $inherited = [];

    $lines = [];

    try {
        foreach (array_keys(DB::getConnections()) as $name) {
            $connection = DB::connection($name);
            $inherited[] = $connection->getRawPdo();
            $inherited[] = $connection->getRawReadPdo();
            DB::purge($name);
        }

        config(['cache.default' => 'array']);
        app()->forgetScopedInstances();

        $deadline = microtime(true) + 10;

        while (! is_file($directory.'/start') && microtime(true) < $deadline) {
            Sleep::usleep(1000);
        }

        for ($i = 1; $i <= NUMBERING_PER_CHILD + intdiv(NUMBERING_PER_CHILD, 2); $i++) {
            $rollBack = $i % 3 === 0;

            try {
                DB::connection('tenant')->transaction(function () use ($wave, $classType, $rollBack, &$lines): void {
                    $allocation = resolve(RegistrationNumberStrategy::class)->allocate($wave, $classType);
                    Sleep::usleep(random_int(0, 3000));

                    if ($rollBack) {
                        throw new RuntimeException('rolled back');
                    }

                    $lines[] = $allocation->counter.' '.$allocation->number;
                });
            } catch (RuntimeException $exception) {
                if ($exception->getMessage() !== 'rolled back') {
                    throw $exception;
                }
            }
        }
    } catch (Throwable $exception) {
        $lines[] = 'ERROR '.$exception->getMessage();
    }

    file_put_contents($directory.'/child-'.$child, implode("\n", $lines));
    posix_kill(posix_getpid(), SIGKILL);

    exit(1);
}

it('issues unique, gap-free numbers to parallel submits', function (): void {
    $year = AcademicYear::factory()->current()->forStartYear(2027)->create();
    $wave = RegistrationWave::factory()->for($year, 'academicYear')->create();
    $classType = ClassType::factory()->create(['code' => 1]);
    $wave->load('academicYear');
    $directory = sys_get_temp_dir().'/spmb-numbering-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($directory);

    // The parent's own connections are made before forking, so the children inherit open (unused) sockets.
    DB::connection('tenant')->getPdo();
    $children = [];

    for ($child = 1; $child <= NUMBERING_CHILDREN; $child++) {
        $pid = pcntl_fork();

        if ($pid === -1) {
            $this->fail('Could not fork a child process.');
        }

        if ($pid === 0) {
            numberingChild($wave, $classType, $directory, $child);
        }

        $children[] = $pid;
    }

    touch($directory.'/start');

    foreach ($children as $pid) {
        pcntl_waitpid($pid, $status);
    }

    $lines = [];

    for ($child = 1; $child <= NUMBERING_CHILDREN; $child++) {
        $file = $directory.'/child-'.$child;
        expect(is_file($file))->toBeTrue("child {$child} wrote no result");
        $lines = [...$lines, ...array_filter(explode("\n", (string) file_get_contents($file)))];
    }

    File::deleteDirectory($directory);

    $errors = array_filter($lines, fn (string $line): bool => str_starts_with($line, 'ERROR'));
    $total = NUMBERING_CHILDREN * NUMBERING_PER_CHILD;
    $counters = array_map(fn (string $line): int => (int) explode(' ', $line)[0], $lines);
    $numbers = array_map(fn (string $line): string => explode(' ', $line)[1], $lines);
    sort($counters);

    expect($errors)->toBe([])
        ->and($counters)->toBe(range(1, $total))
        ->and(array_unique($numbers))->toHaveCount($total)
        ->and($numbers)->toContain('PMB-2027-0001', sprintf('PMB-2027-%04d', $total))
        ->and(RegistrationCounter::query()->find('year:'.$year->id)?->last_number)->toBe($total);
});
