import { readApiResponse } from './api-errors';

/**
 * Shared API client with duplicate-call protection:
 * - concurrent identical GETs share one in-flight request;
 * - opt-in short-lived caching (`apiGet(url, { ttl: 30_000 })`);
 * - any successful mutation clears the GET cache.
 *
 * Exposed to Blade views as `window.EdunexaApi` (see app.js).
 */

const inflight = new Map();
const cache = new Map();

const clone = (value) => (value === null || typeof value !== 'object' ? value : structuredClone(value));

export function invalidateApiCache(prefix = '') {
    for (const key of cache.keys()) {
        if (!prefix || key.startsWith(prefix)) cache.delete(key);
    }
}

/**
 * Debounce search/filter handlers so typing does not re-render (or
 * re-fetch) on every keystroke. The returned wrapper preserves args.
 */
export function debounce(fn, delay = 180) {
    let timer = null;

    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
}

async function fetchJson(url, options = {}) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        method: (options.method || 'GET').toUpperCase(),
    });

    return readApiResponse(response, options.fallback);
}

export async function apiRequest(url, options = {}) {
    const method = (options.method || 'GET').toUpperCase();
    const payload = await fetchJson(url, options);

    if (method !== 'GET') invalidateApiCache();

    return payload;
}

export async function apiGet(url, { ttl = 0, ...options } = {}) {
    if (options.signal) return fetchJson(url, options);

    if (ttl > 0) {
        const hit = cache.get(url);
        if (hit && hit.expires > Date.now()) return clone(hit.payload);
    }

    if (inflight.has(url)) return clone(await inflight.get(url));

    const request = fetchJson(url, options).then((payload) => {
        if (ttl > 0) cache.set(url, { expires: Date.now() + ttl, payload: clone(payload) });

        return payload;
    }).finally(() => inflight.delete(url));

    inflight.set(url, request);

    return clone(await request);
}
