@php
    $currentLocale = app()->getLocale();
    $allowedCodes = \App\Http\Controllers\LanguageController::getAllowedLocales();
    $presetMetadata = [
        'en' => [
            'name' => 'English',
            'short' => 'EN',
            'flag_svg' => '<svg class="w-4 h-3 rounded-[2px] object-cover shrink-0" viewBox="0 0 640 480"><path fill="#bd3d44" d="M0 0h640v480H0z"/><path stroke="#fff" stroke-width="37" d="M0 55.5h640M0 129h640M0 203h640M0 277h640M0 351h640M0 424.5h640"/><path fill="#192f5d" d="M0 0h286v258H0z"/></svg>'
        ],
        'id' => [
            'name' => 'Indonesia',
            'short' => 'ID',
            'flag_svg' => '<svg class="w-4 h-3 rounded-[2px] object-cover shrink-0 border border-border" viewBox="0 0 640 480"><path fill="#e70011" d="M0 0h640v240H0z"/><path fill="#fff" d="M0 240h640v240H0z"/></svg>'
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
                'flag_svg' => '<svg class="w-4 h-3 rounded-[2px] object-cover shrink-0 border border-border" viewBox="0 0 640 480"><rect width="640" height="480" fill="#71717a"/><text x="320" y="275" font-size="120" font-weight="bold" fill="#ffffff" text-anchor="middle" font-family="sans-serif">' . $short . '</text></svg>'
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

    <!-- Trigger Button -->
    <button @click="open = !open"
        type="button"
        aria-label="Switch Language"
        class="h-9 px-2.5 inline-flex items-center justify-center rounded-md border border-border bg-background hover:bg-accent text-foreground transition-colors gap-1.5 cursor-pointer text-xs font-medium shrink-0 select-none">
        <i class="fas fa-globe text-muted-foreground text-xs"></i>
        <span class="uppercase tracking-wide leading-none">{{ $current['short'] }}</span>
        <i class="fas fa-chevron-down text-[9px] text-muted-foreground transition-transform duration-150" :class="{ 'rotate-180': open }"></i>
    </button>

    <!-- Popover Menu -->
    <div x-show="open"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        class="absolute right-0 mt-1.5 w-36 rounded-md bg-popover text-popover-foreground border border-border shadow-md p-1 z-50 text-xs"
        style="display: none;">

        @foreach($locales as $code => $loc)
            <button type="button"
                @click="switchLang('{{ $code }}')"
                class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-sm text-foreground hover:bg-accent transition-colors cursor-pointer {{ $currentLocale === $code ? 'bg-accent font-medium' : 'text-muted-foreground' }}">
                <span class="flex items-center gap-2">
                    {!! $loc['flag_svg'] !!}
                    <span>{{ $loc['name'] }}</span>
                </span>
                @if($currentLocale === $code)
                    <i class="fas fa-check text-[10px] text-foreground"></i>
                @endif
            </button>
        @endforeach
    </div>
</div>
