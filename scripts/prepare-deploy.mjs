#!/usr/bin/env node
/**
 * Menyusun folder deploy/ siap-upload ke hosting cPanel:
 *   deploy/web/        -> isi public_html/ (landing page Next.js)
 *   deploy/organizer/  -> isi public_html/organizer/ (aplikasi PHP event & admin)
 *
 * Jalankan `npm run build:static` lebih dulu agar folder out/ tersedia.
 */
import { cpSync, existsSync, mkdirSync, rmSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const outDir = join(root, 'out');
const deployDir = join(root, 'deploy');
const webDir = join(deployDir, 'web');
const phpDir = join(deployDir, 'organizer');

if (!existsSync(join(outDir, 'index.html'))) {
  console.error('Folder out/ belum ada. Jalankan "npm run build:static" terlebih dahulu.');
  process.exit(1);
}

rmSync(deployDir, { recursive: true, force: true });
mkdirSync(webDir, { recursive: true });
mkdirSync(phpDir, { recursive: true });

// 1. Landing page Next.js (static export) ke root domain.
cpSync(outDir, webDir, { recursive: true });

// 2. Aplikasi PHP ke subfolder /organizer.
const phpFiles = [
  'index.php',
  'event.php',
  'admin.php',
  'sertifikat.php',
  'cek.php',
  'sitemap.php',
  '.htaccess',
  'config.example.php',
];
for (const file of phpFiles) {
  cpSync(join(root, file), join(phpDir, file));
}

for (const dir of ['api', 'lib']) {
  cpSync(join(root, dir), join(phpDir, dir), { recursive: true });
}

// Aset statis aplikasi (tanpa hasil upload peserta/admin).
const runtimeDirs = ['certificates', 'flyers', 'invoices', 'payment-proofs'];
cpSync(join(root, 'assets'), join(phpDir, 'assets'), {
  recursive: true,
  filter: (source) => {
    const relative = source.slice(join(root, 'assets').length + 1).replace(/\\/g, '/');
    return !runtimeDirs.some((dir) => relative === dir || relative.startsWith(dir + '/'));
  },
});

// Folder runtime yang harus ada dan bisa ditulis server.
for (const dir of ['data', ...runtimeDirs.map((name) => join('assets', name))]) {
  const target = join(phpDir, dir);
  mkdirSync(target, { recursive: true });
  writeFileSync(join(target, '.gitkeep'), '');
}

console.log('Paket deploy siap:');
console.log('  deploy/web/        -> upload ke public_html/ (root domain)');
console.log('  deploy/organizer/  -> upload ke public_html/organizer/');
console.log('');
console.log('Jangan lupa membuat config.php di public_html/organizer/ (salin dari config.example.php).');
