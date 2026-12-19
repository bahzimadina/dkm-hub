// DKM Hub WhatsApp killswitch intercept (added 2026-10-15, NOT part of Hermes core).
//
// WHY THIS EXISTS: the admin "Layanan Bot WhatsApp Aktif" toggle (Integrasi
// page) is supposed to make the bot answer NOTHING except a fixed "sedang
// dinonaktifkan" message while off. The AI-driven gate (BaseTool::handle()
// in Laravel, keyed off a `platform` argument the LLM must remember to pass
// on every tool call) only fires when the LLM actually calls a dkm_* tool —
// proven live (2026-10-15): "apakah kamu aktif?" correctly got the nonaktif
// reply (it triggered a tool call), but the very next message "halo" got a
// normal conversational reply because the LLM never called any tool for a
// plain greeting. The owner explicitly asked for "apapun yang dikirimkan"
// (literally anything sent) to get the nonaktif reply while off — that can
// only be guaranteed in deterministic code BEFORE the LLM ever sees the
// message, same reasoning as dkm_login_intercept.js.
//
// HOW: bridge.js calls `tryHandleKillswitch(event)` for every inbound DM
// BEFORE it reaches the Python/LLM queue. It checks DKM Hub's PUBLIC status
// endpoint (cached ~10s so a normal/active bot doesn't hit Laravel on every
// single message), and if the service is off AND this sender's role matches
// the configured block scope (jemaah_saja / non_super_admin / semua), it
// replies with the fixed message directly over the WhatsApp socket and
// swallows the event — the LLM never sees it. Any failure (network,
// endpoint down) falls through to the normal LLM path so this never
// hard-blocks the bot on infra hiccups.
//
// Scope decision mirrors App\Mcp\Support\DkmHub::gerbangKillswitchTool() in
// Laravel exactly — keep both in sync if the scope options ever change.
//
// UPDATE-SAFETY: kept in its own file so `hermes update` overwriting
// bridge.js doesn't delete this logic — only the small call-out inside
// bridge.js (search for "tryHandleKillswitch") needs re-adding if that
// happens.

const DKM_BASE_URL = process.env.DKM_HUB_BASE_URL || 'http://localhost';
// SECURITY FIX (2026-10-17): /api/v1/masjid/user-role used to be callable by
// anyone with no credentials at all (recon risk — confirms which phone
// number is super_admin). It now requires X-Bridge-Secret (same secret
// dkm_login_intercept.js already uses for bridge/request-login) or
// X-Admin-Key. This script only has the bridge secret, so send that.
const DKM_BRIDGE_SECRET = process.env.DKM_WA_BRIDGE_SECRET || '';
const STATUS_CACHE_MS = 10_000;
const ROLE_CACHE_MS = 10_000;

let statusCache = null; // { aktif, blokirUntuk, pesanNonaktif, fetchedAt }
const roleCache = new Map(); // kontak -> { terdaftar, isSuperAdmin, fetchedAt }

function normalizeDigits(raw) {
  let d = String(raw || '').replace(/\D/g, '');
  if (d.startsWith('0')) d = '62' + d.slice(1);
  return d;
}

async function fetchStatus() {
  const now = Date.now();
  if (statusCache && now - statusCache.fetchedAt < STATUS_CACHE_MS) return statusCache;

  const res = await fetch(`${DKM_BASE_URL}/api/v1/masjid/whatsapp-status`, {
    signal: AbortSignal.timeout(6000),
  });
  const body = await res.json();
  const data = body?.data || {};

  statusCache = {
    aktif: data.aktif !== false, // fail-open: kalau respons aneh, anggap aktif (jangan sampai bot mati total karena bug status check)
    blokirUntuk: String(data.blokir_untuk || 'jemaah_saja'),
    pesanNonaktif: String(data.pesan_nonaktif || 'Layanan tanya jawab otomatis WhatsApp sedang dinonaktifkan sementara oleh pengurus DKM. Untuk informasi lebih lanjut, silakan hubungi pengurus masjid.'),
    fetchedAt: now,
  };
  return statusCache;
}

async function fetchRole(kontak) {
  const now = Date.now();
  const cached = roleCache.get(kontak);
  if (cached && now - cached.fetchedAt < ROLE_CACHE_MS) return cached;

  const res = await fetch(`${DKM_BASE_URL}/api/v1/masjid/user-role?kontak=${encodeURIComponent(kontak)}`, {
    headers: DKM_BRIDGE_SECRET ? { 'X-Bridge-Secret': DKM_BRIDGE_SECRET } : {},
    signal: AbortSignal.timeout(6000),
  });
  const body = await res.json();
  const data = body?.data || {};

  const entry = {
    terdaftar: data.terdaftar === true,
    isSuperAdmin: data.is_super_admin === true,
    fetchedAt: now,
  };
  roleCache.set(kontak, entry);
  return entry;
}

/**
 * Returns true if this event was fully handled here (caller must NOT push
 * it to the LLM queue). Returns false to fall through to normal handling.
 */
export async function tryHandleKillswitch(event, { isGroup, senderNumber, chatId, sendText }) {
  try {
    const status = await fetchStatus();
    if (status.aktif) return false; // layanan aktif — tidak ada yang perlu diintersep

    const kontak = normalizeDigits(senderNumber);
    let terblokir;

    if (status.blokirUntuk === 'semua') {
      terblokir = true;
    } else if (!kontak) {
      // Nomor pengirim tidak terbaca sama sekali (mis. @lid tanpa metadata) —
      // tidak bisa dicek perannya, fail-closed (anggap jemaah) demi aman.
      terblokir = true;
    } else {
      const role = await fetchRole(kontak);
      terblokir = status.blokirUntuk === 'non_super_admin'
        ? !role.isSuperAdmin
        : !role.terdaftar; // default: jemaah_saja
    }

    if (!terblokir) return false;

    await sendText(chatId, status.pesanNonaktif);
    return true;
  } catch (err) {
    console.warn('[dkm-killswitch-intercept] failed, falling back to LLM path:', err.message);
    return false;
  }
}
