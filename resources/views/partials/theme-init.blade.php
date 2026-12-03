{{-- Apply the saved theme before the stylesheets paint, so there is no flash. --}}
<script>
    (function () {
        try {
            var stored = window.localStorage.getItem('stp-theme');
            var fallback = document.documentElement.getAttribute('data-theme-default') || 'light';
            var dark = stored ? stored === 'dark' : fallback === 'dark';
            var root = document.documentElement;

            root.classList.toggle('dark', dark);
            root.setAttribute('data-theme', dark ? 'dark' : 'light');
            root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
            root.style.colorScheme = dark ? 'dark' : 'light';
        } catch (error) {
            /* Storage can be blocked; fall back to the default light theme. */
        }
    })();
</script>
