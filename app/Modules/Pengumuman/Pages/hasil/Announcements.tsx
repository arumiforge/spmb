import { StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { AnnouncementOption } from './types';

/** The result announcements of the year with how many results each holds (approvers only). */
export function Announcements({
    announcements,
    writeUrl,
    onShow,
}: {
    announcements: AnnouncementOption[];
    writeUrl: string | null;
    onShow: (announcement: AnnouncementOption) => void;
}) {
    const t = useT();

    return (
        <Card className="gap-4" data-testid="hasil-announcements">
            <CardHeader className="flex flex-col gap-2 px-4 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                <div className="flex flex-col gap-1.5">
                    <CardTitle>
                        <h2>{t('HasilSeleksi.announcementsTitle')}</h2>
                    </CardTitle>
                    <CardDescription>{t('HasilSeleksi.announcementsHelp')}</CardDescription>
                </div>
                {writeUrl && (
                    <Button asChild variant="outline" className="h-11 self-start sm:h-9">
                        <a href={writeUrl}>
                            <Icon name="file-edit" />
                            {t('HasilSeleksi.writeAnnouncement')}
                        </a>
                    </Button>
                )}
            </CardHeader>
            <CardContent className="px-4 sm:px-6">
                {announcements.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('HasilSeleksi.noAnnouncements')}</p>
                ) : (
                    <ul className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                        {announcements.map((item) => (
                            <li
                                key={item.id}
                                className="flex min-w-0 flex-col gap-2 rounded-md border p-3"
                                data-announcement={item.id}
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <span className="min-w-0 font-medium break-words">{item.title}</span>
                                    <StatusBadge group="announcement" status={item.status} className="shrink-0" />
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    {item.publishAt
                                        ? t('HasilSeleksi.publishAt', [item.publishAt])
                                        : t('HasilSeleksi.noPublishAt')}
                                </p>
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="text-sm font-medium" data-count="attached">
                                        {t('HasilSeleksi.attachedCount', [item.attached])}
                                    </span>
                                    {item.attached > 0 && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            className="h-11 sm:h-8"
                                            onClick={() => onShow(item)}
                                        >
                                            <Icon name="filter" />
                                            {t('HasilSeleksi.showResults')}
                                        </Button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
