<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Presets;

use App\Central\Models\School;
use App\Modules\Pengaturan\Actions\SaveDocumentType;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Presets\Contracts\UsesPresetFiles;
use App\Platform\Presets\PresetAssets;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Preset section `document_types` (D-225): `[{code, name, name_en?, name_ar?, description?, description_en?,
 * description_ar?, kind, in_form, due_self, due_assisted, show_on_card, is_required, may_follow, max_size_kb,
 * extensions, template?, template_name?, template_enabled?, template_label?, template_label_en?, template_label_ar?,
 * sort_order, is_active}]`, matched by code. `template` names an example file of the preset folder
 * (`assets/<file>`: pdf, doc, docx, odt, xls, xlsx, jpg or png, checked like the branding images of PresetAssets);
 * it is copied to the school disk as `templates/<file>` and stored in `template_path` (`template_name` defaults to
 * the file name). Written through SaveDocumentType.
 */
final class DocumentTypesSection extends ListSection implements UsesPresetFiles
{
    public const string KEY = 'document_types';

    /** Keys of an item, in export order. */
    public const array KEYS = [
        'code', 'name', 'name_en', 'name_ar', 'description', 'description_en', 'description_ar', 'kind', 'in_form',
        'due_self', 'due_assisted', 'show_on_card', 'is_required', 'may_follow', 'max_size_kb', 'extensions',
        'template', 'template_name', 'template_enabled', 'template_label', 'template_label_en', 'template_label_ar',
        'sort_order', 'is_active',
    ];

    /** Folder on the school disk that holds document templates (D-224). */
    public const string DIRECTORY = 'templates';

    /** `assets/<file>` of a template: one file name with a document or image extension. */
    public const string PATH_FORMAT = '/\Aassets\/[A-Za-z0-9][A-Za-z0-9_.-]*\.(?:pdf|docx?|odt|xlsx?|jpe?g|png)\z/';

    /** Types a template file must really have (by its content), per extension. */
    public const array MIME_TYPES = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/CDFV2'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'odt' => ['application/vnd.oasis.opendocument.text'],
        'xls' => ['application/vnd.ms-excel', 'application/CDFV2'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
    ];

    public function __construct(private readonly PresetAssets $assets) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function validate(mixed $data): array
    {
        $problems = [];
        $items = self::items($data, self::KEY, $problems);
        $action = resolve(SaveDocumentType::class);
        $keys = [...self::KEYS, 'template_path'];

        foreach ($items as $index => $item) {
            $path = self::KEY.'.'.$index;

            if (array_key_exists('template_path', $item)) {
                $problems[] = "{$path}.template_path: not a preset key; name the file in \"template\" (\"assets/<file>\").";
            }

            $template = $item['template'] ?? null;

            if ($template !== null && (! is_string($template) || preg_match(self::PATH_FORMAT, $template) !== 1)) {
                $problems[] = "{$path}.template: must be \"assets/<file>\" naming one pdf, doc, docx, odt, xls, xlsx, jpg or png file directly in the preset's assets folder.";
            }

            $problems = [...$problems, ...$this->itemProblems($path, $this->input($item), $action->rules(), $action, $keys, static fn (array $input): array => (bool) ($input['template_enabled'] ?? false) && ($input['template_path'] ?? null) === null
                ? ['template_enabled' => self::text('documentType.templateMissing')]
                : [])];
        }

        $onCard = array_keys(array_filter($items, static fn (array $item): bool => ($item['show_on_card'] ?? false) === true && ($item['kind'] ?? null) !== DocumentKind::Paper->value));

        if (count($onCard) > 1) {
            $problems[] = self::KEY.": only one document type can be shown on the card; found {$onCard[0]} and {$onCard[1]}.";
        }

        return [...$problems, ...self::duplicates(self::KEY, $items, 'code', 'code')];
    }

    public function validateFiles(mixed $data, string $directory): array
    {
        $problems = [];

        foreach (is_array($data) ? $data : [] as $index => $item) {
            $template = is_array($item) ? ($item['template'] ?? null) : null;

            if (is_string($template)) {
                $extension = strtolower(pathinfo($template, PATHINFO_EXTENSION));
                $problem = $this->assets->fileProblem($template, $directory, self::MIME_TYPES[$extension] ?? [], "a {$extension} file");

                if ($problem !== null) {
                    $problems[] = self::KEY.".{$index}.template: {$problem}";
                }
            }
        }

        return $problems;
    }

    public function copyFiles(mixed $data, string $directory, bool $overwrite, bool $dryRun): array
    {
        $disk = Storage::disk(PrefixStorageTask::DISK);
        $copied = [];

        foreach (is_array($data) ? $data : [] as $item) {
            $template = is_array($item) ? ($item['template'] ?? null) : null;

            if (! is_string($template)) {
                continue;
            }

            $target = self::target($template);
            $contents = (string) file_get_contents($directory.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $template));
            $exists = $disk->exists($target);

            if (in_array($target, $copied, true) || ($exists && ($disk->get($target) === $contents || ! $overwrite))) {
                continue;
            }

            $copied[] = $target;

            if (! $dryRun) {
                $disk->put($target, $contents);
            }
        }

        return $copied;
    }

    public function apply(mixed $data, School $school, bool $overwrite, bool $dryRun, ?AuditActor $actor = null): array
    {
        $problems = [];
        $action = resolve(SaveDocumentType::class);
        $lines = [];

        foreach (self::items($data, self::KEY, $problems) as $index => $item) {
            $code = is_string($item['code'] ?? null) ? $item['code'] : '';
            $name = is_string($item['name'] ?? null) ? $item['name'] : '';
            $current = DocumentType::query()->where('code', $code)->first();
            $values = $this->input($item);

            $line = $this->write($current, $overwrite, $dryRun, "document type {$code} ({$name})", self::KEY.'.'.$index, static fn (?Model $row): Model => $action->handle(
                $values,
                $row instanceof DocumentType ? $row : null,
            ));

            if ($line !== null) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function export(School $school): array
    {
        return array_values(DocumentType::query()->orderBy('sort_order')->orderBy('code')->get()->map(static fn (DocumentType $type): array => [
            'code' => $type->code,
            'name' => $type->name,
            'name_en' => $type->name_en,
            'name_ar' => $type->name_ar,
            'description' => $type->description,
            'description_en' => $type->description_en,
            'description_ar' => $type->description_ar,
            'kind' => $type->kind->value,
            'in_form' => $type->in_form,
            'due_self' => $type->due_self->value,
            'due_assisted' => $type->due_assisted->value,
            'show_on_card' => $type->show_on_card,
            'is_required' => $type->is_required,
            'may_follow' => $type->may_follow,
            'max_size_kb' => $type->max_size_kb,
            'extensions' => $type->extensions,
            'template' => $type->template_path === null ? null : PresetAssets::FOLDER.'/'.basename($type->template_path),
            'template_name' => $type->template_name,
            'template_enabled' => $type->template_enabled,
            'template_label' => $type->template_label,
            'template_label_en' => $type->template_label_en,
            'template_label_ar' => $type->template_label_ar,
            'sort_order' => $type->sort_order,
            'is_active' => $type->is_active,
        ])->all());
    }

    /** The school-disk path of a template entry (`assets/<file>` → `templates/<file>`). */
    public static function target(string $template): string
    {
        return self::DIRECTORY.'/'.basename($template);
    }

    /**
     * The action's input for an item: `template` becomes `template_path` (and `template_name`, unless given); an item
     * without the key keeps the row's file; `null` removes it.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function input(array $item): array
    {
        $values = self::only($item, self::KEYS);
        unset($values['template']);

        if (array_key_exists('template', $item)) {
            $template = $item['template'];
            $values['template_path'] = is_string($template) && preg_match(self::PATH_FORMAT, $template) === 1 ? self::target($template) : null;
            $values['template_name'] ??= is_string($template) ? basename($template) : null;
        }

        if (is_string($values['extensions'] ?? null)) {
            $values['extensions'] = array_values(array_unique(array_filter(
                array_map(static fn (string $extension): string => strtolower(trim($extension)), explode(',', $values['extensions'])),
                static fn (string $extension): bool => $extension !== '',
            )));
        }

        return $values;
    }
}
