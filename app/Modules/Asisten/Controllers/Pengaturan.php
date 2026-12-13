<?php

declare(strict_types=1);

namespace Modules\Asisten\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Libraries\Locales;
use App\Libraries\TranslationInput;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Asisten\Libraries\AiGateway;
use Modules\Asisten\Libraries\AvatarStorage;
use Modules\Asisten\Libraries\QuickChoices;
use Modules\Situs\Libraries\AdminPage;
use Modules\Situs\Libraries\FooterLinks;
use Modules\Situs\Libraries\SiteLink;
use RuntimeException;

/**
 * Website → Tanya Asisten (asisten.atur, Admin Sekolah, D-110; React page `Asisten/Admin/Pengaturan`): switch the
 * widget on or off, the greeting (with optional English/Arabic), the assistant picture and the quick choices
 * (added and edited in a dialog, put in order by dragging). Changes are
 * audited as settings_updated (groups Asisten and AsistenQuickChoices).
 */
class Pengaturan extends BaseController
{
    private const GREETING_MAX = 300;
    private const LABEL_MAX    = 40;
    private const ANSWER_MAX   = 2000;

    public function index(): ResponseInterface
    {
        return $this->page(null);
    }

    public function update(): RedirectResponse
    {
        $post = [
            'greeting' => trim(str_replace("\r\n", "\n", (string) $this->request->getPost('greeting'))),
        ];
        $rules = [
            'greeting' => ['label' => lang('Asisten.fieldGreeting'), 'rules' => 'permit_empty|max_length[' . self::GREETING_MAX . ']', 'errors' => ['max_length' => lang('Asisten.greetingTooLong', [self::GREETING_MAX])]],
        ];
        [$translations, $translationRules] = TranslationInput::read($this->request, ['greeting' => ['max' => self::GREETING_MAX, 'multiline' => true]], false);
        $post += $translations;

        $picture = $this->request->getFile('avatar');

        if (! $this->validateData($post, $rules + $translationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $old = [];
        $new = [];

        if ($picture !== null && $picture->getError() !== UPLOAD_ERR_NO_FILE) {
            try {
                $stored = AvatarStorage::storeUpload($picture);
            } catch (RuntimeException $e) {
                return redirect()->back()->withInput()->with('errors', ['avatar' => $e->getMessage()]);
            }

            $old['avatar'] = AvatarStorage::replace($stored);
            $new['avatar'] = $stored;
        }

        $values = ['enabled' => $this->request->getPost('enabled') === '1'] + $post;

        foreach ($values as $key => $value) {
            $current = setting('Asisten.' . $key);

            if ($current !== $value) {
                $old[$key] = $current;
                $new[$key] = $value;
                setting('Asisten.' . $key, $value);
            }
        }

        if ($new !== []) {
            service('audit')->log('settings_updated', 'settings', 'Asisten', $old, $new, 'Pengaturan Tanya Asisten diubah');
        }

        return redirect()->route('asisten.admin')->with('message', lang('Asisten.saved'));
    }

    public function removePicture(): RedirectResponse
    {
        $current = (string) setting('Asisten.avatar');

        if ($current !== '') {
            AvatarStorage::replace('');
            service('audit')->log('settings_updated', 'settings', 'Asisten', ['avatar' => $current], ['avatar' => ''], 'Gambar Tanya Asisten dihapus');
        }

        return redirect()->route('asisten.admin')->with('message', lang('Asisten.pictureRemoved'));
    }

    /**
     * The page with the "Tambah pilihan" dialog open.
     */
    public function newChoice(): RedirectResponse|ResponseInterface
    {
        if (count(QuickChoices::all()) >= QuickChoices::MAX) {
            return redirect()->route('asisten.admin')->with('error', lang('Asisten.choicesFull', [QuickChoices::MAX]));
        }

        return $this->page('new');
    }

    public function createChoice(): RedirectResponse
    {
        $choices = QuickChoices::all();

        if (count($choices) >= QuickChoices::MAX) {
            return redirect()->route('asisten.admin')->with('error', lang('Asisten.choicesFull', [QuickChoices::MAX]));
        }

        $choice = $this->postedChoice();

        if ($choice === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $choices[] = $choice;
        QuickChoices::save($choices, 'Pilihan cepat Tanya Asisten ditambah: ' . $choice['label']);

        return redirect()->route('asisten.admin')->with('message', lang('Asisten.choiceSaved'));
    }

    /**
     * The page with the "Ubah pilihan" dialog of the choice at $position open.
     */
    public function editChoice(int $position): RedirectResponse|ResponseInterface
    {
        if (QuickChoices::find($position) === null) {
            return redirect()->route('asisten.admin')->with('error', lang('Asisten.choiceNotFound'));
        }

        return $this->page($position);
    }

    public function updateChoice(int $position): RedirectResponse
    {
        $choices = QuickChoices::all();

        if (! isset($choices[$position - 1])) {
            return redirect()->route('asisten.admin')->with('error', lang('Asisten.choiceNotFound'));
        }

        $choice = $this->postedChoice();

        if ($choice === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Translations of a switched-off language are not on the form: keep them.
        foreach (array_diff(Locales::ALL, Locales::enabled()) as $locale) {
            foreach (['label', 'answer'] as $field) {
                if (isset($choices[$position - 1][$field . '_' . $locale])) {
                    $choice[$field . '_' . $locale] = $choices[$position - 1][$field . '_' . $locale];
                }
            }
        }

        $choices[$position - 1] = QuickChoices::clean($choice);
        QuickChoices::save($choices, 'Pilihan cepat Tanya Asisten diubah: ' . $choice['label']);

        return redirect()->route('asisten.admin')->with('message', lang('Asisten.choiceSaved'));
    }

    /**
     * New order of the quick choices: `ids` are all positions (1-based) in the new order.
     */
    public function reorderChoices(): RedirectResponse
    {
        $choices = QuickChoices::all();
        $order   = AdminPage::order($this->request->getPost('ids'), range(1, max(count($choices), 1)));

        if ($order === null || $choices === []) {
            return redirect()->route('asisten.admin')->with('error', lang('Asisten.orderInvalid'));
        }

        QuickChoices::save(array_map(static fn (int $position): array => $choices[$position - 1], $order), 'Urutan pilihan cepat Tanya Asisten diubah');

        return redirect()->route('asisten.admin')->with('message', lang('Asisten.orderSaved'));
    }

    public function deleteChoice(int $position): RedirectResponse
    {
        $choices = QuickChoices::all();

        if (! isset($choices[$position - 1])) {
            return redirect()->route('asisten.admin')->with('error', lang('Asisten.choiceNotFound'));
        }

        $label = $choices[$position - 1]['label'];
        array_splice($choices, $position - 1, 1);
        QuickChoices::save($choices, 'Pilihan cepat Tanya Asisten dihapus: ' . $label);

        return redirect()->route('asisten.admin')->with('message', lang('Asisten.choiceDeleted', [$label]));
    }

    public function resetChoices(): RedirectResponse
    {
        QuickChoices::reset();

        return redirect()->route('asisten.admin')->with('message', lang('Asisten.choicesReset'));
    }

    /**
     * The React page `Asisten/Admin/Pengaturan`; $editing opens the add ('new') or edit (position) dialog.
     */
    private function page(int|string|null $editing): ResponseInterface
    {
        $nav     = public_nav();
        $choices = [];
        $all     = QuickChoices::all();
        $hasWa   = (string) setting('School.whatsapp') !== '';

        foreach ($all as $index => $choice) {
            $position  = $index + 1;
            $choices[] = [
                'id'        => $position,
                'kind'      => $choice['kind'],
                'label'     => $choice['label'],
                'url'       => (string) ($choice['url'] ?? ''),
                'preview'   => mb_strimwidth((string) ($choice['answer'] ?? ''), 0, 110, '…'),
                'available' => match ($choice['kind']) {
                    'link'     => FooterLinks::available((string) ($choice['url'] ?? ''), $nav),
                    'whatsapp' => $hasWa,
                    default    => true,
                },
                'values' => [
                    'kind'   => $choice['kind'],
                    'label'  => $choice['label'],
                    'url'    => (string) ($choice['url'] ?? ''),
                    'answer' => (string) ($choice['answer'] ?? ''),
                ] + AdminPage::translations($choice, ['label', 'answer']),
                'links' => [
                    'update' => url_to('asisten.pilihan.ubah', $position),
                    'delete' => url_to('asisten.pilihan.hapus', $position),
                ],
            ];
        }

        $user = auth()->user();

        return Inertia::render('Asisten/Admin/Pengaturan', [
            'title'       => lang('Asisten.adminTitle'),
            'description' => lang('Asisten.adminIntro'),
            'breadcrumbs' => [
                ['label' => lang('App.dashboard'), 'url' => site_url('admin')],
                ['label' => 'Website'],
                ['label' => lang('Asisten.adminTitle')],
            ],
            'values' => [
                'enabled'  => (bool) setting('Asisten.enabled'),
                'greeting' => (string) setting('Asisten.greeting'),
            ] + AdminPage::translations(['greeting_en' => setting('Asisten.greeting_en'), 'greeting_ar' => setting('Asisten.greeting_ar')], ['greeting']),
            'enabled'         => (bool) setting('Asisten.enabled'),
            'greetingDefault' => lang('Asisten.greetingDefault', [(string) setting('School.name')]),
            'picture'         => AvatarStorage::url(),
            'choices'         => $choices,
            'custom'          => QuickChoices::isCustom(),
            'full'            => count($all) >= QuickChoices::MAX,
            'max'             => QuickChoices::MAX,
            'editing'         => $editing,
            'aiOn'            => AiGateway::available(),
            'hasWhatsapp'     => $hasWa,
            'how'             => array_values((array) lang('Asisten.howItems')),
            'locales'         => AdminPage::locales(),
            'limits'          => ['greeting' => self::GREETING_MAX, 'label' => self::LABEL_MAX, 'answer' => self::ANSWER_MAX, 'url' => 255, 'pictureKb' => AvatarStorage::MAX_KB],
            'links'           => [
                'action'        => url_to('asisten.admin'),
                'removePicture' => url_to('asisten.gambar.hapus'),
                'create'        => url_to('asisten.pilihan.tambah'),
                'order'         => url_to('asisten.pilihan.urutkan'),
                'reset'         => url_to('asisten.pilihan.kembalikan'),
                'ai'            => $user !== null && $user->can('asisten.ai') ? url_to('asisten.ai') : null,
                'log'           => url_to('asisten.pertanyaan'),
            ],
        ], lang: ['Asisten', 'App']);
    }

    /**
     * Validated choice from the form, or null (errors in $this->validator).
     *
     * @return array<string, string>|null
     */
    private function postedChoice(): ?array
    {
        $kind = (string) $this->request->getPost('kind');
        $post = [
            'kind'   => in_array($kind, QuickChoices::KINDS, true) ? $kind : '',
            'label'  => trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost('label'))),
            'url'    => trim((string) $this->request->getPost('url')),
            'answer' => trim(str_replace("\r\n", "\n", (string) $this->request->getPost('answer'))),
        ];

        $rules = [
            'kind'  => ['label' => lang('Asisten.fieldKind'), 'rules' => 'required', 'errors' => ['required' => lang('Asisten.kindRequired')]],
            'label' => ['label' => lang('Asisten.fieldLabel'), 'rules' => 'required|max_length[' . self::LABEL_MAX . ']', 'errors' => ['required' => lang('Asisten.labelRequired'), 'max_length' => lang('Asisten.labelTooLong', [self::LABEL_MAX])]],
        ];

        if ($post['kind'] === 'link') {
            $rules['url'] = ['label' => lang('Asisten.fieldUrl'), 'rules' => 'required', 'errors' => ['required' => lang('Asisten.urlRequired')]];
        }

        if ($post['kind'] === 'answer') {
            $rules['answer'] = ['label' => lang('Asisten.fieldAnswer'), 'rules' => 'required|max_length[' . self::ANSWER_MAX . ']', 'errors' => ['required' => lang('Asisten.answerRequired'), 'max_length' => lang('Asisten.answerTooLong', [number_format(self::ANSWER_MAX, 0, ',', '.')])]];
        }

        [$translations, $translationRules] = TranslationInput::read($this->request, [
            'label'  => ['max' => self::LABEL_MAX],
            'answer' => ['max' => self::ANSWER_MAX, 'multiline' => true],
        ], false);
        $post += $translations;

        if (! $this->validateData($post, $rules + $translationRules)) {
            return null;
        }

        if ($post['kind'] === 'link') {
            $url = SiteLink::normalise($post['url']);

            if ($url === null || $url === '') {
                $this->validator->setError('url', lang('Asisten.urlInvalid'));

                return null;
            }

            $post['url'] = $url;
        }

        return QuickChoices::clean($post);
    }
}
