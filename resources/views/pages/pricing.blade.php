@extends('layouts.app')

@section('content')
<div class="pt-28 pb-24 max-w-7xl mx-auto px-4 sm:px-6">
    <!-- Header -->
    <div class="max-w-2xl mx-auto text-center mb-14 space-y-3">
        <p class="text-xs font-mono uppercase tracking-wider text-muted-foreground">
            {{ __('Pricing') }}
        </p>
        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-semibold tracking-tight text-foreground">
            {{ __('Simple & Transparent') }} {{ __('Pricing Plans') }}
        </h1>
        <p class="text-sm sm:text-base text-muted-foreground leading-relaxed">
            {{ __('Choose the perfect plan for your developer workflow. Scale your API requests, whitelist more IP addresses, and unlock restricted endpoints.') }}
        </p>

        @if (session()->has('error'))
            <div class="mt-4 p-3.5 max-w-xl mx-auto rounded-md border border-destructive/40 bg-destructive/10 text-destructive text-xs font-medium text-left">
                <i class="fas fa-exclamation-circle mr-1.5"></i> {{ session('error') }}
            </div>
        @endif
        @if (session()->has('success'))
            <div class="mt-4 p-3.5 max-w-xl mx-auto rounded-md border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 text-xs font-medium text-left">
                <i class="fas fa-check-circle mr-1.5"></i> {{ session('success') }}
            </div>
        @endif
        @if (auth()->check() && auth()->user()->is_suspended)
            <div class="mt-6 p-4 max-w-2xl mx-auto rounded-lg border border-destructive/40 bg-destructive/5 text-left flex items-start gap-3.5">
                <div class="w-9 h-9 rounded-md bg-destructive/10 text-destructive flex items-center justify-center shrink-0">
                    <i class="fas fa-user-slash text-sm"></i>
                </div>
                <div class="flex-1">
                    <div class="flex items-center gap-2">
                        <h4 class="font-semibold text-sm text-foreground">{{ __('Account Suspended') }}</h4>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-medium bg-destructive text-destructive-foreground">{{ __('SUSPENDED') }}</span>
                    </div>
                    <p class="text-xs text-muted-foreground mt-1 leading-relaxed">
                        {{ __('Your account is currently suspended. API request limits and plan purchases are restricted while suspended.') }}
                    </p>
                    @if (auth()->user()->suspended_note)
                        <div class="mt-2 text-xs font-medium text-destructive bg-destructive/10 border border-destructive/20 px-2.5 py-1 rounded-md inline-block">
                            <i class="fas fa-circle-info mr-1"></i> {{ __('Reason:') }} {{ auth()->user()->suspended_note }}
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <!-- Plans Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-stretch max-w-6xl mx-auto">
        @php
            $activeNode = \App\Models\BackendConfig::where('is_active', true)->first();
            $allTags = [];
            if ($activeNode) {
                $allTags = \App\Models\BackendConfig::getSwaggerTags($activeNode);
            }
            if (empty($allTags)) {
                $allTags = ['All Feature', 'Uploader', 'Downloader', 'Ai', 'Tool', 'Search', 'Stalk', 'Image', 'Weebs', 'Otakudesu', 'Komiku', 'Misc'];
            }

            $allTags = array_values(array_filter($allTags, fn($t) => $t !== 'All Feature'));
            $restrictedCategories = \App\Models\CategoryPlan::pluck('category')->unique()->toArray();
            $plans = \App\Models\Plan::orderBy('is_default', 'desc')->orderBy('price', 'asc')->get();
            $user = auth()->user();
        @endphp

        @forelse ($plans as $plan)
            @php
                $isUserPlan = $user && $user->plan_id == $plan->id;

                $allowedTags = [];
                foreach ($allTags as $tag) {
                    if (!in_array($tag, $restrictedCategories)) {
                        $allowedTags[] = $tag;
                    } else {
                        $hasAccess = \App\Models\CategoryPlan::where('category', $tag)
                            ->where('plan_id', $plan->id)
                            ->exists();
                        if ($hasAccess) {
                            $allowedTags[] = $tag;
                        }
                    }
                }
            @endphp

            <!-- Shadcn Plan Card -->
            <div class="relative flex flex-col justify-between p-6 rounded-lg border {{ !$plan->is_default ? 'border-foreground/30 shadow-sm' : 'border-border' }} bg-card text-card-foreground">
                <div>
                    <!-- Plan Title & Badge -->
                    <div class="flex items-center justify-between mb-5">
                        <h3 class="text-base font-semibold text-foreground">{{ $plan->name }}</h3>
                        @if (!$plan->is_default)
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-primary text-primary-foreground">
                                {{ __('Premium') }}
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-medium border border-border bg-muted text-muted-foreground">
                                {{ __('Initial') }}
                            </span>
                        @endif
                    </div>

                    <!-- Price -->
                    <div class="mb-6">
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-3xl font-semibold tracking-tight font-mono tabular-nums text-foreground">
                                Rp {{ number_format($plan->price, 0, ',', '.') }}
                            </span>
                            <span class="text-muted-foreground text-xs">
                                @if($plan->duration_type === 'lifetime')
                                    / {{ __('lifetime') }}
                                @else
                                    / {{ $plan->duration_value }} {{ __('days') }}
                                @endif
                            </span>
                        </div>
                        <p class="text-xs text-muted-foreground mt-1">
                            {{ $plan->duration_type === 'lifetime' ? __('No recurring billing') : __('Single billing duration') }}
                        </p>
                    </div>

                    <!-- Allowed Categories -->
                    <div class="mb-6 space-y-2">
                        <p class="text-xs font-medium text-muted-foreground">{{ __('Accessible Endpoints') }}</p>
                        <div class="flex flex-wrap gap-1.5">
                            @php
                                $totalAll = count($allTags);
                                $totalAllowed = count($allowedTags);
                            @endphp

                            @if ($totalAllowed == $totalAll && $totalAll > 0)
                                <span class="px-2 py-0.5 rounded-md border border-border bg-muted text-foreground text-xs font-medium inline-flex items-center gap-1.5">
                                    <i class="fas fa-check text-[10px]"></i> {{ __('All API Categories') }}
                                </span>
                            @else
                                @forelse ($allowedTags as $allowedTag)
                                    <span class="px-2 py-0.5 rounded-md border border-border bg-muted/60 text-muted-foreground text-[11px] font-medium">
                                        {{ __($allowedTag) }}
                                    </span>
                                @empty
                                    <span class="text-xs text-muted-foreground italic">{{ __('No categories assigned') }}</span>
                                @endforelse
                            @endif
                        </div>
                    </div>

                    <div class="border-t border-border my-5"></div>

                    <!-- Features List -->
                    <ul class="space-y-3 mb-8 text-sm text-muted-foreground">
                        <li class="flex items-center gap-2.5">
                            <i class="fas fa-check text-xs text-foreground shrink-0"></i>
                            <span><strong class="font-medium text-foreground font-mono tabular-nums">{{ $plan->max_whitelist_ips }}</strong> {{ $plan->max_whitelist_ips > 1 ? __('Whitelisted IP addresses') : __('Whitelisted IP address') }}</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <i class="fas fa-check text-xs text-foreground shrink-0"></i>
                            <span><strong class="font-medium text-foreground font-mono tabular-nums">{{ number_format($plan->limit_per_minute) }}</strong> {{ __('requests / minute') }}</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <i class="fas fa-check text-xs text-foreground shrink-0"></i>
                            <span><strong class="font-medium text-foreground font-mono tabular-nums">{{ number_format($plan->limit_per_day) }}</strong> {{ __('requests / day quota') }}</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <i class="fas fa-check text-xs text-foreground shrink-0"></i>
                            <span>
                                @if($plan->duration_type === 'lifetime')
                                    {{ __('Lifetime access (never expires)') }}
                                @else
                                    {{ __('Valid for') }} <strong class="font-medium text-foreground font-mono tabular-nums">{{ $plan->duration_value }}</strong> {{ __('Days') }}
                                @endif
                            </span>
                        </li>
                    </ul>
                </div>

                <!-- Action Button -->
                <div>
                    @php
                        $userPlan = $user ? \App\Models\Plan::find($user->plan_id) : null;
                        $userPlanPrice = $userPlan ? (int)$userPlan->price : 0;
                        $isLowerOrEqual = $user && !$isUserPlan && (int)$plan->price <= $userPlanPrice;
                    @endphp

                    @if ($isUserPlan)
                        <button disabled
                            class="w-full h-10 px-4 rounded-md border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 font-medium text-sm inline-flex items-center justify-center gap-2 select-none">
                            <i class="fas fa-check-circle text-xs"></i> {{ __('Active Plan') }}
                        </button>
                    @elseif ($isLowerOrEqual)
                        {{-- Plan is same price or cheaper than current, no upgrade needed --}}
                    @else
                        @guest
                            <a href="/login" wire:navigate
                                class="w-full h-10 px-4 rounded-md {{ $plan->is_default ? 'border border-border bg-background hover:bg-accent text-foreground' : 'bg-primary text-primary-foreground hover:opacity-90' }} font-medium text-sm inline-flex items-center justify-center transition-all">
                                {{ __('Upgrade Plan') }}
                            </a>
                        @else
                            @if ($user->is_suspended)
                                <button onclick="Swal.fire({
                                    title: '{{ __('Account Suspended') }}',
                                    text: '{{ __('Your account is suspended. You cannot purchase or upgrade subscription plans while suspended.') }}',
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                })"
                                    class="w-full h-10 px-4 rounded-md border border-destructive/30 bg-destructive/10 text-destructive font-medium text-sm inline-flex items-center justify-center gap-2 cursor-pointer">
                                    <i class="fas fa-user-slash text-xs"></i> {{ __('Account Suspended') }}
                                </button>
                            @elseif (!$user->email_verified_at)
                                <button onclick="Swal.fire({
                                    title: '{{ __('Verification Required') }}',
                                    text: '{{ __('Please verify your email address first before purchasing or upgrading plans.') }}',
                                    icon: 'info',
                                    confirmButtonText: 'OK'
                                })"
                                    class="w-full h-10 px-4 rounded-md border border-border bg-muted text-muted-foreground font-medium text-sm inline-flex items-center justify-center cursor-pointer">
                                    {{ __('Upgrade Plan') }}
                                </button>
                            @else
                                <a href="/dashboard/pay/{{ $plan->id }}"
                                    class="w-full h-10 px-4 rounded-md {{ $plan->is_default ? 'border border-border bg-background hover:bg-accent text-foreground' : 'bg-primary text-primary-foreground hover:opacity-90' }} font-medium text-sm inline-flex items-center justify-center transition-all">
                                    {{ __('Upgrade Plan') }}
                                </a>
                            @endif
                        @endguest
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-3 text-center text-muted-foreground text-sm py-12">
                {{ __('No subscription plan templates have been configured yet.') }}
            </div>
        @endforelse
    </div>

    <!-- Terms Note -->
    <div class="mt-8 text-center text-xs text-muted-foreground">
        {{ __('Please read our') }}
        <a href="/terms" wire:navigate class="text-foreground font-medium underline underline-offset-4 hover:opacity-80">{{ __('Terms of Service') }}</a>
        {{ __('before purchasing.') }}
    </div>

    <!-- FAQ Section -->
    <div class="mt-24 max-w-5xl mx-auto">
        <div class="max-w-xl mb-10">
            <p class="text-xs font-mono uppercase tracking-wider text-muted-foreground mb-2">FAQ</p>
            <h2 class="text-2xl sm:text-3xl font-semibold tracking-tight text-foreground">{{ __('Frequently Asked Questions') }}</h2>
            <p class="text-sm text-muted-foreground mt-2">{{ __('Have questions? We\'ve got answers.') }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-px bg-border border border-border rounded-lg overflow-hidden">
            <div class="bg-card p-6 space-y-2">
                <h4 class="text-sm font-semibold text-foreground">
                    {{ __('Already purchased Donator Plan but still getting 403?') }}
                </h4>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('If you are using DigitalOcean, Azure or AWS, please avoid purchasing the donator plan as these providers are often restricted due to abuse. Please ensure your provider is compatible before purchasing.') }}
                </p>
            </div>

            <div class="bg-card p-6 space-y-2">
                <h4 class="text-sm font-semibold text-foreground">
                    {{ __('Regarding refunds?') }}
                </h4>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('Refunds are not possible. All transactions are final and non-refundable under any circumstances. We strongly recommend testing our services using the Free Plan before upgrading to a premium tier.') }}
                </p>
            </div>

            <div class="bg-card p-6 space-y-2">
                <h4 class="text-sm font-semibold text-foreground">
                    {{ __('Is it unlimited requests?') }}
                </h4>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('No, requests are governed by daily quotas and per-minute rate limits configured for each plan to ensure fair use and system stability. Standard limits can be upgraded by selecting one of our premium subscription plans.') }}
                </p>
            </div>

            <div class="bg-card p-6 space-y-2">
                <h4 class="text-sm font-semibold text-foreground">
                    {{ __('Do you accept IP changes?') }}
                </h4>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('Yes! You can manage, update labels, or delete whitelisted client IP addresses at any time directly through the IP Manager inside your user dashboard. However, you cannot whitelist or check an IP if it has been blacklisted due to system violations.') }}
                </p>
            </div>

            <div class="bg-card p-6 space-y-2">
                <h4 class="text-sm font-semibold text-foreground">
                    {{ __('Some features are not working?') }}
                </h4>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('All features are provided \'as-is\' without any guarantee of performance or availability. We utilize non-official API channels. We only give you access to the API. We provide budget-friendly API access; please manage your expectations accordingly as premium stability is reserved for premium-priced official providers.') }}
                </p>
            </div>

            <div class="bg-card p-6 space-y-2">
                <h4 class="text-sm font-semibold text-foreground">
                    {{ __('Is this API stable and production-ready?') }}
                </h4>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    <strong class="text-foreground">{{ __('ABSOLUTELY NOT.') }}</strong> {{ __('This API is strictly for learning REST APIs or personal hobby projects, AND IS NOT INTENDED FOR COMMERCIAL USE OR PRODUCTION-READY ENVIRONMENTS. If you require high stability for business or production, please use the official APIs instead (Please read our') }} <a href="/terms" wire:navigate class="text-foreground underline underline-offset-4 font-medium">{{ __('Terms of Service') }}</a>).
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
