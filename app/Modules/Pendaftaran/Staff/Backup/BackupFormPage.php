<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Backup;

use App\Modules\Pendaftaran\Availability\AvailabilityResult;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Form\ClassChoice;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\RegistrationWave;

/**
 * Props of the backup form page (D-254): the public form's steps without the documents and summary sections (uploads
 * follow in the Berkas queue), every active statement with its class (the page shows those of the chosen class), the
 * classes and the "how" question, and whether staff may add a registration now. Texts in Indonesian (staff screen).
 * The public form never holds interview data (D-126), so none of it reaches this page.
 */
final readonly class BackupFormPage
{
    private const string LOCALE = 'id';

    public function __construct(private ClassChoice $choice) {}

    /**
     * @return array<string, mixed>
     */
    public function props(AvailabilityResult $availability): array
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
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        $line = __('PendaftaranStafCadangan.'.$key, $replace);

        return is_string($line) ? $line : 'PendaftaranStafCadangan.'.$key;
    }
}
