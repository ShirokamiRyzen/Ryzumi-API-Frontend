<!-- Sidebar -->
<aside id="sidebar"
    class="w-64 bg-card border-r border-border flex flex-col fixed inset-y-0 left-0 z-50 transform -translate-x-full lg:static lg:translate-x-0 transition-transform duration-200 shrink-0">
    <!-- Brand Header -->
    <div class="h-16 flex items-center px-4 border-b border-border shrink-0">
        <a href="/" wire:navigate class="flex items-center gap-3">
            <img src="/android-chrome-192x192.png" alt="Ryzumi API" class="w-9 h-9 rounded-lg object-contain shrink-0">
            <span class="text-xl font-bold tracking-tight text-rose-600 dark:text-rose-400">
                Ryzumi<span class="text-foreground font-semibold">API</span>
            </span>
        </a>
    </div>

    <!-- Navigation Links -->
    <nav id="sidebar-nav" class="flex-1 overflow-y-auto py-4 px-3 space-y-0.5">
        @php
            $role = auth()->user()->role;
            $navBase = 'flex items-center gap-2.5 px-2.5 py-2 rounded-md text-sm transition-colors whitespace-nowrap';
            $navActive = 'bg-rose-500/10 text-rose-600 dark:text-rose-400 font-medium border border-rose-500/20';
            $navIdle = 'text-muted-foreground hover:bg-accent/70 hover:text-foreground border border-transparent';
        @endphp

        <div class="px-2.5 pb-1.5 pt-1">
            <p class="text-[11px] font-medium text-muted-foreground/80 tracking-wide">{{ __('Main Menu') }}</p>
        </div>

        <a href="/dashboard" wire:navigate
            class="{{ $navBase }} {{ request()->is('dashboard') ? $navActive : $navIdle }}">
            <i class="fas fa-chart-pie fa-fw text-xs shrink-0"></i>
            <span class="truncate">{{ __('Dashboard') }}</span>
        </a>

        <a href="/docs" target="_blank"
            class="{{ $navBase }} {{ $navIdle }} justify-between">
            <div class="flex items-center gap-2.5 min-w-0">
                <i class="fas fa-book-open fa-fw text-xs shrink-0"></i>
                <span class="truncate">{{ __('Documentation') }}</span>
            </div>
            <i class="fas fa-arrow-up-right-from-square text-[10px] opacity-50 shrink-0"></i>
        </a>

        @if ($role != 1)
            <a href="/dashboard/my-plan" wire:navigate
                class="{{ $navBase }} {{ request()->is('dashboard/my-plan*') ? $navActive : $navIdle }}">
                <i class="fas fa-gem fa-fw text-xs shrink-0"></i>
                <span class="truncate">{{ __('My Plan') }}</span>
            </a>
        @endif

        <a href="/dashboard/ips" wire:navigate
            class="{{ $navBase }} {{ request()->is('dashboard/ips*') ? $navActive : $navIdle }}">
            <i class="fas fa-network-wired fa-fw text-xs shrink-0"></i>
            <span class="truncate">{{ __('IP Manager') }}</span>
        </a>

        <a href="/dashboard/ip-check" wire:navigate
            class="{{ $navBase }} {{ request()->is('dashboard/ip-check*') ? $navActive : $navIdle }}">
            <i class="fas fa-search-location fa-fw text-xs shrink-0"></i>
            <span class="truncate">{{ __('IP Checker') }}</span>
        </a>

        @php
            $unackCount = auth()->check() ? auth()->user()->unacknowledgedWarns()->count() : 0;
        @endphp
        <a href="/dashboard/my-warns" wire:navigate
            class="{{ $navBase }} justify-between {{ request()->is('dashboard/my-warns*') ? $navActive : $navIdle }}">
            <div class="flex items-center gap-2.5 min-w-0">
                <i class="fas fa-exclamation-triangle fa-fw text-xs shrink-0 text-amber-500"></i>
                <span class="truncate">{{ __('My Warn') }}</span>
            </div>
            @if ($unackCount > 0)
                <span class="px-1.5 py-0.5 text-[10px] font-semibold bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/30 rounded-md tabular-nums">
                    {{ $unackCount }}
                </span>
            @endif
        </a>

        @if ($role == 1)
            <!-- Admin Specific Navigation -->
            <div class="pt-5 pb-1.5 px-2.5">
                <p class="text-[11px] font-medium text-muted-foreground/80 tracking-wide">{{ __('Admin Control') }}</p>
            </div>

            <a href="/dashboard/users" wire:navigate
                class="{{ $navBase }} {{ request()->is('dashboard/users*') ? $navActive : $navIdle }}">
                <i class="fas fa-users fa-fw text-xs shrink-0"></i>
                <span class="truncate">{{ __('Users Manager') }}</span>
            </a>

            <a href="/dashboard/warns" wire:navigate
                class="{{ $navBase }} {{ request()->is('dashboard/warns*') ? $navActive : $navIdle }}">
                <i class="fas fa-bullhorn fa-fw text-xs shrink-0"></i>
                <span class="truncate">{{ __('Warn Manager') }}</span>
            </a>

            <a href="/dashboard/ip-users" wire:navigate
                class="{{ $navBase }} {{ request()->is('dashboard/ip-users*') ? $navActive : $navIdle }}">
                <i class="fas fa-globe fa-fw text-xs shrink-0"></i>
                <span class="truncate">{{ __('IP User Manager') }}</span>
            </a>

            <a href="/dashboard/plans" wire:navigate
                class="{{ $navBase }} {{ request()->is('dashboard/plans*') ? $navActive : $navIdle }}">
                <i class="fas fa-gem fa-fw text-xs shrink-0"></i>
                <span class="truncate">{{ __('Plan Manager') }}</span>
            </a>

            <a href="/dashboard/routes" wire:navigate
                class="{{ $navBase }} {{ request()->is('dashboard/routes*') ? $navActive : $navIdle }}">
                <i class="fas fa-route fa-fw text-xs shrink-0"></i>
                <span class="truncate">{{ __('Route Manager') }}</span>
            </a>

            <a href="/dashboard/backend-config" wire:navigate
                class="{{ $navBase }} {{ request()->is('dashboard/backend-config*') ? $navActive : $navIdle }}">
                <i class="fas fa-sliders-h fa-fw text-xs shrink-0"></i>
                <span class="truncate">{{ __('Backend Config') }}</span>
            </a>

            <a href="/dashboard/s3-config" wire:navigate
                class="{{ $navBase }} {{ request()->is('dashboard/s3-config*') ? $navActive : $navIdle }}">
                <i class="fas fa-hdd fa-fw text-xs shrink-0"></i>
                <span class="truncate">{{ __('S3 Config') }}</span>
            </a>

            <a href="/dashboard/logs" wire:navigate
                class="{{ $navBase }} {{ request()->is('dashboard/logs*') ? $navActive : $navIdle }}">
                <i class="fas fa-terminal fa-fw text-xs shrink-0"></i>
                <span class="truncate">{{ __('System Logs') }}</span>
            </a>
        @endif

        @php
            $activeNode = \App\Models\BackendConfig::where('is_active', true)->first();
            $tags = [];
            if ($activeNode) {
                $tags = \App\Models\BackendConfig::getSwaggerTags($activeNode);
            }
            $iconMap = [
                'Uploader' => 'fas fa-upload',
                'Downloader' => 'fas fa-download',
                'Ai' => 'fas fa-robot',
                'AI' => 'fas fa-robot',
                'Tool' => 'fas fa-wrench',
                'Tools' => 'fas fa-wrench',
                'Search' => 'fas fa-magnifying-glass',
                'Stalk' => 'fas fa-user-secret',
                'Image' => 'fas fa-image',
                'Weebs' => 'fas fa-fire',
                'Anime' => 'fas fa-film',
                'Otakudesu' => 'fas fa-tv',
                'Manga' => 'fas fa-book-open-reader',
                'Komiku' => 'fas fa-book-open-reader',
                'Misc' => 'fas fa-ellipsis',
            ];
        @endphp

        @if($activeNode)
            <div class="pt-5 pb-1.5 px-2.5">
                <p class="text-[11px] font-medium text-muted-foreground/80 tracking-wide">{{ __('Available Services') }}</p>
            </div>

            @php
                $allFeaturesHasAccess = true;
                if ($role != 1) {
                    $user = auth()->user();
                    if (empty($user->plan_id) || $user->isPlanExpired()) {
                        $allFeaturesHasAccess = false;
                    }
                }
            @endphp
            <a href="/dashboard/services/All+Feature" wire:navigate
                class="{{ $navBase }} justify-between {{ request()->is('dashboard/services/All+Feature') || request()->is('dashboard/services/All Feature') ? $navActive : $navIdle }} {{ !$allFeaturesHasAccess ? 'opacity-60' : '' }}">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i class="fas fa-border-all fa-fw text-xs shrink-0"></i>
                    <span class="truncate">{{ __('All Feature') }}</span>
                </div>
                @if (!$allFeaturesHasAccess)
                    <i class="fas fa-lock text-[10px] text-amber-500 shrink-0 ml-1" title="Upgrade Plan"></i>
                @endif
            </a>

            @forelse ($tags as $tag)
                @php
                    $icon = $iconMap[$tag] ?? 'fas fa-circle-dot';
                    $hasAccess = true;
                    if ($role != 1) {
                        $user = auth()->user();
                        if (empty($user->plan_id) || $user->isPlanExpired()) {
                            $hasAccess = false;
                        } else {
                            $restrictedPlansCount = \App\Models\CategoryPlan::where('category', $tag)->count();
                            if ($restrictedPlansCount > 0) {
                                $hasPlanAccess = \App\Models\CategoryPlan::where('category', $tag)
                                    ->where('plan_id', $user->plan_id)
                                    ->exists();
                                if (!$hasPlanAccess) {
                                    $hasAccess = false;
                                }
                            }
                        }
                    }
                @endphp
                <a href="/dashboard/services/{{ urlencode($tag) }}" wire:navigate
                    class="{{ $navBase }} justify-between {{ request()->is('dashboard/services/' . urlencode($tag)) ? $navActive : $navIdle }} {{ !$hasAccess ? 'opacity-60' : '' }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <i class="{{ $icon }} fa-fw text-xs shrink-0"></i>
                        <span class="truncate">{{ $tag }}</span>
                    </div>
                    @if (!$hasAccess)
                        <i class="fas fa-lock text-[10px] text-amber-500 shrink-0 ml-1" title="Upgrade Plan"></i>
                    @endif
                </a>
            @empty
                <div class="px-2.5 py-2 text-xs text-muted-foreground italic select-none">
                    {{ __('No services available') }}
                </div>
            @endforelse
        @endif

        <!-- Account Settings -->
        <div class="pt-5 pb-1.5 px-2.5 border-t border-border mt-4">
            <p class="text-[11px] font-medium text-muted-foreground/80 tracking-wide">{{ __('Account Settings') }}</p>
        </div>
        <a href="/dashboard/profile" wire:navigate
            class="{{ $navBase }} {{ request()->is('dashboard/profile*') ? $navActive : $navIdle }}">
            <i class="fas fa-user-cog fa-fw text-xs shrink-0"></i>
            <span class="truncate">{{ __('My Profile') }}</span>
        </a>
    </nav>

    <div class="p-3 border-t border-border">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="w-full h-9 px-3 rounded-md border border-border bg-background hover:bg-destructive/10 hover:text-destructive hover:border-destructive/30 text-muted-foreground text-sm font-medium transition-colors flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap">
                <i class="fas fa-sign-out-alt text-xs shrink-0"></i>
                <span>{{ __('Logout') }}</span>
            </button>
        </form>
    </div>
</aside>
