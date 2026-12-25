<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Http\Controllers\Staf;

use App\Http\Controllers\Controller;
use App\Http\Frontend\Locales;
use App\Models\User;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Pengumuman\Announcements\AnnouncementChange;
use App\Modules\Pengumuman\Announcements\AnnouncementDraft;
use App\Modules\Pengumuman\Announcements\Announcements;
use App\Modules\Pengumuman\Enums\AnnouncementKind;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Providers\PengumumanServiceProvider;
use App\Modules\Pengumuman\Refusal;
use App\Modules\Pengumuman\Staff\AnnouncementPresenter;
use App\Modules\Pengumuman\Staff\AnnouncementTable;
use App\Modules\Pengumuman\Support\AnnouncementText;
use App\Modules\Tes\Support\Input;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Writing announcements (/admin/pengumuman, `pengumuman.kelola`; D-124, D-156): the list of the current school year,
 * the form with its preview, and one announcement. Approving is in PengumumanTerbitController; the rules are in
 * App\Modules\Pengumuman\Announcements\Announcements.
 */
final class PengumumanController extends Controller
{
    public function __construct(
        private readonly Announcements $announcements,
        private readonly AnnouncementPresenter $presenter,
        private readonly SchoolTime $time,
    ) {}

    public function index(Request $request, AnnouncementTable $table): Response
    {
        $year = AcademicYear::current();

        return Inertia::render('Pengumuman/Pengumuman/Daftar', [
            'title' => Copy::get('Pengumuman.title'),
            'description' => Copy::get('Pengumuman.subtitle'),
            'breadcrumbs' => [['label' => Copy::get('Pengumuman.title')]],
            'announcements' => $table->page($request, $year),
            'year' => $year?->name,
            'actions' => [
                'index' => $this->url('daftar'),
                'create' => $year instanceof AcademicYear ? $this->url('tambah') : null,
            ],
        ]);
    }

    public function create(): Response|RedirectResponse
    {
        $year = AcademicYear::current();

        if (! $year instanceof AcademicYear) {
            return $this->withoutYear();
        }

        return $this->form($year, null);
    }

    public function store(Request $request): RedirectResponse
    {
        $year = AcademicYear::current();

        if (! $year instanceof AcademicYear) {
            return $this->withoutYear();
        }

        $announcement = $this->announcements->create($year, $this->draft($request, null), $this->staff($request)->id);
        Inertia::flash('success', Copy::get('Pengumuman.created', ['title' => $announcement->title['id']]));

        return redirect($this->url('lihat', $announcement));
    }

    /** The body as the website will show it; nothing is saved. */
    public function preview(Request $request): JsonResponse
    {
        $body = Input::string($request->input('body'));

        if (mb_strlen($body) > Announcements::BODY_MAX) {
            throw ValidationException::withMessages(['body' => Copy::get('Pengumuman.errors.tooLong', ['max' => Announcements::BODY_MAX])]);
        }

        return response()->json(['html' => AnnouncementText::html($body)]);
    }

    public function show(Request $request, Announcement $announcement): Response
    {
        $detail = $this->presenter->detail($announcement);
        $approver = $this->staff($request)->can(PengumumanServiceProvider::APPROVE);
        $draft = $detail['state'] === AnnouncementPresenter::DRAFT;
        $scheduled = $detail['state'] === AnnouncementPresenter::SCHEDULED;
        $results = $announcement->kind === AnnouncementKind::Result;

        return Inertia::render('Pengumuman/Pengumuman/Detail', [
            'title' => $announcement->title['id'],
            'breadcrumbs' => $this->crumbs(Copy::get('Pengumuman.detailTitle')),
            'announcement' => $detail,
            'approveAt' => $this->approveAt($announcement),
            'timezone' => $this->presenter->zone(),
            'limits' => ['reasonMin' => Refusal::REASON_MIN, 'reasonMax' => Refusal::REASON_MAX],
            'abilities' => ['approve' => $approver],
            'actions' => [
                'back' => $this->url('daftar'),
                'edit' => $this->url('ubah', $announcement),
                'delete' => $draft ? $this->url('hapus', $announcement) : null,
                'approve' => $approver && $draft ? $this->url('setujui', $announcement) : null,
                'publish' => $approver && ($draft || $scheduled) ? $this->url('terbitkan', $announcement) : null,
                'return' => $approver && ! $draft ? $this->url('kembalikan', $announcement) : null,
                'results' => $results ? $this->presenter->resultsUrl() : null,
            ],
        ]);
    }

    public function edit(Announcement $announcement): Response
    {
        return $this->form($announcement->academicYear()->firstOrFail(), $announcement);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $change = $this->announcements->update($announcement, $this->draft($request, $announcement));
        $title = $announcement->refresh()->title['id'];

        Inertia::flash('success', match ($change) {
            AnnouncementChange::Unchanged => Copy::get('Pengumuman.unchanged'),
            AnnouncementChange::Saved => Copy::get('Pengumuman.saved', ['title' => $title]),
            AnnouncementChange::Returned => Copy::get('Pengumuman.savedReturned', ['title' => $title]),
        });

        return redirect($this->url('lihat', $announcement));
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $title = $announcement->title['id'];

        try {
            $this->announcements->delete($announcement);
        } catch (ValidationException $exception) {
            Inertia::flash('error', $exception->validator->errors()->first());

            return redirect($this->url('lihat', $announcement));
        }

        Inertia::flash('success', Copy::get('Pengumuman.deleted', ['title' => $title]));

        return redirect($this->url('daftar'));
    }

    private function form(AcademicYear $year, ?Announcement $announcement): Response
    {
        $title = Copy::get($announcement instanceof Announcement ? 'Pengumuman.editTitle' : 'Pengumuman.newTitle');
        $locales = Locales::enabled();
        $values = [
            'kind' => $announcement?->kind->value ?? AnnouncementKind::General->value,
            'wave_id' => (string) ($announcement->wave_id ?? ''),
            'publish_at' => $this->time->local($announcement?->publish_at) ?? '',
            'title' => [],
            'body' => [],
        ];

        foreach ($locales as $locale) {
            $values['title'][$locale] = $announcement->title[$locale] ?? '';
            $values['body'][$locale] = $announcement->body[$locale] ?? '';
        }

        return Inertia::render('Pengumuman/Pengumuman/Formulir', [
            'title' => $title,
            'description' => Copy::get('Pengumuman.formIntro', ['year' => $year->name]),
            'breadcrumbs' => $this->crumbs($title),
            'values' => $values,
            // null while writing a new one
            'state' => $announcement instanceof Announcement ? AnnouncementPresenter::state($announcement) : null,
            'kindLocked' => $announcement instanceof Announcement && $announcement->results()->exists(),
            'waves' => array_values($year->waves()->orderBy('number')->get()
                ->map(static fn (RegistrationWave $wave): array => ['value' => (string) $wave->id, 'label' => $wave->name])->all()),
            'locales' => $locales,
            'timezone' => $this->presenter->zone(),
            'limits' => ['title' => Announcements::TITLE_MAX, 'body' => Announcements::BODY_MAX],
            'actions' => [
                'save' => $announcement instanceof Announcement ? $this->url('perbarui', $announcement) : $this->url('simpan'),
                'cancel' => $announcement instanceof Announcement ? $this->url('lihat', $announcement) : $this->url('daftar'),
                'preview' => $this->url('pratinjau'),
                'results' => $this->presenter->resultsUrl(),
            ],
        ]);
    }

    /**
     * The values of the form. Languages the school switched off are not in the form: their saved text stays.
     *
     * @throws ValidationException
     */
    private function draft(Request $request, ?Announcement $announcement): AnnouncementDraft
    {
        $kind = AnnouncementKind::tryFrom(Input::string($request->input('kind')));

        if (! $kind instanceof AnnouncementKind) {
            throw ValidationException::withMessages(['kind' => Copy::get('Pengumuman.kindInvalid')]);
        }

        $publishAt = Input::string($request->input('publish_at'));

        if ($publishAt !== '' && ! $this->time->isValid($publishAt)) {
            throw ValidationException::withMessages(['publish_at' => Copy::get('Pengumuman.errors.publishAt')]);
        }

        $wave = Input::string($request->input('wave_id'));

        return new AnnouncementDraft(
            $kind,
            $this->texts($request, 'title', $announcement->title ?? []),
            $this->texts($request, 'body', $announcement->body ?? []),
            // An unreadable wave is refused as one of another year.
            $wave === '' ? null : (Input::intOrNull($wave) ?? 0),
            $this->time->toUtcOrNull($publishAt === '' ? null : $publishAt),
        );
    }

    /**
     * @param  array<string, string|null>  $saved
     * @return array<string, string|null>
     */
    private function texts(Request $request, string $field, array $saved): array
    {
        foreach (Locales::enabled() as $locale) {
            $saved[$locale] = Input::string($request->input($field.'.'.$locale));
        }

        return $saved;
    }

    /** What the approve dialog starts with: the proposed time while it is ahead, else now. */
    private function approveAt(Announcement $announcement): string
    {
        $proposed = $announcement->publish_at;
        $at = $proposed !== null && $proposed->isFuture() ? $proposed : CarbonImmutable::now();

        return $this->time->local($at) ?? '';
    }

    private function withoutYear(): RedirectResponse
    {
        Inertia::flash('error', Copy::get('Pengumuman.noYearText'));

        return redirect($this->url('daftar'));
    }

    /**
     * @return list<array{label: string, href?: string}>
     */
    private function crumbs(string $title): array
    {
        return [['label' => Copy::get('Pengumuman.title'), 'href' => $this->url('daftar')], ['label' => $title]];
    }

    private function url(string $name, ?Announcement $announcement = null): string
    {
        return route('pengumuman.'.$name, $announcement instanceof Announcement ? ['announcement' => $announcement->id] : [], absolute: false);
    }

    private function staff(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
