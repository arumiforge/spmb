import { useState } from 'react';

import { Notice } from '@/components/admin/Notice';
import { StatusBadge } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { TextDialog } from '@modules/Tes/Pages/persetujuan/TextDialog';

import { originalUrl, requiredProgress } from './logic';
import type { PostFn } from './SummaryTab';
import { useWhoText } from './useWhoText';
import type { OriginalRow, WorkspaceProps } from './types';

interface OriginalsTabProps {
    rows: OriginalRow[];
    /** Base of the actions; null when the re-registration was withdrawn or cancelled (read only). */
    base: string | null;
    limits: WorkspaceProps['limits'];
    errors: Record<string, string>;
    busy: boolean;
    post: PostFn;
}

type Editing = { kind: 'clear' | 'note'; row: OriginalRow } | null;

/**
 * Berkas Asli: one row per active document type of Daftar Berkas (required ones marked). Shows what the Berkas
 * module knows as information, and the original handed in at re-registration: "Terima", "Kembalikan" (after it
 * was received), "Batalkan catatan" (with a reason) and a short note, each with who and when in words.
 */
export function OriginalsTab({ rows, base, limits, errors, busy, post }: OriginalsTabProps) {
    const t = useT();
    const who = useWhoText();
    const [editing, setEditing] = useState<Editing>(null);
    const progress = requiredProgress(rows);

    return (
        <Card>
            <CardHeader>
                <CardTitle>
                    <h2>{t('DaftarUlang.originals.title')}</h2>
                </CardTitle>
                <CardDescription>
                    {progress.required > 0
                        ? t('DaftarUlang.originals.progress', [progress.received, progress.required])
                        : t('DaftarUlang.originals.noneRequired')}
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                {!base && <Notice tone="info">{t('DaftarUlang.originals.readOnly')}</Notice>}
                {rows.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('DaftarUlang.originals.empty')}</p>
                ) : (
                    <ul
                        className="flex flex-col divide-y rounded-lg border"
                        aria-label={t('DaftarUlang.originals.title')}
                    >
                        {rows.map((row) => (
                            <li
                                key={row.typeId}
                                aria-label={row.name}
                                className="flex flex-col gap-3 p-4 lg:flex-row lg:items-start lg:justify-between"
                            >
                                <div className="flex min-w-0 flex-col gap-2">
                                    <p className="flex flex-wrap items-center gap-2 font-medium">
                                        <span className="break-words">{row.name}</span>
                                        {row.required ? (
                                            <Badge variant="outline">{t('DaftarUlang.originals.required')}</Badge>
                                        ) : (
                                            <span className="text-sm font-normal text-muted-foreground">
                                                {t('DaftarUlang.originals.optional')}
                                            </span>
                                        )}
                                    </p>
                                    <p className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                        <span>{t('DaftarUlang.originals.berkas')}</span>
                                        <StatusBadge group="document" status={row.berkas.status} />
                                        {row.berkas.received && (
                                            <span>
                                                {t('DaftarUlang.originals.paperAt', [who(row.berkas.received)])}
                                            </span>
                                        )}
                                    </p>
                                    <p className="flex items-start gap-2 text-sm">
                                        <Icon
                                            name={row.received ? 'checkmark-circle-02' : 'circle'}
                                            className={
                                                row.received
                                                    ? 'mt-0.5 shrink-0 text-emerald-700 dark:text-emerald-300'
                                                    : 'mt-0.5 shrink-0 text-muted-foreground'
                                            }
                                        />
                                        <span>
                                            {row.received
                                                ? t('DaftarUlang.originals.receivedBy', [who(row.received)])
                                                : t('DaftarUlang.originals.notYet')}
                                            {row.returned && (
                                                <>
                                                    <br />
                                                    {t('DaftarUlang.originals.returnedBy', [who(row.returned)])}
                                                </>
                                            )}
                                        </span>
                                    </p>
                                    {row.note !== '' && (
                                        <p className="text-sm break-words">
                                            <span className="text-muted-foreground">
                                                {t('DaftarUlang.originals.note')}:
                                            </span>{' '}
                                            {row.note}
                                        </p>
                                    )}
                                </div>
                                {base && (
                                    <div className="flex flex-wrap gap-2 lg:justify-end">
                                        {!row.received && (
                                            <Button
                                                type="button"
                                                onClick={() => post(originalUrl(base, row.typeId, 'terima'), {})}
                                                disabled={busy}
                                                aria-label={t('DaftarUlang.originals.receiveFor', [row.name])}
                                            >
                                                <Icon name="package-receive" />
                                                {t('DaftarUlang.originals.receive')}
                                            </Button>
                                        )}
                                        {row.received && !row.returned && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={() => post(originalUrl(base, row.typeId, 'kembalikan'), {})}
                                                disabled={busy}
                                                aria-label={t('DaftarUlang.originals.returnFor', [row.name])}
                                            >
                                                <Icon name="link-backward" />
                                                {t('DaftarUlang.originals.return')}
                                            </Button>
                                        )}
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => setEditing({ kind: 'note', row })}
                                            disabled={busy}
                                            aria-label={t('DaftarUlang.originals.noteFor', [row.name])}
                                        >
                                            <Icon name="note-edit" />
                                            {t('DaftarUlang.originals.noteButton')}
                                        </Button>
                                        {row.recorded && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                className="text-destructive"
                                                onClick={() => setEditing({ kind: 'clear', row })}
                                                disabled={busy}
                                                aria-label={t('DaftarUlang.originals.clearFor', [row.name])}
                                            >
                                                <Icon name="delete-02" />
                                                {t('DaftarUlang.originals.clear')}
                                            </Button>
                                        )}
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>

            {base && editing?.kind === 'clear' && (
                <TextDialog
                    open
                    onOpenChange={(value) => {
                        if (!value) setEditing(null);
                    }}
                    title={t('DaftarUlang.originals.clearTitle', [editing.row.name])}
                    description={t('DaftarUlang.originals.clearText')}
                    label={t('DaftarUlang.reasonLabel')}
                    help={t('DaftarUlang.reasonHelp', [limits.reasonMin])}
                    minLength={limits.reasonMin}
                    maxLength={limits.reasonMax}
                    tooShort={t('DaftarUlang.reasonRequired', [limits.reasonMin])}
                    tooLong={t('DaftarUlang.reasonTooLong', [limits.reasonMax])}
                    submitLabel={t('DaftarUlang.originals.clear')}
                    submitIcon="delete-02"
                    cancelLabel={t('DaftarUlang.cancelButton')}
                    tone="destructive"
                    error={errors.reason ?? null}
                    busy={busy}
                    onSubmit={(reason) =>
                        post(originalUrl(base, editing.row.typeId, 'batalkan'), { reason }, () => setEditing(null))
                    }
                />
            )}
            {base && editing?.kind === 'note' && (
                <TextDialog
                    open
                    onOpenChange={(value) => {
                        if (!value) setEditing(null);
                    }}
                    title={t('DaftarUlang.originals.noteTitle', [editing.row.name])}
                    label={t('DaftarUlang.originals.note')}
                    help={t('DaftarUlang.originals.noteHelp')}
                    initial={editing.row.note}
                    maxLength={limits.noteMax}
                    tooLong={t('DaftarUlang.originals.noteTooLong', [limits.noteMax])}
                    submitLabel={t('DaftarUlang.originals.noteSave')}
                    submitIcon="floppy-disk"
                    cancelLabel={t('DaftarUlang.cancelButton')}
                    error={errors.note ?? null}
                    busy={busy}
                    onSubmit={(note) =>
                        post(originalUrl(base, editing.row.typeId, 'catatan'), { note }, () => setEditing(null))
                    }
                />
            )}
        </Card>
    );
}
