import { router } from '@inertiajs/react';

import { useConfirm } from '@/components/spmb';
import { useT } from '@/lib/i18n';

import type { SchoolRow } from './types';

/** Asks before hiding a school from the registration form, then posts (activating needs no question). */
export function useToggleSchool() {
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const toggle = async (school: SchoolRow) => {
        if (school.active) {
            const ok = await confirm({
                title: t('Referensi.deactivateAsk', [school.name]),
                description: t('Referensi.statusInactive'),
                confirmLabel: t('Referensi.deactivate'),
                cancelLabel: t('Referensi.cancel'),
                tone: 'destructive',
            });
            if (!ok) {
                return;
            }
        }
        router.post(school.links.toggle, {}, { preserveScroll: true });
    };

    return { toggle, dialog };
}
