@php
    $role = auth()->user()->role;
@endphp
<!-- Top Header -->
<header class="h-16 bg-background/95 backdrop-blur-sm border-b border-border flex items-center justify-between px-4 md:px-6 z-40 shrink-0">
    <div class="flex items-center gap-3 min-w-0">
        <button id="sidebar-toggle" aria-label="Toggle Sidebar"
            class="lg:hidden w-9 h-9 rounded-md border border-border bg-background hover:bg-accent text-foreground flex items-center justify-center cursor-pointer shrink-0 transition-colors">
            <i class="fas fa-bars text-sm"></i>
        </button>
        <div class="flex items-center gap-2 min-w-0">
            <h1 class="text-sm md:text-base font-semibold tracking-tight text-foreground truncate">
                @if ($role == 1)
                    {{ __('Admin Dashboard') }}
                @else
                    {{ __('User Dashboard') }}
                @endif
            </h1>
            <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium border border-border bg-muted text-muted-foreground">
                {{ $role == 1 ? __('Administrator') : __('Developer') }}
            </span>
        </div>
    </div>

    <div class="flex items-center gap-2">
        <!-- Language Switcher -->
        <x-language-switcher />

        <!-- Theme Toggle -->
        <button id="themeToken" aria-label="Toggle Theme"
            class="w-9 h-9 rounded-md border border-border bg-background hover:bg-accent text-foreground transition-colors relative overflow-hidden flex items-center justify-center cursor-pointer shrink-0">
            <i class="fas fa-sun text-sm absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 transition-all duration-200 opacity-0 scale-75 dark:opacity-100 dark:scale-100"></i>
            <i class="fas fa-moon text-sm absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 transition-all duration-200 opacity-100 scale-100 dark:opacity-0 dark:scale-75"></i>
        </button>

        <div class="h-5 w-px bg-border mx-1 hidden sm:block"></div>

        <!-- User Account Dropdown -->
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button @click="open = !open" x-data="{ imageFailed: false }"
                class="flex items-center gap-2.5 h-9 pl-1 pr-2 rounded-md hover:bg-accent transition-colors cursor-pointer outline-none">
                <img x-show="!imageFailed" src="{{ auth()->user()->getAvatarUrl() }}" alt="{{ auth()->user()->username }}"
                    class="w-7 h-7 rounded-md object-cover border border-border"
                    x-init="if ($el.complete && $el.naturalWidth === 0) imageFailed = true"
                    x-on:error="imageFailed = true">
                <div x-show="imageFailed"
                    class="w-7 h-7 rounded-md bg-muted border border-border flex items-center justify-center text-foreground text-xs font-semibold"
                    style="display: none;">
                    {{ strtoupper(substr(auth()->user()->username, 0, 2)) }}
                </div>
                <span class="hidden sm:inline text-sm font-medium text-foreground max-w-[120px] truncate">{{ auth()->user()->username }}</span>
                <i class="fas fa-chevron-down text-[10px] text-muted-foreground hidden sm:inline"></i>
            </button>

            <!-- Popover Menu -->
            <div x-show="open"
                x-transition:enter="transition ease-out duration-100"
                x-transition:enter-start="transform opacity-0 scale-95"
                x-transition:enter-end="transform opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-75"
                x-transition:leave-start="transform opacity-100 scale-100"
                x-transition:leave-end="transform opacity-0 scale-95"
                class="absolute right-0 mt-1.5 w-56 rounded-md bg-popover text-popover-foreground border border-border shadow-md p-1 z-50 text-left"
                style="display: none;">

                <div class="px-2.5 py-2 border-b border-border mb-1">
                    <p class="text-xs font-medium text-foreground truncate">{{ auth()->user()->username }}</p>
                    <p class="text-xs text-muted-foreground truncate mt-0.5" title="{{ auth()->user()->email }}">
                        {{ auth()->user()->email }}
                    </p>
                </div>

                <a href="/dashboard/profile" wire:navigate @click="open = false"
                    class="flex items-center gap-2 px-2.5 py-1.5 rounded-sm text-sm text-foreground hover:bg-accent transition-colors">
                    <i class="fas fa-user-cog fa-fw text-xs text-muted-foreground"></i>
                    <span>{{ __('Profile Settings') }}</span>
                </a>

                <div class="my-1 h-px bg-border"></div>

                <form method="POST" action="{{ route('logout') }}" class="block">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-sm text-sm text-destructive hover:bg-destructive/10 transition-colors cursor-pointer text-left">
                        <i class="fas fa-sign-out-alt fa-fw text-xs"></i>
                        <span>{{ __('Log Out') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
