import type { Wave, WaveMoment } from './types';

/** Test data for the schedule and home pages. The texts are lang/id/Situs{Jadwal,Beranda}.php as the server sends them. */
export const situsTranslations = {
    SitusJadwal: {
        title: 'Jadwal pendaftaran',
        intro: 'Lihat kapan pendaftaran dibuka dan ditutup, kapan tes, pengumuman, dan daftar ulang.',
        year: 'Tahun ajaran {year}',
        timesNote: 'Semua jam memakai waktu {zone}.',
        empty: {
            title: 'Jadwal belum tersedia',
            text: 'Panitia sedang menyiapkan jadwal pendaftaran. Silakan kembali lagi nanti.',
        },
        state: {
            upcoming: 'Segera dibuka',
            open: 'Sedang dibuka',
            closed: 'Pendaftaran ditutup',
            finished: 'Selesai',
        },
        stage: {
            registration: 'Pendaftaran',
            test: 'Tes',
            announcement: 'Pengumuman',
            reregistration: 'Daftar ulang',
        },
        stageState: {
            past: 'Sudah lewat',
            current: 'Sedang berlangsung',
            upcoming: 'Akan datang',
            unscheduled: 'Belum ditentukan',
        },
        stagesLabel: 'Tahapan {wave}',
        testPending: 'Jadwal tes akan diumumkan lewat website ini dan nomor WhatsApp yang Anda daftarkan.',
        notSet: 'Tanggal belum ditentukan',
        opens: 'Dibuka',
        closes: 'Ditutup',
        until: 'sampai',
        quota: 'Kuota',
        quotaValue: '{n} murid',
        actions: {
            register: 'Daftar sekarang',
            requirements: 'Lihat persyaratan',
            schedule: 'Lihat jadwal lengkap',
        },
    },
    SitusBeranda: {
        title: 'Beranda',
        photoAlt: 'Foto {school}',
        logoAlt: 'Logo {school}',
        notice: {
            open: 'Pendaftaran {wave} sedang dibuka sampai {date}.',
            upcoming: 'Pendaftaran {wave} dibuka mulai {date}.',
        },
        waves: {
            title: 'Gelombang pendaftaran',
            intro: 'Pilih gelombang yang waktunya paling cocok untuk Anda.',
        },
        dates: {
            title: 'Tanggal penting',
            intro: 'Catat tanggal berikut agar tidak terlewat.',
            opens: 'Pendaftaran {wave} dibuka',
            closes: 'Pendaftaran {wave} ditutup',
            announcement: 'Pengumuman hasil {wave}',
            reregistration: 'Daftar ulang {wave} dimulai',
        },
        steps: {
            title: 'Cara mendaftar',
            intro: 'Ikuti langkah berikut dari awal sampai selesai.',
            step: 'Langkah {n}',
            registration: {
                title: 'Isi formulir',
                text: 'Isi data calon murid dan orang tua dengan lengkap.',
            },
            documents: {
                title: 'Unggah berkas',
                text: 'Kirim foto atau pindaian dokumen yang diminta.',
            },
            test: {
                title: 'Ikuti tes',
                text: 'Datang ke sekolah sesuai jadwal tes Anda.',
            },
            interview: {
                title: 'Ikuti wawancara',
                text: 'Calon murid dan orang tua berbincang dengan panitia.',
            },
            announcement: {
                title: 'Lihat pengumuman',
                text: 'Cek hasil seleksi pada tanggal pengumuman.',
            },
            reregistration: {
                title: 'Daftar ulang',
                text: 'Selesaikan daftar ulang agar tempat Anda aman.',
            },
        },
        photos: {
            title: 'Suasana sekolah',
        },
    },
};

export function moment(iso: string, date: string, time: string): WaveMoment {
    return { iso, date, time };
}

export function wave(overrides: Partial<Wave> = {}): Wave {
    return {
        id: 1,
        name: 'Gelombang 1',
        description: null,
        state: 'open',
        opens: moment('2027-01-01T08:00:00+07:00', 'Jumat, 1 Januari 2027', '08.00 WIB'),
        closes: moment('2027-01-31T23:59:00+07:00', 'Minggu, 31 Januari 2027', '23.59 WIB'),
        quota: 120,
        stages: [
            {
                key: 'registration',
                start: moment('2027-01-01T08:00:00+07:00', 'Jumat, 1 Januari 2027', '08.00 WIB'),
                end: moment('2027-01-31T23:59:00+07:00', 'Minggu, 31 Januari 2027', '23.59 WIB'),
                state: 'current',
                pending: false,
            },
            { key: 'test', start: null, end: null, state: 'unscheduled', pending: true },
            {
                key: 'announcement',
                start: moment('2027-02-05T09:00:00+07:00', 'Jumat, 5 Februari 2027', '09.00 WIB'),
                end: null,
                state: 'upcoming',
                pending: false,
            },
            { key: 'reregistration', start: null, end: null, state: 'unscheduled', pending: false },
        ],
        ...overrides,
    };
}
