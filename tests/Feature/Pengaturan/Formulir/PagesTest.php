<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use App\Modules\Pengaturan\Enums\FormStatus;
use App\Modules\Pengaturan\Forms\FieldCatalogue;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Forms\StandardForm;
use App\Modules\Pengaturan\Models\Flow;
use App\Modules\Pengaturan\Models\FormDefinition;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Inertia\Testing\AssertableInertia;
use Tests\Support\StaffAccounts;

/**
 * The form builder and flow pages (D-228): permission `pengaturan.pendaftaran`, friendly validation, audit rows.
 */
dataset('formulir page routes', [
    'form page' => ['GET', '/pengaturan/formulir'],
    'save draft' => ['PUT', '/pengaturan/formulir/draf'],
    'discard draft' => ['DELETE', '/pengaturan/formulir/draf'],
    'publish' => ['POST', '/pengaturan/formulir/terbitkan'],
    'flow page' => ['GET', '/pengaturan/alur'],
    'save flow' => ['PUT', '/pengaturan/alur'],
]);

beforeEach(function (): void {
    $this->school = school('a');
});

function formulirAdmin(): User
{
    return StaffAccounts::make(SchoolRole::AdminSekolah);
}

/**
 * @return array<string, mixed>
 */
function formulirWithHobby(): array
{
    $definition = StandardForm::definition();
    $definition['steps'][0]['sections'][0]['fields'][] = ['key' => 'hobby', 'custom' => true, 'type' => 'text', 'mode' => 'optional', 'label' => ['id' => 'Hobi']];

    return $definition;
}

it('lets staff with the permission open both pages', function (): void {
    $admin = formulirAdmin();

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/formulir')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pengaturan/Formulir')
            ->where('published.version', 1)
            ->where('draft', null)
            ->where('definition', StandardForm::definition())
            ->has('catalogue', count(FieldCatalogue::all()))
            ->where('customTypes', ['text', 'number', 'choice', 'date', 'yes_no'])
            ->where('t.PengaturanFormulir.form.save_draft', 'Simpan draf'));

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/alur')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pengaturan/Alur')
            ->where('stages', StandardFlow::definition()['stages'])
            ->where('fixed', ['registration', 'announcement']));
});

it('refuses staff without the permission', function (string $method, string $path): void {
    $this->actingAs(StaffAccounts::make(SchoolRole::Panitia), 'web')->json($method, 'http://a.test'.$path)->assertForbidden();
})->with('formulir page routes');

it('sends guests to sign in', function (string $method, string $path): void {
    $this->json($method, 'http://a.test'.$path)->assertUnauthorized();
    $this->call($method, 'http://a.test'.$path)->assertRedirect();
})->with('formulir page routes');

it('saves a draft, shows it, publishes it and audits each step', function (): void {
    $admin = formulirAdmin();

    $response = $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/formulir/draf', ['definition' => formulirWithHobby()]);

    $response->assertRedirect('/pengaturan/formulir');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Draf formulir sudah disimpan.');

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/formulir')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('draft.version', 2)
            ->where('definition.steps.0.sections.0.fields.12.key', 'hobby'));

    $response = $this->actingAs($admin, 'web')->post('http://a.test/pengaturan/formulir/terbitkan');

    $response->assertRedirect('/pengaturan/formulir');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Formulir versi 2 sekarang dipakai.');

    $this->school->makeCurrent();
    $published = FormDefinition::published();

    expect($published?->version)->toBe(2)
        ->and($published?->published_by)->toBe($admin->id)
        ->and(FormDefinition::query()->where('version', 1)->first()?->status)->toBe(FormStatus::Archived)
        ->and(AuditLog::query()->where('auditable_type', (new FormDefinition)->getMorphClass())->where('actor_id', (string) $admin->id)->count())
        ->toBeGreaterThanOrEqual(3);
});

it('publishes changes sent with the publish button in one step', function (): void {
    $this->actingAs(formulirAdmin(), 'web')->post('http://a.test/pengaturan/formulir/terbitkan', ['definition' => formulirWithHobby()])
        ->assertRedirect('/pengaturan/formulir');

    $this->school->makeCurrent();
    expect(FormDefinition::published()?->definition['steps'][0]['sections'][0]['fields'][12]['key'] ?? null)->toBe('hobby')
        ->and(FormDefinition::draft())->toBeNull();
});

it('shows friendly messages for an invalid draft', function (): void {
    $definition = StandardForm::definition();
    $definition['steps'][0]['sections'][0]['fields'][5]['mode'] = 'hidden';

    $this->actingAs(formulirAdmin(), 'web')->putJson('http://a.test/pengaturan/formulir/draf', ['definition' => $definition])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['definition.steps.0.sections.0.fields.5.mode' => '"NIK" tidak bisa dibuat "Disembunyikan".']);

    $this->school->makeCurrent();
    expect(FormDefinition::draft())->toBeNull();
});

it('refuses to publish when there is no draft', function (): void {
    $this->actingAs(formulirAdmin(), 'web')->postJson('http://a.test/pengaturan/formulir/terbitkan')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['definition' => 'Belum ada draf untuk diterbitkan.']);
});

it('discards the draft', function (): void {
    $admin = formulirAdmin();
    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/formulir/draf', ['definition' => formulirWithHobby()]);
    $this->school->makeCurrent();
    $draft = FormDefinition::draft();

    $response = $this->actingAs($admin, 'web')->delete('http://a.test/pengaturan/formulir/draf');

    $response->assertRedirect('/pengaturan/formulir');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Draf sudah dibuang.');

    $this->school->makeCurrent();
    expect(FormDefinition::draft())->toBeNull()
        ->and(AuditLog::query()->where('auditable_id', (string) $draft?->id)->where('auditable_type', $draft?->getMorphClass())->pluck('event')->last())
        ->toBe(AuditEvent::Deleted);
});

it('saves the flow and audits it', function (): void {
    $admin = formulirAdmin();
    $stages = StandardFlow::definition()['stages'];
    $stages[2]['enabled'] = false;

    $response = $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/alur', ['stages' => $stages]);

    $response->assertRedirect('/pengaturan/alur');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Alur pendaftaran sudah disimpan.');

    $this->school->makeCurrent();
    $flow = Flow::query()->firstOrFail();

    expect(StandardFlow::enabled('test'))->toBeFalse()
        ->and(AuditLog::query()->where('auditable_type', $flow->getMorphClass())->where('auditable_id', (string) $flow->id)->where('actor_id', (string) $admin->id)->count())->toBe(1);
});

it('refuses switching the announcement off with a friendly message', function (): void {
    $stages = StandardFlow::definition()['stages'];
    $stages[4]['enabled'] = false;

    $this->actingAs(formulirAdmin(), 'web')->putJson('http://a.test/pengaturan/alur', ['stages' => $stages])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['definition.stages.4.enabled' => 'Tahap "Pengumuman" selalu dipakai dan tidak bisa dimatikan.']);

    $this->school->makeCurrent();
    expect(Flow::query()->count())->toBe(0);
});
