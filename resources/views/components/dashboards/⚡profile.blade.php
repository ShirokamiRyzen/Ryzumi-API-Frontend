<?php

use Livewire\Component;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;

new class extends Component
{
    public $username;
    public $email;
    public $phone;

    public $current_password = '';
    public $new_password = '';
    public $new_password_confirmation = '';

    public function mount()
    {
        $user = auth()->user();
        $this->username = $user->username;
        $this->email = $user->email;
        $this->phone = $user->phone;
    }

    public function updatePassword()
    {
        $user = auth()->user();

        $this->validate([
            'current_password' => ['required', function ($attribute, $value, $fail) use ($user) {
                if (!Hash::check($value, $user->password)) {
                    $fail('Password saat ini salah.');
                }
            }],
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user->update([
            'password' => Hash::make($this->new_password),
        ]);

        $this->current_password = '';
        $this->new_password = '';
        $this->new_password_confirmation = '';

        session()->flash('password_success', 'Password Anda berhasil diperbarui.');
    }
};
?>

<div class="space-y-8">
    <!-- Header -->
    <div class="mb-4">
        <h2 class="text-xl font-extrabold text-slate-800 dark:text-white font-cute">{{ __('Manage Profile') }}</h2>
        <p class="text-xs text-slate-400 mt-1">{{ __('Update your personal information and contact details.') }}</p>
    </div>

    @if (session()->has('profile_success'))
        <div x-data x-init="Swal.fire({
            title: 'Profile Updated!',
            text: '{{ session('profile_success') }}',
            icon: 'success',
            background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
            color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
            confirmButtonColor: '#10b981',
            confirmButtonText: 'Great!'
        })"></div>
    @endif

    @if (session()->has('password_success'))
        <div x-data x-init="Swal.fire({
            title: 'Password Updated!',
            text: '{{ session('password_success') }}',
            icon: 'success',
            background: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
            color: document.documentElement.classList.contains('dark') ? '#f8fafc' : '#0f172a',
            confirmButtonColor: '#10b981',
            confirmButtonText: 'Great!'
        })"></div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <!-- Profile Card & Details -->
        <div class="bg-white dark:bg-[#181a24] p-6 md:p-8 rounded-[2.5rem] shadow-sm border border-slate-200 dark:border-[#202230] space-y-6 lg:col-span-1">
            <div class="flex flex-col items-center text-center space-y-4">
                <div x-data="{ imageFailed: false }" class="relative w-24 h-24 shrink-0">
                    <img x-show="!imageFailed" src="{{ auth()->user()->getAvatarUrl() }}" alt="{{ auth()->user()->username }}" class="w-24 h-24 rounded-3xl object-cover shadow-md border border-slate-200 dark:border-slate-800" x-init="if ($el.complete && $el.naturalWidth === 0) imageFailed = true" x-on:error="imageFailed = true">
                    <div x-show="imageFailed" class="w-24 h-24 rounded-3xl bg-pink-100 dark:bg-pink-900/30 flex items-center justify-center text-pink-600 dark:text-pink-300 font-bold text-3xl font-cute" style="display: none;">
                        {{ strtoupper(substr(auth()->user()->username, 0, 2)) }}
                    </div>
                </div>
                <div>
                    <h3 class="text-lg font-extrabold text-slate-800 dark:text-white font-cute">{{ auth()->user()->username }}</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider {{ auth()->user()->role == 1 ? 'bg-pink-100 dark:bg-pink-500/10 text-pink-600 dark:text-pink-400 border border-pink-200 dark:border-pink-500/30' : 'bg-indigo-100 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-500/30' }}">
                        {{ auth()->user()->role == 1 ? __('Administrator') : __('Developer') }}
                    </span>
                </div>
            </div>

            <div class="border-t border-slate-100 dark:border-[#202230] pt-6 space-y-4 text-xs">
                <div class="flex justify-between items-center">
                    <span class="text-slate-400 font-medium">{{ __('Email Status') }}</span>
                    @if (auth()->user()->email_verified_at)
                        <span class="inline-flex items-center gap-1 text-emerald-500 font-bold">
                            <i class="fas fa-check-circle"></i> {{ __('Verified') }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 text-amber-500 font-bold">
                            <i class="fas fa-exclamation-circle"></i> {{ __('Unverified') }}
                        </span>
                    @endif
                </div>

                <div class="flex justify-between items-center">
                    <span class="text-slate-400 font-medium">{{ __('JOINED DATE') }}</span>
                    <span class="text-slate-700 dark:text-slate-200 font-bold">{{ auth()->user()->created_at->format('d F Y') }}</span>
                </div>

                <div class="flex justify-between items-center">
                    <span class="text-slate-400 font-medium">{{ __('Current Active Plan') }}</span>
                    <span class="text-pink-500 dark:text-pink-400 font-bold uppercase tracking-wide">
                        {{ auth()->user()->plan ? auth()->user()->plan->name : __('No Active Plan') }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Forms Column -->
        <div class="lg:col-span-2 space-y-8">
            <!-- Profile Info Form -->
            <div class="bg-white dark:bg-[#181a24] p-6 md:p-8 rounded-[2.5rem] shadow-sm border border-slate-200 dark:border-[#202230]">
                <h3 class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-6 font-cute">{{ __('Manage Profile') }}</h3>
                
                <div class="space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Username -->
                        <div class="space-y-2">
                            <label for="username" class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Username') }}</label>
                            <input type="text" id="username" wire:model="username"
                                class="w-full px-4 py-2.5 rounded-2xl bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 text-xs outline-none font-semibold cursor-not-allowed"
                                readonly disabled>
                        </div>

                        <!-- Phone -->
                        <div class="space-y-2">
                            <label for="phone" class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('PHONE') }}</label>
                            <input type="text" id="phone" wire:model="phone"
                                class="w-full px-4 py-2.5 rounded-2xl bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 text-xs outline-none font-semibold cursor-not-allowed"
                                placeholder="Enter phone number" readonly disabled>
                        </div>
                    </div>

                    <!-- Email Address -->
                    <div class="space-y-2">
                        <label for="email" class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('EMAIL') }}</label>
                        <input type="email" id="email" wire:model="email"
                            class="w-full px-4 py-2.5 rounded-2xl bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 text-xs outline-none font-semibold cursor-not-allowed"
                            readonly disabled>
                    </div>

                    <!-- Info Alert -->
                    <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/10 border border-amber-100 dark:border-amber-900/30 text-[11px] leading-relaxed text-amber-600 dark:text-amber-400 flex items-center gap-3">
                        <i class="fas fa-info-circle text-lg shrink-0"></i>
                        <div>
                            Username, email address, and phone number can only be changed by an <strong>Administrator</strong>.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Password Form -->
            <div class="bg-white dark:bg-[#181a24] p-6 md:p-8 rounded-[2.5rem] shadow-sm border border-slate-200 dark:border-[#202230]">
                <h3 class="text-sm font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-6 font-cute">{{ __('Change Account Password') }}</h3>
                
                <form wire:submit.prevent="updatePassword" class="space-y-5">
                    <!-- Current Password -->
                    <div class="space-y-2">
                        <label for="current_password" class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('CURRENT PASSWORD') }}</label>
                        <input type="password" id="current_password" wire:model="current_password"
                            class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                            placeholder="Enter current password" required>
                        @error('current_password') <span class="text-rose-500 text-[10px] font-semibold block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- New Password -->
                        <div class="space-y-2">
                            <label for="new_password" class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('NEW PASSWORD') }}</label>
                            <input type="password" id="new_password" wire:model="new_password"
                                class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                                placeholder="Min 8 characters" required>
                            @error('new_password') <span class="text-rose-500 text-[10px] font-semibold block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <!-- Confirm New Password -->
                        <div class="space-y-2">
                            <label for="new_password_confirmation" class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('CONFIRM NEW PASSWORD') }}</label>
                            <input type="password" id="new_password_confirmation" wire:model="new_password_confirmation"
                                class="w-full px-4 py-2.5 rounded-2xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                                placeholder="Confirm new password" required>
                        </div>
                    </div>

                    <!-- Change Password Button -->
                    <div class="flex justify-end pt-2">
                        <button type="submit"
                            class="px-6 py-3 rounded-full bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-bold text-xs shadow-md shadow-pink-500/10 hover:shadow-pink-500/30 transition-all duration-300 transform active:scale-95 cursor-pointer">
                            {{ __('Update Password') }} <i class="fas fa-key ml-2"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
