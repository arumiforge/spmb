import { router } from '@inertiajs/react';

import { useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

export interface RowAction {
    key: string;
    label: string;
    icon: IconName;
    /** Runs at once (e.g. open the edit form). */
    onSelect?: () => void;
    /** Asks first, then sends the request. */
    confirm?: { title: string; description: string; destructive?: boolean };
    visit?: { method: 'put' | 'delete'; url: string; data?: Record<string, string | number | boolean | null> };
    /** Shown after a line, in red. */
    destructive?: boolean;
}

/** Sends a change and waits until the page has the new data (the toast comes from the server's flash). */
function send(visit: NonNullable<RowAction['visit']>): Promise<void> {
    return new Promise((resolve) => {
        router.visit(visit.url, {
            method: visit.method,
            data: visit.data ?? {},
            preserveScroll: true,
            onFinish: () => resolve(),
        });
    });
}

/** "Pilihan" menu of one row: edit, switch on or off, make current, delete — the risky ones ask first. */
export function RowActions({ name, actions }: { name: string; actions: RowAction[] }) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const plain = actions.filter((action) => !action.destructive);
    const risky = actions.filter((action) => action.destructive);

    const run = async (action: RowAction) => {
        if (action.onSelect) {
            action.onSelect();
            return;
        }
        if (!action.visit) {
            return;
        }
        if (action.confirm) {
            const ok = await confirm({
                title: action.confirm.title,
                description: action.confirm.description,
                confirmLabel: action.label,
                cancelLabel: t('PengaturanPendaftaran.common.cancel'),
                tone: action.confirm.destructive ? 'destructive' : 'default',
            });
            if (!ok) {
                return;
            }
        }
        await send(action.visit);
    };

    const item = (action: RowAction) => (
        <DropdownMenuItem
            key={action.key}
            variant={action.destructive ? 'destructive' : 'default'}
            onSelect={() => void run(action)}
        >
            <Icon name={action.icon} aria-hidden />
            {action.label}
        </DropdownMenuItem>
    );

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        aria-label={t('PengaturanPendaftaran.common.actionsFor', { name })}
                    >
                        <Icon name="more-vertical" aria-hidden />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    {plain.map(item)}
                    {plain.length > 0 && risky.length > 0 && <DropdownMenuSeparator />}
                    {risky.map(item)}
                </DropdownMenuContent>
            </DropdownMenu>
            {dialog}
        </>
    );
}
