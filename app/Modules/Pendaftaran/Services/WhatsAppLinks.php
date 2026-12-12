<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Services;

/**
 * WhatsApp buttons on the registration detail page (D-125 step 1, no provider): `https://wa.me/<number>?text=…`
 * links that open WhatsApp with a prepared Indonesian message. Nothing is sent by the server.
 *
 * The school name and the Cek Status address are passed in (white label: from settings, never constants).
 * Messages never carry income, occupation or interview data (D-126).
 */
final class WhatsAppLinks
{
    public function __construct(
        private readonly string $schoolName,
        private readonly string $checkUrl,
    ) {
    }

    /**
     * An Indonesian phone number as WhatsApp wants it: digits only, country code 62 ("0812-3456-789" →
     * "628123456789", "+62 812…" → "62812…"). Null when it cannot be a mobile number.
     */
    public static function normalise(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        // 62 + 8xx…: Indonesian mobile numbers have 9 to 13 digits after the country code.
        return preg_match('/\A628\d{8,12}\z/', $digits) === 1 ? $digits : null;
    }

    public static function url(string $number, string $text): string
    {
        return 'https://wa.me/' . $number . '?text=' . rawurlencode($text);
    }

    /**
     * The registration number and where to check the status.
     *
     * @param array<string, mixed> $registration withStudent() row
     */
    public function numberMessage(array $registration): string
    {
        return lang('Pendaftar.whatsapp.messages.number', [
            'school' => $this->schoolName,
            'name'   => (string) $registration['full_name'],
            'number' => (string) $registration['registration_number'],
            'url'    => $this->checkUrl,
        ]);
    }

    /**
     * Documents the committee rejected or asked to fix, with the committee's note; null when there are none.
     *
     * @param array<string, mixed>                         $registration withStudent() row
     * @param list<array{name: string, note: string|null}> $documents
     */
    public function documentsMessage(array $registration, array $documents): ?string
    {
        if ($documents === []) {
            return null;
        }

        $lines = array_map(static function (array $doc): string {
            $note = trim((string) ($doc['note'] ?? ''));

            return $note === ''
                ? lang('Pendaftar.whatsapp.messages.documentPlain', ['document' => $doc['name']])
                : lang('Pendaftar.whatsapp.messages.documentLine', ['document' => $doc['name'], 'note' => $note]);
        }, $documents);

        return lang('Pendaftar.whatsapp.messages.documents', [
            'school' => $this->schoolName,
            'name'   => (string) $registration['full_name'],
            'number' => (string) $registration['registration_number'],
            'list'   => implode("\n", $lines),
            'url'    => $this->checkUrl,
        ]);
    }

    /**
     * The new private link (only right after it was made: the server keeps only its hash).
     *
     * @param array<string, mixed> $registration withStudent() row
     */
    public function linkMessage(array $registration, string $link): string
    {
        return lang('Pendaftar.whatsapp.messages.link', [
            'school' => $this->schoolName,
            'name'   => (string) $registration['full_name'],
            'number' => (string) $registration['registration_number'],
            'link'   => $link,
        ]);
    }

    /**
     * The buttons of the detail page: null without a valid contact number.
     *
     * @param array<string, mixed>                         $registration withStudent() row
     * @param list<array{name: string, note: string|null}> $documents    documents that need fixing
     *
     * @return array{phone: string, links: list<array{key: string, label: string, url: string}>}|null
     */
    public function forRegistration(array $registration, array $documents): ?array
    {
        $number = self::normalise((string) ($registration['contact_phone'] ?? ''));

        if ($number === null) {
            return null;
        }

        $links = [['key' => 'number', 'label' => lang('Pendaftar.whatsapp.number'), 'url' => self::url($number, $this->numberMessage($registration))]];
        $fix   = $this->documentsMessage($registration, $documents);

        if ($fix !== null) {
            $links[] = ['key' => 'documents', 'label' => lang('Pendaftar.whatsapp.documents'), 'url' => self::url($number, $fix)];
        }

        return ['phone' => (string) $registration['contact_phone'], 'links' => $links];
    }
}
