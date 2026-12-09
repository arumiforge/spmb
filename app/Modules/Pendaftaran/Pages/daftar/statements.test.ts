import { act, renderHook } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { allRequiredTicked, statementsFor, useStatementTicks } from './statements';
import type { DaftarStatement } from './types';

const statement = (id: number, classTypeId: number | null, required = true): DaftarStatement => ({
    id,
    classTypeId,
    code: `s${id}`,
    text: `Pernyataan ${id}`,
    version: 1,
    required,
});

const all = [statement(1, null), statement(2, 2), statement(3, null, false), statement(4, 3)];

describe('statementsFor', () => {
    it('keeps the statements for every class plus those of the chosen class, in order', () => {
        expect(statementsFor(2, all).map((s) => s.id)).toEqual([1, 2, 3]);
        expect(statementsFor('3', all).map((s) => s.id)).toEqual([1, 3, 4]);
        expect(statementsFor('', all).map((s) => s.id)).toEqual([1, 3]);
        expect(statementsFor(null, all).map((s) => s.id)).toEqual([1, 3]);
    });
});

describe('allRequiredTicked', () => {
    const shown = statementsFor(2, all);

    it('needs every required statement, never the optional ones', () => {
        expect(allRequiredTicked(shown, new Set())).toBe(false);
        expect(allRequiredTicked(shown, new Set([1]))).toBe(false);
        expect(allRequiredTicked(shown, new Set([1, 2]))).toBe(true);
        expect(allRequiredTicked(shown, new Set([1, 2, 3]))).toBe(true);
        expect(allRequiredTicked([], new Set())).toBe(true);
    });
});

describe('useStatementTicks', () => {
    it('starts unticked, ticks and unticks', () => {
        const { result } = renderHook(() => useStatementTicks());

        expect(result.current.ticked.size).toBe(0);
        act(() => result.current.toggle(1, true));
        act(() => result.current.toggle(2, true));
        expect([...result.current.ticked]).toEqual([1, 2]);
        act(() => result.current.toggle(1, false));
        expect([...result.current.ticked]).toEqual([2]);
    });

    it('clears every tick on a change and shows the notice only when something was ticked', () => {
        const { result } = renderHook(() => useStatementTicks());

        act(() => result.current.reset());
        expect(result.current.wasReset).toBe(false);

        act(() => result.current.toggle(1, true));
        act(() => result.current.reset());
        expect(result.current.ticked.size).toBe(0);
        expect(result.current.wasReset).toBe(true);

        act(() => result.current.toggle(1, true));
        expect(result.current.wasReset).toBe(false);
        act(() => result.current.clear());
        expect(result.current.ticked.size).toBe(0);
        expect(result.current.wasReset).toBe(false);
    });
});
