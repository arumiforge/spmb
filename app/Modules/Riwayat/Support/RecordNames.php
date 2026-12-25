<?php

declare(strict_types=1);

namespace App\Modules\Riwayat\Support;

use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Audit\Contracts\Auditable;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\SettingsCatalogue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Names of the records behind audit rows ("SPMB-0001 (nama murid)", "Gelombang 1"), one query per kind of data for a
 * whole page. A record that is gone is named after the values in its own row.
 */
final readonly class RecordNames
{
    private const array NAME_FIELDS = ['name', 'full_name', 'question', 'text', 'version'];

    public function __construct(private SettingsCatalogue $settings) {}

    /**
     * @param  list<AuditLog>  $rows
     * @return array<int, array{name: string|null, registrationId: int|null}> by audit row id
     */
    public function for(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            if ($row->auditable_id !== null && self::isModel($row->auditable_type)) {
                $ids[$row->auditable_type][] = $row->auditable_id;
            }
        }

        $records = [];
        foreach ($ids as $type => $keys) {
            foreach ($this->load($type, array_values(array_unique($keys))) as $record) {
                $key = $record->getKey();
                $records[$type][is_scalar($key) ? (string) $key : ''] = $record;
            }
        }

        $names = [];
        foreach ($rows as $row) {
            $record = $records[$row->auditable_type][(string) $row->auditable_id] ?? null;
            $names[$row->id] = [
                'name' => $record instanceof Model ? $this->name($record) : $this->nameInRow($row),
                'registrationId' => $this->registrationId($record),
            ];
        }

        return $names;
    }

    /**
     * True for a model class that is audited in the school's database.
     *
     * @phpstan-assert-if-true class-string<Model&Auditable> $type
     */
    public static function isModel(string $type): bool
    {
        return class_exists($type) && is_subclass_of($type, Model::class) && is_subclass_of($type, Auditable::class);
    }

    /**
     * @param  class-string<Model>  $type
     * @param  list<string>  $keys
     * @return iterable<Model>
     */
    private function load(string $type, array $keys): iterable
    {
        $keys = array_values(array_filter($keys, static fn (string $key): bool => preg_match('/^\d{1,18}$/', $key) === 1));
        $with = match ($type) {
            Registration::class, Guardian::class => ['student' => $this->withDeleted(...)],
            StudentDocument::class => ['student' => $this->withDeleted(...), 'documentType' => $this->withDeleted(...)],
            TestSession::class => ['room' => $this->withDeleted(...)],
            default => [],
        };

        return $type::query()->withoutGlobalScope(SoftDeletingScope::class)->with($with)->whereKey($keys)->get();
    }

    private function withDeleted(mixed $relation): void
    {
        if (is_object($relation) && method_exists($relation, 'withoutGlobalScope')) {
            $relation->withoutGlobalScope(SoftDeletingScope::class);
        }
    }

    private function name(Model $record): ?string
    {
        if ($record instanceof Registration) {
            return $record->registration_number.' ('.$record->student->full_name.')';
        }

        if ($record instanceof Guardian) {
            return $record->relation->label().' '.$record->student->full_name;
        }

        if ($record instanceof StudentDocument) {
            return $record->documentType->name.' ('.$record->student->full_name.')';
        }

        if ($record instanceof TestSession) {
            return self::ofSession($record);
        }

        if ($record instanceof TestHoliday) {
            return $record->date->translatedFormat('j F Y');
        }

        foreach (self::NAME_FIELDS as $field) {
            $value = $record->getAttribute($field);

            if (is_string($value) && $value !== '') {
                return mb_strimwidth($value, 0, 90, '…');
            }

            if ($field === 'version' && is_int($value)) {
                return Text::line('version', ['number' => $value]);
            }
        }

        return null;
    }

    /**
     * "15 Februari 2027, 08.00 (Ruang 1)": two sessions may share a label, never the same time and room.
     */
    public static function ofSession(TestSession $session): string
    {
        return $session->test_date->translatedFormat('j F Y').', '.Text::clock($session->starts_at).' ('.$session->room->name.')';
    }

    private function nameInRow(AuditLog $row): ?string
    {
        if ($row->auditable_type === RecordKind::Setting->type()) {
            $key = (string) $row->auditable_id;

            return $this->settings->has($key) ? $this->settings->get($key)->label : Text::find('settings.'.$key);
        }

        foreach (self::NAME_FIELDS as $field) {
            $value = $row->new_values[$field] ?? $row->old_values[$field] ?? null;

            if (is_string($value) && $value !== '' && $value !== 'diubah') {
                return mb_strimwidth($value, 0, 90, '…');
            }
        }

        // A removed test holiday is really gone; its date is its name.
        $date = $row->auditable_type === TestHoliday::class ? ($row->new_values['date'] ?? $row->old_values['date'] ?? null) : null;

        return is_string($date) ? Text::date($date) : null;
    }

    private function registrationId(?Model $record): ?int
    {
        return match (true) {
            $record instanceof Registration => $record->trashed() ? null : $record->id,
            $record instanceof StudentDocument => $record->registration_id,
            default => null,
        };
    }
}
