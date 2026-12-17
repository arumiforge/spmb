import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { SettingsSections } from '@/components/admin/SettingsSection';
import AdminLayout from '@/layouts/AdminLayout';
import type { PageProps } from '@/types';

import { ListEditor } from './pengaturan-wawancara/ListEditor';
import type { InterviewList, ListLimits } from './pengaturan-wawancara/rows';

export type PengaturanWawancaraProps = PageProps<{
    lists: InterviewList[];
    /** The list the flashed `errors` belong to. */
    errorList: string | null;
    limits: ListLimits;
    links: { action: string };
}>;

/**
 * Pengaturan → Wawancara (/admin/pengaturan/wawancara, pengaturan.pendaftaran, D-126): the choices of the parent
 * interview, Pekerjaan, Pendidikan and Rentang penghasilan (with lower and upper amounts), each edited and saved
 * on its own. Checked in the browser, then again by Services\InterviewLists.
 */
export default function PengaturanWawancara() {
    const { lists, errorList, limits, links, errors } = usePage<PengaturanWawancaraProps>().props;

    return (
        <SettingsSections rail={lists.map((list) => ({ id: `daftar-${list.key}`, label: list.title }))}>
            {lists.map((list) => (
                <ListEditor
                    key={list.key}
                    list={list}
                    limits={limits}
                    action={links.action}
                    serverErrors={errorList === list.key ? (errors ?? {}) : {}}
                />
            ))}
        </SettingsSections>
    );
}

PengaturanWawancara.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
