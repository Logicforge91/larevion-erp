import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createToastDeduper } from '../../resources/js/toast-dedupe.js';

describe('toast duplicate suppression', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date('2026-12-19T12:00:00Z'));
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('suppresses the same toast key within the dedupe window', () => {
        const shouldSuppress = createToastDeduper();

        expect(shouldSuppress('success:Saved')).toBe(false);
        expect(shouldSuppress('success:Saved')).toBe(true);
        expect(shouldSuppress('error:Saved')).toBe(false);
    });

    it('allows the same toast again after the dedupe window expires', () => {
        const shouldSuppress = createToastDeduper();

        expect(shouldSuppress('success:Saved')).toBe(false);
        vi.advanceTimersByTime(5001);
        expect(shouldSuppress('success:Saved')).toBe(false);
    });
});
