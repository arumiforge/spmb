<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\FormDefinition;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Settings\Contracts\SchoolSettings;
use Tests\Support\StaffAccounts;

/**
 * The setup checklist on the dashboard (D-227) reads only the current school: a fully set-up school B never marks
 * an item of school A done, in either order of requests in one process (the registry is a process singleton).
 */
it('never counts another school\'s data in the checklist', function (): void {
    school('a');
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);

    school('b');
    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    User::factory()->create();
    $settings = resolve(SchoolSettings::class);
    $settings->set('school.identity.address', 'Jalan Sekolah B');
    $settings->set('school.identity.phone', '0291000000');
    $settings->set('school.branding.logo_square', 'branding/logo-b.png');
    $year = AcademicYear::factory()->current()->create();
    RegistrationWave::factory()->for($year)->create();
    ClassType::factory()->create();
    DocumentType::factory()->create();
    FormDefinition::factory()->create();
    School::forgetCurrent();

    $doneIn = function (string $host, User $user): ?int {
        /** @var int|null $done */
        $done = $this->actingAs($user, 'web')->get("http://{$host}/dasbor")->assertOk()->inertiaProps('checklist.done');

        return $done;
    };

    expect($doneIn('b.test', $adminB))->toBe(8)
        ->and($doneIn('a.test', $adminA))->toBe(0)
        ->and($doneIn('b.test', $adminB))->toBe(8);
});
