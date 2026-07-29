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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script>
        // Force reset scroll on reload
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
    @livewireStyles
</head>

<body
    class="bg-[#fcfaff] dark:bg-slate-900 text-slate-800 dark:text-gray-100 transition-colors duration-300 font-sans selection:bg-violet-500 selection:text-white overflow-x-hidden">

    <!-- Clean Minimal Background & Grid -->
    <div
        class="fixed inset-0 -z-30 h-[100dvh] w-screen pointer-events-none bg-slate-50 dark:bg-[#11131e] transition-colors duration-300">
        <!-- Soft Top Accent Line -->
        <div class="absolute top-0 w-full h-1 bg-gradient-to-r from-pink-500 to-rose-500">
        </div>

        <!-- Cute pastel gradients in background corners -->
        <div
            class="absolute top-[-10%] right-[-10%] w-[50vw] h-[50vw] rounded-full bg-pink-200/20 dark:bg-pink-900/10 blur-[120px] pointer-events-none">
        </div>
        <div
            class="absolute bottom-[-10%] left-[-10%] w-[50vw] h-[50vw] rounded-full bg-rose-200/20 dark:bg-rose-900/10 blur-[120px] pointer-events-none">
        </div>

        <!-- Subtle, Clean Background Dot Pattern (Spacious & Slightly Clearer) -->
        <div
            class="absolute inset-0 bg-[radial-gradient(#ec4899_1.2px,transparent_1.2px)] [background-size:32px_32px] opacity-15 dark:opacity-20 pointer-events-none">
        </div>

        <!-- Floating Decorations -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none -z-20">
            <div
                class="absolute top-[12%] left-[4%] text-pink-300/35 dark:text-pink-500/20 text-xl animate-float-slow select-none">
                <i class="fas fa-star"></i></div>
            <div
                class="absolute top-[28%] right-[6%] text-rose-300/35 dark:text-rose-500/20 text-2xl animate-float-slower select-none">
                <i class="fas fa-heart"></i></div>
            <div
                class="absolute bottom-[38%] left-[6%] text-pink-300/35 dark:text-pink-500/20 text-3xl animate-float-slow select-none">
                <i class="fas fa-star"></i></div>
            <div
                class="absolute bottom-[18%] right-[8%] text-rose-200/35 dark:text-rose-500/15 text-xl animate-float-slower select-none">
                <i class="fas fa-heart"></i></div>
            <div
                class="absolute top-[62%] left-[10%] text-indigo-300/35 dark:text-indigo-500/20 text-2xl animate-float-slower select-none">
                <i class="fas fa-paw"></i></div>
            <div
                class="absolute top-[48%] right-[22%] text-violet-300/35 dark:text-violet-500/20 text-lg animate-float-slow select-none">
                <i class="fas fa-paw"></i></div>
        </div>
    </div>

    <!-- Header (Fixed to Viewport) -->
    @include('partials.header')

    <!-- Content Wrapper (Scrollable) -->
    <div class="relative z-10 w-full min-h-screen flex flex-col justify-between">

        <main class="page-transition">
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
            // Trigger page transition animation
            document.querySelectorAll('.page-transition').forEach(el => {
                el.style.animation = 'none';
                el.offsetHeight; // trigger reflow
                el.style.animation = '';
                el.style.opacity = '';

                // Clean up to restore viewport context for position: fixed elements (like modals)
                setTimeout(() => {
                    el.style.animation = 'none';
                    el.style.transform = 'none';
                    el.style.willChange = 'auto';
                }, 450);
            });
            const themeToggleBtn = document.getElementById('themeToken');
            const htmlElement = document.documentElement;
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const mobileMenu = document.getElementById('mobileMenu');
            const navbarBg = document.getElementById('navbar-bg');

            if (!themeToggleBtn || !mobileMenuBtn || !mobileMenu || !navbarBg) return;

            // Hamburger line elements
            const lineTop = mobileMenuBtn.querySelector('.hamburger-line-top');
            const lineMiddle = mobileMenuBtn.querySelector('.hamburger-line-middle');
            const lineBottom = mobileMenuBtn.querySelector('.hamburger-line-bottom');

            // Init Theme & Cookie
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

            // Toggle Theme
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

            // Mobile Menu Toggle
            let isMenuOpen = false;

            mobileMenuBtn.addEventListener('click', () => {
                isMenuOpen = !isMenuOpen;

                if (isMenuOpen) {
                    mobileMenu.classList.remove('max-h-0', 'opacity-0', 'border-transparent');
                    mobileMenu.classList.add('max-h-96', 'opacity-100', 'border-gray-200', 'dark:border-slate-700');
                    navbarBg.classList.remove('opacity-0');

                    lineTop.classList.add('rotate-45', 'translate-y-0');
                    lineTop.classList.remove('-translate-y-1.5');
                    lineMiddle.classList.add('opacity-0');
                    lineBottom.classList.add('-rotate-45', 'translate-y-0');
                    lineBottom.classList.remove('translate-y-1.5');
                } else {
                    mobileMenu.classList.add('max-h-0', 'opacity-0', 'border-transparent');
                    mobileMenu.classList.remove('max-h-96', 'opacity-100', 'border-gray-200', 'dark:border-slate-700');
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

            // Scroll Background Logic
            window.addEventListener('scroll', () => {
                if (window.scrollY > 20 || isMenuOpen) {
                    navbarBg.classList.remove('opacity-0');
                } else {
                    navbarBg.classList.add('opacity-0');
                }
            });

            // Initial check
            if (window.scrollY > 20) {
                navbarBg.classList.remove('opacity-0');
            }
        });
    </script>

    @livewireScripts
</body>

</html>