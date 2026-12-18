/**
 * Passkeys (WebAuthn) in the browser: turns the server's JSON options into what `navigator.credentials` wants,
 * and the browser's answer back into JSON (base64url fields), then posts it with the CSRF cookie. The server
 * endpoints answer `{ options }`, and after sign-in `{ redirect }`; a refusal is a 422 with `message`.
 */

type Json = Record<string, unknown>;

/** Why a passkey step did not finish: the person cancelled, the device has no passkey support, or the server said no. */
export class PasskeyError extends Error {
    readonly kind: 'cancelled' | 'unsupported' | 'refused';

    /** `message`: the server's own words, when it sent any. */
    constructor(kind: 'cancelled' | 'unsupported' | 'refused', message = '') {
        super(message);
        this.kind = kind;
    }
}

export function passkeysSupported(): boolean {
    return typeof window !== 'undefined' && typeof window.PublicKeyCredential === 'function' && !!navigator.credentials;
}

export function base64urlToBuffer(value: string): ArrayBuffer {
    const base64 = value
        .replace(/-/g, '+')
        .replace(/_/g, '/')
        .padEnd(Math.ceil(value.length / 4) * 4, '=');
    const binary = atob(base64);
    const bytes = new Uint8Array(binary.length);

    for (let index = 0; index < binary.length; index++) {
        bytes[index] = binary.charCodeAt(index);
    }

    return bytes.buffer;
}

export function bufferToBase64url(buffer: ArrayBuffer | ArrayBufferView): string {
    const bytes =
        buffer instanceof ArrayBuffer
            ? new Uint8Array(buffer)
            : new Uint8Array(buffer.buffer, buffer.byteOffset, buffer.byteLength);
    let binary = '';

    for (const byte of bytes) {
        binary += String.fromCharCode(byte);
    }

    return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

function withIds(list: unknown): PublicKeyCredentialDescriptor[] | undefined {
    if (!Array.isArray(list)) {
        return undefined;
    }

    return list.map(
        (item: Json) => ({ ...item, id: base64urlToBuffer(String(item.id)) }) as PublicKeyCredentialDescriptor,
    );
}

/** Options for `navigator.credentials.get()` from the server's JSON. */
export function requestOptions(json: Json): PublicKeyCredentialRequestOptions {
    return {
        ...json,
        challenge: base64urlToBuffer(String(json.challenge)),
        allowCredentials: withIds(json.allowCredentials),
    } as PublicKeyCredentialRequestOptions;
}

/** Options for `navigator.credentials.create()` from the server's JSON. */
export function creationOptions(json: Json): PublicKeyCredentialCreationOptions {
    const user = json.user as Json;

    return {
        ...json,
        challenge: base64urlToBuffer(String(json.challenge)),
        user: { ...user, id: base64urlToBuffer(String(user.id)) },
        excludeCredentials: withIds(json.excludeCredentials),
    } as PublicKeyCredentialCreationOptions;
}

/** The browser's answer as the JSON the server reads (WebAuthn Level 3 shape). */
export function credentialJson(credential: PublicKeyCredential): Json {
    const response = credential.response;
    const fields: Json = { clientDataJSON: bufferToBase64url(response.clientDataJSON) };

    if ('attestationObject' in response) {
        const attestation = response as AuthenticatorAttestationResponse;
        fields.attestationObject = bufferToBase64url(attestation.attestationObject);
        fields.transports = attestation.getTransports?.() ?? [];
    } else {
        const assertion = response as AuthenticatorAssertionResponse;
        fields.authenticatorData = bufferToBase64url(assertion.authenticatorData);
        fields.signature = bufferToBase64url(assertion.signature);
        fields.userHandle = assertion.userHandle ? bufferToBase64url(assertion.userHandle) : null;
    }

    return {
        id: credential.id,
        rawId: bufferToBase64url(credential.rawId),
        type: credential.type,
        authenticatorAttachment: credential.authenticatorAttachment ?? null,
        clientExtensionResults: credential.getClientExtensionResults(),
        response: fields,
    };
}

function csrfToken(): string {
    const value = /(?:^|;\s*)XSRF-TOKEN=([^;]+)/.exec(document.cookie)?.[1];

    return value ? decodeURIComponent(value) : '';
}

/** POSTs JSON with the CSRF cookie; a 422 (or any failure) becomes a PasskeyError with the server's message. */
export async function postJson(url: string, body: Json = {}): Promise<Json> {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify(body),
    });
    const data = (await response.json().catch(() => ({}))) as Json;

    if (!response.ok) {
        throw new PasskeyError('refused', typeof data.message === 'string' ? data.message : '');
    }

    return data;
}

function asCancelled(error: unknown): never {
    if (error instanceof PasskeyError) {
        throw error;
    }

    // NotAllowedError: the person closed the prompt or it timed out; nothing to explain beyond "cancelled".
    throw new PasskeyError(error instanceof DOMException && error.name === 'NotAllowedError' ? 'cancelled' : 'refused');
}

/** Signs in with a passkey; resolves to the page to open next. */
export async function signInWithPasskey(urls: { options: string; signIn: string }, remember = false): Promise<string> {
    if (!passkeysSupported()) {
        throw new PasskeyError('unsupported');
    }

    const { options } = await postJson(urls.options);
    let credential: Credential | null;

    try {
        credential = await navigator.credentials.get({ publicKey: requestOptions(options as Json) });
    } catch (error) {
        asCancelled(error);
    }

    if (!(credential instanceof PublicKeyCredential)) {
        throw new PasskeyError('cancelled');
    }

    const result = await postJson(urls.signIn, { credential: credentialJson(credential), remember });

    return String(result.redirect);
}

/** Adds a passkey to the signed-in account; resolves to the server's answer (`id`, `name`, `message`). */
export async function registerPasskey(urls: { options: string; store: string }, name: string): Promise<Json> {
    if (!passkeysSupported()) {
        throw new PasskeyError('unsupported');
    }

    const { options } = await postJson(urls.options);
    let credential: Credential | null;

    try {
        credential = await navigator.credentials.create({ publicKey: creationOptions(options as Json) });
    } catch (error) {
        asCancelled(error);
    }

    if (!(credential instanceof PublicKeyCredential)) {
        throw new PasskeyError('cancelled');
    }

    return postJson(urls.store, { name, credential: credentialJson(credential) });
}
