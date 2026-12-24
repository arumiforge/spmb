import { useState } from 'react';

/** Open state of a dialog that is removed after its closing animation (`onClose`). */
export function useFormDialog(onClose: () => void) {
    const [open, setOpen] = useState(true);

    return {
        open,
        onOpenChange: (next: boolean) => {
            setOpen(next);
            if (!next) {
                window.setTimeout(onClose, 200);
            }
        },
    };
}
