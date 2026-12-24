<?php

declare(strict_types=1);

namespace App\Modules\Kartu\Cards;

use App\Http\Frontend\SchoolBranding;
use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Kartu\Models\CardToken;
use App\Modules\Pendaftaran\Applicant\Contracts\StatusSchedule;
use App\Modules\Pendaftaran\Models\Registration;
use App\Pdf\PdfDocument;
use App\Pdf\PdfOptions;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Tenancy\Tasks\PrefixStorageTask;
use GdImage;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;

/**
 * Builds the registration card (D-035, D-247, D-248): PdfDocument type `card` for the top half of an A4 sheet. It shows
 * the school name and logo, the registration number, the name, birth place and date, class, wave and academic year,
 * the photo of the document type marked "show on card" (else a box to stick one on), the school's `card.note` and a QR
 * code that carries only the check-page URL. When the test module binds `StatusSchedule` and the applicant has a seat
 * the school has made visible, it also shows a "Jadwal Tes" line (D-062); otherwise nothing. It never shows NIK, NISN,
 * KK or anything about income (D-126, D-161).
 */
final readonly class CardDocument
{
    public const string TYPE = 'card';

    /** Longest side of the embedded photo and logo, in pixels: sharp enough for print, small enough for the PDF. */
    private const int PHOTO_PIXELS = 360;

    private const int LOGO_PIXELS = 200;

    public function __construct(private SchoolSettings $settings, private CardQr $qr) {}

    public static function filename(Registration $registration): string
    {
        return 'kartu-pendaftaran-'.preg_replace('/[^A-Za-z0-9_-]+/', '-', $registration->registration_number).'.pdf';
    }

    /** The absolute URL the QR code carries: the public check page of `$card`. */
    public static function checkUrl(CardToken $card): string
    {
        return route('kartu.periksa', ['token' => $card->token]);
    }

    public function build(Registration $registration, CardToken $card): PdfDocument
    {
        $registration->loadMissing(['student', 'classType', 'wave', 'academicYear']);
        $student = $registration->student;
        $note = $this->settings->get('card.note');

        return new PdfDocument(
            type: self::TYPE,
            view: 'pdf::kartu.card',
            data: [
                'school' => SchoolBranding::current()->name(),
                'logo' => $this->logo(),
                'number' => $registration->registration_number,
                'name' => $student->full_name,
                'birth' => trim($student->birth_place.', '.$student->birth_date->translatedFormat('j F Y'), ', '),
                'classType' => $registration->classType->translated('name', 'id'),
                'wave' => $registration->wave->translated('name', 'id'),
                'year' => $registration->academicYear->name,
                'photo' => $this->photo($registration),
                'note' => is_string($note) ? trim($note) : '',
                'schedule' => $this->schedule($registration),
                'qr' => $this->qr->svg(self::checkUrl($card)),
            ],
            title: trans('Kartu.pdf.title', [], 'id'),
            filename: self::filename($registration),
            options: new PdfOptions(marginTop: 10.0, marginRight: 12.0, marginBottom: 10.0, marginLeft: 12.0),
        );
    }

    /**
     * The "Jadwal Tes" line (D-062): day and date, time, room and place of the applicant's test seat, or null when the
     * test module is off, there is no seat yet or the school has not made the schedule visible. The card is always
     * Indonesian, so the contract is read in Indonesian.
     */
    private function schedule(Registration $registration): ?string
    {
        if (! app()->bound(StatusSchedule::class)) {
            return null;
        }

        $locale = App::getLocale();
        App::setLocale('id');

        try {
            $seat = resolve(StatusSchedule::class)->forApplicant($registration);
        } finally {
            App::setLocale($locale);
        }

        if ($seat === null || ! $seat['scheduled'] || ! $seat['visible']) {
            return null;
        }

        $parts = array_filter(
            [$seat['dateLabel'] ?? $seat['date'], $seat['time'], $seat['room'], $seat['location']],
            static fn (?string $part): bool => $part !== null && trim($part) !== '',
        );

        return $parts === [] ? null : implode(', ', array_map(trim(...), $parts));
    }

    /** The square logo as a PNG data URI, or null. */
    private function logo(): ?string
    {
        $path = $this->settings->get('school.branding.logo_square');

        if (! is_string($path) || ! SchoolBranding::isBrandingPath(trim($path))) {
            return null;
        }

        return $this->dataUri(trim($path), self::LOGO_PIXELS, png: true);
    }

    /** The current file of the "show on card" document as a JPEG data URI, unless it was refused or is not a picture. */
    private function photo(Registration $registration): ?string
    {
        $document = StudentDocument::query()
            ->where('registration_id', $registration->id)
            ->whereHas('documentType', static fn (Builder $query) => $query->where('show_on_card', true))
            ->whereNotIn('status', [StudentDocumentStatus::Belum->value, StudentDocumentStatus::Ditolak->value])
            ->with('currentVersion')
            ->first();

        $path = $document?->currentVersion?->file_path;

        return is_string($path) && $path !== '' ? $this->dataUri($path, self::PHOTO_PIXELS, png: false) : null;
    }

    /**
     * Reads a picture from the school's disk and re-encodes it through GD, scaled to at most `$pixels` on its longest
     * side. Re-encoding drops metadata and anything that is not a picture; a PDF or a broken file gives null.
     */
    private function dataUri(string $path, int $pixels, bool $png): ?string
    {
        $disk = Storage::disk(PrefixStorageTask::DISK);

        if (! $disk->exists($path)) {
            return null;
        }

        $bytes = $disk->get($path);
        $image = is_string($bytes) && $bytes !== '' ? @imagecreatefromstring($bytes) : false;

        if (! $image instanceof GdImage) {
            return null;
        }

        $scale = min(1.0, $pixels / max(1, imagesx($image), imagesy($image)));

        if ($scale < 1.0) {
            $scaled = imagescale($image, max(1, (int) round(imagesx($image) * $scale)), max(1, (int) round(imagesy($image) * $scale)));
            $image = $scaled instanceof GdImage ? $scaled : $image;
        }

        ob_start();
        $png ? imagepng($image) : imagejpeg($this->onWhite($image), null, 88);
        $encoded = (string) ob_get_clean();

        return 'data:image/'.($png ? 'png' : 'jpeg').';base64,'.base64_encode($encoded);
    }

    /** JPEG has no transparency: flatten onto white so a transparent photo does not turn black. */
    private function onWhite(GdImage $image): GdImage
    {
        $flat = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($flat, 0, 0, (int) imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        return $flat;
    }
}
