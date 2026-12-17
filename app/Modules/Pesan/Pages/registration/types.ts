import type { MessageRow } from '../riwayat/types';

/**
 * The `messages` prop of the registration page (Modules\Pesan\Services\RegistrationMessages): null when the Pesan
 * module is off or the user may not send messages.
 */
export interface RegistrationMessages {
    /** The latest 50 messages for this child, newest first. */
    items: MessageRow[];
    connected: boolean;
    links: {
        /** Kirim Pesan with this child picked; null for a cancelled registration. */
        send: string | null;
        history: string;
    };
}
