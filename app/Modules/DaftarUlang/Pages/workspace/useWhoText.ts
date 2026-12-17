import { useT } from '@/lib/i18n';

import type { Who } from './types';

/** "Oleh Ani Wijaya pada 1 Maret 2027, 08.00 WIB" (or only the time when the officer is unknown). */
export function useWhoText() {
    const t = useT();

    return (who: Who) => (who.by ? t('DaftarUlang.whoBy', [who.by, who.at]) : t('DaftarUlang.whoAt', [who.at]));
}
