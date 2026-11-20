<!DOCTYPE html>
<html lang="en" class="scroll-smooth {{ (request()->cookie('theme', 'light') === 'dark') ? 'dark' : '' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ryzumi API - Dashboard</title>

    <!-- Tailwind CSS and Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400;500;600&family=Geist:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Chart.js, Tippy.js, and SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/@popperjs/core@2"></script>
    <script src="https://unpkg.com/tippy.js@6"></script>
    <link rel="stylesheet" href="https://unpkg.com/tippy.js@6/dist/tippy.css" />

    @include('partials.theme-init')
    @include('partials.anti-debugger')
    @livewireStyles
</head>

<body class="bg-muted/30 dark:bg-background text-foreground overflow-hidden font-sans antialiased relative">

    <div class="flex h-dvh overflow-hidden relative z-10">
        <!-- Sidebar Partial -->
        @include('partials.dashboards.sidebar')

        <!-- Mobile Sidebar Overlay -->
        <div id="sidebar-overlay"
            class="fixed inset-0 z-40 bg-black/60 hidden lg:hidden backdrop-blur-[2px] transition-opacity duration-200 opacity-0">
        </div>

        <!-- Main Content -->
        <main class="flex-1 flex flex-col h-full overflow-hidden relative min-w-0">
            <!-- Top Header Partial -->
            @include('partials.dashboards.header')

            <!-- Scrollable Page Slot -->
            <div id="main-content-scroll" class="flex-1 overflow-y-auto p-6 scroll-smooth">
                <div class="page-transition max-w-7xl mx-auto">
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
        const isDark = document.documentElement.classList.contains('dark');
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
            background: isDark ? '#0c0c0f' : '#ffffff',
            color: isDark ? '#fafafa' : '#09090b',
            didOpen: (toast) => {
                toast.onmouseenter = Swal.stopTimer;
                toast.onmouseleave = Swal.resumeTimer;
                toast.addEventListener('click', Swal.close);
            }
        });
    };

    window.showCooldownInfoModal = () => {
        if (window.tippy && typeof window.tippy.hideAll === 'function') {
            window.tippy.hideAll();
        }
        if (document.activeElement) {
            document.activeElement.blur();
        }

        const isDark = document.documentElement.classList.contains('dark');
        Swal.fire({
            title: '<div class="flex items-center justify-center gap-2 text-base font-semibold text-foreground"><i class="fas fa-clock text-muted-foreground"></i> {{ __("IP Slot Cooldown (48h)") }}</div>',
            html: `
                <div class="text-left space-y-3 text-xs leading-relaxed text-muted-foreground pt-2">
                    <div class="p-3.5 rounded-md bg-muted/60 border border-border">
                        <strong class="font-medium block mb-1 text-foreground text-xs"><i class="fas fa-shield-halved mr-1.5 text-muted-foreground"></i> {{ __("Feature Purpose") }}</strong>
                        <p class="text-xs leading-relaxed">{{ __("Prevent excessive IP rotation or slot abuse to ensure API reliability and security.") }}</p>
                    </div>
                    <div class="space-y-2.5 p-3.5 rounded-md bg-background border border-border">
                        <strong class="font-medium text-foreground block text-xs"><i class="fas fa-info-circle mr-1.5 text-muted-foreground"></i> {{ __("Cooldown Rules") }}</strong>
                        <ul class="space-y-2 text-xs text-muted-foreground">
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded bg-muted text-foreground flex items-center justify-center text-[10px] mt-0.5 shrink-0"><i class="fas fa-pen"></i></span>
                                <span><strong class="text-foreground">{{ __("Edit IP") }}:</strong> {{ __("After modifying an IP address, this slot enters a 48-hour cooldown before it can be edited or deleted again.") }}</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded bg-muted text-foreground flex items-center justify-center text-[10px] mt-0.5 shrink-0"><i class="fas fa-plus"></i></span>
                                <span><strong class="text-foreground">{{ __("Add IP") }}:</strong> {{ __("Newly whitelisted IPs enter a 48-hour cooldown before they can be edited or deleted.") }}</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded bg-muted text-foreground flex items-center justify-center text-[10px] mt-0.5 shrink-0"><i class="fas fa-layer-group"></i></span>
                                <span><strong class="text-foreground">{{ __("Independent Slots") }}:</strong> {{ __("Each IP slot operates on its own separate cooldown timer without affecting other slots.") }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            `,
            width: window.innerWidth < 640 ? '92%' : '540px',
            background: isDark ? '#0c0c0f' : '#ffffff',
            color: isDark ? '#fafafa' : '#09090b',
            confirmButtonText: '{{ __("I Understand") }}',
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

        if (window.tippy) {
            window.tippy('[data-tippy-content]', {
                allowHTML: true,
                animation: 'fade',
                trigger: 'mouseenter',
                hideOnClick: true,
            });
        }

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

        function toggleSidebar() {
            const isClosed = sidebar.classList.contains('-translate-x-full');
            if (isClosed) {
                sidebar.classList.remove('-translate-x-full');
                sidebarOverlay.classList.remove('hidden');
                setTimeout(() => sidebarOverlay.classList.remove('opacity-0'), 10);
            } else {
                sidebar.classList.add('-translate-x-full');
                sidebarOverlay.classList.add('opacity-0');
                setTimeout(() => sidebarOverlay.classList.add('hidden'), 200);
            }
        }

        sidebarToggle.addEventListener('click', toggleSidebar);
        sidebarOverlay.addEventListener('click', toggleSidebar);
    });
    </script>

    <livewire:dashboards.warns.popup />
    @persist('ai-chat-widget')
        <x-ai-chat-widget />
    @endpersist
    @livewireScripts
</body>

</html>
