import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const jsonPath = path.resolve(__dirname, '../../storage/app/migrasi-sahabat/activities.json');
const outputBaseDir = path.resolve(__dirname, '../../storage/app/public/events');

async function downloadFile(url, destPath) {
  const res = await fetch(url);
  if (!res.ok) {
    throw new Error(`HTTP ${res.status}: ${res.statusText}`);
  }
  const arrayBuffer = await res.arrayBuffer();
  await fs.writeFile(destPath, Buffer.from(arrayBuffer));
}

function cleanFilename(rawName) {
  // extract filename from Firebase Storage URL
  try {
    const parsed = new URL(urlDecodeSafe(rawName));
    const segments = parsed.pathname.split('/');
    let last = decodeURIComponent(segments.pop() || 'photo.jpg');
    // strip timestamp prefix if any for cleaner display
    last = last.replace(/^[0-9]+_/, '');
    return last.replace(/[^a-zA-Z0-9._-]/g, '_');
  } catch {
    return 'photo.jpg';
  }
}

function urlDecodeSafe(str) {
  try {
    return decodeURIComponent(str);
  } catch {
    return str;
  }
}

async function main() {
  console.log('='.repeat(65));
  console.log(' 📸 DOWNLOAD FOTO BUKTI DOKUMENTASI EVENT DARI CMS AL-HIKMAH');
  console.log('='.repeat(65));

  const content = await fs.readFile(jsonPath, 'utf-8');
  const activities = JSON.parse(content);

  const activitiesWithPhotos = activities.filter(a => a.photoUrls && a.photoUrls.length > 0);
  console.log(`Ditemukan ${activitiesWithPhotos.length} kegiatan yang memiliki foto dokumentasi.`);

  const catalog = [];
  let totalDownloaded = 0;

  for (const act of activitiesWithPhotos) {
    const actName = act.name.trim();
    const actId = act._id;
    const actFolder = path.join(outputBaseDir, actId);
    await fs.mkdir(actFolder, { recursive: true });

    console.log(`\n📂 [${actName}] (${act.photoUrls.length} foto) -> ${actId}`);

    const actPhotos = [];

    for (let i = 0; i < act.photoUrls.length; i++) {
      const photoUrl = act.photoUrls[i];
      // Extract clean name
      const cleanName = cleanFilename(photoUrl);
      const filename = `${String(i + 1).padStart(2, '0')}_${cleanName}`;
      const destPath = path.join(actFolder, filename);
      const relativeStoragePath = `events/${actId}/${filename}`;

      process.stdout.write(`  ⏳ Mengunduh (${i + 1}/${act.photoUrls.length}) ${filename}... `);

      try {
        await downloadFile(photoUrl, destPath);
        const stat = await fs.stat(destPath);
        const sizeKb = Math.round(stat.size / 1024);
        console.log(`✓ OK (${sizeKb} KB)`);
        
        actPhotos.push({
          index: i + 1,
          filename,
          sizeKb,
          originalUrl: photoUrl,
          localPath: relativeStoragePath
        });
        totalDownloaded++;
      } catch (err) {
        console.log(`❌ Gagal: ${err.message}`);
        actPhotos.push({
          index: i + 1,
          filename,
          error: err.message,
          originalUrl: photoUrl
        });
      }
    }

    catalog.push({
      activityId: actId,
      activityName: actName,
      date: act.date,
      totalPhotos: act.photoUrls.length,
      photos: actPhotos
    });
  }

  // Save catalog JSON
  const catalogPath = path.join(outputBaseDir, 'katalog_dokumentasi.json');
  await fs.writeFile(catalogPath, JSON.stringify(catalog, null, 2), 'utf-8');
  console.log(`\n✓ Katalog dokumentasi disimpan di: ${catalogPath}`);
  console.log(`✓ Total foto berhasil diunduh: ${totalDownloaded} berkas.`);
}

main().catch(console.error);
