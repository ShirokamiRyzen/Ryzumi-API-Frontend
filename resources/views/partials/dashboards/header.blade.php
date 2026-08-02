@php
    $role = auth()->user()->role;
@endphp
<!-- Top Header -->
<header class="h-20 bg-white dark:bg-[#181a24] border-b border-slate-200 dark:border-[#202230] flex items-center justify-between px-6 z-40 shrink-0">
    <div class="flex items-center gap-4">
        <button id="sidebar-toggle" aria-label="Toggle Sidebar"
            class="lg:!hidden w-10 h-10 rounded-lg skeuo-card flex items-center justify-center cursor-pointer shrink-0 text-slate-700 dark:text-slate-200 shadow-sm">
            <i class="fas fa-bars text-base"></i>
        </button>
        <h1 class="text-xl md:text-2xl font-bold text-slate-800 dark:text-white font-cute">
            @if ($role == 1)
                {{ __('Admin Dashboard') }}
            @else
                {{ __('User Dashboard') }}
            @endif
        </h1>
    </div>

    <div class="flex items-center gap-4">
        <!-- Language Switcher -->
        <x-language-switcher />

        <!-- Theme Toggle -->
        <button id="themeToken" aria-label="Toggle Theme"
            class="group w-10 h-10 rounded-lg skeuo-card hover:border-pink-500/40 transition-all duration-300 relative overflow-hidden flex items-center justify-center shadow-sm cursor-pointer">
            <i class="fas fa-sun absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 transition-all duration-500 opacity-0 rotate-90 scale-50 dark:opacity-100 dark:rotate-0 dark:scale-100 text-slate-800 dark:text-slate-100 text-lg"></i>
            <i class="fas fa-moon absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 transition-all duration-500 opacity-100 rotate-0 scale-100 dark:opacity-0 dark:-rotate-90 dark:scale-50 text-slate-700 dark:text-slate-200 text-lg"></i>
        </button>
        <div class="hidden sm:flex flex-col text-right">
            <span class="text-sm font-bold text-slate-700 dark:text-slate-200 leading-none">{{ auth()->user()->username }}</span>
            <span class="text-[10px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-widest mt-1">{{ $role == 1 ? __('Administrator') : __('Developer') }}</span>
        </div>
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <!-- Dropdown Trigger (Avatar Button) -->
            <button @click="open = !open" x-data="{ imageFailed: false }" class="relative w-10 h-10 shrink-0 group block cursor-pointer transition-all hover:scale-105 outline-none focus:outline-none">
                <img x-show="!imageFailed" src="{{ auth()->user()->getAvatarUrl() }}" alt="{{ auth()->user()->username }}" class="w-10 h-10 rounded-xl object-cover shadow-sm border border-slate-200 dark:border-slate-800 group-hover:border-pink-500 transition-colors" x-init="if ($el.complete && $el.naturalWidth === 0) imageFailed = true" x-on:error="imageFailed = true">
                <div x-show="imageFailed" class="w-10 h-10 rounded-xl bg-pink-100 dark:bg-pink-900/30 flex items-center justify-center text-pink-600 dark:text-pink-300 font-bold font-cute group-hover:border-pink-500 transition-colors" style="display: none;">
                    {{ strtoupper(substr(auth()->user()->username, 0, 2)) }}
                </div>
            </button>

            <!-- Dropdown Menu -->
            <div x-show="open" 
                x-transition:enter="transition ease-out duration-100"
                x-transition:enter-start="transform opacity-0 scale-95"
                x-transition:enter-end="transform opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-75"
                x-transition:leave-start="transform opacity-100 scale-100"
                x-transition:leave-end="transform opacity-0 scale-95"
                class="absolute right-0 mt-2 w-56 rounded-2xl bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] shadow-xl py-2 z-50 text-xs text-left"
                style="display: none;">
                
                <!-- Email (Header) -->
                <div class="px-4 py-2 border-b border-slate-100 dark:border-[#202230] mb-1">
                    <span class="text-[10px] text-slate-400 uppercase tracking-widest font-bold block">{{ __('Account') }}</span>
                    <span class="text-slate-600 dark:text-slate-300 font-semibold truncate block max-w-full mt-0.5" title="{{ auth()->user()->email }}">
                        {{ auth()->user()->email }}
                    </span>
                </div>

                <!-- Profile Link -->
                <a href="/dashboard/profile" wire:navigate @click="open = false" 
                    class="flex items-center gap-2.5 px-4 py-2.5 text-slate-600 dark:text-slate-300 hover:bg-pink-500/5 hover:text-pink-500 dark:hover:bg-pink-500/10 dark:hover:text-pink-400 font-semibold transition-colors">
                    <i class="fas fa-user-cog fa-fw text-sm text-slate-400 dark:text-slate-500"></i>
                    <span>{{ __('Profile Settings') }}</span>
                </a>

                <!-- Logout Link -->
                <form method="POST" action="{{ route('logout') }}" class="block">
                    @csrf
                    <button type="submit" 
                        class="w-full flex items-center gap-2.5 px-4 py-2.5 text-rose-600 dark:text-rose-400 hover:bg-rose-500/5 dark:hover:bg-rose-500/10 font-semibold transition-colors cursor-pointer text-left">
                        <i class="fas fa-sign-out-alt fa-fw text-sm text-rose-400 dark:text-rose-500"></i>
                        <span>{{ __('Log Out') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
