<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Http\Controllers\Staf;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Pengumuman\Announcements\Announcements;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Staff\AnnouncementPresenter;
use App\Modules\Tes\Support\Input;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Approving an announcement with its publish time, publishing it now and taking it back to draft (`pengumuman.setujui`;
 * D-124, D-156). Every step returns to the announcement with a toast, or with the error in the open dialog.
 */
final class PengumumanTerbitController extends Controller
{
    /** Error key of a refusal that belongs to no field. */
    private const string GENERAL = 'announcement';

    public function __construct(
        private readonly Announcements $announcements,
        private readonly AnnouncementPresenter $presenter,
        private readonly SchoolTime $time,
    ) {}

    public function approve(Request $request, Announcement $announcement): RedirectResponse
    {
        return $this->attempt($announcement, function () use ($request, $announcement): string {
            $input = $request->input('publish_at');

            if (! $this->time->isValid($input)) {
                throw ValidationException::withMessages(['publish_at' => Copy::get('Pengumuman.errors.publishAt')]);
            }

            $approved = $this->announcements->approve($announcement, $this->time->toUtc($input), $this->staff($request)->id);

            return $approved->isVisible()
                ? Copy::get('Pengumuman.approvedNow', ['title' => $approved->title['id']])
                : Copy::get('Pengumuman.approvedLater', ['title' => $approved->title['id'], 'when' => $this->presenter->when($approved->publish_at) ?? '']);
        });
    }

    public function publish(Request $request, Announcement $announcement): RedirectResponse
    {
        return $this->attempt($announcement, function () use ($request, $announcement): string {
            $results = $this->announcements->publishNow($announcement, $this->staff($request)->id);
            $title = $announcement->title['id'];

            return $results > 0
                ? Copy::get('Pengumuman.publishedResults', ['title' => $title, 'count' => $results])
                : Copy::get('Pengumuman.published', ['title' => $title]);
        });
    }

    public function giveBack(Request $request, Announcement $announcement): RedirectResponse
    {
        return $this->attempt($announcement, function () use ($request, $announcement): string {
            $this->announcements->returnToDraft($announcement, Input::string($request->input('reason')));

            return Copy::get('Pengumuman.returned', ['title' => $announcement->title['id']]);
        });
    }

    /**
     * @param  Closure(): string  $change  returns the success text
     */
    private function attempt(Announcement $announcement, Closure $change): RedirectResponse
    {
        $back = redirect(route('pengumuman.lihat', ['announcement' => $announcement->id], absolute: false));

        try {
            Inertia::flash('success', $change());
        } catch (ValidationException $exception) {
            if (! $exception->validator->errors()->has(self::GENERAL)) {
                return $back->withErrors($exception->errors());
            }

            Inertia::flash('error', $exception->validator->errors()->first(self::GENERAL));
        }

        return $back;
    }

    private function staff(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
