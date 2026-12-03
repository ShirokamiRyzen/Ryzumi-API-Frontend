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

<div class="space-y-6">
    @if (session()->has('success'))
        <div class="hidden" wire:key="flash-home-success-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Success!')), @js(session('success')), 'success')"></div>
    @endif
    @if (session()->has('error'))
        <div class="hidden" wire:key="flash-home-error-{{ \Illuminate\Support\Str::uuid() }}" x-data x-init="window.showToast(@js(__('Error!')), @js(session('error')), 'error')"></div>
    @endif

    @if (!auth()->user()->hasVerifiedEmail())
        <!-- Alert: Email Verification Required -->
        <div class="rounded-lg border border-destructive/40 bg-destructive/5 p-5 flex flex-col md:flex-row items-start md:items-center gap-4">
            <div class="w-10 h-10 rounded-md bg-destructive/10 text-destructive flex items-center justify-center shrink-0">
                <i class="fas fa-triangle-exclamation text-sm"></i>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 mb-1">
                    <h2 class="text-sm font-semibold text-destructive">{{ __('Email Activation Required!') }}</h2>
                    <span class="px-2 py-0.5 text-[11px] font-medium rounded-md border border-destructive/30 bg-destructive/10 text-destructive">{{ __('Verification Required') }}</span>
                </div>
                <p class="text-xs text-muted-foreground leading-relaxed max-w-2xl">
                    {{ __('Your email address') }} (<strong class="text-foreground">{{ auth()->user()->email }}</strong>) {{ __('is not activated yet. Please check your inbox for the activation link. If you didn\'t receive it, click the button below to resend.') }}
                </p>
                @if (session('verification-sent'))
                    <p class="text-emerald-600 dark:text-emerald-400 font-medium text-xs mt-2">
                        <i class="fas fa-check-circle mr-1"></i> {{ __('A new activation link has been sent to your email address!') }}
                    </p>
                @endif
            </div>
            <div class="shrink-0" x-data="{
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
                    class="h-9 px-4 rounded-md bg-primary text-primary-foreground hover:opacity-90 font-medium text-xs transition-opacity cursor-pointer disabled:opacity-50 inline-flex items-center gap-1.5">
                    <span wire:loading wire:target="resendVerification" class="inline-flex items-center gap-1.5">
                        <i class="fas fa-circle-notch fa-spin"></i> {{ __('Sending...') }}
                    </span>
                    <span wire:loading.remove wire:target="resendVerification">
                        <span x-show="cooldown <= 0">{{ __('Resend Activation Link') }}</span>
                        <span x-show="cooldown > 0">Wait <span x-text="cooldown"></span>s...</span>
                    </span>
                </button>
            </div>
        </div>
    @endif

    @php
        $role = auth()->user()->role;
    @endphp

    <!-- Platform Callout Banner for ai.ryzumi.net -->
    <div class="rounded-lg border border-border bg-card p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="flex items-start gap-3.5 flex-1 min-w-0">
            <div class="w-10 h-10 rounded-md border border-border bg-muted text-foreground flex items-center justify-center shrink-0">
                <i class="fas fa-robot text-sm"></i>
            </div>
            <div class="space-y-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-primary text-primary-foreground">
                        {{ __('Special Platform') }}
                    </span>
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium border border-border bg-muted text-muted-foreground">
                        {{ __('Starts from 4k IDR / 28 Days • 5M Tokens') }}
                    </span>
                </div>
                <h3 class="text-sm font-semibold text-foreground">
                    {{ __('Need AI for Heavy Workloads & High Traffic?') }}
                </h3>
                <p class="text-xs text-muted-foreground leading-relaxed max-w-2xl">
                    {{ __('Get flexible generative AI access with higher rate limits, unrestricted usage, and dedicated token allocations on our specialized platform.') }}
                </p>
            </div>
        </div>

        <div class="shrink-0 w-full md:w-auto">
            <a href="https://ai.ryzumi.net" target="_blank" rel="noopener noreferrer"
                class="w-full md:w-auto h-9 px-4 rounded-md bg-primary text-primary-foreground hover:opacity-90 text-xs font-medium inline-flex items-center justify-center gap-2 transition-opacity">
                <span>{{ __('Try ai.ryzumi.net') }}</span>
                <i class="fas fa-arrow-up-right-from-square text-[10px]"></i>
            </a>
        </div>
    </div>

    @if ($role == 1)
        <!-- ================= ADMIN DASHBOARD ================= -->
        <div class="space-y-6">
            <div>
                <h2 class="text-sm font-medium text-muted-foreground mb-3">{{ __('Project Overview') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Client Time -->
                    <div class="relative overflow-hidden rounded-lg bg-gradient-to-br from-rose-600 to-rose-700 p-5 text-white shadow-xs">
                        <div class="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10"></div>
                        <div class="pointer-events-none absolute -right-2 -bottom-8 h-28 w-28 rounded-full border border-white/15"></div>
                        <div class="pointer-events-none absolute right-10 bottom-3 h-10 w-10 rounded-full bg-white/10"></div>
                        <div class="relative z-10 space-y-2">
                            <div class="flex items-center justify-between text-white/80">
                                <span class="text-xs font-medium">{{ __('Client Time') }}</span>
                                <i class="fas fa-clock text-xs"></i>
                            </div>
                            <p class="text-2xl font-semibold tracking-tight font-mono tabular-nums" id="client-time">--:--:--</p>
                        </div>
                    </div>

                    <!-- Daily Requests -->
                    <div class="relative overflow-hidden rounded-lg bg-gradient-to-br from-emerald-600 to-teal-700 p-5 text-white shadow-xs">
                        <div class="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10"></div>
                        <div class="pointer-events-none absolute -right-2 -bottom-8 h-28 w-28 rounded-full border border-white/15"></div>
                        <div class="pointer-events-none absolute right-10 bottom-3 h-10 w-10 rounded-full bg-white/10"></div>
                        <div class="relative z-10 space-y-2">
                            <div class="flex items-center justify-between text-white/80">
                                <span class="text-xs font-medium">{{ __('Daily Requests') }}</span>
                                <i class="fas fa-chart-line text-xs"></i>
                            </div>
                            <p class="text-2xl font-semibold tracking-tight font-mono tabular-nums stats-daily-val" id="stats-daily">{{ number_format($daily_requests) }}</p>
                        </div>
                    </div>

                    <!-- Total Requests -->
                    <div class="relative overflow-hidden rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 p-5 text-white shadow-xs">
                        <div class="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10"></div>
                        <div class="pointer-events-none absolute -right-2 -bottom-8 h-28 w-28 rounded-full border border-white/15"></div>
                        <div class="pointer-events-none absolute right-10 bottom-3 h-10 w-10 rounded-full bg-white/10"></div>
                        <div class="relative z-10 space-y-2">
                            <div class="flex items-center justify-between text-white/80">
                                <span class="text-xs font-medium">{{ __('Total Requests') }}</span>
                                <i class="fas fa-server text-xs"></i>
                            </div>
                            <p class="text-2xl font-semibold tracking-tight font-mono tabular-nums stats-total-val" id="stats-total">{{ number_format($total_requests) }}</p>
                        </div>
                    </div>

                    <!-- Total Users -->
                    <div class="relative overflow-hidden rounded-lg bg-gradient-to-br from-violet-600 to-indigo-700 p-5 text-white shadow-xs">
                        <div class="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10"></div>
                        <div class="pointer-events-none absolute -right-2 -bottom-8 h-28 w-28 rounded-full border border-white/15"></div>
                        <div class="pointer-events-none absolute right-10 bottom-3 h-10 w-10 rounded-full bg-white/10"></div>
                        <div class="relative z-10 space-y-2">
                            <div class="flex items-center justify-between text-white/80">
                                <span class="text-xs font-medium">{{ __('Total Users') }}</span>
                                <i class="fas fa-users text-xs"></i>
                            </div>
                            <p class="text-2xl font-semibold tracking-tight font-mono tabular-nums" id="stats-users">{{ number_format($total_users) }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- API Infrastructure Overview -->
            <div>
                <h2 class="text-sm font-medium text-muted-foreground mb-3">{{ __('API Infrastructure Overview') }}</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                    <div class="rounded-lg border border-border bg-card p-4 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-md border border-border bg-muted/60 text-foreground flex items-center justify-center shrink-0">
                            <i class="fas fa-server text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-lg font-semibold font-mono tabular-nums text-foreground leading-none">{{ $total_nodes }}</p>
                            <p class="text-xs text-muted-foreground truncate mt-1">{{ __('Active API Nodes') }}</p>
                        </div>
                    </div>

                    <div class="rounded-lg border border-border bg-card p-4 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-md border border-border bg-muted/60 text-foreground flex items-center justify-center shrink-0">
                            <i class="fas fa-gem text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-lg font-semibold font-mono tabular-nums text-foreground leading-none">{{ $total_plans }}</p>
                            <p class="text-xs text-muted-foreground truncate mt-1">{{ __('Plan Templates') }}</p>
                        </div>
                    </div>

                    <div class="rounded-lg border border-border bg-card p-4 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-md border border-border bg-muted/60 text-foreground flex items-center justify-center shrink-0">
                            <i class="fas fa-network-wired text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-lg font-semibold font-mono tabular-nums text-foreground leading-none">{{ $total_ips }}</p>
                            <p class="text-xs text-muted-foreground truncate mt-1">{{ __('Whitelisted IPs') }}</p>
                        </div>
                    </div>

                    <div class="rounded-lg border border-border bg-card p-4 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-md border border-border bg-muted/60 text-foreground flex items-center justify-center shrink-0">
                            <i class="fas fa-shield-halved text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-lg font-semibold font-mono tabular-nums text-foreground leading-none">{{ $total_restrictions }}</p>
                            <p class="text-xs text-muted-foreground truncate mt-1">{{ __('Restricted Tags') }}</p>
                        </div>
                    </div>

                    <div class="rounded-lg border border-border bg-card p-4 flex items-center gap-3 col-span-2 sm:col-span-1">
                        <div class="w-9 h-9 rounded-md border border-border bg-muted/60 text-foreground flex items-center justify-center shrink-0">
                            <i class="fas fa-code-branch text-xs"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-lg font-semibold font-mono tabular-nums text-foreground leading-none stats-endpoints-val">{{ $total_endpoints }}</p>
                            <p class="text-xs text-muted-foreground truncate mt-1">{{ __('Total Endpoints') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Admin Quick Actions & Recent Users -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                <!-- Left: Recent Users (2 cols) -->
                <div class="lg:col-span-2 rounded-lg border border-border bg-card overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-border">
                        <h3 class="text-sm font-semibold text-foreground">{{ __('Recent Users') }}</h3>
                        <a href="/dashboard/users" wire:navigate class="text-xs font-medium text-muted-foreground hover:text-foreground inline-flex items-center gap-1 transition-colors">
                            <span>{{ __('View All') }}</span>
                            <i class="fas fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-border bg-muted/40 text-muted-foreground text-xs font-medium">
                                    <th>{{ __('User') }}</th>
                                    <th>{{ __('Email') }}</th>
                                    <th>{{ __('Plan') }}</th>
                                    <th>{{ __('Joined') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border text-sm">
                                @foreach (User::with('plan')->latest()->take(5)->get() as $recentUser)
                                    @php /** @var User $recentUser */ @endphp
                                    <tr wire:key="recent-user-row-{{ $recentUser->id }}" class="hover:bg-muted/40 transition-colors">
                                        <td class="font-medium text-foreground">
                                            <div class="flex items-center gap-2.5">
                                                <div x-data="{ imageFailed: false }" class="relative w-7 h-7 shrink-0">
                                                    <img x-show="!imageFailed" src="{{ $recentUser->getAvatarUrl() }}" alt="{{ $recentUser->username }}"
                                                        class="w-7 h-7 rounded-md object-cover border border-border"
                                                        x-init="if ($el.complete && $el.naturalWidth === 0) imageFailed = true"
                                                        x-on:error="imageFailed = true">
                                                    <div x-show="imageFailed"
                                                        class="w-7 h-7 rounded-md bg-muted border border-border text-foreground flex items-center justify-center text-[11px] font-medium"
                                                        style="display: none;">
                                                        {{ strtoupper(substr($recentUser->username, 0, 2)) }}
                                                    </div>
                                                </div>
                                                <span class="truncate">{{ $recentUser->username }}</span>
                                            </div>
                                        </td>
                                        <td class="text-muted-foreground text-xs">
                                            <span class="inline-flex items-center gap-1.5">
                                                <span>{{ $recentUser->email }}</span>
                                                @if ($recentUser->email_verified_at)
                                                    <i class="fas fa-check-circle text-emerald-500 text-[10px]"></i>
                                                @endif
                                            </span>
                                        </td>
                                        <td>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium border {{ $recentUser->plan && !$recentUser->plan->is_default ? 'border-foreground/20 bg-primary text-primary-foreground' : 'border-border bg-muted text-muted-foreground' }}">
                                                {{ $recentUser->plan ? $recentUser->plan->name : __('None') }}
                                            </span>
                                        </td>
                                        <td class="text-muted-foreground text-xs">{{ $recentUser->created_at->diffForHumans() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Right: Quick Admin Actions + Active Node -->
                <div class="space-y-4">
                    <!-- Quick Actions -->
                    <div class="rounded-lg border border-border bg-card p-5">
                        <h3 class="text-sm font-semibold text-foreground mb-3">{{ __('Quick Actions') }}</h3>
                        <div class="space-y-1.5">
                            <a href="/dashboard/users" wire:navigate class="flex items-center gap-3 p-2.5 rounded-md border border-transparent hover:border-border hover:bg-accent/60 transition-colors">
                                <div class="w-8 h-8 rounded-md border border-border bg-muted/60 text-foreground flex items-center justify-center shrink-0">
                                    <i class="fas fa-users text-xs"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-medium text-foreground">{{ __('User Management') }}</p>
                                    <p class="text-[11px] text-muted-foreground truncate">{{ __('Add, edit, or remove users') }}</p>
                                </div>
                            </a>
                            <a href="/dashboard/plans" wire:navigate class="flex items-center gap-3 p-2.5 rounded-md border border-transparent hover:border-border hover:bg-accent/60 transition-colors">
                                <div class="w-8 h-8 rounded-md border border-border bg-muted/60 text-foreground flex items-center justify-center shrink-0">
                                    <i class="fas fa-gem text-xs"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-medium text-foreground">{{ __('Plan Templates') }}</p>
                                    <p class="text-[11px] text-muted-foreground truncate">{{ __('Manage subscription plans') }}</p>
                                </div>
                            </a>
                            <a href="/dashboard/configs" wire:navigate class="flex items-center gap-3 p-2.5 rounded-md border border-transparent hover:border-border hover:bg-accent/60 transition-colors">
                                <div class="w-8 h-8 rounded-md border border-border bg-muted/60 text-foreground flex items-center justify-center shrink-0">
                                    <i class="fas fa-server text-xs"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-medium text-foreground">{{ __('Backend Nodes') }}</p>
                                    <p class="text-[11px] text-muted-foreground truncate">{{ __('Configure API backend nodes') }}</p>
                                </div>
                            </a>
                            <a href="/dashboard/ip-users" wire:navigate class="flex items-center gap-3 p-2.5 rounded-md border border-transparent hover:border-border hover:bg-accent/60 transition-colors">
                                <div class="w-8 h-8 rounded-md border border-border bg-muted/60 text-foreground flex items-center justify-center shrink-0">
                                    <i class="fas fa-network-wired text-xs"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-medium text-foreground">{{ __('IP User Manager') }}</p>
                                    <p class="text-[11px] text-muted-foreground truncate">{{ __('Assign IP whitelist to users') }}</p>
                                </div>
                            </a>
                        </div>
                    </div>

                    <!-- Active Node Status -->
                    @php
                        $activeNode = BackendConfig::where('is_active', true)->first();
                    @endphp
                    <div class="rounded-lg border border-border bg-card p-5">
                        <h3 class="text-sm font-semibold text-foreground mb-3">{{ __('Active Backend Node') }}</h3>
                        @if ($activeNode)
                            <div class="flex items-center gap-2 mb-3">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span class="text-sm font-medium text-foreground">{{ $activeNode->name }}</span>
                            </div>
                            <div class="space-y-2 text-xs text-muted-foreground pt-2 border-t border-border">
                                <div class="flex justify-between gap-2">
                                    <span>URL</span>
                                    <span class="font-mono text-foreground truncate max-w-[160px]" title="{{ $activeNode->api_url }}">{{ $activeNode->api_url }}</span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span>{{ __('Endpoints:') }}</span>
                                    <span class="font-mono text-foreground tabular-nums stats-endpoints-val">{{ $total_endpoints }}</span>
                                </div>
                            </div>
                        @else
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-destructive"></span>
                                <span class="text-xs font-medium text-destructive">{{ __('No active node configured') }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- ================= USER DASHBOARD ================= -->
        <div class="space-y-6">
            <div>
                <h2 class="text-sm font-medium text-muted-foreground mb-3">{{ __('Project Overview') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Local Clock -->
                    <div class="relative overflow-hidden rounded-lg bg-gradient-to-br from-rose-600 to-rose-700 p-5 text-white shadow-xs">
                        <div class="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10"></div>
                        <div class="pointer-events-none absolute -right-2 -bottom-8 h-28 w-28 rounded-full border border-white/15"></div>
                        <div class="pointer-events-none absolute right-10 bottom-3 h-10 w-10 rounded-full bg-white/10"></div>
                        <div class="relative z-10 space-y-2">
                            <div class="flex items-center justify-between text-white/80">
                                <span class="text-xs font-medium">{{ __('Client Time') }}</span>
                                <i class="fas fa-clock text-xs"></i>
                            </div>
                            <p class="text-2xl font-semibold tracking-tight font-mono tabular-nums" id="client-time">--:--:--</p>
                        </div>
                    </div>

                    <!-- Daily Requests -->
                    <div class="relative overflow-hidden rounded-lg bg-gradient-to-br from-emerald-600 to-teal-700 p-5 text-white shadow-xs">
                        <div class="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10"></div>
                        <div class="pointer-events-none absolute -right-2 -bottom-8 h-28 w-28 rounded-full border border-white/15"></div>
                        <div class="pointer-events-none absolute right-10 bottom-3 h-10 w-10 rounded-full bg-white/10"></div>
                        <div class="relative z-10 space-y-2">
                            <div class="flex items-center justify-between text-white/80">
                                <span class="text-xs font-medium">{{ __('Daily Requests') }}</span>
                                <i class="fas fa-chart-line text-xs"></i>
                            </div>
                            <p class="text-2xl font-semibold tracking-tight font-mono tabular-nums stats-daily-val" id="stats-daily">{{ number_format($daily_requests) }}</p>
                        </div>
                    </div>

                    <!-- Total Requests -->
                    <div class="relative overflow-hidden rounded-lg bg-gradient-to-br from-amber-500 to-orange-600 p-5 text-white shadow-xs">
                        <div class="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10"></div>
                        <div class="pointer-events-none absolute -right-2 -bottom-8 h-28 w-28 rounded-full border border-white/15"></div>
                        <div class="pointer-events-none absolute right-10 bottom-3 h-10 w-10 rounded-full bg-white/10"></div>
                        <div class="relative z-10 space-y-2">
                            <div class="flex items-center justify-between text-white/80">
                                <span class="text-xs font-medium">{{ __('Total Requests') }}</span>
                                <i class="fas fa-server text-xs"></i>
                            </div>
                            <p class="text-2xl font-semibold tracking-tight font-mono tabular-nums stats-total-val" id="stats-total">{{ number_format($total_requests) }}</p>
                        </div>
                    </div>

                    <!-- User IP -->
                    <div class="relative overflow-hidden rounded-lg bg-gradient-to-br from-violet-600 to-indigo-700 p-5 text-white shadow-xs">
                        <div class="pointer-events-none absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10"></div>
                        <div class="pointer-events-none absolute -right-2 -bottom-8 h-28 w-28 rounded-full border border-white/15"></div>
                        <div class="pointer-events-none absolute right-10 bottom-3 h-10 w-10 rounded-full bg-white/10"></div>
                        <div class="relative z-10 space-y-2">
                            <div class="flex items-center justify-between text-white/80">
                                <span class="text-xs font-medium">User IP</span>
                                <i class="fas fa-wifi text-xs"></i>
                            </div>
                            <p class="text-xl font-semibold tracking-tight font-mono tabular-nums truncate" id="user-ip">Loading...</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Account & Subscription Panel -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
                <!-- Left: Account Profile -->
                <div class="lg:col-span-2 rounded-lg border border-border bg-card p-6 flex flex-col justify-between h-full">
                    <div>
                        <h3 class="text-sm font-semibold text-foreground mb-5">{{ __('Account Profile') }}</h3>

                        <div class="flex items-center gap-4 mb-6">
                            <div x-data="{ imageFailed: false }" class="relative w-12 h-12 shrink-0">
                                <img x-show="!imageFailed" src="{{ auth()->user()->getAvatarUrl() }}" alt="{{ auth()->user()->username }}"
                                    class="w-12 h-12 rounded-md object-cover border border-border"
                                    x-init="if ($el.complete && $el.naturalWidth === 0) imageFailed = true"
                                    x-on:error="imageFailed = true">
                                <div x-show="imageFailed"
                                    class="w-12 h-12 rounded-md bg-muted border border-border text-foreground flex items-center justify-center text-sm font-semibold"
                                    style="display: none;">
                                    {{ strtoupper(substr(auth()->user()->username, 0, 2)) }}
                                </div>
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-base font-semibold text-foreground truncate">{{ auth()->user()->username }}</h4>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <span class="text-xs text-muted-foreground truncate">{{ auth()->user()->email }}</span>
                                    @if (auth()->user()->hasVerifiedEmail())
                                        <i class="fas fa-check-circle text-emerald-500 text-[10px]" title="Email Verified"></i>
                                    @else
                                        <i class="fas fa-times-circle text-muted-foreground/50 text-[10px]" title="Not Verified"></i>
                                    @endif
                                </div>
                                @if (auth()->user()->phone)
                                    <span class="text-xs text-muted-foreground font-mono flex items-center gap-1.5 mt-0.5">
                                        <i class="fab fa-whatsapp text-emerald-500 text-[10px]"></i> {{ auth()->user()->phone }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="rounded-md border border-border bg-muted/30 p-3">
                                <p class="text-xs text-muted-foreground">{{ __('Active Plan') }}</p>
                                <p class="text-sm font-semibold text-foreground mt-1 truncate">{{ __($user_plan_name) }}</p>
                            </div>
                            <div class="rounded-md border border-border bg-muted/30 p-3">
                                <p class="text-xs text-muted-foreground">IP Slots</p>
                                <p class="text-sm font-semibold font-mono tabular-nums text-foreground mt-1">{{ $user_ip_count }}/{{ $user_max_ips }}</p>
                            </div>
                            <div class="rounded-md border border-border bg-muted/30 p-3">
                                <p class="text-xs text-muted-foreground">Reqs / Min</p>
                                <p class="text-sm font-semibold font-mono tabular-nums text-foreground mt-1">{{ number_format($user_req_min) }}</p>
                            </div>
                            <div class="rounded-md border border-border bg-muted/30 p-3">
                                <p class="text-xs text-muted-foreground">Reqs / Day</p>
                                <p class="text-sm font-semibold font-mono tabular-nums text-foreground mt-1">{{ number_format($user_req_day) }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="mt-6 pt-5 border-t border-border">
                        <p class="text-xs font-medium text-muted-foreground mb-3">{{ __('Quick Actions') }}</p>
                        <div class="flex flex-wrap gap-2">
                            <a href="/dashboard/ips" wire:navigate class="h-8 px-3 rounded-md border border-border bg-background hover:bg-accent text-foreground text-xs font-medium inline-flex items-center gap-1.5 transition-colors">
                                <i class="fas fa-network-wired text-[11px] text-muted-foreground"></i> {{ __('Manage IPs') }}
                            </a>
                            <a href="/dashboard/my-plan" wire:navigate class="h-8 px-3 rounded-md border border-border bg-background hover:bg-accent text-foreground text-xs font-medium inline-flex items-center gap-1.5 transition-colors">
                                <i class="fas fa-gem text-[11px] text-muted-foreground"></i> {{ __('My Plan') }}
                            </a>
                            <a href="/pricing" wire:navigate class="h-8 px-3 rounded-md border border-border bg-background hover:bg-accent text-foreground text-xs font-medium inline-flex items-center gap-1.5 transition-colors">
                                <i class="fas fa-arrow-up-right-from-square text-[11px] text-muted-foreground"></i> {{ __('Upgrade Plan') }}
                            </a>
                            <a href="/docs" wire:navigate class="h-8 px-3 rounded-md border border-border bg-background hover:bg-accent text-foreground text-xs font-medium inline-flex items-center gap-1.5 transition-colors">
                                <i class="fas fa-book text-[11px] text-muted-foreground"></i> {{ __('API Docs') }}
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Right: Subscription & Quotas -->
                <div class="rounded-lg border border-border bg-card p-6 flex flex-col justify-between h-full">
                    <div>
                        <h3 class="text-sm font-semibold text-foreground mb-5">{{ __('Subscription & Quotas') }}</h3>

                        <div class="divide-y divide-border text-xs">
                            <div class="flex justify-between items-center py-3 first:pt-0">
                                <span class="text-muted-foreground flex items-center gap-2">
                                    <i class="fas fa-gem fa-fw text-muted-foreground"></i> {{ __('Active Plan') }}
                                </span>
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-primary text-primary-foreground">{{ __($user_plan_name) }}</span>
                            </div>
                            <div class="flex justify-between items-center py-3">
                                <span class="text-muted-foreground flex items-center gap-2">
                                    <i class="far fa-clock fa-fw text-muted-foreground"></i> Status / {{ __('Duration') }}
                                </span>
                                <span class="font-medium text-foreground">{{ __($user_expired_str) }}</span>
                            </div>
                            <div class="flex justify-between items-center py-3">
                                <span class="text-muted-foreground flex items-center gap-2">
                                    <i class="fas fa-network-wired fa-fw text-muted-foreground"></i> {{ __('IP Whitelist Usage') }}
                                </span>
                                <span class="font-mono font-medium text-foreground tabular-nums">{{ $user_ip_count }} / {{ $user_max_ips }} IP(s)</span>
                            </div>
                            <div class="flex justify-between items-center py-3">
                                <span class="text-muted-foreground flex items-center gap-2">
                                    <i class="fas fa-bolt fa-fw text-muted-foreground"></i> {{ __('Rate Limit') }}
                                </span>
                                <span class="font-mono font-medium text-foreground tabular-nums">{{ number_format($user_req_min) }} reqs/m</span>
                            </div>
                            <div class="flex justify-between items-center py-3 last:pb-0">
                                <span class="text-muted-foreground flex items-center gap-2">
                                    <i class="fas fa-chart-bar fa-fw text-muted-foreground"></i> {{ __('Daily Request Quota') }}
                                </span>
                                <span class="font-mono font-medium text-foreground tabular-nums">{{ number_format($user_req_day) }} reqs/d</span>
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
            if (window.dashIntervals) {
                window.dashIntervals.forEach(clearInterval);
            }
            window.dashIntervals = [];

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
