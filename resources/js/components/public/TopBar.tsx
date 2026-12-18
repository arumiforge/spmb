import { usePage } from '@inertiajs/react';

import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { LanguageSwitcher } from './LanguageSwitcher';
import { SocialLinks } from './SocialLinks';
import type { SiteChrome } from './types';

/**
 * Thin bar above the navbar (from md): social media (or the slogan), languages, phone, e-mail and staff sign-in.
 * On phones the same links sit in the menu sheet.
 */
export function TopBar({ site }: { site: SiteChrome }) {
    const { urls } = usePage<SharedProps>().props;
    const t = useT();
    const { phone, phoneHref, email } = site.contact;

    return (
        <div className="hidden bg-primary text-primary-foreground md:block print:hidden">
            <div className="mx-auto flex h-10 max-w-7xl items-center gap-4 px-4 text-sm sm:px-6">
                {site.social.length > 0 ? (
                    <SocialLinks
                        links={site.social}
                        label={t('App.socialLabel')}
                        className="gap-0"
                        linkClassName="size-9 text-primary-foreground/85 hover:text-primary-foreground [&_svg]:size-4"
                    />
                ) : (
                    <p className="truncate text-primary-foreground/85">
                        <bdi>{site.motto || site.tagline}</bdi>
                    </p>
                )}
                <div className="ms-auto flex items-center gap-4">
                    <LanguageSwitcher variant="bar" />
                    {phone && (
                        <a
                            href={phoneHref}
                            className="hidden items-center gap-1.5 text-primary-foreground/85 hover:text-primary-foreground lg:inline-flex"
                        >
                            <Icon name="call" className="size-4" />
                            <span dir="ltr">{phone}</span>
                        </a>
                    )}
                    {email && (
                        <a
                            href={`mailto:${email}`}
                            className="hidden items-center gap-1.5 text-primary-foreground/85 hover:text-primary-foreground lg:inline-flex"
                        >
                            <Icon name="mail-01" className="size-4" />
                            {email}
                        </a>
                    )}
                    <a href={urls.login} className="inline-flex items-center gap-1.5 font-medium hover:underline">
                        <Icon name="login-01" className="size-4" flipRtl />
                        {t('App.staffLogin')}
                    </a>
                </div>
            </div>
        </div>
    );
}
