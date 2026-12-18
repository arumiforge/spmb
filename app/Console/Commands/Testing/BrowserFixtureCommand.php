<?php

declare(strict_types=1);

namespace App\Console\Commands\Testing;

use App\Central\Models\School;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use JsonException;

/**
 * TESTING ONLY: creates test data for a browser spec (D-210). `{fixture}` names a class
 * `Tests\Browser\Fixtures\<Studly>` that implements BrowserFixture; it runs inside the school `--school=<slug>`
 * (or on the central host without it) and its result is printed as one JSON line for the spec to read.
 *
 * Refuses to run unless APP_ENV is `testing`; the test classes are only autoloaded with Composer's dev autoload.
 */
#[Signature('spmb:testing:fixture {fixture : Fixture name, e.g. demo-schools} {--school= : Slug of the school to run in} {--data= : JSON object passed to the fixture (default: empty)}')]
#[Description('TESTING ONLY: create test data for a browser spec and print it as JSON')]
final class BrowserFixtureCommand extends Command
{
    public const string NAMESPACE = 'Tests\\Browser\\Fixtures\\';

    public function handle(): int
    {
        if (! app()->environment('testing')) {
            $this->error('spmb:testing:fixture runs only with APP_ENV=testing.');

            return self::FAILURE;
        }

        $name = (string) $this->argument('fixture');

        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $name) !== 1) {
            $this->error("Invalid fixture name [{$name}]: use lower case words with dashes.");

            return self::FAILURE;
        }

        $class = self::NAMESPACE.Str::studly($name);

        if (! class_exists($class) || ! is_subclass_of($class, BrowserFixture::class)) {
            $this->error("Unknown fixture [{$name}]: expected a class {$class} implementing ".BrowserFixture::class.'.');

            return self::FAILURE;
        }

        try {
            $json = $this->option('data');
            $data = json_decode(is_string($json) && $json !== '' ? $json : '{}', true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->error('Invalid --data JSON: '.$exception->getMessage());

            return self::FAILURE;
        }

        if (! is_array($data)) {
            $this->error('--data must be a JSON object.');

            return self::FAILURE;
        }

        /** @var array<string, mixed> $data */
        /** @var BrowserFixture $fixture */
        $fixture = resolve($class);
        $slug = $this->option('school');

        if (is_string($slug) && $slug !== '') {
            $school = School::query()->where('slug', $slug)->first();

            if (! $school instanceof School) {
                $this->error("Unknown school [{$slug}].");

                return self::FAILURE;
            }

            /** @var array<array-key, mixed> $result */
            $result = $school->execute(fn (): array => $fixture($data));
        } else {
            $result = $fixture($data);
        }

        $this->line(json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
