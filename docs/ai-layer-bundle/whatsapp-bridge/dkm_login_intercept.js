// DKM Hub login-link intercept (added 2026-10-13, NOT part of Hermes core).
//
// WHY THIS EXISTS: the AI-driven path (dkm_link_login MCP tool) trusts a
// phone number typed by the LLM. An incident proved that's unsafe — the
// model once grabbed the wrong number from its own context and sent a
// super_admin login OTP to the wrong WhatsApp chat. This module closes that
// hole for the single highest-risk action (login link + OTP) by handling it
// in deterministic code, using the phone number Baileys itself verified,
// with ZERO LLM involvement.
//
// HOW: bridge.js calls `tryHandleLoginRequest(event)` for every inbound DM
// BEFORE it reaches the Python/LLM queue. If the message text matches one of
// a few fixed trigger phrases, this module calls DKM Hub's bridge-only
// endpoint directly (guarded by WA_BRIDGE_SECRET, a key the LLM never sees)
// and sends the reply straight back over the same WhatsApp socket. The
// event is then swallowed — the LLM never sees it, so it can't misattribute
// it. Any failure (network, misconfiguration, endpoint down) falls through
// to the normal LLM path so the feature never hard-blocks on local setup.
//
// UPDATE-SAFETY: kept in its own file so `hermes update` overwriting
// bridge.js doesn't delete this logic — only the small call-out inside
// bridge.js (search for "tryHandleLoginRequest") needs re-adding if that
// happens.

const DKM_BASE_URL = process.env.DKM_HUB_BASE_URL || 'http://localhost';
const DKM_BRIDGE_SECRET = process.env.DKM_WA_BRIDGE_SECRET || '';

// Keep this list short and unambiguous — exact (trimmed, lowercased) body
// matches only, so normal conversation is never swallowed by accident.
const LOGIN_TRIGGERS = new Set([
  'login',
  '/login',
  'minta link login',
  'mau link login',
  'link login',
  'minta link',
  'mau minta link',
  'mau minta link login',
]);

function normalizeDigits(raw) {
  let d = String(raw || '').replace(/\D/g, '');
  if (d.startsWith('0')) d = '62' + d.slice(1);
  return d;
}

/**
 * Returns true if this event was fully handled here (caller must NOT push
 * it to the LLM queue). Returns false to fall through to normal handling.
 */
export async function tryHandleLoginRequest(event, { isGroup, senderNumber, chatId, sendText }) {
  if (!DKM_BRIDGE_SECRET) return false; // not configured — fall through silently
  if (isGroup) return false; // OTP never allowed in groups, same rule as the MCP tool
  const body = String(event?.body || '').trim().toLowerCase();
  if (!LOGIN_TRIGGERS.has(body)) return false;

  const kontak = normalizeDigits(senderNumber);
  if (!kontak) return false;

  try {
    const res = await fetch(`${DKM_BASE_URL}/api/v1/masjid/bridge/request-login`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Bridge-Secret': DKM_BRIDGE_SECRET,
      },
      body: JSON.stringify({ kontak }),
      signal: AbortSignal.timeout(10000),
    });
    const data = await res.json().catch(() => null);
    if (!data) return false; // unexpected response shape — let the AI handle it conversationally

    const reply = data.wa_reply || data.message || 'Maaf, link login tidak bisa dibuat sekarang.';
    await sendText(chatId, reply);
    return true;
  } catch (err) {
    console.warn('[dkm-login-intercept] failed, falling back to LLM path:', err.message);
    return false;
  }
}
