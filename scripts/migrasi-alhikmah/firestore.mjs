/**
 * Modul Interaksi Firestore REST API
 */

export function parseFirestoreValue(val) {
  if (val === null || val === undefined) return null;
  if ('stringValue' in val) return val.stringValue;
  if ('integerValue' in val) return parseInt(val.integerValue, 10);
  if ('doubleValue' in val) return parseFloat(val.doubleValue);
  if ('booleanValue' in val) return val.booleanValue;
  if ('timestampValue' in val) return val.timestampValue;
  if ('nullValue' in val) return null;
  if ('mapValue' in val) {
    const obj = {};
    const fields = val.mapValue.fields || {};
    for (const [k, v] of Object.entries(fields)) {
      obj[k] = parseFirestoreValue(v);
    }
    return obj;
  }
  if ('arrayValue' in val) {
    const list = val.arrayValue.values || [];
    return list.map(parseFirestoreValue);
  }
  if ('referenceValue' in val) return val.referenceValue;
  if ('geoPointValue' in val) return val.geoPointValue;
  return val;
}

export function parseFirestoreDoc(doc) {
  const docId = doc.name ? doc.name.split('/').pop() : '';
  const obj = {
    _id: docId,
    ...Object.fromEntries(
      Object.entries(doc.fields || {}).map(([k, v]) => [k, parseFirestoreValue(v)])
    )
  };
  return obj;
}

export async function fetchCollection({
  idToken,
  projectId = 'studio-808328902-6aade',
  collectionId,
  pageSize = 300,
  onProgress = null
}) {
  const documents = [];
  let pageToken = null;
  let pageIndex = 1;

  do {
    let url = `https://firestore.googleapis.com/v1/projects/${projectId}/databases/(default)/documents/${collectionId}?pageSize=${pageSize}`;
    if (pageToken) {
      url += `&pageToken=${encodeURIComponent(pageToken)}`;
    }

    const res = await fetch(url, {
      headers: {
        'Authorization': `Bearer ${idToken}`,
        'Accept': 'application/json'
      }
    });

    if (!res.ok) {
      const err = await res.text();
      throw new Error(`[Firestore Error] Gagal mengambil koleksi ${collectionId}: ${err}`);
    }

    const data = await res.json();
    if (data.documents && data.documents.length > 0) {
      for (const d of data.documents) {
        documents.push(parseFirestoreDoc(d));
      }
    }

    if (onProgress) {
      onProgress({ collectionId, totalFetched: documents.length, pageIndex });
    }

    pageToken = data.nextPageToken;
    pageIndex++;
  } while (pageToken);

  return documents;
}
