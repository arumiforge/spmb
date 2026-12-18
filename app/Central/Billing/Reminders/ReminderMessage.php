<?php

declare(strict_types=1);

namespace App\Central\Billing\Reminders;

use App\Central\Billing\Enums\ReminderReason;
use App\Central\Billing\Enums\SubscriptionStatus;
use Carbon\CarbonImmutable;

/**
 * The words of one subscription reminder (D-234), in plain Indonesian for the school's Super Admin: what happens, the
 * date, and what to do (pay on the Langganan page). Used by the email and, shortened, by the WhatsApp text.
 */
final readonly class ReminderMessage
{
    /**
     * @param  list<string>  $paragraphs
     */
    public function __construct(
        public string $subject,
        public array $paragraphs,
        public ?string $actionLabel,
        public ?string $actionUrl,
        public string $whatsappText,
    ) {}

    /**
     * @param  CarbonImmutable  $endsOn  the last paid (or trial) day
     * @param  CarbonImmutable  $since  the first day of the current status
     * @param  string|null  $url  the school's Langganan page, null when the school has no address
     */
    public static function make(
        ReminderReason $reason,
        SubscriptionStatus $status,
        ?int $daysBefore,
        CarbonImmutable $endsOn,
        CarbonImmutable $since,
        string $school,
        ?string $url,
    ): self {
        $end = self::date($endsOn);
        $from = self::date($since);
        $pay = $url === null ? null : 'Bayar langganan';

        if ($reason === ReminderReason::BeforeEnd) {
            $when = $daysBefore === 1 ? 'besok' : ($daysBefore ?? 0).' hari lagi';
            $what = $status === SubscriptionStatus::Trial ? 'Masa coba' : 'Langganan';

            return new self(
                subject: "{$what} SPMB {$school} berakhir {$when}",
                paragraphs: [
                    "{$what} SPMB untuk {$school} berakhir pada {$end}.",
                    'Supaya sekolah tetap bisa memakai SPMB tanpa terputus, silakan bayar langganan sebelum tanggal itu di halaman Langganan.',
                ],
                actionLabel: $pay,
                actionUrl: $url,
                whatsappText: self::short("{$what} SPMB {$school} berakhir {$when} ({$end}). Silakan bayar langganan supaya SPMB tetap bisa dipakai.", $url),
            );
        }

        return match ($status) {
            SubscriptionStatus::Grace => new self(
                subject: "Langganan SPMB {$school} sudah berakhir",
                paragraphs: [
                    "Langganan SPMB untuk {$school} berakhir pada {$end}.",
                    'Untuk sementara semua fitur masih bisa dipakai seperti biasa. Kalau belum dibayar, sebentar lagi data sekolah hanya bisa dilihat dan tidak bisa diubah.',
                    'Silakan bayar langganan di halaman Langganan.',
                ],
                actionLabel: $pay,
                actionUrl: $url,
                whatsappText: self::short("Langganan SPMB {$school} sudah berakhir pada {$end}. Semua fitur masih bisa dipakai untuk sementara. Silakan segera bayar langganan.", $url),
            ),
            SubscriptionStatus::ReadOnly => new self(
                subject: "SPMB {$school} sekarang hanya bisa dilihat",
                paragraphs: [
                    "Karena langganan belum dibayar, mulai {$from} data di SPMB {$school} hanya bisa dilihat.",
                    'Staf belum bisa menambah atau mengubah data, dan pendaftaran murid baru ditutup sementara.',
                    'Setelah langganan dibayar di halaman Langganan, semuanya bisa dipakai lagi.',
                ],
                actionLabel: $pay,
                actionUrl: $url,
                whatsappText: self::short("Mulai {$from} SPMB {$school} hanya bisa dilihat karena langganan belum dibayar. Setelah dibayar, semuanya bisa dipakai lagi.", $url),
            ),
            SubscriptionStatus::Suspended => new self(
                subject: "SPMB {$school} dihentikan sementara",
                paragraphs: [
                    "Karena langganan belum dibayar, mulai {$from} SPMB {$school} dihentikan sementara.",
                    'Staf dan calon murid tidak bisa membuka halaman sekolah. Data sekolah tetap aman.',
                    'Super Admin masih bisa masuk dan membayar langganan di halaman Langganan. Setelah dibayar, SPMB bisa dipakai lagi.',
                ],
                actionLabel: $pay,
                actionUrl: $url,
                whatsappText: self::short("Mulai {$from} SPMB {$school} dihentikan sementara karena langganan belum dibayar. Super Admin masih bisa masuk dan membayar.", $url),
            ),
            SubscriptionStatus::Archived => new self(
                subject: "SPMB {$school} sudah diarsipkan",
                paragraphs: [
                    "Karena langganan lama tidak dibayar, SPMB {$school} diarsipkan mulai {$from}. Halaman sekolah tidak bisa dibuka lagi.",
                    'Data sekolah masih kami simpan. Kalau ingin memakai SPMB lagi, balas email ini atau hubungi tim Arumi Studios.',
                ],
                actionLabel: null,
                actionUrl: null,
                whatsappText: "SPMB {$school} sudah diarsipkan mulai {$from} karena langganan tidak dibayar. Kalau ingin memakai SPMB lagi, hubungi tim Arumi Studios.",
            ),
            SubscriptionStatus::Active, SubscriptionStatus::Trial => new self(
                subject: "Langganan SPMB {$school} aktif kembali",
                paragraphs: [
                    "Terima kasih. Langganan SPMB untuk {$school} aktif kembali sampai {$end}.",
                    'Semua fitur bisa dipakai lagi seperti biasa.',
                ],
                actionLabel: $url === null ? null : 'Lihat langganan',
                actionUrl: $url,
                whatsappText: "Terima kasih. Langganan SPMB {$school} aktif kembali sampai {$end}. Semua fitur bisa dipakai lagi.",
            ),
        };
    }

    public static function date(CarbonImmutable $date): string
    {
        return $date->settings(['locale' => 'id'])->translatedFormat('j F Y');
    }

    private static function short(string $text, ?string $url): string
    {
        return $url === null ? $text : $text.' '.$url;
    }
}
