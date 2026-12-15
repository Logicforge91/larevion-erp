<script>
    (() => {
        const root = document.documentElement;
        const fallback = @json($preferSystemTheme ?? false) && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        try {
            const savedTheme = localStorage.getItem('edunexa-theme') || localStorage.getItem('larevion-theme');
            root.dataset.theme = ['dark', 'light'].includes(savedTheme) ? savedTheme : fallback;
        } catch {
            root.dataset.theme = 'light';
        }

        // Calm Command Center preferences, applied pre-paint to avoid a
        // density/motion flash: cc-density (comfortable|compact),
        // cc-motion (full|reduced; defaults to the OS preference).
        // Values may be JSON-quoted ("compact") from older builds — normalize.
        const normalizePref = (value) => (value || '').replace(/^"|"$/g, '');
        try {
            const density = normalizePref(localStorage.getItem('cc-density'));
            root.dataset.density = density === 'compact' ? 'compact' : 'comfortable';
            const motion = normalizePref(localStorage.getItem('cc-motion'));
            root.dataset.motion = ['full', 'reduced'].includes(motion)
                ? motion
                : (window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'reduced' : 'full');
        } catch {
            root.dataset.density = 'comfortable';
            root.dataset.motion = 'full';
        }
    })();
</script>
