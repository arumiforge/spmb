import { screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import { renderPage } from '@/test/inertia';

import PlatformAksesDukungan, { type PlatformAksesDukunganProps } from './AksesDukungan';

const t = {
    Dukungan: {
        platform: {
            colSchool: 'Sekolah',
            enter: 'Masuk',
            empty: 'Belum ada sekolah yang menyalakan akses dukungan.',
        },
    },
};

async function renderWith(props: PlatformAksesDukunganProps) {
    await renderPage(
        'Platform/AksesDukungan',
        PlatformAksesDukungan as never,
        { ...sharedProps({ t }), title: 'Akses dukungan', ...props },
        '/akses-dukungan',
    );
}

describe('Platform/AksesDukungan', () => {
    it('lists the schools with active support access and a button to enter each', async () => {
        await renderWith({
            timezone: 'Asia/Jakarta',
            grants: [
                {
                    id: 4,
                    schoolName: 'Sekolah Uji',
                    until: '2027-01-03T03:30:00+00:00',
                    role: 'panitia',
                    roleLabel: 'Panitia',
                },
            ],
        });

        expect(screen.getByText('Sekolah Uji')).toBeInTheDocument();
        expect(within(screen.getByRole('table')).getByText('Panitia')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Masuk: Sekolah Uji' })).toBeEnabled();
    });

    it('says so when no school allows support access', async () => {
        await renderWith({ timezone: 'Asia/Jakarta', grants: [] });

        expect(screen.getByText('Belum ada sekolah yang menyalakan akses dukungan.')).toBeInTheDocument();
        expect(screen.queryByRole('table')).not.toBeInTheDocument();
    });
});
