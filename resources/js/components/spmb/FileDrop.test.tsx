import { fireEvent, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { checkFile, describeAccept, formatBytes, matchesAccept } from './file-rules';
import { FileDrop, type FileDropProps } from './FileDrop';
import { resetPage } from './test-inertia';

vi.mock('@inertiajs/react', () => import('./test-inertia'));

// Vitest's jsdom cannot read the bytes of a test File, so object URLs for the image preview are stubbed.
beforeEach(() => {
    vi.spyOn(URL, 'createObjectURL').mockReturnValue('blob:pratinjau');
    vi.spyOn(URL, 'revokeObjectURL').mockImplementation(() => undefined);
});

afterEach(() => {
    resetPage();
    vi.restoreAllMocks();
});

const MB = 1024 * 1024;

function makeFile(name: string, type: string, size = 1000) {
    const file = new File(['x'], name, { type });
    Object.defineProperty(file, 'size', { value: size });

    return file;
}

function pick(container: HTMLElement, files: File[]) {
    const input = container.querySelector('input[type="file"]') as HTMLInputElement;
    fireEvent.change(input, { target: { files } });
}

function Controlled(props: Partial<FileDropProps>) {
    const [files, setFiles] = useState<File[]>([]);

    return <FileDrop value={files} onChange={setFiles} {...props} />;
}

describe('file rules', () => {
    it('matches MIME types, wildcards and extensions', () => {
        expect(matchesAccept(makeFile('a.JPG', 'image/jpeg'), ['image/*'])).toBe(true);
        expect(matchesAccept(makeFile('a.pdf', 'application/pdf'), ['.pdf'])).toBe(true);
        expect(matchesAccept(makeFile('a.exe', 'application/x-msdownload'), ['image/png', '.pdf'])).toBe(false);
        expect(matchesAccept(makeFile('a.exe', ''), [])).toBe(true);
    });

    it('describes types and sizes in plain Indonesian', () => {
        expect(describeAccept(['image/jpeg', 'image/png', 'application/pdf'])).toBe('JPG, PNG, atau PDF');
        expect(describeAccept(['.pdf'])).toBe('PDF');
        expect(formatBytes(1.5 * MB)).toBe('1,5 MB');
        expect(formatBytes(800 * 1024)).toBe('800 KB');
        expect(checkFile(makeFile('a.png', 'image/png', 3 * MB), ['image/png'], 2 * MB)?.kind).toBe('size');
    });
});

describe('FileDrop', () => {
    it('accepts a matching file and lists it', () => {
        const onChange = vi.fn();
        const { container } = render(<FileDrop onChange={onChange} accept={['application/pdf']} />);
        const file = makeFile('akta.pdf', 'application/pdf');

        pick(container, [file]);

        expect(onChange).toHaveBeenCalledWith([file]);
        expect(screen.getByRole('list', { name: 'Berkas yang dipilih' })).toHaveTextContent('akta.pdf');
    });

    it('rejects a wrong type and a file that is too big with friendly messages', () => {
        const onChange = vi.fn();
        const { container } = render(
            <FileDrop onChange={onChange} multiple accept={['image/jpeg', 'application/pdf']} maxSize={2 * MB} />,
        );

        pick(container, [
            makeFile('virus.exe', 'application/x-msdownload'),
            makeFile('foto.jpg', 'image/jpeg', 3 * MB),
        ]);

        const alert = screen.getByRole('alert');
        expect(alert).toHaveTextContent('Berkas "virus.exe" tidak bisa dipakai. Pilih berkas JPG atau PDF.');
        expect(alert).toHaveTextContent('Berkas "foto.jpg" terlalu besar (3 MB). Ukuran paling besar 2 MB.');
        expect(onChange).not.toHaveBeenCalled();
    });

    it('keeps one file in single mode and removes it again', async () => {
        const user = userEvent.setup();
        const { container } = render(<Controlled accept={['image/*']} />);

        pick(container, [makeFile('satu.png', 'image/png')]);
        pick(container, [makeFile('dua.png', 'image/png')]);
        expect(screen.queryByText('satu.png')).not.toBeInTheDocument();
        expect(screen.getByText('dua.png')).toBeInTheDocument();
        expect(container.querySelector('img')).toHaveAttribute('src', 'blob:pratinjau');

        await user.click(screen.getByRole('button', { name: 'Hapus dua.png' }));
        expect(screen.queryByText('dua.png')).not.toBeInTheDocument();
    });

    it('limits the number of files in multiple mode', () => {
        const { container } = render(<Controlled multiple maxFiles={2} />);

        pick(container, [makeFile('a.pdf', 'application/pdf'), makeFile('b.pdf', 'application/pdf')]);
        pick(container, [makeFile('c.pdf', 'application/pdf')]);

        expect(screen.getAllByRole('listitem').filter((li) => li.textContent?.includes('.pdf'))).toHaveLength(2);
        expect(screen.getByRole('alert')).toHaveTextContent('Paling banyak 2 berkas.');
    });

    it('takes dropped files and opens the picker from the keyboard', async () => {
        const user = userEvent.setup();
        const onChange = vi.fn();
        const { container } = render(<FileDrop onChange={onChange} id="berkas" aria-describedby="help" />);
        const zone = screen.getByRole('button', { name: /Seret berkas/ });
        expect(zone).toHaveAttribute('id', 'berkas');
        expect(zone.getAttribute('aria-describedby')).toContain('help');

        const file = makeFile('kk.pdf', 'application/pdf');
        fireEvent.drop(zone, { dataTransfer: { files: [file] } });
        expect(onChange).toHaveBeenCalledWith([file]);

        const input = container.querySelector('input[type="file"]') as HTMLInputElement;
        const click = vi.spyOn(input, 'click');
        zone.focus();
        await user.keyboard('{Enter}');
        expect(click).toHaveBeenCalled();
    });

    it('shows upload progress', () => {
        render(<FileDrop progress={42} />);

        expect(screen.getByRole('progressbar')).toBeInTheDocument();
        expect(screen.getByText('Mengunggah 42%')).toBeInTheDocument();
    });
});
