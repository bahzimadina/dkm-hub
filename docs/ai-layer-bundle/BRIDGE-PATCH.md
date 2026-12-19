# Patch untuk `bridge.js` (Hermes core) — WAJIB diterapkan manual

`bridge.js` adalah file INTI Hermes (bukan milik DKM Hub), jadi file itu
SENDIRI tidak dibundel di sini (bisa beda versi/beda struktur di instalasi
Hermes tim baru, dan ketimpa isi placeholder akan lebih berbahaya daripada
membantu). Yang perlu dilakukan: tambahkan 3 blok kode di bawah ini ke
`bridge.js` milik instalasi Hermes baru, di lokasi yang sesuai.

## 1. Import di bagian atas file (dekat import lain)

```js
import { tryHandleLoginRequest } from './dkm_login_intercept.js';
import { tryHandleKillswitch } from './dkm_killswitch_intercept.js';
import { redactKodeUnik } from './dkm_kode_unik_guard.js';
```

## 2. Intercept killswitch + login — di loop penerima pesan masuk (inbound),
SEBELUM pesan di-push ke `messageQueue` (antrian LLM)

Urutan WAJIB: killswitch dicek DULUAN, baru login — supaya kalau layanan
lagi dimatikan, "minta link login" pun tidak lolos.

```js
// DKM Hub killswitch intercept: kalau layanan WhatsApp dimatikan dari
// dashboard admin, SEMUA pesan dari pengirim yang kena scope block harus
// dibalas pesan nonaktif tetap -- termasuk basa-basi yang tidak pernah
// memicu tool call (makanya harus dicek di sini, sebelum LLM sama sekali).
try {
  const killHandled = await tryHandleKillswitch(event, {
    isGroup,
    senderNumber,
    chatId,
    sendText: async (toChatId, text) => {
      const chunks = splitLongMessage(formatOutgoingMessage(text));
      for (let i = 0; i < chunks.length; i += 1) {
        const { content: payload, options } = buildTextSendPayload(chunks[i], { chatId: toChatId, messageStore });
        const sent = await sendWithTimeout(toChatId, payload, options);
        trackSentMessageId(sent);
        messageStore.remember(sent);
        if (chunks.length > 1 && i < chunks.length - 1) await sleep(CHUNK_DELAY_MS);
      }
    },
  });
  if (killHandled) continue;
} catch (err) {
  console.warn('[dkm-killswitch-intercept] unexpected error, falling back to LLM path:', err.message);
}

// DKM Hub login-link intercept: tangani "minta link login" di kode
// deterministik pakai nomor yang DIVERIFIKASI Baileys sendiri, bukan lewat
// LLM (cegah LLM salah kirim OTP ke nomor yang salah).
try {
  const handled = await tryHandleLoginRequest(event, {
    isGroup,
    senderNumber,
    chatId,
    sendText: async (toChatId, text) => {
      const chunks = splitLongMessage(formatOutgoingMessage(text));
      for (let i = 0; i < chunks.length; i += 1) {
        const { content: payload, options } = buildTextSendPayload(chunks[i], { chatId: toChatId, messageStore });
        const sent = await sendWithTimeout(toChatId, payload, options);
        trackSentMessageId(sent);
        messageStore.remember(sent);
        if (chunks.length > 1 && i < chunks.length - 1) await sleep(CHUNK_DELAY_MS);
      }
    },
  });
  if (handled) continue;
} catch (err) {
  console.warn('[dkm-login-intercept] unexpected error, falling back to LLM path:', err.message);
}
```

Catatan: `continue` di atas mengasumsikan kode ini ada DI DALAM sebuah loop
(iterasi per pesan masuk). Sesuaikan jadi `return`/skip logic yang setara
kalau struktur loop bridge.js versi baru beda.

## 3. Redaksi kode unik — di endpoint kirim pesan keluar (`/send`, `/edit`,
atau endpoint sejenis yang mengirim teks ke WhatsApp)

```js
const pesanAman = await redactKodeUnik(chatId, message);
// pakai `pesanAman` (bukan `message` mentah) sebagai teks yang benar2 dikirim
```

Ini jaring pengaman TEKNIS (bukan cuma instruksi prompt) supaya kode unik
pembayaran (lihat skill `dkm-hub` bagian "Pengajuan & verifikasi pembayaran")
tidak pernah ke-expose ke chat jemaah walau AI lupa aturan prompt-nya.

## Kenapa ini bukan auto-apply

`hermes update` menimpa `bridge.js` ke versi bawaan Hermes terbaru —
HILANGKAN patch di atas tanpa peringatan apa pun. Setiap kali update Hermes,
cek ulang 3 blok ini masih ada (`grep -n "dkm_login_intercept\|dkm_killswitch_intercept\|dkm_kode_unik_guard" bridge.js`)
dan tambahkan lagi kalau hilang.
