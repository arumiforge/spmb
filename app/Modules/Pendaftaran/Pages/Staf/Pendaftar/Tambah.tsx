import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { EmptyState } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { BackupForm } from './tambah/BackupForm';
import type { TambahProps } from './tambah/types';

/**
 * Tambah pendaftar (pendaftar.create, D-254): the backup form staff fill in for a family at school. The online switch
 * and the online quota do not stop staff; when registration is closed for staff too (no open wave, a full wave, the
 * plan's limit), the reason shows instead of the form.
 */
export default function Tambah() {
    const props = usePage<SharedProps & TambahProps>().props;
    const t = useT();
    const { availability } = props;

    if (!availability.open) {
        return (
            <EmptyState
                icon="user-block-01"
                title={t('PendaftaranStafCadangan.ui.closed.title')}
                description={[availability.message, availability.next_opening].filter(Boolean).join(' ')}
                action={
                    <Button variant="outline" asChild>
                        <Link href={props.list_url}>{t('PendaftaranStafCadangan.ui.closed.back')}</Link>
                    </Button>
                }
                data-testid="tambah-closed"
            />
        );
    }

    return (
        <BackupForm
            steps={props.steps}
            documents={props.documents}
            classes={props.classes}
            method_question={props.method_question}
            methods={props.methods}
            action={props.action}
            list_url={props.list_url}
        />
    );
}

Tambah.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
