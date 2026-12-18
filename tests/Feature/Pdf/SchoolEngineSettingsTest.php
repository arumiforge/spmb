<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Pdf\Contracts\EngineSettings;
use App\Pdf\Engine;
use App\Pdf\EngineResolver;
use App\Pdf\PdfContext;
use App\Pdf\Settings\SchoolEngineSettings;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanPeriod;
use App\Platform\Settings\Contracts\PlatformSettings;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\SettingsCatalogue;
use Illuminate\Validation\ValidationException;

function engineSettings(): EngineSettings
{
    return resolve(EngineSettings::class);
}

function planWithEngines(School $school, ?array $engines): void
{
    $plan = Plan::query()->create(['code' => 'uji', 'name' => 'Paket Uji', 'price' => 0, 'period' => PlanPeriod::AcademicYear]);
    $plan->setLimit(PlanLimitKey::PdfEngines, $engines);
    $school->forceFill(['plan_id' => $plan->id])->save();
}

beforeEach(function (): void {
    config([
        'pdf.default_engine' => 'mpdf',
        'pdf.engines' => [],
        'pdf.fallback' => ['mpdf'],
        'pdf.allowed_engines' => ['mpdf'],
        'pdf.gotenberg.url' => 'http://dari-config.test',
        'spmb-settings.env.PDF_GOTENBERG_URL' => null,
    ]);
});

it('is the bound engine settings', function (): void {
    expect(engineSettings())->toBeInstanceOf(SchoolEngineSettings::class);
});

it('reads the catalogue defaults for a school that chose nothing', function (): void {
    school('a');

    foreach (SettingsCatalogue::PDF_DOCUMENTS as $document) {
        expect(engineSettings()->engineFor($document))->toBe(Engine::Gotenberg);
    }

    expect(engineSettings()->fallback())->toBe([Engine::Gotenberg, Engine::Mpdf])
        ->and(engineSettings()->allowedEngines())->toBe(Engine::cases());
});

it('reads the engine of each document type from the school settings', function (string $document): void {
    school('a');
    resolve(SchoolSettings::class)->set('pdf.engine.'.$document, 'browser');

    expect(engineSettings()->engineFor($document))->toBe(Engine::Browser);

    foreach (array_diff(SettingsCatalogue::PDF_DOCUMENTS, [$document]) as $other) {
        expect(engineSettings()->engineFor($other))->toBe(Engine::Gotenberg);
    }
})->with(SettingsCatalogue::PDF_DOCUMENTS);

it('uses config/pdf.php for a document type without its own setting', function (): void {
    school('a');

    expect(engineSettings()->engineFor('sample'))->toBe(Engine::Mpdf);
});

it('reads the fallback order from the school settings', function (): void {
    school('a');
    resolve(SchoolSettings::class)->set('pdf.fallback', ['mpdf', 'gotenberg']);

    expect(engineSettings()->fallback())->toBe([Engine::Mpdf, Engine::Gotenberg]);
});

it('refuses the browser engine as a fallback', function (): void {
    school('a');

    expect(fn () => resolve(SchoolSettings::class)->set('pdf.fallback', ['browser']))
        ->toThrow(ValidationException::class);
});

it('limits the engines to those of the school\'s plan', function (): void {
    $a = school('a');
    planWithEngines($a, ['mpdf', 'browser']);
    resolve(SchoolSettings::class)->set('pdf.engine.card', 'gotenberg');

    expect(engineSettings()->allowedEngines())->toBe([Engine::Mpdf, Engine::Browser])
        ->and(resolve(EngineResolver::class)->chain('card', PdfContext::Download))->toBe([Engine::Mpdf])
        ->and(resolve(EngineResolver::class)->chain('card', PdfContext::Archive))->toBe([Engine::Mpdf]);
});

it('allows every engine when the plan sets no limit', function (): void {
    $a = school('a');
    planWithEngines($a, null);

    expect(engineSettings()->allowedEngines())->toBe(Engine::cases());
});

it('answers for the current school only', function (): void {
    school('a');
    resolve(SchoolSettings::class)->set('pdf.engine.receipt', 'mpdf');
    $b = school('b');
    planWithEngines($b, ['gotenberg']);

    $settings = engineSettings();

    expect($settings->engineFor('receipt'))->toBe(Engine::Gotenberg)
        ->and($settings->allowedEngines())->toBe([Engine::Gotenberg]);

    school('a');

    expect($settings->engineFor('receipt'))->toBe(Engine::Mpdf)
        ->and($settings->allowedEngines())->toBe(Engine::cases());
});

it('uses config/pdf.php outside a school', function (): void {
    School::forgetCurrent();

    expect(engineSettings()->engineFor('card'))->toBe(Engine::Mpdf)
        ->and(engineSettings()->fallback())->toBe([Engine::Mpdf])
        ->and(engineSettings()->allowedEngines())->toBe([Engine::Mpdf]);
});

it('takes the Gotenberg URL from the platform setting, then config/pdf.php', function (): void {
    expect(engineSettings()->gotenbergUrl())->toBe('http://dari-config.test');

    resolve(PlatformSettings::class)->set('platform.pdf.gotenberg_url', 'http://dari-panel.test');
    expect(engineSettings()->gotenbergUrl())->toBe('http://dari-panel.test');
});

it('prefers the environment variable over the stored platform setting', function (): void {
    resolve(PlatformSettings::class)->set('platform.pdf.gotenberg_url', 'http://dari-panel.test');
    config(['spmb-settings.env.PDF_GOTENBERG_URL' => 'http://dari-env.test']);
    app()->forgetScopedInstances(); // a new request reads the environment afresh

    expect(engineSettings()->gotenbergUrl())->toBe('http://dari-env.test');
});

it('leaves Gotenberg unavailable when no URL is set anywhere', function (): void {
    config(['pdf.gotenberg.url' => '']);

    expect(engineSettings()->gotenbergUrl())->toBe('');
});
