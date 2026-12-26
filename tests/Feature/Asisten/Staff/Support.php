<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Asisten\Enums\AnswerKind;
use App\Modules\Asisten\Models\AsistenQuestion;
use App\Modules\Asisten\Support\QuickChoices;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\Contracts\SchoolSettings;
use Carbon\CarbonInterface;
use Tests\Support\StaffAccounts;

if (! function_exists('asistenStaff')) {
    /** A staff member of school A; the Super Admin also holds `asisten.ai`. */
    function asistenStaff(SchoolRole $role = SchoolRole::AdminSekolah, string $school = 'a'): User
    {
        school($school)->makeCurrent();
        $user = StaffAccounts::make($role);
        School::forgetCurrent();

        return $user;
    }

    function asistenSetting(string $key, string $school = 'a'): mixed
    {
        school($school)->makeCurrent();
        app()->forgetScopedInstances();

        return resolve(SchoolSettings::class)->get($key);
    }

    /**
     * @return list<array<string, mixed>>
     */
    function asistenChoices(string $school = 'a'): array
    {
        school($school)->makeCurrent();
        app()->forgetScopedInstances();

        return resolve(QuickChoices::class)->all();
    }

    /**
     * @return list<string>
     */
    function asistenChoiceIds(string $school = 'a'): array
    {
        return array_column(asistenChoices($school), 'id');
    }

    function asistenAudits(string $key, string $school = 'a'): int
    {
        school($school)->makeCurrent();

        return AuditLog::query()->where('event', 'setting_changed')->where('auditable_id', $key)->count();
    }

    function asistenAsked(string $question, AnswerKind $kind, ?CarbonInterface $at = null, string $locale = 'id'): void
    {
        AsistenQuestion::query()->forceCreate([
            'question' => $question, 'question_key' => mb_strtolower(trim($question, ' ?')), 'locale' => $locale,
            'answered_by' => $kind, 'created_at' => $at ?? now(),
        ]);
    }
}
