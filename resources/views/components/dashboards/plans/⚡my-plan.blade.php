<?php

use Livewire\Component;
use App\Models\User;

new class extends Component {
    public function mount()
    {
        // Initial setup if needed
    }
};
?>

<div class="space-y-8">
    @if (request()->has('mustika_ref'))
        @php
            $tempUser = auth()->user();
            $isPremium = $tempUser->plan && !$tempUser->plan->is_default;
        @endphp

        @if ($isPremium)
            <div x-data x-init="Swal.fire({
                        title: '{{ __('Payment Successful!') }}',
                        text: '{{ __('Thank you! Your subscription plan has been successfully upgraded to :plan.', ['plan' => $tempUser->plan->name]) }}',
                        icon: 'success',
                        background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                        color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                        confirmButtonColor: '#10b981',
                        confirmButtonText: '{{ __('Awesome!') }}'
                    })"></div>
        @else
            <div x-data x-init="Swal.fire({
                        title: '{{ __('Payment Processing...') }}',
                        text: '{{ __('Your transaction is currently being processed by the gateway. If your plan does not upgrade in a few seconds, please try refreshing this page.') }}',
                        icon: 'info',
                        background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                        color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                        confirmButtonColor: '#ec4899',
                        confirmButtonText: '{{ __('OK') }}'
                    })"></div>
        @endif
    @endif

    <!-- Header -->
    <div class="mb-4">
        <h2 class="text-xl font-extrabold text-slate-800 dark:text-white ">{{ __('My Subscription Plan') }}
        </h2>
        <p class="text-xs text-slate-400 mt-1">
            {{ __('Check your API subscription details, current limits, quotas, and expiration status.') }}</p>
    </div>

    @php
        $user = auth()->user();
        $plan = $user->plan;
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-stretch">
        <!-- Plan Badge & Expiry Card -->
        <div
            class="relative overflow-hidden rounded-lg bg-gradient-to-br from-rose-600 to-rose-700 p-6 text-white shadow-xs flex flex-col justify-between lg:col-span-1">
            <div class="pointer-events-none absolute -right-8 -top-8 h-32 w-32 rounded-full bg-white/10"></div>
            <div class="pointer-events-none absolute -right-4 -bottom-10 h-36 w-36 rounded-full border border-white/15"></div>
            <div class="pointer-events-none absolute right-14 bottom-4 h-12 w-12 rounded-full bg-white/10"></div>

            <div class="relative z-10">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-medium text-white bg-white/15 border border-white/20 px-2.5 py-0.5 rounded-md">{{ __('Active Plan') }}</span>
                    <i class="fas fa-gem text-sm text-white/80"></i>
                </div>
                <h3 class="text-3xl font-semibold text-white mt-5 tracking-tight">
                    {{ $plan ? $plan->name : __('No Active Plan') }}
                </h3>
                <p class="text-xs text-white/80 mt-2 leading-relaxed">
                    @if (!$plan)
                        @if (!$user->email_verified_at)
                            {{ __('Please verify your email address first to activate the default Free Plan.') }}
                        @else
                            {{ __('Your account does not have an active plan. Please purchase or upgrade a plan.') }}
                        @endif
                    @elseif ($plan->is_default)
                        {{ __('Standard default registration tier.') }}
                    @else
                        {{ __('Premium subscription tier.') }}
                    @endif
                </p>
            </div>

            <div class="relative z-10 mt-10 pt-5 border-t border-white/20">
                <span class="text-xs font-medium text-white/75 block">{{ __('Expiration Status') }}</span>
                <div class="mt-2 flex items-center gap-2.5">
                    @if($user->isPlanExpired())
                        <span class="w-2 h-2 rounded-full bg-rose-200"></span>
                        <span class="text-base font-semibold text-white">{{ __('EXPIRED') }}</span>
                    @elseif($user->plan_expired_at)
                        <span class="w-2 h-2 rounded-full bg-emerald-300"></span>
                        <span class="text-lg font-bold">{{ now()->diffInDays($user->plan_expired_at) }}
                            {{ __('Days Left') }}</span>
                    @else
                        <div class="w-2.5 h-2.5 rounded-full bg-emerald-300 animate-pulse"></div>
                        <span class="text-lg font-bold">{{ __('LIFETIME') }}</span>
                    @endif
                </div>
                @if($user->plan_expired_at)
                    <span class="text-[10px] text-white/75 mt-1 block">{{ __('Expires on') }}
                        {{ $user->plan_expired_at->format('d M Y, H:i') }}</span>
                @else
                    <span class="text-[10px] text-white/75 mt-1 block">{{ __('Your access token does not expire.') }}</span>
                @endif
            </div>

            @php
                $highestPlan = \App\Models\Plan::orderBy('price', 'desc')->first();
                $isHighest = $highestPlan && $plan && $plan->id == $highestPlan->id;
            @endphp
            @if (!$isHighest)
                <div class="mt-6 pt-6 border-t border-white/20">
                    <a href="/pricing"
                        class="w-full py-2.5 rounded-lg bg-white text-rose-600 font-extrabold text-xs uppercase tracking-widest text-center block transition-all hover:scale-[1.02] shadow-md shadow-pink-600/10 cursor-pointer">
                        {{ __('Upgrade Plan') }}
                    </a>
                </div>
            @endif
        </div>

        <!-- Limits & Quotas Details -->
        <div
            class="lg:col-span-2 glass-card-static p-8 rounded-lg shadow-sm flex flex-col justify-between border border-slate-200 dark:border-transparent">
            <div>
                <h3 class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-6">
                    {{ __('API Resource Quotas & Limits') }}</h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Whitelist IP Limit -->
                    <div
                        class="bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border p-6 rounded-lg space-y-4">
                        <div
                            class="w-10 h-10 rounded-xl bg-rose-500/10 dark:bg-rose-600/10 text-rose-500 flex items-center justify-center">
                            <i class="fas fa-shield-halved text-lg"></i>
                        </div>
                        <div>
                            <span
                                class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">{{ __('Max Whitelist IP') }}</span>
                            <div class="flex items-baseline gap-1 mt-1">
                                <span
                                    class="text-2xl font-extrabold text-slate-800 dark:text-white ">{{ $user->getEffectiveMaxWhitelistIps() }}</span>
                                <span class="text-slate-400 text-xs font-semibold">{{ __('IP Address') }}</span>
                            </div>
                        </div>
                        @if(!is_null($user->max_whitelist_ips))
                            <span
                                class="inline-block text-[8px] font-bold bg-amber-50 dark:bg-amber-950/20 text-amber-600 dark:text-amber-400 px-2 py-0.5 rounded-full border border-amber-200/50">{{ __('Custom Override') }}</span>
                        @else
                            <span
                                class="inline-block text-[8px] font-bold bg-slate-100 dark:bg-muted text-slate-400 px-2 py-0.5 rounded-full">{{ __('Plan Default') }}</span>
                        @endif
                    </div>

                    <!-- Requests / Minute Limit -->
                    <div
                        class="bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border p-6 rounded-lg space-y-4">
                        <div
                            class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-500/10 text-blue-500 flex items-center justify-center">
                            <i class="fas fa-bolt text-lg"></i>
                        </div>
                        <div>
                            <span
                                class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">{{ __('Speed Limit') }}</span>
                            <div class="flex items-baseline gap-1 mt-1">
                                <span
                                    class="text-2xl font-extrabold text-slate-800 dark:text-white ">{{ number_format($user->getEffectiveLimitPerMinute()) }}</span>
                                <span class="text-slate-400 text-xs font-semibold">{{ __('req/min') }}</span>
                            </div>
                        </div>
                        @if(!is_null($user->limit_per_minute))
                            <span
                                class="inline-block text-[8px] font-bold bg-amber-50 dark:bg-amber-950/20 text-amber-600 dark:text-amber-400 px-2 py-0.5 rounded-full border border-amber-200/50">{{ __('Custom Override') }}</span>
                        @else
                            <span
                                class="inline-block text-[8px] font-bold bg-slate-100 dark:bg-muted text-slate-400 px-2 py-0.5 rounded-full">{{ __('Plan Default') }}</span>
                        @endif
                    </div>

                    <!-- Daily Quota Limit -->
                    <div
                        class="bg-slate-50/50 dark:bg-muted/40 border border-slate-200 dark:border-border p-6 rounded-lg space-y-4">
                        <div
                            class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-500/10 text-emerald-500 flex items-center justify-center">
                            <i class="fas fa-chart-bar text-lg"></i>
                        </div>
                        <div>
                            <span
                                class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">{{ __('Daily Quota') }}</span>
                            <div class="flex items-baseline gap-1 mt-1">
                                <span
                                    class="text-2xl font-extrabold text-slate-800 dark:text-white ">{{ number_format($user->getEffectiveLimitPerDay()) }}</span>
                                <span class="text-slate-400 text-xs font-semibold">{{ __('req/day') }}</span>
                            </div>
                        </div>
                        @if(!is_null($user->limit_per_day))
                            <span
                                class="inline-block text-[8px] font-bold bg-amber-50 dark:bg-amber-950/20 text-amber-600 dark:text-amber-400 px-2 py-0.5 rounded-full border border-amber-200/50">{{ __('Custom Override') }}</span>
                        @else
                            <span
                                class="inline-block text-[8px] font-bold bg-slate-100 dark:bg-muted text-slate-400 px-2 py-0.5 rounded-full">{{ __('Plan Default') }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Notes Section -->
            <div
                class="mt-6 p-4 rounded-lg bg-rose-500/10 dark:bg-pink-950/10 border border-pink-100 dark:border-pink-900/30 text-[11px] leading-relaxed text-rose-600 dark:text-rose-400 flex items-center gap-3">
                <i class="fas fa-info-circle text-lg shrink-0"></i>
                <div>
                    <strong>{{ __('Need higher limits or custom features?') }}</strong>
                    {{ __('Contact the administrator to upgrade your plan, whitelists, or daily call thresholds.') }}
                </div>
            </div>
        </div>
    </div>

    <!-- Category Permissions Card -->
    <div class="glass-card-static p-8 rounded-lg shadow-sm border border-slate-200 dark:border-transparent mt-8">
        <h3 class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-6 ">
            {{ __('Service Category Access Permissions') }}</h3>

        @php
            $activeNode = \App\Models\BackendConfig::where('is_active', true)->first();
            $tagsList = [];
            if ($activeNode) {
                $tagsList = \App\Models\BackendConfig::getSwaggerTags($activeNode);
            }
            if (empty($tagsList)) {
                $tagsList = ['Uploader', 'Downloader', 'Ai', 'Tool', 'Search', 'Stalk', 'Image', 'Weebs', 'Otakudesu', 'Komiku', 'Misc'];
            }
        @endphp

        @if (empty($tagsList))
            <p class="text-xs text-slate-400 italic">
                {{ __('No services are loaded yet. Please contact the administrator.') }}</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach ($tagsList as $tag)
                    @php
                        $hasAccess = true;
                        if ($user->role != 1) { // Admin has access to everything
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
                    <div
                        class="p-4 rounded-lg border flex items-center justify-between gap-3 {{ $hasAccess ? 'bg-emerald-500/5 border-emerald-500/20 text-emerald-600 dark:text-emerald-400' : 'bg-slate-500/5 border-slate-200 dark:border-border text-slate-400 dark:text-slate-600' }}">
                        <div class="flex items-center gap-2">
                            <i
                                class="{{ $hasAccess ? 'fas fa-circle-check text-base text-emerald-500' : 'fas fa-circle-xmark text-base text-slate-400 dark:text-slate-600' }}"></i>
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-200">{{ $tag }}</span>
                        </div>
                        <span
                            class="text-[9px] uppercase font-bold tracking-wider px-2 py-0.5 rounded-full {{ $hasAccess ? 'bg-emerald-100 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/30' : 'bg-slate-100 dark:bg-muted text-slate-400 dark:text-slate-500 border border-slate-200 dark:border-transparent' }}">
                            {{ $hasAccess ? __('Access') : __('Locked') }}
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>