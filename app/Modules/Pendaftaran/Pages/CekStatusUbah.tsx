import { Head, router, usePage } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';

import { splitFields } from './cek-status/logic';
import type { CekStatusUbahProps } from './cek-status/types';
import { PublicCrumbs } from './daftar/PublicCrumbs';

const OWNERS = ['father', 'mother', 'guardian', 'other'];
const PHONES = ['phone', 'contact_phone', 'alt_phone'];
const DIGITS = ['rt', 'rw', 'postal_code'];

/**
 * /cek-status/ubah: parents correct address and contact (D-008). The server checks the fields with the
 * registration form's rules and the models audit every change; identity stays with the committee.
 */
export default function CekStatusUbah() {
    const page = usePage<CekStatusUbahProps>();
    const { name, number, fields, values: saved, links, errors } = page.props;
    const t = useT();
    const [values, setValues] = useState<Record<string, string>>(saved);
    const [processing, setProcessing] = useState(false);
    const groups = splitFields(Object.keys(fields));

    const submit = (event: FormEvent) => {
        event.preventDefault();
        router.post(links.action, values, {
            forceFormData: true,
            preserveState: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    };

    const field = (key: string) => {
        const required = fields[key] === 'required';
        const error = errors?.[key];
        const label = t(`Daftar.fields.${key}`);
        const helpKey = `Daftar.help.${key}`;
        const help = t(helpKey);
        const describedBy = error ? `${key}-error` : help !== helpKey ? `${key}-help` : undefined;

        return (
            <div key={key} className={key === 'address' ? 'flex flex-col gap-2 sm:col-span-2' : 'flex flex-col gap-2'}>
                <Label htmlFor={key}>
                    {label}
                    {required && <span aria-hidden="true"> *</span>}
                </Label>
                {key === 'contact_phone_owner' ? (
                    <select
                        id={key}
                        name={key}
                        value={values[key] ?? ''}
                        onChange={(e) => setValues((v) => ({ ...v, [key]: e.target.value }))}
                        aria-invalid={error ? true : undefined}
                        aria-describedby={describedBy}
                        className="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">{t('Daftar.region.choose', [label.toLowerCase()])}</option>
                        {OWNERS.map((owner) => (
                            <option key={owner} value={owner}>
                                {t(`Daftar.ownerOptions.${owner}`)}
                            </option>
                        ))}
                    </select>
                ) : (
                    <Input
                        id={key}
                        name={key}
                        type={key === 'contact_email' ? 'email' : PHONES.includes(key) ? 'tel' : 'text'}
                        inputMode={PHONES.includes(key) ? 'tel' : DIGITS.includes(key) ? 'numeric' : undefined}
                        dir={PHONES.includes(key) || key === 'contact_email' ? 'ltr' : undefined}
                        required={required}
                        value={values[key] ?? ''}
                        onChange={(e) => setValues((v) => ({ ...v, [key]: e.target.value }))}
                        aria-invalid={error ? true : undefined}
                        aria-describedby={describedBy}
                        data-testid={`cek-status-ubah-${key}`}
                    />
                )}
                {error ? (
                    <p id={`${key}-error`} className="text-sm text-destructive">
                        {error}
                    </p>
                ) : (
                    help !== helpKey && (
                        <p id={`${key}-help`} className="text-sm text-muted-foreground">
                            {help}
                        </p>
                    )
                )}
            </div>
        );
    };

    return (
        <PublicLayout>
            <Head title={t('CekStatus.editTitle')} />
            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-8 sm:px-6 sm:py-12">
                <PublicCrumbs
                    items={[
                        { label: t('App.home'), url: links.home },
                        { label: t('CekStatus.dataTitle'), url: links.back },
                        { label: t('CekStatus.editTitle') },
                    ]}
                />
                <header className="flex flex-col gap-2">
                    <h1 className="text-2xl font-bold tracking-tight text-balance sm:text-3xl">
                        {t('CekStatus.editTitle')}
                    </h1>
                    <p className="text-muted-foreground">
                        <bdi>{name}</bdi> ·{' '}
                        <span dir="ltr" className="font-mono">
                            {number}
                        </span>
                    </p>
                    <p className="text-muted-foreground">{t('CekStatus.editIntro')}</p>
                </header>

                <form noValidate onSubmit={submit} className="flex flex-col gap-6" data-testid="cek-status-ubah-form">
                    {groups.address.length > 0 && (
                        <fieldset className="flex flex-col gap-4 rounded-xl border bg-card p-5 shadow-sm sm:p-6">
                            <legend className="px-1 text-lg font-semibold">{t('CekStatus.sectionAddress')}</legend>
                            <div className="grid gap-4 sm:grid-cols-2">{groups.address.map(field)}</div>
                        </fieldset>
                    )}
                    {groups.contact.length > 0 && (
                        <fieldset className="flex flex-col gap-4 rounded-xl border bg-card p-5 shadow-sm sm:p-6">
                            <legend className="px-1 text-lg font-semibold">{t('CekStatus.sectionContact')}</legend>
                            <div className="grid gap-4 sm:grid-cols-2">{groups.contact.map(field)}</div>
                        </fieldset>
                    )}
                    <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <Button asChild variant="outline">
                            <a href={links.back}>{t('CekStatus.cancel')}</a>
                        </Button>
                        <Button type="submit" disabled={processing} data-testid="cek-status-ubah-save">
                            <Icon
                                name={processing ? 'loading' : 'floppy-disk'}
                                className={processing ? 'animate-spin' : undefined}
                            />
                            {processing ? t('CekStatus.saving') : t('CekStatus.save')}
                        </Button>
                    </div>
                </form>
            </div>
        </PublicLayout>
    );
}
