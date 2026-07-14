<script>
    // Set theme immediately based on cookie or localStorage to prevent flash
    const getTheme = () => {
        const match = document.cookie.match(new RegExp('(^| )theme=([^;]+)'));
        if (match) return match[2];
        if (localStorage.theme) return localStorage.theme;
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    };

    if (getTheme() === 'dark') {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
</script>
