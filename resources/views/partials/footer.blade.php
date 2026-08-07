<footer
    class="relative mt-20 border-t border-slate-200/80 dark:border-slate-800 bg-white/80 dark:bg-[#11131e]/90 backdrop-blur-md">
    <div
        class="absolute inset-0 bg-gradient-to-t from-pink-50/20 to-transparent dark:from-purple-950/20 pointer-events-none">
    </div>

    <div class="w-full max-w-7xl mx-auto px-4 md:px-6 py-8 relative z-10">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
            <!-- Brand -->
            <div class="col-span-1 md:col-span-2">
                <div class="flex items-center gap-2 mb-4">
                    <!-- Logo -->
                    <a href="/" class="flex items-center gap-2 group">
                        <div class="w-10 h-10 rounded-xl flex items-center">
                            <img src="/android-chrome-192x192.png" alt="Header">
                        </div>
                        <span class="text-2xl font-bold text-pink-600 dark:text-pink-400 tracking-tight">
                            Ryzumi<span class="text-slate-800 dark:text-slate-100">API</span>
                        </span>
                    </a>
                </div>
                <p class="text-gray-600 dark:text-gray-400 leading-relaxed mb-6 max-w-sm">
                    {{ __('The most reliable and powerful REST API for your needs. Built with love for developers.') }}
                </p>
                <div class="flex gap-4">
                    <a href="https://t.me/ShirokamiRyzen" aria-label="Telegram"
                        class="w-10 h-10 rounded-full bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-300 flex items-center justify-center hover:bg-pink-600 hover:text-white transition-all duration-300 hover:scale-110">
                        <i class="fab fa-telegram"></i>
                    </a>
                    <a href="https://chat.whatsapp.com/GP0MGWd8HRD8WkCuqlnEB6" aria-label="WhatsApp"
                        class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-300 flex items-center justify-center hover:bg-emerald-600 hover:text-white transition-all duration-300 hover:scale-110">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                    <a href="https://www.facebook.com/Nao.Tomori.UwU" aria-label="Facebook"
                        class="w-10 h-10 rounded-full bg-fuchsia-100 dark:bg-fuchsia-900/30 text-fuchsia-600 dark:text-fuchsia-300 flex items-center justify-center hover:bg-fuchsia-600 hover:text-white transition-all duration-300 hover:scale-110">
                        <i class="fab fa-facebook"></i>
                    </a>
                    <a href="https://github.com/ShirokamiRyzen" aria-label="GitHub"
                        class="w-10 h-10 rounded-full bg-gray-100 dark:bg-slate-800 text-gray-800 dark:text-gray-300 flex items-center justify-center hover:bg-gray-800 hover:text-white transition-all duration-300 hover:scale-110">
                        <i class="fab fa-github"></i>
                    </a>
                </div>
            </div>

            <!-- Links -->
            <div>
                <h4 class="font-bold text-gray-800 dark:text-gray-100 mb-6 flex items-center gap-2">
                    <span class="w-1.5 h-6 rounded-full bg-pink-500"></span>
                    {{ __('Resources') }}
                </h4>
                <ul class="space-y-3">
                    <li><a href="/docs"
                            class="text-gray-600 dark:text-gray-400 hover:text-pink-600 dark:hover:text-pink-400 transition-colors flex items-center gap-2 group"><i
                                class="fas fa-chevron-right text-xs text-pink-300 group-hover:text-pink-600 transition-colors"></i>
                            {{ __('Documentation') }}</a></li>
                    <li><a href="https://status.ryzumi.net" target="_blank"
                            class="text-gray-600 dark:text-gray-400 hover:text-pink-600 dark:hover:text-pink-400 transition-colors flex items-center gap-2 group"><i
                                class="fas fa-chevron-right text-xs text-pink-300 group-hover:text-pink-600 transition-colors"></i>
                            {{ __('System Status') }}</a></li>
                    <li><a href="https://www.youtube.com/watch?v=dQw4w9WgXcQ" target="_blank"
                            class="text-gray-600 dark:text-gray-400 hover:text-pink-600 dark:hover:text-pink-400 transition-colors flex items-center gap-2 group"><i
                                class="fas fa-chevron-right text-xs text-pink-300 group-hover:text-pink-600 transition-colors"></i>
                            {{ __('Changelog') }}</a></li>
                    <li><a href="https://chat.whatsapp.com/GP0MGWd8HRD8WkCuqlnEB6" target="_blank"
                            class="text-gray-600 dark:text-gray-400 hover:text-pink-600 dark:hover:text-pink-400 transition-colors flex items-center gap-2 group"><i
                                class="fas fa-chevron-right text-xs text-pink-300 group-hover:text-pink-600 transition-colors"></i>
                            {{ __('WhatsApp Group') }}</a></li>
                </ul>
            </div>

            <!-- Legal -->
            <div>
                <h4 class="font-bold text-gray-800 dark:text-gray-100 mb-6 flex items-center gap-2">
                    <span class="w-1.5 h-6 rounded-full bg-rose-500"></span>
                    {{ __('Legal') }}
                </h4>
                <ul class="space-y-3">
                    <li><a href="/terms"
                            class="text-gray-600 dark:text-gray-400 hover:text-pink-600 dark:hover:text-pink-400 transition-colors flex items-center gap-2 group"><i
                                class="fas fa-chevron-right text-xs text-pink-300 group-hover:text-pink-600 transition-colors"></i>
                            {{ __('Terms of Service') }}</a></li>
                    <li><a href="/privacy"
                            class="text-gray-600 dark:text-gray-400 hover:text-pink-600 dark:hover:text-pink-400 transition-colors flex items-center gap-2 group"><i
                                class="fas fa-chevron-right text-xs text-pink-300 group-hover:text-pink-600 transition-colors"></i>
                            {{ __('Privacy Policy') }}</a></li>
                </ul>
            </div>
        </div>

        <!-- Copyright -->
        <div
            class="border-t border-pink-100 dark:border-slate-800 pt-8 flex flex-col md:flex-row justify-between items-center gap-4 text-sm text-gray-500 dark:text-gray-400">
            <p>&copy; {{ date('Y') }} Ryzumi API. {{ __('All Rights Reserved') }}.</p>
            <p class="flex items-center gap-1">
                Made with <i class="fas fa-heart text-rose-500 animate-pulse"></i> by
                <span class="font-semibold text-pink-600 dark:text-pink-400">
                    <a href="https://github.com/ShirokamiRyzen" target="_blank" rel="noopener noreferrer">Ryzumi
                        Network</a>
                </span>
                &
                <span class="font-semibold text-pink-600 dark:text-pink-400">
                    <a href="https://github.com/ZanixonGroup" target="_blank" rel="noopener noreferrer">Zanixon</a>
                </span>
            </p>
        </div>
    </div>
</footer>

<script src="/assets/javascript/seasonal-overlay.js"></script>