// Harness smoke test (D-210): the CDP virtual authenticator answers real WebAuthn calls on a school host, so the
// passkey specs of R5 can register and sign in without hardware.
import { addVirtualAuthenticator, expect, gotoSchool, HOSTS, test } from '../support/index.ts';

test('a virtual authenticator creates and uses a passkey on a school host', async ({ page }) => {
    const authenticator = await addVirtualAuthenticator(page);
    await gotoSchool(page, 'satu');

    const created = await page.evaluate(async (rpId) => {
        const credential = (await navigator.credentials.create({
            publicKey: {
                challenge: crypto.getRandomValues(new Uint8Array(32)),
                rp: { id: rpId, name: 'SPMB' },
                user: { id: crypto.getRandomValues(new Uint8Array(16)), name: 'uji', displayName: 'Uji' },
                pubKeyCredParams: [{ type: 'public-key', alg: -7 }],
                authenticatorSelection: {
                    authenticatorAttachment: 'platform',
                    residentKey: 'required',
                    userVerification: 'required',
                },
            },
        })) as PublicKeyCredential | null;

        return credential ? { id: credential.id, type: credential.type } : null;
    }, HOSTS.satu);

    expect(created?.type).toBe('public-key');

    const stored = await authenticator.credentials();
    expect(stored).toHaveLength(1);
    expect(stored[0]?.rpId).toBe(HOSTS.satu);
    expect(stored[0]?.isResidentCredential).toBe(true);

    // Discoverable sign-in: no allowCredentials, the authenticator offers the passkey it holds.
    const asserted = await page.evaluate(async (rpId) => {
        const credential = (await navigator.credentials.get({
            publicKey: {
                challenge: crypto.getRandomValues(new Uint8Array(32)),
                rpId,
                userVerification: 'required',
            },
        })) as PublicKeyCredential | null;

        return credential?.id ?? null;
    }, HOSTS.satu);

    expect(asserted).toBe(created?.id);
    expect((await authenticator.credentials())[0]?.signCount).toBeGreaterThan(0);
});
