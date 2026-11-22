<?php

use Illuminate\Support\Facades\Hash;
use Livewire\Component;

new class extends Component
{
    public $username;
    public $email;
    public $phone;

    public bool $hasPassword = false;
    public bool $hasGoogleLinked = false;
    public ?string $googleEmail = null;

    public $current_password = '';
    public $new_password = '';
    public $new_password_confirmation = '';

    public function mount(): void
    {
        $this->syncUserState();
    }

    protected function syncUserState(): void
    {
        $user = auth()->user()->fresh();
        $this->username = $user->username;
        $this->email = $user->email;
        $this->phone = $user->phone;
        $this->hasPassword = $user->hasPassword();
        $this->hasGoogleLinked = $user->hasGoogleLinked();
        $this->googleEmail = $user->google_email;
    }

    public function updatePassword(): void
    {
        $user = auth()->user();
        $hadPassword = $user->hasPassword();

        $rules = [
            'new_password' => 'required|string|min:8|confirmed',
        ];

        if ($hadPassword) {
            $rules['current_password'] = ['required', function ($attribute, $value, $fail) use ($user) {
                if (!Hash::check($value, $user->password)) {
                    $fail(__('Current password is incorrect.'));
                }
            }];
        }

        $this->validate($rules);

        $user->update([
            'password' => Hash::make($this->new_password),
        ]);

        $this->current_password = '';
        $this->new_password = '';
        $this->new_password_confirmation = '';
        $this->syncUserState();

        session()->flash(
            'password_success',
            $hadPassword
                ? __('Your password has been updated.')
                : __('Your password has been set successfully.')
        );
    }

    public function unbindGoogle(): void
    {
        $user = auth()->user()->fresh();

        if (!$user->hasGoogleLinked()) {
            return;
        }

        if (!$user->hasPassword()) {
            session()->flash(
                'google_error',
                __('You must set a password before unbinding your Google account.')
            );
            return;
        }

        $user->update([
            'google_id' => null,
            'google_email' => null,
        ]);

        $this->syncUserState();

        session()->flash(
            'google_success',
            __('Google account has been unlinked successfully.')
        );
    }
};
?>

<div class="space-y-8">
    <!-- Header -->
    <div class="mb-4">
        <h2 class="text-xl font-semibold tracking-tight text-foreground">{{ __('Manage Profile') }}</h2>
        <p class="text-xs text-muted-foreground mt-1">{{ __('Update your personal information and contact details.') }}</p>
    </div>

    @if (!$hasPassword)
        <!-- Missing Password Warning Banner -->
        <div class="p-4 rounded-lg border border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-400 text-xs flex items-start gap-3">
            <i class="fas fa-triangle-exclamation text-base mt-0.5 shrink-0"></i>
            <div class="space-y-1">
                <p class="font-semibold">{{ __('Password Not Set') }}</p>
                <p class="leading-relaxed">
                    {{ __('Your account does not have a password yet. Please set a password below so you can log in using a password and unbind your Google account.') }}
                </p>
            </div>
        </div>
    @endif

    @if (session()->has('profile_success'))
        <div x-data x-init="Swal.fire({
            title: @js(__('Profile Updated!')),
            text: @js(session('profile_success')),
            icon: 'success',
            background: document.documentElement.classList.contains('dark') ? '#0c0c0f' : '#ffffff',
            color: document.documentElement.classList.contains('dark') ? '#fafafa' : '#09090b',
            confirmButtonColor: '#10b981',
            confirmButtonText: @js(__('Great!'))
        })"></div>
    @endif

    @if (session()->has('password_success'))
        <div x-data x-init="Swal.fire({
            title: @js(__('Password Updated!')),
            text: @js(session('password_success')),
            icon: 'success',
            background: document.documentElement.classList.contains('dark') ? '#0c0c0f' : '#ffffff',
            color: document.documentElement.classList.contains('dark') ? '#fafafa' : '#09090b',
            confirmButtonColor: '#10b981',
            confirmButtonText: @js(__('Great!'))
        })"></div>
    @endif

    @if (session()->has('google_success'))
        <div x-data x-init="Swal.fire({
            title: @js(__('Google Account Updated')),
            text: @js(session('google_success')),
            icon: 'success',
            background: document.documentElement.classList.contains('dark') ? '#0c0c0f' : '#ffffff',
            color: document.documentElement.classList.contains('dark') ? '#fafafa' : '#09090b',
            confirmButtonColor: '#10b981',
            confirmButtonText: @js(__('Great!'))
        })"></div>
    @endif

    @if (session()->has('google_error'))
        <div x-data x-init="Swal.fire({
            title: @js(__('Action Failed')),
            text: @js(session('google_error')),
            icon: 'error',
            background: document.documentElement.classList.contains('dark') ? '#0c0c0f' : '#ffffff',
            color: document.documentElement.classList.contains('dark') ? '#fafafa' : '#09090b',
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'OK'
        })"></div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <!-- Profile Card & Details -->
        <div class="bg-card p-6 md:p-8 rounded-lg shadow-xs border border-border space-y-6 lg:col-span-1">
            <div class="flex flex-col items-center text-center space-y-4">
                <div x-data="{ imageFailed: false }" class="relative w-24 h-24 shrink-0">
                    <img x-show="!imageFailed" src="{{ auth()->user()->getAvatarUrl() }}" alt="{{ auth()->user()->username }}" class="w-24 h-24 rounded-lg object-cover shadow-xs border border-border" x-init="if ($el.complete && $el.naturalWidth === 0) imageFailed = true" x-on:error="imageFailed = true">
                    <div x-show="imageFailed" class="w-24 h-24 rounded-lg bg-rose-500/10 flex items-center justify-center text-rose-600 dark:text-rose-400 font-bold text-3xl" style="display: none;">
                        {{ strtoupper(substr(auth()->user()->username, 0, 2)) }}
                    </div>
                </div>
                <div>
                    <h3 class="text-lg font-semibold tracking-tight text-foreground">{{ auth()->user()->username }}</h3>
                    <span class="px-2.5 py-0.5 rounded-md text-[10px] font-semibold uppercase tracking-wider {{ auth()->user()->role == 1 ? 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/25' : 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/25' }}">
                        {{ auth()->user()->role == 1 ? __('Administrator') : __('Developer') }}
                    </span>
                </div>
            </div>

            <div class="border-t border-border pt-6 space-y-4 text-xs">
                <div class="flex justify-between items-center">
                    <span class="text-muted-foreground font-medium">{{ __('Email Status') }}</span>
                    @if (auth()->user()->email_verified_at)
                        <span class="inline-flex items-center gap-1 text-emerald-500 font-semibold">
                            <i class="fas fa-check-circle"></i> {{ __('Verified') }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 text-amber-500 font-semibold">
                            <i class="fas fa-exclamation-circle"></i> {{ __('Unverified') }}
                        </span>
                    @endif
                </div>

                <div class="flex justify-between items-center">
                    <span class="text-muted-foreground font-medium">{{ __('Password Status') }}</span>
                    @if ($hasPassword)
                        <span class="inline-flex items-center gap-1 text-emerald-500 font-semibold">
                            <i class="fas fa-lock"></i> {{ __('Set') }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 text-amber-500 font-semibold">
                            <i class="fas fa-triangle-exclamation"></i> {{ __('Not Set') }}
                        </span>
                    @endif
                </div>

                <div class="flex justify-between items-center">
                    <span class="text-muted-foreground font-medium">{{ __('Google Account') }}</span>
                    @if ($hasGoogleLinked)
                        <span class="inline-flex items-center gap-1 text-emerald-500 font-semibold">
                            <i class="fas fa-link"></i> {{ __('Connected') }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 text-muted-foreground font-semibold">
                            <i class="fas fa-unlink"></i> {{ __('Not Connected') }}
                        </span>
                    @endif
                </div>

                <div class="flex justify-between items-center">
                    <span class="text-muted-foreground font-medium">{{ __('JOINED DATE') }}</span>
                    <span class="text-foreground font-semibold font-mono tabular-nums">{{ auth()->user()->created_at->format('d F Y') }}</span>
                </div>

                <div class="flex justify-between items-center">
                    <span class="text-muted-foreground font-medium">{{ __('Current Active Plan') }}</span>
                    <span class="text-rose-500 dark:text-rose-400 font-semibold uppercase tracking-wide">
                        {{ auth()->user()->plan ? auth()->user()->plan->name : __('No Active Plan') }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Forms Column -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Profile Info Form -->
            <div class="bg-card p-6 md:p-8 rounded-lg shadow-xs border border-border">
                <h3 class="text-sm font-semibold text-muted-foreground uppercase tracking-wider mb-6">{{ __('Manage Profile') }}</h3>

                <div class="space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Username -->
                        <div class="space-y-2">
                            <label for="username" class="text-[11px] font-semibold text-muted-foreground uppercase tracking-wider">{{ __('Username') }}</label>
                            <input type="text" id="username" wire:model="username"
                                class="ui-input bg-muted text-muted-foreground cursor-not-allowed"
                                readonly disabled>
                        </div>

                        <!-- Phone -->
                        <div class="space-y-2">
                            <label for="phone" class="text-[11px] font-semibold text-muted-foreground uppercase tracking-wider">{{ __('PHONE') }}</label>
                            <input type="text" id="phone" wire:model="phone"
                                class="ui-input bg-muted text-muted-foreground font-mono cursor-not-allowed"
                                placeholder="{{ __('Enter phone number') }}" readonly disabled>
                        </div>
                    </div>

                    <!-- Email Address -->
                    <div class="space-y-2">
                        <label for="email" class="text-[11px] font-semibold text-muted-foreground uppercase tracking-wider">{{ __('EMAIL') }}</label>
                        <input type="email" id="email" wire:model="email"
                            class="ui-input bg-muted text-muted-foreground cursor-not-allowed"
                            readonly disabled>
                    </div>

                    <!-- Info Alert -->
                    <div class="p-3.5 rounded-md bg-amber-500/10 border border-amber-500/25 text-xs leading-relaxed text-amber-700 dark:text-amber-400 flex items-center gap-3">
                        <i class="fas fa-info-circle text-base shrink-0"></i>
                        <div>
                            {{ __('Username, email address, and phone number can only be changed by an Administrator.') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Connected Accounts (Google Bind / Unbind) -->
            <div class="bg-card p-6 md:p-8 rounded-lg shadow-xs border border-border">
                <div class="flex items-center justify-between gap-4 mb-5">
                    <div>
                        <h3 class="text-sm font-semibold text-muted-foreground uppercase tracking-wider">{{ __('Connected Accounts') }}</h3>
                        <p class="text-xs text-muted-foreground mt-1">{{ __('Manage third-party sign-in providers linked to your account.') }}</p>
                    </div>
                </div>

                <div class="p-4 rounded-lg border border-border bg-background flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-md border border-border bg-card flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                                <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-semibold text-foreground">{{ __('Google Account') }}</span>
                                @if ($hasGoogleLinked)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/25">
                                        {{ __('Connected') }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-muted text-muted-foreground border border-border">
                                        {{ __('Not Connected') }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-muted-foreground mt-0.5 truncate">
                                @if ($hasGoogleLinked)
                                    {{ $googleEmail ?? $email }}
                                @else
                                    {{ __('Link your Google account for faster one-click sign in.') }}
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="shrink-0">
                        @if ($hasGoogleLinked)
                            @if ($hasPassword)
                                <button type="button"
                                    x-data
                                    @click="Swal.fire({
                                        title: @js(__('Unbind Google Account?')),
                                        text: @js(__('You will still be able to log in using your username/email and password.')),
                                        icon: 'warning',
                                        showCancelButton: true,
                                        confirmButtonColor: '#e11d48',
                                        cancelButtonColor: '#71717a',
                                        confirmButtonText: @js(__('Yes, Unbind')),
                                        cancelButtonText: @js(__('Cancel')),
                                        background: document.documentElement.classList.contains('dark') ? '#0c0c0f' : '#ffffff',
                                        color: document.documentElement.classList.contains('dark') ? '#fafafa' : '#09090b'
                                    }).then((result) => {
                                        if (result.isConfirmed) {
                                            $wire.unbindGoogle();
                                        }
                                    })"
                                    class="h-9 px-4 rounded-md border border-destructive/40 bg-destructive/10 hover:bg-destructive/20 text-destructive text-xs font-medium transition-colors cursor-pointer inline-flex items-center gap-2">
                                    <i class="fas fa-unlink text-[11px]"></i>
                                    <span>{{ __('Unbind Google') }}</span>
                                </button>
                            @else
                                <button type="button" disabled
                                    class="h-9 px-4 rounded-md border border-border bg-muted text-muted-foreground text-xs font-medium opacity-60 cursor-not-allowed inline-flex items-center gap-2">
                                    <i class="fas fa-lock text-[11px]"></i>
                                    <span>{{ __('Unbind Google') }}</span>
                                </button>
                            @endif
                        @else
                            <a href="{{ route('auth.google.bind') }}"
                                class="h-9 px-4 rounded-md border border-border bg-card hover:bg-accent text-foreground text-xs font-medium transition-colors inline-flex items-center gap-2">
                                <i class="fas fa-link text-[11px]"></i>
                                <span>{{ __('Bind Google') }}</span>
                            </a>
                        @endif
                    </div>
                </div>

                @if ($hasGoogleLinked && !$hasPassword)
                    <p class="text-xs text-amber-600 dark:text-amber-400 mt-3 flex items-center gap-2">
                        <i class="fas fa-circle-exclamation shrink-0"></i>
                        <span>{{ __('You must set a password first before unbinding your Google account.') }}</span>
                    </p>
                @endif
            </div>

            <!-- Password Form -->
            <div class="bg-card p-6 md:p-8 rounded-lg shadow-xs border border-border">
                <h3 class="text-sm font-semibold text-muted-foreground uppercase tracking-wider mb-6">
                    {{ $hasPassword ? __('Change Account Password') : __('Set Account Password') }}
                </h3>

                @if (!$hasPassword)
                    <div class="mb-5 p-3.5 rounded-md bg-amber-500/10 border border-amber-500/25 text-xs leading-relaxed text-amber-700 dark:text-amber-400 flex items-center gap-3">
                        <i class="fas fa-key text-sm shrink-0"></i>
                        <span>{{ __('You have not set a password yet. Create one below to enable password login and Google account unbinding.') }}</span>
                    </div>
                @endif

                <form wire:submit.prevent="updatePassword" class="space-y-5">
                    @if ($hasPassword)
                        <!-- Current Password -->
                        <div class="space-y-2">
                            <label for="current_password" class="text-[11px] font-semibold text-muted-foreground uppercase tracking-wider">{{ __('CURRENT PASSWORD') }}</label>
                            <input type="password" id="current_password" wire:model="current_password"
                                class="ui-input"
                                placeholder="{{ __('Enter current password') }}" required>
                            @error('current_password') <span class="text-destructive text-xs block mt-1">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- New Password -->
                        <div class="space-y-2">
                            <label for="new_password" class="text-[11px] font-semibold text-muted-foreground uppercase tracking-wider">{{ __('NEW PASSWORD') }}</label>
                            <input type="password" id="new_password" wire:model="new_password"
                                class="ui-input"
                                placeholder="{{ __('Min 8 characters') }}" required>
                            @error('new_password') <span class="text-destructive text-xs block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <!-- Confirm New Password -->
                        <div class="space-y-2">
                            <label for="new_password_confirmation" class="text-[11px] font-semibold text-muted-foreground uppercase tracking-wider">{{ __('CONFIRM NEW PASSWORD') }}</label>
                            <input type="password" id="new_password_confirmation" wire:model="new_password_confirmation"
                                class="ui-input"
                                placeholder="{{ __('Confirm new password') }}" required>
                        </div>
                    </div>

                    <!-- Change / Set Password Button -->
                    <div class="flex justify-end pt-2">
                        <button type="submit"
                            class="h-10 px-5 rounded-md bg-primary text-primary-foreground hover:opacity-90 font-medium text-xs transition-opacity cursor-pointer inline-flex items-center gap-2">
                            <span>{{ $hasPassword ? __('Update Password') : __('Set Password') }}</span>
                            <i class="fas fa-key text-[11px]"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
