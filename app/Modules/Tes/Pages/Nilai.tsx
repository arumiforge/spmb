import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { EmptyState } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { ScoreSessionCardView } from './nilai/ScoreSessionCard';
import type { NilaiProps, ScoreSessionCard } from './nilai/types';

/** Sessions of one tab, grouped by day in the order they came. */
function DayList({ sessions, empty }: { sessions: ScoreSessionCard[]; empty: string }) {
    const days = [...new Set(sessions.map((session) => session.date))];

    if (days.length === 0) {
        return <p className="py-6 text-center text-sm text-muted-foreground">{empty}</p>;
    }

    return (
        <div className="flex flex-col gap-6">
            {days.map((date) => {
                const list = sessions.filter((session) => session.date === date);

                return (
                    <section key={date} aria-labelledby={`hari-${date}`} className="flex flex-col gap-3">
                        <h3 id={`hari-${date}`} className="font-medium">
                            {list[0]?.day}
                        </h3>
                        <Cards sessions={list} heading="h4" />
                    </section>
                );
            })}
        </div>
    );
}

function Cards({ sessions, heading }: { sessions: ScoreSessionCard[]; heading: 'h3' | 'h4' }) {
    return (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            {sessions.map((session) => (
                <ScoreSessionCardView key={session.id} session={session} heading={heading} />
            ))}
        </div>
    );
}

/** "Isi Nilai" (`tes.nilai`, D-123): the sessions of the current year, each a way to its score sheet. */
export default function Nilai() {
    const { today, sessions, hasComponents, abilities, links } = usePage<SharedProps & NilaiProps>().props;
    const t = useT();
    const none = sessions.today.length + sessions.past.length + sessions.upcoming.length === 0;

    return (
        <div className="flex flex-col gap-8">
            {hasComponents ? null : (
                <Notice tone="warning">
                    {t('NilaiIsi.ui.noComponents')} {abilities.components ? null : t('NilaiIsi.ui.askComponents')}
                </Notice>
            )}
            {links.components ? (
                <Button asChild variant="outline" className="self-start">
                    <Link href={links.components}>
                        <Icon name="note-edit" />
                        {t('NilaiIsi.ui.setComponents')}
                    </Link>
                </Button>
            ) : null}

            {none ? (
                <EmptyState
                    icon="calendar-03"
                    title={t('NilaiIsi.ui.noSessionsTitle')}
                    description={t('NilaiIsi.ui.noSessionsText')}
                />
            ) : (
                <>
                    <section aria-labelledby="sesi-hari-ini" className="flex flex-col gap-4">
                        <div>
                            <h2 id="sesi-hari-ini" className="text-lg font-semibold">
                                {t('NilaiIsi.ui.todayTitle')}
                            </h2>
                            <p className="text-sm text-muted-foreground">{today}</p>
                        </div>
                        {sessions.today.length === 0 ? (
                            <p className="text-sm text-muted-foreground">{t('NilaiIsi.ui.todayEmpty')}</p>
                        ) : (
                            <Cards sessions={sessions.today} heading="h3" />
                        )}
                    </section>

                    <section aria-labelledby="sesi-lain" className="flex flex-col gap-4">
                        <h2 id="sesi-lain" className="text-lg font-semibold">
                            {t('NilaiIsi.ui.otherTitle')}
                        </h2>
                        <Tabs defaultValue="past" className="gap-4">
                            <TabsList>
                                <TabsTrigger value="past">{t('NilaiIsi.ui.past')}</TabsTrigger>
                                <TabsTrigger value="upcoming">{t('NilaiIsi.ui.upcoming')}</TabsTrigger>
                            </TabsList>
                            <TabsContent value="past" className="flex flex-col gap-6">
                                <DayList sessions={sessions.past} empty={t('NilaiIsi.ui.pastEmpty')} />
                                {links.morePast ? (
                                    <Button asChild variant="outline" className="self-center">
                                        <Link href={links.morePast} preserveScroll preserveState>
                                            {t('NilaiIsi.ui.morePast')}
                                        </Link>
                                    </Button>
                                ) : null}
                            </TabsContent>
                            <TabsContent value="upcoming">
                                <DayList sessions={sessions.upcoming} empty={t('NilaiIsi.ui.upcomingEmpty')} />
                            </TabsContent>
                        </Tabs>
                    </section>
                </>
            )}
        </div>
    );
}

Nilai.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
