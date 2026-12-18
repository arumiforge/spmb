<?php

declare(strict_types=1);

use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanPeriod;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->withoutVite();
});

it('serves the home page in Indonesian, English and Arabic', function (string $path, string $locale, string $dir): void {
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);

    $this->get('http://a.test'.$path)
        ->assertOk()
        ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'"', false)
        ->assertSee('hreflang="ar"', false)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Demo/Beranda', shouldExist: false)
            ->where('locale', $locale)
            ->where('dir', $dir)
            ->where('languages.0.code', 'id')
            ->where('languages.0.url', '/')
            ->where('languages.1.url', '/en')
            ->where('languages.2.url', '/ar')
            ->where('languages.2.dir', 'rtl')
            ->etc());
})->with([
    'Indonesian' => ['/', 'id', 'ltr'],
    'English' => ['/en', 'en', 'ltr'],
    'Arabic' => ['/ar', 'ar', 'rtl'],
]);

it('names the routes of a public page per language', function (): void {
    expect(Route::has(['beranda', 'en.beranda', 'ar.beranda']))->toBeTrue()
        ->and(route('en.beranda', [], false))->toBe('/en')
        ->and(route('ar.beranda', [], false))->toBe('/ar');
});

it('sends a language that is not on to the Indonesian page', function (): void {
    school('a', makeCurrent: false);

    // `xx` stands in for a language that is not known at all.
    Route::middleware(['school', 'locale:id'])->get('/coba', fn (): string => 'id')->name('coba');
    Route::middleware(['school', 'locale:xx'])->get('/xx/coba', fn (): string => 'xx')->name('en.coba');
    Route::getRoutes()->refreshNameLookups();

    $this->get('http://a.test/xx/coba')->assertRedirect('http://a.test/coba');
});

it('never mixes English into an Indonesian page', function (): void {
    schoolSetting('a', 'school.languages', ['id', 'en']);
    resolve('translator')->setFallback('en');

    $t = $this->get('http://a.test/')->inertiaProps('t');
    $en = $this->get('http://a.test/en')->inertiaProps('t');

    expect($t)->not->toBe($en)
        ->and($t['App'])->toBe(require lang_path('id/App.php'));
});

it('offers only the languages the school switched on', function (): void {
    schoolSetting('a', 'school.languages', ['id', 'ar']);

    $this->get('http://a.test/en')->assertRedirect('http://a.test');
    $this->get('http://a.test/ar')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('languages', 2)
            ->where('languages.0.code', 'id')
            ->where('languages.1.code', 'ar')
            ->etc());
});

it('keeps a language the school\'s plan does not include switched off', function (): void {
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);
    $plan = Plan::query()->create(['code' => 'uji', 'name' => 'Paket Uji', 'price' => 0, 'period' => PlanPeriod::AcademicYear]);
    $plan->setLimit(PlanLimitKey::Languages, ['id', 'en']);
    school('a', makeCurrent: false)->forceFill(['plan_id' => $plan->id])->save();

    $this->get('http://a.test/ar')->assertRedirect('http://a.test');
    $this->get('http://a.test/en')->assertOk()->assertInertia(fn (Assert $page): Assert => $page->has('languages', 2)->etc());
});

it('offers Indonesian only by default', function (): void {
    school('a', makeCurrent: false);

    $this->get('http://a.test/en')->assertRedirect('http://a.test');
    $this->get('http://a.test/')->assertOk()->assertInertia(fn (Assert $page): Assert => $page->has('languages', 1)->etc());
});
