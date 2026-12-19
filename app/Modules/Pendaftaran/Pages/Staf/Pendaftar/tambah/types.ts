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

export interface TambahProps {
    title: string;
    description: string | null;
    availability: BackupAvailability;
    steps: BackupStep[];
    classes: ClassOption[];
    method_question: boolean;
    methods: MethodOption[];
    action: string;
    list_url: string;
}
