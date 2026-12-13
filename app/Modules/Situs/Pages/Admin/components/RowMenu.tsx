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

export interface RowMenuToggle {
    label: string;
    icon: IconName;
    url: string;
    data: Record<string, string>;
}

/**
 * The row menu of the Website lists: edit, show/hide (or another one-click action) and delete after a
 * confirmation. Actions post and come back with a flash message.
 */
export function RowMenu({
    name,
    onEdit,
    toggle,
    deleteUrl,
    deleteTitle,
}: {
    /** Read by screen readers: "Pilihan untuk <name>". */
    name: string;
    onEdit: () => void;
    toggle?: RowMenuToggle | null;
    deleteUrl: string;
    deleteTitle: string;
}) {
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const remove = async () => {
        const ok = await confirm({
            title: deleteTitle,
            confirmLabel: t('Situs.delete'),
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
                    <Button type="button" variant="ghost" size="icon-sm" aria-label={t('Situs.actionsFor', [name])}>
                        <Icon name="more-horizontal" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="min-w-44">
                    <DropdownMenuItem onSelect={onEdit}>
                        <Icon name="edit-02" />
                        {t('Situs.edit')}
                    </DropdownMenuItem>
                    {toggle && (
                        <DropdownMenuItem
                            onSelect={() => router.post(toggle.url, toggle.data, { preserveScroll: true })}
                        >
                            <Icon name={toggle.icon} />
                            {toggle.label}
                        </DropdownMenuItem>
                    )}
                    <DropdownMenuSeparator />
                    <DropdownMenuItem variant="destructive" onSelect={() => void remove()}>
                        <Icon name="delete-02" />
                        {t('Situs.delete')}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            {dialog}
        </>
    );
}
