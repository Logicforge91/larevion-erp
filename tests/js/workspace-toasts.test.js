import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createToastDeduper } from '../../resources/js/toast-dedupe.js';

describe('workspace toast duplicate suppression', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date('2026-12-19T12:00:00Z'));
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('suppresses duplicate message and tone pairs while preserving different tones', () => {
        const shouldSuppress = createToastDeduper();

        expect(shouldSuppress('success:Profile updated successfully.')).toBe(false);
        expect(shouldSuppress('success:Profile updated successfully.')).toBe(true);
        expect(shouldSuppress('error:Profile updated successfully.')).toBe(false);
    });

    it('allows a repeated notification after the five-second suppression window', () => {
        const shouldSuppress = createToastDeduper();

        expect(shouldSuppress('success:Profile updated successfully.')).toBe(false);
        vi.advanceTimersByTime(5001);
        expect(shouldSuppress('success:Profile updated successfully.')).toBe(false);
    });
});
