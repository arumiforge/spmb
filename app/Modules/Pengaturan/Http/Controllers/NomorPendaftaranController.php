<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Http\Controllers;

use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Pengaturan\Http\Support\SettingsForm;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Support\NumberPattern;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Nomor pendaftaran" (`/pengaturan/nomor-pendaftaran`, permission `pengaturan.pendaftaran`, D-224, D-226): how
 * registration numbers are made — the strategy, the pattern with its tokens and when the counter starts again. The
 * values live in the audited settings store; the pattern is checked by NumberPattern before anything is written. The
 * page computes its preview while typing and asks preview() to confirm it with the server's rules.
 */
final readonly class NomorPendaftaranController
{
    /** Form field => catalogue key. */
    public const array FIELDS = [
        'strategy' => 'registration.number.strategy',
        'format' => 'registration.number.format',
        'scope' => 'registration.number.scope',
    ];

    public function __construct(private SettingsForm $form) {}

    public function show(): Response
    {
        $title = Copy::get('PengaturanNomorDokumen.number.title');
        $year = AcademicYear::current();

        return Inertia::render('Pengaturan/NomorPendaftaran', [
            'title' => $title,
            'description' => Copy::get('PengaturanNomorDokumen.number.description'),
            'breadcrumbs' => Copy::crumbs($title),
            'fields' => $this->form->fields(self::FIELDS, [
                'strategy' => ['pattern' => Copy::get('PengaturanNomorDokumen.number.strategies.pattern')],
                'scope' => [
                    'academic_year' => Copy::get('PengaturanNomorDokumen.number.scopes.academic_year'),
                    'all' => Copy::get('PengaturanNomorDokumen.number.scopes.all'),
                ],
            ]),
            'values' => $this->form->values(self::FIELDS),
            'tokens' => array_map(static fn (array $token): array => [
                ...$token,
                'short' => Copy::get('PengaturanNomorDokumen.number.tokens.'.trim($token['token'], '{}')),
            ], NumberPattern::tokens()),
            'example' => [
                'year' => $this->startYear($year),
                'yearName' => $year?->name,
                'wave' => NumberPattern::EXAMPLE_WAVE,
                'class' => NumberPattern::EXAMPLE_CLASS,
                'counter' => NumberPattern::EXAMPLE_COUNTER,
                'minCounter' => NumberPattern::MIN_COUNTER,
                'maxCounter' => NumberPattern::MAX_COUNTER,
                'maxLength' => NumberPattern::MAX_LENGTH,
            ],
            'action' => route('pengaturan.nomor-pendaftaran.update', absolute: false),
            'previewUrl' => route('pengaturan.nomor-pendaftaran.contoh', absolute: false),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $format = $request->input('format');

        if ($request->has('format')) {
            $problems = is_string($format) && trim($format) !== ''
                ? NumberPattern::validate(trim($format))
                : [Copy::get('PengaturanNomorDokumen.number.formatRequired')];

            if ($problems !== []) {
                throw ValidationException::withMessages(['format' => $problems]);
            }
        }

        // Hook point (D-226): once registrations exist (Pendaftaran stage), compare the stored pattern with the new
        // one here and flash a warning — never a refusal — that numbers already given keep their old form.
        $input = $request->only(array_keys(self::FIELDS));

        if (is_string($input['format'] ?? null)) {
            $input['format'] = trim($input['format']);
        }

        $this->form->save(self::FIELDS, $input);

        Inertia::flash('success', Copy::get('Pengaturan.saved'));

        return to_route('pengaturan.nomor-pendaftaran');
    }

    /**
     * The pattern filled with example values for the current academic year, with its problems (empty when it can be
     * used): `{preview, problems, valid}`.
     */
    public function preview(Request $request): JsonResponse
    {
        $format = $request->query('format');
        $format = is_string($format) ? mb_substr(trim($format), 0, NumberPattern::MAX_LENGTH * 4) : '';
        $problems = $format === '' ? [Copy::get('PengaturanNomorDokumen.number.formatRequired')] : NumberPattern::validate($format);

        return response()->json([
            'preview' => NumberPattern::preview($format, $this->startYear(AcademicYear::current())),
            'problems' => $problems,
            'valid' => $problems === [],
        ]);
    }

    private function startYear(?AcademicYear $year): int
    {
        return $year instanceof AcademicYear && $year->startYear() > 0 ? $year->startYear() : (int) now()->format('Y');
    }
}
