import { usePage } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

import { LanguageSwitcher } from './LanguageSwitcher';
import { SchoolBrand } from './SchoolBrand';
import { SocialLinks } from './SocialLinks';
import { ThemeToggle } from './ThemeToggle';
import type { SiteChrome } from './types';

/**
 * Sticky navbar of the public site (shadcn studio navbar-component, adapted): brand, menu links, theme and the
 * "Daftar" button. Below lg the links move into a sheet from the end side (D-137: phones follow the web).
 */
export function SiteHeader({ site }: { site: SiteChrome }) {
    const t = useT();

    return (
        <header className="sticky top-0 z-40 border-b bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/80 print:static">
            <div className="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3 sm:px-6">
                <SchoolBrand site={site} className="me-auto lg:me-0" />

                <nav aria-label={t('App.publicNavLabel')} className="mx-auto hidden lg:block">
                    <ul className="flex items-center gap-1 font-medium">
                        {site.nav.map((item) => (
                            <li key={item.url}>
                                <a
                                    href={item.url}
                                    aria-current={item.active ? 'page' : undefined}
                                    className={cn(
                                        'inline-flex h-9 items-center rounded-md px-3 text-sm transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                                        item.active ? 'text-primary' : 'text-muted-foreground',
                                    )}
                                >
                                    {item.label}
                                </a>
                            </li>
                        ))}
                    </ul>
                </nav>

                <div className="flex items-center gap-1 sm:gap-2">
                    <ThemeToggle />
                    {site.register && (
                        <Button asChild className="max-sm:h-9 max-sm:px-3">
                            <a href={site.register.url}>
                                <Icon name="user-add-01" />
                                {site.register.label}
                            </a>
                        </Button>
                    )}
                    <MenuSheet site={site} />
                </div>
            </div>
        </header>
    );
}

function MenuSheet({ site }: { site: SiteChrome }) {
    const { urls } = usePage<SharedProps>().props;
    const t = useT();
    const { phone, phoneHref, email } = site.contact;

    return (
        <Sheet>
            <SheetTrigger asChild>
                <Button type="button" variant="outline" size="icon" className="lg:hidden">
                    <Icon name="menu-01" className="size-5" />
                    <span className="sr-only">{t('App.openMenu')}</span>
                </Button>
            </SheetTrigger>
            <SheetContent
                side="end"
                closeLabel={t('App.closeMenu')}
                className="w-80 max-w-[85vw] gap-0 overflow-y-auto"
            >
                <SheetHeader className="border-b">
                    <SheetTitle>{t('App.menu')}</SheetTitle>
                    <SheetDescription className="sr-only">{t('App.publicNavLabel')}</SheetDescription>
                </SheetHeader>
                <nav aria-label={t('App.publicNavLabel')} className="p-2">
                    <ul className="space-y-1 font-medium">
                        {site.nav.map((item) => (
                            <li key={item.url}>
                                <a
                                    href={item.url}
                                    aria-current={item.active ? 'page' : undefined}
                                    className={cn(
                                        'flex min-h-11 items-center gap-3 rounded-md px-3 hover:bg-accent',
                                        item.active && 'bg-accent text-primary',
                                    )}
                                >
                                    <Icon name={item.icon} className="size-5" />
                                    {item.label}
                                </a>
                            </li>
                        ))}
                    </ul>
                </nav>
                <LanguageSwitcher variant="menu" className="border-t px-4 py-3" />
                <div className="mt-auto space-y-1 border-t p-4 text-sm text-muted-foreground">
                    {phone && (
                        <a href={phoneHref} className="flex min-h-9 items-center gap-2 hover:text-foreground">
                            <Icon name="call" className="size-4" />
                            <span dir="ltr">{phone}</span>
                        </a>
                    )}
                    {email && (
                        <a
                            href={`mailto:${email}`}
                            className="flex min-h-9 items-center gap-2 break-all hover:text-foreground"
                        >
                            <Icon name="mail-01" className="size-4" />
                            {email}
                        </a>
                    )}
                    <a
                        href={urls.login}
                        className="flex min-h-9 items-center gap-2 font-medium text-primary hover:underline"
                    >
                        <Icon name="login-01" className="size-4" flipRtl />
                        {t('App.staffLogin')}
                    </a>
                    <SocialLinks
                        links={site.social}
                        label={t('App.socialLabel')}
                        className="pt-2"
                        linkClassName="size-11 hover:bg-accent hover:text-foreground"
                    />
                </div>
            </SheetContent>
        </Sheet>
    );
}
