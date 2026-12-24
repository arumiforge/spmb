<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Platform\Modules\ModuleManager;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/Support.php';

/** Who may open the staff pages of the website (D-264): `situs.kelola`, with the Situs module on. */
dataset('situs admin pages', [
    'questions' => ['/admin/situs/tanya-jawab', 'Situs/Staff/TanyaJawab'],
    'news items' => ['/admin/situs/berita-singkat', 'Situs/Staff/BeritaSingkat'],
    'popup' => ['/admin/situs/popup', 'Situs/Staff/Popup'],
]);

beforeEach(function (): void {
    School::forgetCurrent();
});

it('opens for the school admin on every preset', function (string $path, string $component): void {
    foreach (['umum', 'demo'] as $preset) {
        situsAdmin($this, $preset)->get('http://a.test'.$path)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component($component)
                ->has('title')
                ->has('description')
                ->where('breadcrumbs.0.label', 'Website'));
    }
})->with('situs admin pages');

it('refuses staff without the permission', function (string $path): void {
    foreach ([SchoolRole::Panitia, SchoolRole::Pimpinan] as $role) {
        situsAdmin($this, role: $role)->get('http://a.test'.$path)->assertForbidden();
    }
})->with('situs admin pages');

it('opens for another role that was given the permission', function (string $path): void {
    formSchool('a', 'umum');
    $user = StaffAccounts::make([], ['situs.kelola']);
    School::forgetCurrent();

    $this->actingAs($user, 'web')->get('http://a.test'.$path)->assertOk();
})->with('situs admin pages');

it('sends a guest to the sign-in page', function (string $path): void {
    formSchool('a', 'umum');
    School::forgetCurrent();

    $this->get('http://a.test'.$path)->assertRedirect('http://a.test/masuk');
})->with('situs admin pages');

it('does not exist when the school has no website module', function (string $path): void {
    situsAdmin($this);
    inSchoolA(static fn () => resolve(ModuleManager::class)->disable('situs'));

    $this->get('http://a.test'.$path)->assertNotFound();
})->with('situs admin pages');
