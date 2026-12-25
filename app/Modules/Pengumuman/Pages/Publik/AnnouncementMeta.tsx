import { Badge } from '@/components/ui/badge';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

/** The day an announcement became public and its kind; the same line in the list and above the text. */
export function AnnouncementMeta({ date, isoDate, isResult }: { date: string; isoDate: string; isResult: boolean }) {
    const t = useT();

    return (
        <div className="flex flex-wrap items-center gap-x-3 gap-y-2 text-sm text-muted-foreground">
            <span className="inline-flex items-center gap-1.5">
                <Icon name="calendar-03" className="size-4 shrink-0" />
                <time dateTime={isoDate}>{t.or('PengumumanPublik.publishedOn', 'Terbit {date}', { date })}</time>
            </span>
            <Badge variant={isResult ? 'default' : 'secondary'}>
                {isResult
                    ? t.or('PengumumanPublik.kindResult', 'Hasil seleksi')
                    : t.or('PengumumanPublik.kindGeneral', 'Kabar sekolah')}
            </Badge>
        </div>
    );
}
