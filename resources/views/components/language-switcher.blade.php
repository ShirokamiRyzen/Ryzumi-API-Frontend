@php
    $currentLocale = app()->getLocale();
    $allowedCodes = \App\Http\Controllers\LanguageController::getAllowedLocales();
    $presetMetadata = [
        'en' => [
            'name' => 'English',
            'short' => 'EN',
            'flag_svg' => '<svg class="w-4 h-3 rounded-[2px] object-cover shrink-0 shadow-xs" viewBox="0 0 640 480"><path fill="#bd3d44" d="M0 0h640v480H0z"/><path stroke="#fff" stroke-width="37" d="M0 55.5h640M0 129h640M0 203h640M0 277h640M0 351h640M0 424.5h640"/><path fill="#192f5d" d="M0 0h286v258H0z"/></svg>'
        ],
        'id' => [
            'name' => 'Indonesia',
            'short' => 'ID',
            'flag_svg' => '<svg class="w-4 h-3 rounded-[2px] object-cover shrink-0 shadow-xs border border-slate-200/50 dark:border-slate-700/50" viewBox="0 0 640 480"><path fill="#e70011" d="M0 0h640v240H0z"/><path fill="#fff" d="M0 240h640v240H0z"/></svg>'
        ],
        'jv' => [
            'name' => 'Jawa',
            'short' => 'JV',
            'flag_svg' => '<svg class="w-4 h-3 rounded-[2px] object-cover shrink-0 shadow-xs border border-slate-200/50 dark:border-slate-700/50" viewBox="0 0 640 480"><path fill="#e70011" d="M0 0h640v240H0z"/><path fill="#fff" d="M0 240h640v240H0z"/><circle cx="320" cy="240" r="100" fill="#f59e0b"/><text x="320" y="275" font-size="110" font-weight="bold" fill="#ffffff" text-anchor="middle" font-family="sans-serif">JV</text></svg>'
        ],
        'su' => [
            'name' => 'Sunda',
            'short' => 'SU',
            'flag_svg' => '<svg class="w-4 h-3 rounded-[2px] object-cover shrink-0 shadow-xs border border-slate-200/50 dark:border-slate-700/50" viewBox="0 0 640 480"><path fill="#e70011" d="M0 0h640v240H0z"/><path fill="#fff" d="M0 240h640v240H0z"/><circle cx="320" cy="240" r="100" fill="#10b981"/><text x="320" y="275" font-size="110" font-weight="bold" fill="#ffffff" text-anchor="middle" font-family="sans-serif">SU</text></svg>'
        ]
    ];
    $locales = [];
    foreach ($allowedCodes as $code) {
        if (isset($presetMetadata[$code])) {
            $locales[$code] = $presetMetadata[$code];
        } else {
            $short = strtoupper(substr($code, 0, 3));
            $locales[$code] = [
                'name' => ucfirst($code),
                'short' => $short,
                'flag_svg' => '<svg class="w-4 h-3 rounded-[2px] object-cover shrink-0 shadow-xs border border-slate-200/50 dark:border-slate-700/50" viewBox="0 0 640 480"><rect width="640" height="480" fill="#64748b"/><text x="320" y="275" font-size="120" font-weight="bold" fill="#ffffff" text-anchor="middle" font-family="sans-serif">' . $short . '</text></svg>'
            ];
        }
    }
    $current = $locales[$currentLocale] ?? (reset($locales) ?: ['short' => strtoupper($currentLocale)]);
@endphp

<div class="relative" 
    x-data="{ 
        open: false, 
        currentLocale: '{{ $currentLocale }}',
        init() {
            const saved = localStorage.getItem('locale');
            const allowed = {{ json_encode($allowedCodes) }};
            if (saved && allowed.includes(saved)) {
                document.cookie = 'locale=' + saved + ';path=/;max-age=31536000;SameSite=Lax';
                if (saved !== this.currentLocale) {
                    this.switchLang(saved, false);
                }
            } else {
                localStorage.setItem('locale', this.currentLocale);
                document.cookie = 'locale=' + this.currentLocale + ';path=/;max-age=31536000;SameSite=Lax';
            }
        },
        async switchLang(code, manual = true) {
            localStorage.setItem('locale', code);
            document.cookie = 'locale=' + code + ';path=/;max-age=31536000;SameSite=Lax';
            if (this.currentLocale === code && !manual) return;
            try {
                const res = await fetch('/lang/' + code, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                if (res.ok) {
                    this.currentLocale = code;
                    if (window.Livewire && typeof window.Livewire.navigate === 'function') {
                        window.Livewire.navigate(window.location.href);
                    } else {
                        window.location.reload();
                    }
                }
            } catch (err) {
                console.error('Failed to switch language:', err);
            }
            this.open = false;
        }
    }" 
    @click.outside="open = false">
    
    <!-- Compact Language Switcher Trigger Button -->
    <button @click="open = !open" 
        type="button"
        aria-label="Switch Language"
        class="group h-10 px-3 inline-flex items-center justify-center rounded-lg skeuo-card hover:border-pink-500/40 transition-all duration-300 gap-1.5 shadow-sm cursor-pointer text-slate-700 dark:text-slate-200 text-xs shrink-0 select-none">
        <i class="fas fa-globe text-pink-500 dark:text-pink-400 text-sm"></i>
        <span class="font-bold uppercase tracking-wider text-slate-800 dark:text-slate-100 text-xs leading-none">{{ $current['short'] }}</span>
        <i class="fas fa-chevron-down text-[10px] text-slate-400 dark:text-slate-500 transition-transform duration-200" :class="{ 'rotate-180': open }"></i>
    </button>

    <!-- Simple Compact Dropdown Menu -->
    <div x-show="open" 
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        class="absolute right-0 mt-2 w-36 rounded-xl bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] shadow-xl py-1 z-50 text-xs"
        style="display: none;">
        
        @foreach($locales as $code => $loc)
            <button type="button"
                @click="switchLang('{{ $code }}')"
                class="w-full flex items-center justify-between px-3 py-2 text-slate-700 dark:text-slate-200 hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400 font-medium transition-colors cursor-pointer {{ $currentLocale === $code ? 'bg-pink-500/5 text-pink-600 dark:text-pink-400 font-bold' : '' }}">
                <span class="flex items-center gap-2">
                    {!! $loc['flag_svg'] !!}
                    <span>{{ $loc['name'] }}</span>
                </span>
                @if($currentLocale === $code)
                    <i class="fas fa-check text-[10px] text-pink-500"></i>
                @endif
            </button>
        @endforeach
    </div>
</div>
