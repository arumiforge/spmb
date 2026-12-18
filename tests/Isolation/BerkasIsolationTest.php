<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Berkas\Models\UploadDraft;
use App\Modules\Berkas\Uploads\DraftFilePruner;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Berkas\BerkasFixtures;

/**
 * Draft uploads and example files (R11, D-244) never cross schools: a draft, an upload, a signed preview link or a
 * document type of school A is not reachable on school B's host, each school's files sit under its own root, and the
 * prune command only touches the school it runs for (D-165).
 */

/**
 * @param  array<string, string>  $session
 */
function berkasIsoUpload(string $host, array $session, int $typeId): TestResponse
{
    $response = BerkasFixtures::session($session)->post('http://'.$host.'/daftar/berkas/'.$typeId, [
        'file' => BerkasFixtures::file('surat.pdf', BerkasFixtures::pdf(2)),
    ], ['Accept' => 'application/json']);
    School::forgetCurrent();

    return $response;
}

/**
 * School A and school B, each with a draft (own session) and a PDF document type.
 *
 * @return array{a: array{session: array<string, string>, type: int}, b: array{session: array<string, string>, type: int}}
 */
function berkasTwoSchools(): array
{
    $schools = [];

    foreach (['a', 'b'] as $key) {
        school($key);
        [, $session] = BerkasFixtures::draft();
        $schools[$key] = ['session' => $session, 'type' => DocumentType::factory()->create(['extensions' => 'pdf'])->id];
    }

    School::forgetCurrent();

    return $schools;
}

it('keeps each upload in the school of the host, under that school\'s own folder', function (): void {
    $schools = berkasTwoSchools();

    // Alternate hosts: A, B, A.
    berkasIsoUpload('a.test', $schools['a']['session'], $schools['a']['type'])->assertCreated();
    berkasIsoUpload('b.test', $schools['b']['session'], $schools['b']['type'])->assertCreated();
    berkasIsoUpload('a.test', $schools['a']['session'], $schools['a']['type'])->assertCreated();

    $a = school('a');
    $pathA = UploadDraft::query()->sole()->file_path;
    $rootA = Storage::disk(PrefixStorageTask::DISK)->path($pathA);

    $b = school('b');
    $pathB = UploadDraft::query()->sole()->file_path;

    expect($rootA)->toStartWith(PrefixStorageTask::schoolRoot($a->id).'/')
        ->and(Storage::disk(PrefixStorageTask::DISK)->path($pathB))->toStartWith(PrefixStorageTask::schoolRoot($b->id).'/')
        ->and(Storage::disk(PrefixStorageTask::DISK)->exists($pathA))->toBeFalse();
});

it('does not find school A\'s draft on school B\'s host', function (): void {
    $schools = berkasTwoSchools();

    // A's session token means nothing on B: no draft there, so B answers "no draft".
    berkasIsoUpload('b.test', $schools['a']['session'], $schools['b']['type'])->assertConflict();
    BerkasFixtures::session($schools['a']['session'])->deleteJson('http://b.test/daftar/berkas/1')->assertConflict();

    school('b');
    expect(UploadDraft::query()->count())->toBe(0);
});

it('does not delete or show school A\'s upload from school B\'s host', function (): void {
    $schools = berkasTwoSchools();
    $uploadA = berkasIsoUpload('a.test', $schools['a']['session'], $schools['a']['type'])->assertCreated();
    $previewA = $uploadA->json('preview_url');
    $idA = $uploadA->json('id');

    // The preview link is signed for the path only; on B it still needs B's own draft and B's own upload.
    BerkasFixtures::session($schools['a']['session'])->get('http://b.test'.$previewA)->assertNotFound();
    BerkasFixtures::session($schools['b']['session'])->get('http://b.test'.$previewA)->assertNotFound();
    BerkasFixtures::session($schools['b']['session'])->deleteJson('http://b.test/daftar/berkas/'.$idA)->assertNotFound();

    // On its own host the link works.
    BerkasFixtures::session($schools['a']['session'])->get('http://a.test'.$previewA)->assertOk();

    school('a');
    expect(UploadDraft::query()->count())->toBe(1);
});

it('sends school A\'s example file on school A\'s host only', function (): void {
    school('a');
    Storage::disk(PrefixStorageTask::DISK)->put('templates/contoh-a.pdf', BerkasFixtures::pdf());
    $type = DocumentType::factory()->create(['template_path' => 'templates/contoh-a.pdf', 'template_enabled' => true]);
    school('b');
    $other = DocumentType::factory()->create(['template_path' => 'templates/contoh-a.pdf', 'template_enabled' => true]);
    School::forgetCurrent();

    $this->get('http://b.test/contoh-berkas/'.$other->id)->assertNotFound();
    $this->get('http://b.test/contoh-berkas/'.$type->id)->assertNotFound();
    $this->get('http://a.test/contoh-berkas/'.$type->id)->assertOk();
});

it('has no berkas routes on the platform host', function (string $method, string $uri): void {
    berkasTwoSchools();

    $this->json($method, 'http://localhost'.$uri)->assertNotFound();
})->with([
    'upload' => ['POST', '/daftar/berkas/1'],
    'delete' => ['DELETE', '/daftar/berkas/1'],
    'preview' => ['GET', '/daftar/berkas/1/lihat'],
    'example' => ['GET', '/contoh-berkas/1'],
]);

it('prunes only the school the command runs for', function (): void {
    foreach (['a', 'b'] as $key) {
        school($key);
        Storage::disk(PrefixStorageTask::DISK)->put(UploadService::DRAFTS.'/999/lepas.pdf', BerkasFixtures::pdf());
    }

    $this->travel(DraftFilePruner::GRACE_MINUTES + 1)->minutes();
    $this->artisan('berkas:prune', ['slug' => [school('a')->slug]])->assertSuccessful();

    school('a');
    expect(Storage::disk(PrefixStorageTask::DISK)->exists(UploadService::DRAFTS.'/999/lepas.pdf'))->toBeFalse();
    school('b');
    expect(Storage::disk(PrefixStorageTask::DISK)->exists(UploadService::DRAFTS.'/999/lepas.pdf'))->toBeTrue();
});
