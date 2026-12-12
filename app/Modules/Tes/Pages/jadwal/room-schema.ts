import { z } from 'zod';

import type { RoomRow } from './types';

export type Translate = (
    key: string,
    replacements?: Record<string, string | number> | Array<string | number>,
) => string;

export interface RoomLimits {
    capacityMax: number;
    nameMax: number;
    locationMax: number;
    orderMax: number;
}

/**
 * Rules of the room form (Tes/Ruang). The server checks the same in Modules\Tes\Controllers\Ruang::save():
 * a name not used by another room, a capacity of 1…999 seats, an optional location and display order.
 */
export function roomSchema(t: Translate, limits: RoomLimits, otherNames: string[]) {
    const taken = new Set(otherNames.map((name) => name.trim().toLowerCase()));
    const whole = (max: number, message: string, optional = false) =>
        z
            .string()
            .trim()
            .refine((value) => (optional && value === '') || (/^\d+$/.test(value) && Number(value) <= max), message);

    return z.object({
        name: z
            .string()
            .trim()
            .min(1)
            .max(limits.nameMax)
            .refine((value) => !taken.has(value.toLowerCase()), t('TesJadwal.roomNameTaken')),
        capacity: whole(limits.capacityMax, t('TesJadwal.roomCapacityError', [limits.capacityMax])).refine(
            (value) => Number(value) >= 1,
            t('TesJadwal.roomCapacityError', [limits.capacityMax]),
        ),
        location: z.string().trim().max(limits.locationMax),
        sort_order: whole(limits.orderMax, t('TesJadwal.roomOrderError', [limits.orderMax]), true),
        is_active: z.boolean(),
    });
}

export type RoomInput = z.input<ReturnType<typeof roomSchema>>;

/** Form values of a room (or of a new one, which goes after the others). */
export function roomValues(room: RoomRow | null, rooms: RoomRow[]): RoomInput {
    if (room) {
        return {
            name: room.name,
            capacity: String(room.capacity),
            location: room.location,
            sort_order: String(room.sortOrder),
            is_active: room.active,
        };
    }
    const last = rooms.reduce((max, row) => Math.max(max, row.sortOrder), 0);

    return { name: '', capacity: '', location: '', sort_order: String(last + 1), is_active: true };
}
