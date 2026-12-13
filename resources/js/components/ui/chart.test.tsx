import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactNode } from 'react';
import type * as Recharts from 'recharts';
import { describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import {
    ChartContainer,
    ChartFigure,
    ChartLegendContent,
    ChartTooltipContent,
    chartCss,
    formatChartNumber,
    sequentialColor,
} from './chart';

// jsdom has no layout: the responsive box would measure 0 and draw nothing, so it just renders its children.
vi.mock('recharts', async (original) => ({
    ...(await original<typeof Recharts>()),
    ResponsiveContainer: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

describe('chart', () => {
    it('writes one colour variable per series, with the dark value under .dark', () => {
        const css = chartCss('c1', {
            visitors: { label: 'Pengunjung', color: 'var(--primary)' },
            s0: { label: 'Rendah', theme: { light: 'oklch(0.7 0.1 250)', dark: 'oklch(0.5 0.1 250)' } },
            plain: { label: 'Tanpa warna' },
        });

        expect(css).toContain(
            '[data-chart=c1] {\n  --color-visitors: var(--primary);\n  --color-s0: oklch(0.7 0.1 250);',
        );
        expect(css).toContain(
            '.dark [data-chart=c1] {\n  --color-visitors: var(--primary);\n  --color-s0: oklch(0.5 0.1 250);',
        );
        expect(css).not.toContain('plain');
        expect(chartCss('c2', { plain: { label: 'x' } })).toBe('');
    });

    it('steps the brand lightness light to dark (light mode) and dim to bright (dark mode)', () => {
        expect(sequentialColor(0, 5)).toEqual({
            light: 'oklch(from var(--primary) 0.750 c h)',
            dark: 'oklch(from var(--primary) 0.500 c h)',
        });
        expect(sequentialColor(4, 5)).toEqual({
            light: 'oklch(from var(--primary) 0.380 c h)',
            dark: 'oklch(from var(--primary) 0.870 c h)',
        });
        expect(sequentialColor(0, 1).light).toBe('oklch(from var(--primary) 0.380 c h)');
    });

    it('formats numbers the Indonesian way and leaves hidden values empty', () => {
        expect(formatChartNumber(12345)).toBe('12.345');
        expect(formatChartNumber(null)).toBe('');
    });

    it('shows the value first in the tooltip, then the series name from the config', () => {
        render(
            <ChartContainer config={{ visitors: { label: 'Pengunjung', color: 'red' } }} height={200}>
                <div>
                    <ChartTooltipContent
                        active
                        label="13 Desember"
                        payload={[{ dataKey: 'visitors', name: 'visitors', value: 1200, color: 'red' } as never]}
                    />
                    <ChartLegendContent payload={[{ dataKey: 'visitors', value: 'visitors', color: 'red' } as never]} />
                </div>
            </ChartContainer>,
        );

        expect(screen.getByText('13 Desember')).toBeInTheDocument();
        expect(screen.getByText('1.200')).toHaveClass('font-semibold');
        expect(screen.getAllByText('Pengunjung')).toHaveLength(2);
    });

    it('hides the drawing from screen readers, captions it, and shows the table on request', async () => {
        const user = userEvent.setup();
        render(
            <ChartFigure
                summary="Paling banyak dari Kudus."
                chart={<svg data-testid="drawing" />}
                table={<table aria-label="Angka" />}
                showTableLabel="Lihat sebagai tabel"
                hideTableLabel="Sembunyikan tabel"
            />,
        );

        expect(screen.getByTestId('drawing').parentElement).toHaveAttribute('aria-hidden', 'true');
        const caption = screen.getByText('Paling banyak dari Kudus.');
        expect(caption.tagName).toBe('FIGCAPTION');
        expect(caption).toHaveClass('sr-only');
        const toggle = screen.getByRole('button', { name: 'Lihat sebagai tabel' });
        expect(toggle).toHaveAttribute('aria-expanded', 'false');
        expect(screen.queryByRole('table')).not.toBeInTheDocument();

        await user.click(toggle);
        expect(screen.getByRole('button', { name: 'Sembunyikan tabel' })).toHaveAttribute('aria-expanded', 'true');
        expect(screen.getByRole('table', { name: 'Angka' })).toBeVisible();
    });
});
