<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scheduling;

/**
 * The checked choices of the session generator (GenerateSessionsRequest): a date range, ISO weekdays (1 Monday … 7
 * Sunday), time slots sorted by start (`H:i`), room ids, an optional wave and the label prefix. Kept in the session
 * between "Lihat pratinjau" and the page that shows the preview (toArray / fromArray).
 */
final readonly class GeneratorInput
{
    /**
     * @param  list<int>  $weekdays
     * @param  list<array{start: string, end: string}>  $slots
     * @param  list<int>  $roomIds
     */
    public function __construct(
        public int $academicYearId,
        public string $dateFrom,
        public string $dateTo,
        public array $weekdays,
        public array $slots,
        public array $roomIds,
        public ?int $waveId,
        public string $prefix,
    ) {}

    /**
     * @param  array<mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $slots = [];

        foreach (self::items($data['slots'] ?? []) as $slot) {
            if (is_array($slot)) {
                $slots[] = ['start' => self::text($slot['start'] ?? ''), 'end' => self::text($slot['end'] ?? '')];
            }
        }

        usort($slots, static fn (array $a, array $b): int => strcmp($a['start'], $b['start']));
        $weekdays = self::numbers($data['weekdays'] ?? []);
        sort($weekdays);
        $wave = self::number($data['wave_id'] ?? null);
        $label = trim(self::text($data['label'] ?? ''));

        return new self(
            self::number($data['academic_year_id'] ?? null) ?? 0,
            self::text($data['date_from'] ?? ''),
            self::text($data['date_to'] ?? ''),
            $weekdays,
            $slots,
            self::numbers($data['rooms'] ?? []),
            $wave,
            $label === '' ? SessionGenerator::DEFAULT_PREFIX : $label,
        );
    }

    /**
     * @return array<mixed>
     */
    private static function items(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private static function number(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @return list<int>
     */
    private static function numbers(mixed $value): array
    {
        $numbers = [];

        foreach (self::items($value) as $item) {
            $number = self::number($item);

            if ($number !== null && ! in_array($number, $numbers, true)) {
                $numbers[] = $number;
            }
        }

        return $numbers;
    }

    /**
     * @return array{academic_year_id: int, date_from: string, date_to: string, weekdays: list<int>, slots: list<array{start: string, end: string}>, rooms: list<int>, wave_id: int|null, label: string}
     */
    public function toArray(): array
    {
        return [
            'academic_year_id' => $this->academicYearId,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'weekdays' => $this->weekdays,
            'slots' => $this->slots,
            'rooms' => $this->roomIds,
            'wave_id' => $this->waveId,
            'label' => $this->prefix,
        ];
    }
}
