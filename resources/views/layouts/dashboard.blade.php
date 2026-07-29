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

<body class="bg-slate-50 dark:bg-[#11131e] text-slate-800 dark:text-gray-100 overflow-hidden font-sans">

    <!-- Thin Top Accent Line -->
    <div class="fixed top-0 w-full h-1 bg-gradient-to-r from-pink-500 to-rose-500 z-50"></div>

    <div class="flex h-dvh overflow-hidden">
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

    @livewireScripts
</body>

</html>
