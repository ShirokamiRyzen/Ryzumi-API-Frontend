<!DOCTYPE html>
<html lang="en" class="scroll-smooth {{ (request()->cookie('theme', 'light') === 'dark') ? 'dark' : '' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ryzumi API - Your API Companion</title>
    <meta name="description"
        content="Ryzumi API provides a powerful suite of RESTful tools, utilities, and integrations for developers. High performance, ease of use, and modern design.">

    <!-- Tailwind CSS and Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400;500;600&family=Geist:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script>
        if (history.scrollRestoration) {
            history.scrollRestoration = 'manual';
        }
        window.onbeforeunload = function () {
            window.scrollTo(0, 0);
        }
    </script>

    @include('partials.theme-init')
    @include('partials.anti-debugger')
    <!-- Cloudflare Turnstile -->
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @include('partials.swal-init')
    @livewireStyles
</head>

<body
    class="bg-background text-foreground font-sans antialiased selection:bg-zinc-900 selection:text-white dark:selection:bg-zinc-100 dark:selection:text-zinc-900 overflow-x-hidden">

    <!-- Header (Fixed to Viewport) -->
    @include('partials.header')

    <!-- Content Wrapper -->
    <div class="relative z-10 w-full min-h-screen flex flex-col justify-between">

        <main class="page-transition flex-1">
            @if (isset($slot))
                {{ $slot }}
            @else
                @yield('content')
            @endif
        </main>

        @include('partials.footer')
    </div>

    @include('partials.greeting')

    <script data-navigate-once>
        document.addEventListener('livewire:navigating', () => {
            document.querySelectorAll('.page-transition').forEach(el => {
                el.style.opacity = '0';
                el.style.animation = '';
                el.style.transform = '';
                el.style.willChange = '';
            });
        });

        document.addEventListener('livewire:navigated', () => {
            document.querySelectorAll('.page-transition').forEach(el => {
                el.style.animation = 'none';
                el.offsetHeight;
                el.style.animation = '';
                el.style.opacity = '';

                setTimeout(() => {
                    el.style.animation = 'none';
                    el.style.transform = 'none';
                    el.style.willChange = 'auto';
                }, 250);
            });

            const themeToggleBtn = document.getElementById('themeToken');
            const htmlElement = document.documentElement;
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const mobileMenu = document.getElementById('mobileMenu');
            const navbarBg = document.getElementById('navbar-bg');

            if (!themeToggleBtn || !mobileMenuBtn || !mobileMenu || !navbarBg) return;

            const lineTop = mobileMenuBtn.querySelector('.hamburger-line-top');
            const lineMiddle = mobileMenuBtn.querySelector('.hamburger-line-middle');
            const lineBottom = mobileMenuBtn.querySelector('.hamburger-line-bottom');

            const updateThemeCookie = (theme) => {
                document.cookie = "theme=" + theme + "; path=/; max-age=31536000; SameSite=Lax";
            };

            const activeTheme = localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
            if (activeTheme === 'dark') {
                htmlElement.classList.add('dark');
            } else {
                htmlElement.classList.remove('dark');
            }
            updateThemeCookie(activeTheme);

            themeToggleBtn.addEventListener('click', () => {
                if (htmlElement.classList.contains('dark')) {
                    htmlElement.classList.remove('dark');
                    localStorage.theme = 'light';
                    updateThemeCookie('light');
                } else {
                    htmlElement.classList.add('dark');
                    localStorage.theme = 'dark';
                    updateThemeCookie('dark');
                }
            });

            let isMenuOpen = false;

            mobileMenuBtn.addEventListener('click', () => {
                isMenuOpen = !isMenuOpen;

                if (isMenuOpen) {
                    mobileMenu.classList.remove('max-h-0', 'opacity-0', 'pointer-events-none');
                    mobileMenu.classList.add('max-h-96', 'opacity-100');
                    navbarBg.classList.remove('opacity-0');

                    lineTop.classList.add('rotate-45', 'translate-y-0');
                    lineTop.classList.remove('-translate-y-1.5');
                    lineMiddle.classList.add('opacity-0');
                    lineBottom.classList.add('-rotate-45', 'translate-y-0');
                    lineBottom.classList.remove('translate-y-1.5');
                } else {
                    mobileMenu.classList.add('max-h-0', 'opacity-0', 'pointer-events-none');
                    mobileMenu.classList.remove('max-h-96', 'opacity-100');
                    if (window.scrollY === 0) {
                        navbarBg.classList.add('opacity-0');
                    }

                    lineTop.classList.remove('rotate-45', 'translate-y-0');
                    lineTop.classList.add('-translate-y-1.5');
                    lineMiddle.classList.remove('opacity-0');
                    lineBottom.classList.remove('-rotate-45', 'translate-y-0');
                    lineBottom.classList.add('translate-y-1.5');
                }
            });

            window.addEventListener('scroll', () => {
                if (window.scrollY > 10 || isMenuOpen) {
                    navbarBg.classList.remove('opacity-0');
                } else {
                    navbarBg.classList.add('opacity-0');
                }
            });

            if (window.scrollY > 10) {
                navbarBg.classList.remove('opacity-0');
            }
        });
    </script>

    @livewireScripts
</body>

</html>
