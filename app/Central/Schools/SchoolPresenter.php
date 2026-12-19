<?php

declare(strict_types=1);

namespace App\Central\Schools;

use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\Domain;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\Schools\Http\SchoolStatusController;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\Models\ProvisioningStepRecord;
use App\Central\Schools\Provisioning\ProvisioningSteps;
use App\Central\Schools\Provisioning\RunStatus;
use App\Central\Schools\Provisioning\StepStatus;
use App\Enums\DomainStatus;
use App\Enums\SchoolStatus;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Page props of the "Sekolah" pages (types in resources/js/pages/Platform/Sekolah/types.ts). Central data only:
 * school rows, domains, plan and the provisioning run. Never reads a school's database (no counts, no children's
 * data) and never sends the temporary password (only whether it can be revealed).
 */
final readonly class SchoolPresenter
{
    public const array SORTABLE = ['name', 'createdAt'];

    public const string DEFAULT_SORT = 'name';

    public const array PER_PAGE = [25, 50, 100];

    public function __construct(private ProvisioningSteps $steps) {}

    /**
     * The list in the `{data, meta}` shape of the DataTable kit: search by name, slug or host, filter by status.
     *
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function table(Request $request): array
    {
        $q = trim($request->string('q')->toString());
        $status = SchoolStatus::tryFrom($request->string('filter.status')->toString());
        $filters = $status instanceof SchoolStatus ? ['status' => $status->value] : [];
        $sort = $request->string('sort')->toString();
        $sort = in_array(ltrim($sort, '-'), self::SORTABLE, true) ? $sort : self::DEFAULT_SORT;
        $perPage = in_array($request->integer('per_page'), self::PER_PAGE, true) ? $request->integer('per_page') : self::PER_PAGE[0];

        $query = School::query()->with(['plan', 'domains' => static fn ($domains) => $domains->where('is_primary', true)]);

        if ($q !== '') {
            $like = '%'.addcslashes(mb_strtolower($q), '%_\\').'%';
            $query->where(static function (Builder $where) use ($like): void {
                $where->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('slug like ?', [$like])
                    ->orWhereIn('id', Domain::query()->select('school_id')->where('host', 'like', $like));
            });
        }

        if ($status instanceof SchoolStatus) {
            $query->where('status', $status->value);
        }

        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $query->orderBy(ltrim($sort, '-') === 'createdAt' ? 'created_at' : 'name', $direction)->orderBy('id');

        $page = $query->paginate($perPage)->withQueryString();

        return [
            'data' => array_values(array_map(self::row(...), $page->items())),
            'meta' => [
                'page' => $page->currentPage(),
                'perPage' => $page->perPage(),
                'total' => $page->total(),
                'lastPage' => $page->lastPage(),
                'sort' => $sort,
                'q' => $q,
                'filters' => (object) $filters,
                'sortable' => self::SORTABLE,
                'defaultSort' => self::DEFAULT_SORT,
                'perPageOptions' => self::PER_PAGE,
                'defaultPerPage' => self::PER_PAGE[0],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(School $school): array
    {
        $primary = $school->domains->firstWhere('is_primary', true);

        return [
            'id' => $school->id,
            'slug' => $school->slug,
            'name' => $school->name,
            'status' => $school->status->value,
            'domain' => $primary instanceof Domain ? $primary->host : null,
            'plan' => $school->plan?->name,
            'createdAt' => $school->created_at?->toIso8601String(),
        ];
    }

    /**
     * The school page: data, domains, checklist (D-203), provisioning log and what the viewer may do.
     *
     * @return array<string, mixed>
     */
    public function detail(School $school, PlatformUser $viewer): array
    {
        $school->loadMissing(['plan', 'domains', 'provisioningRun.steps', 'provisioningRun.starter', 'subscription']);
        $run = $school->provisioningRun;
        $subscription = $school->subscription;

        return [
            'school' => [
                ...self::row($school),
                'database' => $school->database_name,
                'domains' => $school->domains->sortByDesc('is_primary')->values()->map(static fn (Domain $domain): array => [
                    'host' => $domain->host,
                    'primary' => $domain->is_primary,
                    'status' => $domain->status->value,
                ])->all(),
            ],
            'checklist' => $this->checklist($school, $run),
            'run' => $run instanceof ProvisioningRun ? $this->run($run, $viewer) : null,
            'subscription' => $subscription instanceof Subscription ? [
                'status' => $subscription->status->value,
                'statusLabel' => $subscription->status->label(),
                'endsOn' => $subscription->ends_on->toDateString(),
                'held' => $subscription->isHeld(),
                // The status actions then go through the subscription and need a reason (D-230).
                'reasonRequired' => $school->status !== SchoolStatus::Provisioning,
                'path' => '/langganan/'.$school->slug,
            ] : null,
            'abilities' => [
                'suspend' => $this->allows($school, $subscription, SchoolStatus::Suspended),
                'activate' => $this->allows($school, $subscription, SchoolStatus::Active),
                'archive' => $this->allows($school, $subscription, SchoolStatus::Archived),
            ],
        ];
    }

    /**
     * Whether a status action is offered: through the subscription when the school has one (D-230), else R7's rule.
     */
    private function allows(School $school, ?Subscription $subscription, SchoolStatus $to): bool
    {
        if ($subscription instanceof Subscription && $school->status !== SchoolStatus::Provisioning) {
            return SubscriptionChanges::allowsManual($subscription, SchoolStatusController::subscriptionStatus($to));
        }

        return SchoolChanges::allows($school, $to);
    }

    /**
     * @return array<string, mixed>
     */
    private function run(ProvisioningRun $run, PlatformUser $viewer): array
    {
        $labels = $this->steps->labels();

        return [
            'status' => $run->status->value,
            'open' => $run->status->isOpen(),
            'currentStep' => $run->current_step,
            'startedBy' => $run->starter?->name,
            'startedAt' => $run->started_at?->toIso8601String(),
            'finishedAt' => $run->finished_at?->toIso8601String(),
            'canRetry' => $run->status === RunStatus::Failed,
            'canRevealPassword' => SchoolPolicy::mayRevealPassword($viewer, $run),
            'adminName' => $run->option('admin_name'),
            'steps' => $run->steps->map(static fn (ProvisioningStepRecord $step): array => [
                'key' => $step->key,
                'label' => $labels[$step->key] ?? $step->key,
                'status' => $step->status->value,
                'startedAt' => $step->started_at?->toIso8601String(),
                'finishedAt' => $step->finished_at?->toIso8601String(),
                'message' => $step->message,
                'error' => $step->error,
            ])->values()->all(),
        ];
    }

    /**
     * The provisioning checklist of D-203, derived from the run's steps and the central data.
     *
     * @return list<array{key: string, state: string, detail: string|null, detailArgs: list<string>}>
     */
    private function checklist(School $school, ?ProvisioningRun $run): array
    {
        $state = static function (string ...$keys) use ($run, $school): string {
            if (! $run instanceof ProvisioningRun) {
                // A school made before provisioning runs existed (or by a test fixture) is set up already.
                return $school->status === SchoolStatus::Provisioning ? 'pending' : 'done';
            }

            $statuses = $run->steps->whereIn('key', $keys)->map(static fn (ProvisioningStepRecord $step): StepStatus => $step->status);

            return match (true) {
                $statuses->contains(StepStatus::Failed) => 'failed',
                $statuses->isNotEmpty() && $statuses->every(static fn (StepStatus $status): bool => $status === StepStatus::Done) => 'done',
                default => 'pending',
            };
        };

        $domains = $school->domains;
        $dns = match (true) {
            $domains->isEmpty() => ['pending', 'noDomain'],
            $domains->contains(static fn (Domain $domain): bool => $domain->status === DomainStatus::Failed) => ['failed', 'dnsFailed'],
            $domains->every(static fn (Domain $domain): bool => $domain->status === DomainStatus::Ok) => ['done', 'dnsOk'],
            default => ['pending', 'dnsPending'],
        };

        $preset = $run?->option('preset');
        $adminEmail = $run?->option('admin_email');
        $invited = $run?->invited_at !== null;

        return [
            ['key' => 'database', 'state' => $state('database', 'migrate', 'roles'), 'detail' => null, 'detailArgs' => []],
            [
                'key' => 'preset',
                'state' => $state('preset'),
                'detail' => $preset === null ? 'noPreset' : null,
                'detailArgs' => [],
            ],
            ['key' => 'domain', 'state' => $dns[0], 'detail' => $dns[1], 'detailArgs' => []],
            [
                'key' => 'superAdmin',
                'state' => $invited ? 'done' : ($state('super_admin') === 'failed' ? 'failed' : 'pending'),
                'detail' => $invited ? 'invited' : ($adminEmail === null ? 'noAdmin' : null),
                'detailArgs' => $invited && $adminEmail !== null ? [$adminEmail] : [],
            ],
            [
                'key' => 'subscription',
                'state' => $state('plan'),
                'detail' => $school->plan === null ? 'defaultPlan' : 'plan',
                'detailArgs' => $school->plan === null ? [] : [$school->plan->name],
            ],
        ];
    }
}
