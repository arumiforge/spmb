import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Art } from '@/components/spmb/Art';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import { formatNumber } from '@/lib/locale';
import type { SharedProps } from '@/types';

type Locale = SharedProps['locale'];
type Texts = Record<Locale, string>;

/**
 * Built-in texts in the three public languages (D-109), used while the Publik group has no line for a key yet.
 * The page is a neutral welcome (no school is named in code, D-165): the school name comes from the props.
 */
const TEXT = {
    home: { id: 'Beranda', en: 'Home', ar: 'الرئيسية' },
    welcome: { id: 'Selamat datang di {school}', en: 'Welcome to {school}', ar: 'مرحبًا بكم في {school}' },
    lead: {
        id: 'Di sini Anda bisa membaca informasi penerimaan murid baru dan mendaftar secara daring.',
        en: 'Here you can read about new student admission and register online.',
        ar: 'هنا يمكنكم الاطلاع على معلومات قبول الطلاب الجدد والتسجيل عبر الإنترنت.',
    },
    readGuide: { id: 'Baca Panduan', en: 'Read the guide', ar: 'اقرأ الدليل' },
    stepsTitle: { id: 'Cara mendaftar', en: 'How to register', ar: 'خطوات التسجيل' },
} satisfies Record<string, Texts>;

const STEPS: Array<{ key: string; title: Texts; text: Texts }> = [
    {
        key: 'guide',
        title: { id: 'Baca panduan', en: 'Read the guide', ar: 'اقرأ الدليل' },
        text: {
            id: 'Pahami syarat dan jadwal pendaftaran.',
            en: 'Check the requirements and the schedule.',
            ar: 'تعرّف على شروط التسجيل ومواعيده.',
        },
    },
    {
        key: 'form',
        title: { id: 'Isi formulir', en: 'Fill in the form', ar: 'املأ الاستمارة' },
        text: {
            id: 'Masukkan data dan dokumen calon murid.',
            en: "Enter the student's details and documents.",
            ar: 'أدخل بيانات الطالب ووثائقه.',
        },
    },
    {
        key: 'result',
        title: { id: 'Pantau hasil', en: 'Follow the result', ar: 'تابع النتيجة' },
        text: {
            id: 'Lihat status pendaftaran kapan saja.',
            en: 'Check the registration status at any time.',
            ar: 'اطّلع على حالة التسجيل في أي وقت.',
        },
    },
];

/** Neutral public home page of the foundation stage (`/`, `/en`, `/ar`, rendered with SSR). */
export default function Beranda() {
    const { school, locale, urls } = usePage<SharedProps>().props;
    const t = useT();
    const text = (key: string, fallback: Texts, replacements?: Record<string, string>) =>
        t.or(key, fallback[locale] ?? fallback.id, replacements);

    return (
        <>
            <Head title={text('App.home', TEXT.home)} />
            <section className="border-b bg-muted/40">
                <div className="mx-auto grid max-w-7xl items-center gap-10 px-4 py-12 sm:px-6 md:grid-cols-2 md:py-20">
                    <div className="flex flex-col items-start gap-5">
                        <p className="text-sm font-medium text-primary">
                            {school.tagline || t.or('App.defaultTagline', 'Penerimaan Murid Baru')}
                        </p>
                        <h1 className="text-3xl font-bold tracking-tight text-balance sm:text-4xl">
                            {text('Publik.home.welcome', TEXT.welcome, { school: school.name })}
                        </h1>
                        <p className="max-w-prose text-lg text-muted-foreground">
                            {text('Publik.home.lead', TEXT.lead)}
                        </p>
                        {urls.guide && (
                            <Button asChild size="lg">
                                <a href={urls.guide}>
                                    <Icon name="book-open-01" />
                                    {text('App.readGuide', TEXT.readGuide)}
                                </a>
                            </Button>
                        )}
                    </div>
                    <Art size="full" className="mx-auto max-w-md" />
                </div>
            </section>
            <section aria-labelledby="cara-mendaftar" className="mx-auto max-w-7xl px-4 py-12 sm:px-6">
                <h2 id="cara-mendaftar" className="text-2xl font-semibold tracking-tight">
                    {text('Publik.home.stepsTitle', TEXT.stepsTitle)}
                </h2>
                <ol className="mt-6 grid gap-4 md:grid-cols-3">
                    {STEPS.map((step, index) => (
                        <li key={step.key}>
                            <Card className="h-full">
                                <CardContent className="flex gap-4">
                                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary text-lg font-semibold text-primary-foreground tabular-nums">
                                        {formatNumber(index + 1, locale)}
                                    </span>
                                    <div>
                                        <h3 className="font-semibold">
                                            {text(`Publik.home.steps.${step.key}.title`, step.title)}
                                        </h3>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {text(`Publik.home.steps.${step.key}.text`, step.text)}
                                        </p>
                                    </div>
                                </CardContent>
                            </Card>
                        </li>
                    ))}
                </ol>
            </section>
        </>
    );
}

Beranda.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
