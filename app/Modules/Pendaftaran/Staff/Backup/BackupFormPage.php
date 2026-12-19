<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Backup;

use App\Modules\Pendaftaran\Availability\AvailabilityResult;
use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Form\ClassChoice;
use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;

/**
 * Props of the backup form page (D-254): the public form's steps without the documents and summary sections, every
 * active statement with its class (the page shows those of the chosen class), the classes and the "how" question, and
 * whether staff may add a registration now. The optional upload step (D-255 R7-7) lists the document types that take
 * a file, as the Berkas tab does (active, upload, due for the registration's method: the page keeps those of the
 * chosen method), or null when the staff member may not upload. Texts in Indonesian (staff screen). The public form
 * never holds interview data (D-126), so none of it reaches this page.
 */
final readonly class BackupFormPage
{
    private const string LOCALE = 'id';

    public function __construct(private ClassChoice $choice) {}

    /**
     * @return array<string, mixed>
     */
    public function props(AvailabilityResult $availability, bool $canUpload = false): array
    {
        $choice = $this->choice->toProps(self::LOCALE);
        $wave = $availability->wave;
        $year = $availability->academicYear;

        return [
            'title' => $this->line('page.title'),
            'description' => $availability->open && $wave instanceof RegistrationWave && $year instanceof AcademicYear
                ? $this->line('page.description', ['wave' => $wave->name, 'year' => $year->name])
                : null,
            'breadcrumbs' => [
                ['label' => $this->line('page.list'), 'url' => url('/admin/pendaftar')],
                ['label' => $this->line('page.title')],
            ],
            'availability' => [
                'open' => $availability->open,
                'message' => $availability->open ? null : $availability->message,
                'next_opening' => $availability->open ? null : $availability->nextOpeningMessage(),
            ],
            'steps' => $availability->open ? $this->steps() : [],
            'documents' => $availability->open && $canUpload ? $this->documents() : null,
            'classes' => $choice['classes'],
            'method_question' => $choice['method_question'],
            'methods' => $choice['methods'],
            'action' => url('/admin/pendaftar/tambah'),
            'list_url' => url('/admin/pendaftar'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function steps(): array
    {
        $statements = array_map(static fn (ClassStatement $statement): array => [
            'code' => $statement->code,
            'text' => $statement->text,
            'required' => $statement->is_required,
            'class_type_id' => $statement->class_type_id,
        ], array_values(ClassStatement::query()->active()->ordered()->get()->all()));
        $steps = [];

        foreach (ApplicantForm::current()->toProps(self::LOCALE)['steps'] as $step) {
            $sections = [];
            $stepSections = is_array($step['sections'] ?? null) ? $step['sections'] : [];

            foreach ($stepSections as $section) {
                if (! is_array($section)) {
                    continue;
                }

                // Uploads and the review are left out: staff send documents later from the detail page.
                if (($section['kind'] ?? null) === 'fields') {
                    $sections[] = $section;
                } elseif (($section['kind'] ?? null) === 'statements') {
                    $sections[] = [...$section, 'statements' => $statements];
                }
            }

            if ($sections !== []) {
                $steps[] = [...$step, 'sections' => $sections];
            }
        }

        return $steps;
    }

    /**
     * Document types staff may attach a file for, with the methods ("mandiri", "dibantu") they are due for.
     *
     * @return list<array{id: int, name: string, description: string|null, required: bool, methods: list<string>, extensions: list<string>, max_size_kb: int}>
     */
    private function documents(): array
    {
        $documents = [];

        foreach (DocumentType::query()->active()->ordered()->get() as $type) {
            $methods = [];

            if ($type->due_self !== DocumentDue::None) {
                $methods[] = RegistrationMethod::Mandiri->value;
            }

            if ($type->due_assisted !== DocumentDue::None) {
                $methods[] = RegistrationMethod::Dibantu->value;
            }

            if ($type->kind !== DocumentKind::Upload || $methods === []) {
                continue;
            }

            $documents[] = [
                'id' => $type->id,
                'name' => $type->name,
                'description' => $type->description,
                'required' => $type->is_required,
                'methods' => $methods,
                'extensions' => array_values(array_intersect($type->extensionList(), DocumentType::ALLOWED_EXTENSIONS)),
                'max_size_kb' => $type->max_size_kb,
            ];
        }

        return $documents;
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        $line = __('PendaftaranStafCadangan.'.$key, $replace);

        return is_string($line) ? $line : 'PendaftaranStafCadangan.'.$key;
    }
}
