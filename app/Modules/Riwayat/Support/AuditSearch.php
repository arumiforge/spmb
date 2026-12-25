<?php

declare(strict_types=1);

namespace App\Modules\Riwayat\Support;

use App\Models\User;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Referensi\Models\OriginSchoolLocal;
use App\Modules\Situs\Models\SiteNewsItem;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\SettingsCatalogue;
use App\Support\Security\BlindIndex;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * The search box of Riwayat perubahan. The text is first looked up in the names of staff, applicants, registration
 * numbers, school data and settings; the audit rows are then found by their ids through the existing indexes. Stored
 * values are never searched, so a hidden value cannot be guessed by searching for it (D-261).
 */
final readonly class AuditSearch
{
    /** More records than this with the same name are not told apart by a search anyway. */
    private const int LIMIT = 500;

    /** Small tables: type => the columns that name a record. */
    private const array NAMED = [
        User::class => ['name', 'username'],
        AcademicYear::class => ['name', 'code'],
        RegistrationWave::class => ['name'],
        ClassType::class => ['name'],
        DocumentType::class => ['name'],
        OriginSchoolLocal::class => ['name', 'npsn'],
        SiteNewsItem::class => ['text'],
        SiteQnaItem::class => ['question'],
        TestRoom::class => ['name'],
        TestSession::class => ['label'],
    ];

    public function __construct(private SettingsCatalogue $settings) {}

    /**
     * @param  Builder<AuditLog>  $query
     */
    public function apply(Builder $query, string $search): void
    {
        $like = '%'.addcslashes(mb_strtolower($search), '%_\\').'%';
        $records = $this->records($search, $like);
        $actors = $records[User::class] ?? [];

        $query->where(static function (Builder $where) use ($records, $actors): void {
            $where->where(static fn (Builder $actor) => $actor
                ->where('actor_type', AuditActorType::User->value)->whereIn('actor_id', $actors));

            foreach ($records as $type => $ids) {
                $where->orWhere(static fn (Builder $record) => $record
                    ->where('auditable_type', $type)->whereIn('auditable_id', $ids));
            }
        });
    }

    /**
     * @return array<string, list<string>> auditable type => ids
     */
    private function records(string $search, string $like): array
    {
        $records = [];

        foreach (self::NAMED as $class => $columns) {
            $named = new $class()->newQuery();
            foreach ($columns as $column) {
                $named->orWhereRaw('lower('.$column.') like ?', [$like]);
            }

            $records[$class] = $this->keys($named);
        }

        $name = BlindIndex::normalisedName($search);
        $students = $name === '' ? [] : $this->keys(Student::query()->where('name_key', 'like', '%'.addcslashes($name, '%_\\').'%'));

        $records[Student::class] = $students;
        $records[Guardian::class] = $this->keys(Guardian::query()->whereIn('student_id', $students));
        $records[StudentDocument::class] = $this->keys(StudentDocument::query()->whereIn('student_id', $students));
        $records[Registration::class] = $this->keys(Registration::query()->where(static fn (Builder $where) => $where
            ->whereIn('student_id', $students)->orWhereRaw('lower(registration_number) like ?', [$like])));

        foreach ($this->settings->all() as $setting) {
            if ($setting->label !== null && mb_stripos($setting->label, $search) !== false) {
                $records[(string) RecordKind::Setting->type()][] = $setting->key;
            }
        }

        return array_filter($records);
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @return list<string>
     */
    private function keys(Builder $query): array
    {
        return array_values($query->withoutGlobalScope(SoftDeletingScope::class)->latest('id')->limit(self::LIMIT)->pluck('id')
            ->map(static fn (mixed $id): string => is_scalar($id) ? (string) $id : '')->all());
    }
}
