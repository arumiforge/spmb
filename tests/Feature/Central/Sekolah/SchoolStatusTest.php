<?php

declare(strict_types=1);

use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Enums\SchoolStatus;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\CentralAuditLog;
use Tests\Support\StaffAccounts;

/**
 * Suspend, re-activate and archive a school: status changes only, each with a central audit row naming the admin.
 */
beforeEach(function (): void {
    $this->actor = PlatformUser::factory()->twoFactor()->create();
});

it('suspends, re-activates and archives a school with an audit row each time', function (): void {
    $school = school('a', makeCurrent: false);

    $response = $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/a/tangguhkan')
        ->assertRedirect('/sekolah/a');
    expect($school->fresh()?->status)->toBe(SchoolStatus::Suspended)
        ->and(StaffAccounts::flash($response)['success'] ?? null)->toBe('Sekolah Sekolah A sudah ditangguhkan.');

    $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/a/aktifkan')->assertRedirect('/sekolah/a');
    expect($school->fresh()?->status)->toBe(SchoolStatus::Active);

    $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/a/arsipkan')->assertRedirect('/sekolah/a');
    expect($school->fresh()?->status)->toBe(SchoolStatus::Archived);

    $rows = CentralAuditLog::query()
        ->where('auditable_type', $school->getMorphClass())
        ->where('auditable_id', $school->id)
        ->where('event', 'updated')
        ->orderBy('id')
        ->get();

    expect($rows)->toHaveCount(3)
        ->and($rows->map(fn (CentralAuditLog $row): mixed => $row->new_values['status'] ?? null)->all())
        ->toBe(['suspended', 'active', 'archived'])
        ->and($rows->first()?->old_values)->toBe(['status' => 'active'])
        ->and($rows->first()?->actor_type)->toBe(AuditActorType::PlatformUser)
        ->and($rows->first()?->actor_id)->toBe((string) $this->actor->id)
        ->and($rows->first()?->school_id)->toBe($school->id);
});

it('refuses a change the current status does not allow', function (): void {
    $school = school('a', makeCurrent: false);
    $school->forceFill(['status' => SchoolStatus::Provisioning])->save();

    foreach (['tangguhkan', 'aktifkan', 'arsipkan'] as $action) {
        $response = $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/a/'.$action)
            ->assertRedirect('/sekolah/a');
        expect(StaffAccounts::flash($response)['error'] ?? null)->toBe('Status sekolah ini tidak bisa diubah ke sana sekarang.');
    }

    $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/a/aktifkan');
    expect($school->fresh()?->status)->toBe(SchoolStatus::Provisioning)
        ->and(CentralAuditLog::query()->where('auditable_id', $school->id)->where('event', 'updated')->count())->toBe(0);

    $school->forceFill(['status' => SchoolStatus::Active])->save();
    $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/a/aktifkan');
    expect(School::query()->whereKey($school->id)->value('status'))->toBe(SchoolStatus::Active);
});

it('answers 404 for an unknown school', function (): void {
    $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/tidak-ada/tangguhkan')->assertNotFound();
    $this->actingAs($this->actor, 'platform')->get('http://localhost/sekolah/tidak-ada')->assertNotFound();
});
