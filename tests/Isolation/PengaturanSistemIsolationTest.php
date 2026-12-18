<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Modules\FakeModules;
use Tests\Support\StaffAccounts;

/**
 * The Super Admin settings pages (`/pengaturan/sistem`, `/pengaturan/pdf`, `/pengaturan/modul` and its switch) only
 * read and change the school of the host: a secret, a PDF engine or a module switch of one school never shows on or
 * changes another school.
 */
beforeEach(function (): void {
    FakeModules::register();
});

it('keeps each school\'s technical settings and secrets to itself', function (): void {
    school('b');
    $ownerB = StaffAccounts::make(SchoolRole::SuperAdmin);
    school('a');
    $ownerA = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($ownerA, 'web')->put('http://a.test/pengaturan/sistem', [
        'messages__fonnte_token' => 'token-milik-sekolah-a',
        'documents__image_quality' => 55,
    ])->assertRedirect();
    $this->actingAs($ownerA, 'web')->put('http://a.test/pengaturan/pdf', ['engine_card' => 'mpdf'])->assertRedirect();

    $this->actingAs($ownerB, 'web')->get('http://b.test/pengaturan/sistem')
        ->assertOk()
        ->assertDontSee('token-milik-sekolah-a')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('values.documents__image_quality', 80)
            ->where('groups.2.fields', fn (Collection $fields): bool => $fields->firstWhere('name', 'messages__fonnte_token')['filled'] === false));
    $this->actingAs($ownerB, 'web')->get('http://b.test/pengaturan/pdf')
        ->assertInertia(fn (Assert $page): Assert => $page->where('values.engine_card', 'gotenberg'));

    school('b');
    expect(resolve(SchoolSettings::class)->get('messages.fonnte_token'))->toBeNull()
        ->and(resolve(SchoolSettings::class)->get('pdf.engine.card'))->toBe('gotenberg');

    school('a');
    expect(resolve(SchoolSettings::class)->get('messages.fonnte_token'))->toBe('token-milik-sekolah-a')
        ->and(resolve(SchoolSettings::class)->get('pdf.engine.card'))->toBe('mpdf');
});

it('switches a module only for the school of the host', function (): void {
    school('b');
    $ownerB = StaffAccounts::make(SchoolRole::SuperAdmin);
    school('a');
    $ownerA = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($ownerA, 'web')->put('http://a.test/pengaturan/modul/contoh-satu', ['enabled' => false])->assertRedirect();

    $this->actingAs($ownerB, 'web')->get('http://b.test/pengaturan/modul')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('modules', fn (Collection $modules): bool => $modules->firstWhere('key', 'contoh-satu')['enabled'] === true));

    school('b');
    expect(resolve(ModuleManager::class)->isEnabled('contoh-satu'))->toBeTrue();
    school('a');
    expect(resolve(ModuleManager::class)->isEnabled('contoh-satu'))->toBeFalse();
});
