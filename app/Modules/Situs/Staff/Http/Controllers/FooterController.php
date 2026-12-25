<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Modules\Situs\Contracts\AnnouncementPages;
use App\Modules\Situs\Staff\Actions\SaveFooter;
use App\Modules\Situs\Staff\Support\Crumbs;
use App\Modules\Situs\Staff\Support\FooterRows;
use App\Modules\Situs\Support\Chrome\FooterLinks;
use App\Modules\Situs\Support\Chrome\Navigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Menu dan kaki halaman" (`situs.kelola`, D-105, D-264): the pages in the public menu, and the links and closing
 * text of the footer.
 */
final readonly class FooterController
{
    /** Route name => its label in lang/<locale>/Situs.php. */
    private const array LABELS = [
        'situs.persyaratan' => 'Situs.nav.requirements',
        'situs.jadwal' => 'Situs.nav.schedule',
        'situs.tanya-jawab' => 'Situs.nav.qna',
        'situs.panduan' => 'Situs.nav.guide',
        AnnouncementPages::LIST => 'Situs.nav.announcements',
    ];

    public function __construct(private SettingsForm $form, private Navigation $navigation) {}

    public function show(): Response
    {
        $values = $this->form->values(SaveFooter::FIELDS);

        return Inertia::render('Situs/Staff/Footer', [
            ...Crumbs::page('footer', 'SitusTampilan'),
            'values' => [...$values, 'links' => FooterRows::rows($values['links'])],
            'pages' => $this->pages(),
            'linkMax' => FooterLinks::MAX,
            'publicUrl' => route('beranda', absolute: false),
        ]);
    }

    public function update(Request $request, SaveFooter $save): RedirectResponse
    {
        /** @var array<string, mixed> $input */
        $input = $request->only(array_keys(SaveFooter::FIELDS));
        $save->handle($input);
        Inertia::flash('success', Copy::get('SitusTampilan.footer.saved'));

        return to_route('situs-admin.footer');
    }

    /**
     * The pages staff can put in the menu or link in the footer; `open` is false while visitors cannot open them.
     *
     * @return list<array{key: string, path: string, label: string, open: bool}>
     */
    private function pages(): array
    {
        $open = array_column($this->navigation->pages(), 'route');
        $pages = [];

        foreach (FooterLinks::PAGE_PATHS as $path => $route) {
            $pages[] = [
                'key' => Navigation::MENU_KEYS[$route],
                'path' => $path,
                'label' => Copy::get(self::LABELS[$route]),
                'open' => in_array($route, $open, true),
            ];
        }

        return $pages;
    }
}
