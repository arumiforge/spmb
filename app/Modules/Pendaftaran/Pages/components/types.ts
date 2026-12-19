/**
 * Props of the public registration form (`Pendaftaran/Formulir`, FormulirController) and the drafts API (D-240,
 * D-241, D-243, D-244). Field and section shapes follow ApplicantForm::toProps() and FormField::toProps().
 */

export interface Wave {
    id: number;
    number: number;
    name: string;
    status: 'not_open' | 'open' | 'closed' | 'finished' | string;
    status_label: string;
    opens_at: string | null;
    closes_at: string | null;
}

export interface ClassOption {
    id: number;
    code: string;
    name: string;
    description: string | null;
    /** The class's quota is reached this year (D-255): "Penuh", not chosen on the public form. */
    full?: boolean;
}

export interface MethodOption {
    value: string;
    label: string;
    help: string;
}

export interface ClassChoiceProps {
    open: boolean;
    academic_year: { id: number; name: string } | null;
    wave: Wave | null;
    waves: Wave[];
    classes: ClassOption[];
    method_question: boolean;
    methods: MethodOption[];
    stages: Array<{ key: string; label: string }>;
    timezone: string;
}

export interface Availability {
    open: boolean;
    reason: string | null;
    message: string | null;
    next_opening: string | null;
}

export interface TurnstileProps {
    required: boolean;
    site_key: string | null;
}

export type FieldType =
    | 'text'
    | 'long_text'
    | 'number'
    | 'digits'
    | 'phone'
    | 'email'
    | 'date'
    | 'year'
    | 'choice'
    | 'yes_no'
    | 'region'
    | 'school'
    | 'class';

export interface FormFieldProps {
    key: string;
    type: FieldType;
    label: string;
    help: string | null;
    required: boolean;
    custom: boolean;
    choices: Array<{ value: string; label: string }>;
    visible_if: { field: string; equals: boolean } | null;
    max: number | null;
    digits: number | null;
    lookup?: { search: string; list?: string; level?: number | null; code_key?: string };
}

export interface UploadedFile {
    id: number;
    document_type_id: number;
    name: string;
    size: number;
    mime: string;
    preview_url: string;
}

export interface DocumentProps {
    id: number | null;
    code: string;
    name: string;
    description: string | null;
    kind: string;
    upload: boolean;
    required: boolean;
    may_follow: boolean;
    max_size_kb: number;
    extensions: string[];
    template: boolean;
    file: UploadedFile | null;
}

export interface StatementProps {
    code: string;
    text: string;
    required: boolean;
}

export interface SectionProps {
    key: string;
    label: string;
    kind: 'fields' | 'documents' | 'statements' | 'summary';
    fields?: FormFieldProps[];
    documents?: DocumentProps[];
    statements?: StatementProps[];
}

export interface StepProps {
    key: string;
    label: string;
    sections: SectionProps[];
}

export interface FormProps {
    version: number | null;
    steps: StepProps[];
    custom_keys: string[];
}

export type StepAnswers = Record<string, unknown>;
export type Answers = Record<string, StepAnswers>;

export interface DraftState {
    step: string | null;
    steps: string[];
    class_type_id: number | null;
    wave_id: number | null;
    method: string | null;
    locale: string;
    answers: Answers;
    expires_at: string;
    minutes: number;
}

export interface FormulirProps {
    title: string;
    classChoice: ClassChoiceProps;
    availability: Availability;
    turnstile: TurnstileProps;
    form: FormProps | null;
    draft: DraftState | null;
    draftExpired: boolean;
    sessionMinutes: number;
}

/** Field errors keyed by answer key (`full_name`, `statements`) or `file`. */
export type FieldErrors = Record<string, string[]>;
