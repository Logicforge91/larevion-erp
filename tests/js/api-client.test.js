import { beforeEach, describe, expect, it, vi } from 'vitest';
import { apiGet, invalidateApiCache } from '../../resources/js/api-client.js';

describe('shared API client', () => {
    beforeEach(() => {
        invalidateApiCache();
        vi.restoreAllMocks();
    });

    it('deduplicates concurrent GET requests', async () => {
        const fetchMock = vi.spyOn(globalThis, 'fetch').mockResolvedValue(new Response(
            JSON.stringify({ success: true, data: { total: 1 } }),
            { status: 200, headers: { 'Content-Type': 'application/json' } },
        ));

        const [first, second] = await Promise.all([
            apiGet('/api/v1/synthetic', { ttl: 1_000 }),
            apiGet('/api/v1/synthetic', { ttl: 1_000 }),
        ]);

        expect(fetchMock).toHaveBeenCalledTimes(1);
        expect(first).toEqual(second);
    });

    it('invalidates cached GET responses after a mutation', async () => {
        const fetchMock = vi.spyOn(globalThis, 'fetch')
            .mockResolvedValueOnce(new Response(
                JSON.stringify({ success: true, data: { version: 1 } }),
                { status: 200, headers: { 'Content-Type': 'application/json' } },
            ))
            .mockResolvedValueOnce(new Response(
                JSON.stringify({ success: true, data: { version: 2 } }),
                { status: 200, headers: { 'Content-Type': 'application/json' } },
            ));

        await apiGet('/api/v1/synthetic', { ttl: 10_000 });
        invalidateApiCache();
        const response = await apiGet('/api/v1/synthetic', { ttl: 10_000 });

        expect(fetchMock).toHaveBeenCalledTimes(2);
        expect(response.data.version).toBe(2);
    });
});
