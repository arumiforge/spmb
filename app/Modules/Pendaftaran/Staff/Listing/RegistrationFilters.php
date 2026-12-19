<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Listing;

use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use Illuminate\Http\Request;

/**
 * The filters of Data Pendaftar (D-250), read from the query string in the DataTable kit's shape (`q`, `sort`,
 * `filter[tahun]`, `filter[gelombang]`, `filter[kelas]`, `filter[status]`, `filter[berkas]`, `filter[ganda]`). Unknown
 * values are dropped, so a filter never fails. Without `filter[tahun]` the list shows the current academic year.
 * The list, the export and the dashboard links share this class.
 */
final readonly class RegistrationFilters
{
    public const array SORTABLE = ['daftar', 'nama', 'nomor'];

    public const string DEFAULT_SORT = '-daftar';

    public const string DUPLICATES = '1';

    public function __construct(
        public string $search = '',
        public ?int $yearId = null,
        public bool $yearChosen = false,
        public ?int $waveId = null,
        public ?int $classTypeId = null,
        public ?RegistrationStatus $status = null,
        public ?DocumentProgress $documents = null,
        public bool $duplicatesOnly = false,
        public string $sort = self::DEFAULT_SORT,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $sort = $request->string('sort')->toString();
        $chosenYear = self::id(self::filter($request, 'tahun'));

        return new self(
            search: mb_substr(trim($request->string('q')->toString()), 0, 100),
            yearId: $chosenYear ?? AcademicYear::current()?->id,
            yearChosen: $chosenYear !== null,
            waveId: self::id(self::filter($request, 'gelombang')),
            classTypeId: self::id(self::filter($request, 'kelas')),
            status: RegistrationStatus::tryFrom(self::filter($request, 'status')),
            documents: DocumentProgress::tryFrom(self::filter($request, 'berkas')),
            duplicatesOnly: self::filter($request, 'ganda') === self::DUPLICATES,
            sort: in_array(ltrim($sort, '-'), self::SORTABLE, true) ? $sort : self::DEFAULT_SORT,
        );
    }

    /**
     * The active filters as the kit's `meta.filters` (only what the user chose; the default year is left out).
     *
     * @return array<string, string>
     */
    public function chosen(): array
    {
        return array_filter([
            'tahun' => $this->yearChosen && $this->yearId !== null ? (string) $this->yearId : null,
            'gelombang' => $this->waveId === null ? null : (string) $this->waveId,
            'kelas' => $this->classTypeId === null ? null : (string) $this->classTypeId,
            'status' => $this->status?->value,
            'berkas' => $this->documents?->value,
            'ganda' => $this->duplicatesOnly ? self::DUPLICATES : null,
        ], static fn (?string $value): bool => $value !== null);
    }

    /**
     * What the audit log keeps of an export: the filters and whether a search was used, never the search text
     * (it may be a name or a NISN).
     *
     * @return array<string, mixed>
     */
    public function forAudit(): array
    {
        return [
            'tahun' => $this->yearId,
            ...array_diff_key($this->chosen(), ['tahun' => true]),
            'pencarian' => $this->search !== '',
            'urutan' => $this->sort,
        ];
    }

    private static function filter(Request $request, string $key): string
    {
        $filters = $request->query('filter');
        $value = is_array($filters) ? ($filters[$key] ?? null) : null;

        return is_string($value) ? trim($value) : '';
    }

    private static function id(mixed $value): ?int
    {
        return is_string($value) && preg_match('/^[1-9]\d{0,9}$/', $value) === 1 ? (int) $value : null;
    }
}
