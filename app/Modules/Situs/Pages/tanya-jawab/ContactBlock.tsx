import type { SiteChrome } from '@/components/public/types';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

interface Row {
    icon: IconName;
    label: string;
    value: string;
    href: string | null;
    external?: boolean;
    /** Phone numbers read left to right, also on Arabic pages. */
    ltr?: boolean;
}

/** "Pertanyaan Anda belum terjawab?": the committee's contact from Identitas Sekolah (`site.contact`). */
export function ContactBlock({ contact }: { contact: SiteChrome['contact'] }) {
    const t = useT();
    const rows: Row[] = [];

    if (contact.phone) {
        rows.push({
            icon: 'call',
            label: t('SitusPublik.home.phone'),
            value: contact.phone,
            href: contact.phoneHref || null,
            ltr: true,
        });
    }
    if (contact.whatsapp) {
        rows.push({
            icon: 'whatsapp',
            label: t('SitusPublik.home.whatsapp'),
            value: contact.whatsapp,
            href: contact.whatsappUrl || null,
            external: true,
            ltr: true,
        });
    }
    if (contact.email) {
        rows.push({
            icon: 'mail-01',
            label: t('SitusPublik.home.email'),
            value: contact.email,
            href: `mailto:${contact.email}`,
            ltr: true,
        });
    }
    if (contact.address) {
        rows.push({ icon: 'location-01', label: t('SitusPublik.home.address'), value: contact.address, href: null });
    }

    return (
        <section
            aria-labelledby="tanya-lagi"
            className="rounded-xl border bg-card p-5 shadow-sm sm:p-6"
            data-testid="qa-contact"
        >
            <h2 id="tanya-lagi" className="text-lg font-semibold sm:text-xl">
                {t('SitusPublik.tanyaJawab.moreTitle')}
            </h2>
            {rows.length === 0 ? (
                <p className="mt-2 text-muted-foreground">{t('SitusPublik.tanyaJawab.noContact')}</p>
            ) : (
                <>
                    <p className="mt-2 text-muted-foreground">{t('SitusPublik.tanyaJawab.moreText')}</p>
                    <ul className="mt-4 grid gap-4 sm:grid-cols-2">
                        {rows.map((row) => (
                            <li key={row.icon} className="flex items-start gap-3">
                                <Icon name={row.icon} className="mt-0.5 size-5 shrink-0 text-primary" />
                                <div className="min-w-0">
                                    <p className="text-sm text-muted-foreground">{row.label}</p>
                                    {row.href ? (
                                        <a
                                            href={row.href}
                                            className="font-medium break-words text-primary underline-offset-4 hover:underline"
                                            {...(row.external ? { target: '_blank', rel: 'noopener noreferrer' } : {})}
                                        >
                                            <bdi dir={row.ltr ? 'ltr' : undefined}>{row.value}</bdi>
                                            {row.external && (
                                                <span className="sr-only"> {t('SitusPublik.common.opensNewTab')}</span>
                                            )}
                                        </a>
                                    ) : (
                                        <p className="font-medium break-words whitespace-pre-line">
                                            <bdi>{row.value}</bdi>
                                        </p>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                </>
            )}
        </section>
    );
}
