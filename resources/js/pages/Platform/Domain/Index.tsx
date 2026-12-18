import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { EmptyState, InputField, SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { DomainCard } from './components/DomainCard';
import { domainPayload, domainSchema } from './domain-form';
import type { DomainPageProps } from './types';

/**
 * Domains of one school (`/sekolah/{slug}/domain`, central hosts only): how Cloudflare is set up, a form to add a
 * domain, and a card per domain with its checklist, history and actions (check now, connect through Cloudflare,
 * make primary, remove). The title action leads back to the school page.
 */
export default function Index() {
    const { school, cloudflare, proofPath, domains } = usePage<SharedProps & DomainPageProps>().props;
    const t = useT();
    const base = `/sekolah/${school.slug}/domain`;

    const form = useSpmbForm({ schema: domainSchema(t), defaultValues: { host: '' } });

    return (
        <div className="flex flex-col gap-6">
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <Icon name="global" className="size-5 text-muted-foreground" aria-hidden />
                        {t('PlatformDomain.page.cloudflareTitle')}
                    </CardTitle>
                    <CardDescription>
                        {cloudflare.configured
                            ? t('PlatformDomain.page.cloudflareOn')
                            : t('PlatformDomain.page.cloudflareOff')}
                    </CardDescription>
                </CardHeader>
                <CardContent className="flex flex-col gap-2 text-sm text-muted-foreground">
                    {!cloudflare.configured && (
                        <p className="break-words">
                            {cloudflare.target
                                ? t('PlatformDomain.page.manualSteps', [cloudflare.target])
                                : t('PlatformDomain.page.manualStepsNoTunnel')}
                        </p>
                    )}
                    <p className="flex items-start gap-2 break-words">
                        <Icon name="information-circle" className="mt-0.5 size-4 shrink-0" aria-hidden />
                        <span>{t('PlatformDomain.page.proof', [proofPath])}</span>
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('PlatformDomain.page.add')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <SpmbForm
                        form={form}
                        action={base}
                        method="post"
                        transform={domainPayload}
                        onSuccess={() => form.reset({ host: '' })}
                        className="flex flex-col gap-4 sm:flex-row sm:items-start"
                    >
                        <div className="min-w-0 flex-1">
                            <InputField
                                name="host"
                                label={t('PlatformDomain.fields.host')}
                                description={t('PlatformDomain.hints.host')}
                                placeholder="spmb.namasekolah.sch.id"
                                autoComplete="off"
                                inputMode="url"
                                required
                            />
                        </div>
                        <SubmitButton className="sm:mt-6">
                            <Icon name="add-01" aria-hidden />
                            {t('PlatformDomain.page.addSubmit')}
                        </SubmitButton>
                    </SpmbForm>
                </CardContent>
            </Card>

            {domains.length === 0 ? (
                <EmptyState
                    icon="global"
                    title={t('PlatformDomain.page.emptyTitle')}
                    description={t('PlatformDomain.page.emptyDescription')}
                />
            ) : (
                <div className="flex flex-col gap-4">
                    {domains.map((domain) => (
                        <DomainCard
                            key={domain.id}
                            domain={domain}
                            base={base}
                            cloudflare={cloudflare.configured}
                            target={cloudflare.target}
                        />
                    ))}
                </div>
            )}
        </div>
    );
}

/** Title action: back to the school page (`/sekolah/{slug}`). */
function Actions() {
    const { school } = usePage<SharedProps & DomainPageProps>().props;
    const t = useT();

    return (
        <Button asChild variant="outline">
            <Link href={`/sekolah/${school.slug}`}>
                <Icon name="arrow-left-01-round" aria-hidden />
                {t('PlatformDomain.page.backToSchool', [school.name])}
            </Link>
        </Button>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout actions={<Actions />}>{page}</AdminLayout>;
