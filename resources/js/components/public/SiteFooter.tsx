import { usePage } from '@inertiajs/react';

import { Separator } from '@/components/ui/separator';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { LanguageSwitcher } from './LanguageSwitcher';
import { SocialLinks } from './SocialLinks';
import type { SiteChrome } from './types';

/**
 * Footer of the public site (shadcn studio footer-component, adapted): school and slogan with social media,
 * contact, the editable "Tautan" list (Website → Tautan bawah website), the parent organisation, then the
 * copyright line, languages and the developer credit.
 */
export function SiteFooter({ site }: { site: SiteChrome }) {
    const { school } = usePage<SharedProps>().props;
    const t = useT();
    const { address, phone, phoneHref, whatsapp, whatsappUrl, email } = site.contact;
    const hasContact = Boolean(address || phone || whatsapp || email);

    return (
        // Below the screen on load, so its layout (and the Arabic font for the language links) waits until it comes
        // near (content-visibility); the estimated height keeps the scroll bar steady.
        <footer className="border-t bg-muted/40 [contain-intrinsic-size:auto_32rem] [content-visibility:auto] print:[content-visibility:visible]">
            <div className="mx-auto grid max-w-7xl gap-8 px-4 py-10 text-sm sm:px-6 md:grid-cols-2 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1.2fr)_minmax(0,0.8fr)_auto] lg:gap-10">
                <div>
                    <div className="mb-3 flex items-center gap-3">
                        {school.logo && (
                            <img src={school.logo} alt="" loading="lazy" className="size-12 shrink-0 object-contain" />
                        )}
                        <p className="text-base font-semibold">{school.name}</p>
                    </div>
                    {site.motto && (
                        <p className="text-muted-foreground italic">
                            <bdi>{site.motto}</bdi>
                        </p>
                    )}
                    <SocialLinks
                        links={site.social}
                        label={t('App.socialLabel')}
                        className="-ms-2.5 mt-4"
                        linkClassName="size-11 text-muted-foreground hover:text-primary"
                    />
                </div>

                {hasContact && (
                    <div>
                        <h2 className="mb-3 font-semibold">{t('App.contactTitle')}</h2>
                        <ul className="space-y-2 text-muted-foreground">
                            {address && (
                                <li className="flex gap-2">
                                    <Icon name="location-01" className="mt-0.5 size-4" />
                                    <bdi className="whitespace-pre-line">{address}</bdi>
                                </li>
                            )}
                            {phone && (
                                <li>
                                    <a
                                        href={phoneHref}
                                        className="flex min-h-6 items-center gap-2 hover:text-foreground hover:underline"
                                    >
                                        <Icon name="call" className="size-4" />
                                        <span dir="ltr">{phone}</span>
                                    </a>
                                </li>
                            )}
                            {whatsapp && (
                                <li>
                                    <a
                                        href={whatsappUrl}
                                        target="_blank"
                                        rel="noopener"
                                        className="flex min-h-6 items-center gap-2 hover:text-foreground hover:underline"
                                    >
                                        <Icon name="whatsapp" className="size-4" />
                                        <span dir="ltr">{whatsapp}</span>
                                    </a>
                                </li>
                            )}
                            {email && (
                                <li>
                                    <a
                                        href={`mailto:${email}`}
                                        className="flex min-h-6 items-center gap-2 break-all hover:text-foreground hover:underline"
                                    >
                                        <Icon name="mail-01" className="size-4" />
                                        {email}
                                    </a>
                                </li>
                            )}
                        </ul>
                    </div>
                )}

                {site.footerLinks.length > 0 && (
                    <div>
                        <h2 className="mb-3 font-semibold">{t('App.footerLinks')}</h2>
                        <ul className="space-y-2 text-muted-foreground">
                            {site.footerLinks.map((link) => (
                                <li key={link.href}>
                                    <a
                                        href={link.href}
                                        target={link.external ? '_blank' : undefined}
                                        rel={link.external ? 'noopener' : undefined}
                                        className="inline-flex min-h-6 items-center gap-1 hover:text-foreground hover:underline"
                                    >
                                        {link.label}
                                        {link.external && (
                                            <>
                                                <Icon name="link-01" className="size-3.5" />
                                                <span className="sr-only">{t('App.opensNewTab')}</span>
                                            </>
                                        )}
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}

                {site.partner && (
                    <div className="flex items-center gap-3 md:col-span-2 lg:col-span-1 lg:flex-col lg:items-end lg:text-end">
                        {site.partner.logo && (
                            <img
                                src={site.partner.logo}
                                alt={site.partner.name ? `Logo ${site.partner.name}` : ''}
                                loading="lazy"
                                className="h-14 w-auto max-w-36 shrink-0 object-contain"
                            />
                        )}
                        <p className="text-muted-foreground">
                            {t('App.partnerLabel')}
                            {site.partner.name && (
                                <>
                                    <br />
                                    <span className="font-medium text-foreground">{site.partner.name}</span>
                                </>
                            )}
                        </p>
                    </div>
                )}
            </div>
            {site.visitors && (
                <p className="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-1.5 gap-y-0.5 px-4 pb-4 text-xs text-muted-foreground sm:px-6">
                    <Icon name="chart-line-data-01" className="size-3.5 shrink-0" />
                    <span>
                        {site.visitors.labels.today}{' '}
                        <strong className="font-semibold text-foreground tabular-nums">{site.visitors.today}</strong>
                    </span>
                    <span aria-hidden="true">·</span>
                    <span>
                        {site.visitors.labels.month}{' '}
                        <strong className="font-semibold text-foreground tabular-nums">{site.visitors.month}</strong>
                    </span>
                    <span aria-hidden="true">·</span>
                    <span>
                        {site.visitors.labels.total}{' '}
                        <strong className="font-semibold text-foreground tabular-nums">{site.visitors.total}</strong>
                    </span>
                </p>
            )}
            <Separator />
            <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-4 text-center text-xs text-muted-foreground sm:flex-row sm:px-6 sm:text-start">
                <p>{site.footerText || `© ${site.year} ${school.name}. ${t('App.footerRights')}`}</p>
                <LanguageSwitcher variant="footer" />
                <p lang="en" dir="ltr">
                    {site.developedBy}
                </p>
            </div>
        </footer>
    );
}
