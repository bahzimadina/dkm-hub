/**
 * Modul Autentikasi CMS Al-Hikmah (SAHABAT Firebase Auth)
 */
export async function authenticate({
  email,
  password,
  apiKey = process.env.ALHIKMAH_FIREBASE_API_KEY
}) {
  const url = `https://identitytoolkit.googleapis.com/v1/accounts:signInWithPassword?key=${apiKey}`;

  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      email,
      password,
      returnSecureToken: true
    })
  });

  const data = await res.json();
  if (!res.ok) {
    const errMsg = data.error?.message || JSON.stringify(data);
    throw new Error(`[Auth Error] Gagal login ke CMS Al-Hikmah (${res.status}): ${errMsg}`);
  }

  return {
    idToken: data.idToken,
    refreshToken: data.refreshToken,
    expiresIn: data.expiresIn,
    localId: data.localId,
    email: data.email
  };
}
