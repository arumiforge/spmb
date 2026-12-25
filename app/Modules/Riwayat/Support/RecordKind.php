<?php

declare(strict_types=1);

namespace App\Modules\Riwayat\Support;

use App\Models\User;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pendaftaran\Staff\Export\RegistrationExportController;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\Flow;
use App\Modules\Pengaturan\Models\FormDefinition;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Models\ResultOutcome;
use App\Modules\Referensi\Models\OriginSchoolLocal;
use App\Modules\Situs\Models\SiteNewsItem;
use App\Modules\Situs\Models\SiteQnaItem;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Audit\Listeners\RecordSettingChange;

/**
 * The kinds of data staff filter by (`filter[data]`); one kind may cover several audited types. A type that is not
 * listed yet (a new module) still shows, as "Data lain".
 */
enum RecordKind: string
{
    case Registration = 'pendaftaran';
    case Student = 'murid';
    case Guardian = 'orang-tua';
    case Document = 'berkas';
    case Export = 'unduhan';
    case User = 'pengguna';
    case Setting = 'pengaturan';
    case Year = 'tahun-ajaran';
    case Wave = 'gelombang';
    case ClassType = 'kelas';
    case DocumentType = 'jenis-berkas';
    case Statement = 'pernyataan';
    case Form = 'formulir';
    case Flow = 'alur';
    case OriginSchool = 'sekolah-asal';
    case TestRoom = 'ruang-tes';
    case TestSession = 'sesi-tes';
    case TestHoliday = 'libur-tes';
    case TestComponent = 'komponen-nilai';
    case Announcement = 'pengumuman';
    case ResultOutcome = 'hasil-seleksi';
    case News = 'kabar';
    case Question = 'tanya-jawab';
    case Other = 'lainnya';

    /**
     * The `auditable_type` of the kind; null for "Data lain".
     */
    public function type(): ?string
    {
        return match ($this) {
            self::Registration => Registration::class,
            self::Student => Student::class,
            self::Guardian => Guardian::class,
            self::Document => StudentDocument::class,
            self::Export => RegistrationExportController::AUDITABLE_TYPE,
            self::User => User::class,
            self::Setting => RecordSettingChange::AUDITABLE_TYPE,
            self::Year => AcademicYear::class,
            self::Wave => RegistrationWave::class,
            self::ClassType => ClassType::class,
            self::DocumentType => DocumentType::class,
            self::Statement => ClassStatement::class,
            self::Form => FormDefinition::class,
            self::Flow => Flow::class,
            self::OriginSchool => OriginSchoolLocal::class,
            self::TestRoom => TestRoom::class,
            self::TestSession => TestSession::class,
            self::TestHoliday => TestHoliday::class,
            self::TestComponent => TestComponent::class,
            self::Announcement => Announcement::class,
            self::ResultOutcome => ResultOutcome::class,
            self::News => SiteNewsItem::class,
            self::Question => SiteQnaItem::class,
            self::Other => null,
        };
    }

    public static function ofType(string $type): self
    {
        foreach (self::cases() as $kind) {
            if ($kind->type() === $type) {
                return $kind;
            }
        }

        return self::Other;
    }

    /**
     * @return list<string>
     */
    public static function knownTypes(): array
    {
        return array_values(array_filter(array_map(static fn (self $kind): ?string => $kind->type(), self::cases())));
    }

    public function label(): string
    {
        return Text::line('kinds.'.$this->value);
    }
}
