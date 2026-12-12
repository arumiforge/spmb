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
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

export interface RowActionsProps {
    /** Name read by screen readers ("Pilihan untuk Ruang 1"). */
    name: string;
    active: boolean;
    onEdit: () => void;
    toggleUrl: string;
    /** Labels of the (de)activate item. */
    activateLabel: string;
    deactivateLabel: string;
    /** Null hides "Hapus" (the row is in use). */
    deleteUrl: string | null;
    deleteTitle: string;
    deleteText?: string;
}

/**
 * The row menu of the schedule lists: edit, (de)activate and, when allowed, delete after a confirmation.
 * Actions post and come back with a flash message.
 */
export function RowActions({
    name,
    active,
    onEdit,
    toggleUrl,
    activateLabel,
    deactivateLabel,
    deleteUrl,
    deleteTitle,
    deleteText,
}: RowActionsProps) {
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const remove = async () => {
        if (!deleteUrl) {
            return;
        }
        const ok = await confirm({
            title: deleteTitle,
            description: deleteText,
            confirmLabel: t('TesJadwal.delete'),
            cancelLabel: t('TesJadwal.cancel'),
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
                    <Button type="button" variant="ghost" size="icon-sm" aria-label={t('TesJadwal.actionsFor', [name])}>
                        <Icon name="more-horizontal" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="min-w-44">
                    <DropdownMenuItem onSelect={onEdit}>
                        <Icon name="edit-02" />
                        {t('TesJadwal.edit')}
                    </DropdownMenuItem>
                    <DropdownMenuItem onSelect={() => router.post(toggleUrl, {}, { preserveScroll: true })}>
                        <Icon name={active ? 'toggle-on' : 'checkmark-circle-02'} />
                        {active ? deactivateLabel : activateLabel}
                    </DropdownMenuItem>
                    {deleteUrl && (
                        <>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem variant="destructive" onSelect={() => void remove()}>
                                <Icon name="delete-02" />
                                {t('TesJadwal.delete')}
                            </DropdownMenuItem>
                        </>
                    )}
                </DropdownMenuContent>
            </DropdownMenu>
            {dialog}
        </>
    );
}
