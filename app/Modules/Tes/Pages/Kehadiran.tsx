import { Link, router, usePage } from '@inertiajs/react';
import { useState, type FormEvent, type ReactNode } from 'react';

import { EmptyState } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { SessionCardView } from './kehadiran/SessionCardView';
import type { FoundParticipant, KehadiranProps, SessionDay } from './kehadiran/types';

/** "Cari peserta": number, name or a card scanned with a USB scanner; one match opens the session. */
function FindParticipant({ action }: { action: string }) {
    const t = useT();
    const page = usePage<KehadiranProps>();
    const error = page.props.errors?.q;
    const found = Array.isArray(page.flash?.found) ? (page.flash.found as FoundParticipant[]) : [];
    const [query, setQuery] = useState('');
    const [busy, setBusy] = useState(false);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        setBusy(true);
        router.post(
            action,
            { q: query },
            { preserveScroll: true, preserveState: true, onFinish: () => setBusy(false) },
        );
    };

    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle>
                    <h2>{t('TesKehadiran.findTitle')}</h2>
                </CardTitle>
                <CardDescription>{t('TesKehadiran.findIntro')}</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                <form onSubmit={submit} className="flex flex-col gap-2" noValidate>
                    <Label htmlFor="cari-peserta">{t('TesKehadiran.findLabel')}</Label>
                    <div className="flex gap-2">
                        <Input
                            id="cari-peserta"
                            name="q"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            autoComplete="off"
                            enterKeyHint="search"
                            maxLength={300}
                            className="h-11 text-base"
                            aria-invalid={error ? true : undefined}
                            aria-describedby={error ? 'cari-peserta-error' : undefined}
                        />
                        <Button type="submit" size="lg" className="h-11" disabled={busy}>
                            <Icon name="search" />
                            {t('TesKehadiran.findButton')}
                        </Button>
                    </div>
                    {error && (
                        <p id="cari-peserta-error" className="text-sm text-destructive">
                            {error}
                        </p>
                    )}
                </form>
                {found.length > 0 && (
                    <div className="flex flex-col gap-2">
                        <h3 className="text-sm font-medium">{t('TesKehadiran.findMany')}</h3>
                        <ul className="divide-y rounded-md border">
                            {found.map((row) => (
                                <li key={row.id}>
                                    <Link
                                        href={row.url}
                                        className="flex min-h-12 flex-col justify-center gap-0.5 px-3 py-2 hover:bg-accent"
                                    >
                                        <span className="font-medium">{row.name}</span>
                                        <span className="text-sm text-muted-foreground">
                                            {row.number} · {row.session}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

function DayList({ days, empty }: { days: SessionDay[]; empty: string }) {
    if (days.length === 0) {
        return <p className="py-6 text-center text-sm text-muted-foreground">{empty}</p>;
    }

    return (
        <div className="flex flex-col gap-6">
            {days.map((day) => (
                <section key={day.date} aria-labelledby={`hari-${day.date}`} className="flex flex-col gap-3">
                    <h3 id={`hari-${day.date}`} className="font-medium">
                        {day.day}
                    </h3>
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {day.sessions.map((session) => (
                            <SessionCardView key={session.id} session={session} />
                        ))}
                    </div>
                </section>
            ))}
        </div>
    );
}

/**
 * Kehadiran Tes (/admin/tes/kehadiran): today's sessions first as large cards, then the other days on two
 * tabs (upcoming, past), and "Cari peserta" to jump straight to someone's session.
 */
export default function Kehadiran() {
    const { today, sessions, links } = usePage<KehadiranProps>().props;
    const t = useT();
    const nothing = sessions.today.length === 0 && sessions.upcoming.length === 0 && sessions.past.length === 0;

    return (
        <div className="flex flex-col gap-8">
            <FindParticipant action={links.find} />

            {nothing ? (
                <EmptyState
                    icon="calendar-03:rounded-bulk"
                    title={t('TesKehadiran.noSessions')}
                    description={t('TesKehadiran.noSessionsText')}
                />
            ) : (
                <>
                    <section aria-labelledby="sesi-hari-ini" className="flex flex-col gap-4">
                        <div>
                            <h2 id="sesi-hari-ini" className="text-lg font-semibold">
                                {t('TesKehadiran.today')}
                            </h2>
                            <p className="text-sm text-muted-foreground">{today.day}</p>
                        </div>
                        {sessions.today.length === 0 ? (
                            <EmptyState
                                compact
                                icon="calendar-block-01:rounded-bulk"
                                title={t('TesKehadiran.noToday')}
                                description={t('TesKehadiran.noTodayText')}
                            />
                        ) : (
                            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                {sessions.today.map((session) => (
                                    <SessionCardView key={session.id} session={session} />
                                ))}
                            </div>
                        )}
                    </section>

                    <section aria-labelledby="sesi-lain" className="flex flex-col gap-4">
                        <h2 id="sesi-lain" className="text-lg font-semibold">
                            {t('TesKehadiran.otherDays')}
                        </h2>
                        <Tabs
                            defaultValue={
                                sessions.upcoming.length > 0 || sessions.past.length === 0 ? 'upcoming' : 'past'
                            }
                        >
                            <TabsList>
                                <TabsTrigger value="upcoming">{t('TesKehadiran.upcoming')}</TabsTrigger>
                                <TabsTrigger value="past">{t('TesKehadiran.past')}</TabsTrigger>
                            </TabsList>
                            <TabsContent value="upcoming" className="pt-4">
                                <DayList days={sessions.upcoming} empty={t('TesKehadiran.noUpcoming')} />
                            </TabsContent>
                            <TabsContent value="past" className="pt-4">
                                <DayList days={sessions.past} empty={t('TesKehadiran.noPast')} />
                            </TabsContent>
                        </Tabs>
                    </section>
                </>
            )}
        </div>
    );
}

Kehadiran.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
