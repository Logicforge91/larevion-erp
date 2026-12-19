@php
    $schoolBrandingPrimary = is_string($schoolBranding['primary'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $schoolBranding['primary']) === 1
        ? $schoolBranding['primary']
        : '#174B80';
    $schoolBrandingSecondary = is_string($schoolBranding['secondary'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $schoolBranding['secondary']) === 1
        ? $schoolBranding['secondary']
        : '#0B7168';
@endphp
<script>
    (() => {
        const root = document.documentElement;
        const themeModes = ['system', 'light', 'dark'];
        const preferSystemTheme = @json($preferSystemTheme ?? false);
        const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        const fallbackMode = preferSystemTheme ? 'system' : 'light';

        const branding = @json([
            'primary' => $schoolBrandingPrimary,
            'secondary' => $schoolBrandingSecondary,
        ]);
        Object.entries(branding).forEach(([key, value]) => {
            root.style.setProperty(`--school-${key}`, value);
        });

        try {
            const savedTheme = localStorage.getItem('edunexa-theme') || localStorage.getItem('larevion-theme');
            const mode = themeModes.includes(savedTheme)
                ? savedTheme
                : ['dark', 'light'].includes(savedTheme) ? savedTheme : fallbackMode;
            root.dataset.themeMode = mode;
            root.dataset.theme = mode === 'system' ? systemTheme : mode;
        } catch {
            root.dataset.themeMode = fallbackMode;
            root.style.setProperty('--school-primary', '#174B80');
            root.style.setProperty('--school-secondary', '#0B7168');
            root.dataset.theme = fallbackMode === 'system' ? systemTheme : fallbackMode;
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
