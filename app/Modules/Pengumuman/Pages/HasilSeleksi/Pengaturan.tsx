import { Link, router, usePage } from '@inertiajs/react';
import { useId, useState, type FormEvent, type ReactNode } from 'react';

import { EmptyState, PageLayout, SortableList, StatusBadge, useConfirm } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { OutcomeDialog, type OutcomeForm } from './OutcomeDialog';
import { FieldError } from './ResultDialog';
import type { OutcomeRow, PengaturanHasilProps } from './types';

const UI = 'HasilSeleksi.settings.ui';

/**
 * Pengaturan: Hasil Seleksi (`pengumuman.setujui`): the outcomes staff can choose, the note under every announced
 * result, and whether parents see scores (changed in Alur Pendaftaran, only shown here).
 */
export default function Pengaturan() {
    const { outcomes, locales, note, scores, limits, actions } = usePage<SharedProps & PengaturanHasilProps>().props;
    const t = useT();
    /** Undefined: closed; null: a new outcome. */
    const [editing, setEditing] = useState<OutcomeRow | null | undefined>(undefined);
    const [busy, setBusy] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const edit = (outcome: OutcomeRow | null | undefined) => {
        setErrors({});
        setEditing(outcome);
    };

    const save = (form: OutcomeForm) => {
        const options = {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setBusy(true),
            onSuccess: () => setEditing(undefined),
            onError: setErrors,
            onFinish: () => setBusy(false),
        };
        setErrors({});
        if (editing) router.put(editing.actions.update, { ...form }, options);
        else router.post(actions.store, { ...form }, options);
    };

    const reorder = (ids: (string | number)[]) =>
        router.post(
            actions.reorder,
            { ids },
            { preserveScroll: true, onStart: () => setBusy(true), onFinish: () => setBusy(false) },
        );

    const add = (
        <Button type="button" className="h-11 sm:h-9" onClick={() => edit(null)}>
            <Icon name="add-01" />
            {t(`${UI}.add`)}
        </Button>
    );

    return (
        <PageLayout>
            <div className="flex flex-col gap-6">
                <section aria-labelledby="pilihan-hasil" className="flex flex-col gap-4">
                    <div className="flex flex-wrap items-end justify-between gap-3">
                        <div className="flex max-w-prose flex-col gap-1">
                            <h2 id="pilihan-hasil" className="text-lg font-semibold">
                                {t(`${UI}.outcomes`)}
                            </h2>
                            <p className="text-sm text-muted-foreground">{t(`${UI}.outcomesHelp`)}</p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline" className="h-11 sm:h-9">
                                <Link href={actions.results}>{t(`${UI}.results`)}</Link>
                            </Button>
                            {outcomes.length > 0 ? add : null}
                        </div>
                    </div>

                    {outcomes.length === 0 ? (
                        <EmptyState
                            icon="checkmark-badge-01"
                            title={t(`${UI}.emptyTitle`)}
                            description={t(`${UI}.emptyText`)}
                            action={add}
                        />
                    ) : (
                        <SortableList
                            items={outcomes}
                            getId={(outcome) => outcome.id}
                            getLabel={(outcome) => outcome.label.id ?? outcome.code}
                            onReorder={reorder}
                            label={t(`${UI}.order`)}
                            disabled={busy}
                            className="flex flex-col gap-3"
                            itemClassName="rounded-lg border"
                        >
                            {(outcome, controls) => (
                                <OutcomeItem
                                    outcome={outcome}
                                    handle={controls.handle}
                                    moveButtons={controls.moveButtons}
                                    onEdit={() => edit(outcome)}
                                />
                            )}
                        </SortableList>
                    )}
                </section>

                <NoteCard key={JSON.stringify(note)} note={note} locales={locales} url={actions.note} />

                {scores ? (
                    <Card className="gap-4">
                        <CardHeader>
                            <CardTitle>
                                <h2>{t(`${UI}.scores`)}</h2>
                            </CardTitle>
                            <CardDescription>
                                {t(`${UI}.${scores.shown ? 'scoresShown' : 'scoresHidden'}`)}
                                {scores.url ? null : ` ${t(`${UI}.scoresAsk`)}`}
                            </CardDescription>
                        </CardHeader>
                        {scores.url ? (
                            <CardContent>
                                <Button asChild variant="outline" className="h-11 sm:h-9">
                                    <Link href={scores.url}>{t(`${UI}.scoresLink`)}</Link>
                                </Button>
                            </CardContent>
                        ) : null}
                    </Card>
                ) : null}
            </div>

            {editing === undefined ? null : (
                <OutcomeDialog
                    outcome={editing}
                    locales={locales}
                    limits={limits}
                    errors={errors}
                    busy={busy}
                    onSubmit={save}
                    onClose={() => edit(undefined)}
                />
            )}
        </PageLayout>
    );
}

function OutcomeItem({
    outcome,
    handle,
    moveButtons,
    onEdit,
}: {
    outcome: OutcomeRow;
    handle: ReactNode;
    moveButtons: ReactNode;
    onEdit: () => void;
}) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const name = outcome.label.id ?? outcome.code;
    const id = `hasil-${outcome.id}`;
    const translations = Object.entries(outcome.label).filter(([locale, text]) => locale !== 'id' && text !== '');

    const remove = async () => {
        const sure = await confirm({
            title: t(`${UI}.deleteTitle`, { name }),
            description: t(`${UI}.deleteText`),
            confirmLabel: t(`${UI}.delete`),
            tone: 'destructive',
        });
        if (sure) router.delete(outcome.actions.delete, { preserveScroll: true });
    };

    return (
        <article className="flex flex-col gap-4 p-4" aria-labelledby={id}>
            <div className="flex items-start gap-2">
                {handle}
                <div className="flex min-w-0 flex-1 flex-col gap-2">
                    <h3 id={id} className="text-base leading-8 font-semibold wrap-anywhere">
                        {name}
                    </h3>
                    {translations.map(([locale, text]) => (
                        <p
                            key={locale}
                            lang={locale}
                            dir="auto"
                            className="w-fit text-sm wrap-anywhere text-muted-foreground"
                        >
                            {text}
                        </p>
                    ))}
                    <div className="flex flex-wrap gap-1.5">
                        <StatusBadge
                            group="pengaturan"
                            status={outcome.active ? 'active' : 'inactive'}
                            tone={outcome.active ? 'success' : 'neutral'}
                            label={t(`${UI}.${outcome.active ? 'active' : 'inactive'}`)}
                        />
                        <Badge variant="outline">{t(`${UI}.${outcome.placed ? 'placedTag' : 'notPlacedTag'}`)}</Badge>
                        <Badge variant="outline">
                            {outcome.used > 0 ? t(`${UI}.used`, { count: outcome.used }) : t(`${UI}.unused`)}
                        </Badge>
                    </div>
                </div>
                <div className="hidden md:block">{moveButtons}</div>
            </div>

            <div className="flex flex-wrap items-center gap-3">
                <div className="flex min-h-11 items-center gap-2 sm:min-h-9">
                    <Switch
                        id={`${id}-aktif`}
                        checked={outcome.active}
                        onCheckedChange={(active) =>
                            router.post(outcome.actions.toggle, { active }, { preserveScroll: true })
                        }
                        aria-label={t(`${UI}.activeFor`, { name })}
                    />
                    <span className="text-sm" aria-hidden="true">
                        {t(`${UI}.active`)}
                    </span>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    className="h-11 sm:h-9"
                    aria-label={t(`${UI}.editFor`, { name })}
                    onClick={onEdit}
                >
                    <Icon name="edit-02" />
                    {t(`${UI}.edit`)}
                </Button>
                {outcome.used > 0 ? null : (
                    <Button
                        type="button"
                        variant="ghost"
                        className="h-11 text-destructive sm:h-9"
                        aria-label={t(`${UI}.deleteFor`, { name })}
                        onClick={remove}
                    >
                        <Icon name="delete-02" />
                        {t(`${UI}.delete`)}
                    </Button>
                )}
                <div className="ms-auto md:hidden">{moveButtons}</div>
            </div>
            {outcome.used > 0 ? <p className="text-xs text-muted-foreground">{t(`${UI}.deleteUsed`)}</p> : null}
            {dialog}
        </article>
    );
}

function NoteCard({ note, locales, url }: { note: Record<string, string>; locales: string[]; url: string }) {
    const t = useT();
    const id = useId();
    const [texts, setTexts] = useState(note);
    const [busy, setBusy] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const submit = (event: FormEvent) => {
        event.preventDefault();
        setErrors({});
        router.post(
            url,
            { note: texts },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setBusy(true),
                onError: setErrors,
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle>
                    <h2>{t(`${UI}.note`)}</h2>
                </CardTitle>
                <CardDescription>{t(`${UI}.noteHelp`)}</CardDescription>
            </CardHeader>
            <CardContent>
                <form className="flex flex-col gap-4" onSubmit={submit} noValidate>
                    {locales.map((locale) => {
                        const error = errors[`note.${locale}`] ?? (locale === 'id' ? errors.note : undefined);

                        return (
                            <div key={locale} className="flex flex-col gap-2">
                                <Label htmlFor={`${id}-${locale}`}>
                                    {t(`${UI}.noteIn`, { language: t(`${UI}.languages.${locale}`) })}
                                </Label>
                                <Textarea
                                    id={`${id}-${locale}`}
                                    rows={3}
                                    lang={locale}
                                    dir={locale === 'ar' ? 'rtl' : undefined}
                                    value={texts[locale] ?? ''}
                                    onChange={(event) => setTexts({ ...texts, [locale]: event.target.value })}
                                    aria-invalid={error ? true : undefined}
                                    aria-describedby={error ? `${id}-${locale}-error` : undefined}
                                />
                                <FieldError id={`${id}-${locale}-error`}>{error}</FieldError>
                            </div>
                        );
                    })}
                    <Button type="submit" className="h-11 self-start sm:h-9" disabled={busy}>
                        <Icon name={busy ? 'loading' : 'floppy-disk'} className={busy ? 'animate-spin' : undefined} />
                        {t(`${UI}.noteSave`)}
                    </Button>
                </form>
            </CardContent>
        </Card>
    );
}

Pengaturan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
