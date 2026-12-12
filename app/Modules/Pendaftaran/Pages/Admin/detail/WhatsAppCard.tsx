import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { WhatsAppButtons } from './types';

/** Buttons that open WhatsApp with a ready message for the contact number (D-125 step 1). */
export function WhatsAppCard({ whatsapp }: { whatsapp: WhatsAppButtons | null }) {
    const t = useT();

    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle>
                    <h2 className="flex items-center gap-2">
                        <Icon name="whatsapp" className="size-5" />
                        {t('Pendaftar.whatsapp.title')}
                    </h2>
                </CardTitle>
                <CardDescription>
                    {whatsapp ? t('Pendaftar.whatsapp.text', [whatsapp.phone]) : t('Pendaftar.whatsapp.noNumber')}
                </CardDescription>
            </CardHeader>
            {whatsapp && (
                <CardContent className="flex flex-wrap gap-2">
                    {whatsapp.links.map((link) => (
                        <Button key={link.key} variant="outline" asChild>
                            <a href={link.url} target="_blank" rel="noopener noreferrer" data-whatsapp={link.key}>
                                <Icon name="whatsapp" />
                                {link.label}
                            </a>
                        </Button>
                    ))}
                </CardContent>
            )}
        </Card>
    );
}
