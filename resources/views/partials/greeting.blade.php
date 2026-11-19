<!-- Greeting Dialog Modal -->
<div id="greeting-popup" class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4 overflow-y-auto">
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-black/60 backdrop-blur-[2px] transition-opacity duration-200 opacity-0" id="greeting-backdrop">
    </div>

    <!-- Dialog Content -->
    <div class="relative bg-card text-card-foreground border border-border rounded-lg shadow-lg p-6 max-w-md w-full max-h-[85vh] overflow-y-auto my-auto custom-scrollbar transform scale-95 opacity-0 transition-all duration-200"
        id="greeting-content">
        <!-- Close Button -->
        <button onclick="closeGreetingPopup()" aria-label="Close"
            class="absolute top-4 right-4 w-8 h-8 rounded-md text-muted-foreground hover:text-foreground hover:bg-accent flex items-center justify-center transition-colors cursor-pointer">
            <i class="fas fa-xmark text-sm"></i>
        </button>

        <!-- Header -->
        <div class="mb-5">
            <h2 class="text-lg font-semibold tracking-tight text-foreground">{{ __('Dear Users!') }}</h2>
            <p class="text-xs text-muted-foreground mt-1">
                {{ __('This REST API will always have a') }} <span class="font-medium text-foreground">{{ __('Free plan!') }}</span>
            </p>
        </div>

        <!-- Mascot Image -->
        <div class="flex justify-center py-4 mb-5 rounded-md bg-muted/40 border border-border">
            <img src="/assets/images/ryzumi/ryzumi_starlette_2.webp" alt="Ryzumi Chibi"
                class="w-28 h-28 object-contain">
        </div>

        <!-- Body Text -->
        <div class="space-y-3 text-sm text-muted-foreground leading-relaxed mb-6">
            <p>
                {{ __('Enjoy high-performance API access with rate limits and request quotas tailored to your subscription plan.') }}
            </p>
            <p>
                {{ __('Make sure to whitelist your client IP addresses in the') }}
                <span class="font-medium text-foreground">{{ __('IP Manager') }}</span>
                {{ __('menu to authorize your API requests securely.') }}
            </p>
            <p class="font-medium text-foreground">
                {{ __('Thank you!') }}
            </p>
        </div>

        <!-- Dialog Footer Actions -->
        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-4 border-t border-border">
            <a href="/dashboard/my-plan" onclick="handleGreetingAction('my-plan')"
                class="h-9 px-4 rounded-md border border-border bg-background hover:bg-accent text-foreground text-sm font-medium inline-flex items-center justify-center transition-colors">
                {{ __('My Plan') }}
            </a>
            <button onclick="handleGreetingAction('ok')"
                class="h-9 px-4 rounded-md bg-primary text-primary-foreground hover:opacity-90 text-sm font-medium inline-flex items-center justify-center transition-opacity cursor-pointer">
                {{ __('Ok') }}
            </button>
        </div>
    </div>
</div>

<script>
    (function() {
        let greetingTargetUrl = '';

        window.openGreetingPopup = function(e) {
            if (e) {
                e.preventDefault();
                greetingTargetUrl = e.currentTarget.getAttribute('href');
            }

            const popup = document.getElementById('greeting-popup');
            const backdrop = document.getElementById('greeting-backdrop');
            const content = document.getElementById('greeting-content');

            popup.classList.remove('hidden');

            requestAnimationFrame(() => {
                backdrop.classList.remove('opacity-0');
                content.classList.remove('scale-95', 'opacity-0');
                content.classList.add('scale-100', 'opacity-100');
            });
        };

        window.closeGreetingPopup = function() {
            const popup = document.getElementById('greeting-popup');
            const backdrop = document.getElementById('greeting-backdrop');
            const content = document.getElementById('greeting-content');

            backdrop.classList.add('opacity-0');
            content.classList.remove('scale-100', 'opacity-100');
            content.classList.add('scale-95', 'opacity-0');

            setTimeout(() => {
                popup.classList.add('hidden');
            }, 200);
        };

        window.handleGreetingAction = function(action) {
            window.closeGreetingPopup();

            if (action === 'ok' && greetingTargetUrl) {
                setTimeout(() => {
                    window.location.href = greetingTargetUrl;
                }, 200);
            }
        };

        const backdrop = document.getElementById('greeting-backdrop');
        if (backdrop) {
            backdrop.addEventListener('click', window.closeGreetingPopup);
        }
    })();
</script>
