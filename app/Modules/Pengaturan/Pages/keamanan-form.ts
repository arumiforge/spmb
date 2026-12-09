import { z } from 'zod';

export interface SecurityRole {
    key: string;
    title: string;
    description: string;
    /** Users of this role with two-step verification on. */
    enabled: number;
    total: number;
}

/** Roles whose users must use two-step verification; the server keeps only known roles. */
export const keamananSchema = z.object({ roles: z.array(z.string()) });

/** Adds or removes one value, keeping the list free of duplicates. */
export function toggleValue(list: readonly string[], value: string, on: boolean): string[] {
    const without = list.filter((item) => item !== value);

    return on ? [...without, value] : without;
}
