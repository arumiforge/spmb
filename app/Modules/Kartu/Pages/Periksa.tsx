import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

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

export interface PeriksaProps {
    title: string;
    state: State;
    school: string;
    /** Null when the card is unknown or replaced: the page says nothing about it. */
    card: CardDetails | null;
    /** The staff registration page, only for signed-in staff who may see registrations. */
    staffUrl: string | null;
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
    privacy: 'Halaman ini hanya menampilkan data seperlunya untuk memeriksa kartu.',
};

const LOOK: Record<State, { icon: IconName; tone: string }> = {
    valid: { icon: 'checkmark-badge-01', tone: 'text-emerald-700 dark:text-emerald-400' },
    cancelled: { icon: 'alert-02', tone: 'text-amber-700 dark:text-amber-400' },
    invalid: { icon: 'cancel-01', tone: 'text-destructive' },
};

/**
 * Card check page (`/kartu/{token}`, D-247): what the person who scans the QR code sees. Valid, cancelled, or one
 * neutral "not valid" answer for a replaced or unknown card. Only the number, name, class and wave; phone first,
 * three languages, Arabic right to left.
 */
export default function Periksa() {
    const { title, state, school, card, staffUrl } = usePage<SharedProps & PeriksaProps>().props;
    const t = useT();
    const text = (key: keyof typeof FALLBACK, replacements?: string[]) =>
        t.or(`KartuPeriksa.${key}`, FALLBACK[key], replacements);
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

                {staffUrl && (
                    <Button asChild size="lg" data-testid="kartu-periksa-staf">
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
