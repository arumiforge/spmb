<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Asisten\Support\UsageLimiter;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanPeriod;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Asisten\FakeAiConnector;

require_once __DIR__.'/Support.php';

/** Settings of Tanya Asisten for staff (`/admin/asisten`, D-110). No test calls a real AI service. */
const ASISTEN_URL = 'http://a.test/admin/asisten';

beforeEach(function (): void {
    $this->school = school('a');
    $this->admin = asistenStaff();
});

function asistenPlan(int $limit): void
{
    $plan = Plan::query()->create(['code' => 'uji', 'name' => 'Uji', 'price' => 0, 'period' => PlanPeriod::AcademicYear]);
    $plan->setLimit(PlanLimitKey::AiAnswersPerDay, $limit);
    test()->school->forceFill(['plan_id' => $plan->id])->save();
}

it('shows the settings and the built-in choices, without AI for staff who may not change it', function (): void {
    $this->actingAs($this->admin, 'web')->get(ASISTEN_URL)->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Asisten/Pengaturan')
            ->where('abilities', ['ai' => false])
            ->where('ai', null)
            ->missing('values.ai_enabled')
            ->where('values.widget_enabled', false)
            ->where('builtIn', true)
            ->where('maxChoices', 8)
            ->count('choices', 6)
            ->where('picture.url', null)
            ->where('builtInGreeting', __('Asisten.greeting', [], 'id'))
            ->etc());
});

it('saves the settings with one audit entry per changed setting', function (): void {
    $input = [
        'widget_enabled' => true,
        'greeting' => ['id' => 'Halo, ada yang bisa kami bantu?', 'en' => 'Hello!', 'ar' => ''],
        'visitor_daily_limit' => 5,
    ];
    $this->actingAs($this->admin, 'web')->from(ASISTEN_URL)->put(ASISTEN_URL.'/pengaturan', $input)->assertRedirect(ASISTEN_URL)->assertSessionHasNoErrors();

    expect(asistenSetting('asisten.widget_enabled'))->toBeTrue()
        ->and(asistenSetting('asisten.greeting'))->toMatchArray(['id' => 'Halo, ada yang bisa kami bantu?', 'en' => 'Hello!'])
        ->and(asistenSetting('asisten.visitor_daily_limit'))->toBe(5)
        ->and(asistenAudits('asisten.widget_enabled'))->toBe(1)
        ->and(asistenAudits('asisten.retention_days'))->toBe(0);

    $this->actingAs($this->admin, 'web')->put(ASISTEN_URL.'/pengaturan', [...$input, 'visitor_daily_limit' => 6]);
    expect(asistenAudits('asisten.widget_enabled'))->toBe(1)->and(asistenAudits('asisten.visitor_daily_limit'))->toBe(2);
});

it('refuses values outside the limits', function (string $field, mixed $value, string $error): void {
    $this->actingAs($this->admin, 'web')->putJson(ASISTEN_URL.'/pengaturan', [$field => $value])
        ->assertUnprocessable()->assertJsonValidationErrors([$error]);
})->with([
    'a long greeting' => ['greeting', ['id' => str_repeat('a', 301)], 'greeting.id'],
    'a long Arabic greeting' => ['greeting', ['id' => 'Halo', 'ar' => str_repeat('a', 301)], 'greeting.ar'],
    'too many answers' => ['visitor_daily_limit', 101, 'visitor_daily_limit'],
    'no answers' => ['visitor_daily_limit', 0, 'visitor_daily_limit'],
    'kept too short' => ['retention_days', 6, 'retention_days'],
    'kept too long' => ['retention_days', 731, 'retention_days'],
]);

it('lets only staff with the permission for AI switch it', function (): void {
    $this->actingAs($this->admin, 'web')->put(ASISTEN_URL.'/pengaturan', ['widget_enabled' => true, 'ai_enabled' => true])->assertForbidden();
    expect(asistenSetting('asisten.ai_enabled'))->toBeFalse()->and(asistenSetting('asisten.widget_enabled'))->toBeFalse();

    $this->actingAs(asistenStaff(SchoolRole::SuperAdmin), 'web')->put(ASISTEN_URL.'/pengaturan', ['ai_enabled' => true])->assertRedirect();
    expect(asistenSetting('asisten.ai_enabled'))->toBeTrue()->and(asistenAudits('asisten.ai_enabled'))->toBe(1);
});

it('says what the plan allows, what is used today and whether AI answers work', function (?int $plan, bool $prepared, array $expected): void {
    if ($plan !== null) {
        asistenPlan($plan);
    }

    $fake = $prepared ? FakeAiConnector::on('Utama') : null;
    $super = asistenStaff(SchoolRole::SuperAdmin);
    $this->school->makeCurrent();
    DB::connection('tenant')->table('asisten_usage')->insert(['date' => now('Asia/Jakarta')->toDateString(), 'visitor' => UsageLimiter::SITE, 'ai_count' => 3]);

    $this->actingAs($super, 'web')->get(ASISTEN_URL)->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('abilities', ['ai' => true])->where('ai', $expected)->where('values.ai_enabled', false)->etc());
    expect($fake->calls ?? [])->toBe([]);
})->with([
    'plan with AI, prepared' => [50, true, ['limit' => 50, 'used' => 3, 'ready' => true]],
    'plan with AI, not prepared' => [50, false, ['limit' => 50, 'used' => 3, 'ready' => false]],
    'plan without AI' => [0, true, ['limit' => 0, 'used' => 3, 'ready' => true]],
    'no plan' => [null, true, ['limit' => 300, 'used' => 3, 'ready' => true]],
]);

it('stores, replaces and removes the picture', function (): void {
    Storage::fake('school');
    $upload = fn () => $this->actingAs($this->admin, 'web')->post(ASISTEN_URL.'/gambar', ['file' => UploadedFile::fake()->image('maskot.png', 80, 80)])->assertRedirect()->assertSessionHasNoErrors();

    $upload();
    $first = asistenSetting('asisten.picture');
    expect($first)->toBeString()->toStartWith('branding/asisten-');
    Storage::disk('school')->assertExists($first);

    $upload();
    $second = asistenSetting('asisten.picture');
    expect($second)->not->toBe($first);
    Storage::disk('school')->assertMissing($first)->assertExists($second);

    $this->actingAs($this->admin, 'web')->get(ASISTEN_URL)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->whereType('picture.url', 'string')->etc());

    $this->actingAs($this->admin, 'web')->delete(ASISTEN_URL.'/gambar')->assertRedirect();
    Storage::disk('school')->assertMissing($second);
    expect(asistenSetting('asisten.picture'))->toBeEmpty();
});

it('refuses files that are no picture or too large', function (UploadedFile $file): void {
    Storage::fake('school');
    $this->actingAs($this->admin, 'web')->post(ASISTEN_URL.'/gambar', ['file' => $file], ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors(['file']);
    expect(asistenSetting('asisten.picture'))->toBeEmpty()->and(Storage::disk('school')->allFiles())->toBe([]);
})->with([
    'a document' => fn (): UploadedFile => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf'),
    'a drawing with code' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('gambar.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>'),
    'a web page named as a picture' => function (): UploadedFile {
        // A real file, so its contents are looked at and not only its name.
        $path = (string) tempnam(sys_get_temp_dir(), 'asisten');
        file_put_contents($path, '<html><body>x</body></html>');

        return new UploadedFile($path, 'gambar.png', 'image/png', null, true);
    },
    'a large picture' => fn (): UploadedFile => UploadedFile::fake()->image('besar.png', 20, 20)->size(20 * 1024),
]);
