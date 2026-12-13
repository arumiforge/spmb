import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { SchoolRow } from './types';
import { useToggleSchool } from './use-toggle-school';

/** Row menu of the school list: edit in the dialog, deactivate (after a question) or activate again. */
export function SchoolActions({ school, onEdit }: { school: SchoolRow; onEdit: () => void }) {
    const t = useT();
    const { toggle, dialog } = useToggleSchool();

    return (
        <>
            <DropdownMenu modal={false}>
                <DropdownMenuTrigger asChild>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-sm"
                        aria-label={t('Referensi.actionsFor', [school.name])}
                    >
                        <Icon name="more-horizontal" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="min-w-44">
                    <DropdownMenuItem onSelect={onEdit}>
                        <Icon name="edit-02" />
                        {t('Referensi.edit')}
                    </DropdownMenuItem>
                    <DropdownMenuItem onSelect={() => void toggle(school)}>
                        <Icon name={school.active ? 'toggle-on' : 'checkmark-circle-02'} />
                        {school.active ? t('Referensi.deactivate') : t('Referensi.activate')}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            {dialog}
        </>
    );
}
