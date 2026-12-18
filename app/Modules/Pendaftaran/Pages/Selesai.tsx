import { Head, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import { formatNumber } from '@/lib/locale';
import type { SharedProps } from '@/types';

interface Registration {
    number: string;
    name: string;
    class: string | null;
    wave: string | null;
}

interface NextStep {
    key: string;
    title: string;
    text: string;
}

interface Props {
    title: string;
    /** Null on a reload: the one-time value is gone, the page says "already sent". */
    registration: Registration | null;
    /** The private access link, shown once (D-241). */
    accessLink: string | null;
    duplicateHint: string | null;
    nextSteps: NextStep[];
    /** Cek Status (R12); null while the page does not exist. */
    statusUrl: string | null;
    homeUrl: string;
}

type PageProps = SharedProps & Props;

/** Built-in Indonesian texts, shown while the PendaftaranKirim group misses a line. */
const FALLBACK = {
    heading: 'Pendaftaran berhasil dikirim',
    lead: 'Terima kasih. Data pendaftaran sudah kami terima.',
    number: 'Nomor pendaftaran',
    name: 'Nama calon murid',
    class: 'Kelas pilihan',
    wave: 'Gelombang',
    save: 'Simpan nomor ini. Anda bisa memotret layar atau mencatatnya.',
    linkTitle: 'Tautan pribadi Anda',
    linkText:
        'Lewat tautan ini Anda bisa melihat perkembangan pendaftaran. Tautan ini hanya muncul sekali. Simpan baik-baik dan jangan dibagikan ke orang lain.',
    copy: 'Salin tautan',
    copied: 'Tautan sudah disalin.',
    nextTitle: 'Langkah berikutnya',
    status: 'Cek Status',
    home: 'Kembali ke beranda',
    againHeading: 'Pendaftaran sudah terkirim',
    againText:
        'Pendaftaran dari perangkat ini sudah terkirim. Nomor dan tautan pribadi hanya ditampilkan sekali, tepat setelah dikirim.',
    againStatus: 'Untuk melihat perkembangannya, buka tautan pribadi yang sudah Anda simpan atau gunakan Cek Status.',
    againLink: 'Untuk melihat perkembangannya, buka tautan pribadi yang sudah Anda simpan.',
};

/**
 * Finish page after sending the public form (`/daftar/selesai`, D-241): the number, the private link (shown once)
 * and the next steps of the school's applicant flow. Phone first; three languages, Arabic right to left.
 */
export default function Selesai() {
    const { title, registration, accessLink, duplicateHint, nextSteps, statusUrl, homeUrl, locale } =
        usePage<PageProps>().props;
    const t = useT();
    const text = (key: string, fallback: string) => t.or(`PendaftaranKirim.${key}`, fallback);

    return (
        <>
            <Head title={title}>
                <meta name="robots" content="noindex" />
            </Head>
            <section className="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-8 sm:px-6 sm:py-12">
                {registration ? (
                    <Sent
                        registration={registration}
                        accessLink={accessLink}
                        duplicateHint={duplicateHint}
                        nextSteps={nextSteps}
                        locale={locale}
                        text={text}
                    />
                ) : (
                    <div className="flex flex-col gap-3" data-testid="daftar-selesai-terkirim">
                        <h1 className="text-2xl font-bold tracking-tight text-balance">
                            {text('again.heading', FALLBACK.againHeading)}
                        </h1>
                        <p className="text-muted-foreground">{text('again.text', FALLBACK.againText)}</p>
                        <p className="text-muted-foreground">
                            {statusUrl
                                ? text('again.status', FALLBACK.againStatus)
                                : text('again.link', FALLBACK.againLink)}
                        </p>
                    </div>
                )}
                <div className="flex flex-col gap-3 sm:flex-row">
                    {statusUrl && (
                        <Button asChild size="lg" data-testid="daftar-selesai-cek-status">
                            <a href={statusUrl}>
                                <Icon name="file-search" />
                                {text('page.status', FALLBACK.status)}
                            </a>
                        </Button>
                    )}
                    <Button asChild size="lg" variant="outline" data-testid="daftar-selesai-beranda">
                        <a href={homeUrl}>
                            <Icon name="home-01" />
                            {text('page.home', FALLBACK.home)}
                        </a>
                    </Button>
                </div>
            </section>
        </>
    );
}

interface SentProps {
    registration: Registration;
    accessLink: string | null;
    duplicateHint: string | null;
    nextSteps: NextStep[];
    locale: SharedProps['locale'];
    text: (key: string, fallback: string) => string;
}

function Sent({ registration, accessLink, duplicateHint, nextSteps, locale, text }: SentProps) {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        if (!accessLink || typeof navigator === 'undefined' || !navigator.clipboard) {
            return;
        }

        try {
            await navigator.clipboard.writeText(accessLink);
            setCopied(true);
        } catch {
            setCopied(false);
        }
    };

    return (
        <>
            <div className="flex flex-col items-start gap-3">
                <Icon name="checkmark-circle-02" className="size-12 text-primary" />
                <h1 className="text-2xl font-bold tracking-tight text-balance sm:text-3xl">
                    {text('page.heading', FALLBACK.heading)}
                </h1>
                <p className="text-muted-foreground">{text('page.lead', FALLBACK.lead)}</p>
            </div>

            <Card>
                <CardContent className="flex flex-col gap-4">
                    <div>
                        <p className="text-sm text-muted-foreground">{text('page.number', FALLBACK.number)}</p>
                        <p
                            className="text-3xl font-bold tracking-wide break-all tabular-nums"
                            dir="ltr"
                            data-testid="daftar-selesai-number"
                        >
                            {registration.number}
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">{text('page.save', FALLBACK.save)}</p>
                    </div>
                    <dl className="grid gap-3 sm:grid-cols-3">
                        <Detail label={text('page.name', FALLBACK.name)} value={registration.name} testId="name" />
                        <Detail label={text('page.class', FALLBACK.class)} value={registration.class} testId="class" />
                        <Detail label={text('page.wave', FALLBACK.wave)} value={registration.wave} testId="wave" />
                    </dl>
                </CardContent>
            </Card>

            {duplicateHint && (
                <p className="rounded-lg border bg-muted/40 p-4 text-sm" data-testid="daftar-selesai-hint">
                    {duplicateHint}
                </p>
            )}

            {accessLink && (
                <Card>
                    <CardContent className="flex flex-col gap-3">
                        <h2 className="flex items-center gap-2 text-lg font-semibold">
                            <Icon name="link-01" />
                            {text('page.linkTitle', FALLBACK.linkTitle)}
                        </h2>
                        <p className="text-sm text-muted-foreground">{text('page.linkText', FALLBACK.linkText)}</p>
                        <a
                            href={accessLink}
                            dir="ltr"
                            className="rounded-md border bg-muted/40 p-3 font-mono text-sm break-all text-primary underline-offset-4 hover:underline"
                            data-testid="daftar-selesai-link"
                        >
                            {accessLink}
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
            )}

            {nextSteps.length > 0 && (
                <section aria-labelledby="langkah-berikutnya" className="flex flex-col gap-3">
                    <h2 id="langkah-berikutnya" className="text-lg font-semibold">
                        {text('page.nextTitle', FALLBACK.nextTitle)}
                    </h2>
                    <ol className="flex flex-col gap-3" data-testid="daftar-selesai-steps">
                        {nextSteps.map((step, index) => (
                            <li key={step.key} className="flex gap-3">
                                <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-foreground tabular-nums">
                                    {formatNumber(index + 1, locale)}
                                </span>
                                <div>
                                    <h3 className="font-medium">{step.title}</h3>
                                    <p className="text-sm text-muted-foreground">{step.text}</p>
                                </div>
                            </li>
                        ))}
                    </ol>
                </section>
            )}
        </>
    );
}

function Detail({ label, value, testId }: { label: string; value: string | null; testId: string }) {
    if (!value) {
        return null;
    }

    return (
        <div>
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="font-medium" data-testid={`daftar-selesai-${testId}`}>
                {value}
            </dd>
        </div>
    );
}

Selesai.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
