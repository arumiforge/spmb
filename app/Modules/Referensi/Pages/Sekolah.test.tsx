import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { makeT } from '@/lib/i18n';
import type { TableResult } from '@/lib/table-query';
import { renderPage, sharedProps } from '@/test/inertia';

import Sekolah, { placeLabel } from './Sekolah';
import { formDefaults, schoolSchema, STATUS_UNKNOWN, toPayload, type OriginSchool } from './SekolahForm';
import { fieldsBelow, parentField, regionLookupUrl } from './SekolahWilayah';

/** The lines of lang/id/Referensi.php the tests read (fictional data only, D-165). */
const translations = {
    Referensi: {
        add: 'Tambah sekolah',
        search: 'Cari nama atau NPSN',
        tableLabel: 'Daftar sekolah asal',
        active: 'Aktif',
        inactive: 'Nonaktif',
        colName: 'Nama sekolah',
        colNpsn: 'NPSN',
        noNpsn: 'Tanpa NPSN',
        districtShort: 'Kec. {0}',
        edit: 'Ubah',
        editFor: 'Ubah {0}',
        deactivate: 'Nonaktifkan',
        activate: 'Aktifkan lagi',
        emptyTitle: 'Belum ada sekolah asal',
        addTitle: 'Tambah sekolah asal',
        editTitle: 'Ubah sekolah asal',
        field: { name: 'Nama sekolah', province: 'Provinsi', regency: 'Kabupaten/kota' },
        validation: { npsnFormat: 'NPSN harus 8 angka.', nameRequired: 'Tulis nama sekolah.' },
    },
};

function school(overrides: Partial<OriginSchool> = {}): OriginSchool {
    return {
        id: 7,
        name: 'SD Contoh Harapan',
        npsn: null,
        level: 'sd',
        levelLabel: 'SD',
        status: 'swasta',
        statusLabel: 'Swasta',
        provinceCode: '33',
        regencyCode: '33.04',
        districtCode: '33.04.01',
        villageCode: null,
        provinceName: 'Jawa Tengah',
        regencyName: 'Kabupaten Banjarnegara',
        districtName: 'Susukan',
        villageName: null,
        isActive: true,
        ...overrides,
    };
}

function result(rows: OriginSchool[]): TableResult<OriginSchool> {
    return {
        data: rows,
        meta: {
            page: 1,
            perPage: 25,
            total: rows.length,
            lastPage: 1,
            sort: 'nama',
            q: '',
            filters: {},
            sortable: ['nama', 'npsn'],
            defaultSort: 'nama',
            perPageOptions: [10, 25, 50],
            defaultPerPage: 25,
        },
    };
}

function show(rows: OriginSchool[]) {
    return renderPage(
        'Referensi/Sekolah',
        Sekolah as never,
        {
            ...sharedProps({ t: translations }),
            schools: result(rows),
            levels: [{ value: 'sd', label: 'SD' }],
            statuses: [{ value: 'negeri', label: 'Negeri' }],
        },
        '/admin/referensi/sekolah',
    );
}

describe('Referensi/Sekolah helpers', () => {
    const t = makeT(translations);

    it('builds the region lookup url and the field order', () => {
        expect(regionLookupUrl(null)).toBe('/wilayah/daftar');
        expect(regionLookupUrl('33.04')).toBe('/wilayah/daftar?induk=33.04');
        expect(parentField('province_code')).toBeNull();
        expect(parentField('district_code')).toBe('regency_code');
        expect(fieldsBelow('regency_code')).toEqual(['district_code', 'village_code']);
        expect(fieldsBelow('village_code')).toEqual([]);
    });

    it('checks the NPSN and sends empty optional fields as null', () => {
        const schema = schoolSchema(t);
        const values = { ...formDefaults(school()), npsn: '1234 5678' };
        const parsed = schema.parse(values);

        expect(parsed.npsn).toBe('12345678');
        expect(schema.safeParse({ ...values, npsn: '1234' }).error?.issues[0]?.message).toBe('NPSN harus 8 angka.');
        expect(schema.safeParse({ ...values, name: '  ' }).error?.issues[0]?.message).toBe('Tulis nama sekolah.');

        expect(
            toPayload(
                schema.parse({
                    ...formDefaults(null),
                    name: 'SD Contoh',
                    level: 'sd',
                    province_code: '33',
                    regency_code: '33.04',
                    district_code: '33.04.01',
                }),
            ),
        ).toEqual({
            name: 'SD Contoh',
            npsn: null,
            level: 'sd',
            status: null,
            province_code: '33',
            regency_code: '33.04',
            district_code: '33.04.01',
            village_code: null,
        });
        expect(formDefaults(null).status).toBe(STATUS_UNKNOWN);
    });

    it('names the place by district and regency', () => {
        expect(placeLabel(school(), t)).toBe('Kec. Susukan, Kabupaten Banjarnegara');
        expect(placeLabel(school({ districtName: null }), t)).toBe('Kabupaten Banjarnegara');
    });
});

describe('Referensi/Sekolah page', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('shows an empty state with the add button when the list is empty', async () => {
        await show([]);

        expect(screen.getByText('Belum ada sekolah asal')).toBeInTheDocument();
        expect(screen.getAllByRole('button', { name: /Tambah sekolah/ }).length).toBeGreaterThan(0);
    });

    it('lists the schools with their status and actions', async () => {
        await show([school(), school({ id: 8, name: 'MI Contoh Bakti', npsn: '12345678', isActive: false })]);

        const table = screen.getByRole('table', { name: 'Daftar sekolah asal' });
        expect(within(table).getByText('SD Contoh Harapan')).toBeInTheDocument();
        expect(within(table).getByText('Tanpa NPSN')).toBeInTheDocument();
        expect(within(table).getByText('12345678')).toBeInTheDocument();
        expect(within(table).getByText('Nonaktif')).toBeInTheDocument();
        expect(within(table).getByRole('button', { name: 'Aktifkan lagi' })).toBeInTheDocument();
        expect(within(table).getByRole('button', { name: 'Ubah SD Contoh Harapan' })).toBeInTheDocument();
    });

    it('opens the edit form with the saved values and loads the provinces', async () => {
        const fetchMock = vi.fn(() =>
            Promise.resolve(
                new Response(JSON.stringify({ data: [{ code: '33', name: 'Jawa Tengah', level: 1 }] }), {
                    headers: { 'Content-Type': 'application/json' },
                }),
            ),
        );
        vi.stubGlobal('fetch', fetchMock);
        await show([school()]);

        const table = screen.getByRole('table', { name: 'Daftar sekolah asal' });
        await userEvent.click(within(table).getByRole('button', { name: 'Ubah SD Contoh Harapan' }));

        const dialog = await screen.findByRole('dialog', { name: 'Ubah sekolah asal' });
        expect(within(dialog).getByRole('textbox', { name: /Nama sekolah/ })).toHaveValue('SD Contoh Harapan');
        await waitFor(() => expect(fetchMock).toHaveBeenCalledWith('/wilayah/daftar', expect.anything()));
        expect(fetchMock).toHaveBeenCalledWith('/wilayah/daftar?induk=33', expect.anything());
    });
});
