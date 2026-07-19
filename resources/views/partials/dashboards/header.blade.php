@php
    $role = auth()->user()->role;
@endphp
<!-- Top Header -->
<header class="h-20 bg-white dark:bg-[#181a24] border-b border-slate-200 dark:border-[#202230] flex items-center justify-between px-6 z-40 shrink-0">
    <div class="flex items-center gap-4">
        <button id="sidebar-toggle"
            class="lg:hidden text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-white cursor-pointer">
            <i class="fas fa-bars text-xl"></i>
        </button>
        <h1 class="text-xl md:text-2xl font-bold text-slate-800 dark:text-white font-cute">
            @if ($role == 1)
                Admin Dashboard
            @else
                User Dashboard
            @endif
        </h1>
    </div>

    <div class="flex items-center gap-4">
        <!-- Theme Toggle -->
        <button id="themeToken" aria-label="Toggle Theme"
            class="group w-10 h-10 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-100 hover:bg-pink-100 dark:hover:bg-slate-700 transition-all duration-300 relative overflow-hidden flex items-center justify-center shadow-sm cursor-pointer">
            <i class="fas fa-sun absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 transition-all duration-500 opacity-0 rotate-90 scale-50 dark:opacity-100 dark:rotate-0 dark:scale-100"></i>
            <i class="fas fa-moon absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 transition-all duration-500 opacity-100 rotate-0 scale-100 dark:opacity-0 dark:-rotate-90 dark:scale-50"></i>
        </button>
        <div class="hidden sm:flex flex-col text-right">
            <span class="text-sm font-bold text-slate-700 dark:text-slate-200 leading-none">{{ auth()->user()->username }}</span>
            <span class="text-[10px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-widest mt-1">{{ $role == 1 ? 'Administrator' : 'Developer' }}</span>
        </div>
        <div x-data="{ imageFailed: false }" class="relative w-10 h-10 shrink-0">
            <img x-show="!imageFailed" src="{{ auth()->user()->getAvatarUrl() }}" alt="{{ auth()->user()->username }}" class="w-10 h-10 rounded-xl object-cover shadow-sm border border-slate-200 dark:border-slate-800" x-init="if ($el.complete && $el.naturalWidth === 0) imageFailed = true" x-on:error="imageFailed = true">
            <div x-show="imageFailed" class="w-10 h-10 rounded-xl bg-pink-100 dark:bg-pink-900/30 flex items-center justify-center text-pink-600 dark:text-pink-300 font-bold font-cute" style="display: none;">
                {{ strtoupper(substr(auth()->user()->username, 0, 2)) }}
            </div>
        </div>
    </div>
</header>
