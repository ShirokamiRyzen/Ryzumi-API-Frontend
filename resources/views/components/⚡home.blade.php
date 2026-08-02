<?php

use Livewire\Component;
use App\Models\Statistic;

new class extends Component {
    public $totalRequests;
    public $dailyRequests;
    public $totalEndpoints;

    public function mount()
    {
        $stats = Statistic::firstOrCreate([], [
            'total_requests' => 125430,
            'daily_requests' => 1204,
            'total_endpoints' => 48,
        ]);

        $this->totalRequests = $stats->total_requests;
        $this->dailyRequests = $stats->daily_requests;
        $this->totalEndpoints = $stats->total_endpoints;
    }

    public function formatStat($num)
    {
        if (!$num)
            return '0';
        if ($num >= 1000000) {
            $val = round($num / 1000000, 2);
            return $val . 'M';
        }
        if ($num >= 1000) {
            $val = round($num / 1000, 1);
            return $val . 'K';
        }
        return (string) $num;
    }

    public function refreshStats()
    {
        $stats = Statistic::first();
        if ($stats) {
            $this->totalRequests = $stats->total_requests;
            $this->dailyRequests = $stats->daily_requests;
            $this->totalEndpoints = $stats->total_endpoints;
        }
    }
};
?>

<div>

    <!-- Hero Section -->
    <div class="relative min-h-[calc(100dvh-70px)] flex items-center justify-center pt-32 pb-16 md:pt-28 md:pb-16 lg:pt-28 lg:pb-16 z-10">
        <div class="w-full max-w-7xl mx-auto px-4 md:px-6">
            <div class="flex flex-col lg:flex-row items-center gap-10 lg:gap-14">

                <!-- Text Content -->
                <div class="flex-1 text-center lg:text-left z-10 order-1 lg:order-1">
                    <!-- Tech Pill Badge (Static, no hover) -->
                    <div
                        class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg skeuo-card-static text-pink-600 dark:text-pink-300 text-[11px] font-bold mb-4 tracking-wide uppercase border border-pink-500/20 shadow-sm">
                        <span class="flex h-2 w-2 rounded-full bg-pink-500 animate-ping"></span>
                        <span class="flex h-2 w-2 rounded-full bg-pink-500 -ml-4"></span>
                        {{ __('Blazing Fast & Reliable REST API Engine') }}
                    </div>

                    <h1
                        class="text-3xl sm:text-4xl lg:text-5xl font-black mb-4 leading-[1.15] tracking-tight text-slate-900 dark:text-white font-cute">
                        {{ __('Power Up Your') }} <br>
                        <span
                            class="bg-gradient-to-r from-pink-500 via-rose-500 to-purple-600 bg-clip-text text-transparent">{{ __('Next-Gen Applications') }}</span>
                    </h1>

                    <p
                        class="text-sm sm:text-base text-slate-600 dark:text-slate-300 mb-6 leading-relaxed max-w-xl mx-auto lg:mx-0 font-medium">
                        {{ __('Access a powerful suite of RESTful tools, utilities, and integrations with a high-performance 3D architecture engineered for modern development.') }}
                    </p>

                    <div class="flex flex-wrap justify-center lg:justify-start gap-3 mb-8">
                        <a href="/docs" onclick="openGreetingPopup(event)"
                            class="h-10 px-6 rounded-lg btn-skeuo-primary font-bold shadow-md flex items-center gap-2.5 text-sm tracking-wide">
                            <i class="fas fa-book text-sm"></i> {{ __('Documentation') }}
                        </a>
                        <a href="/dashboard" onclick="openGreetingPopup(event)"
                            class="h-10 px-6 rounded-lg btn-skeuo-secondary font-bold shadow-md flex items-center gap-2.5 text-sm tracking-wide">
                            <i class="fas fa-gauge-high text-sm"></i> {{ __('Dashboard') }}
                        </a>
                    </div>

                    <!-- 3D Stat Cards (Static, no hover) -->
                    <div
                        class="grid grid-cols-3 gap-3 sm:gap-4 pt-6 border-t border-slate-200/80 dark:border-slate-800 w-full max-w-lg mx-auto lg:mx-0">
                        <div class="p-3.5 rounded-lg skeuo-card-static text-center border border-slate-200 dark:border-slate-800">
                            <h4 id="stats-total"
                                class="text-xl sm:text-3xl font-black text-pink-600 dark:text-pink-300 font-cute truncate">
                                {{ $this->formatStat($totalRequests) }}
                            </h4>
                            <p
                                class="text-[10px] sm:text-xs text-slate-700 dark:text-slate-200 font-bold uppercase tracking-wider mt-1 flex items-center justify-center gap-1">
                                <i class="fas fa-chart-line text-pink-500"></i> {{ __('Requests') }}
                            </p>
                        </div>

                        <div class="p-3.5 rounded-lg skeuo-card-static text-center border border-slate-200 dark:border-slate-800">
                            <h4 id="stats-daily"
                                class="text-xl sm:text-3xl font-black text-rose-600 dark:text-rose-300 font-cute truncate">
                                {{ $this->formatStat($dailyRequests) }}
                            </h4>
                            <p
                                class="text-[10px] sm:text-xs text-slate-700 dark:text-slate-200 font-bold uppercase tracking-wider mt-1 flex items-center justify-center gap-1">
                                <i class="fas fa-bolt text-rose-500"></i> {{ __('Daily') }}
                            </p>
                        </div>

                        <div class="p-3.5 rounded-lg skeuo-card-static text-center border border-slate-200 dark:border-slate-800">
                            <h4 id="stats-endpoints"
                                class="text-xl sm:text-3xl font-black text-purple-600 dark:text-purple-300 font-cute truncate">
                                {{ $this->formatStat($totalEndpoints) }}
                            </h4>
                            <p
                                class="text-[10px] sm:text-xs text-slate-700 dark:text-slate-200 font-bold uppercase tracking-wider mt-1 flex items-center justify-center gap-1">
                                <i class="fas fa-cubes text-purple-500"></i> {{ __('Endpoints') }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Hero Image / Mascot -->
                <div class="w-full lg:flex-1 relative z-10 flex justify-center order-2 lg:order-2 mt-8 lg:mt-0">
                    <div class="relative w-full max-w-[340px] h-[400px] lg:w-full lg:h-auto lg:max-w-xl">

                        <!-- Speech Bubble (Floating Up & Down) -->
                        <div
                            class="absolute -top-10 left-0 right-0 mx-auto w-[90%] max-w-[300px] lg:-top-4 lg:left-4 lg:right-auto lg:mx-0 bg-white dark:bg-[#1a1e2e] text-slate-800 dark:text-pink-200 border border-slate-200 dark:border-slate-800 px-4 py-2.5 rounded-lg shadow-xl font-cute text-xs md:text-sm flex items-center gap-2.5 z-30 justify-center lg:justify-start hero-float-card float-updown-1">
                            <i class="fas fa-sparkles text-pink-500 shrink-0 text-base"></i>
                            <span class="text-center lg:text-left font-bold">{{ __('Welcome back, Senpai! Ready to build?') }}</span>
                        </div>

                        <!-- 3D Overlapping Floating Squares Cluster Backdrop (Broad & Balanced Composition) -->
                        <div class="absolute inset-0 -z-10 w-full h-full pointer-events-none flex items-center justify-center">
                            <div class="relative w-full max-w-xl h-[440px] sm:h-[500px]">
                                <!-- Square 1 (Far Top Left) -->
                                <div class="absolute top-[2%] left-[2%] w-28 h-28 sm:w-36 sm:h-36 skeuo-card-static rounded-xl shadow-xl -rotate-6 opacity-80"></div>

                                <!-- Square 2 (Top Center-Left) -->
                                <div class="absolute top-[8%] left-[22%] w-36 h-36 sm:w-44 sm:h-44 skeuo-card-static rounded-2xl shadow-xl rotate-3 opacity-90"></div>

                                <!-- Square 3 (Top Far Right) -->
                                <div class="absolute top-[4%] right-[4%] w-32 h-32 sm:w-40 sm:h-40 skeuo-card-static rounded-xl shadow-lg -rotate-4 opacity-85"></div>

                                <!-- Square 4 (Center Main Backdrop) -->
                                <div class="absolute top-[20%] left-[16%] right-[14%] h-52 sm:h-64 skeuo-card-static rounded-2xl shadow-2xl rotate-1"></div>

                                <!-- Square 5 (Middle Far Left) -->
                                <div class="absolute top-[40%] left-[-4%] w-32 h-32 sm:w-40 sm:h-40 skeuo-card-static rounded-xl shadow-xl rotate-4 opacity-80"></div>

                                <!-- Square 6 (Middle Far Right) -->
                                <div class="absolute top-[36%] right-[-2%] w-36 h-36 sm:w-44 sm:h-44 skeuo-card-static rounded-2xl shadow-xl -rotate-3 opacity-85"></div>

                                <!-- Square 7 (Bottom Left) -->
                                <div class="absolute bottom-[2%] left-[10%] w-36 h-36 sm:w-44 sm:h-44 skeuo-card-static rounded-2xl shadow-xl -rotate-6 opacity-90"></div>

                                <!-- Square 8 (Bottom Far Right) -->
                                <div class="absolute bottom-[4%] right-[6%] w-32 h-32 sm:w-40 sm:h-40 skeuo-card-static rounded-xl shadow-lg rotate-5 opacity-80"></div>
                            </div>
                        </div>

                        <!-- Main Character Image (Static, no hover scale) -->
                        <img src="/assets/images/ryzumi/ryzumi_starlette_sitting.webp" alt="Ryzumi Starlette"
                            class="w-full h-full object-contain relative z-20 drop-shadow-xl"
                            onerror="this.src='https://via.placeholder.com/500x600.png?text=Ryzumi+Starlette'">

                        <!-- Floating Card 1: Status (Visible on Mobile & Desktop) -->
                        <div
                            class="absolute left-1 top-1/4 md:left-0 hero-float-card p-2 sm:p-3 rounded-lg shadow-xl z-30 float-updown-2">
                            <div class="flex items-center gap-2">
                                <div
                                    class="w-7 h-7 sm:w-8 sm:h-8 rounded-md bg-emerald-500/10 text-emerald-500 flex items-center justify-center border border-emerald-500/20 shrink-0">
                                    <i class="fas fa-heart text-[10px] sm:text-xs"></i>
                                </div>
                                <div class="text-left">
                                    <p class="text-[8px] sm:text-[9px] text-slate-400 font-bold uppercase tracking-wider">{{ __('Status') }}</p>
                                    <p class="text-[11px] sm:text-xs font-black text-slate-800 dark:text-slate-100 font-cute">
                                        {{ __('Operational') }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Floating Card 2: Speed (Visible on Mobile & Desktop) -->
                        <div
                            class="absolute right-1 bottom-1/4 md:right-0 hero-float-card p-2 sm:p-3 rounded-lg shadow-xl z-30 float-updown-3">
                            <div class="flex items-center gap-2">
                                <div
                                    class="w-7 h-7 sm:w-8 sm:h-8 rounded-md bg-pink-500/10 text-pink-500 flex items-center justify-center border border-pink-500/20 shrink-0">
                                    <i class="fas fa-bolt text-[10px] sm:text-xs"></i>
                                </div>
                                <div class="text-left">
                                    <p class="text-[8px] sm:text-[9px] text-slate-400 font-bold uppercase tracking-wider">{{ __('Speed') }}</p>
                                    <p class="text-[11px] sm:text-xs font-black text-slate-800 dark:text-slate-100 font-cute">{{ __('Lightning Fast') }}</p>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Features Grid -->
    <section id="features" class="w-full max-w-7xl mx-auto px-4 md:px-6 mt-24 lg:mt-32 relative z-10">
        <div class="text-center mb-12">
            <span
                class="px-3 py-1 rounded-md skeuo-card text-pink-500 dark:text-pink-400 font-extrabold uppercase tracking-widest text-[10px]">
                {{ __('Why Choose Us') }}
            </span>
            <h2 class="text-3xl md:text-4xl font-black text-slate-900 dark:text-white mt-3 font-cute tracking-tight">
                {{ __('Everything You Need To Build Faster') }}
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Card 1 -->
            <div class="skeuo-card p-6 rounded-lg text-left flex flex-col items-start group">
                <div
                    class="w-12 h-12 rounded-lg bg-gradient-to-br from-pink-500 to-rose-600 text-white flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-all shadow-md shadow-pink-500/20">
                    <i class="fas fa-magic text-base"></i>
                </div>
                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mb-2 font-cute">{{ __('Easy Integration') }}</h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-medium">
                    {{ __('Simple RESTful endpoints that work with any language. Drop into your codebase and start building in minutes.') }}
                </p>
            </div>

            <!-- Card 2 -->
            <div class="skeuo-card p-6 rounded-lg text-left flex flex-col items-start group">
                <div
                    class="w-12 h-12 rounded-lg bg-gradient-to-br from-rose-500 to-purple-600 text-white flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-all shadow-md shadow-rose-500/20">
                    <i class="fas fa-shield-alt text-base"></i>
                </div>
                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mb-2 font-cute">{{ __('Secure & Reliable') }}</h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-medium">
                    {{ __('Enterprise-grade security with rate limiting, IP whitelist management, and sub-second latency.') }}
                </p>
            </div>

            <!-- Card 3 -->
            <div class="skeuo-card p-6 rounded-lg text-left flex flex-col items-start group">
                <div
                    class="w-12 h-12 rounded-lg bg-gradient-to-br from-purple-500 to-indigo-600 text-white flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-all shadow-md shadow-purple-500/20">
                    <i class="fas fa-sync text-base"></i>
                </div>
                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white mb-2 font-cute">{{ __('Real-time Updates') }}</h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-medium">
                    {{ __('Data is constantly refreshed to ensure your application gets the most up-to-date responses.') }}
                </p>
            </div>
        </div>
    </section>

    <!-- New Section: Integration/Code Demo -->
    <section class="w-full max-w-7xl mx-auto px-4 md:px-6 mt-48 mb-48">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-20 items-center">
            <!-- Left: Content -->
            <div>
                <span class="text-violet-600 dark:text-violet-400 font-bold uppercase tracking-wider text-xs">{{ __('Developer Experience') }}</span>
                <h2 class="text-2xl md:text-3xl font-extrabold text-slate-800 dark:text-white leading-tight mt-2">
                    {{ __('Powerful Endpoints.') }} <br>
                    <span class="text-violet-600 dark:text-violet-400">{{ __('Simple Integration.') }}</span>
                </h2>
                <p class="text-slate-600 dark:text-slate-400 mt-6 text-lg leading-relaxed font-light">
                    {{ __('RyzumiAPI follows standard REST conventions. Our API is predictable, resource-oriented, and uses HTTP response codes to indicate API errors.') }}
                </p>

                <div class="mt-10 space-y-4">
                    <!-- Step 1 -->
                    <div
                        class="flex items-start gap-5 p-4 rounded-lg skeuo-card-static transition-all duration-300">
                        <div
                            class="w-12 h-12 rounded-lg skeuo-card-static text-pink-600 dark:text-pink-300 border border-pink-500/40 font-black text-xl flex items-center justify-center shrink-0 shadow-md">
                            01</div>
                        <div>
                            <h4 class="text-slate-900 dark:text-white font-extrabold text-lg font-cute">{{ __('Public API') }}</h4>
                            <p class="text-slate-600 dark:text-slate-300 text-sm mt-1 leading-relaxed font-medium">
                                {{ __('No Authentication required. Free for everyone.') }}</p>
                        </div>
                    </div>
                    <!-- Step 2 -->
                    <div
                        class="flex items-start gap-5 p-4 rounded-lg skeuo-card-static transition-all duration-300">
                        <div
                            class="w-12 h-12 rounded-lg skeuo-card-static text-purple-600 dark:text-purple-300 border border-purple-500/40 font-black text-xl flex items-center justify-center shrink-0 shadow-md">
                            02</div>
                        <div>
                            <h4 class="text-slate-900 dark:text-white font-extrabold text-lg font-cute">{{ __('Data Retrieval') }}</h4>
                            <p class="text-slate-600 dark:text-slate-300 text-sm mt-1 leading-relaxed font-medium">{{ __('Rich filtering, sorting, and pagination options.') }}</p>
                        </div>
                    </div>
                    <!-- Step 3 -->
                    <div
                        class="flex items-start gap-5 p-4 rounded-lg skeuo-card-static transition-all duration-300">
                        <div
                            class="w-12 h-12 rounded-lg skeuo-card-static text-indigo-600 dark:text-indigo-300 border border-indigo-500/40 font-black text-xl flex items-center justify-center shrink-0 shadow-md">
                            03</div>
                        <div>
                            <h4 class="text-slate-900 dark:text-white font-extrabold text-lg font-cute">{{ __('Real-time Information') }}</h4>
                            <p class="text-slate-600 dark:text-slate-300 text-sm mt-1 leading-relaxed font-medium">{{ __('Get notified instantly when data events occur.') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Code Terminal -->
            <div class="relative group mt-10 lg:mt-0">
                <!-- Glow effect -->
                <div
                    class="relative rounded-2xl bg-[#1a1b26] dark:bg-[#0f111a] border-4 border-white/5 dark:border-white/5 shadow-2xl overflow-hidden">
                    <!-- Terminal Header -->
                    <div
                        class="flex items-center justify-between px-4 py-2 bg-[#1e1e2e] dark:bg-[#0f111a] border-b border-white/5">
                        <div class="flex space-x-2">
                            <div class="w-3 h-3 rounded-full bg-red-500"></div>
                            <div class="w-3 h-3 rounded-full bg-yellow-500"></div>
                            <div class="w-3 h-3 rounded-full bg-green-500"></div>
                        </div>
                    </div>

                    <!-- Code Content -->
                    <div class="p-3 overflow-x-auto scrollbar-hide">
                        <pre class="font-mono text-xs leading-relaxed">
<span class="text-fuchsia-400">curl</span> <span class="text-cyan-300">-X 'GET'</span> \
  <span class="text-green-400">'https://api.ryzumi.net/api/misc/server-info'</span> \
  <span class="text-cyan-300">-H 'accept: application/json'</span>

<span class="text-slate-500">// Response 200 OK</span>
<span class="text-yellow-100">{</span>
  <span class="text-blue-300">"os"</span><span class="text-white">:</span> <span class="text-yellow-100">{</span>
    <span class="text-blue-300">"platform"</span><span class="text-white">:</span> <span class="text-green-400">"win32"</span><span class="text-white">,</span>
    <span class="text-blue-300">"release"</span><span class="text-white">:</span> <span class="text-green-400">"10.0.22631"</span><span class="text-white">,</span>
    <span class="text-blue-300">"type"</span><span class="text-white">:</span> <span class="text-green-400">"Windows_NT"</span>
  <span class="text-yellow-100">}</span><span class="text-white">,</span>
  <span class="text-blue-300">"cpu"</span><span class="text-white">:</span> <span class="text-yellow-100">{</span>
    <span class="text-blue-300">"model"</span><span class="text-white">:</span> <span class="text-green-400">"AMD Ryzen 5 7535HS with Radeon Graphics"</span><span class="text-white">,</span>
    <span class="text-blue-300">"cores"</span><span class="text-white">:</span> <span class="text-orange-400">12</span>
  <span class="text-yellow-100">}</span><span class="text-white">,</span>
  <span class="text-blue-300">"ram"</span><span class="text-white">:</span> <span class="text-yellow-100">{</span>
    <span class="text-blue-300">"totalMemory"</span><span class="text-white">:</span> <span class="text-green-400">"31.64 GB"</span><span class="text-white">,</span>
    <span class="text-blue-300">"freeMemory"</span><span class="text-white">:</span> <span class="text-green-400">"17.81 GB"</span>
  <span class="text-yellow-100">}</span><span class="text-white">,</span>
  <span class="text-blue-300">"storage"</span><span class="text-white">:</span> <span class="text-yellow-100">[</span>
    <span class="text-yellow-100">{</span>
      <span class="text-blue-300">"drive"</span><span class="text-white">:</span> <span class="text-green-400">"C:"</span><span class="text-white">,</span>
      <span class="text-blue-300">"free"</span><span class="text-white">:</span> <span class="text-green-400">"1315.16 GB"</span><span class="text-white">,</span>
      <span class="text-blue-300">"used"</span><span class="text-white">:</span> <span class="text-green-400">"655.24 GB"</span><span class="text-white">,</span>
      <span class="text-blue-300">"total"</span><span class="text-white">:</span> <span class="text-green-400">"1970.40 GB"</span>
    <span class="text-yellow-100">}</span>
  <span class="text-yellow-100">]</span>
<span class="text-yellow-100">}</span></pre>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Detailed Services Section -->
    <section class="w-full max-w-7xl mx-auto px-4 md:px-6 mt-24 mb-16 relative z-10">
        <div class="text-center mb-12">
            <span
                class="px-3 py-1 rounded-md skeuo-card text-purple-500 dark:text-purple-400 font-extrabold uppercase tracking-widest text-[10px]">
                {{ __('Our Ecosystem') }}
            </span>
            <h2 class="text-3xl md:text-4xl font-black text-slate-900 dark:text-white mt-3 font-cute tracking-tight">
                {{ __('High-Performance Features & Services') }}
            </h2>
            <p class="max-w-2xl mx-auto text-slate-600 dark:text-slate-400 text-xs font-medium leading-relaxed mt-2">
                {{ __('Engineered for maximum reliability and ultra-low latency with Cloudflare CDN, Dockerized endpoints, and isolated Node backends.') }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-16">
            <!-- Service 1 -->
            <div class="skeuo-card p-6 rounded-lg text-left flex flex-col items-start group">
                <div
                    class="w-12 h-12 rounded-lg bg-gradient-to-br from-pink-500 to-rose-600 text-white flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-all shadow-md shadow-pink-500/20">
                    <i class="fas fa-code text-base"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-2 font-cute">{{ __('Developer Friendly') }}
                </h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-medium">
                    {{ __('Easy integration design and simple schema tailored for your learning and testing workflow.') }}
                </p>
            </div>

            <!-- Service 2 -->
            <div class="skeuo-card p-6 rounded-lg text-left flex flex-col items-start group">
                <div
                    class="w-12 h-12 rounded-lg bg-gradient-to-br from-rose-500 to-purple-600 text-white flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-all shadow-md shadow-rose-500/20">
                    <i class="fas fa-sync-alt text-base"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-2 font-cute">{{ __('Fast Server & CDN') }}
                </h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-medium">
                    {{ __('Our servers use premium peering routes & Cloudflare CDN for minimal latency.') }}
                </p>
            </div>

            <!-- Service 3 -->
            <div class="skeuo-card p-6 rounded-lg text-left flex flex-col items-start group">
                <div
                    class="w-12 h-12 rounded-lg bg-gradient-to-br from-purple-500 to-indigo-600 text-white flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-all shadow-md shadow-purple-500/20">
                    <i class="fas fa-users text-base"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-2 font-cute">{{ __('Community Sandbox') }}
                </h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-medium">
                    {{ __('Designed as an open sandbox for students, developers, and hobbyists to test out REST APIs.') }}
                </p>
            </div>

            <!-- Service 4 -->
            <div class="skeuo-card p-6 rounded-lg text-left flex flex-col items-start group">
                <div
                    class="w-12 h-12 rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 text-white flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-all shadow-md shadow-indigo-500/20">
                    <i class="fas fa-bolt text-base"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-2 font-cute">{{ __('Blazing Fast API') }}</h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-medium">
                    {{ __('Super fast datacenter hosting with optimized memory caches for smooth execution.') }}
                </p>
            </div>

            <!-- Service 5 -->
            <div class="skeuo-card p-6 rounded-lg text-left flex flex-col items-start group">
                <div
                    class="w-12 h-12 rounded-lg bg-gradient-to-br from-amber-500 to-rose-600 text-white flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-all shadow-md shadow-amber-500/20">
                    <i class="fab fa-js text-base"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-2 font-cute">{{ __('Async JavaScript') }}</h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-medium">
                    {{ __('Built with modern asynchronous processing loops to handle non-blocking concurrent requests.') }}
                </p>
            </div>

            <!-- Service 6 -->
            <div class="skeuo-card p-6 rounded-lg text-left flex flex-col items-start group">
                <div
                    class="w-12 h-12 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-all shadow-md shadow-emerald-500/20">
                    <i class="fas fa-globe text-base"></i>
                </div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-2 font-cute">{{ __('Free API Access') }}</h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-medium">
                    {{ __('Access a rich catalog of endpoints completely free to kickstart your next personal side project.') }}
                </p>
            </div>
        </div>
    </section>

    <!-- Tech Stack Logos -->
    <div class="w-full max-w-7xl mx-auto px-4 md:px-6 relative z-10 mb-16">
        <div class="w-full overflow-hidden marquee-wrapper select-none skeuo-card p-4 rounded-lg">
            <div class="marquee-content flex items-center py-4">
                @php
                    $techItems = [
                        ['name' => 'PROXMOX', 'icon' => 'fas fa-server', 'hover' => 'hover:text-orange-500'],
                        ['name' => 'Swagger', 'icon' => 'fas fa-code', 'hover' => 'hover:text-green-500'],
                        ['name' => 'MongoDB', 'icon' => 'fab fa-envira', 'hover' => 'hover:text-green-600'],
                        ['name' => 'Node.js', 'icon' => 'fab fa-node', 'hover' => 'hover:text-green-500'],
                        ['name' => 'Express JS', 'icon' => 'fas fa-bolt', 'hover' => 'hover:text-yellow-500'],
                        ['name' => 'Docker', 'icon' => 'fab fa-docker', 'hover' => 'hover:text-blue-500']
                    ];
                @endphp
                @for ($g = 0; $g < 2; $g++)
                    <div class="flex gap-12 md:gap-24 items-center pr-12 md:pr-24 shrink-0">
                        @for ($i = 0; $i < 3; $i++)
                            @foreach ($techItems as $item)
                                <div
                                    class="flex items-center gap-3 text-xl md:text-2xl font-extrabold text-slate-800 dark:text-slate-200 {{ $item['hover'] }} transition-colors cursor-pointer whitespace-nowrap shrink-0">
                                    <i class="{{ $item['icon'] }}"></i> <span>{{ $item['name'] }}</span>
                                </div>
                            @endforeach
                        @endfor
                    </div>
                @endfor
            </div>
        </div>
    </div>

</div>