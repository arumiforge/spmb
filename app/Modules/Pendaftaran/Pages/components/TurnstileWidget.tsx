import { useEffect, useRef } from 'react';

import type { TurnstileProps } from './types';

/** Token of the hidden test input when the check is on but no site key exists (fake verifier, tests). */
export const FAKE_TURNSTILE_TOKEN = 'uji-turnstile';

const SCRIPT_ID = 'cf-turnstile-script';
const SCRIPT_URL = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';

interface TurnstileApi {
    render: (element: HTMLElement, options: Record<string, unknown>) => string;
    reset: (id?: string) => void;
    remove: (id?: string) => void;
}

declare global {
    interface Window {
        turnstile?: TurnstileApi;
    }
}

function loadScript(): Promise<TurnstileApi> {
    return new Promise((resolve, reject) => {
        if (window.turnstile) {
            resolve(window.turnstile);

            return;
        }
        let script = document.getElementById(SCRIPT_ID) as HTMLScriptElement | null;
        if (!script) {
            script = document.createElement('script');
            script.id = SCRIPT_ID;
            script.src = SCRIPT_URL;
            script.async = true;
            script.defer = true;
            document.head.appendChild(script);
        }
        script.addEventListener('load', () =>
            window.turnstile ? resolve(window.turnstile) : reject(new Error('turnstile')),
        );
        script.addEventListener('error', () => reject(new Error('turnstile')));
    });
}

export interface TurnstileWidgetProps {
    turnstile: TurnstileProps;
    locale: string;
    /** The token, or '' when it expired or failed. */
    onToken: (token: string) => void;
    /** Bumped by the parent to get a fresh token after a refused send. */
    resetKey?: number;
}

/**
 * Cloudflare Turnstile before sending (D-245), only when the props say it is needed; the script loads in an effect
 * (never during the server render). Without a site key (fake verifier) a hidden input carries a test token.
 */
export function TurnstileWidget({ turnstile, locale, onToken, resetKey = 0 }: TurnstileWidgetProps) {
    const box = useRef<HTMLDivElement>(null);
    const tokenRef = useRef(onToken);
    useEffect(() => {
        tokenRef.current = onToken;
    });
    const siteKey = turnstile.required ? turnstile.site_key : null;

    useEffect(() => {
        if (turnstile.required && !siteKey) {
            tokenRef.current(FAKE_TURNSTILE_TOKEN);
        }
    }, [turnstile.required, siteKey, resetKey]);

    useEffect(() => {
        if (!siteKey || !box.current) {
            return;
        }
        let widget: string | null = null;
        let api: TurnstileApi | null = null;
        let gone = false;
        const element = box.current;

        loadScript()
            .then((loaded) => {
                if (gone) {
                    return;
                }
                api = loaded;
                widget = loaded.render(element, {
                    sitekey: siteKey,
                    language: locale,
                    callback: (token: string) => tokenRef.current(token),
                    'expired-callback': () => tokenRef.current(''),
                    'error-callback': () => tokenRef.current(''),
                });
            })
            .catch(() => tokenRef.current(''));

        return () => {
            gone = true;
            if (api && widget) {
                api.remove(widget);
            }
        };
    }, [siteKey, locale, resetKey]);

    if (!turnstile.required) {
        return null;
    }
    if (!siteKey) {
        return (
            <input type="hidden" name="turnstile_token" value={FAKE_TURNSTILE_TOKEN} data-testid="daftar-turnstile" />
        );
    }

    return <div ref={box} className="min-h-[65px]" data-testid="daftar-turnstile" />;
}
