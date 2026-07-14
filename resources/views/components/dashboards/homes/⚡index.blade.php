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
            $swaggerCacheKey = 'swagger_data_' . $node->id;
            $swagger = \Illuminate\Support\Facades\Cache::get($swaggerCacheKey, []);
            if (empty($swagger)) {
                try {
                    $response = \Illuminate\Support\Facades\Http::timeout(5)
                        ->withoutVerifying()
                        ->withHeaders(['x-api-key' => $node->api_key])
                        ->get($node->api_url . '/api/misc/api-route-list');
                    if ($response->successful()) {
                        $swagger = $response->json();
                        \Illuminate\Support\Facades\Cache::put($swaggerCacheKey, $swagger, 60);
                    }
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Dashboard endpoints fetch error: ' . $e->getMessage());
                }
            }

            if (isset($swagger['paths'])) {
                $count = 0;
                foreach ($swagger['paths'] as $path => $methods) {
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
                <span class="text-[10px] font-bold bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 px-3 py-1 rounded-full uppercase tracking-wider">Verification Required</span>
                <h2 class="text-xl md:text-2xl font-extrabold text-rose-600 dark:text-rose-400 font-cute mt-2">Email Activation Required!</h2>
                <p class="text-xs md:text-sm text-slate-500 dark:text-slate-400 mt-1 leading-relaxed max-w-xl">
                    Your email address (<strong>{{ auth()->user()->email }}</strong>) is not activated yet. Please check your inbox for the activation link. If you didn't receive it, click the button below to resend.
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
                            <i class="fas fa-circle-notch fa-spin"></i> Sending...
                        </span>
                        <span wire:loading.remove wire:target="resendVerification">
                            <span x-show="cooldown <= 0">Resend Activation Link</span>
                            <span x-show="cooldown > 0">Wait <span x-text="cooldown"></span>s...</span>
                        </span>
                    </button>
                </div>
                
                @if (session('verification-sent'))
                    <p class="text-emerald-500 dark:text-emerald-400 font-semibold text-xs mt-2">
                        <i class="fas fa-check-circle mr-1"></i> A new activation link has been sent to your email address!
                    </p>
                @endif
            </div>
        </div>
    @endif

    @php
        $role = auth()->user()->role;
    @endphp

    @if ($role == 1)
        <!-- ================= ADMIN DASHBOARD ================= -->
        <div class="space-y-8">
            <!-- Project Overview Header -->
            <div class="space-y-6">
                <div class="mb-4">
                    <h2 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider font-sans">Project Overview</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Client Time Card -->
                    <div class="bg-gradient-to-br from-[#ff758c] to-[#ff7eb3] rounded-2xl p-6 shadow-lg shadow-pink-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform rotate-6">
                            <i class="fas fa-clock text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">Client Time</span>
                        <h3 class="text-3xl font-bold" id="client-time">--:--:--</h3>
                    </div>

                    <!-- Daily Requests Card -->
                    <div class="bg-gradient-to-br from-[#11998e] to-[#38ef7d] rounded-2xl p-6 shadow-lg shadow-emerald-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform rotate-6">
                            <i class="fas fa-chart-line text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">Daily Requests</span>
                        <h3 class="text-3xl font-bold" id="stats-daily">{{ number_format($daily_requests) }}</h3>
                    </div>

                    <!-- Total Requests Card -->
                    <div class="bg-gradient-to-br from-[#fc4a1a] to-[#f7b733] rounded-2xl p-6 shadow-lg shadow-orange-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform -rotate-12">
                            <i class="fas fa-server text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">Total Requests</span>
                        <h3 class="text-3xl font-bold" id="stats-total">{{ number_format($total_requests) }}</h3>
                    </div>

                    <!-- Total Users Card (Admin version: Replaces User IP) -->
                    <div class="bg-gradient-to-br from-[#a18cd1] to-[#fbc2eb] rounded-2xl p-6 shadow-lg shadow-indigo-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform rotate-6">
                            <i class="fas fa-users text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">Total Users</span>
                        <h3 class="text-3xl font-bold" id="stats-users">{{ number_format($total_users) }}</h3>
                    </div>
                </div>

                <!-- API Infrastructure Stats Header -->
                <div class="mb-4 pt-4">
                    <h2 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider font-sans">API Infrastructure Overview</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6">
                    <!-- Connected Nodes Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-pink-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-server text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-lg font-bold text-slate-800 dark:text-white leading-tight font-cute">{{ $total_nodes }}</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">Active API Nodes</span>
                        </div>
                    </div>

                    <!-- Plan Templates Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-blue-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-gem text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-lg font-bold text-slate-800 dark:text-white leading-tight font-cute">{{ $total_plans }}</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">Plan Templates</span>
                        </div>
                    </div>

                    <!-- Whitelisted IPs Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-emerald-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-network-wired text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-lg font-bold text-slate-800 dark:text-white leading-tight font-cute">{{ $total_ips }}</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">Whitelisted IPs</span>
                        </div>
                    </div>

                    <!-- Restricted Categories Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-orange-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-shield-halved text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-lg font-bold text-slate-800 dark:text-white leading-tight font-cute">{{ $total_restrictions }}</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">Restricted Tags</span>
                        </div>
                    </div>

                    <!-- Total Endpoints Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-violet-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-code-branch text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-lg font-bold text-slate-800 dark:text-white leading-tight font-cute">{{ $total_endpoints }}</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">Total Endpoints</span>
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
                    <h2 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider font-sans">Project Overview</h2>
                </div>

                <!-- Stats & Clock Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Local Clock -->
                    <div class="bg-gradient-to-br from-[#ff758c] to-[#ff7eb3] rounded-2xl p-6 shadow-lg shadow-pink-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform rotate-6">
                            <i class="fas fa-clock text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">Local Time</span>
                        <h3 class="text-3xl font-bold" id="client-time">--:--:--</h3>
                    </div>

                    <!-- Daily Requests -->
                    <div class="bg-gradient-to-br from-[#11998e] to-[#38ef7d] rounded-2xl p-6 shadow-lg shadow-emerald-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform rotate-6">
                            <i class="fas fa-chart-line text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">Daily Requests</span>
                        <h3 class="text-3xl font-bold" id="stats-daily">{{ number_format($daily_requests) }}</h3>
                    </div>

                    <!-- Total Requests -->
                    <div class="bg-gradient-to-br from-[#fc4a1a] to-[#f7b733] rounded-2xl p-6 shadow-lg shadow-orange-500/20 text-white relative overflow-hidden group">
                        <div class="absolute right-[-10px] bottom-[-20px] w-32 h-32 text-white opacity-20 transform -rotate-12">
                            <i class="fas fa-server text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">Total Requests</span>
                        <h3 class="text-3xl font-bold" id="stats-total">{{ number_format($total_requests) }}</h3>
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

            <!-- API Keys and Status Panel -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
                <!-- Left: API Key -->
                <div class="lg:col-span-2 glass-card-static p-6 md:p-8 rounded-[2rem] shadow-sm flex flex-col justify-between h-full">
                    <div>
                        <h3 class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Your API Authorization Token</h3>
                        <p class="text-xs text-slate-400 mb-6">Include this API Key header in all requests: <code class="font-bold text-violet-500 bg-slate-100 dark:bg-slate-900 px-1 py-0.5 rounded">Authorization: Bearer <span class="text-pink-500">yourkey</span></code></p>

                        <!-- Mock Key Display -->
                        <div class="flex items-center gap-4 bg-white/40 dark:bg-slate-900/40 border border-slate-200 dark:border-slate-800 p-4 rounded-2xl">
                            <div class="w-10 h-10 rounded-xl bg-violet-100 dark:bg-violet-900/20 text-violet-600 flex items-center justify-center shrink-0">
                                <i class="fas fa-key"></i>
                            </div>
                            <div class="flex-1 overflow-hidden">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wide">Developer Token</span>
                                <h4 class="text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 truncate mt-1 select-all" id="developer-token-str">ryz_dev_{{ md5(auth()->user()->email) }}</h4>
                            </div>
                            <button onclick="copyToken()" class="px-4 py-2 rounded-xl bg-pink-500 hover:bg-pink-600 text-white font-bold transition-all text-xs cursor-pointer shadow-md shadow-pink-500/10">
                                Copy Key
                            </button>
                        </div>

                        <!-- Info Alert -->
                        <div class="mt-6 p-4 rounded-2xl bg-pink-50 dark:bg-pink-950/20 border border-pink-200 dark:border-pink-900/50 text-[11px] leading-relaxed text-pink-600 dark:text-pink-400">
                            <i class="fas fa-info-circle mr-1"></i> <strong>Note:</strong> Free plans are rate-limited to 200 requests per 10 seconds. Join our WhatsApp group to request whitelisting, custom rate limits, or premium enterprise endpoints.
                        </div>
                    </div>
                </div>

                <!-- Right: Profile & Subscription Info -->
                <div class="glass-card-static p-6 md:p-8 rounded-[2rem] shadow-sm flex flex-col justify-between h-full">
                    <div>
                        <h3 class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-6">Subscription & Quotas</h3>
                        
                        <div class="space-y-4">
                            <div class="flex justify-between items-center text-xs pb-3 border-b border-slate-100 dark:border-[#202230]">
                                <span class="text-slate-500 dark:text-slate-400 flex items-center font-semibold">
                                    <i class="fas fa-gem mr-2 text-pink-500 text-xs"></i> Active Plan
                                </span>
                                <span class="px-2.5 py-0.5 rounded-lg text-[9px] font-bold bg-pink-100 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 border border-pink-200 dark:border-pink-500/30 uppercase tracking-wider">{{ $user_plan_name }}</span>
                            </div>
                            <div class="flex justify-between items-center text-xs pb-3 border-b border-slate-100 dark:border-[#202230]">
                                <span class="text-slate-500 dark:text-slate-400 flex items-center font-semibold">
                                    <i class="far fa-clock mr-2 text-violet-500 text-xs"></i> Status / Duration
                                </span>
                                <span class="font-bold text-slate-700 dark:text-slate-200">{{ $user_expired_str }}</span>
                            </div>
                            <div class="flex justify-between items-center text-xs pb-3 border-b border-slate-100 dark:border-[#202230]">
                                <span class="text-slate-500 dark:text-slate-400 flex items-center font-semibold">
                                    <i class="fas fa-network-wired mr-2 text-emerald-500 text-xs"></i> IP Whitelist Usage
                                </span>
                                <span class="font-bold text-slate-700 dark:text-slate-200">{{ $user_ip_count }} / {{ $user_max_ips }} IP(s)</span>
                            </div>
                            <div class="flex justify-between items-center text-xs pb-3 border-b border-slate-100 dark:border-[#202230]">
                                <span class="text-slate-500 dark:text-slate-400 flex items-center font-semibold">
                                    <i class="fas fa-bolt mr-2 text-amber-500 text-xs"></i> Rate Limit
                                </span>
                                <span class="font-bold text-slate-700 dark:text-slate-200">{{ number_format($user_req_min) }} reqs/m</span>
                            </div>
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-slate-500 dark:text-slate-400 flex items-center font-semibold">
                                    <i class="fas fa-chart-bar mr-2 text-blue-500 text-xs"></i> Daily Request Quota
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
        // Copy key helper (defined globally once)
        window.copyToken = function() {
            const keyEl = document.getElementById('developer-token-str');
            if (keyEl) {
                navigator.clipboard.writeText(keyEl.innerText);
                alert('API Key copied to clipboard! (ryz_dev_...)');
            }
        }

        document.addEventListener('livewire:navigated', () => {
            // 1. Cleanup old intervals
            if (window.dashIntervals) {
                window.dashIntervals.forEach(clearInterval);
            }
            window.dashIntervals = [];

            // 2. Cleanup old WebSockets
            if (window.dashWS) {
                try {
                    window.dashWS.close();
                } catch(e) {}
            }
            window.dashWS = null;

            // 3. Initialize dynamic local clock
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

            // 4. Fetch User IP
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

            // 5. Connect to WebSocket
            try {
                const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
                const wsUrl = `${protocol}//${window.location.host}`;
                window.dashWS = new WebSocket(wsUrl);

                window.dashWS.onmessage = (event) => {
                    try {
                        const data = JSON.parse(event.data);
                        // Update Stats counters
                        if (data.stats) {
                            const dailyEl = document.getElementById('stats-daily');
                            if (dailyEl) dailyEl.innerText = (data.stats.request_daily || 0).toLocaleString();

                            const totalEl = document.getElementById('stats-total');
                            if (totalEl) totalEl.innerText = (data.stats.request || 0).toLocaleString();
                        }
                    } catch(err) {
                        console.error('WebSocket message parsing error:', err);
                    }
                };

                window.dashWS.onclose = () => {
                    console.log('WS disconnected');
                };

            } catch(wsErr) {
                console.error('WS Connection failed:', wsErr);
            }
        });
    </script>
</div>
