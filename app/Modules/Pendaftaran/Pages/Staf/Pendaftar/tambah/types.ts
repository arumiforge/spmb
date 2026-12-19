import type { ClassOption, FormFieldProps, MethodOption, StatementProps } from '../../../components/types';

export interface BackupStatement extends StatementProps {
    /** null: asked for every class. */
    class_type_id: number | null;
}

export interface BackupSection {
    key: string;
    label: string;
    kind: 'fields' | 'statements';
    fields?: FormFieldProps[];
    statements?: BackupStatement[];
}

export interface BackupStep {
    key: string;
    label: string;
    sections: BackupSection[];
}

export interface BackupAvailability {
    open: boolean;
    message: string | null;
    next_opening: string | null;
}

/** A document type that takes a file (BackupFormPage::documents), for the optional upload step. */
export interface BackupDocument {
    id: number;
    name: string;
    description: string | null;
    required: boolean;
    /** Methods ("mandiri", "dibantu") the document is asked for. */
    methods: string[];
    extensions: string[];
    max_size_kb: number;
}

export interface TambahProps {
    title: string;
    description: string | null;
    availability: BackupAvailability;
    steps: BackupStep[];
    /** null: the staff member may not upload (no `pendaftar.verifikasi`, or the Berkas module is off). */
    documents: BackupDocument[] | null;
    classes: ClassOption[];
    method_question: boolean;
    methods: MethodOption[];
    action: string;
    list_url: string;
}
