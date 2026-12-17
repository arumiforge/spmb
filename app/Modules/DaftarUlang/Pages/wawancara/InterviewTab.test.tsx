import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import type { WorkspaceTabProps } from '../workspace/tab-types';
import { checkGuardian, parseAmount, payload } from './income';
import { InterviewTab } from './InterviewTab';
import type { GuardianAnswers, InterviewTabProps } from './types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const empty: GuardianAnswers = {
    occupation: '',
    occupationOther: '',
    educationLevelId: '',
    incomeStatus: '',
    incomeMode: 'amount',
    incomeAmount: '',
    incomeBandId: '',
    dependants: '',
};

const limits = {
    otherMax: 60,
    dependantsMax: 30,
    notesMax: 2000,
    reasonMin: 5,
    reasonMax: 255,
    amountMax: 999_999_999_999,
};

function tabProps(overrides: Partial<InterviewTabProps> = {}): WorkspaceTabProps<InterviewTabProps> {
    const props: InterviewTabProps = {
        status: 'belum',
        editable: true,
        canReopen: false,
        readOnly: false,
        eligible: true,
        interview: { interviewer: null, startedAt: null, finishedAt: null, notes: '', exceptionReason: '' },
        guardians: [
            { id: 7, relation: 'father', name: 'Ahmad', kin: '', alive: true, answers: { ...empty } },
            { id: 8, relation: 'mother', name: 'Siti', kin: '', alive: true, answers: { ...empty } },
        ],
        options: {
            occupations: [{ value: '1', label: 'Petani' }],
            educationLevels: [{ value: '2', label: 'SMA' }],
            incomeBands: [{ value: '3', label: 'Rp1.000.000 – Rp2.000.000' }],
            incomeStatuses: ['known', 'no_income', 'unknown', 'not_applicable'],
        },
        limits,
        links: {
            save: '/admin/daftar-ulang/5/wawancara',
            finish: '/admin/daftar-ulang/5/wawancara/selesai',
            reopen: '/admin/daftar-ulang/5/wawancara/buka',
        },
        text: {},
        ...overrides,
    };

    return {
        tab: { key: 'wawancara', component: 'InterviewTab', label: 'Wawancara', props },
        registration: { id: 5, number: '2711001', name: 'Fauzi', className: 'Reguler', waveName: 'Gelombang 1' },
    };
}

const section = (relation: string) => document.querySelector<HTMLElement>(`[data-guardian="${relation}"]`)!;

beforeEach(() => {
    router.post.mockReset();
    router.on.mockClear();
    setPage({});
});
afterEach(() => resetPage());

describe('income helpers', () => {
    it('reads typed Rupiah amounts', () => {
        expect(parseAmount('Rp 2.500.000')).toBe(2_500_000);
        expect(parseAmount('2500000')).toBe(2_500_000);
        expect(parseAmount('dua juta')).toBeNull();
        expect(parseAmount('')).toBeNull();
    });

    it('asks for an amount or a band only when finishing', () => {
        const known = { ...empty, incomeStatus: 'known' as const };
        expect(checkGuardian(known, false, limits)).toEqual({});
        expect(checkGuardian(known, true, limits)).toEqual({ income_amount: ['error.amountOrBand'] });
        expect(checkGuardian({ ...known, incomeMode: 'band' }, true, limits)).toEqual({
            income_band_id: ['error.amountOrBand'],
        });
        expect(checkGuardian({ ...known, incomeAmount: '0' }, false, limits)).toEqual({
            income_amount: ['error.amountZero'],
        });
        expect(checkGuardian(empty, true, limits)).toEqual({ income_status: ['error.statusRequired'] });
    });

    it('never sends both an amount and a band', () => {
        const answers = { ...empty, incomeStatus: 'known' as const, incomeAmount: '2000000', incomeBandId: '3' };
        const sent = payload({ answers: { 7: answers }, notes: '' }) as {
            guardians: Record<string, Record<string, string>>;
        };
        expect(sent.guardians['7']).toMatchObject({
            income_mode: 'amount',
            income_amount: '2000000',
            income_band_id: '',
        });

        const band = payload({ answers: { 7: { ...answers, incomeMode: 'band' } }, notes: '' }) as typeof sent;
        expect(band.guardians['7']).toMatchObject({ income_mode: 'band', income_amount: '', income_band_id: '3' });

        const none = payload({ answers: { 7: { ...answers, incomeStatus: 'no_income' } }, notes: '' }) as typeof sent;
        expect(none.guardians['7']).toMatchObject({ income_mode: '', income_amount: '', income_band_id: '' });
    });
});

describe('InterviewTab', () => {
    it('switches between an amount and a band and saves a draft with only the chosen kind', async () => {
        const user = userEvent.setup();
        render(<InterviewTab {...tabProps()} />);

        const father = section('father');
        await user.click(within(father).getByRole('radio', { name: 'tab.incomeStatuses.known' }));
        await user.type(within(father).getByRole('textbox', { name: 'tab.incomeAmount' }), '2500000');
        expect(within(father).getByText('Rp2.500.000')).toBeInTheDocument();

        await user.click(within(father).getByRole('radio', { name: 'tab.incomeModeBand' }));
        expect(within(father).queryByRole('textbox', { name: 'tab.incomeAmount' })).not.toBeInTheDocument();
        await user.selectOptions(within(father).getByRole('combobox', { name: 'tab.incomeBand' }), '3');

        await user.selectOptions(within(father).getByRole('combobox', { name: 'tab.occupation' }), 'lainnya');
        await user.type(within(father).getByRole('textbox', { name: 'tab.occupationOtherLabel' }), 'Penjahit');

        expect(screen.getByText('tab.unsaved')).toBeInTheDocument();
        await user.click(screen.getByTestId('wawancara-save'));

        expect(router.post).toHaveBeenCalledTimes(1);
        const [url, data] = router.post.mock.calls[0]!;
        expect(url).toBe('/admin/daftar-ulang/5/wawancara');
        expect(data.guardians['7']).toMatchObject({
            occupation: 'lainnya',
            occupation_other: 'Penjahit',
            income_status: 'known',
            income_mode: 'band',
            income_amount: '',
            income_band_id: '3',
        });
        expect(data.guardians['8']).toMatchObject({ income_status: '', income_amount: '', income_band_id: '' });
    });

    it('checks every guardian before finishing and asks to confirm', async () => {
        const user = userEvent.setup();
        render(<InterviewTab {...tabProps()} />);

        await user.click(screen.getByTestId('wawancara-finish'));
        expect(router.post).not.toHaveBeenCalled();
        expect(screen.getByText('tab.checkForm')).toBeInTheDocument();
        expect(within(section('father')).getByText('error.statusRequired')).toBeInTheDocument();
        expect(within(section('mother')).getByText('error.statusRequired')).toBeInTheDocument();

        await user.click(within(section('father')).getByRole('radio', { name: 'tab.incomeStatuses.known' }));
        await user.click(within(section('mother')).getByRole('radio', { name: 'tab.incomeStatuses.no_income' }));
        await user.click(screen.getByTestId('wawancara-finish'));
        expect(within(section('father')).getByText('error.amountOrBand')).toBeInTheDocument();
        expect(router.post).not.toHaveBeenCalled();

        await user.type(within(section('father')).getByRole('textbox', { name: 'tab.incomeAmount' }), '1.500.000');
        await user.click(screen.getByTestId('wawancara-finish'));
        const dialog = await screen.findByRole('alertdialog');
        await user.click(within(dialog).getByRole('button', { name: 'tab.finish' }));

        await waitFor(() => expect(router.post).toHaveBeenCalledTimes(1));
        const [url, data] = router.post.mock.calls[0]!;
        expect(url).toBe('/admin/daftar-ulang/5/wawancara/selesai');
        expect(data.guardians['7']).toMatchObject({ income_amount: '1.500.000', income_band_id: '' });
        expect(data.guardians['8']).toMatchObject({ income_status: 'no_income', income_amount: '' });
    });

    it('shows saved answers and server errors for the right guardian', () => {
        setPage({ props: { errors: { 'guardians.8.dependants': 'Jumlah tanggungan 0 sampai 30.' } } });
        const props = tabProps();
        props.tab.props.status = 'dalam_proses';
        props.tab.props.guardians[0]!.answers = {
            ...empty,
            incomeStatus: 'known',
            incomeMode: 'band',
            incomeBandId: '3',
            dependants: '2',
        };
        render(<InterviewTab {...props} />);

        expect(within(section('father')).getByRole('radio', { name: 'tab.incomeStatuses.known' })).toBeChecked();
        expect(within(section('father')).getByRole('combobox', { name: 'tab.incomeBand' })).toHaveValue('3');
        expect(within(section('mother')).getByRole('alert')).toHaveTextContent('Jumlah tanggungan 0 sampai 30.');
        expect(within(section('father')).queryByRole('alert')).not.toBeInTheDocument();
        expect(screen.queryByText('tab.unsaved')).not.toBeInTheDocument();
    });

    it('is read-only for staff who may only view', () => {
        render(<InterviewTab {...tabProps({ readOnly: true, status: 'selesai' })} />);

        expect(screen.getByText('tab.readOnly')).toBeInTheDocument();
        expect(within(section('father')).getByRole('group')).toBeDisabled();
        expect(screen.getByRole('textbox', { name: 'tab.notes' })).toBeDisabled();
        expect(screen.queryByTestId('wawancara-save')).not.toBeInTheDocument();
        expect(screen.queryByTestId('wawancara-finish')).not.toBeInTheDocument();
        expect(screen.queryByTestId('wawancara-reopen')).not.toBeInTheDocument();
    });

    it('asks for a reason before opening a finished interview again', async () => {
        const user = userEvent.setup();
        render(<InterviewTab {...tabProps({ status: 'selesai', editable: false, canReopen: true })} />);

        expect(screen.queryByTestId('wawancara-save')).not.toBeInTheDocument();
        await user.click(screen.getByTestId('wawancara-reopen'));
        const dialog = await screen.findByRole('dialog');

        await user.type(within(dialog).getByRole('textbox', { name: 'tab.reason' }), 'abc');
        await user.click(within(dialog).getByTestId('wawancara-reopen-save'));
        expect(within(dialog).getByRole('alert')).toHaveTextContent('error.reasonShort');
        expect(router.post).not.toHaveBeenCalled();

        await user.type(within(dialog).getByRole('textbox', { name: 'tab.reason' }), ' salah isi');
        await user.click(within(dialog).getByTestId('wawancara-reopen-save'));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/daftar-ulang/5/wawancara/buka',
            { reason: 'abc salah isi' },
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('warns before leaving with unsaved answers', async () => {
        const user = userEvent.setup();
        render(<InterviewTab {...tabProps()} />);
        expect(router.on).not.toHaveBeenCalled();

        await user.type(screen.getByRole('textbox', { name: 'tab.notes' }), 'Catatan');
        expect(router.on).toHaveBeenCalledWith('before', expect.any(Function));

        const confirm = vi.spyOn(window, 'confirm').mockReturnValue(false);
        const handler = (router.on.mock.calls.at(-1) as unknown as [string, (event: unknown) => void])[1];
        const event = { detail: { visit: { method: 'get' } }, preventDefault: vi.fn() };
        handler(event);
        expect(confirm).toHaveBeenCalledWith('tab.leaveWarning');
        expect(event.preventDefault).toHaveBeenCalled();
        confirm.mockRestore();
    });

    it('explains when there is no parent or guardian yet', () => {
        render(<InterviewTab {...tabProps({ guardians: [] })} />);

        expect(screen.getByText('tab.noGuardians')).toBeInTheDocument();
        expect(screen.queryByTestId('wawancara-save')).not.toBeInTheDocument();
    });
});
