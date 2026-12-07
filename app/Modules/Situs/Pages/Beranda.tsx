import { Head, usePage } from '@inertiajs/react';

import type { PublicPageProps } from '@/components/public/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import PublicLayout from '@/layouts/PublicLayout';
import { useT } from '@/lib/i18n';

type BerandaProps = PublicPageProps<{
    oldHome: string;
}>;

/**
 * Preview of the React home page at /baru (D-142), rendered on the server. A simple hero for now; stage 7
 * builds the real home page (steps, timeline, requirements, FAQ, map) and moves it to "/".
 */
export default function Beranda() {
    const { school, site, oldHome } = usePage<BerandaProps>().props;
    const t = useT();

    return (
        <PublicLayout>
            <Head title={site.tagline} />
            <section className="mx-auto flex max-w-7xl flex-col items-center gap-6 px-4 py-16 text-center sm:px-6 sm:py-24">
                {school.logo && <img src={school.logo} alt="" className="size-20 object-contain sm:size-24" />}
                <h1 className="max-w-3xl text-3xl font-bold tracking-tight text-balance sm:text-5xl">{school.name}</h1>
                <p className="max-w-2xl text-lg text-muted-foreground sm:text-xl">
                    <bdi>{site.motto || site.tagline}</bdi>
                </p>
                <p className="max-w-2xl text-base text-muted-foreground">{t('Publik.beranda.lead')}</p>
                {site.register && (
                    <Button asChild size="lg" className="h-12 px-8 text-base">
                        <a href={site.register.url}>
                            <Icon name="user-add-01" className="size-5" />
                            {t('Publik.beranda.register')}
                        </a>
                    </Button>
                )}
            </section>

            <section className="mx-auto max-w-3xl px-4 pb-16 sm:px-6">
                <Card>
                    <CardContent className="flex flex-col gap-3 sm:flex-row sm:items-start sm:gap-4">
                        <Icon name="sparkles" className="size-6 shrink-0 text-primary" />
                        <div className="space-y-1">
                            <h2 className="font-semibold">{t('Publik.beranda.noteTitle')}</h2>
                            <p className="text-sm text-muted-foreground">{t('Publik.beranda.noteText')}</p>
                            <a
                                href={oldHome}
                                className="inline-flex items-center gap-1 pt-1 text-sm font-medium text-primary hover:underline"
                            >
                                {t('Publik.beranda.oldHome')}
                                <Icon name="arrow-right-01-round" className="size-4" flipRtl />
                            </a>
                        </div>
                    </CardContent>
                </Card>
            </section>
        </PublicLayout>
    );
}
