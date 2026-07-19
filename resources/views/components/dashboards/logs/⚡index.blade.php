<?php

use Livewire\Component;

new class extends Component
{
    public $search = '';
    public $limit = 200;
    public $autoRefresh = true;

    public function clearLogs()
    {
        if (auth()->user()->role != 1) return;

        $logFile = storage_path('logs/api-access.log');
        if (file_exists($logFile)) {
            file_put_contents($logFile, '');
            session()->flash('success', 'System request logs cleared successfully.');
        }
    }

    public function toggleAutoRefresh()
    {
        $this->autoRefresh = !$this->autoRefresh;
    }
};
?>

<div class="space-y-6" @if($autoRefresh) wire:poll.3s @endif>
    <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-800 dark:text-white font-cute">System Logs</h2>
            <p class="text-xs text-slate-400 mt-1">Monitor live API request traffic and response timings (Morgan style).</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <!-- Auto Refresh toggle button -->
            <button wire:click="toggleAutoRefresh"
                wire:loading.attr="disabled"
                wire:target="toggleAutoRefresh"
                class="px-4 py-2 text-xs font-bold rounded-xl transition-all cursor-pointer inline-flex items-center gap-1.5 {{ $autoRefresh ? 'bg-emerald-500 text-white shadow-md shadow-emerald-500/10' : 'bg-slate-100 dark:bg-[#11131e] border border-slate-200 dark:border-[#202230] text-slate-500 dark:text-slate-400' }} disabled:opacity-50 disabled:cursor-not-allowed">
                @if($autoRefresh)
                    <i class="fas fa-sync fa-spin"></i> Live Active
                @else
                    <i class="fas fa-play"></i> Resume Live
                @endif
            </button>

            <!-- Clear Logs button -->
            <button @click="Swal.fire({
                    title: 'Clear Access Logs?',
                    text: 'Are you sure you want to clear all access logs? This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
                    color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
                    confirmButtonColor: '#f43f5e',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Yes, clear logs'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $wire.clearLogs();
                    }
                })"
                wire:loading.attr="disabled"
                wire:target="clearLogs"
                class="px-4 py-2 text-xs font-bold rounded-xl bg-rose-50 dark:bg-rose-950/20 text-rose-600 dark:text-rose-400 border border-rose-100 dark:border-rose-900/30 hover:bg-rose-100 dark:hover:bg-rose-950/45 transition-all cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-1.5">
                <span wire:loading.remove wire:target="clearLogs"><i class="fas fa-trash-can"></i> Clear Logs</span>
                <span wire:loading wire:target="clearLogs" class="inline-flex items-center gap-1">
                    <i class="fas fa-spinner fa-spin"></i> Clearing...
                </span>
            </button>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if (session()->has('success'))
        <div x-data x-init="Swal.fire({
            title: 'Success!',
            text: '{{ session('success') }}',
            icon: 'success',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
            color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a'
        })"></div>
    @endif

    <div class="bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] p-6 rounded-3xl shadow-sm space-y-4">
        <!-- Filters header -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
            <!-- Search bar -->
            <div class="relative w-full sm:w-80">
                <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-[10px] text-slate-400"></i>
                <input type="text" wire:model.live="search"
                    class="w-full pl-9 pr-4 py-2 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                    placeholder="Search logs (e.g. POST, ytmp3, 200, 127.0.0.1)...">
            </div>

            <!-- Limit selector -->
            <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                <span>View Limit:</span>
                <select wire:model.live="limit" class="px-2 py-1.5 rounded-xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 outline-none focus:border-pink-500 transition-all font-semibold cursor-pointer">
                    <option value="100">100 lines</option>
                    <option value="200">200 lines</option>
                    <option value="500">500 lines</option>
                    <option value="1000">1000 lines</option>
                    <option value="all">All lines</option>
                </select>
            </div>
        </div>

        @php
            $search = $this->search;
            $limit = $this->limit;
            $logFile = storage_path('logs/api-access.log');
            $rawLogs = [];
            if (file_exists($logFile)) {
                $rawLogs = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                $rawLogs = array_reverse($rawLogs);
            }

            $filteredLogs = [];
            $searchLower = strtolower(trim($search));
            foreach ($rawLogs as $log) {
                if ($searchLower === '' || str_contains(strtolower($log), $searchLower)) {
                    $pattern = '/^\[(?P<time>[^\]]+)\]\s+(?P<method>[A-Z]+)\s+(?P<path>[^\s]+)\s+(?P<status>\d+)\s+(?P<duration>\d+)ms\s+-\s+(?P<ip>[^\s]+)\s+\((?P<user>[^)]+)\)(?P<failed>\s+\[Connection Failed\])?/';
                    if (preg_match($pattern, $log, $matches)) {
                        $parsed = [
                            'time' => $matches['time'],
                            'method' => $matches['method'],
                            'path' => $matches['path'],
                            'status' => (int) $matches['status'],
                            'duration' => (int) $matches['duration'],
                            'ip' => $matches['ip'],
                            'user' => $matches['user'],
                            'failed' => !empty($matches['failed']),
                        ];
                    } else {
                        $parsed = [
                            'time' => '-',
                            'method' => '-',
                            'path' => $log,
                            'status' => 0,
                            'duration' => 0,
                            'ip' => '-',
                            'user' => '-',
                            'failed' => false,
                        ];
                    }
                    $filteredLogs[] = $parsed;
                }
                if ($limit !== 'all' && count($filteredLogs) >= (int) $limit) {
                    break;
                }
            }
        @endphp

        <!-- Terminal Console View -->
        <div class="relative bg-slate-950 border border-slate-900 dark:border-slate-800 rounded-2xl overflow-hidden shadow-inner font-mono text-[11px] leading-relaxed">
            <!-- Console Header -->
            <div class="flex items-center gap-2 px-4 py-2.5 bg-slate-900 border-b border-slate-950 text-slate-500 font-semibold select-none">
                <div class="flex gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500/80"></span>
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500/80"></span>
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500/80"></span>
                </div>
                <span class="ml-2 text-[10px]">api-access.log</span>
                <span class="ml-auto text-[9px] uppercase tracking-wider text-slate-600 bg-slate-950 px-2 py-0.5 rounded">Console</span>
            </div>

            <!-- Console Body -->
            <div class="p-4 overflow-y-auto max-h-[500px] space-y-2.5 custom-scrollbar select-text text-gray-300">
                @forelse ($filteredLogs as $item)
                    @if ($item['method'] === '-')
                        <!-- Unparseable raw line -->
                        <div class="text-slate-500 italic">{{ $item['path'] }}</div>
                    @else
                        @php
                            // Method styling
                            $methodColor = 'text-slate-400';
                            if ($item['method'] === 'GET') $methodColor = 'text-sky-400 font-bold';
                            if ($item['method'] === 'POST') $methodColor = 'text-emerald-400 font-bold';
                            if ($item['method'] === 'PUT' || $item['method'] === 'PATCH') $methodColor = 'text-amber-400 font-bold';
                            if ($item['method'] === 'DELETE') $methodColor = 'text-rose-500 font-bold';

                            // Status code styling
                            $statusColor = 'text-slate-400';
                            if ($item['status'] >= 200 && $item['status'] < 300) $statusColor = 'text-emerald-400 font-bold';
                            if ($item['status'] >= 300 && $item['status'] < 400) $statusColor = 'text-cyan-400 font-bold';
                            if ($item['status'] >= 400 && $item['status'] < 500) $statusColor = 'text-amber-400 font-bold';
                            if ($item['status'] >= 500) $statusColor = 'text-rose-500 font-bold';

                            // Speed indicator
                            $durationColor = 'text-slate-400';
                            if ($item['duration'] > 1000) $durationColor = 'text-amber-500 font-semibold';
                            if ($item['duration'] > 3000) $durationColor = 'text-rose-500 font-semibold';
                        @endphp
                        <div class="flex flex-wrap items-center gap-x-2 border-b border-slate-900/50 pb-1.5 last:border-0 last:pb-0">
                            <!-- Time -->
                            <span class="text-slate-600 font-normal">[{{ $item['time'] }}]</span>
                            <!-- Method -->
                            <span class="{{ $methodColor }}">{{ $item['method'] }}</span>
                            <!-- Path -->
                            <span class="text-slate-100 break-all font-semibold">{{ $item['path'] }}</span>
                            <!-- Status -->
                            <span class="{{ $statusColor }}">{{ $item['status'] }}</span>
                            <!-- Duration -->
                            <span class="{{ $durationColor }}">{{ $item['duration'] }}ms</span>
                            <!-- Divider -->
                            <span class="text-slate-700">-</span>
                            <!-- IP -->
                            <span class="text-slate-500">{{ $item['ip'] }}</span>
                            <!-- User -->
                            <span class="text-pink-400/90 font-medium">({{ $item['user'] }})</span>

                            @if ($item['failed'])
                                <span class="px-1.5 py-0.2 rounded bg-rose-950/50 text-rose-400 border border-rose-900/50 font-bold text-[8px] uppercase tracking-wider">Failed</span>
                            @endif
                        </div>
                    @endif
                @empty
                    <div class="py-8 text-center text-slate-600 italic">
                        <i class="fas fa-terminal block text-xl text-slate-800 mb-2"></i>
                        No request logs recorded or match search.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
