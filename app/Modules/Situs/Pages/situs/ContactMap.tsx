import type { ReactNode } from 'react';

import type { SiteChrome } from '@/components/public/types';
import { Button } from '@/components/ui/button';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { hasContact } from './logic';
import type { SchoolMap } from './types';

function ContactRow({ icon, label, children }: { icon: IconName; label: string; children: ReactNode }) {
    return (
        <li className="flex items-start gap-3 py-4 first:pt-0 last:pb-0">
            <Icon name={icon} className="mt-0.5 size-5 text-primary" />
            <div className="min-w-0">
                <p className="text-sm text-muted-foreground">{label}</p>
                <div className="font-medium break-words">{children}</div>
            </div>
        </li>
    );
}

const linkClass =
    'rounded-sm hover:text-primary hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none';

/**
 * "Lokasi dan kontak" (D-096): the contacts as one card with dividers, and beside it from lg one map card
 * (lazy iframe, caption, "Buka petunjuk arah"). On phones the map follows the contacts. Renders nothing
 * without any contact and map.
 */
export function ContactMap({ contact, map }: { contact: SiteChrome['contact']; map: SchoolMap }) {
    const t = useT();
    const contacts = hasContact(contact);

    if (!contacts && !map.embedUrl) {
        return null;
    }

    return (
        <div className={map.embedUrl && contacts ? 'grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]' : 'grid'}>
            {contacts && (
                <div className="rounded-xl border bg-card p-5 text-card-foreground shadow-xs sm:p-6">
                    <ul className="divide-y" data-testid="contact-list">
                        {contact.address && (
                            <ContactRow icon="location-01" label={t('SitusPublik.home.address')}>
                                <bdi className="whitespace-pre-line">{contact.address}</bdi>
                            </ContactRow>
                        )}
                        {contact.phone && (
                            <ContactRow icon="call" label={t('SitusPublik.home.phone')}>
                                <a href={contact.phoneHref} className={linkClass}>
                                    <span dir="ltr">{contact.phone}</span>
                                </a>
                            </ContactRow>
                        )}
                        {contact.whatsapp && (
                            <ContactRow icon="whatsapp" label={t('SitusPublik.home.whatsapp')}>
                                <a href={contact.whatsappUrl} target="_blank" rel="noopener" className={linkClass}>
                                    <span dir="ltr">{contact.whatsapp}</span>
                                    <span className="sr-only"> {t('SitusPublik.common.opensNewTab')}</span>
                                </a>
                            </ContactRow>
                        )}
                        {contact.email && (
                            <ContactRow icon="mail-01" label={t('SitusPublik.home.email')}>
                                <a href={`mailto:${contact.email}`} className={linkClass}>
                                    <span dir="ltr">{contact.email}</span>
                                </a>
                            </ContactRow>
                        )}
                    </ul>
                </div>
            )}
            {map.embedUrl && (
                <figure
                    data-testid="map-card"
                    className="flex flex-col overflow-hidden rounded-xl border bg-card text-card-foreground shadow-xs"
                >
                    <iframe
                        src={map.embedUrl}
                        title={map.title}
                        loading="lazy"
                        referrerPolicy="strict-origin-when-cross-origin"
                        allowFullScreen
                        className="aspect-[4/3] w-full border-0 sm:aspect-[16/9] lg:aspect-auto lg:min-h-80 lg:flex-1"
                    />
                    <figcaption className="flex flex-col gap-3 border-t p-4 sm:flex-row sm:items-center sm:justify-between">
                        <span className="flex items-center gap-2 text-sm font-medium">
                            <Icon name="location-01" className="size-4 text-primary" />
                            {map.title}
                        </span>
                        {map.directionsUrl && (
                            <Button asChild variant="outline">
                                <a href={map.directionsUrl} target="_blank" rel="noopener" data-testid="map-directions">
                                    <Icon name="arrow-right-01-round" flipRtl />
                                    {t('SitusPublik.home.directions')}
                                    <span className="sr-only"> {t('SitusPublik.common.opensNewTab')}</span>
                                </a>
                            </Button>
                        )}
                    </figcaption>
                </figure>
            )}
        </div>
    );
}
