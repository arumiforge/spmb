import { defaultChrome } from '@/components/public/default-chrome';
import type { SiteChrome } from '@/components/public/types';
import type { TFunction } from '@/lib/i18n';
import { isCurrent, localized } from '@/lib/route';
import type { SharedProps } from '@/types';

/** Contact details of the platform (`platform.identity.*`), empty strings when not filled in yet. */
export interface LandingContact {
    name: string;
    email: string;
    phone: string;
    phoneHref: string;
}

/** Section anchors of the front page; Indonesian in every language, like the slugs (D-109). */
export const LANDING_SECTIONS = { features: 'fitur', join: 'cara-bergabung', contact: 'kontak' } as const;

/**
 * The chrome of the portal's front page (central host): the default public chrome with a menu of the page's own
 * sections, a "register your school" button that jumps to the contact section and the platform's contact details.
 * Built from props only, so it renders the same on the server (SSR) and in the browser.
 */
export function landingChrome(props: SharedProps, url: string, t: TFunction, contact: LandingContact): SiteChrome {
    const base = defaultChrome(props, url, t);
    const home = localized(props.urls.home, props.locale);
    const anchor = (section: keyof typeof LANDING_SECTIONS) => `#${LANDING_SECTIONS[section]}`;

    return {
        ...base,
        nav: [
            { label: t('PlatformLanding.nav.home'), url: home, icon: 'home-01', active: isCurrent(home, url) },
            { label: t('PlatformLanding.nav.features'), url: anchor('features'), icon: 'sparkles', active: false },
            { label: t('PlatformLanding.nav.join'), url: anchor('join'), icon: 'task-done-02', active: false },
            { label: t('PlatformLanding.nav.contact'), url: anchor('contact'), icon: 'mail-01', active: false },
        ],
        register: { label: t('PlatformLanding.nav.register'), url: anchor('contact') },
        tagline: t('PlatformLanding.hero.eyebrow'),
        contact: { ...base.contact, email: contact.email, phone: contact.phone, phoneHref: contact.phoneHref },
    };
}
