import { Head, router, usePage } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';

import { Notice } from '@/components/admin/Notice';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import type { Flash } from '@/types';

import { checkLookup, normaliseNumber } from './cek-status/logic';
import type { CekStatusProps } from './cek-status/types';
import { PublicCrumbs } from './daftar/PublicCrumbs';

/**
 * /cek-status: registration number + date of birth (D-008). The server answers a wrong number, a wrong date or
 * both with one message (`check_error` flash) and limits attempts per minute.
 */
export default function CekStatus() {
    const page = usePage<CekStatusProps>();
    const { example, old, links } = page.props;
    const flash = (page.flash ?? {}) as Flash;
    const t = useT();
    const [values, setValues] = useState({ number: old.number, birth_date: old.birth_date });
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);
    const serverError = typeof flash.check_error === 'string' ? flash.check_error : null;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const found = checkLookup(values);
        setErrors(found);
        if (Object.keys(found).length > 0) {
            return;
        }
        router.post(
            links.action,
            { number: normaliseNumber(values.number), birth_date: values.birth_date },
            {
                forceFormData: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <PublicLayout>
            <Head title={t('CekStatus.title')} />
            <div className="mx-auto flex w-full max-w-lg flex-col gap-6 px-4 py-8 sm:px-6 sm:py-12">
                <PublicCrumbs items={[{ label: t('App.home'), url: links.home }, { label: t('CekStatus.crumb') }]} />
                <header className="flex flex-col gap-2">
                    <h1 className="text-2xl font-bold tracking-tight text-balance sm:text-3xl">
                        {t('CekStatus.title')}
                    </h1>
                    <p className="text-muted-foreground">{t('CekStatus.intro')}</p>
                </header>

                <form
                    noValidate
                    onSubmit={submit}
                    className="flex flex-col gap-5 rounded-xl border bg-card p-5 shadow-sm sm:p-6"
                    data-testid="cek-status-form"
                >
                    {serverError && (
                        <Notice tone="error">
                            <span data-testid="cek-status-error">{serverError}</span>
                        </Notice>
                    )}

                    <div className="flex flex-col gap-2">
                        <Label htmlFor="number">{t('CekStatus.number')}</Label>
                        <Input
                            id="number"
                            name="number"
                            dir="ltr"
                            autoComplete="off"
                            autoCapitalize="characters"
                            spellCheck={false}
                            inputMode="text"
                            value={values.number}
                            onChange={(e) => setValues((v) => ({ ...v, number: e.target.value }))}
                            aria-invalid={errors.number ? true : undefined}
                            aria-describedby={errors.number ? 'number-error' : 'number-help'}
                            className="font-mono"
                            data-testid="cek-status-number"
                        />
                        {errors.number ? (
                            <p id="number-error" className="text-sm text-destructive">
                                {t(errors.number)}
                            </p>
                        ) : (
                            <p id="number-help" className="text-sm text-muted-foreground">
                                {t('CekStatus.numberHelp', [example])}
                            </p>
                        )}
                    </div>

                    <div className="flex flex-col gap-2">
                        <Label htmlFor="birth_date">{t('CekStatus.birthDate')}</Label>
                        <Input
                            id="birth_date"
                            name="birth_date"
                            type="date"
                            value={values.birth_date}
                            onChange={(e) => setValues((v) => ({ ...v, birth_date: e.target.value }))}
                            aria-invalid={errors.birth_date ? true : undefined}
                            aria-describedby={errors.birth_date ? 'birth-error' : undefined}
                            data-testid="cek-status-birth"
                        />
                        {errors.birth_date && (
                            <p id="birth-error" className="text-sm text-destructive">
                                {t(errors.birth_date)}
                            </p>
                        )}
                    </div>

                    <Button type="submit" size="lg" disabled={processing} data-testid="cek-status-submit">
                        <Icon
                            name={processing ? 'loading' : 'search'}
                            className={processing ? 'animate-spin' : undefined}
                        />
                        {processing ? t('CekStatus.checking') : t('CekStatus.submit')}
                    </Button>
                </form>

                <div className="flex flex-col gap-3 text-sm text-muted-foreground">
                    <p className="flex items-start gap-2">
                        <Icon name="link-01" className="mt-0.5 size-4 shrink-0" />
                        {t('CekStatus.linkTip')}
                    </p>
                    <p className="flex items-start gap-2">
                        <Icon name="help-circle" className="mt-0.5 size-4 shrink-0" />
                        {t('CekStatus.forgot')}
                    </p>
                    {links.register && (
                        <p>
                            {t('CekStatus.notYet')}{' '}
                            <a href={links.register} className="font-medium text-primary hover:underline">
                                {t('CekStatus.register')}
                            </a>
                        </p>
                    )}
                </div>
            </div>
        </PublicLayout>
    );
}
