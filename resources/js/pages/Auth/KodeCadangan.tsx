import { Link } from '@inertiajs/react';

import { Notice } from '@/components/admin/Notice';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AuthLayout from '@/layouts/AuthLayout';
import { useT } from '@/lib/i18n';

export interface KodeCadanganProps {
    /** The recovery codes; shown only on this one visit, right after two-step verification was turned on. */
    codes: string[];
    urls: { done: string };
}

export default function KodeCadangan({ codes, urls }: KodeCadanganProps) {
    const t = useT();
    const title = t('Akun.tfCodesTitle');

    return (
        <AuthLayout title={title}>
            <div className="flex flex-col gap-1.5">
                <h1 className="text-2xl font-semibold">{title}</h1>
                <p className="text-muted-foreground">{t('Akun.tfCodesIntro')}</p>
            </div>

            <Notice tone="warning">{t('Akun.tfCodesWarning')}</Notice>

            <ul
                aria-label={title}
                data-testid="recovery-codes"
                className="grid grid-cols-1 gap-2 rounded-lg border bg-muted/40 p-4 font-mono text-base sm:grid-cols-2"
            >
                {codes.map((code) => (
                    <li key={code} className="text-center tracking-wider select-all">
                        {code}
                    </li>
                ))}
            </ul>

            <div className="flex flex-col gap-2 sm:flex-row">
                <Button type="button" variant="outline" className="sm:flex-1" onClick={() => window.print()}>
                    <Icon name="printer" className="size-5" />
                    {t('Akun.tfCodesPrint')}
                </Button>
                <Button asChild size="lg" className="sm:flex-1">
                    <Link href={urls.done}>{t('Akun.tfCodesDone')}</Link>
                </Button>
            </div>
        </AuthLayout>
    );
}
