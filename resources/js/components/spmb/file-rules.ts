/** Pure helpers of FileDrop: accept matching, size checks and friendly descriptions. */

const labels: Record<string, string> = {
    'image/jpeg': 'JPG',
    'image/jpg': 'JPG',
    'image/png': 'PNG',
    'image/webp': 'WEBP',
    'image/gif': 'GIF',
    'image/*': 'gambar',
    'application/pdf': 'PDF',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': 'XLSX',
    'application/vnd.ms-excel': 'XLS',
    'text/csv': 'CSV',
};

/** True when the file matches one entry of the accept list (MIME type, `type/*` or `.ext`); empty list accepts all. */
export function matchesAccept(file: File, accept: readonly string[]): boolean {
    if (accept.length === 0) {
        return true;
    }
    const name = file.name.toLowerCase();
    const type = file.type.toLowerCase();

    return accept.some((rule) => {
        const entry = rule.trim().toLowerCase();
        if (entry.startsWith('.')) {
            return name.endsWith(entry);
        }
        if (entry.endsWith('/*')) {
            return type.startsWith(entry.slice(0, -1));
        }

        return type === entry;
    });
}

/** "JPG, PNG, atau PDF". */
export function describeAccept(accept: readonly string[], or = 'atau'): string {
    const names = [
        ...new Set(
            accept.map((rule) => {
                const entry = rule.trim().toLowerCase();

                return labels[entry] ?? (entry.startsWith('.') ? entry.slice(1).toUpperCase() : entry);
            }),
        ),
    ];
    if (names.length <= 2) {
        return names.join(` ${or} `);
    }

    return `${names.slice(0, -1).join(', ')}, ${or} ${names[names.length - 1]}`;
}

/** "800 KB", "1,5 MB" (Indonesian decimal comma by default). */
export function formatBytes(bytes: number, locale = 'id-ID'): string {
    const format = (value: number) => new Intl.NumberFormat(locale, { maximumFractionDigits: 1 }).format(value);
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${format(bytes / 1024)} KB`;
    }

    return `${format(bytes / (1024 * 1024))} MB`;
}

export type FileProblem = { kind: 'type' | 'size'; file: File };

/** The first rule the file breaks, or null. */
export function checkFile(file: File, accept: readonly string[], maxSize?: number): FileProblem | null {
    if (!matchesAccept(file, accept)) {
        return { kind: 'type', file };
    }
    if (maxSize !== undefined && file.size > maxSize) {
        return { kind: 'size', file };
    }

    return null;
}

/** Stable identity of a picked file, to skip the same file picked twice. */
export function fileKey(file: File): string {
    return `${file.name}:${file.size}:${file.lastModified}`;
}
