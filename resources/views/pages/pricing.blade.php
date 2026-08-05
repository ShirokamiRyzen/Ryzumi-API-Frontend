@extends('layouts.app')

@section('content')
<div class="pt-32 pb-24 max-w-7xl mx-auto px-4 sm:px-6">
    <!-- Header -->
    <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
        <h1 class="text-4xl md:text-5xl font-extrabold text-slate-800 dark:text-white font-cute tracking-tight leading-tight">
            {{ __('Simple & Transparent') }} <span class="text-transparent bg-clip-text bg-gradient-to-r from-pink-500 to-rose-500">{{ __('Pricing Plans') }}</span>
        </h1>
        <p class="text-slate-500 dark:text-slate-400 text-sm md:text-base leading-relaxed">
            {{ __('Choose the perfect plan for your developer workflow. Scale your API requests, whitelist more IP addresses, and unlock restricted endpoints.') }}
        </p>
        @if (session()->has('error'))
            <div class="mt-4 p-4 max-w-xl mx-auto rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/50 text-rose-600 dark:text-rose-300 text-xs font-semibold">
                <i class="fas fa-exclamation-circle mr-1.5"></i> {{ session('error') }}
            </div>
        @endif
        @if (session()->has('success'))
            <div class="mt-4 p-4 max-w-xl mx-auto rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/50 text-emerald-600 dark:text-emerald-300 text-xs font-semibold">
                <i class="fas fa-check-circle mr-1.5"></i> {{ session('success') }}
            </div>
        @endif
        @if (auth()->check() && auth()->user()->is_suspended)
            <div class="mt-6 p-5 max-w-2xl mx-auto rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-600 dark:text-rose-400 flex items-start gap-4 shadow-sm text-left">
                <div class="w-10 h-10 rounded-xl bg-rose-500/20 text-rose-500 flex items-center justify-center shrink-0 text-lg">
                    <i class="fas fa-user-slash"></i>
                </div>
                <div class="flex-1">
                    <div class="flex items-center gap-2">
                        <h4 class="font-extrabold text-sm uppercase tracking-wide text-slate-800 dark:text-white">{{ __('Account Suspended') }}</h4>
                        <span class="px-2 py-0.5 rounded text-[9px] font-bold bg-rose-500 text-white uppercase tracking-wider">{{ __('SUSPENDED') }}</span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300 font-medium mt-1 leading-relaxed">
                        {{ __('Your account is currently suspended. API request limits and plan purchases are restricted while suspended.') }}
                    </p>
                    @if (auth()->user()->suspended_note)
                        <div class="mt-2 text-xs font-semibold text-rose-600 dark:text-rose-400 bg-rose-500/10 border border-rose-500/20 px-3 py-1 rounded-lg inline-block">
                            <i class="fas fa-circle-info mr-1"></i> {{ __('Reason:') }} {{ auth()->user()->suspended_note }}
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <!-- Plans Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch max-w-6xl mx-auto">
        @php
            $activeNode = \App\Models\BackendConfig::where('is_active', true)->first();
            $allTags = [];
            if ($activeNode) {
                $allTags = \App\Models\BackendConfig::getSwaggerTags($activeNode);
            }
            if (empty($allTags)) {
                $allTags = ['All Feature', 'Uploader', 'Downloader', 'Ai', 'Tool', 'Search', 'Stalk', 'Image', 'Weebs', 'Otakudesu', 'Komiku', 'Misc'];
            }
            
            // Filter out 'All Feature' from list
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
            <!-- Plan Card -->
            <div class="relative flex flex-col justify-between p-8 rounded-lg skeuo-card transition-all duration-300 group">
                
                <div>
                    <!-- Name & Icon -->
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-2">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white font-cute">{{ $plan->name }}</h3>
                            @if (!$plan->is_default)
                                <span class="px-2 py-0.5 skeuo-card border border-pink-500/30 text-[8px] font-bold text-pink-600 dark:text-pink-400 uppercase tracking-widest rounded-md shadow-sm">
                                    {{ __('Premium') }}
                                </span>
                            @else
                                <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-700/50 text-[8px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest rounded-md">
                                    {{ __('Initial') }}
                                </span>
                            @endif
                        </div>
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center {{ $plan->is_default ? 'bg-slate-100 dark:bg-slate-700/50 text-slate-500' : 'bg-pink-100 dark:bg-pink-500/10 text-pink-500' }}">
                            <i class="fas {{ $plan->is_default ? 'fa-paper-plane' : 'fa-gem' }} text-base"></i>
                        </div>
                    </div>

                    <!-- Price -->
                    <div class="mb-8">
                        <div class="flex items-baseline">
                            <span class="text-3xl md:text-4xl font-extrabold text-slate-800 dark:text-white font-sans">
                                Rp {{ number_format($plan->price, 0, ',', '.') }}
                            </span>
                            <span class="text-slate-400 dark:text-slate-500 text-xs font-semibold ml-2">
                                @if($plan->duration_type === 'lifetime')
                                    / {{ __('lifetime') }}
                                @else
                                    / {{ $plan->duration_value }} {{ __('days') }}
                                @endif
                            </span>
                        </div>
                        <p class="text-[10px] text-slate-400 dark:text-slate-500 font-bold uppercase tracking-wider mt-1">
                            {{ $plan->duration_type === 'lifetime' ? __('No recurring billing') : __('Single billing duration') }}
                        </p>
                    </div>

                    <!-- Allowed Categories Section -->
                    <div class="mb-6 space-y-2">
                        <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">{{ __('Accessible Endpoints') }}</span>
                        <div class="flex flex-wrap gap-1.5">
                            @php
                                $totalAll = count($allTags);
                                $totalAllowed = count($allowedTags);
                            @endphp
                            
                            @if ($totalAllowed == $totalAll && $totalAll > 0)
                                <span class="px-2.5 py-1 rounded-lg bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 text-[10px] font-bold border border-pink-100 dark:border-pink-500/20">
                                    <i class="fas fa-check-double mr-1"></i> {{ __('All API Categories') }}
                                </span>
                            @else
                                @forelse ($allowedTags as $allowedTag)
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-700/50 text-slate-600 dark:text-slate-300 text-[9px] font-bold">
                                        {{ __($allowedTag) }}
                                    </span>
                                @empty
                                    <span class="text-[10px] text-slate-400 italic">{{ __('No categories assigned') }}</span>
                                @endforelse
                            @endif
                        </div>
                    </div>

                    <hr class="border-slate-100 dark:border-slate-700/50 my-6">

                    <!-- Features List -->
                    <ul class="space-y-4 mb-8 text-xs font-semibold text-slate-600 dark:text-slate-300">
                        <li class="flex items-center gap-3">
                            <span class="w-5 h-5 rounded-md flex items-center justify-center shrink-0 {{ $plan->is_default ? 'bg-slate-100 dark:bg-slate-700/50 text-slate-500' : 'bg-pink-100 dark:bg-pink-500/10 text-pink-500' }}">
                                <i class="fas fa-network-wired text-[10px]"></i>
                            </span>
                            <span>{{ $plan->max_whitelist_ips }} {{ $plan->max_whitelist_ips > 1 ? __('Whitelisted IP addresses') : __('Whitelisted IP address') }}</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="w-5 h-5 rounded-md flex items-center justify-center shrink-0 {{ $plan->is_default ? 'bg-slate-100 dark:bg-slate-700/50 text-slate-500' : 'bg-pink-100 dark:bg-pink-500/10 text-pink-500' }}">
                                <i class="fas fa-bolt text-[10px]"></i>
                            </span>
                            <span>{{ number_format($plan->limit_per_minute) }} {{ __('requests / minute') }}</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="w-5 h-5 rounded-md flex items-center justify-center shrink-0 {{ $plan->is_default ? 'bg-slate-100 dark:bg-slate-700/50 text-slate-500' : 'bg-pink-100 dark:bg-pink-500/10 text-pink-500' }}">
                                <i class="fas fa-chart-bar text-[10px]"></i>
                            </span>
                            <span>{{ number_format($plan->limit_per_day) }} {{ __('requests / day quota') }}</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="w-5 h-5 rounded-md flex items-center justify-center shrink-0 {{ $plan->is_default ? 'bg-slate-100 dark:bg-slate-700/50 text-slate-500' : 'bg-pink-100 dark:bg-pink-500/10 text-pink-500' }}">
                                <i class="fas fa-clock text-[10px]"></i>
                            </span>
                            <span>
                                @if($plan->duration_type === 'lifetime')
                                    {{ __('Lifetime access (never expires)') }}
                                @else
                                    {{ __('Valid for') }} {{ $plan->duration_value }} {{ __('Days') }}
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
                            class="w-full py-3 rounded-lg skeuo-card text-emerald-500 font-extrabold text-xs uppercase tracking-widest border border-emerald-500/30 flex items-center justify-center gap-2 select-none shadow-sm">
                            <i class="fas fa-check-circle"></i> {{ __('Active Plan') }}
                        </button>
                    @elseif ($isLowerOrEqual)
                        {{-- Plan is same price or cheaper than current, no upgrade needed --}}
                    @else
                        @guest
                            <a href="/login"
                                class="w-full py-3 rounded-lg {{ $plan->is_default ? 'btn-skeuo-secondary' : 'btn-skeuo-primary' }} font-bold text-xs uppercase tracking-widest text-center block transition-all cursor-pointer shadow-md">
                                {{ __('Upgrade Plan') }}
                            </a>
                        @else
                            @if ($user->is_suspended)
                                <button onclick="Swal.fire({
                                    title: '{{ __('Account Suspended') }}',
                                    text: '{{ __('Your account is suspended. You cannot purchase or upgrade subscription plans while suspended.') }}',
                                    icon: 'error',
                                    background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                    color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                    confirmButtonColor: '#f43f5e',
                                    confirmButtonText: 'OK'
                                })"
                                    class="w-full py-3 rounded-lg bg-rose-500/10 border border-rose-500/30 text-rose-600 dark:text-rose-400 font-bold text-xs uppercase tracking-widest text-center block transition-all cursor-pointer">
                                    <i class="fas fa-user-slash mr-1"></i> {{ __('Account Suspended') }}
                                </button>
                            @elseif (!$user->email_verified_at)
                                <button onclick="Swal.fire({
                                    title: '{{ __('Verification Required') }}',
                                    text: '{{ __('Please verify your email address first before purchasing or upgrading plans.') }}',
                                    icon: 'info',
                                    background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                                    color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                                    confirmButtonColor: '#ec4899',
                                    confirmButtonText: 'OK'
                                })"
                                    class="w-full py-3 rounded-lg btn-skeuo-secondary text-white font-bold text-xs uppercase tracking-widest text-center block transition-all cursor-pointer opacity-70">
                                    {{ __('Upgrade Plan') }}
                                </button>
                            @else
                                <a href="/dashboard/pay/{{ $plan->id }}"
                                    class="w-full py-3 rounded-lg {{ $plan->is_default ? 'btn-skeuo-secondary' : 'btn-skeuo-primary' }} font-bold text-xs uppercase tracking-widest text-center block transition-all cursor-pointer shadow-md">
                                    {{ __('Upgrade Plan') }}
                                </a>
                            @endif
                        @endguest
                    @endif
                </div>

            </div>
        @empty
            <div class="col-span-3 text-center text-slate-400 dark:text-slate-600 italic py-12">
                {{ __('No subscription plan templates have been configured yet.') }}
            </div>
        @endforelse
    </div>

    <!-- Term of Service Note -->
    <div class="mt-10 text-center text-xs font-bold text-slate-400 dark:text-slate-500">
        <i class="fas fa-circle-info mr-1.5 text-pink-500"></i> {{ __('Please read our') }} <a href="/terms" class="text-pink-600 dark:text-pink-400 underline hover:text-pink-700 transition-colors">{{ __('Terms of Service') }}</a> {{ __('before purchasing.') }}
    </div>

    <!-- FAQ Section -->
    <div class="mt-24 max-w-4xl mx-auto space-y-12">
        <div class="text-center space-y-2">
            <h2 class="text-3xl font-extrabold text-slate-800 dark:text-white font-cute tracking-tight">{{ __('Frequently Asked Questions') }}</h2>
            <p class="text-slate-500 dark:text-slate-400 text-xs md:text-sm font-semibold">{{ __('Have questions? We\'ve got answers.') }}</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
            <!-- Q1 -->
            <div class="glass-card-static p-6 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800 space-y-2.5">
                <h4 class="text-sm font-bold text-slate-800 dark:text-white font-cute flex items-start gap-2">
                    <span class="w-5 h-5 rounded-full bg-pink-500 text-white text-[10px] flex items-center justify-center shrink-0 mt-0.5 font-sans">Q</span>
                    {{ __('Already purchased Donator Plan but still getting 403?') }}
                </h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed pl-7">
                    {{ __('If you are using DigitalOcean, Azure or AWS, please avoid purchasing the donator plan as these providers are often restricted due to abuse. Please ensure your provider is compatible before purchasing.') }}
                </p>
            </div>

            <!-- Q2 -->
            <div class="glass-card-static p-6 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800 space-y-2.5">
                <h4 class="text-sm font-bold text-slate-800 dark:text-white font-cute flex items-start gap-2">
                    <span class="w-5 h-5 rounded-full bg-pink-500 text-white text-[10px] flex items-center justify-center shrink-0 mt-0.5 font-sans">Q</span>
                    {{ __('Regarding refunds?') }}
                </h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed pl-7">
                    {{ __('Refunds are not possible. All transactions are final and non-refundable under any circumstances. We strongly recommend testing our services using the Free Plan before upgrading to a premium tier.') }}
                </p>
            </div>

            <!-- Q3 -->
            <div class="glass-card-static p-6 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800 space-y-2.5">
                <h4 class="text-sm font-bold text-slate-800 dark:text-white font-cute flex items-start gap-2">
                    <span class="w-5 h-5 rounded-full bg-pink-500 text-white text-[10px] flex items-center justify-center shrink-0 mt-0.5 font-sans">Q</span>
                    {{ __('Is it unlimited requests?') }}
                </h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed pl-7">
                    {{ __('No, requests are governed by daily quotas and per-minute rate limits configured for each plan to ensure fair use and system stability. Standard limits can be upgraded by selecting one of our premium subscription plans.') }}
                </p>
            </div>

            <!-- Q4 -->
            <div class="glass-card-static p-6 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800 space-y-2.5">
                <h4 class="text-sm font-bold text-slate-800 dark:text-white font-cute flex items-start gap-2">
                    <span class="w-5 h-5 rounded-full bg-pink-500 text-white text-[10px] flex items-center justify-center shrink-0 mt-0.5 font-sans">Q</span>
                    {{ __('Do you accept IP changes?') }}
                </h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed pl-7">
                    {{ __('Yes! You can manage, update labels, or delete whitelisted client IP addresses at any time directly through the IP Manager inside your user dashboard. However, you cannot whitelist or check an IP if it has been blacklisted due to system violations.') }}
                </p>
            </div>

            <!-- Q5 -->
            <div class="glass-card-static p-6 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800 space-y-2.5">
                <h4 class="text-sm font-bold text-slate-800 dark:text-white font-cute flex items-start gap-2">
                    <span class="w-5 h-5 rounded-full bg-pink-500 text-white text-[10px] flex items-center justify-center shrink-0 mt-0.5 font-sans">Q</span>
                    {{ __('Some features are not working?') }}
                </h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed pl-7">
                    {{ __('All features are provided \'as-is\' without any guarantee of performance or availability. We utilize non-official API channels. We only give you access to the API. We provide budget-friendly API access; please manage your expectations accordingly as premium stability is reserved for premium-priced official providers.') }}
                </p>
            </div>

            <!-- Q6 -->
            <div class="glass-card-static p-6 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800 space-y-2.5">
                <h4 class="text-sm font-bold text-slate-800 dark:text-white font-cute flex items-start gap-2">
                    <span class="w-5 h-5 rounded-full bg-pink-500 text-white text-[10px] flex items-center justify-center shrink-0 mt-0.5 font-sans">Q</span>
                    {{ __('Is this API stable and production-ready?') }}
                </h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed pl-7">
                    <strong>{{ __('ABSOLUTELY NOT.') }}</strong> {{ __('This API is strictly for learning REST APIs or personal hobby projects, AND IS NOT INTENDED FOR COMMERCIAL USE OR PRODUCTION-READY ENVIRONMENTS. If you require high stability for business or production, please use the official APIs instead (Please read our') }} <a href="/terms" class="text-pink-500 underline font-bold">{{ __('Terms of Service') }}</a>).
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

