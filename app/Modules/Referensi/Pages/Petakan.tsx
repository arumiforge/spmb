import { router, usePage } from '@inertiajs/react';
import { useEffect, useId, useState, type ReactNode } from 'react';

import { InputField, SelectField, SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { fetchJson, withQuery } from './sekolah/fetch-json';
import { newSchoolSchema, type NewSchoolInput } from './sekolah/new-school-schema';
import { RegionSearch } from './sekolah/RegionSearch';
import { OWNERSHIP_UNKNOWN, ownershipOptions } from './sekolah/school-schema';
import type { SchoolHit } from './sekolah/types';

export interface PetakanProps extends SharedProps {
    typed: { name: string; count: number };
    q: string;
    candidates: SchoolHit[];
    levels: string[];
    newSchool: { name: string; level: string; province: string };
    links: { assign: string; add: string; search: string; back: string; regionSearch: string | null };
}

const DELAY = 300;
const MIN = 2;

/** Searches the school list (GET /sekolah-asal/cari, active schools) and lets staff pick one. */
function SchoolChoice({
    initialQuery,
    initialResults,
    url,
    chosen,
    onChoose,
}: {
    initialQuery: string;
    initialResults: SchoolHit[];
    url: string;
    chosen: SchoolHit | null;
    onChoose: (school: SchoolHit) => void;
}) {
    const t = useT();
    const id = useId();
    const [query, setQuery] = useState(initialQuery);
    const [results, setResults] = useState(initialResults);
    const [status, setStatus] = useState<'idle' | 'searching' | 'failed' | 'tooMany'>('idle');
    // The first results come with the page; search only once staff change the text.
    const [touched, setTouched] = useState(false);
    const term = query.trim();

    useEffect(() => {
        if (!touched || term.length < MIN) {
            return;
        }
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            setStatus('searching');
            fetchJson<SchoolHit[]>(withQuery(url, 'q', term), controller.signal)
                .then((result) => {
                    if (result.ok && Array.isArray(result.data)) {
                        setResults(result.data);
                        setStatus('idle');
                    } else {
                        setStatus(!result.ok && result.status === 429 ? 'tooMany' : 'failed');
                    }
                })
                .catch((problem: unknown) => {
                    if ((problem as { name?: string })?.name !== 'AbortError') {
                        setStatus('failed');
                    }
                });
        }, DELAY);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [term, url, touched]);

    const statusText =
        status === 'searching'
            ? t('Referensi.searching')
            : status === 'tooMany'
              ? t('Referensi.tooMany')
              : status === 'failed'
                ? t('Referensi.searchFailed')
                : results.length === 0
                  ? t('Referensi.mapNoCandidate')
                  : t('Referensi.mapCandidates', [results.length]);

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-col gap-2">
                <Label htmlFor={`${id}-q`}>{t('Referensi.mapSearch')}</Label>
                <div className="relative">
                    <Icon
                        name="search"
                        className="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id={`${id}-q`}
                        type="search"
                        autoComplete="off"
                        className="ps-9"
                        value={query}
                        aria-describedby={`${id}-status`}
                        onChange={(event) => {
                            setTouched(true);
                            setQuery(event.target.value);
                        }}
                    />
                </div>
                <p id={`${id}-status`} role="status" aria-live="polite" className="text-sm text-muted-foreground">
                    {statusText}
                </p>
            </div>
            {results.length > 0 && (
                <RadioGroup
                    aria-label={t('Referensi.mapChooseTitle')}
                    value={chosen ? String(chosen.id) : ''}
                    onValueChange={(value) => {
                        const school = results.find((row) => String(row.id) === value);
                        if (school) {
                            onChoose(school);
                        }
                    }}
                    className="gap-2"
                >
                    {results.map((school) => (
                        <Label
                            key={school.id}
                            htmlFor={`${id}-s${school.id}`}
                            className="flex cursor-pointer items-start gap-3 rounded-lg border p-3 font-normal has-[[data-state=checked]]:border-primary has-[[data-state=checked]]:bg-primary/5"
                        >
                            <RadioGroupItem id={`${id}-s${school.id}`} value={String(school.id)} className="mt-0.5" />
                            <span className="min-w-0">
                                <span className="block text-sm font-medium break-words">{school.label}</span>
                                <span className="block text-xs text-muted-foreground">
                                    {school.level} ·{' '}
                                    {school.npsn ? t('Referensi.npsnLabel', [school.npsn]) : t('Referensi.noNpsn')}
                                </span>
                            </span>
                        </Label>
                    ))}
                </RadioGroup>
            )}
        </div>
    );
}

/** Add the typed school to the list and connect the registrations to it in one step. */
function AddSchool({ props }: { props: PetakanProps }) {
    const t = useT();
    const form = useSpmbForm({
        schema: newSchoolSchema(t, props.levels),
        defaultValues: {
            name: props.newSchool.name,
            level: props.newSchool.level,
            ownership: OWNERSHIP_UNKNOWN,
            province: props.newSchool.province,
            regency: '',
            district: '',
        },
    });

    return (
        <SpmbForm
            form={form}
            action={props.links.add}
            transform={(values) => ({
                ...values,
                ownership: values.ownership === OWNERSHIP_UNKNOWN ? '' : values.ownership,
                nama: props.typed.name,
            })}
            className="grid gap-5"
        >
            <InputField<NewSchoolInput> name="name" label={t('Referensi.field.name')} required autoComplete="off" />
            <div className="grid grid-cols-2 gap-4">
                <SelectField<NewSchoolInput>
                    name="level"
                    label={t('Referensi.field.level')}
                    required
                    options={props.levels.map((level) => ({ value: level, label: level }))}
                />
                <SelectField<NewSchoolInput>
                    name="ownership"
                    label={t('Referensi.field.ownership')}
                    options={ownershipOptions(t)}
                />
            </div>
            {props.links.regionSearch && (
                <RegionSearch<NewSchoolInput>
                    url={props.links.regionSearch}
                    fields={['province', 'regency', 'district']}
                />
            )}
            <InputField<NewSchoolInput>
                name="district"
                label={t('Referensi.field.district')}
                description={t('Referensi.districtHelp')}
            />
            <InputField<NewSchoolInput>
                name="regency"
                label={t('Referensi.field.regency')}
                description={t('Referensi.regencyHelp')}
            />
            <InputField<NewSchoolInput> name="province" label={t('Referensi.field.province')} />
            <SubmitButton className="w-full">
                <Icon name="add-01" />
                {t('Referensi.mapAddSubmit')}
            </SubmitButton>
        </SpmbForm>
    );
}

/**
 * Petakan Sekolah: connect every registration that typed one school name to a school from the list (search
 * and choose), or add the school to the list and connect them in one step. Each changed registration is
 * written to the audit log.
 */
export default function Petakan() {
    const props = usePage<PetakanProps>().props;
    const { typed, q, candidates, links } = props;
    const t = useT();
    const [chosen, setChosen] = useState<SchoolHit | null>(null);
    const [sending, setSending] = useState(false);

    const assign = () => {
        if (!chosen) {
            return;
        }
        router.post(
            links.assign,
            { nama: typed.name, school_id: chosen.id },
            { onStart: () => setSending(true), onFinish: () => setSending(false) },
        );
    };

    return (
        <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
            <div className="flex min-w-0 flex-col gap-6">
                <Card>
                    <CardContent className="flex flex-col gap-1">
                        <p className="text-sm text-muted-foreground">{t('Referensi.mapTyped')}</p>
                        <p className="text-lg font-semibold break-words">{typed.name}</p>
                        <p className="text-sm text-muted-foreground">{t('Referensi.othersCount', [typed.count])}</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('Referensi.mapChooseTitle')}</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        <SchoolChoice
                            initialQuery={q}
                            initialResults={candidates}
                            url={links.search}
                            chosen={chosen}
                            onChoose={setChosen}
                        />
                        <div className="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
                            <Button variant="outline" asChild>
                                <a href={links.back}>{t('App.back')}</a>
                            </Button>
                            <Button
                                type="button"
                                disabled={!chosen || sending}
                                aria-busy={sending || undefined}
                                onClick={assign}
                            >
                                {sending ? <Icon name="loading" className="animate-spin" /> : <Icon name="link-01" />}
                                {t('Referensi.mapSubmit')}
                            </Button>
                        </div>
                        {chosen && (
                            <p className="text-sm text-muted-foreground" role="status">
                                {t('Referensi.mapChosen', [chosen.label])}
                            </p>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Card className="h-fit">
                <CardHeader>
                    <CardTitle>{t('Referensi.mapAddTitle')}</CardTitle>
                    <CardDescription>{t('Referensi.mapAddText')}</CardDescription>
                </CardHeader>
                <CardContent>
                    <AddSchool props={props} />
                </CardContent>
            </Card>
        </div>
    );
}

Petakan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
