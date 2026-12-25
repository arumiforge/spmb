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
import type { SharedProps } from '@/types';

import { foundFrom } from './kehadiran/found';
import { FoundList } from './kehadiran/FoundList';
import { SessionCardView } from './kehadiran/SessionCardView';
import type { KehadiranProps, SessionCard } from './kehadiran/types';

/** "Cari peserta": number, name or a card scanned with a USB scanner; one match opens the session. */
function FindParticipant({ action }: { action: string }) {
    const t = useT();
    const page = usePage<SharedProps & KehadiranProps>();
    const error = page.props.errors?.q;
    const found = foundFrom(page.flash);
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
                    <h2>{t('TesKehadiran.ui.findTitle')}</h2>
                </CardTitle>
                <CardDescription>{t('TesKehadiran.ui.findIntro')}</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                <form onSubmit={submit} className="flex flex-col gap-2" noValidate>
                    <Label htmlFor="cari-peserta">{t('TesKehadiran.ui.findLabel')}</Label>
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
                            {t('TesKehadiran.ui.findButton')}
                        </Button>
                    </div>
                    {error && (
                        <p id="cari-peserta-error" className="text-sm text-destructive">
                            {error}
                        </p>
                    )}
                </form>
                {found && <FoundList found={found} />}
            </CardContent>
        </Card>
    );
}

/** Sessions of one tab, grouped by day in the order they came. */
function DayList({ sessions, empty }: { sessions: SessionCard[]; empty: string }) {
    const days: Array<[string, SessionCard[]]> = [];
    for (const session of sessions) {
        const last = days.at(-1);
        if (last?.[0] === session.date) last[1].push(session);
        else days.push([session.date, [session]]);
    }

    if (days.length === 0) {
        return <p className="py-6 text-center text-sm text-muted-foreground">{empty}</p>;
    }

    return (
        <div className="flex flex-col gap-6">
            {days.map(([date, list]) => (
                <section key={date} aria-labelledby={`hari-${date}`} className="flex flex-col gap-3">
                    <h3 id={`hari-${date}`} className="font-medium">
                        {list[0]?.day}
                    </h3>
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {list.map((session) => (
                            <SessionCardView key={session.id} session={session} heading="h4" />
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
    const { today, sessions, actions, links } = usePage<SharedProps & KehadiranProps>().props;
    const t = useT();
    const nothing = sessions.today.length === 0 && sessions.upcoming.length === 0 && sessions.past.length === 0;

    return (
        <div className="flex flex-col gap-8">
            <FindParticipant action={actions.find} />

            {nothing ? (
                <EmptyState
                    icon="calendar-03:rounded-bulk"
                    title={t('TesKehadiran.ui.noSessions')}
                    description={t('TesKehadiran.ui.noSessionsText')}
                />
            ) : (
                <>
                    <section aria-labelledby="sesi-hari-ini" className="flex flex-col gap-4">
                        <div>
                            <h2 id="sesi-hari-ini" className="text-lg font-semibold">
                                {t('TesKehadiran.ui.today')}
                            </h2>
                            <p className="text-sm text-muted-foreground">{today}</p>
                        </div>
                        {sessions.today.length === 0 ? (
                            <EmptyState
                                compact
                                icon="calendar-03:rounded-bulk"
                                title={t('TesKehadiran.ui.noToday')}
                                description={t('TesKehadiran.ui.noTodayText')}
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
                            {t('TesKehadiran.ui.otherDays')}
                        </h2>
                        <Tabs
                            defaultValue={
                                sessions.upcoming.length > 0 || sessions.past.length === 0 ? 'upcoming' : 'past'
                            }
                        >
                            <TabsList className="h-12!">
                                <TabsTrigger value="upcoming" className="h-11">
                                    {t('TesKehadiran.ui.upcoming')}
                                </TabsTrigger>
                                <TabsTrigger value="past" className="h-11">
                                    {t('TesKehadiran.ui.past')}
                                </TabsTrigger>
                            </TabsList>
                            <TabsContent value="upcoming" className="pt-4">
                                <DayList sessions={sessions.upcoming} empty={t('TesKehadiran.ui.noUpcoming')} />
                            </TabsContent>
                            <TabsContent value="past" className="pt-4">
                                <DayList sessions={sessions.past} empty={t('TesKehadiran.ui.noPast')} />
                                {links.morePast && (
                                    <Button asChild variant="outline" className="mt-6 h-11 w-full sm:w-auto">
                                        <Link href={links.morePast} preserveScroll preserveState>
                                            {t('TesKehadiran.ui.morePast')}
                                        </Link>
                                    </Button>
                                )}
                            </TabsContent>
                        </Tabs>
                    </section>
                </>
            )}
        </div>
    );
}

Kehadiran.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
