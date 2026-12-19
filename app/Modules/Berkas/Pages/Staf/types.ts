import type { TableResult } from '@/lib/table-query';

/** One document of a registration, as RegistrationDocumentsData (PHP) sends it. */
export interface StaffDocument {
    typeId: number;
    code: string;
    name: string;
    kind: 'upload' | 'paper';
    required: boolean;
    mayFollow: boolean;
    due: 'registration' | 'reregistration';
    status: 'belum' | 'diunggah' | 'diterima' | 'ditolak' | 'perlu_diperbaiki';
    acceptedEarlier: boolean;
    file: {
        name: string;
        size: number;
        mime: string;
        uploadedAt: string | null;
        uploadedBy: string | null;
        previewUrl: string | null;
    } | null;
    verifiedAt: string | null;
    verifiedBy: string | null;
    note: string | null;
    receivedAt: string | null;
    receivedBy: string | null;
    receiptNote: string | null;
    accept: { extensions: string[]; maxSizeKb: number };
    /** Action links; null when this staff member may not take the action. */
    urls: { verify: string | null; receive: string | null; replace: string | null };
}

/** Props of DocumentsPanel: exactly what RegistrationDocumentsData::for() returns. */
export interface DocumentsPanelData {
    registrationId: number;
    cancelled: boolean;
    documents: StaffDocument[];
    permissions: { verify: boolean; view: boolean };
    receiptUrl: string | null;
}

export interface QueueRow {
    id: number;
    number: string;
    name: string;
    wave: string | null;
    waitingCount: number;
    waitingSince: string | null;
    documentStatus: string;
}

export interface Option {
    value: string;
    label: string;
}

export interface AntreanProps {
    registrations: TableResult<QueueRow>;
    typeOptions: Option[];
    waveOptions: Option[];
    statusOptions: Option[];
    opened: {
        id: number;
        number: string;
        name: string;
        documentStatus: string;
        panel: DocumentsPanelData;
    } | null;
}
