import { screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import type { TableResult } from '@/lib/table-query';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import Index from '../Index';
import type { IndexProps, RegistrationRow } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

function row(overrides: Partial<RegistrationRow> = {}): RegistrationRow {
    return {
        id: 7,
        number: 'SPMB-1-0007',
        name: 'Siti Aminah',
        wave: 'Gelombang 1',
        classType: 'Reguler',
        originSchool: 'SD Contoh',
        registeredAt: '2026-12-01T08:30:00+07:00',
        status: { value: 'registered', label: 'Terdaftar' },
        documents: { value: 'pending', label: 'Menunggu diperiksa' },
        possibleDuplicate: false,
        url: '/admin/pendaftar/7',
        ...overrides,
    };
}

function table(rows: RegistrationRow[], filters: Record<string, string> = {}, q = ''): TableResult<RegistrationRow> {
    return {
        data: rows,
        meta: {
            page: 1,
            perPage: 25,
            total: rows.length,
            lastPage: 1,
            sort: '-daftar',
            q,
            filters,
            sortable: ['daftar', 'nama', 'nomor'],
            defaultSort: '-daftar',
            perPageOptions: [25, 50, 100],
            defaultPerPage: 25,
        },
    };
}

function props(overrides: Partial<IndexProps> = {}): IndexProps {
    return {
        registrations: table([
            row(),
            row({ id: 8, number: 'SPMB-1-0008', name: 'Budi', possibleDuplicate: true, url: '/admin/pendaftar/8' }),
        ]),
        options: {
            years: [{ value: '1', label: '2026/2027' }],
            waves: [{ value: '3', label: 'Gelombang 1' }],
            classes: [{ value: '4', label: 'Reguler' }],
            statuses: [{ value: 'registered', label: 'Terdaftar' }],
            documents: [{ value: 'pending', label: 'Menunggu diperiksa' }],
        },
        canExport: false,
        exportUrl: '/admin/pendaftar/ekspor',
        ...overrides,
    };
}

function show(overrides: Partial<IndexProps> = {}, can: string[] = []) {
    return renderPage(
        'Pendaftaran/Staf/Pendaftar/Index',
        Index,
        { ...sharedProps({ can }), title: 'Data pendaftar', ...props(overrides) },
        '/admin/pendaftar',
    );
}

describe('Data Pendaftar', () => {
    it('lists registrations with a link to each one, statuses and a quiet duplicate mark', async () => {
        await show();

        const table = screen.getByRole('table');
        expect(within(table).getAllByRole('link', { name: 'PendaftaranStafDaftar.openLabel' })[0]).toHaveAttribute(
            'href',
            '/admin/pendaftar/7',
        );
        expect(within(table).getByText('SPMB-1-0007')).toBeInTheDocument();
        expect(within(table).getAllByText('Menunggu diperiksa').length).toBeGreaterThan(0);
        expect(within(table).getAllByText('PendaftaranStafDaftar.duplicate')).toHaveLength(1);
        expect(screen.queryByRole('link', { name: 'PendaftaranStafDaftar.export.excel' })).not.toBeInTheDocument();
        expect(screen.queryByRole('link', { name: 'PendaftaranStafDaftar.add' })).not.toBeInTheDocument();
    });

    it('offers the backup form to staff who may add applicants', async () => {
        await show({}, ['pendaftar.view', 'pendaftar.create']);

        expect(screen.getByRole('link', { name: 'PendaftaranStafDaftar.add' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/tambah',
        );
    });

    it('offers Excel and CSV downloads of the current search and filters to staff who may export', async () => {
        await show({
            canExport: true,
            registrations: table([row()], { status: 'registered' }, 'siti'),
        });

        expect(screen.getByRole('link', { name: 'PendaftaranStafDaftar.export.excel' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/ekspor?q=siti&filter%5Bstatus%5D=registered',
        );
        expect(screen.getByRole('link', { name: 'PendaftaranStafDaftar.export.csv' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/ekspor?q=siti&filter%5Bstatus%5D=registered&format=csv',
        );
    });

    it('explains an empty list', async () => {
        await show({ registrations: table([]) });

        expect(screen.getAllByText('PendaftaranStafDaftar.empty.title').length).toBeGreaterThan(0);
    });
});
