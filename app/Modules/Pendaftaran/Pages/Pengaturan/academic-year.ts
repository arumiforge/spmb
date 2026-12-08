/** Academic year codes ("2027/2028", second year = first + 1), like AcademicYearModel::validCode. */
export function isValidYearCode(code: string): boolean {
    const match = /^(\d{4})\/(\d{4})$/.exec(code.trim());

    return match !== null && Number(match[2]) === Number(match[1]) + 1;
}

/**
 * The name to show after the code changed: follows the code ("Tahun Ajaran <code>") while the name is empty or
 * still the automatic one, and leaves a name the user typed alone.
 */
export function followName(name: string, previousCode: string, nextCode: string, template: string): string {
    const auto = (code: string) => template.replace('{0}', code.trim());

    return name.trim() === '' || name === auto(previousCode) ? auto(nextCode) : name;
}
