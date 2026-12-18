<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pengaturan\Actions\SaveFormDraft;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Forms\StandardForm;
use App\Modules\Pengaturan\Models\Flow;
use App\Modules\Pengaturan\Models\FormDefinition;
use Inertia\Testing\AssertableInertia;
use Tests\Support\StaffAccounts;

/**
 * The form builder and flows (`/pengaturan/formulir`, `/pengaturan/alur`, D-228) never cross schools: drafts, published
 * versions and flows stay in the school's own database, and a Platform Admin session gets nothing (D-165).
 */
dataset('pengaturan formulir routes', [
    'form page' => ['GET', '/pengaturan/formulir'],
    'save draft' => ['PUT', '/pengaturan/formulir/draf'],
    'discard draft' => ['DELETE', '/pengaturan/formulir/draf'],
    'publish' => ['POST', '/pengaturan/formulir/terbitkan'],
    'flow page' => ['GET', '/pengaturan/alur'],
    'save flow' => ['PUT', '/pengaturan/alur'],
]);

/**
 * School A with a draft form and a stored flow; school B with an owner and nothing stored.
 */
function formulirTwoSchools(): User
{
    school('a');
    $definition = StandardForm::definition();
    $definition['steps'][0]['sections'][0]['fields'][] = ['key' => 'only_in_a', 'custom' => true, 'type' => 'text', 'mode' => 'optional', 'label' => ['id' => 'Hanya di A']];
    resolve(SaveFormDraft::class)->handle($definition);
    $stages = StandardFlow::definition()['stages'];
    $stages[3]['enabled'] = true;
    Flow::factory()->create(['definition' => ['stages' => $stages]]);

    school('b');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();

    return $owner;
}

it('shows only the school\'s own form and flow', function (): void {
    $ownerB = formulirTwoSchools();

    $this->actingAs($ownerB, 'web')->get('http://b.test/pengaturan/formulir')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('draft', null)
            ->where('published.version', 1)
            ->where('definition', fn (mixed $definition): bool => ! str_contains((string) json_encode($definition), 'only_in_a')));

    $this->actingAs($ownerB, 'web')->get('http://b.test/pengaturan/alur')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('stages.3.enabled', false));
});

it('changes only the school\'s own form and flow', function (): void {
    $ownerB = formulirTwoSchools();

    $this->actingAs($ownerB, 'web')->delete('http://b.test/pengaturan/formulir/draf')->assertRedirect();
    $this->actingAs($ownerB, 'web')->put('http://b.test/pengaturan/formulir/draf', ['definition' => StandardForm::definition()])->assertRedirect();
    $this->actingAs($ownerB, 'web')->post('http://b.test/pengaturan/formulir/terbitkan')->assertRedirect();
    $this->actingAs($ownerB, 'web')->put('http://b.test/pengaturan/alur', StandardFlow::definition())->assertRedirect();

    school('a');
    expect(FormDefinition::draft()?->version)->toBe(2)
        ->and(FormDefinition::published()?->version)->toBe(1)
        ->and(StandardFlow::enabled('interview'))->toBeTrue();

    school('b');
    expect(FormDefinition::published()?->version)->toBe(2)
        ->and(FormDefinition::draft())->toBeNull()
        ->and(StandardFlow::enabled('interview'))->toBeFalse();
});

it('gives a Platform Admin session nothing on a school host', function (string $method, string $path): void {
    formulirTwoSchools();
    $admin = PlatformUser::factory()->create();

    $this->actingAs($admin, 'platform')->json($method, 'http://a.test'.$path)->assertUnauthorized();
})->with('pengaturan formulir routes');

it('serves no form pages on the central host', function (string $method, string $path): void {
    $admin = PlatformUser::factory()->create();

    $response = $this->actingAs($admin, 'platform')->json($method, 'http://localhost'.$path);

    expect($response->status())->toBeIn([401, 403, 404]);
})->with('pengaturan formulir routes');
