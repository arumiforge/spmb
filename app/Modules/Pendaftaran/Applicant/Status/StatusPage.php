<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Status;

use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusCard;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusResult;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusSchedule;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusScores;
use App\Modules\Pendaftaran\Applicant\Corrections\Corrections;
use App\Modules\Pendaftaran\Applicant\Uploads\UploadableDocuments;
use App\Modules\Pendaftaran\Enums\GuardianRelation;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Form\ApplicantForm;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Models\DocumentType;
use BackedEnum;
use Carbon\CarbonInterface;

/**
 * The props of the applicant's status page (D-246), areas in a fixed order: progress, documents still to send,
 * schedule (when the flow has a test stage; the seat comes from StatusSchedule when the Tes module binds it, D-062),
 * announcements (when the flow has that stage: the applicant's result from StatusResult and, next to a result, the
 * announced scores from StatusScores, D-273), the card (when the Kartu module binds StatusCard), then a summary of the
 * applicant's own data. Identity numbers are masked to their last four digits; income, occupation and education never appear (D-126, D-161). Only the registration of the applicant
 * session is read.
 */
final readonly class StatusPage
{
    private const string LANG = 'PendaftaranStatusData';

    public function __construct(private UploadableDocuments $documents, private Corrections $corrections) {}

    /**
     * @return array<string, mixed>
     */
    public function props(Registration $registration, string $locale, ?string $newLink): array
    {
        $registration->loadMissing(['student', 'guardians', 'academicYear', 'wave', 'classType']);
        $cancelled = $registration->status === RegistrationStatus::Cancelled;

        return [
            'title' => trans(self::LANG.'.title'),
            'locale' => $locale,
            'registration' => [
                'number' => $registration->registration_number,
                'name' => $registration->student->full_name ?? '',
                'class' => $registration->classType?->translated('name', $locale),
                'wave' => $registration->wave?->translated('name', $locale),
                'year' => $registration->academicYear?->name,
                'status' => $registration->status->value,
                'statusLabel' => trans(self::LANG.'.status.'.$registration->status->value),
                'cancelled' => $cancelled,
            ],
            'areas' => $this->areas($registration, $locale),
            'summary' => $this->summary($registration, $locale),
            'newLink' => $newLink,
            'actions' => [
                'edit' => $this->corrections->allowed($registration) ? StatusLinks::edit($locale) : null,
                'newLink' => StatusLinks::optional('cek-status.tautan-baru'),
                'signOut' => StatusLinks::optional('cek-status.keluar'),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function areas(Registration $registration, string $locale): array
    {
        $areas = [$this->progress($registration), $this->documentArea($registration, $locale)];

        if (StandardFlow::enabled('test')) {
            $areas[] = $this->schedule($registration);
        }

        if (StandardFlow::enabled('announcement')) {
            $areas[] = $this->announcements($registration);
        }

        $card = $this->card($registration);

        if ($card !== null) {
            $areas[] = $card;
        }

        return $areas;
    }

    /**
     * @return array<string, mixed>
     */
    private function progress(Registration $registration): array
    {
        $status = $registration->status;
        $message = match ($status) {
            RegistrationStatus::Cancelled => trans(self::LANG.'.areas.progress.cancelled'),
            RegistrationStatus::Verified => trans(self::LANG.'.areas.progress.verified'),
            default => trans(self::LANG.'.areas.progress.waiting'),
        };

        return [
            'key' => 'progress',
            'title' => trans(self::LANG.'.areas.progress.title'),
            'status' => ['value' => $status->value, 'label' => trans(self::LANG.'.status.'.$status->value)],
            'documents' => [
                'value' => $registration->document_status->value,
                'label' => trans(self::LANG.'.document_progress.'.$registration->document_status->value),
            ],
            'verified' => $status === RegistrationStatus::Verified,
            'cancelled' => $status === RegistrationStatus::Cancelled,
            'message' => $message,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function documentArea(Registration $registration, string $locale): array
    {
        $rows = [];

        foreach ($this->documents->pending($registration) as ['type' => $type, 'document' => $document]) {
            $rows[] = $this->documentRow($registration, $type, $document, $locale);
        }

        return [
            'key' => 'documents',
            'title' => trans(self::LANG.'.areas.documents.title'),
            'empty' => trans(self::LANG.'.areas.documents.empty'),
            'rows' => $rows,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function documentRow(Registration $registration, DocumentType $type, ?StudentDocument $document, string $locale): array
    {
        $status = $document->status ?? StudentDocumentStatus::Belum;
        $canUpload = $this->documents->buttonFor($registration, $type);
        $paper = $type->kind === DocumentKind::Paper;
        $fixing = in_array($status, [StudentDocumentStatus::Ditolak, StudentDocumentStatus::PerluDiperbaiki], true);
        $extensions = $type->extensionList();
        $size = $this->readableSize($type->max_size_kb);

        return [
            'id' => (string) $type->id,
            'name' => ApplicantForm::translated($locale, $type->name, $type->name_en, $type->name_ar),
            'description' => $type->description === null ? null : ApplicantForm::translated($locale, $type->description, $type->description_en, $type->description_ar),
            'kind' => $type->kind->value,
            'status' => $status->value,
            'statusLabel' => $paper && $status === StudentDocumentStatus::Belum
                ? trans(self::LANG.'.document_paper')
                : trans(self::LANG.'.document_status.'.$status->value),
            'note' => $fixing && is_string($document?->note) && trim($document->note) !== '' ? $document->note : null,
            'again' => $fixing,
            'canUpload' => $canUpload,
            'extensions' => $extensions,
            'maxSizeKb' => $type->max_size_kb,
            'formats' => $canUpload ? trans(self::LANG.'.areas.documents.formats', [
                'types' => implode(', ', array_map(strtoupper(...), $extensions)),
                'size' => $size,
            ]) : null,
            'tooBig' => $canUpload ? trans(self::LANG.'.areas.documents.tooBig', ['size' => $size]) : null,
            'uploadUrl' => $canUpload ? route('cek-status.berkas', ['documentType' => (string) $type->id]) : null,
        ];
    }

    /**
     * The schedule area: the seat's details only when the applicant has one and the school shows schedules
     * (D-062); otherwise just the "not scheduled yet" line.
     *
     * @return array<string, mixed>
     */
    private function schedule(Registration $registration): array
    {
        $seat = null;

        if (app()->bound(StatusSchedule::class)) {
            $schedule = resolve(StatusSchedule::class);
            $state = $schedule instanceof StatusSchedule ? $schedule->forApplicant($registration) : null;

            if ($state !== null && $state['scheduled'] && $state['visible']) {
                $seat = [
                    'date' => $state['date'],
                    'dateLabel' => $state['dateLabel'],
                    'time' => $state['time'],
                    'room' => $state['room'],
                    'location' => $state['location'],
                    'status' => $state['status'],
                    'statusLabel' => $state['statusLabel'],
                    'instructions' => $state['instructions'],
                ];
            }
        }

        return [
            'key' => 'schedule',
            'title' => trans(self::LANG.'.areas.schedule.title'),
            'empty' => trans(self::LANG.'.areas.schedule.empty'),
            'seat' => $seat,
        ];
    }

    /**
     * The applicant's result while the school shows it (StatusResult decides), and the announced scores only next to
     * a shown result (D-273). Without a result the area says the same for everybody.
     *
     * @return array<string, mixed>
     */
    private function announcements(Registration $registration): array
    {
        $result = null;
        $scores = null;

        if (app()->bound(StatusResult::class)) {
            $reader = resolve(StatusResult::class);
            $result = $reader instanceof StatusResult ? $reader->forApplicant($registration) : null;
        }

        if ($result !== null && app()->bound(StatusScores::class)) {
            $reader = resolve(StatusScores::class);
            $scores = $reader instanceof StatusScores ? $reader->forApplicant($registration) : null;
        }

        return [
            'key' => 'announcements',
            'title' => trans(self::LANG.'.areas.announcements.title'),
            'empty' => trans(self::LANG.'.areas.announcements.empty'),
            'result' => $result,
            'scores' => $scores,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function card(Registration $registration): ?array
    {
        if (! app()->bound(StatusCard::class)) {
            return null;
        }

        $card = resolve(StatusCard::class);
        $state = $card instanceof StatusCard ? $card->forApplicant($registration) : null;

        if ($state === null) {
            return null;
        }

        return [
            'key' => 'card',
            'title' => trans(self::LANG.'.areas.card.title'),
            'available' => $state['available'] && $state['url'] !== null,
            'url' => $state['available'] ? $state['url'] : null,
            'reason' => $state['reason'] ?? ($state['available'] ? null : trans(self::LANG.'.areas.card.notYet')),
            'download' => trans(self::LANG.'.areas.card.download'),
        ];
    }

    /**
     * The applicant's own data: identity numbers masked, nothing about income, occupation or education.
     *
     * @return list<array{key: string, label: string, value: string}>
     */
    private function summary(Registration $registration, string $locale): array
    {
        $student = $registration->student;
        $rows = [];

        if ($student instanceof Student) {
            $birth = null;

            if ($student->birth_date instanceof CarbonInterface) {
                $date = $student->birth_date->copy();
                $date->locale($locale);
                $birth = $date->translatedFormat('j F Y');
            }

            $rtRw = implode('/', array_filter([$this->text($student->rt), $this->text($student->rw)], static fn (?string $part): bool => $part !== null));

            $rows['full_name'] = $this->text($student->full_name);
            $rows['gender'] = $student->gender instanceof BackedEnum ? $this->line('gender.'.$student->gender->value) : null;
            $rows['birth'] = implode(', ', array_filter([$this->text($student->birth_place), $birth], static fn (?string $part): bool => $part !== null));
            $rows['nik'] = self::mask($student->nik);
            $rows['nisn'] = self::mask($student->nisn);
            $rows['kk_number'] = self::mask($student->kk_number);
            $rows['address'] = $this->text($student->address);
            $rows['rt_rw'] = $rtRw;
            $rows['village'] = $this->text($student->village);
            $rows['district'] = $this->text($student->district);
            $rows['regency'] = $this->text($student->regency);
            $rows['province'] = $this->text($student->province);
            $rows['postal_code'] = $this->text($student->postal_code);
            $rows['phone'] = $this->text($student->phone);
        }

        $rows['contact_phone'] = $this->text($registration->contact_phone);
        $rows['contact_phone_owner'] = $registration->contact_phone_owner instanceof BackedEnum
            ? $this->line('phone_owner.'.$registration->contact_phone_owner->value)
            : null;
        $rows['alt_phone'] = $this->text($registration->alt_phone);
        $rows['contact_email'] = $this->text($registration->contact_email);
        $rows['origin_school'] = $this->text($registration->origin_school_name);

        foreach ($registration->guardians as $guardian) {
            if ($guardian instanceof Guardian && $guardian->relation instanceof GuardianRelation) {
                $rows[$guardian->relation->value.'_name'] = $this->text($guardian->name);
            }
        }

        $summary = [];

        foreach ($rows as $key => $value) {
            if ($value !== null && $value !== '') {
                $summary[] = ['key' => $key, 'label' => $this->line('summary.'.$key), 'value' => $value];
            }
        }

        return $summary;
    }

    /** "••••••••••••3456": only the last four characters show (NIK, NISN, KK). */
    public static function mask(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $length = mb_strlen($value);

        return $length <= 4 ? str_repeat('•', $length) : str_repeat('•', $length - 4).mb_substr($value, -4);
    }

    /** A line of the status page's language group (the key itself when the line is missing). */
    private function line(string $key): string
    {
        $line = trans(self::LANG.'.'.$key);

        return is_string($line) ? $line : $key;
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    /** "500 KB", "2 MB", "1,5 MB". */
    private function readableSize(int $kilobytes): string
    {
        if ($kilobytes < 1024) {
            return $kilobytes.' KB';
        }

        return rtrim(rtrim(number_format($kilobytes / 1024, 1, ',', ''), '0'), ',').' MB';
    }
}
