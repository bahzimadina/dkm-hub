#!/usr/bin/env node
/**
 * Dynamic Color (M3) — generator palet dari gambar sumber (FR-TEMA-01).
 *
 * Dipanggil sekali per permintaan generate (bukan proses yang terus
 * menyala) dari App\Services\DynamicThemeService lewat Illuminate\Support\Facades\Process.
 *
 * Pakai:
 *   node generate-theme.mjs <path-gambar> [--dark]
 *
 * Output: JSON ke stdout — { seed_hex, scheme: { light: {...tokens}, dark: {...tokens} } }
 * Error (gambar tidak valid dll): JSON { error: "..." } + exit code 1.
 *
 * Catatan versi: @material/material-color-utilities DIKUNCI ke 0.3.0 --
 * versi 0.4.0 punya bug packaging asli dari Google (import relatif tanpa
 * ekstensi .js di dynamiccolor/color_spec_2025.js, melanggar resolusi ESM
 * Node standar) sehingga `import` apa pun dari paket itu gagal total.
 * 0.3.0 tidak punya file itu sama sekali dan sudah cukup -- kita cuma pakai
 * themeFromSourceColor/QuantizerCelebi/Score/Hct, bukan varian skema 2025
 * (expressive/vibrant/dll) yang butuh color_spec_2025.
 */

import sharp from 'sharp';
import {
  QuantizerCelebi,
  Score,
  Hct,
  themeFromSourceColor,
} from '@material/material-color-utilities';

function keluarError(pesan) {
  process.stdout.write(JSON.stringify({ error: pesan }) + '\n');
  process.exit(1);
}

function argbToHex(argb) {
  const r = (argb >> 16) & 255;
  const g = (argb >> 8) & 255;
  const b = argb & 255;
  return '#' + [r, g, b].map((v) => v.toString(16).padStart(2, '0')).join('');
}

/** Ambil kode warna dominan (seed) dari gambar, pakai algoritma kuantisasi
 *  resmi Google (Celebi) + Score -- sama persis pola "Material You" Android
 *  yang ambil warna dari wallpaper, cuma di Node pakai `sharp` buat decode
 *  piksel mentah (bukan Canvas/Image browser yang tidak ada di sini). */
async function seedColorDariGambar(pathGambar) {
  // Resize kecil (128x128) -- Quantizer tidak butuh resolusi penuh, dan ini
  // mempercepat kuantisasi puluhan ribu piksel jadi beberapa ribu saja.
  const { data, info } = await sharp(pathGambar)
    .resize(128, 128, { fit: 'inside' })
    .ensureAlpha()
    .raw()
    .toBuffer({ resolveWithObject: true });

  const pixelCount = info.width * info.height;
  const pixels = [];
  for (let i = 0; i < pixelCount; i++) {
    const offset = i * 4;
    const r = data[offset];
    const g = data[offset + 1];
    const b = data[offset + 2];
    const a = data[offset + 3];
    if (a < 128) continue; // lewati piksel transparan (umum di logo PNG)
    // ARGB 32-bit seperti yang diharapkan QuantizerCelebi
    const argb = (255 << 24) | (r << 16) | (g << 8) | b;
    pixels.push(argb >>> 0);
  }

  if (pixels.length === 0) {
    throw new Error('Gambar tidak punya piksel buram (semua transparan?) -- tidak bisa diambil warnanya.');
  }

  const quantResult = QuantizerCelebi.quantize(pixels, 128);
  const ranked = Score.score(quantResult);

  if (!ranked || ranked.length === 0) {
    throw new Error('Gagal menentukan warna dominan dari gambar ini.');
  }

  return ranked[0]; // ARGB int warna seed terpilih
}

/** Nilai default internal Score.score() milik Google (biru khas Google) --
 *  ini BUKAN hasil analisis gambar, melainkan fallback hardcoded di
 *  material-color-utilities saat SEMUA kandidat warna terlalu rendah
 *  chroma (kejenuhan) utk dianggap layak jadi warna brand. Kejadian pasti
 *  untuk gambar monokrom/hitam-putih (banyak logo masjid: kaligrafi/siluet
 *  hitam) -- source color biru Google itu TIDAK ADA HUBUNGANNYA dgn logo.
 */
const GOOGLE_DEFAULT_ARGB = 0xff4285f4;

/** Fallback warna brand DKM Hub (hijau tua #003626) dipakai saat logo
 *  sumber ternyata monokrom -- lebih masuk akal drpd biru Google asing. */
const BRAND_HIJAU_ARGB = 0xff003626;

/** Ambang chroma HCT -- di bawah ini warna dianggap "nyaris abu-abu",
 *  tidak layak jadi identitas warna meski bukan persis default Google. */
const AMBANG_CHROMA_MONOKROM = 5;


/** Kontras relatif WCAG antara dua warna hex (luminance formula resmi). */
function luminance(hex) {
  const c = hex.replace('#', '');
  const [r, g, b] = [0, 2, 4].map((i) => parseInt(c.slice(i, i + 2), 16) / 255);
  const lin = (v) => (v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4));
  return 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b);
}

function rasioKontras(hexA, hexB) {
  const la = luminance(hexA);
  const lb = luminance(hexB);
  const terang = Math.max(la, lb);
  const gelap = Math.min(la, lb);
  return (terang + 0.05) / (gelap + 0.05);
}

/** Daftar pasangan role M3 yang WAJIB AA (>=4.5:1) -- dicek, bukan diblokir
 *  keras (HCT secara desain hampir selalu memenuhi ini di tone standar,
 *  tapi kita tetap verifikasi karena ini project yang sudah pernah kena
 *  bug kontras nyata). */
const PASANGAN_KONTRAS = [
  ['primary', 'onPrimary'],
  ['primaryContainer', 'onPrimaryContainer'],
  ['secondary', 'onSecondary'],
  ['secondaryContainer', 'onSecondaryContainer'],
  ['tertiary', 'onTertiary'],
  ['tertiaryContainer', 'onTertiaryContainer'],
  ['error', 'onError'],
  ['errorContainer', 'onErrorContainer'],
  ['surface', 'onSurface'],
  ['surfaceVariant', 'onSurfaceVariant'],
];

function skemaKeHex(scheme) {
  const keluar = {};
  for (const [kunci, nilai] of Object.entries(scheme.toJSON ? scheme.toJSON() : scheme)) {
    if (typeof nilai === 'number') {
      keluar[kunci] = argbToHex(nilai);
    }
  }
  return keluar;
}

async function main() {
  const argv = process.argv.slice(2);
  const idxSeed = argv.indexOf('--seed');

  try {
    let seedArgb;
    let monokrom = false;
    let sumberMode; // 'gambar' | 'manual'

    if (idxSeed !== -1) {
      // Mode manual: admin pilih warna sendiri lewat color picker --
      // skip baca gambar sama sekali, langsung themeFromSourceColor(hex).
      const hexManual = argv[idxSeed + 1];
      if (!hexManual || !/^#?[0-9a-fA-F]{6}$/.test(hexManual)) {
        keluarError('Warna manual tidak valid, harus format hex 6 digit (mis. #003626).');
        return;
      }
      const bersih = hexManual.replace('#', '');
      seedArgb = (255 << 24) | parseInt(bersih, 16);
      seedArgb = seedArgb >>> 0;
      sumberMode = 'manual';
    } else {
      const pathGambar = argv[0];
      if (!pathGambar) {
        keluarError('Butuh path gambar sebagai argumen pertama, atau --seed <hex> utk mode manual.');
        return;
      }
      seedArgb = await seedColorDariGambar(pathGambar);
      sumberMode = 'gambar';

      // Deteksi monokrom: baik karena jatuh ke fallback internal Google
      // PERSIS, ATAU chroma hasil Score.score() ternyata tetap rendah
      // (kasus lain selain exact match, mis. abu-abu gelap dgn sedikit hue).
      const hctTerpilih = Hct.fromInt(seedArgb);
      if ((seedArgb >>> 0) === GOOGLE_DEFAULT_ARGB || hctTerpilih.chroma < AMBANG_CHROMA_MONOKROM) {
        monokrom = true;
        seedArgb = BRAND_HIJAU_ARGB;
      }
    }

    const seedHex = argbToHex(seedArgb);

    const theme = themeFromSourceColor(seedArgb);

    const light = skemaKeHex(theme.schemes.light);
    const dark = skemaKeHex(theme.schemes.dark);

    const peringatanKontras = [];
    for (const [a, b] of PASANGAN_KONTRAS) {
      if (!light[a] || !light[b]) continue;
      const rasio = rasioKontras(light[a], light[b]);
      if (rasio < 4.5) {
        peringatanKontras.push({ pasangan: `${a}/${b}`, rasio: Number(rasio.toFixed(2)) });
      }
    }

    process.stdout.write(JSON.stringify({
      seed_hex: seedHex,
      sumber_mode: sumberMode,
      monokrom,
      scheme: { light, dark },
      peringatan_kontras: peringatanKontras,
    }) + '\n');
  } catch (err) {
    keluarError(err && err.message ? err.message : String(err));
  }
}

main();
