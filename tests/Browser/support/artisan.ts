// Test data for browser specs (D-210): every spec creates what it needs through `spmb:testing:fixture`, which runs a
// class from tests/Browser/Fixtures in the given school and prints its result as JSON.
import { execFileSync } from 'node:child_process';

import { ROOT, phpProcessEnv } from './env.ts';

export interface FixtureOptions {
    /** Slug of the school to run in (e.g. `demo-satu`); central when omitted. */
    school?: string;
    /** Passed to the fixture as its `$data` array. */
    data?: Record<string, unknown>;
}

/** Runs an artisan command against the browser test install and returns its standard output. */
export function artisan(args: string[]): string {
    return execFileSync('php', ['artisan', ...args, '--no-interaction'], {
        cwd: ROOT,
        env: phpProcessEnv(),
        encoding: 'utf8',
        stdio: ['ignore', 'pipe', 'inherit'],
    });
}

/** Creates test data with the fixture class `Tests\Browser\Fixtures\<StudlyName>` and returns its result. */
export function fixture<T>(name: string, options: FixtureOptions = {}): T {
    const args = ['spmb:testing:fixture', name, `--data=${JSON.stringify(options.data ?? {})}`];

    if (options.school) {
        args.push(`--school=${options.school}`);
    }

    const lines = artisan(args).trim().split('\n');

    return JSON.parse(lines[lines.length - 1] ?? 'null') as T;
}
