import { Head, usePage } from '@inertiajs/react';
import { useEffect, type ReactNode } from 'react';

import { Toaster } from '@/components/spmb/Toaster';
import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import { useDocumentLanguage } from '@/lib/locale';
import { forceLight } from '@/lib/theme';
import type { SharedProps } from '@/types';

type AuthLayoutProps = {
    children: ReactNode;
    title: string;
    /** Optional picture beside the card from md up; a neutral placeholder until stage art arrives. */
    art?: ReactNode;
};

/**
 * Sign-in shell (shadcn studio login-page / two-factor-authentication): school logo and name, a centred
 * card, and an art slot. Always light (sign-in pages do not follow the dashboard's dark choice).
 * Used by wrapping, not as a persistent layout: each auth page passes its own title.
 */
export default function AuthLayout({ children, title, art }: AuthLayoutProps) {
    // `logoWide`: the wide school logo, sent by the sign-in pages when one is uploaded (white label).
    const { school, urls, logoWide } = usePage<SharedProps & { logoWide?: string | null }>().props;

    useDocumentLanguage();
    useEffect(() => forceLight(), []);

    return (
        <div className="grid min-h-svh bg-muted/40 md:grid-cols-2">
            <Head title={title} />
            <div className="flex flex-col items-center justify-center gap-6 px-4 py-10 sm:px-6">
                <a href={urls.home} className="flex items-center gap-3 text-foreground">
                    {logoWide ? (
                        <img src={logoWide} alt={school.name} className="h-12 w-auto max-w-72 object-contain" />
                    ) : school.logo ? (
                        <img src={school.logo} alt="" className="size-12 object-contain" />
                    ) : (
                        <Icon name="school" className="size-10 text-primary" />
                    )}
                    {!logoWide && (
                        <span className="flex flex-col leading-tight">
                            <span className="text-lg font-semibold">{school.name}</span>
                            {school.tagline && <span className="text-sm text-muted-foreground">{school.tagline}</span>}
                        </span>
                    )}
                </a>
                <Card className="w-full max-w-md">
                    <CardContent className="flex flex-col gap-6">{children}</CardContent>
                </Card>
            </div>
            <div className="hidden items-center justify-center bg-muted p-10 md:flex" data-slot="auth-art">
                {art ?? (
                    <div
                        aria-hidden="true"
                        className="grid aspect-square w-full max-w-md place-items-center rounded-2xl border bg-background/60"
                    >
                        <Icon name="square-lock-02:rounded-bulk" className="size-24 text-primary/70" />
                    </div>
                )}
            </div>
            <Toaster />
        </div>
    );
}
