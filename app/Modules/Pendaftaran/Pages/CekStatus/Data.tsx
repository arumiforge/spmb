import { Head, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { DocumentRow, type DocumentRowTexts } from './components/DocumentRow';
import { Result } from './components/Result';
import { Scores } from './components/Scores';
import type {
    AnnouncementsArea,
    CardArea,
    DocumentsArea,
    ProgressArea,
    ScheduleArea,
    StatusArea,
    StatusPageProps,
    Text,
} from './components/types';

type PageProps = SharedProps & StatusPageProps;

/** Built-in Indonesian texts, shown while the PendaftaranStatusData group misses a line. */
const FALLBACK = {
    number: 'Nomor pendaftaran',
    class: 'Kelas pilihan',
    wave: 'Gelombang',
    year: 'Tahun ajaran',
    areas: 'Perkembangan pendaftaran',
    summary: 'Data pendaftaran',
    summaryHint: 'Sebagian nomor disamarkan untuk menjaga kerahasiaan.',
    edit: 'Perbaiki alamat dan kontak',
    newLinkTitle: 'Tautan pribadi baru',
    newLinkText: 'Tautan lama sudah tidak berlaku. Simpan tautan baru ini baik-baik. Tautan ini hanya muncul sekali.',
    copy: 'Salin tautan',
    copied: 'Tautan sudah disalin.',
    askNewLink: 'Buat tautan pribadi baru',
    askNewLinkHint: 'Pakai ini jika tautan lama hilang atau terbagi ke orang lain.',
    signOut: 'Keluar',
    signOutHint: 'Keluar jika Anda memakai perangkat bersama.',
    status: 'Status',
    documents: 'Berkas',
    note: 'Catatan panitia',
    upload: 'Unggah berkas',
    uploadAgain: 'Unggah lagi',
    send: 'Kirim berkas',
    sending: 'Mengirim…',
    day: 'Hari, tanggal',
    time: 'Jam',
    room: 'Ruang',
    location: 'Tempat',
    instructions: 'Petunjuk',
};

const AREA_ICONS: Record<StatusArea['key'], IconName> = {
    progress: 'task-done-02',
    documents: 'file-attachment',
    schedule: 'calendar-03',
    announcements: 'megaphone-01',
    card: 'student-card',
};

/**
 * The applicant's status page (`/cek-status/data`, D-246): progress, documents still to send, the test schedule
 * (D-062) and announcements, the registration card and a summary of the applicant's own data (numbers masked).
 * Phone first; three languages, Arabic right to left. Reached only with an applicant session.
 */
export default function Data() {
    const { title, locale, registration, areas, summary, newLink, actions } = usePage<PageProps>().props;
    const t = useT();
    const text: Text = (key, fallback) => t.or(`PendaftaranStatusData.${key}`, fallback);

    return (
        <>
            <Head title={title}>
                <meta name="robots" content="noindex, nofollow" />
            </Head>
            <section className="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-8 sm:px-6 sm:py-12">
                <header className="flex flex-col gap-2">
                    <h1
                        className="text-2xl font-bold tracking-tight text-balance sm:text-3xl"
                        data-testid="cek-status-name"
                    >
                        {registration.name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {text('page.number', FALLBACK.number)}:{' '}
                        <span
                            className="font-semibold text-foreground tabular-nums"
                            dir="ltr"
                            data-testid="cek-status-number-shown"
                        >
                            {registration.number}
                        </span>
                    </p>
                    <dl className="flex flex-wrap gap-x-6 gap-y-1 text-sm">
                        <Detail label={text('page.class', FALLBACK.class)} value={registration.class} />
                        <Detail label={text('page.wave', FALLBACK.wave)} value={registration.wave} />
                        <Detail label={text('page.year', FALLBACK.year)} value={registration.year} />
                    </dl>
                </header>

                {newLink && <NewLink link={newLink} text={text} />}

                <section aria-labelledby="cek-status-areas-title" className="flex flex-col gap-4">
                    <h2 id="cek-status-areas-title" className="sr-only">
                        {text('page.areas', FALLBACK.areas)}
                    </h2>
                    <div className="flex flex-col gap-4" data-testid="cek-status-areas">
                        {areas.map((area) => (
                            <Area key={area.key} area={area} locale={locale} text={text} />
                        ))}
                    </div>
                </section>

                {summary.length > 0 && (
                    <Card>
                        <CardContent className="flex flex-col gap-4">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 className="text-lg font-semibold">{text('page.summary', FALLBACK.summary)}</h2>
                                    <p className="text-sm text-muted-foreground">
                                        {text('page.summaryHint', FALLBACK.summaryHint)}
                                    </p>
                                </div>
                                {actions.edit && (
                                    <Button asChild variant="outline" data-testid="cek-status-edit">
                                        <a href={actions.edit}>
                                            <Icon name="edit-02" />
                                            {text('page.edit', FALLBACK.edit)}
                                        </a>
                                    </Button>
                                )}
                            </div>
                            <dl className="grid gap-3 sm:grid-cols-2" data-testid="cek-status-summary">
                                {summary.map((row) => (
                                    <div key={row.key} className="min-w-0">
                                        <dt className="text-sm text-muted-foreground">{row.label}</dt>
                                        <dd className="font-medium break-words">{row.value}</dd>
                                    </div>
                                ))}
                            </dl>
                        </CardContent>
                    </Card>
                )}

                <Access actions={actions} text={text} />
            </section>
        </>
    );
}

function Detail({ label, value }: { label: string; value: string | null }) {
    if (!value) {
        return null;
    }

    return (
        <div className="flex gap-1">
            <dt className="text-muted-foreground">{label}:</dt>
            <dd className="font-medium">{value}</dd>
        </div>
    );
}

function Area({ area, locale, text }: { area: StatusArea; locale: string; text: Text }) {
    return (
        <Card data-testid={`cek-status-area-${area.key}`}>
            <CardContent className="flex flex-col gap-3">
                <h2 className="flex items-center gap-2 text-lg font-semibold">
                    <Icon name={AREA_ICONS[area.key]} className="text-primary" />
                    {area.title}
                </h2>
                <AreaBody area={area} locale={locale} text={text} />
            </CardContent>
        </Card>
    );
}

function AreaBody({ area, locale, text }: { area: StatusArea; locale: string; text: Text }) {
    switch (area.key) {
        case 'progress':
            return <Progress area={area} text={text} />;
        case 'documents':
            return <Documents area={area} locale={locale} text={text} />;
        case 'schedule':
            return <Schedule area={area} text={text} />;
        case 'card':
            return <CardBody area={area} />;
        case 'announcements':
            return <Announcements area={area} text={text} />;
    }
}

/** The announced result and test scores of this applicant; the empty text until the school announces something. */
function Announcements({ area, text }: { area: AnnouncementsArea; text: Text }) {
    if (!area.result && !area.scores) {
        return (
            <p className="text-sm text-muted-foreground" data-testid="cek-status-announcements-empty">
                {area.empty}
            </p>
        );
    }

    return (
        <div className="flex flex-col gap-6">
            {area.result && <Result result={area.result} text={text} />}
            {area.scores && <Scores scores={area.scores} text={text} />}
        </div>
    );
}

function Progress({ area, text }: { area: ProgressArea; text: Text }) {
    return (
        <>
            <dl className="grid gap-3 sm:grid-cols-2">
                <div>
                    <dt className="text-sm text-muted-foreground">{text('areas.progress.status', FALLBACK.status)}</dt>
                    <dd className="font-semibold" data-testid="cek-status-progress-status">
                        {area.status.label}
                    </dd>
                </div>
                <div>
                    <dt className="text-sm text-muted-foreground">
                        {text('areas.progress.documents', FALLBACK.documents)}
                    </dt>
                    <dd className="font-semibold">{area.documents.label}</dd>
                </div>
            </dl>
            <p className={area.cancelled ? 'text-sm text-destructive' : 'text-sm text-muted-foreground'}>
                {area.message}
            </p>
        </>
    );
}

function Documents({ area, locale, text }: { area: DocumentsArea; locale: string; text: Text }) {
    if (area.rows.length === 0) {
        return <p className="text-sm text-muted-foreground">{area.empty}</p>;
    }

    const texts: DocumentRowTexts = {
        note: text('areas.documents.note', FALLBACK.note),
        upload: text('areas.documents.upload', FALLBACK.upload),
        uploadAgain: text('areas.documents.uploadAgain', FALLBACK.uploadAgain),
        send: text('areas.documents.send', FALLBACK.send),
        sending: text('areas.documents.sending', FALLBACK.sending),
    };

    return (
        <ul className="flex flex-col gap-3">
            {area.rows.map((row) => (
                <DocumentRow key={row.id} row={row} locale={locale} text={texts} />
            ))}
        </ul>
    );
}

/** The test seat (D-062): day, time, room, place, status and the school's instructions; "Belum dijadwalkan" otherwise. */
function Schedule({ area, text }: { area: ScheduleArea; text: Text }) {
    const seat = area.seat;
    if (!seat) {
        return (
            <p className="text-sm text-muted-foreground" data-testid="cek-status-schedule-empty">
                {area.empty}
            </p>
        );
    }

    const rows = [
        { key: 'day', label: text('areas.schedule.day', FALLBACK.day), value: seat.dateLabel ?? seat.date },
        { key: 'time', label: text('areas.schedule.time', FALLBACK.time), value: seat.time },
        { key: 'room', label: text('areas.schedule.room', FALLBACK.room), value: seat.room },
        { key: 'location', label: text('areas.schedule.location', FALLBACK.location), value: seat.location },
        { key: 'status', label: text('areas.schedule.status', FALLBACK.status), value: seat.statusLabel },
    ].filter((row) => row.value);

    return (
        <>
            <dl className="grid gap-3 sm:grid-cols-2" data-testid="cek-status-schedule">
                {rows.map((row) => (
                    <div key={row.key} className="min-w-0">
                        <dt className="text-sm text-muted-foreground">{row.label}</dt>
                        <dd className="font-semibold break-words" data-testid={`cek-status-schedule-${row.key}`}>
                            {row.value}
                        </dd>
                    </div>
                ))}
            </dl>
            {seat.instructions && (
                <div className="flex flex-col gap-1 rounded-md bg-muted p-3">
                    <p className="text-sm font-semibold">
                        {text('areas.schedule.instructions', FALLBACK.instructions)}
                    </p>
                    <p className="text-sm whitespace-pre-line" data-testid="cek-status-schedule-instructions">
                        {seat.instructions}
                    </p>
                </div>
            )}
        </>
    );
}

function CardBody({ area }: { area: CardArea }) {
    if (!area.available || !area.url) {
        return <p className="text-sm text-muted-foreground">{area.reason}</p>;
    }

    return (
        <Button asChild size="lg" className="self-start" data-testid="cek-status-card">
            <a href={area.url}>
                <Icon name="download-04" />
                {area.download}
            </a>
        </Button>
    );
}

function NewLink({ link, text }: { link: string; text: Text }) {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        if (typeof navigator === 'undefined' || !navigator.clipboard) {
            return;
        }

        try {
            await navigator.clipboard.writeText(link);
            setCopied(true);
        } catch {
            setCopied(false);
        }
    };

    return (
        <Card className="border-primary" data-testid="cek-status-new-link">
            <CardContent className="flex flex-col gap-3">
                <h2 className="flex items-center gap-2 text-lg font-semibold">
                    <Icon name="link-01" />
                    {text('page.newLinkTitle', FALLBACK.newLinkTitle)}
                </h2>
                <p className="text-sm text-muted-foreground">{text('page.newLinkText', FALLBACK.newLinkText)}</p>
                <a
                    href={link}
                    dir="ltr"
                    className="rounded-md border bg-muted/40 p-3 font-mono text-sm break-all text-primary underline-offset-4 hover:underline"
                >
                    {link}
                </a>
                <div className="flex flex-wrap items-center gap-3">
                    <Button type="button" variant="outline" onClick={() => void copy()}>
                        <Icon name="copy-01" />
                        {text('page.copy', FALLBACK.copy)}
                    </Button>
                    <span role="status" className="text-sm text-muted-foreground">
                        {copied ? text('page.copied', FALLBACK.copied) : ''}
                    </span>
                </div>
            </CardContent>
        </Card>
    );
}

function Access({ actions, text }: { actions: StatusPageProps['actions']; text: Text }) {
    if (!actions.newLink && !actions.signOut) {
        return null;
    }

    return (
        <div className="flex flex-col gap-4 border-t pt-6">
            {actions.newLink && (
                <ActionRow hint={text('page.askNewLinkHint', FALLBACK.askNewLinkHint)}>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => router.post(actions.newLink ?? '')}
                        data-testid="cek-status-new-link-ask"
                    >
                        <Icon name="refresh" />
                        {text('page.askNewLink', FALLBACK.askNewLink)}
                    </Button>
                </ActionRow>
            )}
            {actions.signOut && (
                <ActionRow hint={text('page.signOutHint', FALLBACK.signOutHint)}>
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => router.post(actions.signOut ?? '')}
                        data-testid="cek-status-sign-out"
                    >
                        <Icon name="logout-01" />
                        {text('page.signOut', FALLBACK.signOut)}
                    </Button>
                </ActionRow>
            )}
        </div>
    );
}

function ActionRow({ hint, children }: { hint: string; children: ReactNode }) {
    return (
        <div className="flex flex-col items-start gap-1">
            {children}
            <p className="text-sm text-muted-foreground">{hint}</p>
        </div>
    );
}

Data.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
