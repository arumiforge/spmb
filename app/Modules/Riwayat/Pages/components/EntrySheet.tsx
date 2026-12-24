import { Link } from '@inertiajs/react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { FieldChange, OpenedEntry, ShownValue } from '../types';

function Value({ value }: { value: ShownValue }) {
    const t = useT();

    if (value.hidden) {
        return <span className="text-muted-foreground italic">{t('Riwayat.detail.hidden')}</span>;
    }

    if (value.lines.length === 0) {
        return <span className="text-muted-foreground">{t('Riwayat.detail.empty')}</span>;
    }

    return value.lines.map((line, index) => (
        <span key={index} className="block break-words whitespace-pre-line">
            {line}
        </span>
    ));
}

function Change({ change }: { change: FieldChange }) {
    const t = useT();
    const both = change.before !== null && change.after !== null;

    return (
        <li className="flex flex-col gap-2 rounded-lg border p-3">
            <h3 className="text-sm font-medium">{change.label}</h3>
            <dl className="grid gap-2 text-sm sm:grid-cols-2">
                {change.before && (
                    <div className="min-w-0 rounded-md bg-muted/50 p-2">
                        <dt className="text-xs text-muted-foreground">
                            {t(both ? 'Riwayat.detail.before' : 'Riwayat.detail.value')}
                        </dt>
                        <dd>
                            <Value value={change.before} />
                        </dd>
                    </div>
                )}
                {change.after && (
                    <div className="min-w-0 rounded-md bg-primary/5 p-2">
                        <dt className="text-xs text-muted-foreground">
                            {t(both ? 'Riwayat.detail.after' : 'Riwayat.detail.value')}
                        </dt>
                        <dd>
                            <Value value={change.after} />
                        </dd>
                    </div>
                )}
            </dl>
        </li>
    );
}

/** One record of Riwayat perubahan: who, when, and every field before and after in plain words. */
export function EntrySheet({ entry, onClose }: { entry: OpenedEntry | null; onClose: () => void }) {
    const t = useT();

    return (
        <Sheet open={entry !== null} onOpenChange={(open) => !open && onClose()}>
            <SheetContent className="w-full gap-0 overflow-y-auto sm:max-w-xl" closeLabel={t('Riwayat.detail.close')}>
                {entry && (
                    <>
                        <SheetHeader>
                            <SheetTitle className="pe-8 break-words">{entry.subject ?? entry.kind}</SheetTitle>
                            <SheetDescription>
                                {t('Riwayat.detail.by', { name: entry.actor, at: entry.at })}
                            </SheetDescription>
                            <div className="flex flex-wrap gap-2 pt-1">
                                <Badge variant="secondary">{entry.eventLabel}</Badge>
                                <Badge variant="outline">{entry.kind}</Badge>
                            </div>
                        </SheetHeader>
                        <div className="flex flex-col gap-4 px-4 pb-6">
                            {entry.changes.length > 0 ? (
                                <ul className="flex flex-col gap-3">
                                    {entry.changes.map((change, index) => (
                                        <Change key={index} change={change} />
                                    ))}
                                </ul>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    {t(entry.leftOut ? 'Riwayat.detail.leftOut' : 'Riwayat.detail.nothing')}
                                </p>
                            )}
                            {entry.registrationUrl && (
                                <Button asChild variant="outline" className="self-start">
                                    <Link href={entry.registrationUrl}>
                                        {t('Riwayat.detail.registration')}
                                        <Icon name="arrow-right-01-round" className="rtl:rotate-180" />
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </>
                )}
            </SheetContent>
        </Sheet>
    );
}
