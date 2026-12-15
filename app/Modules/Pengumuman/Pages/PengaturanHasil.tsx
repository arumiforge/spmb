import { router, usePage } from '@inertiajs/react';
import { useId, useState, type FormEvent, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { checkOutcomes, codeFromLabel, type OutcomeRow } from './hasil/outcomes';

export type PengaturanHasilProps = PageProps<{
    outcomes: Array<{ code: string; label: string; placed: boolean; used: number }>;
    resultNote: string;
    limits: { code: number; label: number; note: number; rows: number };
    links: { action: string; results: string };
}>;

let sequence = 0;
const nextKey = () => `baru-${++sequence}`;

/**
 * Pengaturan → Hasil Seleksi (/admin/pengaturan/hasil-seleksi, pengumuman.setujui): the outcome list (rename,
 * add; a code in use cannot be removed and shows how many results use it), which outcomes need a class, and
 * the note under every result on the status page. Checked in the browser, saved and checked again on the
 * server.
 */
export default function PengaturanHasil() {
    const { outcomes, resultNote, limits, links, errors } = usePage<PengaturanHasilProps>().props;
    const t = useT();
    const id = useId();
    const [rows, setRows] = useState<OutcomeRow[]>(() =>
        outcomes.map((row) => ({ ...row, key: `ada-${row.code}`, isNew: false })),
    );
    const [note, setNote] = useState(resultNote);
    const [local, setLocal] = useState<Record<string, string> | null>(null);
    const [busy, setBusy] = useState(false);
    const shown: Record<string, string> = local ?? errors ?? {};

    const change = (key: string, patch: Partial<OutcomeRow>) =>
        setRows((current) =>
            current.map((row) => {
                if (row.key !== key) return row;
                const next = { ...row, ...patch };
                // A new row's code follows its label until the code is typed by hand.
                if (row.isNew && patch.label !== undefined && row.code === codeFromLabel(row.label, limits.code)) {
                    next.code = codeFromLabel(patch.label, limits.code);
                }
                return next;
            }),
        );

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const problems = checkOutcomes(rows, note, limits, t);
        setLocal(problems);
        if (Object.keys(problems).length > 0) {
            return;
        }
        setLocal(null);
        setBusy(true);
        router.post(
            links.action,
            {
                outcomes: rows.map((row) => ({
                    code: row.code.trim(),
                    label: row.label.trim(),
                    placed: row.placed ? '1' : '0',
                })),
                resultNote: note.trim(),
            } as never,
            { preserveScroll: true, preserveState: 'errors', onFinish: () => setBusy(false) },
        );
    };

    return (
        <form onSubmit={submit} noValidate className="flex flex-col gap-6" data-testid="hasil-settings-form">
            <SettingsSections
                rail={[
                    { id: 'pilihan-hasil', label: t('HasilSeleksi.settings.sectionOutcomes') },
                    { id: 'catatan-hasil', label: t('HasilSeleksi.settings.sectionNote') },
                ]}
            >
                <SettingsSection
                    id="pilihan-hasil"
                    title={t('HasilSeleksi.settings.sectionOutcomes')}
                    description={t('HasilSeleksi.settings.sectionOutcomesHelp')}
                >
                    {shown.outcomes && <Notice tone="error">{shown.outcomes}</Notice>}
                    <ul className="flex flex-col gap-3">
                        {rows.map((row, n) => (
                            <li
                                key={row.key}
                                className="flex flex-col gap-3 rounded-md border p-3 sm:p-4"
                                data-outcome={row.code || row.key}
                            >
                                <div className="grid gap-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                                    <div className="flex min-w-0 flex-col gap-2">
                                        <Label htmlFor={`${id}-${row.key}-label`}>
                                            {t('HasilSeleksi.settings.label')}
                                        </Label>
                                        <Input
                                            id={`${id}-${row.key}-label`}
                                            value={row.label}
                                            maxLength={limits.label + 10}
                                            aria-invalid={shown[`outcomes.${n}.label`] ? true : undefined}
                                            onChange={(event) => change(row.key, { label: event.target.value })}
                                            className="h-11 sm:h-9"
                                        />
                                        {shown[`outcomes.${n}.label`] && (
                                            <p role="alert" className="text-sm text-destructive">
                                                {shown[`outcomes.${n}.label`]}
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex min-w-0 flex-col gap-2">
                                        <Label htmlFor={`${id}-${row.key}-code`}>
                                            {t('HasilSeleksi.settings.code')}
                                        </Label>
                                        <Input
                                            id={`${id}-${row.key}-code`}
                                            value={row.code}
                                            readOnly={!row.isNew}
                                            maxLength={limits.code}
                                            aria-invalid={shown[`outcomes.${n}.code`] ? true : undefined}
                                            aria-describedby={row.isNew ? `${id}-${row.key}-code-help` : undefined}
                                            onChange={(event) =>
                                                change(row.key, { code: event.target.value.toLowerCase() })
                                            }
                                            className="h-11 font-mono read-only:bg-muted/50 sm:h-9"
                                        />
                                        {row.isNew && (
                                            <p
                                                id={`${id}-${row.key}-code-help`}
                                                className="text-xs text-muted-foreground"
                                            >
                                                {t('HasilSeleksi.settings.codeHelp')}
                                            </p>
                                        )}
                                        {shown[`outcomes.${n}.code`] && (
                                            <p role="alert" className="text-sm text-destructive">
                                                {shown[`outcomes.${n}.code`]}
                                            </p>
                                        )}
                                    </div>
                                </div>
                                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <Label
                                        htmlFor={`${id}-${row.key}-placed`}
                                        className="flex min-h-11 cursor-pointer items-center gap-3 font-normal sm:min-h-0"
                                    >
                                        <Checkbox
                                            id={`${id}-${row.key}-placed`}
                                            checked={row.placed}
                                            onCheckedChange={(checked) => change(row.key, { placed: checked === true })}
                                        />
                                        {t('HasilSeleksi.settings.placed')}
                                    </Label>
                                    <div className="flex flex-wrap items-center gap-3">
                                        <span className="text-sm text-muted-foreground" data-count="used">
                                            {row.used > 0
                                                ? t('HasilSeleksi.settings.usedCount', [row.used])
                                                : t('HasilSeleksi.settings.unused')}
                                        </span>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            className="h-11 text-destructive sm:h-8"
                                            disabled={row.used > 0}
                                            title={row.used > 0 ? t('HasilSeleksi.settings.cannotRemove') : undefined}
                                            aria-label={t('HasilSeleksi.settings.removeFor', [row.label || row.code])}
                                            onClick={() =>
                                                setRows((current) => current.filter((item) => item.key !== row.key))
                                            }
                                        >
                                            <Icon name="delete-02" />
                                            {t('HasilSeleksi.settings.remove')}
                                        </Button>
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ul>
                    <p className="text-sm text-muted-foreground">{t('HasilSeleksi.settings.placedHelp')}</p>
                    <Button
                        type="button"
                        variant="outline"
                        className="h-11 self-start sm:h-9"
                        disabled={rows.length >= limits.rows}
                        onClick={() =>
                            setRows((current) => [
                                ...current,
                                { key: nextKey(), code: '', label: '', placed: false, used: 0, isNew: true },
                            ])
                        }
                        data-testid="hasil-settings-add"
                    >
                        <Icon name="add-01" />
                        {t('HasilSeleksi.settings.add')}
                    </Button>
                </SettingsSection>
                <SettingsSection
                    id="catatan-hasil"
                    title={t('HasilSeleksi.settings.sectionNote')}
                    description={t('HasilSeleksi.settings.sectionNoteHelp')}
                >
                    <div className="flex flex-col gap-2">
                        <Label htmlFor={`${id}-note`}>{t('HasilSeleksi.settings.resultNote')}</Label>
                        <Textarea
                            id={`${id}-note`}
                            value={note}
                            rows={3}
                            maxLength={limits.note + 50}
                            aria-invalid={shown.resultNote ? true : undefined}
                            onChange={(event) => setNote(event.target.value)}
                        />
                        <p className="text-sm text-muted-foreground">
                            {t('HasilSeleksi.settings.resultNoteHelp', [limits.note])}
                        </p>
                        {shown.resultNote && (
                            <p role="alert" className="text-sm text-destructive">
                                {shown.resultNote}
                            </p>
                        )}
                    </div>
                </SettingsSection>
            </SettingsSections>
            <div className="flex flex-col gap-2 sm:flex-row">
                <Button type="submit" className="h-11 sm:h-9" disabled={busy} data-testid="hasil-settings-save">
                    <Icon name={busy ? 'loading' : 'floppy-disk'} className={busy ? 'animate-spin' : undefined} />
                    {t('HasilSeleksi.settings.save')}
                </Button>
                <Button asChild variant="ghost" className="h-11 sm:h-9">
                    <a href={links.results}>
                        <Icon name="arrow-left-01-round" />
                        {t('HasilSeleksi.settings.toResults')}
                    </a>
                </Button>
            </div>
        </form>
    );
}

PengaturanHasil.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
