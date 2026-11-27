// Forge's Node (PM2) process runs ./.output/server/index.mjs. After `astro build`,
// write that file so it loads .env and starts Astro's standalone server.
import { mkdirSync, writeFileSync } from 'node:fs';

mkdirSync('.output/server', { recursive: true });
writeFileSync(
  '.output/server/index.mjs',
  `import { existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

for (const f of [process.cwd() + '/.env', fileURLToPath(new URL('../../.env', import.meta.url))]) {
  if (existsSync(f)) { try { process.loadEnvFile(f); } catch {} break; }
}
process.env.HOST ??= '127.0.0.1';
process.env.PORT ??= '4321';
await import('../../dist/server/entry.mjs');
`,
);
console.log('Wrote .output/server/index.mjs');
