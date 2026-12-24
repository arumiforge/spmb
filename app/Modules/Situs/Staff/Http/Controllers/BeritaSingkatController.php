<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Http\Controllers;

use App\Modules\Pengaturan\Http\Controllers\PendaftaranListController;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Situs\Data\Staff\SiteNewsItemData;
use App\Modules\Situs\Models\SiteNewsItem;
use App\Modules\Situs\Staff\Actions\SaveNewsItem;
use App\Modules\Situs\Staff\Support\Crumbs;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** "Berita singkat" (`situs.kelola`, D-103, D-264): the short messages at the top of every public page. */
final class BeritaSingkatController extends PendaftaranListController
{
    /** Form field => catalogue key. */
    public const array SETTINGS = [
        'enabled' => 'site.ticker.enabled',
        'interval_seconds' => 'site.ticker.interval_seconds',
    ];

    private const array TRANSLATED = ['text'];

    public function __construct(private readonly SettingsForm $form) {}

    public function index(SchoolTime $time): Response
    {
        $today = CarbonImmutable::now($time->zone())->format('Y-m-d');

        return Inertia::render('Situs/Staff/BeritaSingkat', [
            ...Crumbs::page('news'),
            'items' => SiteNewsItem::query()->orderBy('sort_order')->orderBy('id')->get()
                ->map(static fn (SiteNewsItem $item): SiteNewsItemData => SiteNewsItemData::fromModel($item, $today))
                ->all(),
            'textMax' => SaveNewsItem::TEXT_MAX,
            'settings' => [
                'fields' => $this->form->fields(self::SETTINGS),
                'values' => $this->form->values(self::SETTINGS),
            ],
            'publicUrl' => route('beranda', absolute: false),
        ]);
    }

    public function store(Request $request, SaveNewsItem $save): RedirectResponse
    {
        return self::attempt(
            static fn (): SiteNewsItem => $save->handle(self::input($request, self::TRANSLATED)),
            'SitusAdmin.news.saved',
            $this->back(),
            self::TRANSLATED,
        );
    }

    public function update(Request $request, SiteNewsItem $item, SaveNewsItem $save): RedirectResponse
    {
        return self::attempt(
            static fn (): SiteNewsItem => $save->handle(self::input($request, self::TRANSLATED), $item),
            'SitusAdmin.news.saved',
            $this->back(),
            self::TRANSLATED,
        );
    }

    public function active(Request $request, SiteNewsItem $item): RedirectResponse
    {
        $request->validate(['active' => ['required', 'boolean']]);
        $active = $request->boolean('active');

        return self::attempt(
            static fn (): bool => $item->fill(['is_active' => $active])->save(),
            $active ? 'SitusAdmin.news.shown' : 'SitusAdmin.news.hidden',
            $this->back(),
        );
    }

    public function reorder(Request $request): RedirectResponse
    {
        $ids = self::ids($request);

        return self::attempt(
            static fn () => self::saveOrder(SiteNewsItem::query()->get(), $ids),
            'PengaturanPendaftaran.reordered',
            $this->back(),
        );
    }

    public function destroy(SiteNewsItem $item): RedirectResponse
    {
        return self::attempt(static fn (): ?bool => $item->delete(), 'SitusAdmin.news.deleted', $this->back());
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
        return route('situs-admin.berita-singkat', absolute: false);
    }
}
