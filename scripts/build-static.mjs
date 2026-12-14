#!/usr/bin/env node
/**
 * Build landing page Next.js sebagai static export (folder out/).
 * Dipakai untuk deploy ke hosting cPanel/PHP di samping aplikasi PHP.
 */
import { spawnSync } from 'node:child_process';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const nextBin = join(root, 'node_modules', 'next', 'dist', 'bin', 'next');

const result = spawnSync(process.execPath, [nextBin, 'build'], {
  stdio: 'inherit',
  cwd: root,
  env: { ...process.env, NEXT_STATIC_EXPORT: '1' },
});

process.exit(result.status ?? 1);
