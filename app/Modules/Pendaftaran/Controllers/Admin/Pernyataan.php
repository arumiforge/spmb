<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\TranslationInput;
use CodeIgniter\HTTP\RedirectResponse;
use Modules\Pendaftaran\Controllers\Admin\Concerns\SettingsPage;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\ClassTypeModel;

/**
 * Final statements per class (D-116), shown on the Kelas page. Changing the Indonesian text raises the
 * version (ClassStatementModel), so answers already given keep the sentence that was ticked. A
 * statement nobody ticked yet can be deleted; one with answers is switched off instead.
 */
class Pernyataan extends BaseController
{
    use SettingsPage;

    private ClassStatementModel $statements;

    public function __construct()
    {
        $this->statements = model(ClassStatementModel::class);
    }

    /**
     * Statements in display order: those for every class first, then per class in class order.
     *
     * @param list<array<string, mixed>> $classes Classes in display order
     *
     * @return list<array<string, mixed>>
     */
    public static function ordered(array $classes): array
    {
        $rows  = model(ClassStatementModel::class, false)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
        $order = [0 => -1];

        foreach ($classes as $position => $class) {
            $order[(int) $class['id']] = $position;
        }

        usort($rows, static fn (array $a, array $b): int => ($order[(int) $a['class_type_id']] ?? PHP_INT_MAX) <=> ($order[(int) $b['class_type_id']] ?? PHP_INT_MAX));

        return $rows;
    }

    public function create(): RedirectResponse
    {
        return $this->save(null);
    }

    public function update(int $id): RedirectResponse
    {
        $statement = $this->statements->find($id);

        return $statement === null ? $this->notFound() : $this->save($statement);
    }

    public function move(int $id): RedirectResponse
    {
        $statement = $this->statements->find($id);

        if ($statement === null) {
            return $this->notFound();
        }

        $siblings = $this->statements->where('class_type_id', $statement['class_type_id'])
            ->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
        $this->moveRow($this->statements, $siblings, $id, (string) $this->request->getPost('direction'));

        return redirect()->route('kelas')->with('message', lang('Pendaftaran.statements.moved'));
    }

    public function delete(int $id): RedirectResponse
    {
        $statement = $this->statements->find($id);

        if ($statement === null) {
            return $this->notFound();
        }

        if (db_connect()->table('consent_records')->where('statement_id', $id)->countAllResults() > 0) {
            return redirect()->route('kelas')->with('error', lang('Pendaftaran.statements.inUse', [$statement['code']]));
        }

        // Purged, so the code can be used again.
        $this->statements->delete($id, true);

        return redirect()->route('kelas')->with('message', lang('Pendaftaran.statements.deleted', [$statement['code']]));
    }

    /**
     * @param array<string, mixed>|null $statement
     */
    private function save(?array $statement): RedirectResponse
    {
        $rules = [
            'code' => ['label' => lang('Pendaftaran.statements.code'), 'rules' => 'required|max_length[40]|regex_match[/\A[a-z0-9_]+\z/]', 'errors' => ['regex_match' => lang('Pendaftaran.statements.codeInvalid'), 'max_length' => lang('Pendaftaran.statements.codeInvalid')]],
            'text' => ['label' => lang('Pendaftaran.statements.text'), 'rules' => 'required|max_length[1000]'],
        ];

        [$translations, $translationRules] = TranslationInput::read($this->request, ['text' => ['max' => 1000, 'multiline' => true]]);

        if (! $this->validate($rules + $translationRules)) {
            return $this->backWithErrors($this->validator->getErrors());
        }

        $classId = trim((string) $this->request->getPost('class_type_id'));
        $classId = $classId === '' || $classId === 'all' ? null : (int) $classId;

        if ($classId !== null && model(ClassTypeModel::class)->find($classId) === null) {
            return $this->backWithErrors(['class_type_id' => lang('Pendaftaran.statements.scopeInvalid')]);
        }

        $id   = $statement === null ? null : (int) $statement['id'];
        $data = [
            'class_type_id' => $classId,
            'code'          => trim((string) $this->request->getPost('code')),
            'text'          => (string) $this->text('text'),
            'is_required'   => $this->flag('is_required'),
            'is_active'     => $this->flag('is_active'),
        ] + $translations;

        $taken = $this->statements->withDeleted()->where('code', $data['code'])->where('class_type_id', $classId)->where('id !=', $id ?? 0)->countAllResults();

        if ($taken > 0) {
            return $this->backWithErrors(['code' => lang('Pendaftaran.statements.codeTaken', [$data['code']])]);
        }

        if ($id === null) {
            $last               = $this->statements->selectMax('sort_order')->where('class_type_id', $classId)->first();
            $data['sort_order'] = (int) ($last['sort_order'] ?? 0) + 1;
            $this->statements->insert($data);

            return redirect()->route('kelas')->with('message', lang('Pendaftaran.statements.saved'));
        }

        // Moving to another class puts it last there.
        if ((string) $statement['class_type_id'] !== (string) $classId) {
            $last               = $this->statements->selectMax('sort_order')->where('class_type_id', $classId)->first();
            $data['sort_order'] = (int) ($last['sort_order'] ?? 0) + 1;
        }

        $this->statements->update($id, $data);
        $version = (int) $this->statements->find($id)['version'];

        return redirect()->route('kelas')->with('message', $version > (int) $statement['version']
            ? lang('Pendaftaran.statements.savedNewVersion', [$version])
            : lang('Pendaftaran.statements.saved'));
    }

    private function notFound(): RedirectResponse
    {
        return redirect()->route('kelas')->with('error', lang('Pendaftaran.notFound'));
    }
}
