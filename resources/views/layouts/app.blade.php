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

        <!-- Organic Asymmetrical Low-Poly Triangulated Delaunay Mesh Overlay (Like ServerPoint) -->
        <div class="absolute inset-0 pointer-events-none z-0 overflow-hidden opacity-40 dark:opacity-25 text-slate-400 dark:text-slate-600">
            <svg class="w-full h-full object-cover" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMin slice" xmlns="http://www.w3.org/2000/svg">
                <g fill="currentColor" stroke="currentColor" stroke-width="0.5" stroke-opacity="0.3">
                    <polygon points="0,0 240,0 180,180" opacity="0.12"/>
                    <polygon points="0,0 180,180 -50,220" opacity="0.22"/>
                    <polygon points="240,0 500,0 420,250" opacity="0.15"/>
                    <polygon points="240,0 420,250 180,180" opacity="0.07"/>
                    <polygon points="500,0 800,0 720,190" opacity="0.28"/>
                    <polygon points="500,0 720,190 420,250" opacity="0.10"/>
                    <polygon points="800,0 1100,0 980,240" opacity="0.08"/>
                    <polygon points="800,0 980,240 720,190" opacity="0.20"/>
                    <polygon points="1100,0 1440,0 1220,170" opacity="0.25"/>
                    <polygon points="1100,0 1220,170 980,240" opacity="0.11"/>
                    <polygon points="1440,0 1500,210 1220,170" opacity="0.18"/>

                    <polygon points="-50,220 180,180 0,450" opacity="0.16"/>
                    <polygon points="180,180 420,250 280,480" opacity="0.24"/>
                    <polygon points="180,180 280,480 0,450" opacity="0.05"/>
                    <polygon points="420,250 720,190 580,420" opacity="0.19"/>
                    <polygon points="420,250 580,420 280,480" opacity="0.30"/>
                    <polygon points="720,190 980,240 880,490" opacity="0.09"/>
                    <polygon points="720,190 880,490 580,420" opacity="0.21"/>
                    <polygon points="980,240 1220,170 1180,430" opacity="0.14"/>
                    <polygon points="980,240 1180,430 880,490" opacity="0.07"/>
                    <polygon points="1220,170 1500,210 1440,470" opacity="0.26"/>
                    <polygon points="1220,170 1440,470 1180,430" opacity="0.13"/>

                    <polygon points="0,450 280,480 210,720" opacity="0.18"/>
                    <polygon points="0,450 210,720 -40,700" opacity="0.09"/>
                    <polygon points="280,480 580,420 490,680" opacity="0.08"/>
                    <polygon points="280,480 490,680 210,720" opacity="0.27"/>
                    <polygon points="580,420 880,490 790,730" opacity="0.15"/>
                    <polygon points="580,420 790,730 490,680" opacity="0.22"/>
                    <polygon points="880,490 1180,430 1090,690" opacity="0.10"/>
                    <polygon points="880,490 1090,690 790,730" opacity="0.32"/>
                    <polygon points="1180,430 1440,470 1380,740" opacity="0.18"/>
                    <polygon points="1180,430 1380,740 1090,690" opacity="0.12"/>
                    <polygon points="1440,470 1500,700 1380,740" opacity="0.20"/>

                    <polygon points="-40,700 210,720 0,900" opacity="0.11"/>
                    <polygon points="210,720 490,680 300,900" opacity="0.23"/>
                    <polygon points="210,720 300,900 0,900" opacity="0.06"/>
                    <polygon points="490,680 790,730 600,900" opacity="0.17"/>
                    <polygon points="490,680 600,900 300,900" opacity="0.29"/>
                    <polygon points="790,730 1090,690 900,900" opacity="0.12"/>
                    <polygon points="790,730 900,900 600,900" opacity="0.25"/>
                    <polygon points="1090,690 1380,740 1200,900" opacity="0.18"/>
                    <polygon points="1090,690 1200,900 900,900" opacity="0.09"/>
                    <polygon points="1380,740 1500,700 1440,900" opacity="0.14"/>
                    <polygon points="1380,740 1440,900 1200,900" opacity="0.26"/>
                </g>
            </svg>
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