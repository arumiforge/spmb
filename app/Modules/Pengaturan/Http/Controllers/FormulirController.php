<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Models\User;
use App\Modules\Pengaturan\Actions\DiscardFormDraft;
use App\Modules\Pengaturan\Actions\EnsureStandardForm;
use App\Modules\Pengaturan\Actions\PublishForm;
use App\Modules\Pengaturan\Actions\SaveFormDraft;
use App\Modules\Pengaturan\Enums\FieldMode;
use App\Modules\Pengaturan\Enums\FieldType;
use App\Modules\Pengaturan\Forms\FieldCatalogue;
use App\Modules\Pengaturan\Forms\FormDefinitionValidator;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\FormDefinition;
use App\Modules\Pengaturan\Support\SchoolTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The form builder (`/pengaturan/formulir`, D-228): the published form and its draft, the built-in field catalogue,
 * and the draft, publish and discard actions. Permission `pengaturan.pendaftaran` on the route group.
 */
final readonly class FormulirController
{
    public function show(EnsureStandardForm $ensure, SchoolTime $time): Response
    {
        $published = $ensure->handle();
        $draft = FormDefinition::draft();
        $title = (string) __('PengaturanFormulir.form.title');

        return Inertia::render('Pengaturan/Formulir', [
            'title' => $title,
            'description' => (string) __('PengaturanFormulir.form.description'),
            'published' => [
                'version' => $published->version,
                'publishedAt' => $published->published_at?->toIso8601String(),
                'publishedOn' => $published->published_at?->copy()->setTimezone($time->zone())->translatedFormat('j F Y'),
            ],
            'draft' => $draft instanceof FormDefinition ? ['version' => $draft->version] : null,
            'definition' => FormDefinitionValidator::normalise(($draft ?? $published)->definition),
            'catalogue' => array_values(FieldCatalogue::toArray()),
            'modes' => FieldMode::values(),
            'customTypes' => FieldType::customValues(),
            'classes' => ClassType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('code')->get()
                ->map(static fn (ClassType $class): array => ['value' => (string) $class->id, 'label' => $class->name])->all(),
            'breadcrumbs' => [['label' => (string) __('Pengaturan.crumb')], ['label' => $title]],
        ]);
    }

    public function saveDraft(Request $request, SaveFormDraft $save): RedirectResponse
    {
        $save->handle($this->definition($request));
        Inertia::flash('success', (string) __('PengaturanFormulir.form.draft_saved'));

        return to_route('pengaturan.formulir');
    }

    /**
     * Publishes the draft; a definition sent along is saved to the draft first (publish without a separate save).
     */
    public function publish(Request $request, SaveFormDraft $save, PublishForm $publish): RedirectResponse
    {
        if ($request->has('definition')) {
            $save->handle($this->definition($request));
        }

        $user = $request->user();
        $form = $publish->handle($user instanceof User ? $user : null);
        Inertia::flash('success', (string) __('PengaturanFormulir.form.published', ['version' => $form->version]));

        return to_route('pengaturan.formulir');
    }

    public function discard(DiscardFormDraft $discard): RedirectResponse
    {
        $discard->handle();
        Inertia::flash('success', (string) __('PengaturanFormulir.form.discarded'));

        return to_route('pengaturan.formulir');
    }

    /**
     * @return array<mixed>
     */
    private function definition(Request $request): array
    {
        $definition = $request->input('definition');

        return is_array($definition) ? $definition : [];
    }
}
