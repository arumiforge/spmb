/** Test data for the public Situs pages (tests only): props as PublicSite, Home and Situs send them. */
import { sharedProps } from '@/components/admin/test-props';
import { siteChrome } from '@/components/public/fixtures';
import type { SiteChrome } from '@/components/public/types';
import type { Translations } from '@/types';

import type {
    BerandaProps,
    JadwalProps,
    PersyaratanProps,
    QuestionTopic,
    RequirementDocument,
    SchoolMap,
    SiteLinks,
    WaveCard,
} from './types';

/** SitusPublik.php (id) without the head descriptions and Tanya Jawab, so the tests read real sentences. */
export const situsPublik = {
    common: {
        register: 'Daftar Sekarang',
        checkStatus: 'Cek Status',
        seeRequirements: 'Lihat Persyaratan',
        seeSchedule: 'Lihat Jadwal',
        readGuide: 'Baca Panduan',
        academicYear: 'Tahun Ajaran {0}',
        opensNewTab: '(membuka tab baru)',
    },
    home: {
        introOpen:
            'Pendaftaran murid baru sedang dibuka. Daftar online dari HP atau komputer, tanpa perlu datang ke sekolah.',
        introOffline: 'Pendaftaran sedang berlangsung di sekolah. Silakan datang langsung untuk dibantu panitia.',
        introClosed:
            'Pendaftaran murid baru belum dibuka. Sambil menunggu, baca persyaratan dan jadwal agar Bapak/Ibu siap saat pendaftaran dibuka.',
        introGuide: 'Baca panduan pendaftaran untuk mengetahui langkah-langkahnya.',
        slidesLabel: 'Foto sekolah',
        slidesPause: 'Hentikan pergantian foto',
        slidesPlay: 'Putar pergantian foto',
        slideShow: 'Tampilkan foto {0}',
        stepsTitle: 'Cara mendaftar',
        stepsIntro: 'Empat langkah saja. Sebagian besar bisa dilakukan dari HP.',
        step: 'Langkah {0}',
        steps: [
            {
                title: 'Siapkan data dan berkas',
                text: 'Baca persyaratan dan siapkan berkas yang diminta. Berkas tertentu diunggah langsung di formulir.',
            },
            {
                title: 'Isi formulir',
                text: 'Isi data calon murid, sekolah asal, dan orang tua atau wali. Unggah berkas di langkah terakhir.',
            },
            {
                title: 'Simpan nomor dan kartu',
                text: 'Simpan nomor pendaftaran dan tautan pribadi. Unduh kartu di halaman Cek Status.',
            },
            {
                title: 'Ikuti tes dan pengumuman',
                text: 'Datang tes sesuai jadwal, lalu lihat hasilnya di Cek Status.',
            },
        ],
        wavesTitle: 'Gelombang pendaftaran',
        wavesIntro:
            'Daftar di gelombang yang sedang dibuka. Setiap gelombang punya tanggal tes dan pengumuman sendiri.',
        wavesAll: 'Lihat jadwal lengkap',
        requirementsTitle: 'Persyaratan',
        requirementsIntro: 'Berkas yang diunggah saat mengisi formulir dan dokumen asli yang dibawa ke sekolah.',
        requirementsMore: '+{0} berkas lainnya',
        requirementsAll: 'Lihat semua persyaratan',
        faqTitle: 'Pertanyaan yang sering diajukan',
        faqIntro: 'Jawaban singkat untuk pertanyaan orang tua.',
        faqAll: 'Lihat semua tanya jawab',
        contactTitle: 'Lokasi dan kontak',
        contactIntro: 'Datang langsung, telepon, atau kirim pesan. Panitia siap membantu.',
        address: 'Alamat',
        phone: 'Telepon',
        whatsapp: 'WhatsApp panitia',
        email: 'Email',
        directions: 'Buka petunjuk arah',
    },
    waves: {
        status: {
            belum_dibuka: 'Akan dibuka',
            aktif: 'Sedang dibuka',
            ditutup: 'Sudah ditutup',
            selesai: 'Selesai',
        },
        opens: 'Dibuka',
        closes: 'Ditutup',
        quota: 'Kuota',
        quotaValue: '{0} murid',
        test: 'Tes pemetaan',
        testPending: 'Akan diinformasikan melalui website resmi SPMB dan WhatsApp yang terdaftar',
        announcement: 'Pengumuman hasil',
        reregistration: 'Daftar ulang',
        notYet: 'Akan diinformasikan',
        range: '{0} – {1}',
        emptyTitle: 'Jadwal belum diumumkan',
        emptyText: 'Panitia sedang menyiapkan jadwal pendaftaran. Silakan cek lagi nanti.',
    },
    documents: {
        required: 'Wajib',
        optional: 'Tidak wajib',
        mayFollow: 'Boleh menyusul',
        upload: 'Diunggah di formulir',
        uploadLater: 'Diunggah di Cek Status',
        paper: 'Dokumen asli',
        dueRegistration: 'Dibawa saat pendaftaran',
        dueReregistration: 'Dibawa saat daftar ulang',
        dueNone: 'Tidak perlu dibawa',
        fileRule: 'Format {0}, paling besar {1}',
    },
    persyaratan: {
        title: 'Persyaratan Pendaftaran',
        intro: 'Siapkan berkas berikut sebelum mendaftar agar pendaftaran berjalan lancar.',
        uploadsTitle: 'Berkas yang diunggah',
        uploadsIntro: 'Foto atau pindai berkas dengan jelas. Semua tulisan harus terbaca.',
        paperTitle: 'Dokumen asli yang dibawa',
        paperIntro: 'Dokumen ini tidak perlu diunggah. Bawa aslinya ke sekolah, panitia akan memeriksanya.',
        emptyTitle: 'Daftar berkas belum diumumkan',
        emptyText: 'Panitia sedang menyiapkan daftar berkas. Silakan cek lagi nanti atau hubungi panitia.',
        stepsTitle: 'Langkah pendaftaran',
        steps: {
            prepare: 'Siapkan berkas yang diminta di atas.',
            prepareNoDocs: 'Siapkan data diri calon murid dan data orang tua atau wali.',
            form: 'Isi formulir pendaftaran online, atau datang langsung ke sekolah untuk dibantu panitia.',
            number: 'Simpan nomor pendaftaran dan tautan pribadi yang muncul setelah mendaftar.',
            upload: 'Pantau pemeriksaan berkas di halaman Cek Status. Unggah ulang jika panitia memintanya.',
            card: 'Unduh dan cetak kartu pendaftaran.',
            test: 'Ikuti tes sesuai jadwal yang diumumkan panitia.',
        },
    },
    jadwal: {
        title: 'Jadwal Pendaftaran',
        intro: 'Pendaftaran dibagi menjadi beberapa gelombang. Daftar di gelombang yang sedang dibuka.',
        timesNote: 'Semua waktu dalam WIB.',
    },
};

export const translations = {
    App: {
        home: 'Beranda',
        breadcrumb: 'Breadcrumb',
        skipToContent: 'Langsung ke isi halaman',
        staffLogin: 'Masuk Petugas',
        openMenu: 'Buka menu',
        menu: 'Menu',
        contactTitle: 'Kontak sekolah',
        footerLinks: 'Tautan',
        readMore: 'Lihat selengkapnya',
        readLess: 'Tutup',
        opensNewTab: '(terbuka di tab baru)',
    },
    Publik: { news: { region: 'Berita singkat' }, popup: { close: 'Tutup' } },
    SitusPublik: situsPublik,
};

/** A few Arabic texts for the right-to-left smoke tests. */
export const arabic = {
    App: { home: 'الرئيسية' },
    SitusPublik: {
        ...situsPublik,
        common: { ...situsPublik.common, register: 'سجّل الآن', checkStatus: 'التحقق من الحالة' },
        jadwal: { ...situsPublik.jadwal, title: 'جدول التسجيل' },
        persyaratan: { ...situsPublik.persyaratan, title: 'شروط التسجيل' },
        waves: {
            ...situsPublik.waves,
            status: { belum_dibuka: 'يُفتح قريبًا', aktif: 'مفتوح الآن', ditutup: 'مغلق', selesai: 'انتهى' },
        },
    },
};

export function wave(overrides: Partial<WaveCard> = {}): WaveCard {
    return {
        id: 1,
        number: 1,
        name: 'Gelombang 1',
        description: null,
        status: 'aktif',
        opens: '4 Januari 2027, 00.00 WIB',
        closes: '27 Februari 2027, 23.59 WIB',
        quota: '120',
        test: '6 Maret 2027',
        announcement: '13 Maret 2027, 08.00 WIB',
        reregistration: '15 Maret 2027 – 20 Maret 2027',
        ...overrides,
    };
}

export function doc(overrides: Partial<RequirementDocument> = {}): RequirementDocument {
    return {
        id: 1,
        code: 'kk',
        name: 'Kartu Keluarga',
        description: null,
        required: true,
        kind: 'upload',
        inForm: true,
        due: 'none',
        mayFollow: false,
        formats: 'JPG, PNG, PDF',
        maxSize: '2 MB',
        template: null,
        ...overrides,
    };
}

/** An original brought to the school (D-118). */
export function paper(overrides: Partial<RequirementDocument> = {}): RequirementDocument {
    return doc({
        id: 90,
        code: 'akta',
        name: 'Akta Kelahiran asli',
        kind: 'paper',
        inForm: false,
        due: 'registration',
        formats: null,
        maxSize: null,
        ...overrides,
    });
}

export function questions(): QuestionTopic[] {
    return [
        {
            slug: 'biaya',
            topic: 'Biaya',
            items: [
                {
                    id: 'pertanyaan-1',
                    question: 'Berapa biaya pendaftaran?',
                    html: '<p>Pendaftaran <strong>gratis</strong>.</p>',
                },
                { id: 'pertanyaan-2', question: 'Apakah ada seragam?', html: '<p>Ada, dibeli saat daftar ulang.</p>' },
            ],
        },
    ];
}

export function links(overrides: Partial<SiteLinks> = {}): SiteLinks {
    return {
        home: '/',
        register: '/daftar',
        checkStatus: '/cek-status',
        requirements: '/persyaratan',
        schedule: '/jadwal',
        qa: '/tanya-jawab',
        guide: '/panduan',
        ...overrides,
    };
}

export function map(overrides: Partial<SchoolMap> = {}): SchoolMap {
    return {
        embedUrl: 'https://www.google.com/maps/embed?pb=!1m18',
        directionsUrl: 'https://www.google.com/maps/search/?api=1&query=SMP%20Contoh',
        title: 'Peta lokasi SMP Contoh',
        ...overrides,
    };
}

/** Shared props and the public chrome; `ar` gives the Arabic page (dir rtl). */
function base(site: Partial<SiteChrome> = {}, ar = false) {
    return {
        ...sharedProps({
            // home.steps is a list, as PHP sends it (JSON array); the Translations type knows only objects.
            t: (ar ? arabic : translations) as unknown as Translations,
            auth: { user: null },
            locale: ar ? 'ar' : 'id',
            dir: ar ? 'rtl' : 'ltr',
            features: ['Situs', 'Pendaftaran', 'Berkas'],
        }),
        site: siteChrome({
            contact: {
                address: 'Jl. Contoh No. 1\nKudus',
                phone: '0291 123',
                phoneHref: 'tel:0291123',
                whatsapp: '0812 3456 7890',
                whatsappUrl: 'https://wa.me/6281234567890',
                email: 'info@sekolah.test',
            },
            ...site,
        }),
    };
}

export function berandaProps(
    overrides: Partial<BerandaProps> = {},
    { site, ar }: { site?: Partial<SiteChrome>; ar?: boolean } = {},
): BerandaProps {
    return {
        ...base(site, ar),
        hero: {
            intro: 'Pendaftaran murid baru sedang dibuka.',
            banner: { state: 'open', text: 'Gelombang 1 sedang dibuka sampai 27 Februari 2027.' },
            slides: [],
        },
        steps: true,
        waves: [wave()],
        documents: [doc()],
        questions: questions(),
        map: map(),
        links: links(),
        ...overrides,
    } as BerandaProps;
}

export function persyaratanProps(
    overrides: Partial<PersyaratanProps> = {},
    { ar }: { ar?: boolean } = {},
): PersyaratanProps {
    return {
        ...base({}, ar),
        academicYear: '2027/2028',
        documents: [doc(), paper()],
        berkasOn: true,
        kartuOn: true,
        map: map(),
        links: links(),
        ...overrides,
    } as PersyaratanProps;
}

export function jadwalProps(overrides: Partial<JadwalProps> = {}, { ar }: { ar?: boolean } = {}): JadwalProps {
    return {
        ...base({}, ar),
        academicYear: '2027/2028',
        waves: [wave()],
        banner: { state: 'open', text: 'Gelombang 1 sedang dibuka sampai 27 Februari 2027.' },
        map: map(),
        links: links(),
        ...overrides,
    } as JadwalProps;
}
