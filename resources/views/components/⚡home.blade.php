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

<div class="w-full">

    <!-- Hero Section (Full viewport, Dot Matrix + Cursor Spotlight scoped here only) -->
    <section class="relative min-h-screen flex items-center border-b border-border bg-muted overflow-hidden"
        x-data="{
            spotVisible: false,
            spotX: -999,
            spotY: -999,
            onMove(e) {
                if (e.pointerType === 'touch') return;
                const rect = this.$el.getBoundingClientRect();
                this.spotX = e.clientX - rect.left;
                this.spotY = e.clientY - rect.top;
                this.spotVisible = true;
            }
        }"
        @pointermove.passive="onMove($event)"
        @pointerleave="spotVisible = false">
        <div aria-hidden="true" class="absolute inset-0 z-0 pointer-events-none bg-grid-subtle"></div>
        <div aria-hidden="true"
            class="absolute inset-0 z-0 pointer-events-none dot-cursor-spotlight"
            :style="`--mouse-x: ${spotX}px; --mouse-y: ${spotY}px; opacity: ${spotVisible ? 1 : 0};`"></div>

        <div class="relative z-10 w-full max-w-7xl mx-auto px-4 md:px-6 py-24 lg:py-28">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-center">

                <!-- Left: Editorial Copy & Metrics -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-2 rounded-full border border-border bg-background px-3 py-1 text-xs font-medium text-muted-foreground">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        <span>{{ __('Blazing Fast & Reliable REST API Engine') }}</span>
                    </div>

                    <h1 class="text-4xl sm:text-5xl lg:text-[3.5rem] font-semibold tracking-tight text-foreground leading-[1.08]">
                        {{ __('Power Up Your') }}
                        <span class="block text-muted-foreground">{{ __('Next-Gen Applications') }}</span>
                    </h1>

                    <p class="text-base sm:text-lg text-muted-foreground leading-relaxed max-w-xl">
                        {{ __('Access a powerful suite of RESTful tools, utilities, and integrations with a high-performance architecture engineered for modern development.') }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="/docs" onclick="openGreetingPopup(event)"
                            class="h-10 px-5 rounded-md bg-primary text-primary-foreground hover:opacity-90 font-medium text-sm inline-flex items-center gap-2 transition-opacity">
                            <i class="fas fa-book text-xs"></i>
                            <span>{{ __('Documentation') }}</span>
                        </a>
                        <a href="/dashboard" onclick="openGreetingPopup(event)"
                            class="h-10 px-5 rounded-md border border-border bg-background hover:bg-accent text-foreground font-medium text-sm inline-flex items-center gap-2 transition-colors">
                            <i class="fas fa-gauge-high text-xs text-muted-foreground"></i>
                            <span>{{ __('Dashboard') }}</span>
                        </a>
                    </div>

                    <!-- Hairline Metrics Strip -->
                    <div class="grid grid-cols-3 gap-6 pt-8 mt-4 border-t border-border max-w-lg">
                        <div>
                            <p id="stats-total" class="text-2xl sm:text-3xl font-semibold tracking-tight font-mono tabular-nums text-foreground">
                                {{ $this->formatStat($totalRequests) }}
                            </p>
                            <p class="text-xs text-muted-foreground mt-1">
                                {{ __('Requests') }}
                            </p>
                        </div>

                        <div class="border-l border-border pl-6">
                            <p id="stats-daily" class="text-2xl sm:text-3xl font-semibold tracking-tight font-mono tabular-nums text-foreground">
                                {{ $this->formatStat($dailyRequests) }}
                            </p>
                            <p class="text-xs text-muted-foreground mt-1">
                                {{ __('Daily') }}
                            </p>
                        </div>

                        <div class="border-l border-border pl-6">
                            <p id="stats-endpoints" class="text-2xl sm:text-3xl font-semibold tracking-tight font-mono tabular-nums text-foreground">
                                {{ $this->formatStat($totalEndpoints) }}
                            </p>
                            <p class="text-xs text-muted-foreground mt-1">
                                {{ __('Endpoints') }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Right: Clean Framed Showcase -->
                <div class="lg:col-span-5">
                    <div class="rounded-lg border border-border bg-card overflow-hidden shadow-xs">
                        <!-- Card Header Bar -->
                        <div class="flex items-center justify-between px-4 py-2.5 border-b border-border bg-muted/40">
                            <div class="flex items-center gap-2 text-xs font-mono text-muted-foreground">
                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                <span>api.ryzumi.net</span>
                            </div>
                            <span class="text-[11px] font-mono px-2 py-0.5 rounded border border-border bg-background text-foreground">
                                {{ __('Operational') }}
                            </span>
                        </div>

                        <!-- Mascot Visual -->
                        <div class="p-6 sm:p-8 flex items-center justify-center bg-muted/20">
                            <img src="/assets/images/ryzumi/ryzumi_starlette_sitting.webp" alt="Ryzumi Starlette"
                                class="w-full max-w-[300px] h-[300px] sm:h-[340px] object-contain"
                                onerror="this.src='https://via.placeholder.com/500x600.png?text=Ryzumi+Starlette'">
                        </div>

                        <!-- Card Footer Metadata -->
                        <div class="grid grid-cols-2 divide-x divide-border border-t border-border bg-card text-xs">
                            <div class="px-4 py-3">
                                <p class="text-muted-foreground">{{ __('Status') }}</p>
                                <p class="font-medium text-foreground mt-0.5 flex items-center gap-1.5">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    {{ __('Operational') }}
                                </p>
                            </div>
                            <div class="px-4 py-3">
                                <p class="text-muted-foreground">{{ __('Speed') }}</p>
                                <p class="font-medium text-foreground mt-0.5">{{ __('Lightning Fast') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- Core Capabilities -->
    <section id="features" class="w-full max-w-7xl mx-auto px-4 md:px-6 py-20 lg:py-24">
        <div class="max-w-2xl mb-12">
            <p class="text-xs font-mono uppercase tracking-wider text-muted-foreground mb-2">
                {{ __('Why Choose Us') }}
            </p>
            <h2 class="text-2xl sm:text-3xl font-semibold tracking-tight text-foreground">
                {{ __('Everything You Need To Build Faster') }}
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="rounded-lg border border-border bg-card p-6 space-y-3">
                <div class="w-9 h-9 rounded-md border border-border bg-muted/60 text-foreground flex items-center justify-center">
                    <i class="fas fa-magic text-sm"></i>
                </div>
                <h3 class="text-base font-semibold tracking-tight text-foreground">{{ __('Easy Integration') }}</h3>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('Simple RESTful endpoints that work with any language. Drop into your codebase and start building in minutes.') }}
                </p>
            </div>

            <div class="rounded-lg border border-border bg-card p-6 space-y-3">
                <div class="w-9 h-9 rounded-md border border-border bg-muted/60 text-foreground flex items-center justify-center">
                    <i class="fas fa-shield-alt text-sm"></i>
                </div>
                <h3 class="text-base font-semibold tracking-tight text-foreground">{{ __('Secure & Reliable') }}</h3>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('Enterprise-grade security with rate limiting, IP whitelist management, and sub-second latency.') }}
                </p>
            </div>

            <div class="rounded-lg border border-border bg-card p-6 space-y-3">
                <div class="w-9 h-9 rounded-md border border-border bg-muted/60 text-foreground flex items-center justify-center">
                    <i class="fas fa-sync text-sm"></i>
                </div>
                <h3 class="text-base font-semibold tracking-tight text-foreground">{{ __('Real-time Updates') }}</h3>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('Data is constantly refreshed to ensure your application gets the most up-to-date responses.') }}
                </p>
            </div>
        </div>
    </section>

    <!-- Developer Experience / Code Demo -->
    <section class="border-y border-border bg-muted/20">
        <div class="w-full max-w-7xl mx-auto px-4 md:px-6 py-20 lg:py-24">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-center">

                <!-- Left: Explanation & Steps -->
                <div class="lg:col-span-5 space-y-6">
                    <div>
                        <p class="text-xs font-mono uppercase tracking-wider text-muted-foreground mb-2">
                            {{ __('Developer Experience') }}
                        </p>
                        <h2 class="text-2xl sm:text-3xl font-semibold tracking-tight text-foreground leading-tight">
                            {{ __('Powerful Endpoints.') }}
                            <span class="block text-muted-foreground">{{ __('Simple Integration.') }}</span>
                        </h2>
                        <p class="text-sm sm:text-base text-muted-foreground mt-4 leading-relaxed">
                            {{ __('RyzumiAPI follows standard REST conventions. Our API is predictable, resource-oriented, and uses HTTP response codes to indicate API errors.') }}
                        </p>
                    </div>

                    <div class="divide-y divide-border border-y border-border">
                        <div class="py-4 flex items-start gap-4">
                            <span class="font-mono text-xs text-muted-foreground pt-0.5 shrink-0">01</span>
                            <div>
                                <h4 class="text-sm font-semibold text-foreground">{{ __('Public API') }}</h4>
                                <p class="text-sm text-muted-foreground mt-0.5">
                                    {{ __('No Authentication required. Free for everyone.') }}
                                </p>
                            </div>
                        </div>

                        <div class="py-4 flex items-start gap-4">
                            <span class="font-mono text-xs text-muted-foreground pt-0.5 shrink-0">02</span>
                            <div>
                                <h4 class="text-sm font-semibold text-foreground">{{ __('Data Retrieval') }}</h4>
                                <p class="text-sm text-muted-foreground mt-0.5">
                                    {{ __('Rich filtering, sorting, and pagination options.') }}
                                </p>
                            </div>
                        </div>

                        <div class="py-4 flex items-start gap-4">
                            <span class="font-mono text-xs text-muted-foreground pt-0.5 shrink-0">03</span>
                            <div>
                                <h4 class="text-sm font-semibold text-foreground">{{ __('Real-time Information') }}</h4>
                                <p class="text-sm text-muted-foreground mt-0.5">
                                    {{ __('Get notified instantly when data events occur.') }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Crisp Code Block -->
                <div class="lg:col-span-7">
                    <div class="rounded-lg border border-zinc-800 bg-zinc-950 text-zinc-100 overflow-hidden shadow-sm">
                        <div class="flex items-center justify-between px-4 py-2.5 bg-zinc-900/80 border-b border-zinc-800">
                            <div class="flex items-center gap-2 font-mono text-xs">
                                <span class="px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-400 font-semibold text-[11px]">GET</span>
                                <span class="text-zinc-300">/api/misc/server-info</span>
                            </div>
                            <span class="font-mono text-[11px] text-zinc-400">200 OK · JSON</span>
                        </div>

                        <div class="p-4 sm:p-5 overflow-x-auto custom-scrollbar">
                            <pre class="font-mono text-xs leading-relaxed text-zinc-200"><span class="text-zinc-400">$</span> curl -X GET \
  <span class="text-emerald-400">'https://api.ryzumi.net/api/misc/server-info'</span> \
  -H <span class="text-sky-300">'accept: application/json'</span>

<span class="text-zinc-500">// Response 200 OK</span>
{
  <span class="text-sky-300">"os"</span>: {
    <span class="text-sky-300">"platform"</span>: <span class="text-emerald-400">"win32"</span>,
    <span class="text-sky-300">"release"</span>: <span class="text-emerald-400">"10.0.22631"</span>,
    <span class="text-sky-300">"type"</span>: <span class="text-emerald-400">"Windows_NT"</span>
  },
  <span class="text-sky-300">"cpu"</span>: {
    <span class="text-sky-300">"model"</span>: <span class="text-emerald-400">"AMD Ryzen 5 7535HS with Radeon Graphics"</span>,
    <span class="text-sky-300">"cores"</span>: <span class="text-amber-300">12</span>
  },
  <span class="text-sky-300">"ram"</span>: {
    <span class="text-sky-300">"totalMemory"</span>: <span class="text-emerald-400">"31.64 GB"</span>,
    <span class="text-sky-300">"freeMemory"</span>: <span class="text-emerald-400">"17.81 GB"</span>
  },
  <span class="text-sky-300">"storage"</span>: [
    {
      <span class="text-sky-300">"drive"</span>: <span class="text-emerald-400">"C:"</span>,
      <span class="text-sky-300">"free"</span>: <span class="text-emerald-400">"1315.16 GB"</span>,
      <span class="text-sky-300">"used"</span>: <span class="text-emerald-400">"655.24 GB"</span>,
      <span class="text-sky-300">"total"</span>: <span class="text-emerald-400">"1970.40 GB"</span>
    }
  ]
}</pre>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- Ecosystem Bento Grid (1px Hairline Dividers) -->
    <section class="w-full max-w-7xl mx-auto px-4 md:px-6 py-20 lg:py-24">
        <div class="max-w-2xl mb-12">
            <p class="text-xs font-mono uppercase tracking-wider text-muted-foreground mb-2">
                {{ __('Our Ecosystem') }}
            </p>
            <h2 class="text-2xl sm:text-3xl font-semibold tracking-tight text-foreground">
                {{ __('High-Performance Features & Services') }}
            </h2>
            <p class="text-sm sm:text-base text-muted-foreground mt-3 leading-relaxed">
                {{ __('Engineered for maximum reliability and ultra-low latency with Cloudflare CDN, Dockerized endpoints, and isolated Node backends.') }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-px bg-border border border-border rounded-lg overflow-hidden">
            <div class="bg-card p-6 space-y-3">
                <div class="w-8 h-8 rounded-md border border-border bg-muted/50 text-foreground flex items-center justify-center">
                    <i class="fas fa-code text-xs"></i>
                </div>
                <h3 class="text-sm font-semibold text-foreground">{{ __('Developer Friendly') }}</h3>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('Easy integration design and simple schema tailored for your learning and testing workflow.') }}
                </p>
            </div>

            <div class="bg-card p-6 space-y-3">
                <div class="w-8 h-8 rounded-md border border-border bg-muted/50 text-foreground flex items-center justify-center">
                    <i class="fas fa-sync-alt text-xs"></i>
                </div>
                <h3 class="text-sm font-semibold text-foreground">{{ __('Fast Server & CDN') }}</h3>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('Our servers use premium peering routes & Cloudflare CDN for minimal latency.') }}
                </p>
            </div>

            <div class="bg-card p-6 space-y-3">
                <div class="w-8 h-8 rounded-md border border-border bg-muted/50 text-foreground flex items-center justify-center">
                    <i class="fas fa-users text-xs"></i>
                </div>
                <h3 class="text-sm font-semibold text-foreground">{{ __('Community Sandbox') }}</h3>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('Designed as an open sandbox for students, developers, and hobbyists to test out REST APIs.') }}
                </p>
            </div>

            <div class="bg-card p-6 space-y-3">
                <div class="w-8 h-8 rounded-md border border-border bg-muted/50 text-foreground flex items-center justify-center">
                    <i class="fas fa-bolt text-xs"></i>
                </div>
                <h3 class="text-sm font-semibold text-foreground">{{ __('Blazing Fast API') }}</h3>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('Super fast datacenter hosting with optimized memory caches for smooth execution.') }}
                </p>
            </div>

            <div class="bg-card p-6 space-y-3">
                <div class="w-8 h-8 rounded-md border border-border bg-muted/50 text-foreground flex items-center justify-center">
                    <i class="fab fa-js text-xs"></i>
                </div>
                <h3 class="text-sm font-semibold text-foreground">{{ __('Async JavaScript') }}</h3>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('Built with modern asynchronous processing loops to handle non-blocking concurrent requests.') }}
                </p>
            </div>

            <div class="bg-card p-6 space-y-3">
                <div class="w-8 h-8 rounded-md border border-border bg-muted/50 text-foreground flex items-center justify-center">
                    <i class="fas fa-globe text-xs"></i>
                </div>
                <h3 class="text-sm font-semibold text-foreground">{{ __('Free API Access') }}</h3>
                <p class="text-sm text-muted-foreground leading-relaxed">
                    {{ __('Access a rich catalog of endpoints completely free to kickstart your next personal side project.') }}
                </p>
            </div>
        </div>
    </section>

    <!-- Infrastructure Tech Stack Strip -->
    <section class="border-t border-border bg-muted/20">
        <div class="w-full max-w-7xl mx-auto px-4 md:px-6 py-10">
            <div class="w-full overflow-hidden marquee-wrapper select-none">
                <div class="marquee-content flex items-center">
                    @php
                        $techItems = [
                            ['name' => 'Proxmox', 'icon' => 'fas fa-server'],
                            ['name' => 'Swagger', 'icon' => 'fas fa-code'],
                            ['name' => 'MongoDB', 'icon' => 'fab fa-envira'],
                            ['name' => 'Node.js', 'icon' => 'fab fa-node'],
                            ['name' => 'Express', 'icon' => 'fas fa-bolt'],
                            ['name' => 'Docker', 'icon' => 'fab fa-docker'],
                        ];
                    @endphp
                    @for ($g = 0; $g < 2; $g++)
                        <div class="flex gap-12 md:gap-20 items-center pr-12 md:pr-20 shrink-0">
                            @for ($i = 0; $i < 3; $i++)
                                @foreach ($techItems as $item)
                                    <div class="flex items-center gap-2.5 text-sm font-medium text-muted-foreground hover:text-foreground transition-colors whitespace-nowrap shrink-0">
                                        <i class="{{ $item['icon'] }} text-base"></i>
                                        <span>{{ $item['name'] }}</span>
                                    </div>
                                @endforeach
                            @endfor
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    </section>

</div>
