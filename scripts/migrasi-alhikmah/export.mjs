#!/usr/bin/env node

/**
 * Script Penarik Data / Ekspor CMS Al-Hikmah (SAHABAT) ke DKM Hub
 *
 * Cara penggunaan:
 *   node scripts/migrasi-alhikmah/export.mjs
 *   node scripts/migrasi-alhikmah/export.mjs --email=... --password=...
 */

import fs from 'node:fs/promises';
import path from 'node:path';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';
import { authenticate } from './auth.mjs';
import { fetchCollection } from './firestore.mjs';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

// Konfigurasi Default Al-Hikmah CMS
const CONFIG = {
  adminUrl: 'https://admin.alhikmah-pcv.org/',
  projectId: 'studio-808328902-6aade',
  defaultEmail: 'ridwan@alhikmah-pcv.org',
  defaultOutDir: path.resolve(__dirname, '../../storage/app/migrasi-sahabat'),
  collections: [
    'accounts',
    'bankAccounts',
    'incomes',
    'expenditures',
    'zakat',
    'jemaah',
    'activities',
    'settings'
  ]
};

// Parse CLI Arguments
function parseArgs() {
  const args = process.argv.slice(2);
  const options = {};
  for (const arg of args) {
    if (arg.startsWith('--')) {
      const [key, ...vals] = arg.slice(2).split('=');
      options[key] = vals.join('=');
    }
  }
  return options;
}

function sha256Hex(content) {
  return crypto.createHash('sha256').update(content).digest('hex');
}

async function main() {
  const options = parseArgs();
  const email = options.email || process.env.ALHIKMAH_EMAIL || CONFIG.defaultEmail;
  const password = options.password || process.env.ALHIKMAH_PASSWORD || CONFIG.defaultPassword;
  const outDir = options['out-dir'] || CONFIG.defaultOutDir;

  console.log('='.repeat(60));
  console.log(' 🚀 EKSPOR DATA CMS AL-HIKMAH (SAHABAT) KE DKM HUB');
  console.log('='.repeat(60));
  console.log(` Target CMS : ${CONFIG.adminUrl}`);
  console.log(` Akun       : ${email}`);
  console.log(` Output Dir : ${outDir}`);
  console.log('-'.repeat(60));

  // Pastikan direktori tujuan tersedia
  await fs.mkdir(outDir, { recursive: true });

  // 1. Autentikasi
  console.log('\n[1/3] Melakukan autentikasi ke CMS Al-Hikmah...');
  const auth = await authenticate({
    email,
    password,
    apiKey: process.env.ALHIKMAH_FIREBASE_API_KEY,
  });
  console.log(`✓ Berhasil login! UID: ${auth.localId}`);

  // 2. Tarik Koleksi Data
  console.log('\n[2/3] Mengambil data dari Firestore...');
  const manifestCollections = {};
  const summary = [];

  for (const col of CONFIG.collections) {
    process.stdout.write(`  ⏳ Mengambil koleksi '${col}'... `);
    const docs = await fetchCollection({
      idToken: auth.idToken,
      projectId: CONFIG.projectId,
      collectionId: col,
      pageSize: 300
    });

    const jsonString = JSON.stringify(docs, null, 2);
    const filePath = path.join(outDir, `${col}.json`);
    await fs.writeFile(filePath, jsonString, 'utf-8');

    const hash = sha256Hex(jsonString);
    const shortHash = hash.slice(0, 16);

    manifestCollections[col] = {
      baris: docs.length,
      aggregation: docs.length,
      status: 'OK',
      sha256_16: shortHash,
      berkas: filePath
    };

    summary.push({
      Koleksi: col,
      Jumlah: docs.length,
      File: `${col}.json`,
      SHA256_16: shortHash
    });

    console.log(`✓ ${docs.length} dokumen disimpan.`);
  }

  // 3. Tulis Manifest
  console.log('\n[3/3] Membuat berkas manifest.json...');
  const now = new Date();
  const manifest = {
    sumber: CONFIG.adminUrl,
    diekspor_oleh: email,
    diekspor_pada: now.toISOString(),
    total_berkas: CONFIG.collections.length,
    collections: manifestCollections
  };

  const manifestPath = path.join(outDir, 'manifest.json');
  await fs.writeFile(manifestPath, JSON.stringify(manifest, null, 2), 'utf-8');
  console.log(`✓ Manifest disimpan di ${manifestPath}`);

  // Tampilkan tabel ringkasan
  console.log('\n' + '='.repeat(60));
  console.log(' 📊 RINGKASAN DATA HASIL EKSPOR');
  console.log('='.repeat(60));
  console.table(summary);

  console.log('\n' + '='.repeat(60));
  console.log(' 🎯 LANGKAH SELANJUTNYA UNTUK MEMASUKKAN KE DATABASE DKM HUB:');
  console.log('='.repeat(60));
  console.log('1. Muat data ke tabel staging (Fase 2):');
  console.log('   ./vendor/bin/sail artisan dkm:stage-sahabat');
  console.log('');
  console.log('2. Pratinjau import ke tabel produksi DKM Hub (Dry-Run):');
  console.log('   ./vendor/bin/sail artisan dkm:import-sahabat --dry-run');
  console.log('');
  console.log('3. Eksekusi import sungguhan ke database DKM Hub:');
  console.log('   ./vendor/bin/sail artisan dkm:import-sahabat --force');
  console.log('='.repeat(60) + '\n');
}

main().catch(err => {
  console.error('\n❌ Terjadi kesalahan fatal:', err.message);
  process.exit(1);
});
