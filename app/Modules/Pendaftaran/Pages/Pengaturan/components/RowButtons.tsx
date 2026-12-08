import { router } from '@inertiajs/react';

import { useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

/** Up/down buttons that post `direction` to the row's move address. */
export function MoveButtons({
    url,
    label,
    first,
    last,
}: {
    url: string;
    label: string;
    first: boolean;
    last: boolean;
}) {
    const t = useT();
    const move = (direction: 'up' | 'down') =>
        router.post(url, { direction }, { preserveScroll: true, forceFormData: true });

    return (
        <div className="flex gap-1">
            <Button
                type="button"
                variant="ghost"
                size="icon-sm"
                disabled={first}
                onClick={() => move('up')}
                aria-label={t('Pendaftaran.moveUp', [label])}
            >
                <Icon name="arrow-up-01-round" />
            </Button>
            <Button
                type="button"
                variant="ghost"
                size="icon-sm"
                disabled={last}
                onClick={() => move('down')}
                aria-label={t('Pendaftaran.moveDown', [label])}
            >
                <Icon name="arrow-down-01-round" />
            </Button>
        </div>
    );
}

/** "Ubah" and, when allowed, "Hapus" (asks first, then posts to the delete address). */
export function EditDeleteButtons({
    onEdit,
    deleteUrl,
    deletable,
    confirmTitle,
    confirmText,
    name,
}: {
    onEdit: () => void;
    deleteUrl: string;
    deletable: boolean;
    confirmTitle: string;
    confirmText: string;
    name: string;
}) {
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const remove = async () => {
        const ok = await confirm({
            title: confirmTitle,
            description: confirmText,
            confirmLabel: t('Pendaftaran.delete'),
            cancelLabel: t('Pendaftaran.cancel'),
            tone: 'destructive',
        });
        if (ok) {
            router.post(deleteUrl, {}, { preserveScroll: true, forceFormData: true });
        }
    };

    return (
        <div className="flex flex-wrap justify-end gap-1">
            <Button type="button" variant="ghost" size="sm" onClick={onEdit}>
                <Icon name="edit-02" />
                {t('Pendaftaran.edit')}
                <span className="sr-only">{` ${name}`}</span>
            </Button>
            {deletable && (
                <Button type="button" variant="ghost" size="sm" className="text-destructive" onClick={remove}>
                    <Icon name="delete-02" />
                    {t('Pendaftaran.delete')}
                    <span className="sr-only">{` ${name}`}</span>
                </Button>
            )}
            {dialog}
        </div>
    );
}
