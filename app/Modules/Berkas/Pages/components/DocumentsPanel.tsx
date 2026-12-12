import type { AdminDocument } from '../../../Pendaftaran/Pages/Admin/types';

export interface DocumentsPanelProps {
    documents: AdminDocument[];
    /** Registration number and name, for dialog titles. */
    registration: { number: string; name: string };
}

/**
 * Documents tab of the registration detail page: one row per document type with its status, the file
 * viewer, the committee's check of an upload and the paper receipt (D-118).
 *
 * Contract stub written by the coordinator (overhaul stage 8); the Berkas part of the stage fills it in.
 */
export function DocumentsPanel({ documents }: DocumentsPanelProps) {
    return (
        <ul className="grid gap-2">
            {documents.map((doc) => (
                <li key={doc.key}>
                    {doc.type.name}: {doc.statusLabel}
                </li>
            ))}
        </ul>
    );
}
