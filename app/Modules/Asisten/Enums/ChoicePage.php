<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Enums;

use App\Modules\Situs\Support\Seo\SitePages;

/** The public pages a quick choice can open. The address follows the page language; null while the page is off. */
enum ChoicePage: string
{
    case Guide = 'panduan-pendaftaran';
    case Requirements = 'persyaratan';
    case Schedule = 'jadwal';
    case Qna = 'tanya-jawab';
    case Register = 'daftar';
    case Status = 'cek-status';
    case Announcements = 'pengumuman';

    public function url(): ?string
    {
        return SitePages::localizedUrl(match ($this) {
            self::Guide => 'situs.panduan',
            self::Requirements => 'situs.persyaratan',
            self::Schedule => 'situs.jadwal',
            self::Qna => 'situs.tanya-jawab',
            self::Register => 'pendaftaran.formulir',
            self::Status => 'cek-status',
            self::Announcements => 'pengumuman.publik',
        });
    }
}
