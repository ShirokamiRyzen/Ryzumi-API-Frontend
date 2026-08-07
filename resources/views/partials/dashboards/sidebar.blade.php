<!-- Sidebar -->
<aside id="sidebar"
    class="w-64 bg-white dark:bg-[#181a24] border-r border-slate-200 dark:border-[#202230] flex flex-col fixed inset-y-0 left-0 z-50 transform -translate-x-full lg:static lg:translate-x-0 transition-transform duration-300 shrink-0">
    <div class="h-20 flex items-center px-6 border-b border-slate-200 dark:border-[#202230]">
        <!-- Logo -->
        <a href="/" wire:navigate class="flex items-center gap-2 group">
            <div class="w-10 h-10 rounded-xl flex items-center">
                <img src="/android-chrome-192x192.png" alt="Header">
            </div>
            <span class="text-2xl font-bold text-pink-600 dark:text-pink-400 tracking-tight font-cute">
                Ryzumi<span class="text-slate-800 dark:text-slate-100">API</span>
            </span>
        </a>
    </div>

    <!-- Navigation Links -->
    <nav id="sidebar-nav" class="flex-1 overflow-y-auto py-6 px-4 space-y-1.5">
        @php
            $role = auth()->user()->role;
        @endphp

        <div class="px-4 pb-2">
            <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('Main Menu') }}</p>
        </div>

        <a href="/dashboard" wire:navigate
            class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
            <i class="fas fa-chart-pie fa-fw shrink-0"></i>
            <span class="truncate">{{ __('Dashboard') }}</span>
        </a>

        <a href="/docs" target="_blank"
            class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400">
            <i class="fas fa-book-open fa-fw shrink-0"></i>
            <span class="truncate">{{ __('Documentation') }}</span>
        </a>

        @if ($role != 1)
            <a href="/dashboard/my-plan" wire:navigate
                class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/my-plan*') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
                <i class="fas fa-gem fa-fw shrink-0"></i>
                <span class="truncate">{{ __('My Plan') }}</span>
            </a>
        @endif

        <a href="/dashboard/ips" wire:navigate
            class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/ips*') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
            <i class="fas fa-network-wired fa-fw shrink-0"></i>
            <span class="truncate">{{ __('IP Manager') }}</span>
        </a>

        <a href="/dashboard/ip-check" wire:navigate
            class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/ip-check*') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
            <i class="fas fa-search-location fa-fw shrink-0"></i>
            <span class="truncate">{{ __('IP Checker') }}</span>
        </a>

        @php
            $unackCount = auth()->check() ? auth()->user()->unacknowledgedWarns()->count() : 0;
        @endphp
        <a href="/dashboard/my-warns" wire:navigate
            class="flex items-center justify-between px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/my-warns*') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
            <div class="flex items-center gap-3 min-w-0">
                <i class="fas fa-exclamation-triangle fa-fw shrink-0 text-amber-500"></i>
                <span class="truncate">{{ __('My Warn') }}</span>
            </div>
            @if ($unackCount > 0)
                <span class="px-2 py-0.5 text-[10px] font-extrabold bg-amber-500 text-white rounded-full animate-pulse ml-1">
                    {{ $unackCount }}
                </span>
            @endif
        </a>

        @if ($role == 1)
            <!-- Admin Specific Navigation -->
            <div class="pt-4 pb-2">
                <p class="px-4 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('Admin Control') }}</p>
            </div>

            <a href="/dashboard/users" wire:navigate
                class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/users*') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
                <i class="fas fa-users fa-fw shrink-0"></i>
                <span class="truncate">{{ __('Users Manager') }}</span>
            </a>

            <a href="/dashboard/warns" wire:navigate
                class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/warns*') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
                <i class="fas fa-bullhorn fa-fw shrink-0"></i>
                <span class="truncate">{{ __('Warn Manager') }}</span>
            </a>

            <a href="/dashboard/ip-users" wire:navigate
                class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/ip-users*') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
                <i class="fas fa-globe fa-fw shrink-0"></i>
                <span class="truncate">{{ __('IP User Manager') }}</span>
            </a>

            <a href="/dashboard/plans" wire:navigate
                class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/plans*') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
                <i class="fas fa-gem fa-fw shrink-0"></i>
                <span class="truncate">{{ __('Plan Manager') }}</span>
            </a>

            <a href="/dashboard/routes" wire:navigate
                class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/routes*') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
                <i class="fas fa-route fa-fw shrink-0"></i>
                <span class="truncate">{{ __('Route Manager') }}</span>
            </a>

            <a href="/dashboard/backend-config" wire:navigate
                class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/backend-config*') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
                <i class="fas fa-sliders-h fa-fw shrink-0"></i>
                <span class="truncate">{{ __('Backend Config') }}</span>
            </a>

            <a href="/dashboard/s3-config" wire:navigate
                class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/s3-config*') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
                <i class="fas fa-hdd fa-fw shrink-0"></i>
                <span class="truncate">{{ __('S3 Config') }}</span>
            </a>

            <a href="/dashboard/logs" wire:navigate
                class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/logs*') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
                <i class="fas fa-terminal fa-fw shrink-0"></i>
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
            <!-- Available Services -->
            <div class="pt-4 pb-2">
                <p class="px-4 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('Available Services') }}</p>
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
                class="flex items-center justify-between px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/services/All+Feature') || request()->is('dashboard/services/All Feature') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }} {{ !$allFeaturesHasAccess ? 'opacity-60' : '' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <i class="fas fa-border-all fa-fw shrink-0"></i>
                    <span class="truncate">{{ __('All Feature') }}</span>
                </div>
                @if (!$allFeaturesHasAccess)
                    <i class="fas fa-lock text-[10px] text-amber-500 dark:text-amber-400 shrink-0 ml-1" title="Upgrade Plan"></i>
                @endif
            </a>

            @forelse ($tags as $tag)
                @php
                    $icon = $iconMap[$tag] ?? 'fas fa-circle-dot';
                    $hasAccess = true;
                    if ($role != 1) { // only check for non-admin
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
                    class="flex items-center justify-between px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/services/' . urlencode($tag)) ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }} {{ !$hasAccess ? 'opacity-60' : '' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <i class="{{ $icon }} fa-fw shrink-0"></i>
                        <span class="truncate">{{ $tag }}</span>
                    </div>
                    @if (!$hasAccess)
                        <i class="fas fa-lock text-[10px] text-amber-500 dark:text-amber-400 shrink-0 ml-1" title="Upgrade Plan"></i>
                    @endif
                </a>
            @empty
                <div class="px-4 py-2 text-[10px] text-slate-400 dark:text-slate-600 italic select-none">
                    {{ __('No services available') }}
                </div>
            @endforelse
            @endif

            <!-- Profile Settings -->
            <div class="pt-4 pb-2 border-t border-slate-100 dark:border-[#202230]/50 mt-4">
                <p class="px-4 text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('Account Settings') }}</p>
            </div>
            <a href="/dashboard/profile" wire:navigate
                class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all whitespace-nowrap {{ request()->is('dashboard/profile*') ? 'bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-pink-500/5 dark:hover:bg-pink-500/10 hover:text-pink-600 dark:hover:text-pink-400' }}">
                <i class="fas fa-user-cog fa-fw shrink-0"></i>
                <span class="truncate">{{ __('My Profile') }}</span>
            </a>
    </nav>

    <div class="p-4 border-t border-slate-200 dark:border-[#202230]">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full py-2.5 rounded-xl bg-red-50 dark:bg-red-950/20 text-red-600 dark:text-red-400 font-semibold hover:bg-red-100 transition-all flex items-center justify-center gap-2 cursor-pointer font-cute whitespace-nowrap">
                <i class="fas fa-sign-out-alt shrink-0"></i> <span>{{ __('Logout') }}</span>
            </button>
        </form>
    </div>
</aside>
