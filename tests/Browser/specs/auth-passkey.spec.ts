// Passkeys (R5): staff add a passkey through the profile endpoints, then sign in with it from the sign-in page
// without a password, using the CDP virtual authenticator (D-210).
import { createAccount, signOut, submitSignIn } from '../support/auth.ts';
import { addVirtualAuthenticator, expect, HOSTS, test } from '../support/index.ts';

test('school staff add a passkey and sign in with it', async ({ page }) => {
    const authenticator = await addVirtualAuthenticator(page);
    const account = createAccount('demo-satu');

    await submitSignIn(page, HOSTS.satu, account.username, account.password);
    await expect(page).toHaveURL(/\/dasbor$/);

    // The profile page of a later stage calls these endpoints; the browser part is the same as resources/js/lib.
    const added = await page.evaluate(async () => {
        const decode = (value: string): ArrayBuffer =>
            Uint8Array.from(atob(value.replace(/-/g, '+').replace(/_/g, '/')), (char) => char.charCodeAt(0)).buffer;
        const encode = (buffer: ArrayBuffer): string =>
            btoa(String.fromCharCode(...new Uint8Array(buffer)))
                .replace(/\+/g, '-')
                .replace(/\//g, '_')
                .replace(/=+$/, '');
        const token = decodeURIComponent(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/.exec(document.cookie)?.[1] ?? '');
        const post = async (path: string, body: object): Promise<Record<string, unknown>> => {
            const response = await fetch(path, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': token,
                },
                body: JSON.stringify(body),
            });

            return { status: response.status, ...((await response.json()) as object) };
        };

        const { options } = (await post('/profil/passkey/opsi', {})) as {
            options: Record<string, unknown> & { challenge: string; user: Record<string, unknown> & { id: string } };
        };
        const credential = (await navigator.credentials.create({
            publicKey: {
                ...options,
                challenge: decode(options.challenge),
                user: { ...options.user, id: decode(options.user.id) },
                excludeCredentials: [],
            } as unknown as PublicKeyCredentialCreationOptions,
        })) as PublicKeyCredential;
        const response = credential.response as AuthenticatorAttestationResponse;

        return post('/profil/passkey', {
            name: 'Laptop uji',
            credential: {
                id: credential.id,
                rawId: encode(credential.rawId),
                type: credential.type,
                authenticatorAttachment: credential.authenticatorAttachment,
                clientExtensionResults: credential.getClientExtensionResults(),
                response: {
                    clientDataJSON: encode(response.clientDataJSON),
                    attestationObject: encode(response.attestationObject),
                    transports: response.getTransports(),
                },
            },
        });
    });

    expect(added.status).toBe(200);
    expect(added.name).toBe('Laptop uji');
    expect(await authenticator.credentials()).toHaveLength(1);

    await signOut(page);

    await page.getByRole('button', { name: 'Masuk dengan Passkey' }).click();
    await expect(page).toHaveURL(/\/dasbor$/);
    await expect(page.getByText(`Selamat datang, ${account.name}!`)).toBeVisible();
});
