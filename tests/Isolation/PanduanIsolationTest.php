<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use App\Platform\Modules\ModuleManager;
use Illuminate\Testing\TestResponse;
use Tests\Support\StaffAccounts;

/**
 * The staff guide (`/admin/panduan`, `/admin/panduan/{peran}`, D-263) is built for the school of the host: its name,
 * its settings and its modules. Nothing of another school shows
 * (that a session of one school is not accepted on another is covered by AuthGuardIsolationTest).
 */
beforeEach(function (): void {
    schoolSetting('a', 'school.identity.name', 'Sekolah Uji Pertama');
    schoolSetting('b', 'school.identity.name', 'Sekolah Uji Kedua');
});

/** HTML of every part of a guide page response. */
function panduanHtml(TestResponse $response): string
{
    /** @var array{intro: list<array{html: string}>, sections: list<array{parts: list<array{html: string}>}>} $props */
    $props = $response->viewData('page')['props'];
    $html = implode('', array_column($props['intro'], 'html'));

    foreach ($props['sections'] as $section) {
        $html .= implode('', array_column($section['parts'], 'html'));
    }

    return $html;
}

it('fills in the name of the school of the host only', function (): void {
    school('b');
    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    school('a');
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);

    $a = panduanHtml($this->actingAs($adminA, 'web')->get('http://a.test/admin/panduan/admin-sekolah')->assertOk());
    $b = panduanHtml($this->actingAs($adminB, 'web')->get('http://b.test/admin/panduan/admin-sekolah')->assertOk());

    expect($a)->toContain('Sekolah Uji Pertama')->not->toContain('Sekolah Uji Kedua')
        ->and($b)->toContain('Sekolah Uji Kedua')->not->toContain('Sekolah Uji Pertama');
});

it('shows the sections of the modules that are on at the school of the host', function (): void {
    school('b');
    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    resolve(ModuleManager::class)->disable('kartu');
    school('a');
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);

    $keys = function (string $host, User $user): array {
        $response = $this->actingAs($user, 'web')->get("http://{$host}/admin/panduan/admin-sekolah")->assertOk();

        return array_column($response->viewData('page')['props']['sections'], 'key');
    };

    expect($keys('a.test', $adminA))->toContain('kartu-cetak')
        ->and($keys('b.test', $adminB))->not->toContain('kartu-cetak');

    $hits = function (string $host, User $user): array {
        $response = $this->actingAs($user, 'web')->get("http://{$host}/admin/panduan?cari=kartu+hilang")->assertOk();

        return array_column($response->viewData('page')['props']['results'], 'section');
    };

    expect($hits('a.test', $adminA))->toContain('Kartu pendaftaran')
        ->and($hits('b.test', $adminB))->not->toContain('Kartu pendaftaran');
});
