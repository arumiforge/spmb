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

export interface RowMenuAction {
    label: string;
    icon: IconName;
    url: string;
    data?: Record<string, string>;
}

/**
 * The row menu of the Tanya Asisten lists: edit, one-click actions (switch on/off, test) and delete after a
 * confirmation. Actions post and come back with a flash message.
 */
export function RowMenu({
    name,
    onEdit,
    actions = [],
    deleteUrl,
    deleteTitle,
}: {
    /** Read by screen readers: "Pilihan untuk <name>". */
    name: string;
    onEdit: () => void;
    actions?: RowMenuAction[];
    deleteUrl: string;
    deleteTitle: string;
}) {
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const remove = async () => {
        const ok = await confirm({
            title: deleteTitle,
            confirmLabel: t('Asisten.delete'),
            cancelLabel: t('App.cancel'),
            tone: 'destructive',
        });
        if (ok) {
            router.post(deleteUrl, {}, { preserveScroll: true });
        }
    };

    return (
        <>
            <DropdownMenu modal={false}>
                <DropdownMenuTrigger asChild>
                    <Button type="button" variant="ghost" size="icon-sm" aria-label={t('Asisten.actionsFor', [name])}>
                        <Icon name="more-horizontal" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="min-w-44">
                    <DropdownMenuItem onSelect={onEdit}>
                        <Icon name="edit-02" />
                        {t('Asisten.edit')}
                    </DropdownMenuItem>
                    {actions.map((action) => (
                        <DropdownMenuItem
                            key={action.url}
                            onSelect={() => router.post(action.url, action.data ?? {}, { preserveScroll: true })}
                        >
                            <Icon name={action.icon} />
                            {action.label}
                        </DropdownMenuItem>
                    ))}
                    <DropdownMenuSeparator />
                    <DropdownMenuItem variant="destructive" onSelect={() => void remove()}>
                        <Icon name="delete-02" />
                        {t('Asisten.delete')}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            {dialog}
        </>
    );
}
