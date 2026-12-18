/**
 * Shapes of the form builder (D-228), as FormulirController sends them and FormDefinitionValidator accepts them.
 */
export type FieldMode = App.Modules.Pengaturan.Enums.FieldMode;
export type FieldType = App.Modules.Pengaturan.Enums.FieldType;
export type SectionKind = App.Modules.Pengaturan.Enums.SectionKind;

/** Text in the three languages; only `id` is required. */
export type Translations = { id?: string; en?: string; ar?: string };

export interface Choice {
    value: string;
    label: Translations;
}

export interface VisibleIf {
    field: string;
    equals: boolean;
}

/** A built-in field (catalogue key) or a custom one (`custom: true`). */
export interface FieldEntry {
    key: string;
    custom?: true;
    type?: FieldType;
    mode: FieldMode;
    label?: Translations;
    help?: Translations;
    choices?: Choice[];
    visible_if?: VisibleIf;
}

export interface FormSection {
    key: string;
    label: Translations;
    kind: SectionKind;
    fields?: FieldEntry[];
}

export interface FormStep {
    key: string;
    label: Translations;
    sections: FormSection[];
}

export interface FormDefinition {
    steps: FormStep[];
}

export interface CatalogueField {
    key: string;
    type: FieldType;
    label: Translations;
    default_mode: FieldMode;
    modes: FieldMode[];
    personal: boolean;
    choices: Choice[];
    help: Translations;
}

export interface Option {
    value: string;
    label: string;
}

export interface FormulirProps {
    title: string;
    description: string;
    published: { version: number; publishedAt: string | null; publishedOn: string | null };
    draft: { version: number } | null;
    definition: FormDefinition;
    catalogue: CatalogueField[];
    modes: FieldMode[];
    customTypes: FieldType[];
    classes: Option[];
}

export interface FlowStage {
    key: string;
    enabled: boolean;
    options: Record<string, boolean>;
}

export interface AlurProps {
    title: string;
    description: string;
    stages: FlowStage[];
    fixed: string[];
}
