import { shellText } from '@/components/admin/text';
import type { TFunction } from '@/lib/i18n';
import { isCurrent, localized } from '@/lib/route';
import type { SharedProps } from '@/types';

import type { SiteChrome } from './types';

/**
 * The chrome of a public page when the server sends no `site` prop (before the website module exists): home
 * and guide in the menu, the school tagline, no contact details. Built from the shared props only.
 */
export function defaultChrome(props: SharedProps, url: string, t: TFunction): SiteChrome {
    const home = localized(props.urls.home, props.locale);
    // The guide is Indonesian only for now (/panduan); the server decides its URL.
    const guide = props.urls.guide || null;

    return {
        nav: [
            { label: t.or('App.home', 'Beranda'), url: home, icon: 'home-01', active: isCurrent(home, url) },
            ...(guide
                ? [
                      {
                          label: t.or('App.guide', 'Panduan'),
                          url: guide,
                          icon: 'book-open-01' as const,
                          active: isCurrent(guide, url),
                      },
                  ]
                : []),
        ],
        register: null,
        logoWide: null,
        motto: '',
        tagline: props.school.tagline || t.or('App.defaultTagline', 'Penerimaan Murid Baru'),
        social: [],
        contact: { address: '', phone: '', phoneHref: '', whatsapp: '', whatsappUrl: '', email: '' },
        footerLinks: [],
        footerText: '',
        year: new Date().getFullYear(),
        developedBy: shellText.developedBy,
        partner: null,
        ticker: null,
        popup: null,
        visitors: null,
    };
}
