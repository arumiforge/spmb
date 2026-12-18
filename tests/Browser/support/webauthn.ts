// Virtual authenticator for passkey specs (D-210): Chrome DevTools Protocol `WebAuthn` domain on the page's own CDP
// session, so navigator.credentials.create/get are answered by Chromium's real WebAuthn stack (no JavaScript stub).
import type { CDPSession, Page } from '@playwright/test';

export interface VirtualAuthenticatorOptions {
    protocol?: 'ctap2' | 'u2f';
    transport?: 'internal' | 'usb' | 'nfc' | 'ble' | 'hybrid';
    hasResidentKey?: boolean;
    hasUserVerification?: boolean;
    /** Whether user verification (e.g. a fingerprint) succeeds. */
    isUserVerified?: boolean;
    /** Answer presence checks without a prompt. */
    automaticPresenceSimulation?: boolean;
}

export interface VirtualCredential {
    credentialId: string;
    isResidentCredential: boolean;
    rpId?: string;
    userHandle?: string;
    signCount: number;
}

export interface VirtualAuthenticator {
    cdp: CDPSession;
    authenticatorId: string;
    credentials(): Promise<VirtualCredential[]>;
    setUserVerified(verified: boolean): Promise<void>;
    remove(): Promise<void>;
}

/**
 * Adds a platform passkey authenticator (CTAP2, internal, resident keys, user verification that succeeds) to the
 * page. Chromium only: the CDP session needs a Chromium browser.
 */
export async function addVirtualAuthenticator(
    page: Page,
    options: VirtualAuthenticatorOptions = {},
): Promise<VirtualAuthenticator> {
    const cdp = await page.context().newCDPSession(page);

    await cdp.send('WebAuthn.enable', { enableUI: false });

    const { authenticatorId } = await cdp.send('WebAuthn.addVirtualAuthenticator', {
        options: {
            protocol: 'ctap2',
            transport: 'internal',
            hasResidentKey: true,
            hasUserVerification: true,
            isUserVerified: true,
            automaticPresenceSimulation: true,
            ...options,
        },
    });

    return {
        cdp,
        authenticatorId,
        async credentials() {
            const { credentials } = await cdp.send('WebAuthn.getCredentials', { authenticatorId });

            return credentials;
        },
        async setUserVerified(isUserVerified: boolean) {
            await cdp.send('WebAuthn.setUserVerified', { authenticatorId, isUserVerified });
        },
        async remove() {
            await cdp.send('WebAuthn.removeVirtualAuthenticator', { authenticatorId });
        },
    };
}
