import { useCallback, useRef, useState, type ReactNode } from 'react';

import { ConfirmDialog, type ConfirmOptions } from './ConfirmDialog';

/**
 * Promise-style confirmation:
 *   const { confirm, dialog } = useConfirm();
 *   if (await confirm({ title: 'Hapus pengguna Budi?', tone: 'destructive' })) router.delete(url);
 *   return <>{dialog}…</>;
 * Resolves true on confirm, false on cancel or Escape.
 */
export function useConfirm(): { confirm: (options?: ConfirmOptions) => Promise<boolean>; dialog: ReactNode } {
    const [options, setOptions] = useState<ConfirmOptions | null>(null);
    const resolver = useRef<((value: boolean) => void) | null>(null);

    const settle = useCallback((value: boolean) => {
        resolver.current?.(value);
        resolver.current = null;
    }, []);

    const confirm = useCallback(
        (next: ConfirmOptions = {}) => {
            settle(false);
            setOptions(next);

            return new Promise<boolean>((resolve) => {
                resolver.current = resolve;
            });
        },
        [settle],
    );

    const dialog = (
        <ConfirmDialog
            {...(options ?? {})}
            open={options !== null}
            onOpenChange={(open) => {
                if (!open) {
                    settle(false);
                    setOptions(null);
                }
            }}
            onConfirm={() => {
                settle(true);
            }}
        />
    );

    return { confirm, dialog };
}
