import { Head, useForm, usePage } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { CorrectionInput } from './components/CorrectionInput';
import type { CorrectionPageProps } from './components/types';

type PageProps = SharedProps & CorrectionPageProps;

/** Built-in Indonesian texts, shown while the PendaftaranStatusData group misses a line. */
const FALLBACK = {
    heading: 'Perbaiki alamat dan kontak',
    lead: 'Anda hanya bisa mengubah alamat dan kontak. Untuk data lain, hubungi panitia.',
    number: 'Nomor pendaftaran',
    save: 'Simpan perubahan',
    saving: 'Menyimpan…',
    back: 'Kembali ke status',
    regionHint: 'Tulis nama wilayah dengan lengkap.',
};

/**
 * The applicant's corrections (`/cek-status/ubah`, D-148, D-246): address and contacts only, checked like the
 * form. Phone first; three languages, Arabic right to left.
 */
export default function Ubah() {
    const { title, number, locale, fields, actions, errors } = usePage<PageProps>().props;
    const t = useT();
    const text = (key: string, fallback: string) => t.or(`PendaftaranStatusData.${key}`, fallback);
    const form = useForm<Record<string, string>>({
        ...Object.fromEntries(fields.map((field) => [field.key, field.value ?? ''])),
        locale,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(actions.save, { preserveScroll: true });
    };

    return (
        <>
            <Head title={title}>
                <meta name="robots" content="noindex, nofollow" />
            </Head>
            <section className="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-8 sm:px-6 sm:py-12">
                <header className="flex flex-col gap-2">
                    <h1 className="text-2xl font-bold tracking-tight text-balance sm:text-3xl">
                        {text('edit.heading', FALLBACK.heading)}
                    </h1>
                    <p className="text-muted-foreground">{text('edit.lead', FALLBACK.lead)}</p>
                    <p className="text-sm text-muted-foreground">
                        {text('page.number', FALLBACK.number)}:{' '}
                        <span className="font-semibold text-foreground tabular-nums" dir="ltr">
                            {number}
                        </span>
                    </p>
                </header>

                <Card>
                    <CardContent>
                        <form
                            className="flex flex-col gap-5"
                            onSubmit={submit}
                            noValidate
                            data-testid="cek-status-ubah-form"
                        >
                            {fields.map((field) => (
                                <CorrectionInput
                                    key={field.key}
                                    field={field}
                                    value={form.data[field.key] ?? ''}
                                    error={form.errors[field.key] ?? errors[field.key]}
                                    regionHint={text('edit.regionHint', FALLBACK.regionHint)}
                                    onChange={(value) => form.setData(field.key, value)}
                                />
                            ))}
                            <div className="flex flex-col gap-3 sm:flex-row">
                                <Button
                                    type="submit"
                                    size="lg"
                                    disabled={form.processing}
                                    data-testid="cek-status-ubah-save"
                                >
                                    <Icon name="floppy-disk" />
                                    {form.processing
                                        ? text('edit.saving', FALLBACK.saving)
                                        : text('edit.save', FALLBACK.save)}
                                </Button>
                                <Button asChild size="lg" variant="outline">
                                    <a href={actions.back}>
                                        <Icon name="arrow-left-01-round" flipRtl />
                                        {text('edit.back', FALLBACK.back)}
                                    </a>
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </section>
        </>
    );
}

Ubah.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
