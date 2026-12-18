import { createContext, useContext } from 'react';

export interface SpmbFormStatus {
    /** True while the Inertia visit runs. */
    processing: boolean;
    /** Upload percentage while files are sent, else null. */
    progress: number | null;
}

export const SpmbFormStatusContext = createContext<SpmbFormStatus>({ processing: false, progress: null });

/** Status of the surrounding `<SpmbForm>`, e.g. for a FileDrop progress bar. */
export function useSpmbFormStatus(): SpmbFormStatus {
    return useContext(SpmbFormStatusContext);
}
