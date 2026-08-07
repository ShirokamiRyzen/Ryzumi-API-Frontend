<script>
    // Check for saved theme
    if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark')
    } else {
        document.documentElement.classList.remove('dark')
    }
</script>
<header class="fixed inset-x-0 top-0 z-50 transition-all duration-300" id="navbar">
    <div id="navbar-bg"
        class="absolute inset-0 bg-white/90 dark:bg-[#11131e]/90 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800 shadow-sm opacity-0 transition-opacity duration-300">
    </div>
    <div class="w-full max-w-7xl mx-auto px-4 md:px-6 py-4 relative">
        <nav class="flex justify-between items-center">
            <!-- Logo -->
            <a href="/" wire:navigate class="flex items-center gap-2">
                <div class="w-10 h-10 rounded-xl flex items-center">
                    <img src="/android-chrome-192x192.png" alt="Header">
                </div>
                <span class="text-2xl font-bold text-pink-600 dark:text-pink-400 tracking-tight">
                    Ryzumi<span class="text-slate-800 dark:text-slate-100">API</span>
                </span>
            </a>

            <div class="flex items-center gap-2 sm:gap-4">
                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center gap-6">
                    <a href="/docs" wire:navigate
                        class="text-gray-600 dark:text-gray-300 hover:text-pink-500 dark:hover:text-pink-400 font-medium transition-colors">
                        <i class="fas fa-book mr-1"></i> {{ __('Docs') }}
                    </a>
                    <a href="https://chat.whatsapp.com/GP0MGWd8HRD8WkCuqlnEB6" target="_blank"
                        class="text-gray-600 dark:text-gray-300 hover:text-emerald-600 dark:hover:text-emerald-400 font-medium transition-colors">
                        <i class="fab fa-whatsapp mr-1"></i> {{ __('Join') }}
                    </a>
                    <a href="/pricing" wire:navigate
                        class="text-gray-600 dark:text-gray-300 hover:text-pink-500 dark:hover:text-pink-400 font-medium transition-colors">
                        <i class="fas fa-tags mr-1"></i> {{ __('Pricing') }}
                    </a>
                    <a href="/whitelist-ip-checker" wire:navigate
                        class="text-gray-600 dark:text-gray-300 hover:text-pink-500 dark:hover:text-pink-400 font-medium transition-colors">
                        <i class="fas fa-shield-alt mr-1"></i> {{ __('IP Check') }}
                    </a>

                    @auth
                        <a href="/dashboard" wire:navigate
                            class="h-10 px-5 inline-flex items-center justify-center rounded-lg btn-skeuo-primary text-white font-bold text-sm shadow-md transition-all duration-300">
                            {{ __('Dashboard') }} <i class="fas fa-chart-line ml-2 text-sm"></i>
                        </a>
                    @else
                        <a href="/login" wire:navigate
                            class="h-10 px-5 inline-flex items-center justify-center rounded-lg btn-skeuo-primary text-white font-bold text-sm shadow-md transition-all duration-300">
                            {{ __('Login') }} <i class="fas fa-sign-in-alt ml-2 text-sm"></i>
                        </a>
                    @endauth
                </div>

                <!-- Language Switcher (Visible on Mobile & Desktop Header) -->
                <x-language-switcher />

                <!-- Theme Toggle -->
                <button id="themeToken" aria-label="Toggle Theme"
                    class="group w-10 h-10 rounded-lg skeuo-card hover:border-pink-500/40 transition-all duration-300 relative overflow-hidden flex items-center justify-center shadow-sm">
                    <i
                        class="fas fa-sun absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 transition-all duration-500 opacity-0 rotate-90 scale-50 dark:opacity-100 dark:rotate-0 dark:scale-100 text-slate-800 dark:text-slate-100 text-lg"></i>
                    <i
                        class="fas fa-moon absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 transition-all duration-500 opacity-100 rotate-0 scale-100 dark:opacity-0 dark:-rotate-90 dark:scale-50 text-slate-700 dark:text-slate-200 text-lg"></i>
                </button>

                <!-- Mobile Menu Button (Animated Hamburger) -->
                <button id="mobileMenuBtn" aria-label="Toggle Mobile Menu"
                    class="md:hidden text-gray-600 dark:text-gray-300 hover:text-pink-600 transition-colors p-2 w-10 h-10 relative focus:outline-none">
                    <div class="block w-5 absolute left-1/2 top-1/2 transform -translate-x-1/2 -translate-y-1/2">
                        <span aria-hidden="true"
                            class="block absolute h-0.5 w-5 bg-current transform transition duration-500 ease-in-out -translate-y-1.5 hamburger-line-top"></span>
                        <span aria-hidden="true"
                            class="block absolute  h-0.5 w-5 bg-current transform transition duration-500 ease-in-out hamburger-line-middle"></span>
                        <span aria-hidden="true"
                            class="block absolute  h-0.5 w-5 bg-current transform transition duration-500 ease-in-out translate-y-1.5 hamburger-line-bottom"></span>
                    </div>
                </button>
            </div>
        </nav>

        <!-- Mobile Menu Dropdown -->
        <div id="mobileMenu"
            class="md:hidden overflow-hidden max-h-0 opacity-0 transition-all duration-300 ease-in-out border-b border-transparent dark:border-transparent">
            <br>
            <div
                class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md shadow-lg py-6 px-6 tracking-wide border-t border-gray-100 dark:border-slate-800">
                <div class="flex flex-col space-y-4">
                    <a href="/docs" wire:navigate
                        class="block text-gray-600 dark:text-gray-300 hover:text-pink-500 dark:hover:text-pink-400 font-medium text-lg transition-colors">
                        <i class="fas fa-book mr-2 w-5 text-center"></i> {{ __('Docs') }}
                    </a>
                    <a href="https://chat.whatsapp.com/GP0MGWd8HRD8WkCuqlnEB6" target="_blank"
                        class="block text-gray-600 dark:text-gray-300 hover:text-emerald-600 dark:hover:text-emerald-400 font-medium text-lg transition-colors">
                        <i class="fab fa-whatsapp mr-2 w-5 text-center"></i> {{ __('Join') }}
                    </a>
                    <a href="/pricing" wire:navigate
                        class="block text-gray-600 dark:text-gray-300 hover:text-pink-500 dark:hover:text-pink-400 font-medium text-lg transition-colors">
                        <i class="fas fa-tags mr-2 w-5 text-center"></i> {{ __('Pricing') }}
                    </a>
                    <a href="/whitelist-ip-checker" wire:navigate
                        class="block text-gray-600 dark:text-gray-300 hover:text-pink-500 dark:hover:text-pink-400 font-medium text-lg transition-colors">
                        <i class="fas fa-shield-alt mr-2 w-5 text-center"></i> {{ __('IP Check') }}
                    </a>
                    @auth
                        <div class="pt-4 border-t border-gray-100 dark:border-slate-800">
                            <a href="/dashboard" wire:navigate
                                class="block w-full text-center px-6 py-3 rounded-lg btn-skeuo-primary text-white font-bold transition-all duration-300">
                                {{ __('Dashboard') }} <i class="fas fa-chart-line ml-2 text-sm"></i>
                            </a>
                        </div>
                    @else
                        <div class="pt-4 border-t border-gray-100 dark:border-slate-800">
                            <a href="/login" wire:navigate
                                class="block w-full text-center px-6 py-3 rounded-lg btn-skeuo-primary text-white font-bold transition-all duration-300">
                                {{ __('Login') }} <i class="fas fa-sign-in-alt ml-2 text-sm"></i>
                            </a>
                        </div>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</header>