<script>
    (() => {
        const root = document.documentElement;
        const fallback = @json($preferSystemTheme ?? false) && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        try {
            const savedTheme = localStorage.getItem('larevion-theme');
            root.dataset.theme = ['dark', 'light'].includes(savedTheme) ? savedTheme : fallback;
        } catch {
            root.dataset.theme = 'light';
        }
    })();
</script>
