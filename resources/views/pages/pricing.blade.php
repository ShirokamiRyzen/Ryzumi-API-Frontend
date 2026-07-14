@extends('layouts.app')

@section('content')
<div class="pt-32 pb-24 max-w-7xl mx-auto px-4 sm:px-6">
    <!-- Header -->
    <div class="text-center max-w-3xl mx-auto mb-16 space-y-4">
        <h1 class="text-4xl md:text-5xl font-extrabold text-slate-800 dark:text-white font-cute tracking-tight leading-tight">
            Simple & Transparent <span class="text-transparent bg-clip-text bg-gradient-to-r from-pink-500 to-rose-500">Pricing Plans</span>
        </h1>
        <p class="text-slate-500 dark:text-slate-400 text-sm md:text-base leading-relaxed">
            Choose the perfect plan for your developer workflow. Scale your API requests, whitelist more IP addresses, and unlock restricted endpoints.
        </p>
    </div>

    <!-- Plans Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch max-w-6xl mx-auto">
        @php
            $activeNode = \App\Models\BackendConfig::where('is_active', true)->first();
            $allTags = [];
            if ($activeNode) {
                $allTags = \Illuminate\Support\Facades\Cache::get('swagger_tags_' . $activeNode->id, []);
            }
            if (empty($allTags)) {
                $allTags = ['All Feature', 'Uploader', 'Downloader', 'AI', 'Tool', 'Search', 'Stalk', 'Image', 'Weobs', 'Otakudesu'];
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
            <div class="relative flex flex-col justify-between p-8 rounded-[2.5rem] bg-white/80 dark:bg-slate-800/80 backdrop-blur-md border {{ $plan->is_default ? 'border-slate-100 dark:border-slate-700/50 shadow-sm' : 'border-pink-200/50 dark:border-pink-500/20 shadow-xl shadow-pink-500/5' }} transition-all duration-300 hover:-translate-y-1.5 group">
                
                <div>
                    <!-- Name & Icon -->
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-2">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white font-cute">{{ $plan->name }}</h3>
                            @if (!$plan->is_default)
                                <span class="px-2 py-0.5 bg-gradient-to-r from-pink-500 to-rose-500 text-[8px] font-bold text-white uppercase tracking-widest rounded-md shadow-sm">
                                    Premium
                                </span>
                            @else
                                <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-700/50 text-[8px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest rounded-md">
                                    Initial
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
                                    / lifetime
                                @else
                                    / {{ $plan->duration_value }} days
                                @endif
                            </span>
                        </div>
                        <p class="text-[10px] text-slate-400 dark:text-slate-500 font-bold uppercase tracking-wider mt-1">
                            {{ $plan->duration_type === 'lifetime' ? 'No recurring billing' : 'Single billing duration' }}
                        </p>
                    </div>

                    <!-- Allowed Categories Section -->
                    <div class="mb-6 space-y-2">
                        <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block">Accessible Endpoints</span>
                        <div class="flex flex-wrap gap-1.5">
                            @php
                                $totalAll = count($allTags);
                                $totalAllowed = count($allowedTags);
                            @endphp
                            
                            @if ($totalAllowed == $totalAll && $totalAll > 0)
                                <span class="px-2.5 py-1 rounded-lg bg-pink-50 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 text-[10px] font-bold border border-pink-100 dark:border-pink-500/20">
                                    <i class="fas fa-check-double mr-1"></i> All API Categories
                                </span>
                            @else
                                @forelse ($allowedTags as $allowedTag)
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-700/50 text-slate-600 dark:text-slate-300 text-[9px] font-bold">
                                        {{ $allowedTag }}
                                    </span>
                                @empty
                                    <span class="text-[10px] text-slate-400 italic">No categories assigned</span>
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
                            <span>{{ $plan->max_whitelist_ips }} Whitelisted IP address{{ $plan->max_whitelist_ips > 1 ? 'es' : '' }}</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="w-5 h-5 rounded-md flex items-center justify-center shrink-0 {{ $plan->is_default ? 'bg-slate-100 dark:bg-slate-700/50 text-slate-500' : 'bg-pink-100 dark:bg-pink-500/10 text-pink-500' }}">
                                <i class="fas fa-bolt text-[10px]"></i>
                            </span>
                            <span>{{ number_format($plan->limit_per_minute) }} requests / minute</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="w-5 h-5 rounded-md flex items-center justify-center shrink-0 {{ $plan->is_default ? 'bg-slate-100 dark:bg-slate-700/50 text-slate-500' : 'bg-pink-100 dark:bg-pink-500/10 text-pink-500' }}">
                                <i class="fas fa-chart-bar text-[10px]"></i>
                            </span>
                            <span>{{ number_format($plan->limit_per_day) }} requests / day quota</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="w-5 h-5 rounded-md flex items-center justify-center shrink-0 {{ $plan->is_default ? 'bg-slate-100 dark:bg-slate-700/50 text-slate-500' : 'bg-pink-100 dark:bg-pink-500/10 text-pink-500' }}">
                                <i class="fas fa-clock text-[10px]"></i>
                            </span>
                            <span>
                                @if($plan->duration_type === 'lifetime')
                                    Lifetime access (never expires)
                                @else
                                    Valid for {{ $plan->duration_value }} Days
                                @endif
                            </span>
                        </li>
                    </ul>
                </div>

                <!-- Action Button -->
                <div>
                    @if ($isUserPlan)
                        <button disabled
                            class="w-full py-3 rounded-2xl bg-emerald-500/10 text-emerald-500 font-bold text-xs uppercase tracking-widest border border-emerald-500/20 flex items-center justify-center gap-2 select-none">
                            <i class="fas fa-check-circle"></i> Active Plan
                        </button>
                    @else
                        @guest
                            <a href="/register?plan_id={{ $plan->id }}"
                                class="w-full py-3 rounded-2xl bg-gradient-to-r {{ $plan->is_default ? 'from-slate-700 to-slate-800 shadow-md' : 'from-pink-500 to-rose-500 shadow-lg shadow-pink-500/20' }} text-white font-bold text-xs uppercase tracking-widest text-center block transition-all hover:scale-[1.02] cursor-pointer">
                                Upgrade Plan
                            </a>
                        @else
                            <a href="/dashboard/my-plan"
                                class="w-full py-3 rounded-2xl bg-gradient-to-r {{ $plan->is_default ? 'from-slate-700 to-slate-800 shadow-md' : 'from-pink-500 to-rose-500 shadow-lg shadow-pink-500/20' }} text-white font-bold text-xs uppercase tracking-widest text-center block transition-all hover:scale-[1.02] cursor-pointer">
                                Upgrade Plan
                            </a>
                        @endguest
                    @endif
                </div>

            </div>
        @empty
            <div class="col-span-3 text-center text-slate-400 dark:text-slate-600 italic py-12">
                No subscription plan templates have been configured yet.
            </div>
        @endforelse
    </div>
</div>
@endsection
