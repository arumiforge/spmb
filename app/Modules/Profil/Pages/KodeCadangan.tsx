import { router, usePage } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';
import { toast } from 'sonner';

import { Notice } from '@/components/admin/Notice';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { codesText } from './profil-text';

type KodeCadanganProps = PageProps<{ codes: string[]; done: string }>;

/**
 * New backup codes, shown once: the server forgets them after this answer, and the page wipes them from the
 * browser history so the back button cannot show them again.
 */
export default function KodeCadangan() {
    const { codes: fromServer, done } = usePage<KodeCadanganProps>().props;
    const t = useT();
    const [codes] = useState(fromServer);

    useEffect(() => {
        router.replaceProp('codes', []);
    }, []);

    const copy = async () => {
        await navigator.clipboard?.writeText(codesText(codes));
        toast.success(t('Profil.codesCopied'));
    };

    if (codes.length === 0) {
        return (
            <Notice tone="info">
                <p className="font-medium">{t('Profil.codesGoneTitle')}</p>
                <p>{t('Akun.tfCodesGone')}</p>
                <a href={done} className="mt-2 inline-block font-medium underline-offset-4 hover:underline">
                    {t('Akun.tfTitle')}
                </a>
            </Notice>
        );
    }

    return (
        <Card>
            <CardContent className="flex flex-col gap-5">
                <Notice tone="warning">{t('Akun.tfCodesWarning')}</Notice>
                <ul className="grid grid-cols-1 gap-2 sm:grid-cols-2" aria-label={t('Profil.codesListLabel')}>
                    {codes.map((code) => (
                        <li
                            key={code}
                            className="rounded-md bg-muted px-4 py-2.5 text-center font-mono text-lg tracking-wider"
                        >
                            {code}
                        </li>
                    ))}
                </ul>
                <div className="flex flex-wrap gap-3 print:hidden">
                    <Button type="button" variant="outline" onClick={() => window.print()}>
                        <Icon name="printer" />
                        {t('Akun.tfCodesPrint')}
                    </Button>
                    <Button type="button" variant="outline" onClick={copy}>
                        <Icon name="copy-01" />
                        {t('App.copy')}
                    </Button>
                    <Button asChild>
                        <a href={done}>
                            <Icon name="tick-02" />
                            {t('Akun.tfCodesDone')}
                        </a>
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

KodeCadangan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
