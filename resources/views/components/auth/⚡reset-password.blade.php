<?php

use Livewire\Component;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

new class extends Component
{
    public $token;
    public $email;
    public $password;
    public $password_confirmation;
    public $turnstileResponse = '';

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
            'turnstileResponse' => ['required', function ($attribute, $value, $fail) {
                if (empty($value)) {
                    $fail('Please complete the Turnstile challenge.');
                    return;
                }

                $response = Http::asForm()->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('services.turnstile.secret'),
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);

                if (!$response->json('success')) {
                    $fail('Turnstile verification failed. Please try again.');
                }
            }],
        ];
    }

    protected $messages = [
        'turnstileResponse.required' => 'Please complete the Turnstile challenge.',
    ];

    public function submit()
    {
        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->dispatch('reset-turnstile');
            throw $e;
        }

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
            $this->dispatch('reset-turnstile');
        }
    }
};
?>

<div class="relative min-h-[100dvh] flex flex-col items-center justify-center pt-24 pb-12">
    <div class="w-full max-w-xl mx-auto px-4">
        <!-- Skeuomorphic Card Form -->
        <div class="skeuo-card p-8 sm:p-10 rounded-lg shadow-2xl relative overflow-hidden">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-black text-slate-900 dark:text-white font-cute">{{ __('Reset Password') }}</h2>
                <p class="text-xs text-slate-400 dark:text-slate-500 mt-2">{{ __('Enter your new credentials below') }}</p>
            </div>

            <!-- Form -->
            <form wire:submit="submit" class="space-y-5">
                <!-- Hidden Token -->
                <input type="hidden" wire:model="token">

                <!-- Email Address -->
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Email Address') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" id="email" wire:model="email"
                            class="w-full pl-11 pr-4 py-2.5 rounded-2xl bg-white/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 focus:border-violet-500 focus:ring-1 focus:ring-violet-500 text-sm outline-none transition-all dark:text-white"
                            placeholder="{{ __('Enter email address') }}" required readonly>
                    </div>
                    @error('email')
                        <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('New Password') }}</label>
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
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">{{ __('Confirm Password') }}</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                            <i class="fas fa-check-double"></i>
                        </span>
                        <input type="password" id="password_confirmation" wire:model="password_confirmation"
                            class="w-full pl-11 pr-4 py-2.5 rounded-2xl bg-white/50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 focus:border-violet-500 focus:ring-1 focus:ring-violet-500 text-sm outline-none transition-all dark:text-white"
                            placeholder="••••••••" required>
                    </div>
                </div>

                <!-- Turnstile Widget -->
                <div class="flex flex-col items-center justify-center py-2" wire:ignore id="turnstile-container">
                    <div id="cf-turnstile-widget"></div>
                    @error('turnstileResponse')
                        <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button type="submit" wire:loading.attr="disabled"
                        class="w-full py-3.5 rounded-full bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600 text-white font-bold shadow-lg shadow-pink-500/20 transition-all duration-300 transform hover:-translate-y-0.5 btn-cute cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed">
                        <span wire:loading.remove wire:target="submit">
                            {{ __('Update Password') }} <i class="fas fa-key ml-2"></i>
                        </span>
                        <span wire:loading wire:target="submit" class="flex items-center justify-center gap-2">
                            <i class="fas fa-circle-notch fa-spin"></i> {{ __('Processing...') }}
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@script
<script>
    let widgetId = null;

    function renderTurnstile() {
        const element = document.getElementById('cf-turnstile-widget');
        if (!element) return;

        if (window.turnstile) {
            if (widgetId !== null) {
                try {
                    window.turnstile.remove(widgetId);
                } catch (e) {}
            }
            widgetId = window.turnstile.render(element, {
                sitekey: "{{ config('services.turnstile.site_key') }}",
                theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
                callback: function(token) {
                    $wire.set('turnstileResponse', token);
                },
                'expired-callback': function() {
                    $wire.set('turnstileResponse', '');
                },
                'error-callback': function() {
                    $wire.set('turnstileResponse', '');
                }
            });
        } else {
            setTimeout(renderTurnstile, 100);
        }
    }

    renderTurnstile();

    const observer = new MutationObserver(() => {
        renderTurnstile();
    });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    $wire.on('reset-turnstile', () => {
        if (window.turnstile && widgetId !== null) {
            window.turnstile.reset(widgetId);
        }
    });
</script>
@endscript