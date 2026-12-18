<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/*
 * Menu wiring of R5: the "Akses dukungan" entry (sistem.keamanan) in the translated "Pengaturan" group.
 */

beforeEach(function (): void {
    $this->withoutVite();
});

/**
 * @param  array<int, array{label: string, items: array<int, array{label: string, url: string}>}>  $menu
 * @return array<string, list<string>>
 */
function profilMenuLabels(array $menu): array
{
    $labels = [];

    foreach ($menu as $group) {
        $labels[$group['label']] = array_map(static fn (array $item): string => $item['label'], $group['items']);
    }

    return $labels;
}

it('shows "Akses dukungan" under "Pengaturan" to a user with sistem.keamanan', function (): void {
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->get('http://a.test/profil')
        ->assertOk()
        ->assertInertia(function (Assert $page): Assert {
            /** @var array<int, array{label: string, items: array<int, array{label: string, url: string}>}> $menu */
            $menu = $page->toArray()['props']['menu'];
            $labels = profilMenuLabels($menu);

            expect($labels)->toHaveKey(__('App.menuGroups.pengaturan'))
                ->and($labels[__('App.menuGroups.pengaturan')])->toContain('Akses dukungan');

            return $page;
        });
});

it('hides "Akses dukungan" without sistem.keamanan', function (): void {
    school('a');

    $this->actingAs(StaffAccounts::make(SchoolRole::Panitia), 'web')->get('http://a.test/profil')
        ->assertOk()
        ->assertInertia(function (Assert $page): Assert {
            /** @var array<int, array{label: string, items: array<int, array{label: string, url: string}>}> $menu */
            $menu = $page->toArray()['props']['menu'];

            expect(array_merge(...array_values(profilMenuLabels($menu))))->not->toContain('Akses dukungan');

            return $page;
        });
});
