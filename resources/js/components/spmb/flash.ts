import { toast } from 'sonner';

import type { Flash } from '@/types';

/** Flash objects already shown, so a re-render or React's strict double effect never repeats a toast. */
const shown = new WeakSet<object>();

/** Shows the page's flash messages (Inertia v3 top-level `flash`, D-140/D-142) once per visit. */
export function showFlash(flash: Flash | null | undefined): void {
    if (!flash || typeof flash !== 'object' || shown.has(flash)) {
        return;
    }
    shown.add(flash);

    const text = (value: unknown) => (typeof value === 'string' && value.trim() !== '' ? value : null);
    const success = text(flash.success);
    const message = text(flash.message);

    if (success) toast.success(success);
    if (message && message !== success) toast.success(message);
    const error = text(flash.error);
    if (error) toast.error(error);
    const warning = text(flash.warning);
    if (warning) toast.warning(warning);
    const info = text(flash.info);
    if (info) toast.info(info);
}
