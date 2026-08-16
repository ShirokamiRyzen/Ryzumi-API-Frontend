<?php

use Livewire\Component;
use App\Models\Statistic;
use App\Models\User;
use App\Models\Plan;
use App\Models\UserIp;
use App\Models\CategoryPlan;
use App\Models\BackendConfig;

new class extends Component
{
    public $total_requests;
    public $daily_requests;
    public $total_endpoints;
    public $total_users;
    public $cooldown = 0;

    // Admin Stats
    public $total_plans;
    public $total_ips;
    public $total_nodes;
    public $total_restrictions;

    // User Stats
    public $user_plan_name;
    public $user_ip_count;
    public $user_max_ips;
    public $user_req_min;
    public $user_req_day;
    public $user_expired_str;

    public function mount()
    {
        $stats = Statistic::firstOrCreate([], [
            'total_requests' => 125430,
            'daily_requests' => 1204,
            'total_endpoints' => 48,
        ]);

        $this->total_requests = $stats->total_requests;
        $this->daily_requests = $stats->daily_requests;
        $this->total_users = User::count();

        // Dynamically fetch endpoints count from the active node
        $node = BackendConfig::where('is_active', true)->first();
        $endpointsCount = $stats->total_endpoints;
        if ($node) {
            $swagger = BackendConfig::getSwaggerData($node);

            if (isset($swagger['paths'])) {
                $count = 0;
                foreach ($swagger['paths'] as $path => $methods) {
                    if (str_contains($path, 'api-route-list') || str_contains($path, 'stats')) {
                        continue;
                    }
                    $count += count($methods);
                }
                if ($count > 0 && $count != $stats->total_endpoints) {
                    $endpointsCount = $count;
                    $stats->update(['total_endpoints' => $endpointsCount]);
                }
            }
        }
        $this->total_endpoints = $endpointsCount;

        // Check if there is an active session cooldown
        $lastSent = session('last_verification_resend_at');
        if ($lastSent) {
            $diff = now()->diffInSeconds($lastSent);
            if ($diff < 60) {
                $this->cooldown = 60 - $diff;
            }
        }

        // Admin Stats
        $this->total_plans = Plan::count();
        $this->total_ips = UserIp::count();
        $this->total_nodes = BackendConfig::count();
        $this->total_restrictions = CategoryPlan::distinct('category')->count();

        // User Stats
        $user = auth()->user();
        if ($user) {
            $this->user_plan_name = $user->plan ? $user->plan->name : 'No Active Plan';
            $this->user_ip_count = $user->ips()->count();
            $this->user_max_ips = $user->getEffectiveMaxWhitelistIps();
            $this->user_req_min = $user->getEffectiveLimitPerMinute();
            $this->user_req_day = $user->getEffectiveLimitPerDay();
            
            if ($user->isPlanExpired()) {
                $this->user_expired_str = $user->plan_expired_at ? 'Expired on ' . $user->plan_expired_at->format('d M Y') : 'Expired';
            } elseif ($user->plan_expired_at) {
                $this->user_expired_str = now()->diffInDays($user->plan_expired_at) . ' Days Left';
            } else {
                $this->user_expired_str = 'Lifetime Access';
            }
        }
    }

    public function resendVerification()
    {
        if (auth()->user()->hasVerifiedEmail()) {
            return;
        }

        $lastSent = session('last_verification_resend_at');
        if ($lastSent && now()->diffInSeconds($lastSent) < 60) {
            $this->cooldown = 60 - now()->diffInSeconds($lastSent);
            return;
        }

        auth()->user()->sendEmailVerificationNotification();
        session(['last_verification_resend_at' => now()]);
        $this->cooldown = 60;

        session()->flash('verification-sent', true);
    }

    public function refreshStats()
    {
        $stats = Statistic::first();
        if ($stats) {
            $this->total_requests = $stats->total_requests;
            $this->daily_requests = $stats->daily_requests;
            $this->total_endpoints = $stats->total_endpoints;
        }
    }
};
?>

<div>
    @if (!auth()->user()->hasVerifiedEmail())
        <!-- Alert: Email Verification Required -->
        <div class="mb-8 glass-card-static p-6 md:p-8 rounded-[2.5rem] shadow-sm relative overflow-hidden flex flex-col md:flex-row items-center gap-6 border-rose-500/30 dark:border-rose-500/20 bg-rose-50/30 dark:bg-rose-950/5">
            <!-- Warning Icon -->
            <div class="w-12 h-12 rounded-2xl bg-rose-100 dark:bg-rose-500/10 flex-shrink-0 flex justify-center items-center text-rose-500 text-xl animate-pulse">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
            <div class="text-center md:text-left flex-1">
                <span class="text-[10px] font-bold bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 px-3 py-1 rounded-full uppercase tracking-wider">{{ __('Verification Required') }}</span>
                <h2 class="text-xl md:text-2xl font-extrabold text-rose-600 dark:text-rose-400 font-cute mt-2">{{ __('Email Activation Required!') }}</h2>
                <p class="text-xs md:text-sm text-slate-500 dark:text-slate-400 mt-1 leading-relaxed max-w-xl">
                    {{ __('Your email address') }} (<strong>{{ auth()->user()->email }}</strong>) {{ __('is not activated yet. Please check your inbox for the activation link. If you didn\'t receive it, click the button below to resend.') }}
                </p>
                <div class="mt-4" x-data="{ 
                    cooldown: @entangle('cooldown'),
                    timer: null,
                    startTimer() {
                        if (this.cooldown > 0) {
                            if (this.timer) clearInterval(this.timer);
                            this.timer = setInterval(() => {
                                this.cooldown--;
                                if (this.cooldown <= 0) {
                                    clearInterval(this.timer);
                                }
                            }, 1000);
                        }
                    }
                }" x-init="startTimer(); $watch('cooldown', value => { if (value > 0) startTimer(); })">
                    <button wire:click="resendVerification" wire:loading.attr="disabled" wire:target="resendVerification" :disabled="cooldown > 0"
                        :class="cooldown > 0 ? 'bg-slate-300 dark:bg-slate-700 text-slate-500 dark:text-slate-400 cursor-not-allowed' : 'bg-pink-500 hover:bg-pink-600 text-white cursor-pointer'"
                        class="px-5 py-2.5 rounded-xl font-bold text-xs shadow-md shadow-pink-500/10 transition-all select-none disabled:opacity-75 disabled:cursor-not-allowed">
                        <span wire:loading wire:target="resendVerification" class="flex items-center gap-1.5 justify-center">
                            <i class="fas fa-circle-notch fa-spin"></i> {{ __('Sending...') }}
                        </span>
                        <span wire:loading.remove wire:target="resendVerification">
                            <span x-show="cooldown <= 0">{{ __('Resend Activation Link') }}</span>
                            <span x-show="cooldown > 0">Wait <span x-text="cooldown"></span>s...</span>
                        </span>
                    </button>
                </div>
                
                @if (session('verification-sent'))
                    <p class="text-emerald-500 dark:text-emerald-400 font-semibold text-xs mt-2">
                        <i class="fas fa-check-circle mr-1"></i> {{ __('A new activation link has been sent to your email address!') }}
                    </p>
                @endif
            </div>
        </div>
    @endif

    @php
        $role = auth()->user()->role;
    @endphp

    <!-- Promotional Banner for ai.ryzumi.net -->
    <div class="mb-8 p-6 md:p-7 rounded-[2rem] glass-card-static relative overflow-hidden border border-pink-500/30 dark:border-pink-500/20 bg-gradient-to-r from-pink-500/10 via-purple-500/10 to-rose-500/10 dark:from-pink-950/20 dark:via-purple-950/20 dark:to-rose-950/20 shadow-sm">
        <!-- Background decorative icon -->
        <div class="absolute -right-6 -bottom-6 w-40 h-40 text-pink-500/10 dark:text-pink-400/10 transform rotate-12 pointer-events-none">
            <i class="fas fa-sparkles text-9xl"></i>
        </div>

        <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div class="flex items-start gap-4 flex-1">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-pink-500 to-rose-500 text-white flex items-center justify-center text-xl shrink-0 shadow-lg shadow-pink-500/30">
                    <i class="fas fa-robot"></i>
                </div>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[9px] font-bold bg-pink-500 text-white uppercase tracking-wider shadow-sm">
                            {{ __('Special Platform') }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[9px] font-bold bg-violet-100 dark:bg-violet-900/40 text-violet-600 dark:text-violet-300 border border-violet-200 dark:border-violet-700/50">
                            {{ __('Starts from 6k IDR / 28 Days • 5M Tokens') }}
                        </span>
                    </div>
                    <h3 class="text-base md:text-lg font-extrabold text-slate-800 dark:text-white font-cute">
                        {{ __('Need AI for Heavy Workloads & High Traffic?') }}
                    </h3>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed max-w-2xl">
                        {{ __('Get flexible generative AI access with higher rate limits, unrestricted usage, and dedicated token allocations on our specialized platform.') }}
                    </p>
                </div>
            </div>

            <div class="shrink-0 w-full md:w-auto">
                <a href="https://ai.ryzumi.net" target="_blank" rel="noopener noreferrer"
                    class="w-full md:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl btn-skeuo-primary text-white text-xs font-extrabold uppercase tracking-wider shadow-md hover:shadow-lg transition-all">
                    <span>{{ __('Try ai.ryzumi.net') }}</span>
                    <i class="fas fa-arrow-up-right-from-square text-xs"></i>
                </a>
            </div>
        </div>
    </div>

    @if ($role == 1)
        <!-- ================= ADMIN DASHBOARD ================= -->
        <div class="space-y-8">
            <!-- Project Overview Header -->
            <div class="space-y-6">
                <div class="mb-4">
                    <h2 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider font-sans">{{ __('Project Overview') }}</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Client Time Card -->
                    <div class="bg-gradient-to-br from-[#ff758c] to-[#ff7eb3] rounded-2xl p-6 shadow-lg shadow-pink-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform rotate-6">
                            <i class="fas fa-clock text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">{{ __('Client Time') }}</span>
                        <h3 class="text-3xl font-bold" id="client-time">--:--:--</h3>
                    </div>

                    <!-- Daily Requests Card -->
                    <div class="bg-gradient-to-br from-[#11998e] to-[#38ef7d] rounded-2xl p-6 shadow-lg shadow-emerald-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform rotate-6">
                            <i class="fas fa-chart-line text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">{{ __('Daily Requests') }}</span>
                        <h3 class="text-3xl font-bold stats-daily-val" id="stats-daily">{{ number_format($daily_requests) }}</h3>
                    </div>

                    <!-- Total Requests Card -->
                    <div class="bg-gradient-to-br from-[#fc4a1a] to-[#f7b733] rounded-2xl p-6 shadow-lg shadow-orange-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform -rotate-12">
                            <i class="fas fa-server text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">{{ __('Total Requests') }}</span>
                        <h3 class="text-3xl font-bold stats-total-val" id="stats-total">{{ number_format($total_requests) }}</h3>
                    </div>

                    <!-- Total Users Card (Admin version: Replaces User IP) -->
                    <div class="bg-gradient-to-br from-[#a18cd1] to-[#fbc2eb] rounded-2xl p-6 shadow-lg shadow-indigo-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform rotate-6">
                            <i class="fas fa-users text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">{{ __('Total Users') }}</span>
                        <h3 class="text-3xl font-bold" id="stats-users">{{ number_format($total_users) }}</h3>
                    </div>
                </div>

                <!-- API Infrastructure Stats Header -->
                <div class="mb-4 pt-4">
                    <h2 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider font-sans">{{ __('API Infrastructure Overview') }}</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6">
                    <!-- Connected Nodes Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-pink-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-server text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-lg font-bold text-slate-800 dark:text-white leading-tight font-cute">{{ $total_nodes }}</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">{{ __('Active API Nodes') }}</span>
                        </div>
                    </div>

                    <!-- Plan Templates Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-blue-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-gem text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-lg font-bold text-slate-800 dark:text-white leading-tight font-cute">{{ $total_plans }}</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">{{ __('Plan Templates') }}</span>
                        </div>
                    </div>

                    <!-- Whitelisted IPs Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-emerald-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-network-wired text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-lg font-bold text-slate-800 dark:text-white leading-tight font-cute">{{ $total_ips }}</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">{{ __('Whitelisted IPs') }}</span>
                        </div>
                    </div>

                    <!-- Restricted Categories Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-orange-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-shield-halved text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-lg font-bold text-slate-800 dark:text-white leading-tight font-cute">{{ $total_restrictions }}</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">{{ __('Restricted Tags') }}</span>
                        </div>
                    </div>

                    <!-- Total Endpoints Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-violet-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-code-branch text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-lg font-bold text-slate-800 dark:text-white leading-tight font-cute stats-endpoints-val">{{ $total_endpoints }}</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">{{ __('Total Endpoints') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Admin Quick Actions & Recent Users -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                    <!-- Left: Recent Users (2 cols) -->
                    <div class="lg:col-span-2 glass-card-static p-6 md:p-8 rounded-[2rem] shadow-sm">
                        <div class="flex items-center justify-between mb-5">
                            <h3 class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest">{{ __('Recent Users') }}</h3>
                            <a href="/dashboard/users" wire:navigate class="text-[10px] font-bold text-pink-500 hover:underline uppercase tracking-wider">{{ __('View All') }} <i class="fas fa-arrow-right ml-0.5"></i></a>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-100 dark:border-[#202230] text-slate-400 text-[9px] font-bold uppercase tracking-widest">
                                        <th class="py-3 px-3">{{ __('User') }}</th>
                                        <th class="py-3 px-3">{{ __('Email') }}</th>
                                        <th class="py-3 px-3">{{ __('Plan') }}</th>
                                        <th class="py-3 px-3">{{ __('Joined') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-[#202230] text-xs">
                                    @foreach (User::with('plan')->latest()->take(5)->get() as $recentUser)
                                        @php /** @var User $recentUser */ @endphp
                                        <tr wire:key="recent-user-row-{{ $recentUser->id }}" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition-colors">
                                            <td class="py-3 px-3 font-bold text-slate-700 dark:text-slate-200 flex items-center gap-2">
                                                <div x-data="{ imageFailed: false }" class="relative w-7 h-7 shrink-0">
                                                    <img x-show="!imageFailed" src="{{ $recentUser->getAvatarUrl() }}" alt="{{ $recentUser->username }}" class="w-7 h-7 rounded-lg object-cover border border-slate-200 dark:border-slate-800" x-init="if ($el.complete && $el.naturalWidth === 0) imageFailed = true" x-on:error="imageFailed = true">
                                                    <div x-show="imageFailed" class="w-7 h-7 rounded-lg bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400 flex items-center justify-center text-[10px] font-bold font-cute" style="display: none;">
                                                        {{ strtoupper(substr($recentUser->username, 0, 2)) }}
                                                    </div>
                                                </div>
                                                <span>{{ $recentUser->username }}</span>
                                            </td>
                                            <td class="py-3 px-3 text-slate-500 dark:text-slate-400">
                                                <span class="inline-flex items-center gap-1">
                                                    {{ $recentUser->email }}
                                                    @if ($recentUser->email_verified_at)
                                                        <i class="fas fa-check-circle text-emerald-500 text-[9px]"></i>
                                                    @endif
                                                </span>
                                            </td>
                                            <td class="py-3 px-3">
                                                <span class="px-2 py-0.5 rounded-md text-[8px] font-bold {{ $recentUser->plan && !$recentUser->plan->is_default ? 'bg-pink-100 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 border border-pink-200 dark:border-pink-500/30' : 'bg-slate-100 dark:bg-slate-700/50 text-slate-500 dark:text-slate-400' }}">
                                                    {{ $recentUser->plan ? $recentUser->plan->name : __('None') }}
                                                </span>
                                            </td>
                                            <td class="py-3 px-3 text-slate-400 text-[11px]">{{ $recentUser->created_at->diffForHumans() }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Right: Quick Admin Actions + Active Node -->
                    <div class="space-y-6">
                        <!-- Quick Actions -->
                        <div class="glass-card-static p-6 rounded-[2rem] shadow-sm">
                            <h3 class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-4">{{ __('Quick Actions') }}</h3>
                            <div class="space-y-2">
                                <a href="/dashboard/users" wire:navigate class="flex items-center gap-3 p-3 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-100 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all cursor-pointer group">
                                    <div class="w-8 h-8 rounded-lg bg-pink-100 dark:bg-pink-500/10 text-pink-500 flex items-center justify-center shrink-0"><i class="fas fa-users text-xs"></i></div>
                                    <div>
                                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200 block">{{ __('User Management') }}</span>
                                        <span class="text-[10px] text-slate-400">{{ __('Add, edit, or remove users') }}</span>
                                    </div>
                                </a>
                                <a href="/dashboard/plans" wire:navigate class="flex items-center gap-3 p-3 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-100 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all cursor-pointer group">
                                    <div class="w-8 h-8 rounded-lg bg-violet-100 dark:bg-violet-500/10 text-violet-500 flex items-center justify-center shrink-0"><i class="fas fa-gem text-xs"></i></div>
                                    <div>
                                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200 block">{{ __('Plan Templates') }}</span>
                                        <span class="text-[10px] text-slate-400">{{ __('Manage subscription plans') }}</span>
                                    </div>
                                </a>
                                <a href="/dashboard/configs" wire:navigate class="flex items-center gap-3 p-3 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-100 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all cursor-pointer group">
                                    <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-500/10 text-emerald-500 flex items-center justify-center shrink-0"><i class="fas fa-server text-xs"></i></div>
                                    <div>
                                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200 block">{{ __('Backend Nodes') }}</span>
                                        <span class="text-[10px] text-slate-400">{{ __('Configure API backend nodes') }}</span>
                                    </div>
                                </a>
                                <a href="/dashboard/ip-users" wire:navigate class="flex items-center gap-3 p-3 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-100 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all cursor-pointer group">
                                    <div class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-500/10 text-amber-500 flex items-center justify-center shrink-0"><i class="fas fa-network-wired text-xs"></i></div>
                                    <div>
                                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200 block">{{ __('IP User Manager') }}</span>
                                        <span class="text-[10px] text-slate-400">{{ __('Assign IP whitelist to users') }}</span>
                                    </div>
                                </a>
                            </div>
                        </div>

                        <!-- Active Node Status -->
                        @php
                            $activeNode = BackendConfig::where('is_active', true)->first();
                        @endphp
                        <div class="glass-card-static p-6 rounded-[2rem] shadow-sm">
                            <h3 class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-4">{{ __('Active Backend Node') }}</h3>
                            @if ($activeNode)
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="w-3 h-3 rounded-full bg-emerald-500 animate-pulse shadow-md shadow-emerald-500/30"></div>
                                    <span class="text-xs font-extrabold text-slate-700 dark:text-slate-200">{{ $activeNode->name }}</span>
                                </div>
                                <div class="space-y-2 text-[11px] text-slate-500 dark:text-slate-400 font-semibold">
                                    <div class="flex justify-between">
                                        <span>URL:</span>
                                        <span class="text-slate-700 dark:text-slate-300 truncate max-w-[150px]" title="{{ $activeNode->api_url }}">{{ $activeNode->api_url }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>{{ __('Endpoints:') }}</span>
                                        <span class="text-slate-700 dark:text-slate-300 stats-endpoints-val">{{ $total_endpoints }}</span>
                                    </div>
                                </div>
                            @else
                                <div class="flex items-center gap-3">
                                    <div class="w-3 h-3 rounded-full bg-red-500 animate-pulse shadow-md shadow-red-500/30"></div>
                                    <span class="text-xs font-bold text-red-500">{{ __('No active node configured') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- ================= USER DASHBOARD ================= -->
        <div class="space-y-8">


            <!-- Project Overview Header -->
            <div class="space-y-6">
                <div class="mb-4">
                    <h2 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider font-sans">{{ __('Project Overview') }}</h2>
                </div>

                <!-- Stats & Clock Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Local Clock -->
                    <div class="bg-gradient-to-br from-[#ff758c] to-[#ff7eb3] rounded-2xl p-6 shadow-lg shadow-pink-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform rotate-6">
                            <i class="fas fa-clock text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">{{ __('Client Time') }}</span>
                        <h3 class="text-3xl font-bold" id="client-time">--:--:--</h3>
                    </div>

                    <!-- Daily Requests -->
                    <div class="bg-gradient-to-br from-[#11998e] to-[#38ef7d] rounded-2xl p-6 shadow-lg shadow-emerald-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform rotate-6">
                            <i class="fas fa-chart-line text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">{{ __('Daily Requests') }}</span>
                        <h3 class="text-3xl font-bold stats-daily-val" id="stats-daily">{{ number_format($daily_requests) }}</h3>
                    </div>

                    <!-- Total Requests -->
                    <div class="bg-gradient-to-br from-[#fc4a1a] to-[#f7b733] rounded-2xl p-6 shadow-lg shadow-orange-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform -rotate-12">
                            <i class="fas fa-server text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">{{ __('Total Requests') }}</span>
                        <h3 class="text-3xl font-bold stats-total-val" id="stats-total">{{ number_format($total_requests) }}</h3>
                    </div>

                    <!-- User IP (User version: Replaces Endpoints) -->
                    <div class="bg-gradient-to-br from-[#a18cd1] to-[#fbc2eb] rounded-2xl p-6 shadow-lg shadow-indigo-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform rotate-6">
                            <i class="fas fa-wifi text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">User IP</span>
                        <h3 class="text-3xl font-bold" id="user-ip">Loading...</h3>
                    </div>
                </div>
            </div>

            <!-- Account & Subscription Panel -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
                <!-- Left: Account Profile -->
                <div class="lg:col-span-2 glass-card-static p-6 md:p-8 rounded-[2rem] shadow-sm flex flex-col justify-between h-full">
                    <div>
                        <h3 class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-6">{{ __('Account Profile') }}</h3>

                        <div class="flex items-center gap-5 mb-6">
                            <div x-data="{ imageFailed: false }" class="relative w-14 h-14 shrink-0">
                                                                <img x-show="!imageFailed" src="{{ auth()->user()->getAvatarUrl() }}" alt="{{ auth()->user()->username }}" class="w-14 h-14 rounded-2xl object-cover shadow-lg shadow-pink-500/10 border border-pink-500/25" x-init="if ($el.complete && $el.naturalWidth === 0) imageFailed = true" x-on:error="imageFailed = true">
                                                                <div x-show="imageFailed" class="w-14 h-14 rounded-2xl bg-gradient-to-br from-pink-500 to-rose-500 text-white flex items-center justify-center text-xl font-bold font-cute shadow-lg shadow-pink-500/20" style="display: none;">
                                                                    {{ strtoupper(substr(auth()->user()->username, 0, 2)) }}
                                                                </div>
                                                            </div>
                            <div>
                                <h4 class="text-base font-extrabold text-slate-800 dark:text-white font-cute">{{ auth()->user()->username }}</h4>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ auth()->user()->email }}</span>
                                    @if (auth()->user()->hasVerifiedEmail())
                                        <i class="fas fa-check-circle text-emerald-500 text-[10px]" title="Email Verified"></i>
                                    @else
                                        <i class="fas fa-times-circle text-slate-300 dark:text-slate-600 text-[10px]" title="Not Verified"></i>
                                    @endif
                                </div>
                                @if (auth()->user()->phone)
                                    <span class="text-[11px] text-slate-400 dark:text-slate-500 flex items-center gap-1 mt-0.5">
                                        <i class="fab fa-whatsapp text-emerald-500 text-[10px]"></i> {{ auth()->user()->phone }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-100 dark:border-slate-800 rounded-xl p-3 text-center">
                                <span class="text-lg font-extrabold text-pink-500 font-cute block">{{ __($user_plan_name) }}</span>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">{{ __('Active Plan') }}</span>
                            </div>
                            <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-100 dark:border-slate-800 rounded-xl p-3 text-center">
                                <span class="text-lg font-extrabold text-violet-500 font-cute block">{{ $user_ip_count }}/{{ $user_max_ips }}</span>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">IP Slots</span>
                            </div>
                            <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-100 dark:border-slate-800 rounded-xl p-3 text-center">
                                <span class="text-lg font-extrabold text-emerald-500 font-cute block">{{ number_format($user_req_min) }}</span>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">Reqs / Min</span>
                            </div>
                            <div class="bg-white/60 dark:bg-slate-900/40 border border-slate-100 dark:border-slate-800 rounded-xl p-3 text-center">
                                <span class="text-lg font-extrabold text-amber-500 font-cute block">{{ number_format($user_req_day) }}</span>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">Reqs / Day</span>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="mt-6 pt-5 border-t border-slate-100 dark:border-slate-800">
                        <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-3">{{ __('Quick Actions') }}</span>
                        <div class="flex flex-wrap gap-2">
                            <a href="/dashboard/ips" wire:navigate class="px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-[#11131e] border border-slate-200 dark:border-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all cursor-pointer">
                                <i class="fas fa-network-wired mr-1.5 text-emerald-500"></i> {{ __('Manage IPs') }}
                            </a>
                            <a href="/dashboard/my-plan" wire:navigate class="px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-[#11131e] border border-slate-200 dark:border-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all cursor-pointer">
                                <i class="fas fa-gem mr-1.5 text-pink-500"></i> {{ __('My Plan') }}
                            </a>
                            <a href="/pricing" wire:navigate class="px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-[#11131e] border border-slate-200 dark:border-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all cursor-pointer">
                                <i class="fas fa-arrow-up-right-from-square mr-1.5 text-violet-500"></i> {{ __('Upgrade Plan') }}
                            </a>
                            <a href="/docs" wire:navigate class="px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-[#11131e] border border-slate-200 dark:border-slate-800 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-all cursor-pointer">
                                <i class="fas fa-book mr-1.5 text-blue-500"></i> {{ __('API Docs') }}
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Right: Subscription & Quotas -->
                <div class="glass-card-static p-6 md:p-8 rounded-[2rem] shadow-sm flex flex-col justify-between h-full">
                    <div>
                        <h3 class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-6">{{ __('Subscription & Quotas') }}</h3>
                        
                        <div class="space-y-4">
                            <div class="flex justify-between items-center text-xs pb-3 border-b border-slate-100 dark:border-[#202230]">
                                <span class="text-slate-500 dark:text-slate-400 flex items-center font-semibold">
                                    <i class="fas fa-gem mr-2 text-pink-500 text-xs"></i> {{ __('Active Plan') }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-lg text-[9px] font-bold bg-pink-100 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 border border-pink-200 dark:border-pink-500/30 uppercase tracking-wider">{{ __($user_plan_name) }}</span>
                            </div>
                            <div class="flex justify-between items-center text-xs pb-3 border-b border-slate-100 dark:border-[#202230]">
                                <span class="text-slate-500 dark:text-slate-400 flex items-center font-semibold">
                                    <i class="far fa-clock mr-2 text-violet-500 text-xs"></i> Status / {{ __('Duration') }}
                                </span>
                                <span class="font-bold text-slate-700 dark:text-slate-200">{{ __($user_expired_str) }}</span>
                            </div>
                            <div class="flex justify-between items-center text-xs pb-3 border-b border-slate-100 dark:border-[#202230]">
                                <span class="text-slate-500 dark:text-slate-400 flex items-center font-semibold">
                                    <i class="fas fa-network-wired mr-2 text-emerald-500 text-xs"></i> {{ __('IP Whitelist Usage') }}
                                </span>
                                <span class="font-bold text-slate-700 dark:text-slate-200">{{ $user_ip_count }} / {{ $user_max_ips }} IP(s)</span>
                            </div>
                            <div class="flex justify-between items-center text-xs pb-3 border-b border-slate-100 dark:border-[#202230]">
                                <span class="text-slate-500 dark:text-slate-400 flex items-center font-semibold">
                                    <i class="fas fa-bolt mr-2 text-amber-500 text-xs"></i> {{ __('Rate Limit') }}
                                </span>
                                <span class="font-bold text-slate-700 dark:text-slate-200">{{ number_format($user_req_min) }} reqs/m</span>
                            </div>
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-slate-500 dark:text-slate-400 flex items-center font-semibold">
                                    <i class="fas fa-chart-bar mr-2 text-blue-500 text-xs"></i> {{ __('Daily Request Quota') }}
                                </span>
                                <span class="font-bold text-slate-700 dark:text-slate-200">{{ number_format($user_req_day) }} reqs/d</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    @endif

    <!-- Dynamic JavaScript scripts that run inside Livewire -->
    <script data-navigate-once>

        document.addEventListener('livewire:navigated', () => {
            // 1. Cleanup old intervals
            if (window.dashIntervals) {
                window.dashIntervals.forEach(clearInterval);
            }
            window.dashIntervals = [];

            // 2. Initialize dynamic local clock
            const timeEl = document.getElementById('client-time');
            if (timeEl) {
                const updateTime = () => {
                    const now = new Date();
                    timeEl.innerText = now.toLocaleTimeString('en-GB');
                };
                updateTime();
                const clockInterval = setInterval(updateTime, 1000);
                window.dashIntervals.push(clockInterval);
            }

            // 3. Fetch User IP
            const userIpEl = document.getElementById('user-ip');
            if (userIpEl) {
                fetch('https://api.ipify.org?format=json')
                    .then(res => res.json())
                    .then(data => {
                        userIpEl.innerText = data.ip;
                    })
                    .catch(() => {
                        userIpEl.innerText = '192.135.210.29';
                    });
            }
        });
    </script>
</div>
