import { act, fireEvent, render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { describe, expect, it, vi } from 'vitest';

import './test-dom';
import { SortableList } from './SortableList';

interface Row {
    id: number;
    name: string;
}

const rows: Row[] = [
    { id: 1, name: 'Biaya' },
    { id: 2, name: 'Jadwal' },
    { id: 3, name: 'Seragam' },
];

function List({
    items = rows,
    onReorder = vi.fn(),
    disabled = false,
}: {
    items?: Row[];
    onReorder?: (ids: unknown[]) => void;
    disabled?: boolean;
}) {
    return (
        <SortableList
            items={items}
            getId={(row) => row.id}
            getLabel={(row) => row.name}
            onReorder={onReorder}
            label="Daftar topik"
            disabled={disabled}
        >
            {(row, { handle, moveButtons }) => (
                <div className="flex items-center gap-2">
                    {handle}
                    <span>{row.name}</span>
                    {moveButtons}
                </div>
            )}
        </SortableList>
    );
}

const names = () =>
    within(screen.getByRole('list', { name: 'Daftar topik' }))
        .getAllByRole('listitem')
        .map((item) => item.textContent);

describe('SortableList', () => {
    it('shows a drag handle and move buttons for every item', () => {
        render(<List />);

        expect(names()).toEqual(['Biaya', 'Jadwal', 'Seragam']);
        expect(screen.getByRole('button', { name: 'Seret untuk mengurutkan: Jadwal' })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Pindah ke atas: Biaya' })).toBeDisabled();
        expect(screen.getByRole('button', { name: 'Pindah ke bawah: Seragam' })).toBeDisabled();
        expect(screen.getByRole('button', { name: 'Pindah ke bawah: Biaya' })).toBeEnabled();
    });

    it('moves an item with the buttons and reports every id in the new order', async () => {
        const onReorder = vi.fn();
        render(<List onReorder={onReorder} />);

        await userEvent.click(screen.getByRole('button', { name: 'Pindah ke atas: Seragam' }));

        expect(onReorder).toHaveBeenCalledTimes(1);
        expect(onReorder).toHaveBeenCalledWith([1, 3, 2], [rows[0], rows[2], rows[1]]);
        expect(names()).toEqual(['Biaya', 'Seragam', 'Jadwal']);
    });

    it('sorts with the keyboard on the handle', async () => {
        const onReorder = vi.fn();
        render(<List onReorder={onReorder} />);
        const handle = screen.getByRole('button', { name: 'Seret untuk mengurutkan: Biaya' });

        // jsdom has no layout: give each row a place so the keyboard sensor can find the next one.
        screen.getAllByRole('listitem').forEach((item, index) => {
            item.getBoundingClientRect = () =>
                ({
                    top: index * 40,
                    bottom: index * 40 + 40,
                    left: 0,
                    right: 300,
                    width: 300,
                    height: 40,
                    x: 0,
                    y: index * 40,
                    toJSON: () => ({}),
                }) as DOMRect;
        });

        const press = async (code: string) => {
            await act(async () => {
                fireEvent.keyDown(handle, { code, key: code === 'Space' ? ' ' : code });
                await new Promise((resolve) => setTimeout(resolve, 10));
            });
        };
        handle.focus();
        await press('Space');
        await press('ArrowDown');
        await press('Space');

        expect(onReorder).toHaveBeenCalledWith([2, 1, 3], expect.any(Array));
    });

    it('takes the order of new items from the server', async () => {
        function Server() {
            const [items, setItems] = useState(rows);
            return (
                <>
                    <List items={items} />
                    <button type="button" onClick={() => setItems([rows[2]!, rows[0]!, rows[1]!])}>
                        muat ulang
                    </button>
                </>
            );
        }
        render(<Server />);

        await userEvent.click(screen.getByRole('button', { name: 'Pindah ke bawah: Biaya' }));
        expect(names()).toEqual(['Jadwal', 'Biaya', 'Seragam']);

        await userEvent.click(screen.getByRole('button', { name: 'muat ulang' }));
        expect(names()).toEqual(['Seragam', 'Biaya', 'Jadwal']);
    });

    it('has no controls for a single item and none work while disabled', () => {
        const { unmount } = render(<List items={[rows[0]!]} />);
        expect(screen.queryByRole('button')).not.toBeInTheDocument();
        unmount();

        render(<List disabled />);
        expect(screen.getByRole('button', { name: 'Pindah ke bawah: Biaya' })).toBeDisabled();
        expect(screen.getByRole('button', { name: 'Seret untuk mengurutkan: Biaya' })).toBeDisabled();
    });
});
