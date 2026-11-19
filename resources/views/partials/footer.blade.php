<footer class="border-t border-border bg-background">
    <div class="w-full max-w-7xl mx-auto px-4 md:px-6 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-10 pb-10">
            <!-- Brand -->
            <div class="col-span-1 md:col-span-2 space-y-4">
                <a href="/" wire:navigate class="inline-flex items-center gap-3">
                    <img src="/android-chrome-192x192.png" alt="Ryzumi API" class="w-9 h-9 rounded-lg object-contain shrink-0">
                    <span class="text-xl font-bold tracking-tight text-rose-600 dark:text-rose-400">
                        Ryzumi<span class="text-foreground font-semibold">API</span>
                    </span>
                </a>
                <p class="text-sm text-muted-foreground leading-relaxed max-w-sm">
                    {{ __('The most reliable and powerful REST API for your needs. Built with love for developers.') }}
                </p>
                <div class="flex items-center gap-2 pt-1">
                    <a href="https://t.me/ShirokamiRyzen" target="_blank" rel="noopener noreferrer" aria-label="Telegram"
                        class="w-8 h-8 rounded-md border border-border bg-background text-muted-foreground hover:text-foreground hover:bg-accent flex items-center justify-center transition-colors">
                        <i class="fab fa-telegram text-sm"></i>
                    </a>
                    <a href="https://chat.whatsapp.com/IYPZqMepMZu7OOnfP14lwm" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"
                        class="w-8 h-8 rounded-md border border-border bg-background text-muted-foreground hover:text-foreground hover:bg-accent flex items-center justify-center transition-colors">
                        <i class="fab fa-whatsapp text-sm"></i>
                    </a>
                    <a href="https://www.facebook.com/Nao.Tomori.UwU" target="_blank" rel="noopener noreferrer" aria-label="Facebook"
                        class="w-8 h-8 rounded-md border border-border bg-background text-muted-foreground hover:text-foreground hover:bg-accent flex items-center justify-center transition-colors">
                        <i class="fab fa-facebook text-sm"></i>
                    </a>
                    <a href="https://github.com/ShirokamiRyzen" target="_blank" rel="noopener noreferrer" aria-label="GitHub"
                        class="w-8 h-8 rounded-md border border-border bg-background text-muted-foreground hover:text-foreground hover:bg-accent flex items-center justify-center transition-colors">
                        <i class="fab fa-github text-sm"></i>
                    </a>
                </div>
            </div>

            <!-- Resources -->
            <div>
                <h4 class="text-xs font-semibold text-foreground uppercase tracking-wider mb-4">
                    {{ __('Resources') }}
                </h4>
                <ul class="space-y-2.5 text-sm">
                    <li>
                        <a href="/docs" wire:navigate class="text-muted-foreground hover:text-foreground transition-colors">
                            {{ __('Documentation') }}
                        </a>
                    </li>
                    <li>
                        <a href="https://status.ryzumi.net" target="_blank" rel="noopener noreferrer" class="text-muted-foreground hover:text-foreground transition-colors">
                            {{ __('System Status') }}
                        </a>
                    </li>
                    <li>
                        <a href="https://www.youtube.com/watch?v=dQw4w9WgXcQ" target="_blank" rel="noopener noreferrer" class="text-muted-foreground hover:text-foreground transition-colors">
                            {{ __('Changelog') }}
                        </a>
                    </li>
                    <li>
                        <a href="https://chat.whatsapp.com/IYPZqMepMZu7OOnfP14lwm" target="_blank" rel="noopener noreferrer" class="text-muted-foreground hover:text-foreground transition-colors">
                            {{ __('WhatsApp Group') }}
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Legal -->
            <div>
                <h4 class="text-xs font-semibold text-foreground uppercase tracking-wider mb-4">
                    {{ __('Legal') }}
                </h4>
                <ul class="space-y-2.5 text-sm">
                    <li>
                        <a href="/terms" wire:navigate class="text-muted-foreground hover:text-foreground transition-colors">
                            {{ __('Terms of Service') }}
                        </a>
                    </li>
                    <li>
                        <a href="/privacy" wire:navigate class="text-muted-foreground hover:text-foreground transition-colors">
                            {{ __('Privacy Policy') }}
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Bottom Bar -->
        <div class="border-t border-border pt-6 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs text-muted-foreground">
            <p>&copy; {{ date('Y') }} Ryzumi API. {{ __('All Rights Reserved') }}.</p>
            <p class="flex items-center gap-1">
                Built by
                <a href="https://github.com/ShirokamiRyzen" target="_blank" rel="noopener noreferrer"
                    class="font-medium text-foreground hover:underline underline-offset-4">Ryzumi Network</a>
                <span>&amp;</span>
                <a href="https://github.com/ZanixonGroup" target="_blank" rel="noopener noreferrer"
                    class="font-medium text-foreground hover:underline underline-offset-4">Zanixon</a>
            </p>
        </div>
    </div>
</footer>

<script src="/assets/javascript/seasonal-overlay.js"></script>
