export interface AiConnectionRow {
    id: number;
    name: string;
    provider: string;
    providerLabel: string;
    baseUrl: string | null;
    model: string;
    timeoutSeconds: number;
    maxTokens: number;
    temperature: number | null;
    active: boolean;
    /** Whether a key is saved. The key itself is never sent to the browser. */
    keyStored: boolean;
    /** Only while the connection rests after a failure. */
    restedUntil: string | null;
    lastUsedAt: string | null;
    lastErrorAt: string | null;
    lastError: string | null;
    actions: { update: string; destroy: string; test: string };
}

export interface AiProviderOption {
    value: string;
    label: string;
    needsBaseUrl: boolean;
}

export interface KoneksiAiProps {
    title: string;
    description: string;
    /** AI is switched on for the whole platform (`platform.ai.enabled`). */
    enabled: boolean;
    connections: AiConnectionRow[];
    providers: AiProviderOption[];
    restMinutes: number;
    actions: { store: string; reorder: string; settings: string };
}

/** Result of "Tes koneksi", flashed once. */
export interface AiTestFlash {
    id: number;
    ok: boolean;
    message: string;
    /** What the service answered, already without the key. */
    detail: string | null;
}
