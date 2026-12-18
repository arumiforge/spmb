// Icons listed in resources/icons.json under "hugeicons" (run: pnpm icons, then commit the output): compiled from
// the licensed pro/hugeicons into resources/js/icons/icons.generated.tsx for the React frontend (D-132, D-136;
// scripts/lib/hugeicons.mjs). The Pro source itself is never published.
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

import { compile } from './lib/hugeicons.mjs';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const manifest = JSON.parse(readFileSync(join(root, 'resources/icons.json'), 'utf8'));
const entries = manifest.hugeicons ?? [];

const proDir = join(root, 'pro/hugeicons');
if (!existsSync(proDir)) {
    console.error('pro/hugeicons not found: the Hugeicons map was not rebuilt (the committed one stays).');
    process.exit(1);
}

try {
    writeFileSync(join(root, 'resources/js/icons/icons.generated.tsx'), compile(entries, proDir));
} catch (error) {
    console.error(error.message);
    process.exit(1);
}
console.log(`Wrote ${entries.length} Hugeicons to resources/js/icons/icons.generated.tsx`);
