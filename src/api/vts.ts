/**
 * VTS read-only API client for the Expo field app.
 *
 * All geography / INEC statistics endpoints are GET-only. The client keeps a
 * short-lived in-memory cache and sends If-None-Match so the server can answer
 * 304 without transferring data again. No supporter personal data is fetched
 * by this client — only aggregate record counts and official INEC figures.
 */

type Scope = 'state' | 'lga' | 'ward' | 'polling-unit';

type CacheEntry = {
  storedAt: number;
  etag?: string;
  data: any;
};

const BASE_URL = (process.env.EXPO_PUBLIC_VTS_API_URL || 'http://10.0.2.2/vts/public')
  .replace(/\/$/, '');

let bearerToken = '';
let lastStale = false;
const cache = new Map<string, CacheEntry>();

export function setVtsToken(token: string): void {
  bearerToken = token.trim();
  cache.clear();
}

export function clearVtsCache(): void {
  cache.clear();
}

/** True when the last response came from cache because the network failed. */
export function lastResponseWasStale(): boolean {
  return lastStale;
}

/**
 * Fetch a JSON envelope (`{success, message, data}`) with ETag revalidation.
 * `ttl` is a client-side freshness window in seconds; the server also sends
 * private Cache-Control headers so proxies must not share authenticated data.
 */
async function requestJson(path: string, ttl = 300): Promise<any> {
  const url = `${BASE_URL}${path}`;
  const cached = cache.get(url);
  const fresh = cached && Date.now() - cached.storedAt < ttl * 1000;
  if (fresh) return cached!.data;

  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  };
  if (bearerToken) headers.Authorization = `Bearer ${bearerToken}`;
  if (cached?.etag) headers['If-None-Match'] = cached.etag;

  let response: Awaited<ReturnType<typeof fetch>>;
  try {
    response = await fetch(url, { method: 'GET', headers });
  } catch (error) {
    // Offline/network failure: serve stale cache when available so the field
    // app can still show the last verified snapshot (the UI flags it).
    if (cached) {
      lastStale = true;
      return cached.data;
    }
    throw error;
  }
  lastStale = false;
  if (response.status === 304 && cached) {
    cached.storedAt = Date.now();
    return cached.data;
  }
  if (!response.ok) {
    throw new Error(`VTS API ${response.status}: ${path}`);
  }

  const envelope = await response.json();
  if (envelope && envelope.success === false) {
    throw new Error(envelope.message || 'VTS API request failed.');
  }
  const data = envelope?.data ?? envelope;
  cache.set(url, {
    storedAt: Date.now(),
    etag: response.headers.get('ETag') || undefined,
    data,
  });
  return data;
}

function yearQuery(year?: number): string {
  return year && year > 0 ? `?election_year=${encodeURIComponent(String(year))}` : '';
}

export const vtsApi = {
  /** Years + states for the read-only Geography navigator. */
  bootstrap: () => requestJson('/api/mobile/geography/bootstrap', 300),

  years: () => requestJson('/api/geography/inec/years', 300),

  states: () => requestJson('/geography/states', 300),
  lgas: (stateId: number) => requestJson(`/geography/states/${stateId}/lgas`, 300),
  wards: (lgaId: number) => requestJson(`/geography/lgas/${lgaId}/wards`, 300),
  pollingUnits: (wardId: number) => requestJson(`/geography/wards/${wardId}/polling-units`, 300),

  /** Official INEC aggregate + VTS record coverage for a geography scope. */
  stats: (scope: Scope, id: number, year?: number) =>
    requestJson(`/api/geography/stats/${scope}/${id}${yearQuery(year)}`, 60),

  /** National aggregate (verified records only). */
  national: (year?: number) =>
    requestJson(`/api/geography/stats/national${yearQuery(year)}`, 60),

  /** National/state reconciliation summary (verified records only). */
  reconciliation: (year?: number) =>
    requestJson(`/api/geography/inec/reconciliation${yearQuery(year)}`, 60),

  coverage: (scope: Scope, id: number, year?: number) =>
    requestJson(`/api/geography/coverage/${scope}/${id}${yearQuery(year)}`, 60),

  /** Per-polling-unit provenance/history (read-only). */
  pollingUnitDetail: (id: number, year?: number) =>
    requestJson(`/api/geography/polling-units/${id}${yearQuery(year)}`, 60),

  /** Read-only official historical election geography summary (no voter counts). */
  historicalGeography: (year?: number) =>
    requestJson(`/api/mobile/geography/historical${yearQuery(year)}`, 120),

  zones: (year?: number) =>
    requestJson(`/api/geography/inec/zones${yearQuery(year)}`, 120),

  comparison: (base = 2023, compare = 2027) =>
    requestJson(`/api/geography/inec/comparison?years=${encodeURIComponent(String(base))},${encodeURIComponent(String(compare))}`, 120),

  demographics: (year?: number) =>
    requestJson(`/api/geography/inec/demographics${yearQuery(year)}`, 120),

  stateAnalytics: (year?: number, compareYear?: number) =>
    requestJson(`/api/geography/inec/state-analytics${yearQuery(year)}${compareYear ? `&compare_year=${compareYear}` : ''}`, 120),

  mapData: (year?: number) =>
    requestJson(`/api/geography/inec/map-data${yearQuery(year)}`, 120),
};

export default vtsApi;
