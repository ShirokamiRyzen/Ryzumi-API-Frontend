<?php

use Livewire\Component;
use Illuminate\Support\Facades\Password;

new class extends Component
{
    public $email = '';
    public $statusMessage = '';

    protected function rules()
    {
        return [
            'email' => 'required|email|exists:users,email',
        ];
    }

    public function submit()
    {
        $this->validate();

        $status = Password::sendResetLink(['email' => $this->email]);

        if ($status === Password::RESET_LINK_SENT) {
            $this->statusMessage = 'Tautan reset password telah dikirim ke email Anda.';
            $this->email = '';
        } else {
            $this->addError('email', 'Gagal mengirim email reset password.');
        }
    }
};
?>

<div class="relative min-h-screen flex items-center justify-center pt-32 pb-12">
    <div class="w-full max-w-md mx-auto px-4">
        <!-- Back to Home -->
        <div class="mb-6 text-center lg:text-left">
            <a href="/" wire:navigate class="text-xs font-bold uppercase tracking-wider text-pink-500 dark:text-pink-400 hover:underline">
                <i class="fas fa-arrow-left mr-1"></i> Back to Landing Page
            </a>
        </div>

        <!-- Glass Card Form -->
        <div class="glass-card-static p-8 md:p-10 rounded-[2.5rem] shadow-2xl relative overflow-hidden">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-extrabold text-violet-700 dark:text-violet-400 font-cute">Reset Password</h2>
                <p class="text-xs text-slate-400 dark:text-slate-500 mt-2">Enter your email to receive a password reset link</p>
            </div>

            <!-- Status Alert -->
            @if ($statusMessage)
                <div class="p-4 mb-6 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/50 text-emerald-600 dark:text-emerald-300 text-xs font-semibold leading-relaxed">
                    <i class="fas fa-check-circle mr-1"></i> {{ $statusMessage }}
                </div>
            @endif

            <!-- Form -->
            <form wire:submit="submit" class="space-y-6">
                <!-- Email Address -->
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" id="email" wire:model="email"
                            class="w-full pl-11 pr-4 py-3 rounded-2xl bg-white/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 focus:border-violet-500 focus:ring-1 focus:ring-violet-500 text-sm outline-none transition-all dark:text-white"
                            placeholder="Enter email address" required>
                    </div>
                    @error('email')
                        <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Submit Button -->
                <div>
                    <button type="submit"
                        class="w-full py-3.5 rounded-full bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-bold shadow-lg shadow-pink-500/20 transition-all duration-300 transform hover:-translate-y-0.5 btn-cute cursor-pointer">
                        Send Password Reset Link <i class="fas fa-paper-plane ml-2"></i>
                    </button>
                </div>
            </form>

            <div class="mt-8 text-center border-t border-slate-100 dark:border-slate-800 pt-6">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Remember your password? 
                    <a href="/login" wire:navigate class="text-pink-500 dark:text-pink-400 font-bold hover:underline">Log in here</a>
                </p>
            </div>
        </div>
    </div>
</div>