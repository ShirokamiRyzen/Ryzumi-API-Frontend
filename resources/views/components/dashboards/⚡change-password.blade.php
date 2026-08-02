<?php

use Livewire\Component;
use Illuminate\Support\Facades\Hash;

new class extends Component
{
    public $new_password = '';
    public $new_password_confirmation = '';

    public function save()
    {
        $this->validate([
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user = auth()->user();
        $user->update([
            'password' => Hash::make($this->new_password),
            'must_change_password' => false,
        ]);

        session()->flash('success', 'Password Anda berhasil diperbarui. Selamat datang di Ryzumi API!');
        return $this->redirect(route('dashboard'), navigate: true);
    }
};
?>

<div class="relative min-h-screen flex items-center justify-center pt-32 pb-12">
    <div class="w-full max-w-md mx-auto px-4">
        <!-- Glass Card Form -->
        <div class="glass-card-static p-8 md:p-10 rounded-[2.5rem] shadow-2xl relative overflow-hidden">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-extrabold text-violet-700 dark:text-violet-400 font-cute">{{ __('Change Account Password') }}</h2>
                <p class="text-xs text-slate-400 dark:text-slate-500 mt-2">{{ __('First Login Security Setup') }}</p>
            </div>

            <div class="p-4 mb-6 rounded-2xl bg-pink-50 dark:bg-pink-950/20 border border-pink-200 dark:border-pink-900/50 text-[11px] leading-relaxed text-pink-600 dark:text-pink-400">
                <i class="fas fa-exclamation-triangle mr-1"></i> <strong>{{ __('Notice:') }}</strong> {{ __('Your account was created by an Administrator. Please set a new password before accessing the dashboard.') }}
            </div>

            <form wire:submit.prevent="save" class="space-y-6">
                <!-- New Password -->
                <div class="space-y-2">
                    <label for="new_password" class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('NEW PASSWORD') }}</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 dark:text-slate-600">
                            <i class="fas fa-lock"></i>
                        </div>
                        <input type="password" id="new_password" wire:model.defer="new_password"
                            class="w-full pl-11 pr-4 py-3.5 rounded-2xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] focus:border-pink-500 focus:ring-1 focus:ring-pink-500/20 text-slate-700 dark:text-slate-200 text-xs transition-all outline-none font-semibold"
                            placeholder="Min 8 characters">
                    </div>
                    @error('new_password') <span class="text-rose-500 text-[10px] font-semibold block mt-1">{{ $message }}</span> @enderror
                </div>

                <!-- Confirm Password -->
                <div class="space-y-2">
                    <label for="new_password_confirmation" class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest">{{ __('CONFIRM NEW PASSWORD') }}</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 dark:text-slate-600">
                            <i class="fas fa-check-double"></i>
                        </div>
                        <input type="password" id="new_password_confirmation" wire:model.defer="new_password_confirmation"
                            class="w-full pl-11 pr-4 py-3.5 rounded-2xl bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] focus:border-pink-500 focus:ring-1 focus:ring-pink-500/20 text-slate-700 dark:text-slate-200 text-xs transition-all outline-none font-semibold"
                            placeholder="Repeat new password">
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button type="submit"
                        class="w-full py-4 rounded-2xl bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-bold text-xs shadow-md shadow-pink-500/10 hover:shadow-pink-500/30 transition-all duration-300 transform active:scale-95 cursor-pointer flex items-center justify-center gap-2">
                        {{ __('Update Password') }} <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="mt-6 text-center">
                @csrf
                <button type="submit" class="text-xs text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 underline cursor-pointer">
                    {{ __('Logout') }}
                </button>
            </form>
        </div>
    </div>
</div>
