import { useCallback, useState } from 'react';

import type { DaftarStatement } from './types';

/**
 * Final statements (D-116): the ones for every class plus those of the chosen class, in the server's order.
 * All start unticked; sending needs every required one ticked; any change after a tick clears them all.
 */
export function statementsFor(classId: number | string | null | undefined, all: DaftarStatement[]): DaftarStatement[] {
    const chosen = classId === '' || classId === null || classId === undefined ? null : Number(classId);

    return all.filter((statement) => statement.classTypeId === null || statement.classTypeId === chosen);
}

/** True when every required statement that is shown is ticked. */
export function allRequiredTicked(shown: DaftarStatement[], ticked: ReadonlySet<number>): boolean {
    return shown.every((statement) => !statement.required || ticked.has(statement.id));
}

export interface StatementTicks {
    ticked: ReadonlySet<number>;
    toggle: (id: number, on: boolean) => void;
    /** Clears every tick after a change of the form; shows the notice only when something was ticked. */
    reset: () => void;
    /** Clears every tick without the notice (form emptied, class screen). */
    clear: () => void;
    /** True after reset() cleared ticks, until the next tick. */
    wasReset: boolean;
}

/** Ticks of the statements, kept outside the form values so they are never part of the browser draft. */
export function useStatementTicks(): StatementTicks {
    const [state, setState] = useState<{ ticked: ReadonlySet<number>; wasReset: boolean }>(() => ({
        ticked: new Set(),
        wasReset: false,
    }));

    const toggle = useCallback((id: number, on: boolean) => {
        setState((current) => {
            const next = new Set(current.ticked);
            if (on) {
                next.add(id);
            } else {
                next.delete(id);
            }

            return { ticked: next, wasReset: false };
        });
    }, []);

    const reset = useCallback(() => {
        setState((current) => (current.ticked.size === 0 ? current : { ticked: new Set(), wasReset: true }));
    }, []);

    const clear = useCallback(() => {
        setState((current) =>
            current.ticked.size === 0 && !current.wasReset ? current : { ticked: new Set(), wasReset: false },
        );
    }, []);

    return { ticked: state.ticked, toggle, reset, clear, wasReset: state.wasReset };
}
