import { z } from 'zod';

/** One module as ModuleRegistry::info() describes it. */
export interface FeatureModule {
    name: string;
    label: string;
    description: string;
    icon: string;
    core: boolean;
    enabled: boolean;
    requires: string[];
}

export const fiturSchema = z.object({ aktif: z.array(z.string()) });

/** Optional modules that are on now: the starting value of the switches. */
export function initialOn(modules: readonly FeatureModule[]): string[] {
    return modules.filter((module) => !module.core && module.enabled).map((module) => module.name);
}

/**
 * Modules this one needs that would be off with the chosen switches (same rule as ModuleRegistry::isEnabled:
 * core modules are always on, a module is on when its switch is on and everything it needs is on).
 */
export function missingRequirements(
    name: string,
    modules: readonly FeatureModule[],
    on: readonly string[],
    seen: readonly string[] = [],
): string[] {
    const byName = new Map(modules.map((module) => [module.name, module]));
    const module = byName.get(name);
    if (!module) {
        return [];
    }

    return module.requires.filter((required) => !isOn(required, byName, on, [...seen, name]));
}

function isOn(
    name: string,
    byName: Map<string, FeatureModule>,
    on: readonly string[],
    seen: readonly string[],
): boolean {
    const module = byName.get(name);
    if (!module) {
        return false;
    }
    if (module.core) {
        return true;
    }
    if (!on.includes(name) || seen.includes(name)) {
        return false;
    }

    return module.requires.every((required) => isOn(required, byName, on, [...seen, name]));
}

/** "Pendaftaran" or "Pendaftaran dan Situs" or "A, B, dan C". */
export function joinLabels(labels: readonly string[]): string {
    if (labels.length <= 2) {
        return labels.join(' dan ');
    }

    return `${labels.slice(0, -1).join(', ')}, dan ${labels[labels.length - 1]}`;
}
