import type { AdminChanges } from '../types';

export interface ChangeActionsProps {
    changes: AdminChanges;
}

/**
 * Buttons on the registration detail page for what staff may change: correct the data, move to another
 * class or wave with a reason, change the registration status, delete. Each opens a dialog and posts to
 * its action.
 *
 * Contract stub written by the coordinator (overhaul stage 8); the backup form part of the stage fills it in.
 */
export function ChangeActions({ changes }: ChangeActionsProps) {
    return changes.editUrl ? <a href={changes.editUrl}>Ubah data</a> : null;
}
