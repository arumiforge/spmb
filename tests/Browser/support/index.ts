// Entry point for browser specs (D-210).
export { expect, test } from '@playwright/test';

export { artisan, fixture, type FixtureOptions } from './artisan.ts';
export { HOSTS, PORT, url } from './env.ts';
export { DEMO_SCHOOLS, gotoCentral, gotoSchool, type DemoSchool } from './hosts.ts';
export {
    addVirtualAuthenticator,
    type VirtualAuthenticator,
    type VirtualAuthenticatorOptions,
    type VirtualCredential,
} from './webauthn.ts';
