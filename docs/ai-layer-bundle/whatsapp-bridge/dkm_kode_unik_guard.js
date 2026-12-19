// DKM Hub WhatsApp kode-unik guard (added 2026-10-15, NOT part of Hermes core).
//
// WHY THIS EXISTS: `kode_unik` (the internal matching key for a pending
// zakat/infak/kurban payment, used by `dkm_verifikasi_transfer` to find the
// right transaction) is deliberately kept as the matching mechanism because
// it's the only deterministic/unambiguous way to match a jemaah's receipt
// photo to the right pending transaction (matching by phone number alone
// risks misattributing money if a jemaah has 2+ pending submissions at
// once). But the owner explicitly does NOT want jemaah ever to SEE this
// code in chat (real incident 2026-10-15: AI wrote "(kode unik 142)" in a
// WhatsApp reply). Prompt-only instructions to the AI are not a real
// guarantee (same class of problem as the killswitch bugs) — this module
// gives an actual technical guarantee: it scrubs any currently-active kode
// unik belonging to the DESTINATION number from outgoing text before it
// ever reaches WhatsApp, regardless of what the AI wrote.
//
// HOW: bridge.js calls `redactKodeUnik(chatId, text)` right before sending
// any outgoing AI-authored message (the universal /send and /edit routes).
// It asks DKM Hub's public `/v1/masjid/kode-unik-aktif?kontak=...` endpoint
// (cached briefly per kontak) for the list of kode_unik currently pending
// for that specific recipient, then removes any EXACT whole-number match
// of those codes from the text (word-boundary regex, so a code like "142"
// never accidentally eats part of an unrelated bigger number). Any network
// failure fails OPEN (returns the original text unchanged) — this is a
// polish/leak-prevention layer, not a security gate, so it must never block
// a legitimate message from being delivered.

const DKM_BASE_URL = process.env.DKM_HUB_BASE_URL || 'http://localhost';
const CACHE_MS = 8_000;

const codeCache = new Map(); // kontak -> { codes: string[], fetchedAt }

function normalizeDigits(raw) {
  let d = String(raw || '').replace(/\D/g, '');
  if (d.startsWith('0')) d = '62' + d.slice(1);
  return d;
}

function kontakFromChatId(chatId) {
  // chatId format umum: "628xxxxxxxxx@s.whatsapp.net" atau grup "...@g.us"
  const raw = String(chatId || '').split('@')[0];
  return normalizeDigits(raw);
}

async function fetchActiveCodes(kontak) {
  const now = Date.now();
  const cached = codeCache.get(kontak);
  if (cached && now - cached.fetchedAt < CACHE_MS) return cached.codes;

  const res = await fetch(`${DKM_BASE_URL}/api/v1/masjid/kode-unik-aktif?kontak=${encodeURIComponent(kontak)}`, {
    signal: AbortSignal.timeout(5000),
  });
  const body = await res.json();
  const codes = Array.isArray(body?.data?.kode_unik_aktif) ? body.data.kode_unik_aktif.map(String) : [];

  codeCache.set(kontak, { codes, fetchedAt: now });
  return codes;
}

/**
 * Returns the (possibly redacted) text safe to send to `chatId`. Never
 * throws — any failure returns the original text unchanged.
 */
export async function redactKodeUnik(chatId, text) {
  try {
    if (typeof text !== 'string' || text === '') return text;

    const kontak = kontakFromChatId(chatId);
    if (!kontak) return text; // grup/ID tidak jelas nomornya -- lewati, tidak ada kode unik yang relevan

    const codes = await fetchActiveCodes(kontak);
    if (codes.length === 0) return text;

    let hasil = text;
    for (const kode of codes) {
      if (!kode) continue;
      const pola = new RegExp(`\\b${kode}\\b`, 'g');
      hasil = hasil.replace(pola, '****');
    }
    if (hasil !== text) {
      console.warn('[dkm-kode-unik-guard] kode unik terdeteksi & disamarkan sebelum terkirim ke', kontak);
    }
    return hasil;
  } catch (err) {
    console.warn('[dkm-kode-unik-guard] gagal cek, kirim apa adanya:', err.message);
    return text;
  }
}
