<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Situs\Models\SiteNewsItem;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Tests\Support\StaffAccounts;
use Tests\TestCase;

require_once __DIR__.'/../../Pendaftaran/Form/Support.php';

if (! function_exists('situsAdmin')) {
    /** School A on a preset without questions or news items, with a school admin signed in. */
    function situsAdmin(TestCase $test, string $preset = 'umum', SchoolRole $role = SchoolRole::AdminSekolah): TestCase
    {
        formSchool('a', $preset);
        SiteQnaItem::query()->forceDelete();
        SiteNewsItem::query()->forceDelete();
        $user = StaffAccounts::make($role);
        School::forgetCurrent();

        return $test->actingAs($user, 'web');
    }

    /** Runs a callback inside school A. */
    function inSchoolA(Closure $callback): mixed
    {
        school('a')->makeCurrent();

        try {
            return $callback();
        } finally {
            School::forgetCurrent();
        }
    }

    /**
     * Audit events of a record, oldest first.
     *
     * @return list<string>
     */
    function situsAudit(Model $model): array
    {
        return inSchoolA(static fn (): array => AuditLog::query()
            ->where('auditable_type', $model->getMorphClass())
            ->where('auditable_id', (string) $model->getKey())
            ->orderBy('id')
            ->pluck('event')
            ->map(static fn (mixed $event): string => $event instanceof BackedEnum ? (string) $event->value : (string) $event)
            ->all());
    }

    /** @return array{id: string, en: string, ar: string} */
    function threeTexts(string $id, string $en = '', string $ar = ''): array
    {
        return ['id' => $id, 'en' => $en, 'ar' => $ar];
    }
}
