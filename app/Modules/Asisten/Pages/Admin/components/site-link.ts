/**
 * Same check as Modules\Situs\Libraries\SiteLink::normalise(): empty, a page of this website ("/jadwal" or
 * "jadwal") or a full address that starts with https:// or http://. Anything else (javascript:, spaces, "..")
 * is refused; the server checks again.
 */
export function isSiteLink(value: string): boolean {
    const text = value.trim();
    if (text === '') {
        return true;
    }
    if (text.length > 255 || /\s/.test(text)) {
        return false;
    }
    if (/^https?:\/\//i.test(text)) {
        try {
            return new URL(text).hostname !== '';
        } catch {
            return false;
        }
    }
    const path = `/${text.replace(/^\/+/, '')}`;

    return !text.startsWith('//') && !path.includes('..') && /^\/[A-Za-z0-9\-._~/?#=&%+]*$/.test(path);
}
