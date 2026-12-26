<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Staff\Support;

use App\Modules\Asisten\Enums\AnswerKind;
use App\Modules\Asisten\Models\AsistenQuestion;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Platform\Settings\Contracts\SchoolSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;

/**
 * What visitors asked (`asisten_questions`, D-110) for the staff page: totals per kind of answer, the questions asked
 * most, and the newest ones. The table holds no data about the visitor, so there is nothing to hide here.
 *
 * Query string: `rentang` (days, or `semua`), `sering` (which questions the "most asked" list shows) and the table's
 * `q`, `filter[jenis]`, `per_page`, `page`. Unknown values fall back to the default.
 */
final readonly class QuestionLog
{
    public const array RANGES = ['7', '30', '90', self::ALL];

    public const string ALL = 'semua';

    /** Most asked: only what Tanya Jawab did not answer, or everything typed. */
    public const array TOP = ['belum', self::ALL];

    private const string DEFAULT_RANGE = '30';

    private const int TOP_ROWS = 10;

    private const array PER_PAGE = [25, 50, 100];

    public string $range;

    public string $top;

    private string $zone;

    public function __construct(private Request $request, private SchoolSettings $settings, SchoolTime $time)
    {
        $this->zone = $time->zone();
        $this->range = $this->choice('rentang', self::RANGES, self::DEFAULT_RANGE);
        $this->top = $this->choice('sering', self::TOP, self::TOP[0]);
    }

    /**
     * @return array<string, int> every kind of answer => number of questions
     */
    public function totals(): array
    {
        $counts = $this->inRange()->toBase()->selectRaw('answered_by, count(*) AS total')->groupBy('answered_by')->pluck('total', 'answered_by');
        $totals = [];

        foreach (AnswerKind::cases() as $kind) {
            $total = $counts->get($kind->value);
            $totals[$kind->value] = is_numeric($total) ? (int) $total : 0;
        }

        return $totals;
    }

    /**
     * Typed questions grouped by their key (small differences in writing count as one), with the newest wording and
     * how the last one was answered. Pressed quick choices are no questions and stay out.
     *
     * @return list<array{key: string, question: string, count: int, kind: string}>
     */
    public function mostAsked(): array
    {
        $rows = $this->inRange()->toBase()
            ->when($this->top !== self::ALL, static fn ($query) => $query->whereIn('answered_by', AnswerKind::unanswered()))
            ->where('answered_by', '!=', AnswerKind::Choice->value)
            ->where('question_key', '!=', '')
            ->selectRaw('question_key, count(*) AS total, max(created_at) AS last_at, (array_agg(question ORDER BY created_at DESC, id DESC))[1] AS example, (array_agg(answered_by ORDER BY created_at DESC, id DESC))[1] AS kind')
            ->groupBy('question_key')
            ->orderByDesc('total')->latest('last_at')->orderBy('question_key')
            ->limit(self::TOP_ROWS)
            ->get();

        return array_values($rows->map(static fn (object $row): array => [
            'key' => self::string($row->question_key ?? null),
            'question' => self::string($row->example ?? null),
            'count' => is_numeric($row->total ?? null) ? (int) $row->total : 0,
            'kind' => self::string($row->kind ?? null),
        ])->all());
    }

    /**
     * The newest questions in the DataTable kit's shape.
     *
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function newest(): array
    {
        $search = mb_substr(trim($this->request->string('q')->toString()), 0, 100);
        $filter = $this->request->query('filter');
        $kind = AnswerKind::tryFrom(is_array($filter) && is_string($filter['jenis'] ?? null) ? $filter['jenis'] : '');
        $default = $this->defaultPerPage();
        $options = array_values(array_unique([$default, ...self::PER_PAGE]));
        sort($options);
        $chosen = $this->request->integer('per_page');

        $page = $this->inRange()
            ->when($search !== '', static fn (Builder $query): Builder => $query->where('question', 'ilike', '%'.addcslashes($search, '%_\\').'%'))
            ->when($kind instanceof AnswerKind, static fn (Builder $query): Builder => $query->where('answered_by', $kind))
            ->latest()->latest('id')
            ->paginate(in_array($chosen, $options, true) ? $chosen : $default);

        return [
            'data' => array_map(fn (AsistenQuestion $row): array => [
                'id' => $row->id,
                'question' => $row->question,
                'kind' => $row->answered_by->value,
                'locale' => $row->locale,
                'at' => $row->created_at?->toImmutable()->setTimezone($this->zone)->translatedFormat('j F Y, H.i') ?? '',
            ], array_values($page->items())),
            'meta' => [
                'page' => $page->currentPage(),
                'perPage' => $page->perPage(),
                'total' => $page->total(),
                'lastPage' => $page->lastPage(),
                'sort' => null,
                'q' => $search,
                'filters' => (object) array_filter(['jenis' => $kind?->value]),
                'sortable' => [],
                'defaultSort' => null,
                'perPageOptions' => $options,
                'defaultPerPage' => $default,
            ],
        ];
    }

    public function hasRecords(): bool
    {
        return AsistenQuestion::query()->exists();
    }

    /**
     * Whole days of the school's time zone, today included.
     *
     * @return Builder<AsistenQuestion>
     */
    private function inRange(): Builder
    {
        $query = AsistenQuestion::query();

        return $this->range === self::ALL ? $query : $query->where('created_at', '>=', $this->from());
    }

    private function from(): CarbonImmutable
    {
        return Date::now($this->zone)->toImmutable()->startOfDay()->subDays((int) $this->range - 1)->utc();
    }

    /**
     * @param  list<string>  $allowed
     */
    private function choice(string $name, array $allowed, string $default): string
    {
        $value = $this->request->query($name);

        return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
    }

    private function defaultPerPage(): int
    {
        $value = $this->settings->get('staff.list_page_size', 25);

        return is_int($value) && $value >= 10 && $value <= 100 ? $value : 25;
    }

    private static function string(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
