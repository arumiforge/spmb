<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pendaftaran\Enums\ResultStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use App\Platform\Modules\ModuleManager;
use Tests\Support\Results;

use function Pest\Laravel\artisan;

/*
 * The hourly job of the announcements (R17) works in every school where the module is on, each time in that
 * school's own database.
 */

/** @return array{0: Announcement, 1: Registration} a due result announcement of one school with one approved result */
function dueAnnouncement(string $slug, bool $moduleOn): array
{
    school($slug);
    resolve(ModuleManager::class)->{$moduleOn ? 'enable' : 'disable'}('pengumuman');
    Results::outcomes();
    [$registration] = Results::applicants(1);
    $announcement = Announcement::factory()->forYear($registration->academic_year_id)->result()->scheduled(now()->subMinutes(5))->create();
    AdmissionResult::factory()->accepted($registration)->approved($announcement)->create();

    return [$announcement, $registration];
}

it('marks due announcements in each school on its own', function (): void {
    [$b, $childB] = dueAnnouncement('b', false);
    [$a, $childA] = dueAnnouncement('a', true);
    School::forgetCurrent();

    artisan('pengumuman:publish-due')->assertSuccessful();

    school('a');
    expect($a->refresh()->status)->toBe(PublicationStatus::Published)
        ->and($childA->refresh()->result_status)->toBe(ResultStatus::Published);
    school('b');
    expect($b->refresh()->status)->toBe(PublicationStatus::Approved)
        ->and($childB->refresh()->result_status)->toBe(ResultStatus::None);

    resolve(ModuleManager::class)->enable('pengumuman');
    School::forgetCurrent();
    artisan('pengumuman:publish-due')->assertSuccessful();

    school('b');
    expect($b->refresh()->status)->toBe(PublicationStatus::Published)
        ->and($childB->refresh()->result_status)->toBe(ResultStatus::Published);
});
