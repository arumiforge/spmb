import { Head, router, usePage } from '@inertiajs/react';
import { type ReactNode, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

type State = 'valid' | 'cancelled' | 'invalid';

interface CardDetails {
    number: string;
    name: string;
    classType: string | null;
    wave: string | null;
}

type AttendanceStatus = 'none' | 'pending' | 'rescheduled' | 'present' | 'absent' | 'finished';

/** Test attendance, only for signed-in staff who record it (contract CardAttendance, bound by the Tes module). */
export interface CardAttendance {
    status: AttendanceStatus;
    session: { date: string; time: string; room: string; label: string | null } | null;
    arrivedAt: string | null;
    /** Where "Catat Hadir" posts to; null when there is nothing to record. */
    recordUrl: string | null;
    sessionUrl: string | null;
    scheduleUrl: string | null;
}

export interface PeriksaProps {
    title: string;
    state: State;
    school: string;
    /** Null when the card is unknown or replaced: the page says nothing about it. */
    card: CardDetails | null;
    /** The staff registration page, only for signed-in staff who may see registrations. */
    staffUrl: string | null;
    attendance: CardAttendance | null;
}

/** Built-in Indonesian texts, shown while the KartuPeriksa group misses a line. */
const FALLBACK = {
    validTitle: 'Kartu sah',
    validText: 'Kartu ini terdaftar di sistem pendaftaran {0}.',
    cancelledTitle: 'Pendaftaran dibatalkan',
    cancelledText: 'Pendaftaran calon murid ini sudah dibatalkan. Hubungi panitia jika ada pertanyaan.',
    invalidTitle: 'Kartu tidak berlaku',
    invalidText:
        'Kartu ini sudah diganti dengan kartu baru atau tidak dikenal. Mintalah calon murid menunjukkan kartu terbaru, atau hubungi panitia.',
    number: 'Nomor pendaftaran',
    name: 'Nama calon murid',
    classType: 'Kelas pilihan',
    wave: 'Gelombang',
    staff: 'Buka data pendaftar',
    attendanceTitle: 'Kehadiran tes',
    attendanceNone: 'Belum dapat jadwal tes.',
    attendanceArrange: 'Atur jadwal tes',
    attendancePending: 'Belum tercatat hadir.',
    attendancePresent: 'Sudah tercatat hadir.',
    attendanceFinished: 'Sudah selesai tes.',
    attendanceAbsent: 'Tercatat tidak hadir.',
    attendanceArrived: 'Datang pukul {0}',
    attendanceRecord: 'Catat Hadir',
    attendanceOpen: 'Buka daftar sesi ini',
    attendanceSession: 'Sesi tes',
    attendanceRoom: 'Ruang',
    privacy: 'Halaman ini hanya menampilkan data seperlunya untuk memeriksa kartu.',
};

type TextKey = keyof typeof FALLBACK;
type Text = (key: TextKey, replacements?: string[]) => string;

const ATTENDANCE: Record<AttendanceStatus, { text: TextKey; icon: IconName; tone: string }> = {
    none: { text: 'attendanceNone', icon: 'alert-02', tone: 'text-amber-700 dark:text-amber-400' },
    pending: { text: 'attendancePending', icon: 'clock-01', tone: 'text-foreground' },
    rescheduled: { text: 'attendancePending', icon: 'clock-01', tone: 'text-foreground' },
    present: { text: 'attendancePresent', icon: 'checkmark-badge-01', tone: 'text-emerald-700 dark:text-emerald-400' },
    absent: { text: 'attendanceAbsent', icon: 'alert-02', tone: 'text-amber-700 dark:text-amber-400' },
    finished: {
        text: 'attendanceFinished',
        icon: 'checkmark-badge-01',
        tone: 'text-emerald-700 dark:text-emerald-400',
    },
};

const LOOK: Record<State, { icon: IconName; tone: string }> = {
    valid: { icon: 'checkmark-badge-01', tone: 'text-emerald-700 dark:text-emerald-400' },
    cancelled: { icon: 'alert-02', tone: 'text-amber-700 dark:text-amber-400' },
    invalid: { icon: 'cancel-01', tone: 'text-destructive' },
};

/**
 * Card check page (`/kartu/{token}`, D-247): what the person who scans the QR code sees. Valid, cancelled, or one
 * neutral "not valid" answer for a replaced or unknown card. Only the number, name, class and wave; phone first,
 * three languages, Arabic right to left. Signed-in staff also get a link to the registration and, when they record test
 * attendance, the test part below: opening the page records nothing, only the button does (D-151).
 */
export default function Periksa() {
    const { title, state, school, card, staffUrl, attendance } = usePage<SharedProps & PeriksaProps>().props;
    const t = useT();
    const text: Text = (key, replacements) => t.or(`KartuPeriksa.${key}`, FALLBACK[key], replacements);
    const look = LOOK[state];

    return (
        <>
            <Head title={title}>
                <meta name="robots" content="noindex" />
            </Head>
            <section className="mx-auto flex w-full max-w-xl flex-col gap-6 px-4 py-8 sm:px-6 sm:py-12">
                <div className="flex flex-col gap-3" data-testid="kartu-periksa" data-state={state}>
                    <span className={`flex items-center gap-2 ${look.tone}`}>
                        <Icon name={look.icon} className="size-7" />
                        <h1 className="text-2xl font-bold tracking-tight text-balance">{text(`${state}Title`)}</h1>
                    </span>
                    <p className="text-muted-foreground">
                        {state === 'valid' ? text('validText', [school]) : text(`${state}Text`)}
                    </p>
                </div>

                {card && (
                    <Card data-testid="kartu-periksa-data">
                        <CardContent>
                            <dl className="grid gap-3 sm:grid-cols-[auto_1fr] sm:gap-x-6">
                                <Row label={text('number')} value={card.number} strong />
                                <Row label={text('name')} value={card.name} />
                                {card.classType && <Row label={text('classType')} value={card.classType} />}
                                {card.wave && <Row label={text('wave')} value={card.wave} />}
                            </dl>
                        </CardContent>
                    </Card>
                )}

                {attendance && <Attendance attendance={attendance} text={text} />}

                {staffUrl && (
                    <Button
                        asChild
                        size="lg"
                        variant={attendance ? 'outline' : 'default'}
                        data-testid="kartu-periksa-staf"
                    >
                        <a href={staffUrl}>
                            <Icon name="user-search-01" />
                            {text('staff')}
                        </a>
                    </Button>
                )}

                <p className="text-sm text-muted-foreground">{text('privacy')}</p>
            </section>
        </>
    );
}

function Attendance({ attendance, text }: { attendance: CardAttendance; text: Text }) {
    const [busy, setBusy] = useState(false);
    const { status, session, arrivedAt, recordUrl, sessionUrl, scheduleUrl } = attendance;
    const look = ATTENDANCE[status];

    return (
        <Card data-testid="kartu-periksa-kehadiran" data-status={status}>
            <CardContent className="flex flex-col gap-4">
                <h2 className="text-lg font-semibold">{text('attendanceTitle')}</h2>
                {session && (
                    <dl className="grid gap-3 sm:grid-cols-[auto_1fr] sm:gap-x-6">
                        <Row
                            label={text('attendanceSession')}
                            value={[session.label, session.date, session.time].filter(Boolean).join(' · ')}
                        />
                        <Row label={text('attendanceRoom')} value={session.room} />
                    </dl>
                )}
                <div className="flex flex-col gap-1">
                    <p className={`flex items-center gap-2 font-medium ${look.tone}`}>
                        <Icon name={look.icon} className="size-5 shrink-0" />
                        {text(look.text)}
                    </p>
                    {arrivedAt && (
                        <p className="text-sm text-muted-foreground">{text('attendanceArrived', [arrivedAt])}</p>
                    )}
                </div>
                {recordUrl && (
                    <Button
                        type="button"
                        size="lg"
                        disabled={busy}
                        data-testid="kartu-periksa-catat"
                        onClick={() =>
                            router.post(
                                recordUrl,
                                {},
                                {
                                    preserveScroll: true,
                                    onStart: () => setBusy(true),
                                    onFinish: () => setBusy(false),
                                },
                            )
                        }
                    >
                        <Icon name="user-check-01" />
                        {text('attendanceRecord')}
                    </Button>
                )}
                {scheduleUrl && (
                    <Button asChild size="lg" data-testid="kartu-periksa-jadwal">
                        <a href={scheduleUrl}>{text('attendanceArrange')}</a>
                    </Button>
                )}
                {sessionUrl && (
                    <Button asChild variant="outline" size="lg" data-testid="kartu-periksa-sesi">
                        <a href={sessionUrl}>{text('attendanceOpen')}</a>
                    </Button>
                )}
            </CardContent>
        </Card>
    );
}

function Row({ label, value, strong = false }: { label: string; value: string; strong?: boolean }) {
    return (
        <>
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd
                className={strong ? 'text-lg font-semibold tabular-nums rtl:text-right' : 'font-medium'}
                dir={strong ? 'ltr' : undefined}
                data-testid={strong ? 'kartu-periksa-nomor' : undefined}
            >
                {value}
            </dd>
        </>
    );
}

Periksa.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
