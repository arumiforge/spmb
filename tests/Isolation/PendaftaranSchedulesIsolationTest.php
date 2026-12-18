<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Berkas\Models\UploadDraft;
use App\Modules\Berkas\Uploads\DraftFilePruner;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Berkas\BerkasFixtures;

/**
 * The scheduled clean-ups of the public form (R11, D-241, D-244) across schools: `pendaftaran:drafts:prune` deletes
 * an expired draft's files only on its own school's disk, and `berkas:prune` over every school keeps the files a
 * school's own upload rows name while an orphan with the same path in another school is removed (D-165).
 */

/**
 * A draft of the current school with one uploaded file (row and file) under `drafts/<id>/`.
 *
 * @return array{draft: int, path: string}
 */
function schedulesIsoDraftWithFile(string $expiresIn, string $name = 'foto.pdf'): array
{
    [$draft] = BerkasFixtures::draft();
    $draft->update(['expires_at' => now()->modify($expiresIn)]);
    $path = UploadService::DRAFTS.'/'.$draft->id.'/'.$name;
    $content = BerkasFixtures::pdf();

    Storage::disk(PrefixStorageTask::DISK)->put($path, $content);
    UploadDraft::query()->create([
        'registration_draft_id' => $draft->id,
        'document_type_id' => DocumentType::factory()->create(['extensions' => 'pdf'])->id,
        'file_path' => $path,
        'original_name' => $name,
        'mime' => 'application/pdf',
        'size_bytes' => strlen($content),
        'sha256' => hash('sha256', $content),
    ]);

    return ['draft' => $draft->id, 'path' => $path];
}

function schedulesIsoExists(string $key, string $path): bool
{
    return school($key)->execute(static fn (): bool => Storage::disk(PrefixStorageTask::DISK)->exists($path));
}

it('deletes an expired draft\'s files only on its own school\'s disk', function (): void {
    schoolSetting('a', 'registration.draft_retention_hours', 1);
    schoolSetting('b', 'registration.draft_retention_hours', 24);

    $a = school('a')->execute(static fn (): array => schedulesIsoDraftWithFile('-2 hours'));
    $b = school('b')->execute(static fn (): array => schedulesIsoDraftWithFile('-2 hours', 'surat.pdf'));

    // School B also has a file at school A's draft path (the ids of two schools can be the same).
    school('b')->execute(static fn (): bool => Storage::disk(PrefixStorageTask::DISK)->put($a['path'], BerkasFixtures::pdf()));

    School::forgetCurrent();
    $this->artisan('pendaftaran:drafts:prune')->assertSuccessful();

    expect(schedulesIsoExists('a', $a['path']))->toBeFalse()
        ->and(school('a')->execute(static fn (): int => RegistrationDraft::query()->count()))->toBe(0)
        ->and(schedulesIsoExists('b', $a['path']))->toBeTrue()
        ->and(schedulesIsoExists('b', $b['path']))->toBeTrue()
        ->and(school('b')->execute(static fn (): int => UploadDraft::query()->count()))->toBe(1);
});

it('keeps each school\'s named files and removes another school\'s orphan with the same path', function (): void {
    $a = school('a')->execute(static fn (): array => schedulesIsoDraftWithFile('+1 day'));

    // School B: a file at the same path that none of its rows names, and a draft of its own with a named file.
    school('b')->execute(static fn (): bool => Storage::disk(PrefixStorageTask::DISK)->put($a['path'], BerkasFixtures::pdf()));
    $b = school('b')->execute(static fn (): array => schedulesIsoDraftWithFile('+1 day', 'surat.pdf'));

    $this->travel(DraftFilePruner::GRACE_MINUTES + 1)->minutes();
    School::forgetCurrent();
    $this->artisan('berkas:prune')->assertSuccessful();

    expect(schedulesIsoExists('a', $a['path']))->toBeTrue()
        ->and(schedulesIsoExists('b', $b['path']))->toBeTrue()
        ->and(schedulesIsoExists('b', $a['path']))->toBeFalse();
});
