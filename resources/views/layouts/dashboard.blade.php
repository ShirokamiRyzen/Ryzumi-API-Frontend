<!DOCTYPE html>
<html lang="en" class="scroll-smooth {{ (request()->cookie('theme', 'light') === 'dark') ? 'dark' : '' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ryzumi API - Dashboard</title>

    <!-- Tailwind CSS and Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Chart.js for Live Stats -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    @include('partials.theme-init')
    @include('partials.anti-debugger')
    @livewireStyles
</head>

<body class="bg-slate-50 dark:bg-[#11131e] text-slate-800 dark:text-gray-100 overflow-hidden font-sans relative">

    <!-- Organic Asymmetrical Low-Poly Triangulated Delaunay Mesh Overlay (Like ServerPoint) -->
    <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden opacity-40 dark:opacity-25 text-slate-400 dark:text-slate-600">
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

    <!-- Thin Top Accent Line -->
    <div class="fixed top-0 w-full h-1 bg-gradient-to-r from-pink-500 to-rose-500 z-50"></div>

    <div class="flex h-dvh overflow-hidden relative z-10">
        <!-- Sidebar Partial -->
        @include('partials.dashboards.sidebar')

        <!-- Mobile Sidebar Overlay -->
        <div id="sidebar-overlay"
            class="fixed inset-0 z-40 bg-black/50 hidden lg:hidden backdrop-blur-sm transition-all duration-300 opacity-0">
        </div>

        <!-- Main Content -->
        <main class="flex-1 flex flex-col h-full overflow-hidden relative">
            <!-- Top Header Partial -->
            @include('partials.dashboards.header')

            <!-- Scrollable Page Slot -->
            <div id="main-content-scroll" class="flex-1 overflow-y-auto p-6 z-10 scroll-smooth">
                <div class="page-transition">
                    @if (isset($slot))
                        {{ $slot }}
                    @else
                        @yield('content')
                    @endif
                </div>
            </div>
        </main>
    </div>

    <!-- Scripts for Dashboard -->
    <script data-navigate-once>
    window.showToast = (title, text, icon) => {
        Swal.fire({
            title: title,
            text: text,
            icon: icon,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            showCloseButton: true,
            timer: 3000,
            timerProgressBar: true,
            background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
            color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
            didOpen: (toast) => {
                toast.onmouseenter = Swal.stopTimer;
                toast.onmouseleave = Swal.resumeTimer;
                toast.addEventListener('click', Swal.close);
            }
        });
    };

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

        // Sidebar Scroll Position Preservation
        const sidebarNav = document.getElementById('sidebar-nav');
        if (sidebarNav) {
            const savedScrollTop = sessionStorage.getItem('sidebar-scroll-top');
            if (savedScrollTop) {
                sidebarNav.scrollTop = parseInt(savedScrollTop, 10);
            }
            sidebarNav.addEventListener('scroll', () => {
                sessionStorage.setItem('sidebar-scroll-top', sidebarNav.scrollTop);
            });
        }

        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.getElementById('sidebar-toggle');
        const sidebarOverlay = document.getElementById('sidebar-overlay');
        const themeToggleBtn = document.getElementById('themeToken');
        const htmlElement = document.documentElement;

        if (!sidebar || !sidebarToggle || !sidebarOverlay || !themeToggleBtn) return;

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

        // Theme Toggle Click
        themeToggleBtn.addEventListener('click', () => {
            // Temporarily add transition classes for smooth theme toggle
            document.body.classList.add('transition-colors', 'duration-300');

            if (htmlElement.classList.contains('dark')) {
                htmlElement.classList.remove('dark');
                localStorage.theme = 'light';
                updateThemeCookie('light');
            } else {
                htmlElement.classList.add('dark');
                localStorage.theme = 'dark';
                updateThemeCookie('dark');
            }

            // Clean up transition classes after transition completes
            setTimeout(() => {
                document.body.classList.remove('transition-colors', 'duration-300');
            }, 300);
        });

        // Sidebar Toggle Mobile
        function toggleSidebar() {
            const isClosed = sidebar.classList.contains('-translate-x-full');
            if (isClosed) {
                sidebar.classList.remove('-translate-x-full');
                sidebarOverlay.classList.remove('hidden');
                setTimeout(() => sidebarOverlay.classList.remove('opacity-0'), 10);
            } else {
                sidebar.classList.add('-translate-x-full');
                sidebarOverlay.classList.add('opacity-0');
                setTimeout(() => sidebarOverlay.classList.add('hidden'), 300);
            }
        }

        sidebarToggle.addEventListener('click', toggleSidebar);
        sidebarOverlay.addEventListener('click', toggleSidebar);
    });
    </script>

    <livewire:dashboards.warns.popup />
    @livewireScripts
</body>

</html>
