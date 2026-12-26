<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Staff\Http\Controllers;

use App\Http\Frontend\Locales;
use App\Modules\Asisten\Enums\ChoiceKind;
use App\Modules\Asisten\Enums\ChoicePage;
use App\Modules\Asisten\Staff\Support\ChoiceList;
use App\Modules\Pengaturan\Http\Support\Copy;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * The quick choices of the widget: add, change, delete, sort, and back to the built-in list.
 *
 * @phpstan-import-type Content from ChoiceList
 */
final readonly class ChoiceController
{
    public const int LABEL_MAX = 60;

    public const int ANSWER_MAX = 1000;

    public function __construct(private ChoiceList $list) {}

    public function store(Request $request): RedirectResponse
    {
        $content = $this->content($request);

        return $this->attempt(fn () => $this->list->add($content), 'added');
    }

    public function update(Request $request, string $choice): RedirectResponse
    {
        $content = $this->content($request);

        return $this->attempt(fn () => $this->list->update($choice, $content), 'updated');
    }

    public function destroy(string $choice): RedirectResponse
    {
        return $this->attempt(fn () => $this->list->remove($choice), 'deleted');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $request->validate(['ids' => ['required', 'array', 'list', 'max:50'], 'ids.*' => ['string', 'max:60']]);
        $ids = array_values(array_filter((array) $request->input('ids'), is_string(...)));

        return $this->attempt(fn () => $this->list->reorder($ids), 'sorted');
    }

    public function reset(): RedirectResponse
    {
        return $this->attempt(fn () => $this->list->reset(), 'restored');
    }

    /**
     * A refusal about the list as a whole (full, changed by someone else) belongs to no field: it is shown as a notice.
     *
     * @param  Closure(): void  $write
     */
    private function attempt(Closure $write, string $done): RedirectResponse
    {
        try {
            $write();
            Inertia::flash('success', Copy::get('AsistenAdmin.choices.'.$done));
        } catch (ValidationException $exception) {
            Inertia::flash('error', $exception->validator->errors()->first());
        }

        return back(fallback: route('asisten'));
    }

    /**
     * Only the parts that belong to the chosen kind are kept.
     *
     * @return Content
     */
    private function content(Request $request): array
    {
        $kind = $request->input('kind');
        $answers = $kind === ChoiceKind::Answer->value;
        $request->validate([
            'kind' => ['required', Rule::enum(ChoiceKind::class)],
            'page' => [Rule::requiredIf($kind === ChoiceKind::Page->value), Rule::excludeIf($kind !== ChoiceKind::Page->value), Rule::enum(ChoicePage::class)],
            'label' => ['required', 'array'],
            'label.id' => ['required', 'string'],
            'label.*' => ['nullable', 'string', 'max:'.self::LABEL_MAX],
            'answer' => $answers ? ['required', 'array'] : ['exclude'],
            'answer.id' => $answers ? ['required', 'string'] : ['exclude'],
            'answer.*' => $answers ? ['nullable', 'string', 'max:'.self::ANSWER_MAX] : ['exclude'],
        ], [
            'kind' => Copy::get('AsistenAdmin.choices.errors.kind'),
            'page' => Copy::get('AsistenAdmin.choices.errors.page'),
            'label.required' => Copy::get('AsistenAdmin.choices.errors.label'),
            'label.id.required' => Copy::get('AsistenAdmin.choices.errors.label'),
            'label.*.max' => Copy::get('AsistenAdmin.choices.errors.labelMax', ['max' => self::LABEL_MAX]),
            'answer.required' => Copy::get('AsistenAdmin.choices.errors.answer'),
            'answer.id.required' => Copy::get('AsistenAdmin.choices.errors.answer'),
            'answer.*.max' => Copy::get('AsistenAdmin.choices.errors.answerMax', ['max' => self::ANSWER_MAX]),
        ]);

        return [
            'kind' => $request->string('kind')->toString(),
            'label' => self::texts($request->input('label')),
            'page' => $kind === ChoiceKind::Page->value ? $request->string('page')->toString() : null,
            'answer' => $answers ? self::texts($request->input('answer')) : null,
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private static function texts(mixed $input): array
    {
        $texts = [];

        foreach (Locales::ALL as $locale) {
            $text = is_array($input) && is_string($input[$locale] ?? null) ? trim($input[$locale]) : '';
            $texts[$locale] = $text === '' ? null : $text;
        }

        return $texts;
    }
}
