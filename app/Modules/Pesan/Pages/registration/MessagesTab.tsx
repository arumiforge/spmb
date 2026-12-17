import { EmptyState } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { MessageStatus } from '../riwayat/MessageStatus';
import { MessageTimes } from '../riwayat/MessageTimes';
import { RetryButton } from '../riwayat/RetryButton';
import type { RegistrationMessages } from './types';

/**
 * Pesan tab of a registration (overhaul stage 14): every WhatsApp message to this child's parent, newest first,
 * with its state, a "Kirim ulang" button on a failed one (back to this tab) and "Kirim pesan ke anak ini".
 */
export function MessagesTab({ messages }: { messages: RegistrationMessages }) {
    const t = useT();

    const sendButton = messages.links.send ? (
        <Button asChild>
            <a href={messages.links.send}>
                <Icon name="whatsapp" />
                {t('Pesan.tabSend')}
            </a>
        </Button>
    ) : undefined;

    return (
        <Card className="py-0">
            <CardContent className="flex flex-col gap-0 px-0">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b px-6 py-4">
                    <p className="text-sm text-muted-foreground">{t('Pesan.tabIntro')}</p>
                    {messages.items.length > 0 && sendButton}
                </div>
                {messages.items.length === 0 ? (
                    <EmptyState compact icon="message-multiple-01" title={t('Pesan.tabEmpty')} action={sendButton} />
                ) : (
                    <ol className="flex flex-col divide-y" data-slot="registration-messages">
                        {messages.items.map((row) => (
                            <li key={row.id} className="flex flex-col gap-2 px-6 py-4 text-sm">
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div className="flex min-w-0 flex-col gap-0.5">
                                        <p className="font-semibold break-words">{row.template}</p>
                                        <p className="text-xs text-muted-foreground">
                                            {row.createdAt} · <span className="font-mono">{row.phone}</span>
                                        </p>
                                    </div>
                                    <MessageStatus status={row.status} label={row.statusLabel} />
                                </div>
                                <MessageTimes row={row} />
                                {row.error && <p className="text-muted-foreground">{row.error}</p>}
                                <div className="flex flex-wrap gap-2">
                                    {messages.connected && <RetryButton row={row} extra={{ dari: 'pendaftar' }} />}
                                    {row.batchUrl && (
                                        <Button asChild size="sm" variant="ghost">
                                            <a href={row.batchUrl}>
                                                <Icon name="view" />
                                                {t('Pesan.tabHistory')}
                                            </a>
                                        </Button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ol>
                )}
            </CardContent>
        </Card>
    );
}
