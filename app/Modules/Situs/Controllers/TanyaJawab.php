<?php

declare(strict_types=1);

namespace Modules\Situs\Controllers;

use App\Controllers\BaseController;
use App\Libraries\Inertia\Inertia;
use App\Libraries\TranslationInput;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Situs\Libraries\AdminPage;
use Modules\Situs\Models\SiteQuestionModel;

/**
 * Admin screen for the public /tanya-jawab page (D-072), the React page `Situs/Admin/TanyaJawab`: questions
 * grouped by topic, add and edit in a dialog (`tambah` and `<id>/ubah` open it), show or hide, delete, and
 * drag to order questions inside a topic and whole topics (`urutkan`, `topik/urutkan`). Permission
 * situs.kelola. Changes go through the audited SiteQuestionModel.
 */
class TanyaJawab extends BaseController
{
    public const TOPIC_MAX    = 80;
    public const QUESTION_MAX = 200;
    public const ANSWER_MAX   = 5000;

    private SiteQuestionModel $questions;

    public function __construct()
    {
        $this->questions = model(SiteQuestionModel::class);
    }

    public function index(): ResponseInterface
    {
        return $this->page(null);
    }

    /**
     * GET tambah: the list with the add dialog open. ?topik= and ?pertanyaan= fill it in ("Tambah ke topik
     * ini", and "Jadikan tanya jawab" from Tanya Asisten, D-110).
     */
    public function new(): ResponseInterface
    {
        return $this->page('new');
    }

    public function create(): RedirectResponse
    {
        $data = $this->posted();

        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data['sort_order'] = $this->questions->nextSortOrder();
        $this->questions->insert($data);
        $this->questions->normalise();

        return redirect()->route('situs.tanya-jawab.admin')->with('message', lang('Situs.qaSaved'));
    }

    /**
     * GET <id>/ubah: the list with the question's edit dialog open.
     */
    public function edit(int $id): RedirectResponse|ResponseInterface
    {
        if ($this->questions->find($id) === null) {
            return redirect()->route('situs.tanya-jawab.admin')->with('error', lang('Situs.qaNotFound'));
        }

        return $this->page($id);
    }

    public function update(int $id): RedirectResponse
    {
        if ($this->questions->find($id) === null) {
            return redirect()->route('situs.tanya-jawab.admin')->with('error', lang('Situs.qaNotFound'));
        }

        $data = $this->posted();

        if ($data === null) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->questions->update($id, $data);
        $this->questions->normalise();

        return redirect()->route('situs.tanya-jawab.admin')->with('message', lang('Situs.qaSaved'));
    }

    /**
     * POST urutkan: the questions of one topic in a new order (ids = every question id of that topic).
     */
    public function reorder(): RedirectResponse
    {
        $ids = $this->request->getPost('ids');
        $ok  = is_array($ids) && array_is_list($ids) && $ids !== []
            && array_filter($ids, static fn ($id): bool => ! is_string($id) || ! ctype_digit($id)) === []
            && $this->questions->reorderTopic(array_map('intval', $ids));

        return $ok
            ? redirect()->route('situs.tanya-jawab.admin')->with('message', lang('Situs.orderSaved'))
            : redirect()->route('situs.tanya-jawab.admin')->with('error', lang('Situs.orderInvalid'));
    }

    /**
     * POST topik/urutkan: whole topics in a new order (ids = every topic name).
     */
    public function reorderTopics(): RedirectResponse
    {
        $topics = $this->request->getPost('ids');
        $ok     = is_array($topics) && array_is_list($topics) && $topics !== []
            && array_filter($topics, static fn ($topic): bool => ! is_string($topic)) === []
            && $this->questions->reorderTopics($topics);

        return $ok
            ? redirect()->route('situs.tanya-jawab.admin')->with('message', lang('Situs.orderSaved'))
            : redirect()->route('situs.tanya-jawab.admin')->with('error', lang('Situs.orderInvalid'));
    }

    /**
     * Shows (tampil = 1) or hides (tampil = 0) a question on the public page.
     */
    public function publish(int $id): RedirectResponse
    {
        $question = $this->questions->find($id);

        if ($question === null) {
            return redirect()->route('situs.tanya-jawab.admin')->with('error', lang('Situs.qaNotFound'));
        }

        $show = $this->request->getPost('tampil') === '1';

        if ($show && SiteQuestionModel::needsSchoolInput($question)) {
            return redirect()->route('situs.tanya-jawab.admin')->with('error', lang('Situs.qaPlaceholderError'));
        }

        if ((bool) $question['is_published'] !== $show) {
            $this->questions->update($id, ['is_published' => (int) $show]);
        }

        return redirect()->route('situs.tanya-jawab.admin')->with('message', lang($show ? 'Situs.qaShown' : 'Situs.qaHidden', [$question['question']]));
    }

    public function delete(int $id): RedirectResponse
    {
        if ($this->questions->find($id) === null) {
            return redirect()->route('situs.tanya-jawab.admin')->with('error', lang('Situs.qaNotFound'));
        }

        $this->questions->delete($id);

        return redirect()->route('situs.tanya-jawab.admin')->with('message', lang('Situs.qaDeleted'));
    }

    /**
     * @param 'new'|int|null $editing question id whose dialog opens, 'new' for the add dialog
     */
    private function page(int|string|null $editing): ResponseInterface
    {
        $all    = $this->questions->ordered();
        $fields = ['topic', 'question', 'answer'];
        $groups = array_map(static fn (array $group): array => [
            'topic' => $group['topic'],
            'items' => array_map(static fn (array $row): array => [
                'id'         => (int) $row['id'],
                'question'   => (string) $row['question'],
                'preview'    => self::preview((string) $row['answer']),
                'published'  => (bool) $row['is_published'],
                'incomplete' => SiteQuestionModel::needsSchoolInput($row),
                'values'     => [
                    'topic'        => (string) $row['topic'],
                    'question'     => (string) $row['question'],
                    'answer'       => (string) $row['answer'],
                    'is_published' => (bool) $row['is_published'],
                ] + AdminPage::translations($row, $fields),
                'links' => [
                    'update'  => url_to('situs.tanya-jawab.ubah', (int) $row['id']),
                    'publish' => url_to('situs.tanya-jawab.tampilkan', (int) $row['id']),
                    'delete'  => url_to('situs.tanya-jawab.hapus', (int) $row['id']),
                ],
            ], $group['items']),
        ], SiteQuestionModel::group($all));

        return Inertia::render('Situs/Admin/TanyaJawab', [
            'title'       => lang('Situs.qaAdminTitle'),
            'description' => lang('Situs.qaAdminIntro'),
            'breadcrumbs' => AdminPage::breadcrumbs(lang('Situs.qaAdminTitle')),
            'groups'      => $groups,
            'incomplete'  => count(array_filter($all, SiteQuestionModel::needsSchoolInput(...))),
            'editing'     => $editing,
            // ?topik= and ?pertanyaan= fill in a new question.
            'prefill' => [
                'topic'    => mb_substr(trim((string) $this->request->getGet('topik')), 0, self::TOPIC_MAX),
                'question' => mb_substr(trim((string) $this->request->getGet('pertanyaan')), 0, self::QUESTION_MAX),
            ],
            'locales' => AdminPage::locales(),
            'limits'  => ['topic' => self::TOPIC_MAX, 'question' => self::QUESTION_MAX, 'answer' => self::ANSWER_MAX],
            'links'   => [
                'index'      => url_to('situs.tanya-jawab.admin'),
                'create'     => url_to('situs.tanya-jawab.tambah'),
                'order'      => url_to('situs.tanya-jawab.urutkan'),
                'topicOrder' => url_to('situs.tanya-jawab.topik-urutkan'),
                'site'       => url_to('situs.tanya-jawab'),
            ],
        ], lang: ['Situs', 'App']);
    }

    /**
     * The answer as one short line of plain text for the list.
     */
    private static function preview(string $markdown): string
    {
        $text = trim((string) preg_replace(['/\[([^\]]*)\]\([^)]*\)/', '/[*_`#>]+/', '/\s+/u'], ['$1', '', ' '], $markdown));

        return mb_strlen($text) > 160 ? rtrim(mb_substr($text, 0, 157)) . '…' : $text;
    }

    /**
     * Validated question data from the form, or null (errors in $this->validator).
     *
     * @return array<string, mixed>|null
     */
    private function posted(): ?array
    {
        $post = [
            'topic'        => trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost('topic'))),
            'question'     => trim((string) preg_replace('/\s+/u', ' ', (string) $this->request->getPost('question'))),
            'answer'       => trim(str_replace("\r\n", "\n", (string) $this->request->getPost('answer'))),
            'is_published' => (int) ($this->request->getPost('is_published') === '1'),
        ];

        $rules = [
            'topic'    => ['label' => lang('Situs.qaFieldTopic'), 'rules' => 'required|max_length[' . self::TOPIC_MAX . ']', 'errors' => ['required' => lang('Situs.qaTopicRequired'), 'max_length' => lang('Situs.qaTopicTooLong')]],
            'question' => ['label' => lang('Situs.qaFieldQuestion'), 'rules' => 'required|max_length[' . self::QUESTION_MAX . ']', 'errors' => ['required' => lang('Situs.qaQuestionRequired'), 'max_length' => lang('Situs.qaQuestionTooLong')]],
            'answer'   => ['label' => lang('Situs.qaFieldAnswer'), 'rules' => 'required|max_length[' . self::ANSWER_MAX . ']', 'errors' => ['required' => lang('Situs.qaAnswerRequired'), 'max_length' => lang('Situs.qaAnswerTooLong')]],
        ];

        // Optional English/Arabic versions (D-109).
        [$translations, $translationRules] = TranslationInput::read($this->request, [
            'topic'    => ['max' => self::TOPIC_MAX],
            'question' => ['max' => self::QUESTION_MAX],
            'answer'   => ['max' => self::ANSWER_MAX, 'multiline' => true],
        ]);
        $post += $translations;

        if (! $this->validateData($post, $rules + $translationRules)) {
            return null;
        }

        if ($post['is_published'] === 1 && SiteQuestionModel::needsSchoolInput($post)) {
            $this->validator->setError('answer', lang('Situs.qaPlaceholderError'));

            return null;
        }

        return $post;
    }
}
