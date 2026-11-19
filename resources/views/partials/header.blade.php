<script>
    if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark')
    } else {
        document.documentElement.classList.remove('dark')
    }
</script>
<header class="fixed inset-x-0 top-0 z-50 transition-all duration-200" id="navbar">
    <div id="navbar-bg"
        class="absolute inset-0 bg-background/85 backdrop-blur-md border-b border-border opacity-0 transition-opacity duration-200">
    </div>
    <div class="w-full max-w-7xl mx-auto px-4 md:px-6 h-16 flex items-center relative">
        <nav class="w-full flex justify-between items-center">
            <!-- Brand -->
            <a href="/" wire:navigate class="flex items-center gap-3 group">
                <img src="/android-chrome-192x192.png" alt="Ryzumi API" class="w-9 h-9 rounded-lg object-contain shrink-0">
                <span class="text-xl font-bold tracking-tight text-rose-600 dark:text-rose-400">
                    Ryzumi<span class="text-foreground font-semibold">API</span>
                </span>
            </a>

            <!-- Desktop Navigation -->
            <div class="hidden md:flex items-center gap-1">
                <a href="/docs" wire:navigate
                    class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors {{ request()->is('docs*') ? 'text-foreground bg-accent' : 'text-muted-foreground hover:text-foreground hover:bg-accent/60' }}">
                    {{ __('Docs') }}
                </a>
                <a href="/pricing" wire:navigate
                    class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors {{ request()->is('pricing*') ? 'text-foreground bg-accent' : 'text-muted-foreground hover:text-foreground hover:bg-accent/60' }}">
                    {{ __('Pricing') }}
                </a>
                <a href="/whitelist-ip-checker" wire:navigate
                    class="px-3 py-1.5 rounded-md text-sm font-medium transition-colors {{ request()->is('whitelist-ip-checker*') ? 'text-foreground bg-accent' : 'text-muted-foreground hover:text-foreground hover:bg-accent/60' }}">
                    {{ __('IP Check') }}
                </a>
                <a href="https://chat.whatsapp.com/IYPZqMepMZu7OOnfP14lwm" target="_blank" rel="noopener noreferrer"
                    class="px-3 py-1.5 rounded-md text-sm font-medium text-muted-foreground hover:text-foreground hover:bg-accent/60 transition-colors inline-flex items-center gap-1.5">
                    <span>{{ __('Join') }}</span>
                    <i class="fas fa-arrow-up-right-from-square text-[10px] opacity-60"></i>
                </a>
            </div>

            <!-- Right Actions -->
            <div class="flex items-center gap-2">
                <x-language-switcher />

                <!-- Theme Toggle -->
                <button id="themeToken" aria-label="Toggle Theme"
                    class="w-9 h-9 rounded-md border border-border bg-background hover:bg-accent text-foreground transition-colors relative overflow-hidden flex items-center justify-center cursor-pointer">
                    <i class="fas fa-sun text-sm absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 transition-all duration-200 opacity-0 scale-75 dark:opacity-100 dark:scale-100"></i>
                    <i class="fas fa-moon text-sm absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 transition-all duration-200 opacity-100 scale-100 dark:opacity-0 dark:scale-75"></i>
                </button>

                @auth
                    <a href="/dashboard" wire:navigate
                        class="hidden md:inline-flex h-9 px-4 items-center justify-center gap-2 rounded-md bg-primary text-primary-foreground hover:opacity-90 font-medium text-sm transition-opacity">
                        <span>{{ __('Dashboard') }}</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                @else
                    <a href="/login" wire:navigate
                        class="hidden md:inline-flex h-9 px-4 items-center justify-center gap-2 rounded-md bg-primary text-primary-foreground hover:opacity-90 font-medium text-sm transition-opacity">
                        <span>{{ __('Login') }}</span>
                    </a>
                @endauth

                <!-- Mobile Menu Button -->
                <button id="mobileMenuBtn" aria-label="Toggle Mobile Menu"
                    class="md:hidden w-9 h-9 rounded-md border border-border bg-background hover:bg-accent text-foreground transition-colors relative flex items-center justify-center cursor-pointer">
                    <div class="block w-4 relative">
                        <span aria-hidden="true"
                            class="block absolute h-0.5 w-4 bg-current transform transition duration-200 ease-in-out -translate-y-1.5 hamburger-line-top"></span>
                        <span aria-hidden="true"
                            class="block absolute h-0.5 w-4 bg-current transform transition duration-200 ease-in-out hamburger-line-middle"></span>
                        <span aria-hidden="true"
                            class="block absolute h-0.5 w-4 bg-current transform transition duration-200 ease-in-out translate-y-1.5 hamburger-line-bottom"></span>
                    </div>
                </button>
            </div>
        </nav>
    </div>

    <!-- Mobile Menu Dropdown -->
    <div id="mobileMenu"
        class="md:hidden overflow-hidden max-h-0 opacity-0 pointer-events-none transition-all duration-200 ease-out border-b border-border bg-background/95 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 py-4 space-y-1">
            <a href="/docs" wire:navigate
                class="flex items-center justify-between px-3 py-2.5 rounded-md text-sm font-medium text-muted-foreground hover:text-foreground hover:bg-accent transition-colors">
                <span>{{ __('Docs') }}</span>
                <i class="fas fa-chevron-right text-[10px] opacity-50"></i>
            </a>
            <a href="/pricing" wire:navigate
                class="flex items-center justify-between px-3 py-2.5 rounded-md text-sm font-medium text-muted-foreground hover:text-foreground hover:bg-accent transition-colors">
                <span>{{ __('Pricing') }}</span>
                <i class="fas fa-chevron-right text-[10px] opacity-50"></i>
            </a>
            <a href="/whitelist-ip-checker" wire:navigate
                class="flex items-center justify-between px-3 py-2.5 rounded-md text-sm font-medium text-muted-foreground hover:text-foreground hover:bg-accent transition-colors">
                <span>{{ __('IP Check') }}</span>
                <i class="fas fa-chevron-right text-[10px] opacity-50"></i>
            </a>
            <a href="https://chat.whatsapp.com/IYPZqMepMZu7OOnfP14lwm" target="_blank" rel="noopener noreferrer"
                class="flex items-center justify-between px-3 py-2.5 rounded-md text-sm font-medium text-muted-foreground hover:text-foreground hover:bg-accent transition-colors">
                <span>{{ __('Join') }}</span>
                <i class="fas fa-arrow-up-right-from-square text-[10px] opacity-50"></i>
            </a>
            <div class="pt-3 mt-2 border-t border-border">
                @auth
                    <a href="/dashboard" wire:navigate
                        class="flex w-full h-10 items-center justify-center gap-2 rounded-md bg-primary text-primary-foreground font-medium text-sm">
                        <span>{{ __('Dashboard') }}</span>
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                @else
                    <a href="/login" wire:navigate
                        class="flex w-full h-10 items-center justify-center gap-2 rounded-md bg-primary text-primary-foreground font-medium text-sm">
                        <span>{{ __('Login') }}</span>
                    </a>
                @endauth
            </div>
        </div>
    </div>
</header>
