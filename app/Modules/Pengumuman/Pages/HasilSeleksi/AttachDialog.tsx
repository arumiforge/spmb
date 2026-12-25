import { useId, useState } from 'react';

import { Notice } from '@/components/admin/Notice';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useT } from '@/lib/i18n';

import { FieldError, ResultDialog } from './ResultDialog';
import type { AnnouncementChoice, ResultCounts } from './types';

const UI = 'HasilSeleksi.ui';

export interface AttachDialogProps {
    counts: ResultCounts;
    announcements: AnnouncementChoice[];
    error?: string | undefined;
    busy: boolean;
    onSubmit: (announcement: number) => void;
    onClose: () => void;
}

/** Puts approved results into an announcement of the year, and says when families see them at once (D-156). */
export function AttachDialog({ counts, announcements, error, busy, onSubmit, onClose }: AttachDialogProps) {
    const t = useT();
    const id = useId();
    const only = announcements.length === 1 ? announcements[0] : undefined;
    const [value, setValue] = useState(only ? String(only.id) : '');
    const chosen = announcements.find((announcement) => String(announcement.id) === value);
    const skipped = counts.total - counts.attachable;

    return (
        <ResultDialog
            title={t(`${UI}.attachTitle`)}
            description={t(`${UI}.attachText`)}
            submitLabel={t(`${UI}.${chosen?.visible ? 'attachNow' : 'attach'}`)}
            submitIcon="megaphone-01"
            disabled={!chosen || counts.attachable === 0}
            busy={busy}
            onSubmit={() => chosen && onSubmit(chosen.id)}
            onClose={onClose}
        >
            {counts.attachable === 0 ? (
                <Notice tone="warning">{t(`${UI}.attachNothing`)}</Notice>
            ) : (
                <p className="text-sm">
                    {t(`${UI}.attachPreview`, { count: counts.attachable })}
                    {skipped > 0 ? ` ${t(`${UI}.attachSkipped`, { count: skipped })}` : ''}
                </p>
            )}

            {announcements.length === 0 ? (
                <Notice>{t(`${UI}.noAnnouncements`)}</Notice>
            ) : (
                <div className="flex flex-col gap-2">
                    <Label htmlFor={id}>{t(`${UI}.announcement`)}</Label>
                    <Select value={value} onValueChange={setValue}>
                        <SelectTrigger
                            id={id}
                            className="w-full"
                            aria-invalid={error ? true : undefined}
                            aria-describedby={error ? `${id}-error` : undefined}
                        >
                            <SelectValue placeholder={t(`${UI}.chooseAnnouncement`)} />
                        </SelectTrigger>
                        <SelectContent>
                            {announcements.map((announcement) => (
                                <SelectItem key={announcement.id} value={String(announcement.id)}>
                                    {announcement.title}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <FieldError id={`${id}-error`}>{error}</FieldError>
                </div>
            )}

            {chosen && counts.attachable > 0 ? (
                <Notice tone={chosen.visible ? 'warning' : 'info'}>
                    {chosen.visible
                        ? t(`${UI}.attachVisible`, { count: counts.attachable })
                        : chosen.publishAt && chosen.status !== 'draft'
                          ? t(`${UI}.attachScheduled`, { time: chosen.publishAt })
                          : t(`${UI}.attachDraft`)}
                </Notice>
            ) : null}
        </ResultDialog>
    );
}
