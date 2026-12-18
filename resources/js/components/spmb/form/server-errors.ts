import type { FieldValues, Path, UseFormSetError } from 'react-hook-form';

/**
 * Puts the server's validation errors (`errors` prop: field → message, CI4 dot keys like `ortu.nama`) on the
 * react-hook-form fields, focusing the first one. Returns the number of errors applied.
 */
export function applyServerErrors<T extends FieldValues>(
    setError: UseFormSetError<T>,
    errors: Record<string, string | string[] | undefined> | null | undefined,
): number {
    let count = 0;

    for (const [name, value] of Object.entries(errors ?? {})) {
        const message = Array.isArray(value) ? value[0] : value;
        if (!message) {
            continue;
        }
        setError(name as Path<T>, { type: 'server', message }, { shouldFocus: count === 0 });
        count++;
    }

    return count;
}

/** True when the value holds a File or Blob anywhere (Inertia then sends multipart form data). */
export function hasFiles(value: unknown): boolean {
    if (typeof Blob !== 'undefined' && value instanceof Blob) {
        return true;
    }
    if (Array.isArray(value)) {
        return value.some(hasFiles);
    }
    if (value && typeof value === 'object') {
        return Object.values(value).some(hasFiles);
    }

    return false;
}
