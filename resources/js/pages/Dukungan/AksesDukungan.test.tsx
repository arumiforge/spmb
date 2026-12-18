import { screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import { renderPage } from '@/test/inertia';

import AksesDukungan, { type AksesDukunganProps } from './AksesDukungan';

const t = {
    Dukungan: {
        school: {
            statusOn: 'Akses dukungan sedang aktif',
            statusOnDetail: 'Tim dukungan boleh masuk sampai {until} dengan peran {role}. Diaktifkan oleh {by}.',
            statusOff: 'Akses dukungan sedang mati',
            formTitle: 'Nyalakan akses dukungan',
            formEditTitle: 'Ubah akses dukungan',
            until: 'Berlaku sampai',
            role: 'Peran tim dukungan',
            start: 'Nyalakan akses',
            update: 'Simpan perubahan',
            stop: 'Matikan akses',
            sessionsEmpty: 'Tim dukungan belum pernah masuk.',
            active: 'Sedang masuk',
            endSession: 'Keluarkan',
            planOff: 'Akses dukungan belum termasuk dalam paket sekolah Anda.',
        },
        reasons: { signed_out: 'Keluar sendiri' },
    },
};

const base: AksesDukunganProps = {
    planAllows: true,
    grant: null,
    roles: [
        { value: 'admin-sekolah', label: 'Admin Sekolah', description: 'Mengatur data sekolah.' },
        { value: 'panitia', label: 'Panitia', description: 'Mengurus pendaftar.' },
    ],
    defaultRole: 'admin-sekolah',
    maxDays: 7,
    defaultUntil: '2027-01-02T08:00',
    latestUntil: '2027-01-08T08:00',
    timezone: 'Asia/Jakarta',
    sessions: [],
};

async function renderWith(props: Partial<AksesDukunganProps> = {}) {
    await renderPage(
        'Dukungan/AksesDukungan',
        AksesDukungan as never,
        { ...sharedProps({ t }), title: 'Akses dukungan', ...base, ...props },
        '/pengguna/keamanan/akses-dukungan',
    );
}

describe('Dukungan/AksesDukungan', () => {
    it('offers to switch access on when no grant is active', async () => {
        await renderWith();

        expect(screen.getByText('Akses dukungan sedang mati')).toBeInTheDocument();
        expect(screen.getByLabelText('Berlaku sampai')).toHaveValue('2027-01-02T08:00');
        expect(screen.getByRole('button', { name: 'Nyalakan akses' })).toBeEnabled();
        expect(screen.queryByRole('button', { name: 'Matikan akses' })).not.toBeInTheDocument();
        expect(screen.getByText('Tim dukungan belum pernah masuk.')).toBeInTheDocument();
    });

    it('shows the active grant, the visits and a button to end an open visit', async () => {
        await renderWith({
            grant: {
                role: 'panitia',
                roleLabel: 'Panitia',
                startsAt: '2027-01-01T01:00:00+00:00',
                until: '2027-01-03T03:30:00+00:00',
                grantedByName: 'Bu Kepala',
            },
            sessions: [
                {
                    id: 'a',
                    platformUserName: 'Rina',
                    startedAt: '2027-01-01T02:00:00+00:00',
                    lastSeenAt: null,
                    endedAt: null,
                    endReason: null,
                    open: true,
                },
                {
                    id: 'b',
                    platformUserName: 'Dodi',
                    startedAt: '2027-01-01T01:00:00+00:00',
                    lastSeenAt: null,
                    endedAt: '2027-01-01T01:30:00+00:00',
                    endReason: 'signed_out',
                    open: false,
                },
            ],
        });

        expect(screen.getByText('Akses dukungan sedang aktif')).toBeInTheDocument();
        expect(screen.getByText(/dengan peran Panitia\. Diaktifkan oleh Bu Kepala\./)).toBeInTheDocument();
        // The until time is shown and edited in the school's time zone (UTC+7).
        expect(screen.getByLabelText('Berlaku sampai')).toHaveValue('2027-01-03T10:30');
        expect(screen.getByRole('button', { name: 'Simpan perubahan' })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Matikan akses' })).toBeInTheDocument();

        const rows = within(screen.getByRole('table')).getAllByRole('row');
        expect(rows).toHaveLength(3);
        const [, open, closed] = rows as [HTMLElement, HTMLElement, HTMLElement];
        expect(within(open).getByText('Sedang masuk')).toBeInTheDocument();
        expect(within(open).getByRole('button', { name: 'Keluarkan' })).toBeInTheDocument();
        expect(within(closed).getByText('Keluar sendiri')).toBeInTheDocument();
        expect(within(closed).queryByRole('button')).not.toBeInTheDocument();
    });

    it('explains and disables the form when the plan has no support access', async () => {
        await renderWith({ planAllows: false });

        expect(screen.getByText('Akses dukungan belum termasuk dalam paket sekolah Anda.')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Nyalakan akses' })).toBeDisabled();
    });
});
