import { useState } from 'react';
import { z } from 'zod';

import { SpmbForm, SubmitButton, TextareaField, useSpmbForm } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { FormDialog } from '@modules/Pendaftaran/Pages/Pengaturan/components/FormDialog';

import type { DuplicateMatch } from './types';

/**
 * Possible duplicate (D-032): the matching registrations of the same year, and for staff who may change data
 * the "Sudah diperiksa" action with a required note.
 */
export function DuplicateAlert({ matches, reviewUrl }: { matches: DuplicateMatch[]; reviewUrl: string | null }) {
    const t = useT();
    const [open, setOpen] = useState(false);

    return (
        <section
            role="alert"
            aria-labelledby="data-ganda-judul"
            className="flex flex-col gap-3 rounded-xl border border-amber-500/30 bg-amber-50 p-5 text-amber-950 dark:bg-amber-950/40 dark:text-amber-100"
        >
            <h2 id="data-ganda-judul" className="flex items-center gap-2 font-semibold">
                <Icon name="alert-02" className="size-5" />
                {t('Pendaftar.duplicates.title')}
            </h2>
            <p className="text-sm">
                {matches.length > 0 ? t('Pendaftar.duplicates.text') : t('Pendaftar.duplicates.noMatches')}
            </p>
            {matches.length > 0 && (
                <ul className="flex flex-col gap-2">
                    {matches.map((match) => (
                        <li
                            key={match.id}
                            className="flex flex-wrap items-center gap-2 rounded-lg bg-background/70 px-3 py-2 text-sm text-foreground"
                        >
                            <a href={match.url} className="font-medium underline-offset-4 hover:underline">
                                <span className="font-mono">{match.number}</span> · {match.name}
                            </a>
                            {match.reasons.map((reason) => (
                                <Badge key={reason} variant="outline">
                                    {reason}
                                </Badge>
                            ))}
                        </li>
                    ))}
                </ul>
            )}
            {reviewUrl && (
                <div>
                    <Button type="button" variant="outline" onClick={() => setOpen(true)}>
                        <Icon name="checkmark-circle-02" />
                        {t('Pendaftar.duplicates.review')}
                    </Button>
                </div>
            )}
            {reviewUrl && (
                <FormDialog
                    open={open}
                    onOpenChange={setOpen}
                    title={t('Pendaftar.duplicates.reviewTitle')}
                    description={t('Pendaftar.duplicates.reviewText')}
                >
                    {open && <ReviewForm action={reviewUrl} onDone={() => setOpen(false)} />}
                </FormDialog>
            )}
        </section>
    );
}

function ReviewForm({ action, onDone }: { action: string; onDone: () => void }) {
    const t = useT();
    const schema = z.object({
        note: z.string().trim().min(1, t('Pendaftar.duplicates.noteRequired')).max(255),
    });
    const form = useSpmbForm({ schema, defaultValues: { note: '' } });

    return (
        <SpmbForm form={form} action={action} onSuccess={onDone} className="grid gap-5">
            <TextareaField
                name="note"
                label={t('Pendaftar.duplicates.note')}
                placeholder={t('Pendaftar.duplicates.notePlaceholder')}
                required
                rows={3}
            />
            <div className="flex flex-wrap justify-end gap-2">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('Pendaftar.duplicates.cancel')}
                </Button>
                <SubmitButton>{t('Pendaftar.duplicates.save')}</SubmitButton>
            </div>
        </SpmbForm>
    );
}
