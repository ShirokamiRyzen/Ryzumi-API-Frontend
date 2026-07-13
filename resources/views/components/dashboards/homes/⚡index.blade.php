<?php

use Livewire\Component;
use App\Models\Statistic;
use App\Models\User;

new class extends Component
{
    public $total_requests;
    public $daily_requests;
    public $total_endpoints;
    public $total_users;
    public $cooldown = 0;

    public function mount()
    {
        $stats = Statistic::firstOrCreate([], [
            'total_requests' => 125430,
            'daily_requests' => 1204,
            'total_endpoints' => 48,
        ]);

        $this->total_requests = $stats->total_requests;
        $this->daily_requests = $stats->daily_requests;
        $this->total_endpoints = $stats->total_endpoints;
        $this->total_users = User::count();

        // Check if there is an active session cooldown
        $lastSent = session('last_verification_resend_at');
        if ($lastSent) {
            $diff = now()->diffInSeconds($lastSent);
            if ($diff < 60) {
                $this->cooldown = 60 - $diff;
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

                <!-- Infrastructure Header -->
                <div class="mb-4 pt-4">
                    <h2 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider font-sans">Infrastructure</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Endpoints Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-pink-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-code-branch text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-lg font-bold text-slate-800 dark:text-white leading-tight font-cute" id="stats-endpoints">{{ $total_endpoints }}</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">Endpoints</span>
                        </div>
                    </div>

                    <!-- Server OS Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-blue-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-laptop-code text-lg"></i>
                        </div>
                        <div class="overflow-hidden">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-white leading-tight truncate" id="server-os">Linux 6.12.95+deb13-amd64</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">Server OS</span>
                        </div>
                    </div>

                    <!-- CPU Model Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-emerald-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-microchip text-lg"></i>
                        </div>
                        <div class="overflow-hidden">
                            <h4 class="text-xs font-bold text-slate-800 dark:text-white leading-tight truncate" id="cpu-model">Intel(R) Xeon(R) CPU E5-2699A v4 @ 2.40GHz</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">Cpu Model</span>
                        </div>
                    </div>

                    <!-- RAM Usage Block -->
                    <div class="bg-white dark:bg-[#181a24] rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-transparent flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-[#202230] text-orange-500 flex items-center justify-center shrink-0">
                            <i class="fas fa-memory text-lg"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white leading-tight font-cute" id="ram-text">1.91 GB / 15.62 GB</h4>
                            <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest block mt-0.5">Ram</span>
                        </div>
                    </div>
                </div>

                <!-- Live Charts row -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 pt-4">
                    <!-- CPU Chart -->
                    <div class="bg-white dark:bg-[#181a24] rounded-3xl p-6 shadow-sm border border-slate-200 dark:border-transparent relative">
                        <div class="absolute right-4 top-4 text-[10px] font-semibold px-2 py-0.5 bg-pink-100 dark:bg-violet-900/30 text-pink-600 dark:text-pink-400 rounded-md">Live</div>
                        <h3 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-6 font-sans">CPU Usage (%)</h3>
                        <canvas id="cpuChart" height="150"></canvas>
                    </div>

                    <!-- RAM Chart -->
                    <div class="bg-white dark:bg-[#181a24] rounded-3xl p-6 shadow-sm border border-slate-200 dark:border-transparent relative">
                        <div class="absolute right-4 top-4 text-[10px] font-semibold px-2 py-0.5 bg-pink-100 dark:bg-violet-900/30 text-pink-600 dark:text-pink-400 rounded-md">Live</div>
                        <h3 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-6 font-sans">RAM Usage (%)</h3>
                        <canvas id="ramChart" height="150"></canvas>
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
                    <div class="bg-gradient-to-br from-[#ff758c] to-[#ff7eb3] rounded-2xl p-6 shadow-lg shadow-pink-500/20 text-white relative overflow-hidden">
                        <div class="absolute right-[-10px] bottom-[-20px] w-24 h-24 text-white opacity-20">
                            <i class="fas fa-clock text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">Local Time</span>
                        <h3 class="text-2xl font-bold" id="client-time">--:--:--</h3>
                    </div>

                    <!-- Daily Requests -->
                    <div class="bg-gradient-to-br from-[#11998e] to-[#38ef7d] rounded-2xl p-6 shadow-lg shadow-emerald-500/20 text-white relative overflow-hidden">
                        <div class="absolute right-[-10px] bottom-[-20px] w-24 h-24 text-white opacity-20">
                            <i class="fas fa-chart-line text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">Daily Requests</span>
                        <h3 class="text-2xl font-bold" id="stats-daily">{{ number_format($daily_requests) }}</h3>
                    </div>

                    <!-- Total Requests -->
                    <div class="bg-gradient-to-br from-[#fc4a1a] to-[#f7b733] rounded-2xl p-6 shadow-lg shadow-orange-500/20 text-white relative overflow-hidden">
                        <div class="absolute right-[-10px] bottom-[-20px] w-24 h-24 text-white opacity-20">
                            <i class="fas fa-server text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">Total Requests</span>
                        <h3 class="text-2xl font-bold" id="stats-total">{{ number_format($total_requests) }}</h3>
                    </div>

                    <!-- User IP (User version: Replaces Endpoints) -->
                    <div class="bg-gradient-to-br from-[#a18cd1] to-[#fbc2eb] rounded-2xl p-6 shadow-lg shadow-indigo-500/20 text-white relative overflow-hidden">
                        <div class="absolute right-[-10px] bottom-[-20px] w-24 h-24 text-white opacity-20">
                            <i class="fas fa-wifi text-7xl"></i>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-white/80 block mb-2">User IP</span>
                        <h3 class="text-2xl font-bold" id="user-ip">Loading...</h3>
                    </div>
                </div>
            </div>

            <!-- API Keys and Status Panel -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Left: API Key -->
                <div class="lg:col-span-2 glass-card-static p-6 md:p-8 rounded-[2rem] shadow-sm flex flex-col justify-between">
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

                <!-- Right: Profile Info -->
                <div class="glass-card-static p-6 md:p-8 rounded-[2rem] shadow-sm flex flex-col justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-6">Developer Account</h3>
                        
                        <div class="space-y-4">
                            <div class="flex justify-between items-center text-xs pb-3 border-b border-slate-100 dark:border-[#202230]">
                                <span class="text-slate-400">Account Type</span>
                                <span class="font-bold text-slate-700 dark:text-slate-200">Developer</span>
                            </div>
                            <div class="flex justify-between items-center text-xs pb-3 border-b border-slate-100 dark:border-[#202230]">
                                <span class="text-slate-400">Username</span>
                                <span class="font-bold text-slate-700 dark:text-slate-200">{{ auth()->user()->username }}</span>
                            </div>
                            <div class="flex justify-between items-center text-xs pb-3 border-b border-slate-100 dark:border-[#202230]">
                                <span class="text-slate-400">Email address</span>
                                <span class="font-bold text-slate-700 dark:text-slate-200 truncate max-w-[150px]">{{ auth()->user()->email }}</span>
                            </div>
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-slate-400">Joined Platform</span>
                                <span class="font-bold text-slate-700 dark:text-slate-200">{{ auth()->user()->created_at->format('d M Y') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Server Charts Mock Section for Users -->
            <div class="glass-card-static p-6 md:p-8 rounded-[2rem] shadow-sm">
                <h3 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-6">Live Infrastructure Load Metrics</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-white/40 dark:bg-slate-900/40 border border-slate-200 dark:border-transparent p-4 rounded-2xl relative">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wide block mb-4">CPU Usage (%)</span>
                        <canvas id="cpuChart" height="130"></canvas>
                    </div>
                    <div class="bg-white/40 dark:bg-slate-900/40 border border-slate-200 dark:border-transparent p-4 rounded-2xl relative">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wide block mb-4">RAM Utilization (%)</span>
                        <span class="absolute right-4 top-4 text-[10px] text-slate-400" id="ram-text">Loading...</span>
                        <canvas id="ramChart" height="130"></canvas>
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

            // 5. Initialize charts if elements exist
            const cpuCtx = document.getElementById('cpuChart')?.getContext('2d');
            const ramCtx = document.getElementById('ramChart')?.getContext('2d');

            if (cpuCtx && ramCtx) {
                const commonOptions = {
                    responsive: true,
                    scales: {
                        y: { beginAtZero: true, max: 100, grid: { color: 'rgba(156, 163, 175, 0.05)' } },
                        x: { grid: { display: false } }
                    },
                    plugins: { legend: { display: false } },
                    elements: { line: { tension: 0.4 }, point: { radius: 0 } }
                };

                const createGradient = (ctx, color) => {
                    const gradient = ctx.createLinearGradient(0, 0, 0, 200);
                    gradient.addColorStop(0, color.replace('1)', '0.3)'));
                    gradient.addColorStop(1, color.replace('1)', '0)'));
                    return gradient;
                };

                const cpuChart = new Chart(cpuCtx, {
                    type: 'line',
                    data: {
                        labels: Array(15).fill(''),
                        datasets: [{
                            data: Array(15).fill(0).map(() => Math.floor(Math.random() * 20) + 10),
                            borderColor: '#ec4899',
                            backgroundColor: createGradient(cpuCtx, 'rgba(236, 72, 153, 1)'),
                            fill: true,
                            borderWidth: 2
                        }]
                    },
                    options: commonOptions
                });

                const ramChart = new Chart(ramCtx, {
                    type: 'line',
                    data: {
                        labels: Array(15).fill(''),
                        datasets: [{
                            data: Array(15).fill(0).map(() => Math.floor(Math.random() * 10) + 40),
                            borderColor: '#3b82f6',
                            backgroundColor: createGradient(ramCtx, 'rgba(59, 130, 246, 1)'),
                            fill: true,
                            borderWidth: 2
                        }]
                    },
                    options: commonOptions
                });

                // 6. Connect to WebSocket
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

                                const endpointsEl = document.getElementById('stats-endpoints');
                                if (endpointsEl) endpointsEl.innerText = (data.stats.endpoint || 0).toLocaleString();
                            }

                            // Update Server metrics
                            if (data.server) {
                                const s = data.server;
                                
                                const osEl = document.getElementById('server-os');
                                if (osEl) osEl.innerText = s.os.type + ' ' + s.os.release;

                                const cpuModelEl = document.getElementById('cpu-model');
                                if (cpuModelEl) cpuModelEl.innerText = s.cpu.model;

                                const ramTextEl = document.getElementById('ram-text');
                                if (ramTextEl) ramTextEl.innerText = `${s.ram.used} / ${s.ram.total}`;

                                // Push CPU data to chart
                                cpuChart.data.datasets[0].data.shift();
                                cpuChart.data.datasets[0].data.push(s.cpu.usage);
                                cpuChart.update('none');

                                // Push RAM data to chart
                                const totalRam = parseFloat(s.ram.total);
                                const freeRam = parseFloat(s.ram.free);
                                const usedRam = totalRam - freeRam;
                                const ramUsagePercent = (usedRam / totalRam) * 100;
                                ramChart.data.datasets[0].data.shift();
                                ramChart.data.datasets[0].data.push(ramUsagePercent);
                                ramChart.update('none');
                            }
                        } catch(err) {
                            console.error('WebSocket message parsing error:', err);
                        }
                    };

                    window.dashWS.onerror = () => {
                        startMockSimulation(cpuChart, ramChart);
                    };

                    window.dashWS.onclose = () => {
                        console.log('WS disconnected, starting fallback simulation');
                        startMockSimulation(cpuChart, ramChart);
                    };

                } catch(wsErr) {
                    console.error('WS Connection failed:', wsErr);
                    startMockSimulation(cpuChart, ramChart);
                }
            }
        });

        // Fallback mockup update loop
        function startMockSimulation(cpuChart, ramChart) {
            // Check if mock simulation is already running
            if (window.dashWS && window.dashWS.readyState === WebSocket.OPEN) return;

            const simulateInterval = setInterval(() => {
                if (cpuChart && cpuChart.data) {
                    cpuChart.data.datasets[0].data.shift();
                    cpuChart.data.datasets[0].data.push(Math.floor(Math.random() * 25) + 12);
                    cpuChart.update('none');
                }
                if (ramChart && ramChart.data) {
                    ramChart.data.datasets[0].data.shift();
                    ramChart.data.datasets[0].data.push(Math.floor(Math.random() * 4) + 43);
                    ramChart.update('none');
                }
                const ramTxt = document.getElementById('ram-text');
                if (ramTxt) {
                    const total = 16.0;
                    const free = (total - (total * (Math.floor(Math.random() * 4) + 43) / 100)).toFixed(2);
                    const used = (total - free).toFixed(2);
                    ramTxt.innerText = `${used} GB / ${total.toFixed(2)} GB`;
                }
            }, 3000);
            window.dashIntervals.push(simulateInterval);
        }
    </script>
</div>
