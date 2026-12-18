import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import type { PublicPageProps } from '@/components/public/types';
import { Art } from '@/components/spmb/Art';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';
import { formatNumber } from '@/lib/locale';

import { LANDING_SECTIONS, landingChrome, type LandingContact } from './landing-chrome';

export interface LandingProps {
    title: string;
    contact: LandingContact;
}

const FEATURES: Array<{ key: string; icon: IconName }> = [
    { key: 'website', icon: 'globe' },
    { key: 'forms', icon: 'file-edit' },
    { key: 'check', icon: 'file-verified' },
    { key: 'interview', icon: 'qr-code' },
    { key: 'announce', icon: 'megaphone-01' },
    { key: 'safe', icon: 'security-check' },
];

const STEPS = ['contact', 'setup', 'adjust', 'open'] as const;

/**
 * The portal's front page for visitors on a central host (`/`, `/en`, `/ar`; D-166, D-167), rendered on the
 * server: what the admission service is, what a school gets, how a school joins and how to reach the team. Texts
 * from the PlatformLanding group (lang/{id,en,ar}); no school is named (D-165). Logical classes only, so Arabic
 * needs no extra styles.
 */
export default function Landing() {
    const { title, contact, locale, urls } = usePage<PublicPageProps<LandingProps>>().props;
    const t = useT();
    const hasContact = contact.email !== '' || contact.phone !== '';

    return (
        <>
            <Head title={title} />
            <section className="border-b bg-muted/40">
                <div className="mx-auto grid max-w-7xl items-center gap-10 px-4 py-12 sm:px-6 md:grid-cols-2 md:py-20">
                    <div className="flex flex-col items-start gap-5">
                        <p className="text-sm font-medium text-primary">{t('PlatformLanding.hero.eyebrow')}</p>
                        <h1 className="text-3xl font-bold tracking-tight text-balance sm:text-4xl">
                            {t('PlatformLanding.hero.heading')}
                        </h1>
                        <p className="max-w-prose text-lg text-muted-foreground">{t('PlatformLanding.hero.lead')}</p>
                        <div className="flex flex-wrap gap-3">
                            <Button asChild size="lg">
                                <a href={`#${LANDING_SECTIONS.contact}`}>
                                    <Icon name="school" />
                                    {t('PlatformLanding.hero.register')}
                                </a>
                            </Button>
                            <Button asChild size="lg" variant="outline">
                                <a href={`#${LANDING_SECTIONS.features}`}>{t('PlatformLanding.hero.features')}</a>
                            </Button>
                        </div>
                        <p className="flex items-start gap-2 text-sm text-muted-foreground">
                            <Icon name="information-circle" className="mt-0.5 size-4 shrink-0" aria-hidden />
                            {t('PlatformLanding.hero.parents')}
                        </p>
                    </div>
                    <Art size="full" className="mx-auto max-w-md" />
                </div>
            </section>

            <section
                id={LANDING_SECTIONS.features}
                aria-labelledby="fitur-judul"
                className="mx-auto max-w-7xl scroll-mt-24 px-4 py-12 sm:px-6"
            >
                <h2 id="fitur-judul" className="text-2xl font-semibold tracking-tight">
                    {t('PlatformLanding.features.title')}
                </h2>
                <p className="mt-2 max-w-prose text-muted-foreground">{t('PlatformLanding.features.lead')}</p>
                <ul className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {FEATURES.map((feature) => (
                        <li key={feature.key}>
                            <Card className="h-full">
                                <CardContent className="flex gap-4">
                                    <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                        <Icon name={feature.icon} className="size-5" aria-hidden />
                                    </span>
                                    <div>
                                        <h3 className="font-semibold">
                                            {t(`PlatformLanding.features.items.${feature.key}.title`)}
                                        </h3>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {t(`PlatformLanding.features.items.${feature.key}.text`)}
                                        </p>
                                    </div>
                                </CardContent>
                            </Card>
                        </li>
                    ))}
                </ul>
            </section>

            <section
                id={LANDING_SECTIONS.join}
                aria-labelledby="bergabung-judul"
                className="scroll-mt-24 border-y bg-muted/40"
            >
                <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6">
                    <h2 id="bergabung-judul" className="text-2xl font-semibold tracking-tight">
                        {t('PlatformLanding.join.title')}
                    </h2>
                    <ol className="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                        {STEPS.map((step, index) => (
                            <li key={step}>
                                <Card className="h-full">
                                    <CardContent className="flex gap-4">
                                        <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary text-lg font-semibold text-primary-foreground tabular-nums">
                                            {formatNumber(index + 1, locale)}
                                        </span>
                                        <div>
                                            <h3 className="font-semibold">
                                                {t(`PlatformLanding.join.steps.${step}.title`)}
                                            </h3>
                                            <p className="mt-1 text-sm text-muted-foreground">
                                                {t(`PlatformLanding.join.steps.${step}.text`)}
                                            </p>
                                        </div>
                                    </CardContent>
                                </Card>
                            </li>
                        ))}
                    </ol>
                </div>
            </section>

            <section
                id={LANDING_SECTIONS.contact}
                aria-labelledby="kontak-judul"
                className="mx-auto grid max-w-7xl scroll-mt-24 gap-4 px-4 py-12 sm:px-6 md:grid-cols-2"
            >
                <Card>
                    <CardContent className="flex flex-col gap-3">
                        <h2 id="kontak-judul" className="text-2xl font-semibold tracking-tight">
                            {t('PlatformLanding.contact.title')}
                        </h2>
                        <p className="text-muted-foreground">{t('PlatformLanding.contact.lead')}</p>
                        {hasContact ? (
                            <ul className="flex flex-col gap-2" data-testid="landing-contact">
                                {contact.name !== '' && <li className="font-medium">{contact.name}</li>}
                                {contact.email !== '' && (
                                    <li>
                                        <a
                                            href={`mailto:${contact.email}`}
                                            className="inline-flex items-center gap-2 font-medium text-primary hover:underline"
                                        >
                                            <Icon name="mail-01" className="size-4" aria-hidden />
                                            <span className="sr-only">{t('PlatformLanding.contact.email')}: </span>
                                            <bdi dir="ltr">{contact.email}</bdi>
                                        </a>
                                    </li>
                                )}
                                {contact.phone !== '' && (
                                    <li>
                                        <a
                                            href={contact.phoneHref}
                                            className="inline-flex items-center gap-2 font-medium text-primary hover:underline"
                                        >
                                            <Icon name="call" className="size-4" aria-hidden />
                                            <span className="sr-only">{t('PlatformLanding.contact.phone')}: </span>
                                            <bdi dir="ltr">{contact.phone}</bdi>
                                        </a>
                                    </li>
                                )}
                            </ul>
                        ) : (
                            <p className="text-sm text-muted-foreground">{t('PlatformLanding.contact.none')}</p>
                        )}
                    </CardContent>
                </Card>
                <Card>
                    <CardContent className="flex flex-col items-start gap-3">
                        <h2 className="text-2xl font-semibold tracking-tight">{t('PlatformLanding.staff.title')}</h2>
                        <p className="text-muted-foreground">{t('PlatformLanding.staff.lead')}</p>
                        <Button asChild variant="outline">
                            <a href={urls.login}>
                                <Icon name="login-01" />
                                {t('PlatformLanding.staff.signIn')}
                            </a>
                        </Button>
                    </CardContent>
                </Card>
            </section>
        </>
    );
}

/** PublicLayout with the front page's own menu and contact details. */
function LandingShell({ children }: { children: ReactNode }) {
    const page = usePage<PublicPageProps<LandingProps>>();
    const t = useT();

    return <PublicLayout chrome={landingChrome(page.props, page.url, t, page.props.contact)}>{children}</PublicLayout>;
}

Landing.layout = (page: ReactNode) => <LandingShell>{page}</LandingShell>;
