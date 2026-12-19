import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import Ruang, { type RuangProps } from './Ruang';

const base: RuangProps = {
    title: 'Ruang Tes',
    description: 'Ruang untuk tes penempatan.',
    breadcrumbs: [{ label: 'Tes Penempatan' }, { label: 'Ruang Tes' }],
    rooms: [],
    limits: { capacityMax: 999, nameMax: 60, locationMax: 120 },
    storeUrl: '/admin/tes/ruang',
};

describe('Tes/Ruang', () => {
    it('lists the rooms with capacity, location and sessions', async () => {
        await renderPage(
            'Tes/Ruang',
            Ruang,
            {
                ...sharedProps({}),
                ...base,
                rooms: [
                    {
                        id: 1,
                        name: 'Lab Komputer',
                        capacity: 24,
                        location: 'Gedung A lantai 2',
                        isActive: true,
                        sessionsCount: 3,
                        urls: {
                            update: '/admin/tes/ruang/1',
                            status: '/admin/tes/ruang/1/status',
                            destroy: '/admin/tes/ruang/1',
                        },
                    },
                    {
                        id: 2,
                        name: 'Aula',
                        capacity: 80,
                        location: null,
                        isActive: false,
                        sessionsCount: 0,
                        urls: {
                            update: '/admin/tes/ruang/2',
                            status: '/admin/tes/ruang/2/status',
                            destroy: '/admin/tes/ruang/2',
                        },
                    },
                ],
            },
            '/admin/tes/ruang',
        );

        expect(screen.getAllByText('Lab Komputer').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Gedung A lantai 2').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Aula').length).toBeGreaterThan(0);
        expect(screen.getAllByText('TesJadwal.common.inactive').length).toBeGreaterThan(0);
        expect(screen.getAllByText('TesJadwal.rooms.noLocation').length).toBeGreaterThan(0);
        expect(screen.getByRole('button', { name: /TesJadwal\.rooms\.add/ })).toBeInTheDocument();
    });

    it('invites to add the first room', async () => {
        await renderPage('Tes/Ruang', Ruang, { ...sharedProps({}), ...base }, '/admin/tes/ruang');

        expect(screen.getByText('TesJadwal.rooms.emptyTitle')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /TesJadwal\.rooms\.add/ })).toBeInTheDocument();
    });
});
