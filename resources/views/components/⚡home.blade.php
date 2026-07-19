<?php

use Livewire\Component;
use App\Models\Statistic;

new class extends Component
{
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
        if (!$num) return '0';
        if ($num >= 1000000) {
            $val = round($num / 1000000, 2);
            return $val . 'M';
        }
        if ($num >= 1000) {
            $val = round($num / 1000, 1);
            return $val . 'K';
        }
        return (string)$num;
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
    <div class="relative min-h-screen flex items-center pt-44 pb-20 lg:pt-0 lg:pb-0">
        <div class="w-full max-w-7xl mx-auto px-4 md:px-6">
            <div class="flex flex-col lg:flex-row items-center gap-12 lg:gap-24">

                <!-- Text Content -->
                <div class="flex-1 text-center lg:text-left z-10 order-1 lg:order-1">
                    <div
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-pink-50 dark:bg-pink-950/30 border border-pink-200 dark:border-pink-900/50 text-pink-600 dark:text-pink-300 text-sm font-semibold mb-6 animate-fade-in-up">
                        <span class="flex h-2 w-2 rounded-full bg-pink-500 animate-ping"></span>
                        Blazing fast & reliable API for developers!
                    </div>

                    <h1
                        class="text-4xl lg:text-5xl font-extrabold mb-4 leading-tight tracking-tight text-violet-700 dark:text-violet-400 font-cute">
                        Power Up Your <br>
                        <span class="bg-gradient-to-r from-pink-500 via-pink-600 to-rose-500 bg-clip-text text-transparent">Applications</span>
                    </h1>

                    <p
                        class="text-base lg:text-lg text-slate-500 dark:text-slate-400 mb-8 leading-relaxed max-w-2xl mx-auto lg:mx-0">
                        Access a powerful suite of RESTful tools, utilities, and integrations with a reliable, high-performance API designed for modern development.
                    </p>

                    <div class="flex flex-wrap justify-center lg:justify-start gap-4">
                        <a href="/docs" onclick="openGreetingPopup(event)"
                            class="px-8 py-3.5 rounded-full bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-bold shadow-lg shadow-pink-500/20 hover:shadow-pink-500/40 hover:-translate-y-1 transition-all duration-300 flex items-center gap-3 btn-cute">
                            <i class="fas fa-book"></i> Documentation
                        </a>
                        <a href="/dashboard" onclick="openGreetingPopup(event)"
                            class="px-8 py-3.5 rounded-full bg-white dark:bg-slate-800 border-2 border-pink-200 dark:border-pink-900/60 text-pink-600 dark:text-pink-300 font-bold shadow-md hover:bg-pink-50 dark:hover:bg-pink-950/30 hover:-translate-y-1 transition-all duration-300 flex items-center gap-3 btn-cute">
                            <i class="fas fa-play"></i> Dashboard
                        </a>
                    </div>

                    <!-- Stats -->
                    <div
                        class="mt-8 flex flex-row items-center justify-between sm:justify-center lg:justify-start gap-2.5 sm:gap-6 pt-8 border-t border-slate-200/60 dark:border-slate-700 w-full sm:w-auto">
                        <div class="flex-1 min-w-0 text-center px-2 sm:px-4 py-3 rounded-2xl bg-white/50 dark:bg-slate-800/40 border border-pink-100 dark:border-pink-950/40 shadow-sm hover:scale-105 transition-transform duration-300">
                            <h4 id="stats-total" class="text-xl sm:text-2xl font-bold text-pink-500 dark:text-pink-400 font-cute truncate">
                                {{ $this->formatStat($totalRequests) }}
                            </h4>
                            <p class="text-[10px] sm:text-xs text-slate-500 dark:text-slate-400 font-medium mt-1"><i class="fas fa-chart-line text-[9px] sm:text-[10px] text-pink-400 mr-0.5"></i> Total Requests</p>
                        </div>
                        <div class="hidden sm:block w-px h-12 bg-slate-200 dark:bg-slate-700"></div>
                        <div class="flex-1 min-w-0 text-center px-2 sm:px-4 py-3 rounded-2xl bg-white/50 dark:bg-slate-800/40 border border-rose-100 dark:border-rose-950/40 shadow-sm hover:scale-105 transition-transform duration-300">
                            <h4 id="stats-daily" class="text-xl sm:text-2xl font-bold text-rose-500 dark:text-rose-400 font-cute truncate">
                                {{ $this->formatStat($dailyRequests) }}
                            </h4>
                            <p class="text-[10px] sm:text-xs text-slate-500 dark:text-slate-400 font-medium mt-1"><i class="fas fa-heart text-[9px] sm:text-[10px] text-rose-400 mr-0.5"></i> Daily Requests</p>
                        </div>
                        <div class="hidden sm:block w-px h-12 bg-slate-200 dark:bg-slate-700"></div>
                        <div class="flex-1 min-w-0 text-center px-2 sm:px-4 py-3 rounded-2xl bg-white/50 dark:bg-slate-800/40 border border-violet-100 dark:border-violet-950/40 shadow-sm hover:scale-105 transition-transform duration-300">
                            <h4 id="stats-endpoints" class="text-xl sm:text-2xl font-bold text-violet-500 dark:text-violet-400 font-cute truncate">
                                {{ $this->formatStat($totalEndpoints) }}
                            </h4>
                            <p class="text-[10px] sm:text-xs text-slate-500 dark:text-slate-400 font-medium mt-1"><i class="fas fa-code text-[9px] sm:text-[10px] text-violet-400 mr-0.5"></i> Total Endpoints</p>
                        </div>
                    </div>
                </div>

                <!-- Hero Image / Mascot -->
                <div
                    class="w-full lg:flex-1 relative z-10 flex justify-center order-2 lg:order-2 mt-28 lg:mt-0">
                    <!-- Stable Container for Mobile -->
                    <div class="relative w-full max-w-[320px] h-[380px] lg:w-full lg:h-auto lg:max-w-xl">

                        <!-- Cute Speech Bubble -->
                        <div class="absolute -top-14 left-0 right-0 mx-auto w-[90%] max-w-[300px] lg:-top-6 lg:left-0 lg:right-auto lg:mx-0 lg:w-auto lg:max-w-none bg-white dark:bg-slate-800 text-slate-800 dark:text-pink-200 border-2 border-pink-300 dark:border-pink-500/50 px-4 py-2.5 rounded-2xl shadow-lg font-cute text-xs md:text-sm animate-bubble-bounce flex items-center gap-2 z-30 justify-center lg:justify-start">
                            <i class="fas fa-sparkles text-pink-400 shrink-0"></i>
                            <span class="text-center lg:text-left leading-tight">Welcome back, Senpai! Ready to build?</span>
                        </div>

                        <!-- Various lively floating shapes -->
                        <div class="absolute inset-0 -z-10 w-full h-full pointer-events-none">
                            <!-- Big soft diamond behind -->
                            <div
                                class="absolute top-[15%] left-[20%] w-[60%] h-[60%] bg-pink-50 dark:bg-purple-950/40 rounded-[2.5rem] md:rounded-[3.5rem] rotate-12 border-4 border-white dark:border-slate-700 shadow-xl">
                            </div>
                            <div
                                class="absolute top-[25%] left-[15%] w-[60%] h-[60%] bg-rose-50/80 dark:bg-slate-800/80 rounded-full -rotate-12 border-4 border-dashed border-rose-200 dark:border-slate-600 opacity-80">
                            </div>

                            <!-- Small floating fuchsia circle -->
                            <div class="absolute top-[5%] right-[20%] w-8 h-8 md:w-12 md:h-12 bg-pink-400 rounded-full shadow-lg animate-bounce"
                                style="animation-duration: 4s;"></div>

                            <!-- Small floating violet cross/plus -->
                            <div class="absolute bottom-[25%] left-[5%] w-8 h-8 flex items-center justify-center animate-spin z-10"
                                style="animation-duration: 8s;">
                                <div class="absolute w-2.5 h-full bg-pink-500 rounded-full shadow-sm">
                                </div>
                                <div class="absolute w-full h-2.5 bg-pink-500 rounded-full shadow-sm">
                                </div>
                            </div>

                            <!-- Small floating dot cluster -->
                            <div class="absolute top-[50%] right-0 w-8 h-8 grid grid-cols-2 gap-1.5 animate-pulse"
                                style="animation-duration: 3s;">
                                <div class="bg-pink-400 rounded-full w-full h-full"></div>
                                <div class="bg-yellow-400 rounded-full w-full h-full"></div>
                                <div class="bg-cyan-400 rounded-full w-full h-full"></div>
                                <div class="bg-rose-400 rounded-full w-full h-full"></div>
                            </div>

                            <!-- Extra floating triangle -->
                            <div class="absolute top-[40%] left-[5%] w-0 h-0 border-l-[15px] border-l-transparent border-t-[25px] border-t-yellow-300 border-r-[15px] border-r-transparent rotate-45 animate-bounce z-10"
                                style="animation-duration: 5s;"></div>
                        </div>

                        <!-- Main Character Image -->
                        <img src="/assets/images/ryzumi/ryzumi_starlette_sitting.webp"
                            alt="Ryzumi Starlette"
                            class="w-full h-full object-contain relative z-20 drop-shadow-2xl"
                            onerror="this.src='https://via.placeholder.com/500x600.png?text=Ryzumi+Starlette'">

                        <!-- Floating Card 1: Status -->
                        <div class="hidden md:block absolute md:-left-4 md:top-1/4 bg-white dark:bg-slate-800 border-2 border-pink-200 dark:border-pink-800/60 p-3 rounded-2xl shadow-lg animate-bounce z-30"
                            style="animation-duration: 4s;">
                            <div class="flex items-center gap-2">
                                <div
                                    class="w-8 h-8 rounded-full bg-pink-100 dark:bg-pink-900/40 text-pink-500 dark:text-pink-300 flex items-center justify-center">
                                    <i class="fas fa-heart text-xs"></i>
                                </div>
                                <div class="text-left">
                                    <p class="text-[9px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider">Status</p>
                                    <p class="text-xs font-bold text-slate-700 dark:text-slate-200 font-cute">Operational</p>
                                </div>
                            </div>
                        </div>

                        <!-- Floating Card 2: Speed -->
                        <div class="hidden md:block absolute md:-right-4 md:bottom-1/4 bg-white dark:bg-slate-800 border-2 border-violet-200 dark:border-purple-800 p-3 rounded-2xl shadow-lg animate-bounce z-30"
                            style="animation-duration: 5s;">
                            <div class="flex items-center gap-2">
                                <div
                                    class="w-8 h-8 rounded-full bg-violet-100 dark:bg-violet-900/40 text-violet-500 dark:text-violet-300 flex items-center justify-center">
                                    <i class="fas fa-bolt text-xs"></i>
                                </div>
                                <div class="text-left">
                                    <p class="text-[9px] text-slate-400 dark:text-slate-500 font-semibold uppercase tracking-wider">Speed</p>
                                    <p class="text-xs font-bold text-slate-700 dark:text-slate-200 font-cute">Lightning Fast</p>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Features Grid -->
    <section id="features" class="w-full max-w-7xl mx-auto px-4 md:px-6 mt-24">
        <div class="text-center mb-16">
            <span
                class="text-pink-500 dark:text-pink-400 font-bold uppercase tracking-wider text-xs font-cute">Why Choose Us</span>
            <h2 class="text-3xl md:text-4xl font-extrabold text-slate-800 dark:text-white mt-2 font-cute">
                Everything You Need</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Card 1 -->
            <div
                class="glass-card p-8 rounded-[2rem] text-center flex flex-col items-center group">
                <div
                    class="w-14 h-14 rounded-2xl bg-pink-50 dark:bg-pink-900/40 text-pink-500 dark:text-pink-300 flex items-center justify-center text-2xl mb-6 group-hover:scale-110 group-hover:bg-gradient-to-br group-hover:from-pink-400 group-hover:to-pink-600 group-hover:text-white transition-all duration-300 shadow-md shadow-pink-500/10">
                    <i class="fas fa-magic"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-800 dark:text-white mb-3 font-cute">Easy Integration</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Simple RESTful endpoints that work with any language. Drop into your project and start building in minutes.
                </p>
            </div>

            <!-- Card 2 -->
            <div
                class="glass-card p-8 rounded-[2rem] text-center flex flex-col items-center group">
                <div
                    class="w-14 h-14 rounded-2xl bg-rose-50 dark:bg-rose-900/40 text-rose-500 dark:text-rose-300 flex items-center justify-center text-2xl mb-6 group-hover:scale-110 group-hover:bg-gradient-to-br group-hover:from-rose-500 group-hover:to-rose-700 group-hover:text-white transition-all duration-300 shadow-md shadow-rose-500/10">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-800 dark:text-white mb-3 font-cute">Secure & Reliable</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Enterprise-grade security with rate limiting and API key management to keep your data safe.
                </p>
            </div>

            <!-- Card 3 -->
            <div
                class="glass-card p-8 rounded-[2rem] text-center flex flex-col items-center group">
                <div
                    class="w-14 h-14 rounded-2xl bg-violet-50 dark:bg-violet-900/40 text-violet-500 dark:text-violet-300 flex items-center justify-center text-2xl mb-6 group-hover:scale-110 group-hover:bg-gradient-to-br group-hover:from-violet-500 group-hover:to-violet-700 group-hover:text-white transition-all duration-300 shadow-md shadow-violet-500/10">
                    <i class="fas fa-sync"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-800 dark:text-white mb-3 font-cute">Real-time Updates</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Data is constantly updated to ensure you have the latest information for your applications.
                </p>
            </div>
        </div>
    </section>

    <!-- New Section: Integration/Code Demo -->
    <section class="w-full max-w-7xl mx-auto px-4 md:px-6 mt-48 mb-48">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-20 items-center">
            <!-- Left: Content -->
            <div>
                <span
                    class="text-violet-600 dark:text-violet-400 font-bold uppercase tracking-wider text-xs">Developer Experience</span>
                <h2
                    class="text-2xl md:text-3xl font-extrabold text-slate-800 dark:text-white leading-tight mt-2">
                    Powerful Endpoints. <br>
                    <span class="text-violet-600 dark:text-violet-400">Simple Integration.</span>
                </h2>
                <p class="text-slate-600 dark:text-slate-400 mt-6 text-lg leading-relaxed font-light">
                    RyzumiAPI follows standard REST conventions. Our API is predictable, resource-oriented,
                    and uses HTTP response codes to indicate API errors.
                </p>

                <div class="mt-10 space-y-4">
                    <!-- Step 1 -->
                    <div
                        class="flex items-start gap-5 p-4 rounded-3xl hover:bg-white dark:hover:bg-slate-800/50 transition-all duration-300 border border-transparent hover:border-violet-100 dark:hover:border-violet-500/20 group">
                        <div
                            class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-900/30 text-violet-600 dark:text-violet-300 flex items-center justify-center font-bold text-xl shrink-0 group-hover:scale-110 group-hover:bg-violet-600 group-hover:text-white transition-all duration-300">
                            01</div>
                        <div>
                            <h4 class="text-slate-800 dark:text-white font-bold text-lg">Public API</h4>
                            <p class="text-slate-500 dark:text-slate-400 text-sm mt-1 leading-relaxed">
                                No Authentication required. Free for everyone.</p>
                        </div>
                    </div>
                    <!-- Step 2 -->
                    <div
                        class="flex items-start gap-5 p-4 rounded-3xl hover:bg-white dark:hover:bg-slate-800/50 transition-all duration-300 border border-transparent hover:border-violet-100 dark:hover:border-violet-500/20 group">
                        <div
                            class="w-12 h-12 rounded-2xl bg-fuchsia-50 dark:bg-fuchsia-900/30 text-fuchsia-600 dark:text-fuchsia-300 flex items-center justify-center font-bold text-xl shrink-0 group-hover:scale-110 group-hover:bg-fuchsia-600 group-hover:text-white transition-all duration-300">
                            02</div>
                        <div>
                            <h4 class="text-slate-800 dark:text-white font-bold text-lg">Data Retrieval</h4>
                            <p class="text-slate-500 dark:text-slate-400 text-sm mt-1 leading-relaxed">Rich
                                filtering, sorting, and pagination options.</p>
                        </div>
                    </div>
                    <!-- Step 3 -->
                    <div
                        class="flex items-start gap-5 p-4 rounded-3xl hover:bg-white dark:hover:bg-slate-800/50 transition-all duration-300 border border-transparent hover:border-violet-100 dark:hover:border-violet-500/20 group">
                        <div
                            class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-300 flex items-center justify-center font-bold text-xl shrink-0 group-hover:scale-110 group-hover:bg-indigo-600 group-hover:text-white transition-all duration-300">
                            03</div>
                        <div>
                            <h4 class="text-slate-800 dark:text-white font-bold text-lg">Real-time Information</h4>
                            <p class="text-slate-500 dark:text-slate-400 text-sm mt-1 leading-relaxed">Get
                                notified instantly when data events occur.</p>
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
    <section class="w-full max-w-7xl mx-auto px-4 md:px-6 mt-32 mb-20">
        <div class="text-center mb-16">
            <span
                class="text-violet-600 dark:text-violet-400 font-bold uppercase tracking-wider text-xs">Our Services</span>
            <h2 class="text-2xl md:text-3xl font-extrabold text-slate-800 dark:text-white mt-1">Amazing Services & Features</h2>
            <p class="max-w-2xl mx-auto text-slate-500 dark:text-slate-400 text-sm leading-relaxed mt-4">
                We provide extraordinary services for all your API needs. From modern utilities to secure endpoints, we've got you covered.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-20">
            <!-- Service 1: Purple -->
            <div
                class="bg-white dark:bg-slate-800 shadow-sm border border-slate-200 dark:border-slate-700 hover:border-violet-300 dark:hover:border-violet-500/50 transition-all duration-300 hover:shadow-lg p-6 rounded-3xl text-center flex flex-col items-center group ring-1 ring-transparent hover:ring-violet-100 dark:hover:ring-violet-900/30">
                <div
                    class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-900/30 text-violet-600 dark:text-violet-300 flex items-center justify-center text-xl mb-4 group-hover:scale-110 group-hover:bg-violet-600 group-hover:text-white transition-all duration-300">
                    <i class="fas fa-code"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-2">Developer Friendly</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Easy integration design and simple schema tailored for your learning and testing workflow.
                </p>
            </div>

            <!-- Service 2: Pink -->
            <div
                class="bg-white dark:bg-slate-800 shadow-sm border border-slate-200 dark:border-slate-700 hover:border-violet-300 dark:hover:border-violet-500/50 transition-all duration-300 hover:shadow-lg p-6 rounded-3xl text-center flex flex-col items-center group ring-1 ring-transparent hover:ring-violet-100 dark:hover:ring-violet-900/30">
                <div
                    class="w-12 h-12 rounded-2xl bg-pink-50 dark:bg-pink-900/30 text-pink-600 dark:text-pink-300 flex items-center justify-center text-xl mb-4 group-hover:scale-110 group-hover:bg-pink-600 group-hover:text-white transition-all duration-300">
                    <i class="fas fa-sync-alt"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-2">Fast Server & CDN</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Our server use premium peering route & Cloudflare CDN for low latency.
                </p>
            </div>

            <!-- Service 3: Indigo -->
            <div
                class="bg-white dark:bg-slate-800 shadow-sm border border-slate-200 dark:border-slate-700 hover:border-violet-300 dark:hover:border-violet-500/50 transition-all duration-300 hover:shadow-lg p-6 rounded-3xl text-center flex flex-col items-center group ring-1 ring-transparent hover:ring-violet-100 dark:hover:ring-violet-900/30">
                <div
                    class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-300 flex items-center justify-center text-xl mb-4 group-hover:scale-110 group-hover:bg-indigo-600 group-hover:text-white transition-all duration-300">
                    <i class="fas fa-users"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-2">Community Sandbox</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Designed as an open sandbox for students, developers, and hobbyists to test out REST APIs.
                </p>
            </div>

            <!-- Service 4: Purple -->
            <div
                class="bg-white dark:bg-slate-800 shadow-sm border border-slate-200 dark:border-slate-700 hover:border-violet-300 dark:hover:border-violet-500/50 transition-all duration-300 hover:shadow-lg p-6 rounded-3xl text-center flex flex-col items-center group ring-1 ring-transparent hover:ring-violet-100 dark:hover:ring-violet-900/30">
                <div
                    class="w-12 h-12 rounded-2xl bg-violet-50 dark:bg-violet-900/30 text-violet-600 dark:text-violet-300 flex items-center justify-center text-xl mb-4 group-hover:scale-110 group-hover:bg-violet-600 group-hover:text-white transition-all duration-300">
                    <i class="fas fa-bolt"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-2">Blazing Fast API</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Super fast datacenter hosting for smooth user experience.
                </p>
            </div>

            <!-- Service 5: Rose -->
            <div
                class="bg-white dark:bg-slate-800 shadow-sm border border-slate-200 dark:border-slate-700 hover:border-violet-300 dark:hover:border-violet-500/50 transition-all duration-300 hover:shadow-lg p-6 rounded-3xl text-center flex flex-col items-center group ring-1 ring-transparent hover:ring-violet-100 dark:hover:ring-violet-900/30">
                <div
                    class="w-12 h-12 rounded-2xl bg-rose-50 dark:bg-rose-900/30 text-rose-600 dark:text-rose-300 flex items-center justify-center text-xl mb-4 group-hover:scale-110 group-hover:bg-rose-600 group-hover:text-white transition-all duration-300">
                    <i class="fab fa-js"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-2">Async JavaScript</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    We use JavaScript with asyncronous process for blazing fast speed.
                </p>
            </div>

            <!-- Service 6: Indigo -->
            <div
                class="bg-white dark:bg-slate-800 shadow-sm border border-slate-200 dark:border-slate-700 hover:border-violet-300 dark:hover:border-violet-500/50 transition-all duration-300 hover:shadow-lg p-6 rounded-3xl text-center flex flex-col items-center group ring-1 ring-transparent hover:ring-violet-100 dark:hover:ring-violet-900/30">
                <div
                    class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-300 flex items-center justify-center text-xl mb-4 group-hover:scale-110 group-hover:bg-indigo-600 group-hover:text-white transition-all duration-300">
                    <i class="fas fa-globe"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-2">Free API Access</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    Access a rich catalog of endpoints completely free to kickstart your next personal side project.
                </p>
            </div>
        </div>
    </section>

    <!-- Tech Stack Logos -->
    <div class="w-full max-w-7xl mx-auto px-4 md:px-6">
        <div
            class="w-full overflow-hidden marquee-wrapper mt-12 mb-8 select-none rounded-[2.5rem] bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700">
            <div class="marquee-content flex items-center py-8">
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
                                    class="flex items-center gap-4 text-3xl md:text-3xl font-extrabold text-black dark:text-white {{ $item['hover'] }} transition-colors cursor-pointer whitespace-nowrap shrink-0">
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