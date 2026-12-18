<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Domains\DomainProof;
use App\Central\Models\Domain;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use Tests\Support\StaffAccounts;

/**
 * Domains of a school (`/sekolah/{slug}/domain` @central) and the domain proof (`/.well-known/spmb-sekolah` on school
 * hosts): the platform pages are never served on a school's host and never reach a school's staff or a guest; the
 * proof of one school never equals another's, says nothing else, and does not exist on the central hosts.
 */
dataset('domain routes', [
    'page' => ['get', ''],
    'add' => ['post', ''],
    'check now' => ['post', '/{id}/periksa'],
    'connect' => ['post', '/{id}/hubungkan'],
    'make primary' => ['post', '/{id}/utama'],
    'remove' => ['delete', '/{id}'],
]);

it('is not served on a school host, nor to a school\'s staff or a guest on the central host', function (string $method, string $path): void {
    $school = school('a', false);
    school('b', false);
    $extra = Domain::query()->create(['school_id' => $school->id, 'host' => 'spmb.contoh.sch.id', 'is_primary' => false]);
    $path = '/sekolah/'.$school->slug.'/domain'.str_replace('{id}', (string) $extra->id, $path);
    $payload = ['host' => 'baru.contoh.sch.id'];

    $school->makeCurrent();
    $staff = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();

    $this->json($method, 'http://localhost'.$path, $payload)->assertUnauthorized();
    $this->actingAs($staff, 'web')->json($method, 'http://a.test'.$path, $payload)->assertNotFound();
    $this->actingAs($staff, 'web')->json($method, 'http://localhost'.$path, $payload)->assertUnauthorized();

    $admin = PlatformUser::factory()->twoFactor()->create();
    foreach (['a', 'b'] as $key) {
        $this->actingAs($admin, 'platform')->json($method, 'http://'.$key.'.test'.$path, $payload)->assertNotFound();
    }

    expect(Domain::query()->where('school_id', $school->id)->pluck('host')->sort()->values()->all())
        ->toBe(['a.test', 'spmb.contoh.sch.id'])
        ->and($extra->fresh()?->is_primary)->toBeFalse()
        ->and($extra->fresh()?->checked_at)->toBeNull();
})->with('domain routes');

it('gives each school its own proof, and nothing else', function (): void {
    $a = school('a', false);
    $b = school('b', false);

    $proofA = $this->getJson('http://a.test'.DomainProof::PATH)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json();
    $proofB = $this->getJson('http://b.test'.DomainProof::PATH)->assertOk()->json();

    expect(array_keys($proofA))->toBe(['proof'])
        ->and($proofA['proof'])->toBe(resolve(DomainProof::class)->for($a))
        ->and($proofB['proof'])->toBe(resolve(DomainProof::class)->for($b))
        ->and($proofA['proof'])->not->toBe($proofB['proof'])
        ->and($proofA['proof'])->not->toContain($a->id)
        ->and(School::current())->toBeNull();
});

it('has no proof on the central host', function (): void {
    school('a', false);

    $this->getJson('http://localhost'.DomainProof::PATH)->assertNotFound();
});
