import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { Result } from './Result';
import { Scores } from './Scores';
import type { StatusResult } from './types';

const text = (_key: string, fallback: string) => fallback;

const placed: StatusResult = {
    code: 'diterima',
    label: 'Diterima',
    placed: true,
    className: 'Kelas Contoh',
    note: 'Bawa rapor asli.',
    nextNote: 'Daftar ulang mulai Senin.\nDatang bersama orang tua.',
    announcement: { title: 'Hasil seleksi 1', url: '/pengumuman/hasil-seleksi-1', publishedOn: '10 Maret 2027' },
};

describe('Cek Status result', () => {
    it('congratulates a placed applicant with the class, the note, the next steps and the announcement', () => {
        render(<Result result={placed} text={text} />);

        expect(screen.getByRole('region', { name: 'Hasil seleksi' })).toBeInTheDocument();
        expect(screen.getByTestId('cek-status-result-label')).toHaveTextContent('Diterima');
        expect(screen.getByText(/^Selamat!/)).toBeInTheDocument();
        expect(screen.getByTestId('cek-status-result-class')).toHaveTextContent('Kelas Contoh');
        expect(screen.getByTestId('cek-status-result-note')).toHaveTextContent('Bawa rapor asli.');
        expect(screen.getByTestId('cek-status-result-next')).toHaveTextContent('Daftar ulang mulai Senin.');
        expect(screen.getByTestId('cek-status-result-announcement')).toHaveAttribute(
            'href',
            '/pengumuman/hasil-seleksi-1',
        );
    });

    it('stays kind and calm when the applicant is not placed', () => {
        const { container } = render(
            <Result
                result={{
                    ...placed,
                    code: 'tidak_diterima',
                    label: 'Belum diterima',
                    placed: false,
                    className: null,
                    note: null,
                    nextNote: null,
                }}
                text={text}
            />,
        );

        expect(screen.getByTestId('cek-status-result-label')).toHaveTextContent('Belum diterima');
        expect(screen.getByText(/^Terima kasih/)).toBeInTheDocument();
        expect(screen.queryByText(/Selamat/)).toBeNull();
        expect(screen.queryByTestId('cek-status-result-class')).toBeNull();
        expect(screen.queryByTestId('cek-status-result-note')).toBeNull();
        expect(screen.queryByTestId('cek-status-result-next')).toBeNull();
        // Never a refusal in the colour of an error.
        expect(container.querySelector('[data-placed]')?.outerHTML).not.toMatch(/destructive|danger|red-/);
        expect(screen.queryByRole('alert')).toBeNull();
    });

    it('lists the announced scores with only the sums that exist', () => {
        render(
            <Scores
                scores={{
                    rows: [
                        { name: 'Hitung', value: '73,25' },
                        { name: 'Baca', value: 'Baik' },
                    ],
                    total: '73,25',
                    weighted: null,
                }}
                text={text}
            />,
        );

        expect(screen.getByRole('rowheader', { name: 'Hitung' }).parentElement).toHaveTextContent('73,25');
        expect(screen.getByRole('rowheader', { name: 'Baca' }).parentElement).toHaveTextContent('Baik');
        expect(screen.getByTestId('cek-status-scores-total')).toHaveTextContent('73,25');
        expect(screen.queryByTestId('cek-status-scores-weighted')).toBeNull();
    });
});
