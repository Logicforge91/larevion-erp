export function createToastDeduper({ windowMs = 5000, now = Date.now } = {}) {
    const recent = new Map();

    return (key) => {
        const currentTime = now();
        for (const [recentKey, expiresAt] of recent) {
            if (expiresAt <= currentTime) {
                recent.delete(recentKey);
            }
        }

        if ((recent.get(key) ?? 0) > currentTime) {
            return true;
        }

        recent.set(key, currentTime + windowMs);
        return false;
    };
}
