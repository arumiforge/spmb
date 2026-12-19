import { Head, useForm, usePage } from '@inertiajs/react';
import { useState, type FormEvent, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon, type IconName } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

import { TurnstileWidget } from '../components/TurnstileWidget';
import type { TurnstileProps } from '../components/types';

export interface MasukProps {
    title: string;
    turnstile: TurnstileProps;
    /** The applicant's access ran out (calm note, D-245). */
    expired: boolean;
    /** The applicant just pressed "Keluar". */
    signedOut: boolean;
    old: { number: string };
    links: { submit: string; register: string | null };
}

type PageProps = SharedProps & MasukProps;

/** Built-in Indonesian texts, shown while the PendaftaranStatus group misses a line. */
const FALLBACK = {
    heading: 'Cek Status Pendaftaran',
    lead: 'Masukkan nomor pendaftaran dan tanggal lahir calon murid untuk melihat perkembangan pendaftaran.',
    number: 'Nomor pendaftaran',
    numberHelp: 'Nomor ini ada di halaman setelah mengirim pendaftaran dan di kartu pendaftaran.',
    birthDate: 'Tanggal lahir calon murid',
    submit: 'Cek Status',
    checking: 'Memeriksa…',
    numberNeeded: 'Isi nomor pendaftaran.',
    birthNeeded: 'Isi tanggal lahir calon murid.',
    expired: 'Demi keamanan data, halaman data pendaftaran ditutup karena lama tidak dipakai. Silakan masuk lagi.',
    signedOut: 'Anda sudah keluar dari data pendaftaran.',
    linkTip: 'Punya tautan pribadi dari halaman setelah mendaftar? Buka tautan itu untuk langsung melihat data.',
    forgot: 'Lupa nomor pendaftaran? Hubungi panitia dan sebutkan nama lengkap serta tanggal lahir calon murid.',
    notYet: 'Belum mendaftar?',
    register: 'Daftar sekarang',
};

type Field = 'number' | 'birth_date';

/**
 * Cek Status (`/cek-status`, `/en/…`, `/ar/…`; D-245): the registration number and the child's date of birth open
 * the applicant's own status page. The server answers every failed try with one message (`errors.form`), so the page
 * never hints which part was wrong. Phone first; three languages, Arabic right to left.
 */
export default function Masuk() {
    const { title, turnstile, expired, signedOut, old, links, locale, errors } = usePage<PageProps>().props;
    const t = useT();
    const text = (key: keyof typeof FALLBACK) => t.or(`PendaftaranStatus.page.${key}`, FALLBACK[key]);
    const form = useForm({ number: old.number, birth_date: '', locale, turnstile: '' });
    const [missing, setMissing] = useState<Partial<Record<Field, string>>>({});
    const [resetKey, setResetKey] = useState(0);
    const formError = form.errors.form ?? errors.form;

    function submit(event: FormEvent) {
        event.preventDefault();
        const next: Partial<Record<Field, string>> = {};
        if (form.data.number.trim() === '') {
            next.number = text('numberNeeded');
        }
        if (form.data.birth_date === '') {
            next.birth_date = text('birthNeeded');
        }
        setMissing(next);
        if (Object.keys(next).length > 0) {
            return;
        }

        form.post(links.submit, {
            onError: () => {
                if (turnstile.required) {
                    setResetKey((key) => key + 1);
                }
            },
        });
    }

    return (
        <>
            <Head title={title} />
            <section className="mx-auto flex w-full max-w-xl flex-col gap-6 px-4 py-8 sm:px-6 sm:py-12">
                <div className="flex flex-col items-start gap-3">
                    <Icon name="file-search" className="size-12 text-primary" />
                    <h1 className="text-2xl font-bold tracking-tight text-balance sm:text-3xl">{text('heading')}</h1>
                    <p className="text-muted-foreground">{text('lead')}</p>
                </div>

                {expired && (
                    <Note icon="clock-01" testId="cek-status-expired">
                        {text('expired')}
                    </Note>
                )}
                {signedOut && !expired && (
                    <Note icon="checkmark-circle-02" testId="cek-status-signed-out">
                        {text('signedOut')}
                    </Note>
                )}

                <Card>
                    <CardContent>
                        <form
                            onSubmit={submit}
                            action={links.submit}
                            method="post"
                            className="flex flex-col gap-5"
                            noValidate
                            data-testid="cek-status-form"
                        >
                            {formError && (
                                <div
                                    role="alert"
                                    className="flex items-start gap-3 rounded-md border border-destructive/30 bg-destructive/5 px-3 py-2.5 text-sm text-destructive"
                                    data-testid="cek-status-error"
                                >
                                    <Icon name="alert-circle" className="mt-0.5 size-4 shrink-0" />
                                    <p>{formError}</p>
                                </div>
                            )}

                            <div className="flex flex-col gap-2">
                                <Label htmlFor="cek-status-number">{text('number')}</Label>
                                <Input
                                    id="cek-status-number"
                                    name="number"
                                    dir="ltr"
                                    autoComplete="off"
                                    autoCapitalize="characters"
                                    spellCheck={false}
                                    inputMode="text"
                                    maxLength={40}
                                    required
                                    value={form.data.number}
                                    onChange={(event) => form.setData('number', event.target.value)}
                                    aria-invalid={missing.number ? true : undefined}
                                    aria-describedby="cek-status-number-help"
                                    data-testid="cek-status-number"
                                />
                                <p id="cek-status-number-help" className="text-sm text-muted-foreground">
                                    {missing.number ? (
                                        <span className="text-destructive">{missing.number}</span>
                                    ) : (
                                        text('numberHelp')
                                    )}
                                </p>
                            </div>

                            <div className="flex flex-col gap-2">
                                <Label htmlFor="cek-status-birth-date">{text('birthDate')}</Label>
                                <Input
                                    id="cek-status-birth-date"
                                    name="birth_date"
                                    type="date"
                                    required
                                    value={form.data.birth_date}
                                    onChange={(event) => form.setData('birth_date', event.target.value)}
                                    aria-invalid={missing.birth_date ? true : undefined}
                                    aria-describedby={missing.birth_date ? 'cek-status-birth-date-error' : undefined}
                                    className="sm:max-w-60"
                                    data-testid="cek-status-birth-date"
                                />
                                {missing.birth_date && (
                                    <p id="cek-status-birth-date-error" className="text-sm text-destructive">
                                        {missing.birth_date}
                                    </p>
                                )}
                            </div>

                            <input type="hidden" name="locale" value={locale} />
                            <TurnstileWidget
                                turnstile={turnstile}
                                locale={locale}
                                resetKey={resetKey}
                                onToken={(token) => form.setData('turnstile', token)}
                            />

                            <Button
                                type="submit"
                                size="lg"
                                disabled={form.processing}
                                data-testid="cek-status-submit"
                            >
                                <Icon name="search" />
                                {form.processing ? text('checking') : text('submit')}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <div className="flex flex-col gap-3 text-sm text-muted-foreground">
                    <p className="flex gap-2">
                        <Icon name="link-01" className="mt-0.5 size-4 shrink-0" />
                        {text('linkTip')}
                    </p>
                    <p className="flex gap-2">
                        <Icon name="call" className="mt-0.5 size-4 shrink-0" />
                        {text('forgot')}
                    </p>
                </div>

                {links.register && (
                    <div className="flex flex-wrap items-center gap-3 border-t pt-6">
                        <span className="text-muted-foreground">{text('notYet')}</span>
                        <Button asChild variant="outline" data-testid="cek-status-register">
                            <a href={links.register}>{text('register')}</a>
                        </Button>
                    </div>
                )}
            </section>
        </>
    );
}

function Note({ icon, testId, children }: { icon: IconName; testId: string; children: ReactNode }) {
    return (
        <div
            role="status"
            className={cn('flex items-start gap-3 rounded-lg border bg-muted/40 p-4 text-sm')}
            data-testid={testId}
        >
            <Icon name={icon} className="mt-0.5 size-5 shrink-0 text-primary" />
            <p>{children}</p>
        </div>
    );
}

Masuk.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
