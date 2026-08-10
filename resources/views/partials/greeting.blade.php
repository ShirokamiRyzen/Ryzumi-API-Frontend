<!-- Greeting Popup Modal -->
<div id="greeting-popup" class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4 overflow-y-auto">
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity opacity-0" id="greeting-backdrop">
    </div>

    <!-- Modal Content -->
    <div class="relative skeuo-card p-6 md:p-10 max-w-md w-full max-h-[85vh] overflow-y-auto my-auto custom-scrollbar transform scale-95 opacity-0 transition-all duration-300"
        id="greeting-content">
        <!-- Close Button (Boxy 8px Rounded-lg 3D Button) -->
        <button onclick="closeGreetingPopup()" aria-label="Close"
            class="absolute top-4 left-4 w-9 h-9 rounded-lg skeuo-card flex items-center justify-center text-slate-400 hover:text-pink-500 dark:hover:text-pink-400 transition-all hover:scale-105 shadow-md">
            <i class="fas fa-xmark text-lg"></i>
        </button>

        <!-- Header -->
        <h2 class="text-2xl md:text-3xl font-bold text-center text-slate-800 dark:text-white mb-6 md:mb-8">{{ __('Dear Users!') }}
        </h2>

        <!-- Image -->
        <div class="flex justify-center mb-6 md:mb-8">
            <img src="/assets/images/ryzumi/ryzumi_starlette_2.webp" alt="Ryzumi Chibi"
                class="w-28 h-28 md:w-40 md:h-40 object-contain">
        </div>

        <!-- Body Text -->
        <div class="text-center space-y-4 md:space-y-6 mb-6 md:mb-10">
            <p class="text-slate-600 dark:text-slate-300 text-base md:text-lg font-medium">
                {{ __('This REST API will always have a') }} <span class="font-bold text-pink-600 dark:text-pink-400">{{ __('Free plan!') }}</span>
            </p>
            <p class="text-slate-500 dark:text-slate-400 text-xs md:text-sm leading-relaxed">
                {{ __('Enjoy high-performance API access with rate limits and request quotas tailored to your subscription plan.') }}
            </p>
            <p class="text-slate-500 dark:text-slate-400 text-xs md:text-sm leading-relaxed">
                {{ __('Make sure to whitelist your client IP addresses in the') }} <span
                    class="font-bold text-slate-700 dark:text-slate-200">{{ __('IP Manager') }}</span> {{ __('menu to authorize your API requests securely.') }}
            </p>
            <p class="text-sm md:text-base font-semibold text-slate-700 dark:text-slate-200">
                {{ __('Thank you!') }}
            </p>
        </div>

        <!-- Buttons -->
        <div class="flex justify-center gap-4 mb-2 md:mb-6">
            <button onclick="handleGreetingAction('ok')"
                class="px-6 py-2 rounded-lg bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-semibold shadow-md shadow-pink-500/20 transition-all text-sm md:text-base cursor-pointer">
                {{ __('Ok') }}
            </button>
            <a href="/dashboard/my-plan" onclick="handleGreetingAction('my-plan')"
                class="px-6 py-2 rounded-lg bg-slate-500 hover:bg-slate-600 text-white font-semibold shadow-lg shadow-slate-500/30 transition-all text-sm md:text-base">
                {{ __('My Plan') }}
            </a>
        </div>

        <!-- Footer -->
        <div class="text-center text-xs text-slate-400">
            {{ __('Made with') }} <i class="fas fa-heart text-sm text-red-500 mx-0.5"></i> {{ __('by') }} Shirokami Ryzen
        </div>
    </div>
</div>

<script>
    (function() {
        let greetingTargetUrl = '';

        window.openGreetingPopup = function(e) {
            if (e) {
                e.preventDefault();
                // Store the href of the clicked link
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
            }, 300);
        };

        window.handleGreetingAction = function(action) {
            window.closeGreetingPopup();

            if (action === 'ok' && greetingTargetUrl) {
                // Wait slightly for the close animation to start/finish purely for UX, 
                // but usually we want to go immediately. 
                // Let's go after a short delay to let the user see the click register.
                setTimeout(() => {
                    window.location.href = greetingTargetUrl;
                }, 300);
            }
        };

        // Close on backdrop click
        const backdrop = document.getElementById('greeting-backdrop');
        if (backdrop) {
            backdrop.addEventListener('click', window.closeGreetingPopup);
        }
    })();
</script>


