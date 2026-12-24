<?php

declare(strict_types=1);

namespace App\Modules\Riwayat\Support;

use App\Modules\Pendaftaran\Staff\Listing\RegistrationTable;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;

/**
 * Riwayat perubahan: one page of audit rows, newest first, and one opened entry with its values before and after.
 */
final readonly class AuditTable
{
    private const int FIELDS_IN_LIST = 3;

    public function __construct(
        private AuditSearch $search,
        private RecordNames $names,
        private FieldChanges $changes,
        private Text $text,
    ) {}

    /**
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function page(ListRequest $list): array
    {
        $query = AuditLog::query()->latest('id');
        $filters = [
            'petugas' => $this->byActor($query, $list->filter('petugas')),
            'kegiatan' => $this->byEvent($query, $list->filter('kegiatan')),
            'data' => $this->byKind($query, $list->filter('data')),
        ];
        $list->betweenDates($query->getQuery(), 'created_at');

        if ($list->search() !== '') {
            $this->search->apply($query, $list->search());
        }

        $page = $query->paginate($list->perPage());
        $rows = array_values($page->items());
        $names = $this->names->for($rows);

        return [
            'data' => array_map(fn (AuditLog $row): array => [
                ...$this->head($row, $names),
                'summary' => $this->summary($row),
            ], $rows),
            'meta' => $list->meta($page, $filters),
        ];
    }

    /**
     * The opened entry; null when it does not exist (any more).
     *
     * @return array<string, mixed>|null
     */
    public function entry(int $id, bool $seesApplicants): ?array
    {
        $row = AuditLog::query()->whereKey($id)->first();

        if (! $row instanceof AuditLog) {
            return null;
        }

        $names = $this->names->for([$row]);
        $registration = $names[$row->id]['registrationId'];

        return [
            ...$this->head($row, $names),
            'changes' => $this->changes->of($row, $seesApplicants),
            'leftOut' => $this->changes->leavesOut($row),
            'registrationUrl' => $seesApplicants && $registration !== null ? RegistrationTable::detailUrl($registration) : null,
        ];
    }

    /**
     * @return array<string, list<array{value: string, label: string}>>
     */
    public function options(): array
    {
        return [
            'staff' => [
                ...ListRequest::staff(),
                ['value' => ListRequest::APPLICANT, 'label' => Text::line('actors.guest')],
                ['value' => ListRequest::SUPPORT, 'label' => Text::line('actors.support')],
                ['value' => ListRequest::SYSTEM, 'label' => Text::line('actors.system')],
            ],
            'events' => array_map(static fn (AuditEvent $event): array => [
                'value' => $event->value, 'label' => self::eventLabel($event),
            ], AuditEvent::cases()),
            'kinds' => array_map(static fn (RecordKind $kind): array => [
                'value' => $kind->value, 'label' => $kind->label(),
            ], RecordKind::cases()),
        ];
    }

    /**
     * @param  array<int, array{name: string|null, registrationId: int|null}>  $names
     * @return array<string, mixed>
     */
    private function head(AuditLog $row, array $names): array
    {
        return [
            'id' => $row->id,
            'at' => $this->text->moment($row->created_at),
            'actor' => self::actor($row),
            'event' => $row->event->value,
            'eventLabel' => self::eventLabel($row->event),
            'kind' => RecordKind::ofType($row->auditable_type)->label(),
            'subject' => $names[$row->id]['name'] ?? null,
        ];
    }

    private function summary(AuditLog $row): string
    {
        // A new or removed record lists every field; only a change says something by naming them.
        $labels = $row->event === AuditEvent::Updated ? $this->changes->labels($row) : [];
        $more = count($labels) - self::FIELDS_IN_LIST;
        $shown = implode(', ', array_slice($labels, 0, self::FIELDS_IN_LIST));

        return $more > 0 ? Text::line('more', ['fields' => $shown, 'count' => $more]) : $shown;
    }

    private static function eventLabel(AuditEvent $event): string
    {
        return Text::line('events.'.$event->value);
    }

    private static function actor(AuditLog $row): string
    {
        if ($row->support_session_id !== null) {
            return Text::line('actors.support');
        }

        return match ($row->actor_type) {
            AuditActorType::User => $row->actor_name ?? Text::line('actors.former'),
            AuditActorType::PlatformUser => Text::line('actors.support'),
            AuditActorType::Guest => Text::line('actors.guest'),
            AuditActorType::System, AuditActorType::Console => Text::line('actors.system'),
        };
    }

    /**
     * @param  Builder<AuditLog>  $query
     */
    private function byActor(Builder $query, string $value): string
    {
        $types = match ($value) {
            ListRequest::SYSTEM => [AuditActorType::System->value, AuditActorType::Console->value],
            ListRequest::APPLICANT => [AuditActorType::Guest->value],
            ListRequest::SUPPORT => [AuditActorType::PlatformUser->value],
            default => [],
        };

        if ($types !== []) {
            $query->whereIn('actor_type', $types);

            return $value;
        }

        if (ListRequest::id($value) === null) {
            return '';
        }

        $query->where('actor_type', AuditActorType::User->value)->where('actor_id', $value);

        return $value;
    }

    /**
     * @param  Builder<AuditLog>  $query
     */
    private function byEvent(Builder $query, string $value): string
    {
        $event = AuditEvent::tryFrom($value);

        if ($event === null) {
            return '';
        }

        $query->where('event', $event->value);

        return $value;
    }

    /**
     * @param  Builder<AuditLog>  $query
     */
    private function byKind(Builder $query, string $value): string
    {
        $kind = RecordKind::tryFrom($value);

        if ($kind === null) {
            return '';
        }

        if ($kind->type() === null) {
            $query->whereNotIn('auditable_type', RecordKind::knownTypes());
        } else {
            $query->where('auditable_type', $kind->type());
        }

        return $value;
    }
}
