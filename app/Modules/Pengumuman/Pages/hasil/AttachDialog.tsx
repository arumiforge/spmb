import { useId, useState, type FormEvent, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { FormDialog } from './FormDialog';
import { attachTiming } from './logic';
import type { AnnouncementOption } from './types';

export interface AttachDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    announcements: AnnouncementOption[];
    /** How many approved results would be attached, and how many are skipped. */
    attachable: number;
    skipped: number;
    /** Where to write a result announcement (package a1's editor). */
    writeUrl: string | null;
    initial?: number | null;
    error?: string | null;
    busy: boolean;
    onSubmit: (announcementId: number) => void;
}

/**
 * "Masukkan ke pengumuman": choose a result announcement of the year; the approved results of the picked rows
 * (or of the filter) are attached to it. Says how many go in, how many are skipped and when parents see them.
 */
export function AttachDialog({
    open,
    onOpenChange,
    announcements,
    attachable,
    skipped,
    writeUrl,
    initial = null,
    error,
    busy,
    onSubmit,
}: AttachDialogProps) {
    const t = useT();
    const id = useId();
    const [chosen, setChosen] = useState<string>(initial === null ? '' : String(initial));
    const [local, setLocal] = useState<string | null>(null);
    const shown = local ?? error ?? null;
    const announcement = announcements.find((item) => String(item.id) === chosen) ?? null;
    const timing = announcement ? attachTiming(announcement) : null;
    let notice: ReactNode = null;
    if (timing) {
        notice = (
            <Notice tone={announcement?.visible ? 'warning' : 'info'}>
                {timing.value ? t(timing.key, [timing.value]) : t(timing.key)}
            </Notice>
        );
    }

    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (!announcement) {
            setLocal(t('HasilSeleksi.announcementRequired'));
            return;
        }
        setLocal(null);
        onSubmit(announcement.id);
    };

    return (
        <FormDialog
            open={open}
            onOpenChange={onOpenChange}
            title={t('HasilSeleksi.attachTitle')}
            description={t('HasilSeleksi.attachText')}
        >
            <form className="flex flex-col gap-4" onSubmit={submit} noValidate data-testid="hasil-attach-form">
                <div className="flex flex-col gap-1 text-sm" aria-live="polite">
                    <p className="font-medium">{t('HasilSeleksi.attachPreview', [attachable])}</p>
                    {skipped > 0 && (
                        <p className="text-muted-foreground">{t('HasilSeleksi.attachPreviewSkipped', [skipped])}</p>
                    )}
                </div>
                {announcements.length === 0 ? (
                    <Notice tone="info">{t('HasilSeleksi.noAnnouncements')}</Notice>
                ) : (
                    <fieldset className="flex flex-col gap-2">
                        <legend className="mb-2 text-sm font-medium">{t('HasilSeleksi.chooseAnnouncement')}</legend>
                        <RadioGroup
                            value={chosen}
                            onValueChange={setChosen}
                            aria-invalid={shown ? true : undefined}
                            className="flex flex-col gap-2"
                        >
                            {announcements.map((item) => (
                                <Label
                                    key={item.id}
                                    htmlFor={`${id}-${item.id}`}
                                    className="flex min-h-11 cursor-pointer items-start gap-3 rounded-md border px-3 py-2 font-normal has-[[data-state=checked]]:border-primary"
                                >
                                    <RadioGroupItem id={`${id}-${item.id}`} value={String(item.id)} className="mt-1" />
                                    <span className="flex min-w-0 flex-1 flex-col gap-1">
                                        <span className="font-medium break-words">{item.title}</span>
                                        <span className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                            <StatusBadge group="announcement" status={item.status} />
                                            <span>
                                                {item.publishAt
                                                    ? t('HasilSeleksi.publishAt', [item.publishAt])
                                                    : t('HasilSeleksi.noPublishAt')}
                                            </span>
                                            <span>{t('HasilSeleksi.attachedCount', [item.attached])}</span>
                                        </span>
                                    </span>
                                </Label>
                            ))}
                        </RadioGroup>
                    </fieldset>
                )}
                {shown && (
                    <p role="alert" className="text-sm text-destructive">
                        {shown}
                    </p>
                )}
                {notice}
                <div className="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
                    {writeUrl && (
                        <Button asChild variant="ghost" className="sm:me-auto">
                            <a href={writeUrl}>
                                <Icon name="file-edit" />
                                {t('HasilSeleksi.writeAnnouncement')}
                            </a>
                        </Button>
                    )}
                    <Button type="button" variant="outline" onClick={() => onOpenChange(false)} disabled={busy}>
                        {t('HasilSeleksi.cancel')}
                    </Button>
                    <Button
                        type="submit"
                        disabled={busy || attachable === 0 || announcements.length === 0}
                        data-testid="hasil-attach-save"
                    >
                        <Icon name={busy ? 'loading' : 'megaphone-01'} className={busy ? 'animate-spin' : undefined} />
                        {t('HasilSeleksi.attach')}
                    </Button>
                </div>
            </form>
        </FormDialog>
    );
}
