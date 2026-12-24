<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Http\Controllers;

use App\Modules\Pengaturan\Http\Controllers\PendaftaranListController;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Modules\Situs\Data\Staff\SiteQnaItemData;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Modules\Situs\Staff\Actions\RenameQnaTopic;
use App\Modules\Situs\Staff\Actions\SaveQnaItem;
use App\Modules\Situs\Staff\Support\Crumbs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Tanya jawab" (`situs.kelola`, D-104, D-264): the questions of the public page, grouped by topic in the order the
 * website shows them.
 */
final class TanyaJawabController extends PendaftaranListController
{
    /** Form field => catalogue key. */
    public const array SETTINGS = ['enabled' => 'site.qna.enabled'];

    private const array TRANSLATED = ['topic', 'question', 'answer'];

    public function __construct(private readonly SettingsForm $form) {}

    public function index(): Response
    {
        return $this->page(adding: false);
    }

    /** The same page with the form for a new question open. */
    public function create(): Response
    {
        return $this->page(adding: true);
    }

    public function store(Request $request, SaveQnaItem $save): RedirectResponse
    {
        return self::attempt(
            static fn (): SiteQnaItem => $save->handle(self::input($request, self::TRANSLATED)),
            'SitusAdmin.qna.saved',
            $this->back(),
            self::TRANSLATED,
        );
    }

    public function update(Request $request, SiteQnaItem $item, SaveQnaItem $save): RedirectResponse
    {
        return self::attempt(
            static fn (): SiteQnaItem => $save->handle(self::input($request, self::TRANSLATED), $item),
            'SitusAdmin.qna.saved',
            $this->back(),
            self::TRANSLATED,
        );
    }

    public function published(Request $request, SiteQnaItem $item): RedirectResponse
    {
        $request->validate(['active' => ['required', 'boolean']]);
        $active = $request->boolean('active');

        return self::attempt(
            static fn (): bool => $item->fill(['is_published' => $active])->save(),
            $active ? 'SitusAdmin.qna.shown' : 'SitusAdmin.qna.hidden',
            $this->back(),
        );
    }

    /** New name and translations of a topic, for all its questions. */
    public function topic(Request $request, RenameQnaTopic $rename): RedirectResponse
    {
        return self::attempt(
            static fn () => $rename->handle(self::input($request, ['topic'])),
            'SitusAdmin.qna.topicSaved',
            $this->back(),
            ['topic'],
        );
    }

    /** New order: every question from top to bottom, so moving a topic is one request as well. */
    public function reorder(Request $request): RedirectResponse
    {
        $ids = self::ids($request);

        return self::attempt(
            static fn () => self::saveOrder(SiteQnaItem::query()->get(), $ids),
            'PengaturanPendaftaran.reordered',
            $this->back(),
        );
    }

    public function destroy(SiteQnaItem $item): RedirectResponse
    {
        return self::attempt(static fn (): ?bool => $item->delete(), 'SitusAdmin.qna.deleted', $this->back());
    }

    public function settings(Request $request): RedirectResponse
    {
        $request->validate(['enabled' => ['required', 'boolean']]);

        return self::attempt(
            fn () => $this->form->save(self::SETTINGS, $request->only(array_keys(self::SETTINGS))),
            'Pengaturan.saved',
            $this->back(),
        );
    }

    private function back(): string
    {
        return route('situs-admin.tanya-jawab', absolute: false);
    }

    private function page(bool $adding): Response
    {
        return Inertia::render('Situs/Staff/TanyaJawab', [
            ...Crumbs::page('qna'),
            'items' => SiteQnaItemData::collect(SiteQnaItem::query()->orderBy('sort_order')->orderBy('id')->get()),
            'adding' => $adding,
            'settings' => [
                'fields' => $this->form->fields(self::SETTINGS),
                'values' => $this->form->values(self::SETTINGS),
            ],
            'publicUrl' => route('situs.tanya-jawab', absolute: false),
        ]);
    }
}
