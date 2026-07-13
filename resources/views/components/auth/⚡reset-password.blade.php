<?php

use Livewire\Component;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;

new class extends Component
{
    public $token;
    public $email;
    public $password;
    public $password_confirmation;

    public function mount($token = null, $email = null)
    {
        $this->token = $token;
        $this->email = $email;
    }

    protected function rules()
    {
        return [
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:6|confirmed',
        ];
    }

    public function submit()
    {
        $this->validate();

        $status = Password::reset(
            [
                'token' => $this->token,
                'email' => $this->email,
                'password' => $this->password,
                'password_confirmation' => $this->password_confirmation,
            ],
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            session()->flash('status', 'Password Anda telah berhasil direset. Silakan login.');
            return $this->redirect(route('login'), navigate: true);
        } else {
            $this->addError('email', 'Gagal mereset password. Silakan periksa kembali tautan Anda.');
        }
    }
};
?>

<div class="relative min-h-screen flex items-center justify-center pt-32 pb-12">
    <div class="w-full max-w-md mx-auto px-4">
        <!-- Glass Card Form -->
        <div class="glass-card-static p-8 md:p-10 rounded-[2.5rem] shadow-2xl relative overflow-hidden">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-extrabold text-violet-700 dark:text-violet-400 font-cute">Reset Password</h2>
                <p class="text-xs text-slate-400 dark:text-slate-500 mt-2">Enter your new credentials below</p>
            </div>

            <!-- Form -->
            <form wire:submit="submit" class="space-y-5">
                <!-- Hidden Token -->
                <input type="hidden" wire:model="token">

                <!-- Email Address -->
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" id="email" wire:model="email"
                            class="w-full pl-11 pr-4 py-2.5 rounded-2xl bg-white/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 focus:border-violet-500 focus:ring-1 focus:ring-violet-500 text-sm outline-none transition-all dark:text-white"
                            placeholder="Enter email address" required readonly>
                    </div>
                    @error('email')
                        <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">New Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" id="password" wire:model="password"
                            class="w-full pl-11 pr-4 py-2.5 rounded-2xl bg-white/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 focus:border-violet-500 focus:ring-1 focus:ring-violet-500 text-sm outline-none transition-all dark:text-white"
                            placeholder="••••••••" required>
                    </div>
                    @error('password')
                        <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Confirm Password -->
                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Confirm Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <i class="fas fa-check-double"></i>
                        </span>
                        <input type="password" id="password_confirmation" wire:model="password_confirmation"
                            class="w-full pl-11 pr-4 py-2.5 rounded-2xl bg-white/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 focus:border-violet-500 focus:ring-1 focus:ring-violet-500 text-sm outline-none transition-all dark:text-white"
                            placeholder="••••••••" required>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button type="submit"
                        class="w-full py-3.5 rounded-full bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-bold shadow-lg shadow-pink-500/20 transition-all duration-300 transform hover:-translate-y-0.5 btn-cute cursor-pointer">
                        Update Password <i class="fas fa-key ml-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>