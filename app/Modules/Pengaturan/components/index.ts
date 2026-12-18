/**
 * Shared building blocks of the Pengaturan pages (D-224). Import from '../components' inside the module.
 *
 * - SettingsSection: folding settings group that marks itself when one of its fields has an error.
 * - SettingField: one catalogue setting rendered by type (switch, select, checkboxes, colour, secret, translations…).
 * - TranslationFields: one text in Indonesian, English and Arabic.
 * - ImageField: one picture, uploaded and removed on its own.
 * - ColorField: brand colour with a readability hint.
 * - SecretField: write-only token or code ("sudah diisi", replace, clear).
 * - SaveBar: save button kept in view at the bottom of the form.
 */
export { ColorField, contrastWithWhite, type ColorFieldProps } from './ColorField';
export { ImageField, type ImageFieldProps } from './ImageField';
export { SaveBar, type SaveBarProps } from './SaveBar';
export { SecretField, type SecretFieldProps } from './SecretField';
export { fieldOf, SettingField, type SettingFieldProps } from './SettingField';
export { hasErrors, SettingsSection, type SettingsSectionProps } from './SettingsSection';
export { TranslationFields, type TranslationFieldsProps } from './TranslationFields';
export * from './types';
